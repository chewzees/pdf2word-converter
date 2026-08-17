<?php
/**
 * Generate a minimal valid text PDF for testing
 */
$out = __DIR__ . '/storage/temp/sample.pdf';

$content = "BT\n/F1 18 Tf\n72 720 Td\n(PDF2Word Test Document) Tj\n0 -30 Td\n/F1 12 Tf\n(This is a sample paragraph for conversion.) Tj\n0 -24 Td\n(1. First numbered item) Tj\n0 -18 Td\n(2. Second numbered item) Tj\n0 -24 Td\n(- Bullet one) Tj\n0 -18 Td\n(- Bullet two) Tj\nET";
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

file_put_contents($out, $pdf);
echo "Wrote {$out} (" . strlen($pdf) . " bytes)\n";
