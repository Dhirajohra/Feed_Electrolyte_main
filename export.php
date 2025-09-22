<?php
require 'vendor/autoload.php'; // PhpSpreadsheet

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

if (!isset($_POST['fileName']) || !isset($_POST['exportType'])) {
    die('Error: Missing parameters.');
}

$xmlFilePath = $_POST['fileName'];
$exportType  = $_POST['exportType'];

if (!file_exists($xmlFilePath)) {
    die('Error: XML file not found.');
}

libxml_use_internal_errors(true);
$xml = simplexml_load_file($xmlFilePath);
if ($xml === false) {
    echo "Failed loading XML:";
    foreach (libxml_get_errors() as $error) {
        echo "<br>", $error->message;
    }
    exit;
}

$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();

// Common styles
$headerStyle = [
    'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
    'fill' => [
        'fillType' => Fill::FILL_SOLID,
        'startColor' => ['rgb' => '4472C4']
    ],
    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
    'borders' => [
        'allBorders' => ['borderStyle' => Border::BORDER_THIN]
    ]
];

$cellStyle = [
    'borders' => [
        'allBorders' => ['borderStyle' => Border::BORDER_THIN]
    ],
    'alignment' => ['vertical' => Alignment::VERTICAL_CENTER]
];

// --------------------------------------------------
// CASE 1: Export Pivot Table (Technician vs Days)
// --------------------------------------------------
if ($exportType === 'pivot') {
    $statusList = [0, 1, 2, 3, 6];
    $pivot = [];
    $grandTotal = array_fill_keys($statusList, 0);
    $today = new DateTime();

    foreach ($xml->row as $row) {
        $lineStatus = trim((string)$row->LineItem_Status);
        if (strcasecmp($lineStatus, "New") !== 0) continue;

        $tech = trim((string)$row->Technician_Name);
        if ($tech === "") $tech = "Unassigned";

        $createdStr = (string)$row->Created_Date;
        if ($createdStr === "") continue;

        $created = new DateTime($createdStr);
        $days = $created->diff($today)->days;

        if ($days == 0) $bucket = 0;
        elseif ($days == 1) $bucket = 1;
        elseif ($days == 2) $bucket = 2;
        elseif ($days == 3) $bucket = 3;
        elseif ($days >= 6) $bucket = 6;
        else continue;

        if (!isset($pivot[$tech])) {
            $pivot[$tech] = array_fill_keys($statusList, 0);
        }
        $pivot[$tech][$bucket]++;
        $grandTotal[$bucket]++;
    }

    uksort($pivot, function($a, $b) {
        if ($a === "Unassigned") return 1;
        if ($b === "Unassigned") return -1;
        return strcasecmp($a, $b);
    });

    // Write headers
    $headers = array_merge(["Technician Name"], $statusList, ["Grand Total"]);
    foreach ($headers as $col => $header) {
        $colLetter = Coordinate::stringFromColumnIndex($col+1);
        $sheet->setCellValue($colLetter."1", $header);
    }

    // Rows
    $rowNum = 2;
    foreach ($pivot as $tech => $counts) {
        $sheet->setCellValue("A".$rowNum, $tech);
        $col = 2;
        $rowTotal = 0;
        foreach ($statusList as $status) {
            $val = $counts[$status] ?? 0;
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($col).$rowNum, $val);
            $rowTotal += $val;
            $col++;
        }
        $sheet->setCellValue(Coordinate::stringFromColumnIndex($col).$rowNum, $rowTotal);
        $rowNum++;
    }

    // Grand total
    $sheet->setCellValue("A".$rowNum, "Grand Total");
    $col = 2; $total = 0;
    foreach ($statusList as $status) {
        $val = $grandTotal[$status];
        $sheet->setCellValue(Coordinate::stringFromColumnIndex($col).$rowNum, $val);
        $total += $val;
        $col++;
    }
    $sheet->setCellValue(Coordinate::stringFromColumnIndex($col).$rowNum, $total);

    $filename = "pivot_cases.xlsx";
}

// --------------------------------------------------
// CASE 2: Export Detailed Customer Case Table
// --------------------------------------------------
elseif ($exportType === 'cases') {
    $headers = [
        'Case Number', 'SLA', 'Customer Name', 'Customer Phone', 'Street',
        'Zip/Postal Code', 'Customer Complaint', 'Product Description',
        'LineItem Status', 'Technician Remarks', 'Technician Name'
    ];
    foreach ($headers as $col => $header) {
        $colLetter = Coordinate::stringFromColumnIndex($col+1);
        $sheet->setCellValue($colLetter."1", $header);
    }

    $rowNum = 2;
    foreach ($xml->row as $row) {
        $status = strtolower(trim((string)$row->LineItem_Status));
        if (in_array($status, ['on hold', 'new', 'reopened'])) {
            $values = [
                (string)$row->Case_Number,
                (string)$row->SLA,
                (string)$row->Customer_Name,
                (string)$row->Customer_Phone,
                (string)$row->Street,
                (string)$row->Zip_Postal_Code,
                (string)$row->Customer_Complaint,
                (string)$row->Product_Description,
                (string)$row->LineItem_Status,
                (string)$row->Technician_Remarks,
                (string)$row->Technician_Name,
            ];
            foreach ($values as $col => $val) {
                $colLetter = Coordinate::stringFromColumnIndex($col+1);
                $sheet->setCellValue($colLetter.$rowNum, $val);
            }
            $rowNum++;
        }
    }

    $filename = "customer_cases.xlsx";
}

// --------------------------------------------------
// Apply styling (headers, borders, autofit)
// --------------------------------------------------
$highestCol = $sheet->getHighestColumn();
$highestRow = $sheet->getHighestRow();

// Style headers
$sheet->getStyle("A1:{$highestCol}1")->applyFromArray($headerStyle);

// Style all cells with borders
$sheet->getStyle("A1:{$highestCol}{$highestRow}")->applyFromArray($cellStyle);

// Freeze header row
$sheet->freezePane("A2");

// Auto-size columns
foreach (range('A', $highestCol) as $col) {
    $sheet->getColumnDimension($col)->setAutoSize(true);
}

// --------------------------------------------------
// Output Excel
// --------------------------------------------------
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="'.$filename.'"');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit;
