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

$html .= '<div class="header-text">ผลการประเมินคุณลักษณะอันพึงประสงค์ ปพ.5 - ชั้น '.$level.'/'.$room.'</div>';
$html .= '<div class="text-right">ภาคเรียนที่ '.$semester.' ปีการศึกษา '.$year.'</div>';

$html .= '<table>
    <thead>
        <tr>
            <th rowspan="2" style="width: 5%;">เลขที่</th>
            <th rowspan="2" style="width: 15%;">รหัสนักเรียน</th>
            <th rowspan="2" style="width: 30%;">ชื่อ - สกุล</th>
            <th colspan="8">ผลการประเมินคุณลักษณะฯ (8 ข้อ)</th>
            <th rowspan="2">สรุปผล<br>การประเมิน</th>
        </tr>
        <tr>
            <th>1</th>
            <th>2</th>
            <th>3</th>
            <th>4</th>
            <th>5</th>
            <th>6</th>
            <th>7</th>
            <th>8</th>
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
    for ($i=1; $i<=8; $i++) {
        $html .= '<td></td>';
    }
    $html .= '<td></td>';
    $html .= '</tr>';
}

$html .= '</tbody></table>';

$html .= '<div style="margin-top: 10px; font-size: 14pt;">
    <b>เกณฑ์การประเมิน:</b><br>
    ๓ หมายถึง ดีเยี่ยม (ผู้เรียนมีพฤติกรรมตามตัวชี้วัด ๘๐ - ๑๐๐%)<br>
    ๒ หมายถึง ดี (ผู้เรียนมีพฤติกรรมตามตัวชี้วัด ๖๐ - ๗๙%)<br>
    ๑ หมายถึง ผ่าน (ผู้เรียนมีพฤติกรรมตามตัวชี้วัด ๕๐ - ๕๙%)<br>
    ๐ หมายถึง ไม่ผ่าน (ผู้เรียนมีพฤติกรรมตามตัวชี้วัด ๐ - ๔๙%)
</div>';

$pdfFormat = 'A4';
$pdfOrientation = 'L'; // Landscape
$filename = 'PP5_Characteristic_'.$level.'_'.$room;
require BASE_PATH . '/views/pp5/print/export_helper.php';
