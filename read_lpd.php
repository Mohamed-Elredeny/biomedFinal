<?php
require __DIR__ . '/vendor/autoload.php';

$reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReader('Xlsx');
$ss = $reader->load(__DIR__ . '/public/nmazg el m3aira/LPD Calibration list MIS.xlsx');

echo "=== Sheets ===\n";
foreach ($ss->getSheetNames() as $name) {
    echo " - $name\n";
}

foreach ($ss->getSheetNames() as $name) {
    $sheet = $ss->getSheetByName($name);
    echo "\n=== Sheet: $name ===\n";
    $rows = $sheet->toArray(null, true, true, true);
    foreach ($rows as $i => $row) {
        if ($i > 50) {
            echo "  ... (" . (count($rows) - 50) . " more rows truncated)\n";
            break;
        }
        $clean = array_filter($row, fn($v) => $v !== null && $v !== '');
        if (empty($clean)) continue;
        echo "  Row $i: " . json_encode(array_values($clean), JSON_UNESCAPED_UNICODE) . "\n";
    }
}
