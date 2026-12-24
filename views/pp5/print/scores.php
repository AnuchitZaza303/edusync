<?php
$html = '<style>
    body { font-family: "thsarabun", sans-serif; font-size: 14pt; }
    .text-center { text-align: center; }
    .text-right { text-align: right; }
    .bold { font-weight: bold; }
    table { width: 100%; border-collapse: collapse; margin-top: 10px; }
    table, th, td { border: 1px solid black; }
    th, td { padding: 4px; }
    .header-text { text-align: center; font-size: 16pt; font-weight: bold; margin-bottom: 10px; }
</style>';

$html .= '<div class="header-text">ผลการประเมินรายวิชา ปพ.5 - ชั้น '.$level.'/'.$room.'</div>';
$html .= '<div class="text-right">ภาคเรียนที่ '.$semester.' ปีการศึกษา '.$year.'</div>';

$html .= '<table>
    <thead>
        <tr>
            <th rowspan="2" style="width: 5%;">เลขที่</th>
            <th rowspan="2" style="width: 15%;">รหัสนักเรียน</th>
            <th rowspan="2" style="width: 30%;">ชื่อ - สกุล</th>
            <th colspan="5">คะแนนระหว่างเรียน (70)</th>
            <th rowspan="2">ปลายภาค<br>(30)</th>
            <th rowspan="2">รวม<br>(100)</th>
            <th rowspan="2">ระดับผล<br>การเรียน</th>
        </tr>
        <tr>
            <th>ตัวชี้วัด 1</th>
            <th>ตัวชี้วัด 2</th>
            <th>ตัวชี้วัด 3</th>
            <th>ตัวชี้วัด 4</th>
            <th>ตัวชี้วัด 5</th>
        </tr>
    </thead>
    <tbody>';

foreach ($students as $index => $st) {
    $no = $st['raw_data']['เลขที่'] ?? ($index + 1);
    $stId = $st['student_id'] ?? '';
    $name = ($st['prefix'] ?? '') . ' ' . ($st['first_name'] ?? '') . ' ' . ($st['last_name'] ?? '');
    
    $html .= '<tr>';
    $html .= '<td class="text-center">'.$no.'</td>';
    $html .= '<td class="text-center">'.$stId.'</td>';
    $html .= '<td>'.$name.'</td>';
    for ($i=1; $i<=5; $i++) {
        $html .= '<td></td>';
    }
    $html .= '<td></td><td></td><td></td>';
    $html .= '</tr>';
}

$html .= '</tbody></table>';

$pdfFormat = 'A4';
$pdfOrientation = 'L'; // Landscape
$filename = 'PP5_Scores_'.$level.'_'.$room;
require BASE_PATH . '/views/pp5/print/export_helper.php';
