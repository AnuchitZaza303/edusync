<?php
require_once __DIR__ . '/../../../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

$spreadsheet = new Spreadsheet();
$spreadsheet->getDefaultStyle()->getFont()->setName('TH Sarabun PSK')->setSize(16);
$sheet = $spreadsheet->getActiveSheet();
$sheet->setCellValue('A1', 'Test');

$writer = new Xlsx($spreadsheet);
$writer->save('test_cover2.xlsx');
echo "Done";
