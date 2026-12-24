<?php
/**
 * หน้าปก ปพ.5 (pdf / excel)
 */

$schoolName = $settings['school_name'] ?? '';
$schoolTambon = $settings['school_subdistrict'] ?? '';
$schoolAmphoe = $settings['school_district'] ?? '';
$schoolProvince = $settings['school_province'] ?? '';
$schoolArea = $settings['school_affiliation'] ?? '';
$schoolLogo = $settings['school_logo'] ?? '';

$academicHeadName = $settings['academic_head_name'] ?? '';
$directorName = $settings['director_name'] ?? '';
$directorPosition = $settings['director_position'] ?? '';
$directorActing = (($settings['director_acting'] ?? '0') === '1') ? ($settings['director_acting_position'] ?? '') : '';

$teacherName = trim($homeroomTeacherName . (!empty($homeroomTeacherName2) ? ' และ ' . $homeroomTeacherName2 : ''));

// Prepare data for the table rows
$rightSide = [
    [
        'label' => 'คุณลักษณะอันพึงประสงค์',
        'cols' => '<td class="text-center">'.$charLevel3.'</td><td class="text-center">'.$charLevel2.'</td><td class="text-center">'.$charLevel1.'</td><td class="text-center">'.$charLevel0.'</td>'
    ],
    [
        'label' => 'การอ่าน คิดวิเคราะห์ และเขียน',
        'cols' => '<td class="text-center">'.$readLevel3.'</td><td class="text-center">'.$readLevel2.'</td><td class="text-center">'.$readLevel1.'</td><td class="text-center">'.$readLevel0.'</td>'
    ],
    [
        'label' => 'ผลการประเมิน',
        'label_colspan' => 3,
        'label_align' => 'text-center bold',
        'cols' => '<td class="text-center bold">ผ่าน</td><td class="text-center bold">ไม่ผ่าน</td>'
    ],
    [
        'label' => 'กิจกรรมพัฒนาผู้เรียน',
        'label_colspan' => 3,
        'cols' => '<td class="text-center">'.$totalStudents.'</td><td class="text-center">0</td>'
    ],
    [
        'label' => 'การอนุมัติผลการเรียน',
        'label_colspan' => 2,
        'label_align' => 'text-center bold',
        'cols' => '<td class="text-center bold">ชาย</td><td class="text-center bold">หญิง</td><td class="text-center bold">รวม</td>'
    ],
    [
        'label' => 'จำนวนนักเรียนในบัญชี',
        'label_colspan' => 2,
        'cols' => '<td class="text-center">'.$maleCount.'</td><td class="text-center">'.$femaleCount.'</td><td class="text-center">'.$totalStudents.'</td>'
    ],
    [
        'label' => 'จำนวนนักเรียนที่เข้าระหว่างปี',
        'label_colspan' => 2,
        'cols' => '<td></td><td></td><td></td>'
    ],
    [
        'label' => 'จำนวนนักเรียนที่ออกระหว่างปี',
        'label_colspan' => 2,
        'cols' => '<td></td><td></td><td></td>'
    ],
    [
        'label' => 'จำนวนนักเรียนที่ตัดสินให้ซ้ำชั้น',
        'label_colspan' => 2,
        'cols' => '<td></td><td></td><td></td>'
    ],
    [
        'label' => 'จำนวนนักเรียนที่ตัดสิน<br>ให้เลื่อนชั้นปลายปี',
        'label_colspan' => 2,
        'cols' => '<td class="text-center">'.$maleCount.'</td><td class="text-center">'.$femaleCount.'</td><td class="text-center">'.$totalStudents.'</td>'
    ]
];

$tbodyRows = '';
$maxRows = max(count($classSubjects), count($rightSide));
for ($i = 0; $i < $maxRows; $i++) {
    $subj = $classSubjects[$i] ?? null;
    $rSide = $rightSide[$i] ?? null;
    
    $tbodyRows .= '<tr>';
    
    // Left side: Subjects
    if ($subj) {
        $tbodyRows .= '<td style="text-align: center;">'.($subj['code'] ?? '').'</td>';
        $tbodyRows .= '<td>'.($subj['name'] ?? '').'</td>';
        $tbodyRows .= '<td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td>';
    } else {
        $tbodyRows .= '<td>&nbsp;</td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td>';
    }
    
    // Right side: Summary
    if ($rSide) {
        $colspan = isset($rSide['label_colspan']) ? ' colspan="'.$rSide['label_colspan'].'"' : '';
        $align = isset($rSide['label_align']) ? ' class="'.$rSide['label_align'].'"' : '';
        $tbodyRows .= '<td'.$colspan.$align.'>'.$rSide['label'].'</td>'.$rSide['cols'];
    } else {
        $tbodyRows .= '<td></td><td></td><td></td><td></td><td></td>';
    }
    
    $tbodyRows .= '</tr>';
}

$html = '
<style>
    body { font-family: "thsarabun", sans-serif; font-size: 13pt; }
    .text-center { text-align: center; }
    .text-right { text-align: right; }
    .bold { font-weight: bold; }
    
    table { width: 100%; border-collapse: collapse; }
    table, th, td { border: 1px solid black; }
    th, td { padding: 3px; vertical-align: middle; }
    
    .no-border, .no-border th, .no-border td { border: none; }
    
    .header-text { text-align: center; font-size: 16pt; font-weight: bold; margin-bottom: 8px; }
    
    .info-table { width: 80%; margin: 0 auto; border: none; font-size: 15pt; }
    .info-table td { border: none; padding: 2px 4px; }
    
    .signature-table { width: 100%; border: none; margin-top: 10px; font-size: 15pt; }
    .signature-table td { border: none; padding: 4px; text-align: center; }
</style>

<div class="text-right" style="font-size: 16pt; font-weight: bold;">ปพ.5</div>

<div class="text-center">';
if (!empty($schoolLogo) && file_exists(BASE_PATH . $schoolLogo)) {
    $html .= '<img src="'.BASE_PATH.$schoolLogo.'" width="80" alt="Logo">';
} else {
    $html .= '<div style="font-size: 24pt; color: #cc0000;">(ตราโรงเรียน)</div>';
}
$html .= '</div>

<div class="header-text">สมุดบันทึกการพัฒนาคุณภาพผู้เรียน</div>

<table class="info-table" style="width: 100%;">
    <tr>
        <td style="width: 25%; text-align: right; white-space: nowrap;" class="bold">โรงเรียน</td>
        <td style="width: 25%;">'.$schoolName.'</td>
        <td style="width: 15%; text-align: right; white-space: nowrap;" class="bold"></td>
        <td style="width: 35%;"></td>
    </tr>
    <tr>
        <td style="text-align: right; white-space: nowrap;" class="bold">ตำบล</td>
        <td>'.$schoolTambon.'</td>
        <td style="text-align: right; white-space: nowrap;" class="bold">อำเภอ</td>
        <td>'.$schoolAmphoe.' &nbsp;&nbsp;&nbsp; <span class="bold">จังหวัด</span> '.$schoolProvince.'</td>
    </tr>
    <tr>
        <td style="text-align: right; white-space: nowrap;" class="bold">สังกัด</td>
        <td colspan="3">'.$schoolArea.'</td>
    </tr>
    <tr>
        <td style="text-align: right; white-space: nowrap;" class="bold">ชั้น</td>
        <td>'.$fullLevelName.'</td>
        <td style="text-align: right; white-space: nowrap;" class="bold">ปีการศึกษา</td>
        <td>'.$year.'</td>
    </tr>
    <tr>
        <td style="text-align: right; white-space: nowrap;" class="bold">ครูประจำชั้น</td>
        <td colspan="3">'.$teacherName.'</td>
    </tr>
    <tr>
        <td style="text-align: right; white-space: nowrap;" class="bold">ผู้อำนวยการโรงเรียน</td>
        <td colspan="3">'.$directorName.'</td>
    </tr>
</table>

<table style="font-size: 12pt;">
    <thead>
        <tr>
            <th rowspan="2" style="width: 8%;">รหัสวิชา</th>
            <th rowspan="2" style="width: 20%;">รายวิชา</th>
            <th colspan="8" style="width: 24%;">จำนวนคนที่ได้ระดับผลการเรียน</th>
            <th rowspan="2" style="width: 20%;">ผลการประเมิน</th>
            <th rowspan="2" style="width: 7%;">ดี<br>เยี่ยม</th>
            <th rowspan="2" style="width: 7%;">ดี</th>
            <th rowspan="2" style="width: 7%;">ผ่าน</th>
            <th rowspan="2" style="width: 7%;">ไม่<br>ผ่าน</th>
        </tr>
        <tr>
            <th style="width: 3%;">4</th>
            <th style="width: 3%;">3.5</th>
            <th style="width: 3%;">3</th>
            <th style="width: 3%;">2.5</th>
            <th style="width: 3%;">2</th>
            <th style="width: 3%;">1.5</th>
            <th style="width: 3%;">1</th>
            <th style="width: 3%;">0</th>
        </tr>
    </thead>
    <tbody>
        '.$tbodyRows.'
    </tbody>
</table>';

$tNames = preg_split('/(และ|,)/', $teacherName);
$teachersList = array_filter(array_map('trim', $tNames));
if (empty($teachersList)) $teachersList = [''];

$signers = [];
$signers[] = ['title' => 'หัวหน้างานวิชาการ', 'name' => $academicHeadName];
foreach ($teachersList as $tName) {
    $signers[] = ['title' => 'ครูประจำชั้น', 'name' => $tName];
}

$html .= '<table class="signature-table" style="width: 100%; text-align: center;">';
$chunks = array_chunk($signers, 2);
foreach ($chunks as $chunk) {
    $sigHeaders = '';
    $sigNames = '';
    foreach ($chunk as $signer) {
        $sigHeaders .= '
        <td style="white-space: nowrap; text-align: right; padding-right: 5px;">ลงชื่อ</td>
        <td style="border-bottom: 1px dotted black; width: 25%;"></td>
        <td style="white-space: nowrap; text-align: left; padding-left: 5px;">'.$signer['title'].'</td>';
        
        $sigNames .= '
        <td></td>
        <td style="text-align: center;">('.$signer['name'].')</td>
        <td></td>';
    }
    // Pad if only 1 signer in this row
    if (count($chunk) == 1) {
        $sigHeaders .= '<td colspan="3" style="width: 50%;"></td>';
        $sigNames .= '<td colspan="3"></td>';
    }
    $html .= '<tr>'.$sigHeaders.'</tr>';
    $html .= '<tr>'.$sigNames.'</tr>';
}
$html .= '</table>';

$approvedHtml = 'อนุมัติผลการเรียน เมื่อวันที่ &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;';
$checkDate = $approved_date ?? $settings['approved_date'] ?? '';
if (!empty($checkDate)) {
    $ts = strtotime($checkDate);
    if ($ts) {
        $thaiMonths = [
            1 => 'มกราคม', 2 => 'กุมภาพันธ์', 3 => 'มีนาคม', 4 => 'เมษายน',
            5 => 'พฤษภาคม', 6 => 'มิถุนายน', 7 => 'กรกฎาคม', 8 => 'สิงหาคม',
            9 => 'กันยายน', 10 => 'ตุลาคม', 11 => 'พฤศจิกายน', 12 => 'ธันวาคม'
        ];
        $d = date('j', $ts);
        $m = (int)date('n', $ts);
        $y = date('Y', $ts) + 543;
        $approvedHtml = "อนุมัติผลการเรียน เมื่อวันที่ $d {$thaiMonths[$m]} พ.ศ. $y";
    }
}

$html .= '
<table class="signature-table" style="margin-top: 10px;">
    <tr>
        <td colspan="6" style="text-align: center;">
            ' . $approvedHtml . '
        </td>
    </tr>
    <tr>
        <td style="width: 25%;"></td>
        <td style="white-space: nowrap; text-align: right; padding-right: 10px;">ลงชื่อ</td>
        <td style="width: 30%; border-bottom: 1px dotted black;"></td>
        <td style="white-space: nowrap; text-align: left; padding-left: 10px;">ผู้อนุมัติ</td>
        <td style="width: 25%;"></td>
    </tr>
    <tr>
        <td></td>
        <td></td>
        <td>('.$directorName.')</td>
        <td></td>
        <td></td>
    </tr>
    <tr>
        <td colspan="5" style="text-align: center; line-height: 1.2;">
            '.$directorPosition.(!empty($directorActing) ? '<br>'.$directorActing : '').'
        </td>
    </tr>
</table>
';

if ($format === 'excel') {
    require_once BASE_PATH . '/vendor/autoload.php';
    
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    
    $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
    $spreadsheet->getDefaultStyle()->getFont()->setName('TH Sarabun PSK')->setSize(16);
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->getPageSetup()->setOrientation(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::ORIENTATION_PORTRAIT);
    $sheet->getPageSetup()->setPaperSize(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::PAPERSIZE_A4);
    
    // Set column widths
    $sheet->getColumnDimension('A')->setWidth(12);
    $sheet->getColumnDimension('B')->setWidth(30);
    foreach (['C','D','E','F','G','H','I','J'] as $col) {
        $sheet->getColumnDimension($col)->setWidth(6);
    }
    $sheet->getColumnDimension('K')->setWidth(25);
    foreach (['L','M','N','O'] as $col) {
        $sheet->getColumnDimension($col)->setWidth(9);
    }
    
    // Header
    $sheet->mergeCells('A1:O1');
    $sheet->setCellValue('A1', 'ปพ.5');
    $sheet->getStyle('A1')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT)->setVertical(\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER);
    $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(18);
    
    $sheet->mergeCells('A2:O2');
    $sheet->setCellValue('A2', '(ตราโรงเรียน)');
    $sheet->getStyle('A2')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER)->setVertical(\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER);
    $sheet->getRowDimension(2)->setRowHeight(40);
    
    $sheet->mergeCells('A3:O3');
    $sheet->setCellValue('A3', 'สมุดบันทึกการพัฒนาคุณภาพผู้เรียน');
    $sheet->getStyle('A3')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
    $sheet->getStyle('A3')->getFont()->setBold(true)->setSize(18);
    
    $sheet->mergeCells('A4:O4');
    $sheet->setCellValue('A4', "โรงเรียน $schoolName ตำบล $schoolTambon อำเภอ $schoolAmphoe จังหวัด $schoolProvince");
    $sheet->getStyle('A4')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
    
    $sheet->mergeCells('A5:O5');
    $sheet->setCellValue('A5', "สังกัด $schoolArea");
    $sheet->getStyle('A5')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
    
    $sheet->mergeCells('A6:O6');
    $sheet->setCellValue('A6', "ชั้น $level ปีการศึกษา $year");
    $sheet->getStyle('A6')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
    
    $sheet->mergeCells('A7:O7');
    $sheet->setCellValue('A7', "ครูประจำชั้น $teacherName");
    $sheet->getStyle('A7')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
    
    $sheet->mergeCells('A8:O8');
    $sheet->setCellValue('A8', "ผู้อำนวยการโรงเรียน $directorName");
    $sheet->getStyle('A8')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
    
    // Table Header
    $row = 10;
    $sheet->mergeCells("A$row:A" . ($row + 1));
    $sheet->setCellValue("A$row", "รหัสวิชา");
    $sheet->mergeCells("B$row:B" . ($row + 1));
    $sheet->setCellValue("B$row", "รายวิชาพื้นฐาน/เพิ่มเติม");
    
    $sheet->mergeCells("C$row:J$row");
    $sheet->setCellValue("C$row", "ระดับผลการเรียน");
    $sheet->setCellValue("C" . ($row + 1), "4");
    $sheet->setCellValue("D" . ($row + 1), "3.5");
    $sheet->setCellValue("E" . ($row + 1), "3");
    $sheet->setCellValue("F" . ($row + 1), "2.5");
    $sheet->setCellValue("G" . ($row + 1), "2");
    $sheet->setCellValue("H" . ($row + 1), "1.5");
    $sheet->setCellValue("I" . ($row + 1), "1");
    $sheet->setCellValue("J" . ($row + 1), "0");
    
    $sheet->mergeCells("K$row:K" . ($row + 1));
    $sheet->setCellValue("K$row", "ผลการประเมิน");
    
    $sheet->mergeCells("L$row:L" . ($row + 1));
    $sheet->setCellValue("L$row", "ดีเยี่ยม");
    $sheet->mergeCells("M$row:M" . ($row + 1));
    $sheet->setCellValue("M$row", "ดี");
    $sheet->mergeCells("N$row:N" . ($row + 1));
    $sheet->setCellValue("N$row", "ผ่าน");
    $sheet->mergeCells("O$row:O" . ($row + 1));
    $sheet->setCellValue("O$row", "ไม่ผ่าน");
    
    $sheet->getStyle("A$row:O" . ($row + 1))->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER)->setVertical(\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER);
    $sheet->getStyle("A$row:O" . ($row + 1))->getFont()->setBold(true);
    
    $row += 2;
    $startDataRow = $row;
    
    $excelRightSide = [
        ['label' => 'คุณลักษณะอันพึงประสงค์', 'cols' => [$charLevel3, $charLevel2, $charLevel1, $charLevel0]],
        ['label' => 'การอ่าน คิดวิเคราะห์ และเขียน', 'cols' => [$readLevel3, $readLevel2, $readLevel1, $readLevel0]],
        ['label' => 'ผลการประเมิน', 'label_colspan' => 3, 'label_align' => 'center bold', 'cols' => ['ผ่าน', 'ไม่ผ่าน']],
        ['label' => 'กิจกรรมพัฒนาผู้เรียน', 'label_colspan' => 3, 'cols' => [$totalStudents, '0']],
        ['label' => 'การอนุมัติผลการเรียน', 'label_colspan' => 2, 'label_align' => 'center bold', 'cols' => ['ชาย', 'หญิง', 'รวม']],
        ['label' => 'จำนวนนักเรียนในบัญชี', 'label_colspan' => 2, 'cols' => [$maleCount, $femaleCount, $totalStudents]],
        ['label' => 'จำนวนนักเรียนที่เข้าระหว่างปี', 'label_colspan' => 2, 'cols' => ['', '', '']],
        ['label' => 'จำนวนนักเรียนที่ออกระหว่างปี', 'label_colspan' => 2, 'cols' => ['', '', '']],
        ['label' => 'จำนวนนักเรียนที่ตัดสินให้ซ้ำชั้น', 'label_colspan' => 2, 'cols' => ['', '', '']],
        ['label' => 'จำนวนนักเรียนที่ตัดสินให้เลื่อนชั้นปลายปี', 'label_colspan' => 2, 'cols' => [$maleCount, $femaleCount, $totalStudents]]
    ];
    
    $maxRows = max(count($classSubjects), count($excelRightSide));
    
    for ($i = 0; $i < $maxRows; $i++) {
        $subj = $classSubjects[$i] ?? null;
        $rSide = $excelRightSide[$i] ?? null;
        
        if ($subj) {
            $sheet->setCellValue("A$row", $subj['code'] ?? '');
            $sheet->setCellValue("B$row", $subj['name'] ?? '');
            $sheet->getStyle("A$row")->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
        }
        
        if ($rSide) {
            $colspan = $rSide['label_colspan'] ?? 1;
            if ($colspan > 1) {
                $cols = ['K', 'L', 'M', 'N', 'O'];
                $endCol = $cols[$colspan - 1];
                $sheet->mergeCells("K$row:$endCol$row");
            }
            $sheet->setCellValue("K$row", $rSide['label']);
            if (isset($rSide['label_align']) && strpos($rSide['label_align'], 'center') !== false) {
                $sheet->getStyle("K$row")->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            }
            if (isset($rSide['label_align']) && strpos($rSide['label_align'], 'bold') !== false) {
                $sheet->getStyle("K$row")->getFont()->setBold(true);
            }
            
            $colLetters = ['L', 'M', 'N', 'O'];
            $cIdx = ($rSide['label_colspan'] ?? 1) - 1; 
            foreach ($rSide['cols'] as $val) {
                if ($cIdx < 4) {
                    $c = $colLetters[$cIdx];
                    $sheet->setCellValue("$c$row", $val);
                    $sheet->getStyle("$c$row")->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
                    if (isset($rSide['label_align']) && strpos($rSide['label_align'], 'bold') !== false) {
                        $sheet->getStyle("$c$row")->getFont()->setBold(true);
                    }
                }
                $cIdx++;
            }
        }
        $row++;
    }
    
    while ($row < $startDataRow + 15) {
        $row++;
    }
    
    // Draw Borders
    $styleArray = [
        'borders' => [
            'allBorders' => [
                'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
            ],
        ],
    ];
    $sheet->getStyle("A10:O" . ($row - 1))->applyFromArray($styleArray);
    
    // Signatures (match HTML logic)
    $row += 2;
    
    $tNames = preg_split('/(และ|,)/', $teacherName);
    $teachersList = array_filter(array_map('trim', $tNames));
    if (empty($teachersList)) $teachersList = [''];
    
    $signers = [];
    $signers[] = ['title' => 'หัวหน้างานวิชาการ', 'name' => $academicHeadName];
    foreach ($teachersList as $tName) {
        $signers[] = ['title' => 'ครูประจำชั้น', 'name' => $tName];
    }
    
    $chunks = array_chunk($signers, 2);
    foreach ($chunks as $chunk) {
        // Sign line
        if (isset($chunk[0])) {
            $sheet->mergeCells("B$row:F$row");
            $sheet->setCellValue("B$row", "ลงชื่อ.........................................................." . $chunk[0]['title']);
            $sheet->getStyle("B$row")->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
        }
        if (isset($chunk[1])) {
            $sheet->mergeCells("J$row:O$row");
            $sheet->setCellValue("J$row", "ลงชื่อ.........................................................." . $chunk[1]['title']);
            $sheet->getStyle("J$row")->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
        }
        $row++;
        
        // Name line
        if (isset($chunk[0])) {
            $sheet->mergeCells("B$row:F$row");
            $sheet->setCellValue("B$row", "( " . $chunk[0]['name'] . " )");
            $sheet->getStyle("B$row")->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
        }
        if (isset($chunk[1])) {
            $sheet->mergeCells("J$row:O$row");
            $sheet->setCellValue("J$row", "( " . $chunk[1]['name'] . " )");
            $sheet->getStyle("J$row")->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
        }
        $row += 2; // Space for next row of signers
    }
    
    $row++;
    
    // Director Signature block
    $approvedHtmlStr = 'อนุมัติผลการเรียน เมื่อวันที่ ........................................................................';
    $checkDate = $approved_date ?? $settings['approved_date'] ?? '';
    if (!empty($checkDate)) {
        $ts = strtotime($checkDate);
        if ($ts) {
            $thaiMonths = [
                1 => 'มกราคม', 2 => 'กุมภาพันธ์', 3 => 'มีนาคม', 4 => 'เมษายน',
                5 => 'พฤษภาคม', 6 => 'มิถุนายน', 7 => 'กรกฎาคม', 8 => 'สิงหาคม',
                9 => 'กันยายน', 10 => 'ตุลาคม', 11 => 'พฤศจิกายน', 12 => 'ธันวาคม'
            ];
            $d = date('j', $ts);
            $m = (int)date('n', $ts);
            $y = date('Y', $ts) + 543;
            $approvedHtmlStr = "อนุมัติผลการเรียน เมื่อวันที่ $d {$thaiMonths[$m]} พ.ศ. $y";
        }
    }
    
    $sheet->mergeCells("A$row:O$row");
    $sheet->setCellValue("A$row", $approvedHtmlStr);
    $sheet->getStyle("A$row")->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
    
    $row += 2;
    $sheet->mergeCells("E$row:K$row");
    $sheet->setCellValue("E$row", "ลงชื่อ..........................................................ผู้อนุมัติ");
    $sheet->getStyle("E$row")->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
    
    $row++;
    $sheet->mergeCells("E$row:K$row");
    $sheet->setCellValue("E$row", "( " . $directorName . " )");
    $sheet->getStyle("E$row")->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
    
    $row++;
    $sheet->mergeCells("E$row:K$row");
    $posStr = trim($directorPosition);
    if (!empty($directorActing)) {
        $posStr = trim($directorActing) . " " . $posStr;
    }
    $sheet->setCellValue("E$row", $posStr);
    $sheet->getStyle("E$row")->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
    
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="PP5_Cover_'.$level.'_'.$room.'.xlsx"');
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
    'format' => 'A4',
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
$mpdf->Output('PP5_Cover_'.$level.'_'.$room.'.pdf', \Mpdf\Output\Destination::INLINE);
exit;
