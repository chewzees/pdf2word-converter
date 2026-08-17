<?php
/**
 * PDF → DOCX Conversion Service (smart structure mode)
 *
 * Strategy:
 * 1. LibreOffice headless (best fidelity) when available — paths auto-detected.
 * 2. Smart fallback: positioned PDF text + structure inference → PHPWord DOCX
 *    - Paragraph merging (soft line wraps)
 *    - Heading levels from font size / patterns
 *    - Bulleted & numbered lists (incl. nested depth)
 *    - Multi-row tables
 *    - Links, blockquotes, page breaks
 */

namespace App\Services;

use Smalot\PdfParser\Parser;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\SimpleType\Jc;

class PdfConverter
{
    private EncryptionService $encryption;

    public function __construct()
    {
        $this->encryption = new EncryptionService();
    }

    /**
     * @return array{success: bool, output?: string, pages?: int, time?: float, size?: int, engine?: string, error?: string}
     */
    public function convert(string $pdfPath, string $outputPath, ?string $encryptionIv = null): array
    {
        $start = microtime(true);
        $workingPdf = $pdfPath;
        $tempDecrypted = null;

        try {
            if ($encryptionIv) {
                $tempDecrypted = TEMP_PATH . '/' . uniqid('dec_', true) . '.pdf';
                if (!$this->encryption->decryptFile($pdfPath, $tempDecrypted, $encryptionIv)) {
                    return ['success' => false, 'error' => 'Failed to decrypt uploaded file'];
                }
                $workingPdf = $tempDecrypted;
            }

            if (!file_exists($workingPdf)) {
                return ['success' => false, 'error' => 'PDF file not found'];
            }

            $pages = $this->getPageCount($workingPdf);
            $engine = null;

            // 1) LibreOffice
            if ($this->convertWithLibreOffice($workingPdf, $outputPath)) {
                $engine = 'libreoffice';
            }
            // 2) Smart structure builder
            elseif ($this->convertWithSmartStructure($workingPdf, $outputPath)) {
                $engine = 'smart';
            }
            // 3) Simple fallback
            elseif ($this->convertWithBasicPhpWord($workingPdf, $outputPath)) {
                $engine = 'basic';
            }

            if (!$engine || !file_exists($outputPath)) {
                return [
                    'success' => false,
                    'error'   => 'Conversion failed. Try a text-based PDF, or install LibreOffice for better results.',
                ];
            }

            return [
                'success' => true,
                'output'  => $outputPath,
                'pages'   => $pages,
                'time'    => round(microtime(true) - $start, 3),
                'size'    => filesize($outputPath),
                'engine'  => $engine,
            ];
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        } finally {
            if ($tempDecrypted && file_exists($tempDecrypted)) {
                @unlink($tempDecrypted);
            }
        }
    }

    public function getPageCount(string $pdfPath): int
    {
        try {
            if (class_exists(Parser::class)) {
                $parser = new Parser();
                $pdf = $parser->parseFile($pdfPath);
                return count($pdf->getPages());
            }
        } catch (\Throwable $e) {
            // continue
        }

        $content = @file_get_contents($pdfPath, false, null, 0, 5 * 1024 * 1024);
        if ($content !== false && preg_match_all('/\/Type\s*\/Page[^s]/', $content, $matches)) {
            return max(1, count($matches[0]));
        }
        return 1;
    }

    /* ------------------------------------------------------------------
     * LibreOffice
     * ----------------------------------------------------------------*/

    private function convertWithLibreOffice(string $pdfPath, string $outputPath): bool
    {
        $soffice = $this->findLibreOffice();
        if ($soffice === null) {
            return false;
        }

        $outDir = dirname($outputPath);
        $profile = TEMP_PATH . '/lo_profile_' . uniqid();
        if (!is_dir($profile)) {
            mkdir($profile, 0755, true);
        }

        $cmd = sprintf(
            '"%s" --headless --norestore --nolockcheck -env:UserInstallation=file:///%s --convert-to docx --outdir "%s" "%s" 2>&1',
            $soffice,
            str_replace('\\', '/', $profile),
            $outDir,
            $pdfPath
        );

        exec($cmd, $output, $code);

        $expected = $outDir . DIRECTORY_SEPARATOR . pathinfo($pdfPath, PATHINFO_FILENAME) . '.docx';
        if (file_exists($expected) && realpath($expected) !== realpath($outputPath)) {
            @rename($expected, $outputPath);
        }

        // Cleanup profile
        $this->rrmdir($profile);

        return file_exists($outputPath) && filesize($outputPath) > 0;
    }

    private function findLibreOffice(): ?string
    {
        $candidates = [LIBREOFFICE_PATH];

        if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
            $candidates = array_merge($candidates, [
                'C:\\Program Files\\LibreOffice\\program\\soffice.exe',
                'C:\\Program Files (x86)\\LibreOffice\\program\\soffice.exe',
                getenv('ProgramFiles') . '\\LibreOffice\\program\\soffice.exe',
                getenv('ProgramFiles(x86)') . '\\LibreOffice\\program\\soffice.exe',
            ]);
            $which = trim((string) shell_exec('where soffice 2>NUL'));
        } else {
            $candidates = array_merge($candidates, [
                '/usr/bin/soffice',
                '/usr/bin/libreoffice',
                '/snap/bin/libreoffice',
                '/Applications/LibreOffice.app/Contents/MacOS/soffice',
            ]);
            $which = trim((string) shell_exec('which soffice 2>/dev/null || which libreoffice 2>/dev/null'));
        }

        if ($which !== '') {
            $first = preg_split('/\r\n|\r|\n/', $which)[0] ?? '';
            if ($first !== '') {
                array_unshift($candidates, $first);
            }
        }

        foreach ($candidates as $path) {
            if (!$path) {
                continue;
            }
            if (is_file($path) || (strtoupper(substr(PHP_OS, 0, 3)) !== 'WIN' && is_executable($path))) {
                return $path;
            }
        }
        return null;
    }

    /* ------------------------------------------------------------------
     * Smart structure conversion
     * ----------------------------------------------------------------*/

    private function convertWithSmartStructure(string $pdfPath, string $outputPath): bool
    {
        if (!class_exists(Parser::class) || !class_exists(PhpWord::class)) {
            return false;
        }

        $parser = new Parser();
        $pdf = $parser->parseFile($pdfPath);
        $pages = $pdf->getPages();
        if (!$pages) {
            return false;
        }

        $phpWord = $this->createPhpWord();
        $hasContent = false;

        foreach ($pages as $pageIndex => $page) {
            $section = $phpWord->addSection($this->sectionStyle());

            if ($pageIndex > 0) {
                $section->addPageBreak();
            }

            $blocks = $this->extractSmartBlocks($page);

            if (empty($blocks)) {
                $raw = trim((string) $page->getText());
                if ($raw === '') {
                    $section->addText(
                        '[Page ' . ($pageIndex + 1) . ' — no extractable text. Scanned PDFs need LibreOffice or OCR.]',
                        ['italic' => true, 'color' => '888888', 'size' => 10]
                    );
                    continue;
                }
                $blocks = $this->analyzeLines(preg_split('/\r\n|\r|\n/', $raw) ?: []);
            }

            foreach ($blocks as $block) {
                $this->writeBlock($section, $block);
                $hasContent = true;
            }
        }

        if (!$hasContent) {
            return false;
        }

        IOFactory::createWriter($phpWord, 'Word2007')->save($outputPath);
        return file_exists($outputPath);
    }

    /**
     * Build semantic blocks from positioned PDF text (when available).
     *
     * @return list<array{type:string,text?:string,level?:int,items?:array,rows?:array,url?:string}>
     */
    private function extractSmartBlocks($page): array
    {
        try {
            $dataTm = $page->getDataTm();
        } catch (\Throwable $e) {
            $dataTm = [];
        }

        if (empty($dataTm) || !is_array($dataTm)) {
            return [];
        }

        // Normalize fragments: [tm, text, ...]
        $fragments = [];
        $fontSizes = [];

        foreach ($dataTm as $row) {
            if (!is_array($row) || count($row) < 2) {
                continue;
            }
            $tm = $row[0] ?? null;
            $text = trim((string) ($row[1] ?? ''));
            if ($text === '' || !is_array($tm) || count($tm) < 6) {
                continue;
            }

            $x = (float) $tm[4];
            $y = (float) $tm[5];
            $size = abs((float) $tm[3]); // rough font size from transform
            if ($size < 1) {
                $size = abs((float) $tm[0]);
            }
            if ($size < 1) {
                $size = 11;
            }

            $fragments[] = [
                'x'    => $x,
                'y'    => $y,
                'size' => $size,
                'text' => $this->cleanText($text),
            ];
            $fontSizes[] = $size;
        }

        if (empty($fragments)) {
            return [];
        }

        // Median body font size
        sort($fontSizes);
        $medianSize = $fontSizes[(int) floor(count($fontSizes) / 2)] ?: 11;

        // Sort reading order: top→bottom, then left→right
        usort($fragments, static function ($a, $b) {
            $dy = $b['y'] - $a['y'];
            if (abs($dy) > 2) {
                return $dy > 0 ? 1 : -1;
            }
            return $a['x'] <=> $b['x'];
        });

        // Group into lines by Y proximity
        $lines = [];
        $current = null;
        $yTolerance = max(2.0, $medianSize * 0.35);

        foreach ($fragments as $frag) {
            if ($current === null) {
                $current = [
                    'y'     => $frag['y'],
                    'parts' => [$frag],
                    'maxSize' => $frag['size'],
                ];
                continue;
            }

            if (abs($frag['y'] - $current['y']) <= $yTolerance) {
                $current['parts'][] = $frag;
                $current['maxSize'] = max($current['maxSize'], $frag['size']);
                $current['y'] = ($current['y'] + $frag['y']) / 2;
            } else {
                $lines[] = $this->finalizeLine($current);
                $current = [
                    'y'     => $frag['y'],
                    'parts' => [$frag],
                    'maxSize' => $frag['size'],
                ];
            }
        }
        if ($current !== null) {
            $lines[] = $this->finalizeLine($current);
        }

        // Analyze line sequences into blocks
        return $this->analyzePositionedLines($lines, $medianSize);
    }

    private function finalizeLine(array $line): array
    {
        usort($line['parts'], static fn($a, $b) => $a['x'] <=> $b['x']);
        $texts = [];
        $prevRight = null;
        foreach ($line['parts'] as $part) {
            $t = $part['text'];
            if ($t === '') {
                continue;
            }
            // Insert space between distant fragments
            if ($prevRight !== null && ($part['x'] - $prevRight) > max(1.5, $line['maxSize'] * 0.25)) {
                if (!empty($texts) && !preg_match('/[\s\-]$/u', end($texts)) && !preg_match('/^[\s.,;:!?\)]/u', $t)) {
                    $texts[] = ' ';
                }
            }
            $texts[] = $t;
            $prevRight = $part['x'] + mb_strlen($t) * ($part['size'] * 0.45);
        }

        $text = $this->cleanText(preg_replace('/\s+/u', ' ', implode('', $texts)) ?? '');

        return [
            'text' => $text,
            'size' => $line['maxSize'],
            'x'    => $line['parts'][0]['x'] ?? 0,
            'y'    => $line['y'],
        ];
    }

    /**
     * @param list<array{text:string,size:float,x:float,y:float}> $lines
     */
    private function analyzePositionedLines(array $lines, float $medianSize): array
    {
        // Convert to plain strings with size metadata for shared analyzer
        $enriched = [];
        foreach ($lines as $line) {
            if ($line['text'] === '') {
                $enriched[] = ['text' => '', 'size' => $medianSize, 'indent' => 0.0];
                continue;
            }
            $enriched[] = [
                'text'   => $line['text'],
                'size'   => $line['size'],
                'indent' => $line['x'],
            ];
        }

        return $this->structureFromEnrichedLines($enriched, $medianSize);
    }

    /**
     * Line-based analyzer (no positions).
     */
    private function analyzeLines(array $rawLines): array
    {
        $enriched = [];
        foreach ($rawLines as $raw) {
            $text = $this->cleanText(trim((string) $raw));
            $enriched[] = [
                'text'   => $text,
                'size'   => 11.0,
                'indent' => 0.0,
            ];
        }
        return $this->structureFromEnrichedLines($enriched, 11.0);
    }

    /**
     * Core structure inference.
     *
     * @param list<array{text:string,size:float,indent:float}> $lines
     */
    private function structureFromEnrichedLines(array $lines, float $medianSize): array
    {
        $blocks = [];
        $i = 0;
        $n = count($lines);
        $paraBuf = [];
        $paraSize = $medianSize;

        $flushPara = function () use (&$blocks, &$paraBuf, &$paraSize) {
            if (empty($paraBuf)) {
                return;
            }
            $text = $this->mergeParagraph($paraBuf);
            if ($text !== '') {
                $blocks[] = ['type' => 'paragraph', 'text' => $text, 'size' => $paraSize];
            }
            $paraBuf = [];
        };

        while ($i < $n) {
            $line = $lines[$i];
            $text = $line['text'];

            // Blank line → paragraph break
            if ($text === '') {
                $flushPara();
                $i++;
                continue;
            }

            // Multi-row table block
            $tableRows = $this->consumeTable($lines, $i);
            if ($tableRows !== null) {
                $flushPara();
                $blocks[] = ['type' => 'table', 'rows' => $tableRows];
                $i += count($tableRows);
                continue;
            }

            // Heading
            $headingLevel = $this->detectHeadingLevel($text, $line['size'], $medianSize, $i === 0);
            if ($headingLevel > 0) {
                $flushPara();
                $blocks[] = ['type' => 'heading', 'text' => $text, 'level' => $headingLevel];
                $i++;
                continue;
            }

            // List (possibly consecutive items)
            $list = $this->consumeList($lines, $i);
            if ($list !== null) {
                $flushPara();
                $blocks[] = $list;
                $i += count($list['items']);
                continue;
            }

            // Blockquote
            if (preg_match('/^([>|]|“|")\s*(.+)$/u', $text, $m)) {
                $flushPara();
                $blocks[] = ['type' => 'quote', 'text' => trim($m[2], " \t\"'“”")];
                $i++;
                continue;
            }

            // Horizontal rule
            if (preg_match('/^([-*_=~])\1{3,}$/', $text)) {
                $flushPara();
                $blocks[] = ['type' => 'hr'];
                $i++;
                continue;
            }

            // Standalone URL / email
            if (preg_match('#^(https?://\S+|www\.\S+|[\w.+-]+@[\w.-]+\.\w{2,})$#i', $text)) {
                $flushPara();
                $blocks[] = ['type' => 'link', 'text' => $text, 'url' => $this->normalizeUrl($text)];
                $i++;
                continue;
            }

            // Soft-wrap paragraph accumulation
            if (empty($paraBuf)) {
                $paraSize = $line['size'];
            }
            $paraBuf[] = $text;

            // End paragraph if line ends like a sentence and next is blank/heading/list
            $next = $lines[$i + 1]['text'] ?? null;
            $shouldBreak = false;
            if ($next === null || $next === '') {
                $shouldBreak = true;
            } elseif ($this->detectHeadingLevel($next, $lines[$i + 1]['size'] ?? $medianSize, $medianSize, false) > 0) {
                $shouldBreak = true;
            } elseif ($this->matchListItem($next) !== null) {
                $shouldBreak = true;
            } elseif ($this->isLikelyTableRow($next)) {
                $shouldBreak = true;
            } elseif ($this->endsSentence($text) && !$this->looksLikeContinuation($next)) {
                // Only break on sentence end if next looks like a new paragraph start
                if (preg_match('/^[A-Z“"(\[]/u', $next) || $this->startsWithCapitalWord($next)) {
                    $shouldBreak = strlen($text) > 40;
                }
            }

            if ($shouldBreak) {
                $flushPara();
            }

            $i++;
        }

        $flushPara();
        return $blocks;
    }

    /**
     * Merge soft-wrapped lines into one paragraph.
     */
    private function mergeParagraph(array $lines): string
    {
        $out = '';
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            if ($out === '') {
                $out = $line;
                continue;
            }
            // Hyphenation at line end
            if (preg_match('/[A-Za-z]-$/u', $out) && preg_match('/^[a-z]/u', $line)) {
                $out = preg_replace('/-$/', '', $out) . $line;
                continue;
            }
            // Soft wrap: join with space
            if (!$this->endsSentence($out) && !preg_match('/[:;,\-–—]$/u', $out)) {
                $out .= ' ' . ltrim($line);
            } elseif (preg_match('/[:;,\-–—]$/u', $out)) {
                $out .= ' ' . ltrim($line);
            } else {
                $out .= ' ' . ltrim($line);
            }
        }
        return $this->cleanText($out);
    }

    private function detectHeadingLevel(string $text, float $size, float $medianSize, bool $isFirst): int
    {
        $len = mb_strlen($text);
        if ($len < 2 || $len > 120) {
            return 0;
        }
        // Don't treat list items as headings
        if ($this->matchListItem($text) !== null) {
            return 0;
        }
        // URLs aren't headings
        if (preg_match('#^https?://#i', $text)) {
            return 0;
        }

        $score = 0;

        // Font size vs body
        if ($size >= $medianSize * 1.55) {
            $score += 3;
        } elseif ($size >= $medianSize * 1.28) {
            $score += 2;
        } elseif ($size >= $medianSize * 1.12) {
            $score += 1;
        }

        // ALL CAPS short titles
        if ($len <= 60 && preg_match('/^[A-Z0-9][A-Z0-9\s\-:,\.&\'\/()]+$/', $text) && preg_match('/[A-Z]{2,}/', $text)) {
            $score += 2;
        }

        // Title Case
        if ($len <= 80 && preg_match('/^[A-Z][A-Za-z0-9\'\/&\-]*(?:\s+[A-Z][A-Za-z0-9\'\/&\-]*){0,12}$/', $text)
            && !preg_match('/[.!?]$/', $text)
            && str_word_count($text) <= 12
        ) {
            $score += 1;
        }

        // Numbered section: 1. Intro / 1.2 Methods / CHAPTER 1
        if (preg_match('/^(?:(?:chapter|section|part)\s+)?\d+(?:\.\d+)*\.?\s+\S+/i', $text) && $len < 90) {
            $score += 2;
        }

        // First line of page with short length
        if ($isFirst && $len <= 70 && !preg_match('/[.!?]$/', $text)) {
            $score += 1;
        }

        // Ends with sentence punctuation → less likely heading
        if (preg_match('/[.!?]$/', $text) && $len > 40) {
            $score -= 2;
        }

        if ($score >= 3 && $size >= $medianSize * 1.4) {
            return 1;
        }
        if ($score >= 3) {
            return 2;
        }
        if ($score >= 2 && ($size >= $medianSize * 1.15 || preg_match('/^\d+(\.\d+)*\.?\s+/', $text))) {
            return preg_match('/^\d+\.\d+/', $text) ? 3 : 2;
        }

        return 0;
    }

    private function matchListItem(string $text): ?array
    {
        // bullets
        if (preg_match('/^(?:[•●○▪◦■□‣·]|[-–—*+])\s+(.+)$/u', $text, $m)) {
            return ['kind' => 'bullet', 'text' => $m[1], 'depth' => 0];
        }
        // numbered 1. / 1) / (1)
        if (preg_match('/^(?:\(?\d{1,3}\)?)[\.\)]\s+(.+)$/u', $text, $m)) {
            return ['kind' => 'number', 'text' => $m[1], 'depth' => 0];
        }
        // lettered a. / a) / (a)
        if (preg_match('/^(?:\(?[a-zA-Z]\)?)[\.\)]\s+(.+)$/u', $text, $m)) {
            return ['kind' => 'number', 'text' => $m[1], 'depth' => 1];
        }
        // roman i. ii. iii.
        if (preg_match('/^(?:[ivxlcdm]{1,6})[\.\)]\s+(.+)$/iu', $text, $m) && mb_strlen($text) < 200) {
            return ['kind' => 'number', 'text' => $m[1], 'depth' => 1];
        }
        // indented pseudo-bullet "o item"
        if (preg_match('/^o\s+(.+)$/u', $text, $m)) {
            return ['kind' => 'bullet', 'text' => $m[1], 'depth' => 1];
        }
        return null;
    }

    private function consumeList(array $lines, int $start): ?array
    {
        $first = $this->matchListItem($lines[$start]['text']);
        if ($first === null) {
            return null;
        }

        $items = [];
        $kind = $first['kind'];
        $i = $start;
        $n = count($lines);

        while ($i < $n) {
            $t = $lines[$i]['text'];
            if ($t === '') {
                // allow one blank inside list, stop on second via peek
                $next = $lines[$i + 1]['text'] ?? '';
                if ($next === '' || $this->matchListItem($next) === null) {
                    break;
                }
                $i++;
                continue;
            }

            $item = $this->matchListItem($t);
            if ($item === null) {
                // continuation line of previous list item
                if (!empty($items) && !$this->endsSentence($items[count($items) - 1]['text']) && mb_strlen($t) < 160) {
                    $items[count($items) - 1]['text'] .= ' ' . $t;
                    $i++;
                    continue;
                }
                break;
            }

            // Keep same family (bullet vs number) mostly; allow mixed as bullet group if same start pattern
            if ($item['kind'] !== $kind && count($items) >= 1) {
                break;
            }

            $items[] = $item;
            $i++;

            // Need at least one; keep consuming while consecutive
            if (count($items) >= 1) {
                $peek = $lines[$i]['text'] ?? null;
                if ($peek !== null && $peek !== '' && $this->matchListItem($peek) === null
                    && ($this->detectHeadingLevel($peek, $lines[$i]['size'] ?? 11, 11, false) > 0
                        || $this->isLikelyTableRow($peek))
                ) {
                    break;
                }
            }
        }

        if (count($items) < 1) {
            return null;
        }

        // Single "1. Something" that looks like a heading — treat as heading instead
        if (count($items) === 1 && $kind === 'number' && mb_strlen($items[0]['text']) < 60
            && preg_match('/^[A-Z]/', $items[0]['text'])
            && !preg_match('/[.!?]$/', $items[0]['text'])
        ) {
            return null;
        }

        return [
            'type'  => 'list',
            'kind'  => $kind,
            'items' => $items,
        ];
    }

    private function isLikelyTableRow(string $text): bool
    {
        if (substr_count($text, '|') >= 2) {
            return true;
        }
        if (substr_count($text, "\t") >= 2) {
            return true;
        }
        // 3+ columns separated by 2+ spaces
        if (preg_match('/\S+\s{2,}\S+\s{2,}\S+/', $text)) {
            return true;
        }
        return false;
    }

    private function parseTableRow(string $text): array
    {
        if (str_contains($text, '|')) {
            $cells = preg_split('/\|/', $text);
        } elseif (str_contains($text, "\t")) {
            $cells = preg_split('/\t+/', $text);
        } else {
            $cells = preg_split('/\s{2,}/', $text);
        }
        return array_values(array_filter(array_map(fn($c) => $this->cleanText(trim($c, " \t|-")), $cells), fn($c) => $c !== ''));
    }

    private function consumeTable(array $lines, int $start): ?array
    {
        if (!$this->isLikelyTableRow($lines[$start]['text'])) {
            return null;
        }

        $rows = [];
        $i = $start;
        $n = count($lines);
        $colCount = null;

        while ($i < $n) {
            $t = $lines[$i]['text'];
            if ($t === '') {
                break;
            }
            // markdown separator |---|---|
            if (preg_match('/^\|?[\s:-]+\|[\s|:-]+$/', $t)) {
                $i++;
                continue;
            }
            if (!$this->isLikelyTableRow($t)) {
                break;
            }
            $cells = $this->parseTableRow($t);
            if (count($cells) < 2) {
                break;
            }
            if ($colCount === null) {
                $colCount = count($cells);
            }
            // Keep roughly consistent column counts
            if (abs(count($cells) - $colCount) > 1) {
                break;
            }
            $rows[] = $cells;
            $i++;
        }

        // Need at least 2 rows to call it a table
        return count($rows) >= 2 ? $rows : null;
    }

    private function writeBlock($section, array $block): void
    {
        switch ($block['type']) {
            case 'heading':
                $level = min(3, max(1, (int) ($block['level'] ?? 1)));
                $section->addTitle($this->safeText($block['text'] ?? ''), $level);
                break;

            case 'list':
                $isNumber = ($block['kind'] ?? 'bullet') === 'number';
                $listStyle = $isNumber
                    ? \PhpOffice\PhpWord\Style\ListItem::TYPE_NUMBER
                    : \PhpOffice\PhpWord\Style\ListItem::TYPE_BULLET_FILLED;
                foreach ($block['items'] as $item) {
                    $depth = min(2, max(0, (int) ($item['depth'] ?? 0)));
                    $section->addListItem($this->safeText($item['text']), $depth, ['size' => 11], $listStyle);
                }
                break;

            case 'table':
                $table = $section->addTable([
                    'borderSize'  => 6,
                    'borderColor' => 'BBBBBB',
                    'cellMargin'  => 60,
                    'width'       => 100 * 50,
                    'unit'        => 'pct',
                ]);
                foreach ($block['rows'] as $rIndex => $row) {
                    $table->addRow();
                    $isHeader = $rIndex === 0;
                    foreach ($row as $cell) {
                        $c = $table->addCell(null, $isHeader ? ['bgColor' => 'F0F4F5'] : []);
                        $c->addText(
                            $this->safeText($cell),
                            ['size' => 10, 'bold' => $isHeader]
                        );
                    }
                }
                $section->addTextBreak(1);
                break;

            case 'quote':
                $section->addText(
                    $this->safeText($block['text'] ?? ''),
                    ['italic' => true, 'color' => '555555', 'size' => 11],
                    ['spaceBefore' => 80, 'spaceAfter' => 80, 'indentation' => ['left' => 360]]
                );
                break;

            case 'link':
                $url = $block['url'] ?? ($block['text'] ?? '');
                try {
                    $section->addLink($url, $this->safeText($block['text'] ?? $url), [
                        'color' => '0563C1',
                        'underline' => 'single',
                        'size' => 11,
                    ]);
                    $section->addTextBreak(1);
                } catch (\Throwable $e) {
                    $section->addText($this->safeText($block['text'] ?? ''), ['color' => '0563C1', 'size' => 11]);
                }
                break;

            case 'hr':
                $section->addText(str_repeat('─', 40), ['color' => 'CCCCCC', 'size' => 8], [
                    'alignment' => Jc::CENTER,
                    'spaceBefore' => 120,
                    'spaceAfter' => 120,
                ]);
                break;

            case 'paragraph':
            default:
                $size = (float) ($block['size'] ?? 11);
                $fontSize = 11;
                if ($size >= 14) {
                    $fontSize = 12;
                }
                $text = $block['text'] ?? '';
                // Inline URL highlighting inside paragraph
                if (preg_match('#(https?://\S+)#i', $text, $m)) {
                    $parts = preg_split('#(https?://\S+)#i', $text, -1, PREG_SPLIT_DELIM_CAPTURE);
                    $textrun = $section->addTextRun(['spaceAfter' => 140]);
                    foreach ($parts as $part) {
                        if ($part === '') {
                            continue;
                        }
                        if (preg_match('#^https?://#i', $part)) {
                            try {
                                $textrun->addLink($part, $this->safeText($part), [
                                    'color' => '0563C1',
                                    'underline' => 'single',
                                    'size' => $fontSize,
                                ]);
                            } catch (\Throwable $e) {
                                $textrun->addText($this->safeText($part), ['size' => $fontSize, 'color' => '0563C1']);
                            }
                        } else {
                            $textrun->addText($this->safeText($part), ['size' => $fontSize]);
                        }
                    }
                } else {
                    $section->addText($this->safeText($text), ['size' => $fontSize], [
                        'spaceAfter' => 140,
                        'lineHeight' => 1.15,
                    ]);
                }
                break;
        }
    }

    /* ------------------------------------------------------------------
     * Basic fallback
     * ----------------------------------------------------------------*/

    private function convertWithBasicPhpWord(string $pdfPath, string $outputPath): bool
    {
        if (!class_exists(Parser::class) || !class_exists(PhpWord::class)) {
            return false;
        }

        try {
            $parser = new Parser();
            $pdf = $parser->parseFile($pdfPath);
            $text = trim((string) $pdf->getText());
            if ($text === '') {
                return false;
            }

            $phpWord = $this->createPhpWord();
            $section = $phpWord->addSection($this->sectionStyle());
            foreach (preg_split('/\R{2,}/', $text) as $para) {
                $para = $this->cleanText(trim($para));
                if ($para === '') {
                    continue;
                }
                $para = preg_replace('/\s*\R\s*/', ' ', $para) ?? $para;
                $section->addText($this->safeText($para), ['size' => 11], ['spaceAfter' => 140]);
            }

            IOFactory::createWriter($phpWord, 'Word2007')->save($outputPath);
            return file_exists($outputPath);
        } catch (\Throwable $e) {
            return false;
        }
    }

    /* ------------------------------------------------------------------
     * Helpers
     * ----------------------------------------------------------------*/

    private function createPhpWord(): PhpWord
    {
        $phpWord = new PhpWord();
        try {
            $phpWord->getSettings()->setThemeFontLang(new \PhpOffice\PhpWord\Style\Language('en-US'));
        } catch (\Throwable $e) {
            // optional
        }

        $phpWord->setDefaultFontName('Calibri');
        $phpWord->setDefaultFontSize(11);

        $phpWord->addTitleStyle(1, ['size' => 20, 'bold' => true, 'color' => '1F2A30'], [
            'spaceBefore' => 240, 'spaceAfter' => 160,
        ]);
        $phpWord->addTitleStyle(2, ['size' => 16, 'bold' => true, 'color' => '2D3A42'], [
            'spaceBefore' => 200, 'spaceAfter' => 120,
        ]);
        $phpWord->addTitleStyle(3, ['size' => 13, 'bold' => true, 'color' => '3D4A52'], [
            'spaceBefore' => 160, 'spaceAfter' => 100,
        ]);

        return $phpWord;
    }

    private function sectionStyle(): array
    {
        return [
            'marginTop'    => 720,
            'marginBottom' => 720,
            'marginLeft'   => 900,
            'marginRight'  => 900,
        ];
    }

    private function cleanText(string $text): string
    {
        // Normalize common PDF extraction artifacts
        $text = str_replace(["\xC2\xA0", "\x0C"], ' ', $text);
        $text = preg_replace('/[ \t]+/u', ' ', $text) ?? $text;
        return trim($text);
    }

    private function safeText(string $text): string
    {
        // PHPWord XML escapes; still strip control chars
        return preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $text) ?? $text;
    }

    private function endsSentence(string $text): bool
    {
        return (bool) preg_match('/[.!?]["\']?$/u', rtrim($text));
    }

    private function looksLikeContinuation(string $text): bool
    {
        return (bool) preg_match('/^[a-z(,;:]/u', $text);
    }

    private function startsWithCapitalWord(string $text): bool
    {
        return (bool) preg_match('/^[A-Z][a-z]/u', $text);
    }

    private function normalizeUrl(string $text): string
    {
        if (preg_match('#^[\w.+-]+@[\w.-]+\.\w{2,}$#', $text)) {
            return 'mailto:' . $text;
        }
        if (preg_match('#^www\.#i', $text)) {
            return 'http://' . $text;
        }
        return $text;
    }

    private function rrmdir(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        $items = scandir($dir);
        if ($items === false) {
            return;
        }
        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $path = $dir . DIRECTORY_SEPARATOR . $item;
            if (is_dir($path)) {
                $this->rrmdir($path);
            } else {
                @unlink($path);
            }
        }
        @rmdir($dir);
    }
}
