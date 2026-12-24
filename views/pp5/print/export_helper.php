<?php
if ($format === 'excel') {
    require_once BASE_PATH . '/vendor/autoload.php';
    
    $fullHtml = '<html><head><meta charset="UTF-8"></head><body>' . $html . '</body></html>';
    
    $reader = new \PhpOffice\PhpSpreadsheet\Reader\Html();
    $spreadsheet = $reader->loadFromString($fullHtml);
    
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="'.$filename.'.xlsx"');
    header('Cache-Control: max-age=0');
    
    $writer = \PhpOffice\PhpSpreadsheet\IOFactory::createWriter($spreadsheet, 'Xlsx');
    $writer->save('php://output');
    exit;
}

// PDF Export via mPDF
require_once BASE_PATH . '/vendor/autoload.php';

$defaultConfig = (new Mpdf\Config\ConfigVariables())->getDefaults();
$fontDirs = $defaultConfig['fontDir'];

$defaultFontConfig = (new Mpdf\Config\FontVariables())->getDefaults();
$fontData = $defaultFontConfig['fontdata'];

$mpdf = new \Mpdf\Mpdf([
    'mode' => 'utf-8',
    'format' => $pdfFormat ?? 'A4',
    'orientation' => $pdfOrientation ?? 'P',
    'tempDir' => BASE_PATH . '/tmp',
    'fontDir' => array_merge($fontDirs, [
        BASE_PATH . '/assets/fonts',
    ]),
    'fontdata' => $fontData + [
        'thsarabun' => [
            'R' => 'THSarabun.ttf',
            'B' => 'THSarabun Bold.ttf',
            'I' => 'THSarabun Italic.ttf',
            'BI' => 'THSarabun BoldItalic.ttf',
        ]
    ],
    'default_font' => 'thsarabun', 
    'margin_left' => 12,
    'margin_right' => 12,
    'margin_top' => 12,
    'margin_bottom' => 12,
]);

$mpdf->WriteHTML($html);
$mpdf->Output($filename.'.pdf', \Mpdf\Output\Destination::INLINE);
exit;
