<?php
/**
 * Richer sample PDF to exercise smart structure
 */
$lines = [
    "BT",
    "/F1 22 Tf",
    "72 740 Td",
    "(Quarterly Report) Tj",
    "0 -36 Td",
    "/F1 14 Tf",
    "(1. Introduction) Tj",
    "0 -28 Td",
    "/F1 11 Tf",
    "(This document demonstrates smarter PDF to Word conversion.) Tj",
    "0 -18 Td",
    "(Soft-wrapped sentences should merge into clean paragraphs) Tj",
    "0 -18 Td",
    "(when line breaks are not true paragraph ends.) Tj",
    "0 -28 Td",
    "/F1 14 Tf",
    "(2. Key Points) Tj",
    "0 -24 Td",
    "/F1 11 Tf",
    "(- Preserve headings and lists) Tj",
    "0 -16 Td",
    "(- Detect multi-column tables) Tj",
    "0 -16 Td",
    "(- Merge soft line wraps) Tj",
    "0 -28 Td",
    "/F1 14 Tf",
    "(3. Sample Table) Tj",
    "0 -24 Td",
    "/F1 11 Tf",
    "(Name      Role        Score) Tj",
    "0 -16 Td",
    "(Ada       Engineer    98) Tj",
    "0 -16 Td",
    "(Linus     Architect   95) Tj",
    "0 -28 Td",
    "(Visit https://example.com for details.) Tj",
    "ET",
];

$content = implode("\n", $lines);
$len = strlen($content);

$objects = [];
$objects[] = "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n";
$objects[] = "2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n";
$objects[] = "3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>\nendobj\n";
$objects[] = "4 0 obj\n<< /Length $len >>\nstream\n$content\nendstream\nendobj\n";
$objects[] = "5 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>\nendobj\n";

$pdf = "%PDF-1.4\n";
$offsets = [0];
foreach ($objects as $obj) {
    $offsets[] = strlen($pdf);
    $pdf .= $obj;
}
$xrefPos = strlen($pdf);
$pdf .= "xref\n0 " . (count($objects) + 1) . "\n";
$pdf .= "0000000000 65535 f \n";
for ($i = 1; $i <= count($objects); $i++) {
    $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
}
$pdf .= "trailer\n<< /Size " . (count($objects) + 1) . " /Root 1 0 R >>\n";
$pdf .= "startxref\n{$xrefPos}\n%%EOF\n";

$out = __DIR__ . '/storage/temp/smart_sample.pdf';
file_put_contents($out, $pdf);
echo "Wrote $out\n";
