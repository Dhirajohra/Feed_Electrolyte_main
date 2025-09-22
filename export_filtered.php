<?php
require 'vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;

$xmlFilePath = $_POST['fileName'] ?? '';
if (!file_exists($xmlFilePath)) {
    die('Error: XML file not found.');
}

$xml = simplexml_load_file($xmlFilePath);
if ($xml === false) {
    die('Error: Failed to parse XML.');
}

$filters = $_POST['filters'] ?? [];
$selectedFields = $_POST['selectedFields'] ?? [];

function matchesFilters($row, $filters) {
    foreach ($filters as $filter) {
        $field = $filter['field'] ?? '';
        $value = strtolower(trim($filter['value'] ?? ''));
        $target = strtolower(trim((string)$row->$field));
        if ($value && strpos($target, $value) === false) {
            return false;
        }
    }
    return true;
}

// Create spreadsheet
$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();

// Write headers
foreach ($selectedFields as $colIndex => $header) {
    $colLetter = Coordinate::stringFromColumnIndex($colIndex + 1);
    $sheet->setCellValue($colLetter . '1', $header);
}

// Write filtered data
$rowNum = 2;
foreach ($xml->row as $row) {
    if (!matchesFilters($row, $filters)) continue;
    foreach ($selectedFields as $colIndex => $field) {
        $colLetter = Coordinate::stringFromColumnIndex($colIndex + 1);
        $sheet->setCellValue($colLetter . $rowNum, (string)$row->$field ?? '');
    }
    $rowNum++;
}

// Output XLSX
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="filtered_data.xlsx"');
$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit;
