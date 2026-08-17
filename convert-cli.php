<?php
/**
 * CLI helper: convert a local PDF for testing
 * Usage: php convert-cli.php path/to/file.pdf
 */
require_once __DIR__ . '/bootstrap.php';

use App\Services\PdfConverter;

if ($argc < 2) {
    fwrite(STDERR, "Usage: php convert-cli.php <file.pdf>\n");
    exit(1);
}

$pdf = $argv[1];
if (!file_exists($pdf)) {
    fwrite(STDERR, "File not found: {$pdf}\n");
    exit(1);
}

$out = CONVERTED_PATH . '/' . pathinfo($pdf, PATHINFO_FILENAME) . '_cli.docx';
$converter = new PdfConverter();
$result = $converter->convert($pdf, $out);

print_r($result);
exit($result['success'] ? 0 : 1);
