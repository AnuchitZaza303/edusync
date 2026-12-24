<?php
require_once __DIR__ . '/../../../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;

$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$sheet->getDefaultStyle()->getFont()->setName('TH Sarabun PSK')->setSize(14);

// Set column widths
$sheet->getColumnDimension('A')->setWidth(10);
$sheet->getColumnDimension('B')->setWidth(25);
for ($col = 'C'; $col <= 'J'; $col++) {
    $sheet->getColumnDimension($col)->setWidth(5);
}
$sheet->getColumnDimension('K')->setWidth(25);
for ($col = 'L'; $col <= 'O'; $col++) {
    $sheet->getColumnDimension($col)->setWidth(8);
}

// Write some data to test
$sheet->mergeCells('A1:O1');
$sheet->setCellValue('A1', 'ปพ.5');
$sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

$writer = new Xlsx($spreadsheet);
$writer->save('test_cover.xlsx');
echo "Done";
