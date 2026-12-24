<?php
$thaiMonths = [
    1 => 'มกราคม', 2 => 'กุมภาพันธ์', 3 => 'มีนาคม', 4 => 'เมษายน',
    5 => 'พฤษภาคม', 6 => 'มิถุนายน', 7 => 'กรกฎาคม', 8 => 'สิงหาคม',
    9 => 'กันยายน', 10 => 'ตุลาคม', 11 => 'พฤศจิกายน', 12 => 'ธันวาคม'
];
$thaiMonthName = $thaiMonths[(int)$month] ?? '';
$thaiYear = (int)$year + 543;
$daysInMonth = (int)date('t', strtotime($yearMonth . '-01'));

$html = '<style>
    body { font-family: "thsarabun", sans-serif; font-size: 14pt; }
    .text-center { text-align: center; }
    .text-right { text-align: right; }
    .bold { font-weight: bold; }
    table { width: 100%; border-collapse: collapse; margin-top: 10px; }
    table, th, td { border: 1px solid black; }
    th, td { padding: 4px; }
    .header-text { text-align: center; font-size: 16pt; font-weight: bold; margin-bottom: 10px; }
    .holiday { background-color: #f0f0f0; }
    .stat-col { text-align: center; font-size: 12pt; }
    .status-text { font-size: 11pt; }
    .status-yes { color: black; }
    .status-no { color: #721c24; }
</style>';

$html .= '<div class="header-text">รายงานการแปรงฟัน - ชั้น ' . htmlspecialchars($classroom['level']) . '/' . htmlspecialchars($classroom['room']) . '</div>';
$html .= '<div class="text-center">ประจำเดือน ' . htmlspecialchars($thaiMonthName) . ' พ.ศ. ' . htmlspecialchars((string)$thaiYear) . ' (ภาคเรียนที่ ' . htmlspecialchars((string)$semester) . '/' . htmlspecialchars((string)$academicYear) . ')</div>';

$html .= '<table>
    <thead>
        <tr>
            <th rowspan="2" style="width: 4%;">เลขที่</th>
            <th rowspan="2" style="width: 15%;">ชื่อ - สกุล</th>';

for ($d = 1; $d <= $daysInMonth; $d++) {
    $dateStr = sprintf('%04d-%02d-%02d', $year, $month, $d);
    
    // Check outside term
    $isOutsideTerm = false;
    if (!empty($currentTerm['start_date']) && $dateStr < $currentTerm['start_date']) $isOutsideTerm = true;
    if (!empty($currentTerm['end_date']) && $dateStr > $currentTerm['end_date']) $isOutsideTerm = true;
    
    $isHoliday = isset($holidays[$d]);
    $dayOfWeek = date('w', strtotime($dateStr));
    $isWeekend = ($dayOfWeek == 0 || $dayOfWeek == 6);
    
    $bgClass = ($isHoliday || $isWeekend || $isOutsideTerm) ? 'holiday' : '';
    $html .= '<th class="' . $bgClass . '" style="width: 2.2%; font-size: 11pt;">' . $d . '</th>';
}

$html .= '<th colspan="2">สรุป</th>
        </tr>
        <tr>';
        
for ($d = 1; $d <= $daysInMonth; $d++) {
    $dateStr = sprintf('%04d-%02d-%02d', $year, $month, $d);
    
    // Check outside term
    $isOutsideTerm = false;
    if (!empty($currentTerm['start_date']) && $dateStr < $currentTerm['start_date']) $isOutsideTerm = true;
    if (!empty($currentTerm['end_date']) && $dateStr > $currentTerm['end_date']) $isOutsideTerm = true;
    
    $isHoliday = isset($holidays[$d]);
    $dayOfWeek = date('w', strtotime($dateStr));
    $isWeekend = ($dayOfWeek == 0 || $dayOfWeek == 6);
    $bgClass = ($isHoliday || $isWeekend || $isOutsideTerm) ? 'holiday' : '';
    $html .= '<th class="' . $bgClass . '" style="font-size: 10pt;">' . ($isHoliday ? 'H' : '') . '</th>';
}

$html .= '<th class="stat-col" style="width: 6%;">แปรง</th>
          <th class="stat-col" style="width: 6%;">ไม่แปรง</th>
        </tr>
    </thead>
    <tbody>';

foreach ($studentsInRoom as $index => $st) {
    $no = $index + 1;
    $sid = $st['id'];
    $name = htmlspecialchars($st['full_name']);
    
    $html .= '<tr>';
    $html .= '<td class="text-center">' . $no . '</td>';
    $html .= '<td>' . $name . '</td>';
    
    $yes = 0;
    $no_count = 0;

    for ($d = 1; $d <= $daysInMonth; $d++) {
        $dateStr = sprintf('%04d-%02d-%02d', $year, $month, $d);
        
        // Check outside term
        $isOutsideTerm = false;
        if (!empty($currentTerm['start_date']) && $dateStr < $currentTerm['start_date']) $isOutsideTerm = true;
        if (!empty($currentTerm['end_date']) && $dateStr > $currentTerm['end_date']) $isOutsideTerm = true;
        
        $isHoliday = isset($holidays[$d]);
        $dayOfWeek = date('w', strtotime($dateStr));
        $isWeekend = ($dayOfWeek == 0 || $dayOfWeek == 6);
        $bgClass = ($isHoliday || $isWeekend || $isOutsideTerm) ? 'holiday' : '';
        
        $status = isset($attendanceData[$sid]) && isset($attendanceData[$sid][$d]) ? $attendanceData[$sid][$d] : '';
        
        $symbol = '';
        $cssClass = '';
        if ($status === '/') {
            $symbol = '/';
            $cssClass = 'status-yes';
            $yes++;
        } elseif (strtolower($status) === 'x') {
            $symbol = 'x';
            $cssClass = 'status-no';
            $no_count++;
        } elseif ($status === '-') {
            $symbol = '-';
        }

        $html .= '<td class="text-center ' . $bgClass . ' status-text ' . $cssClass . '">' . $symbol . '</td>';
    }
    
    $html .= '<td class="text-center bold">' . $yes . '</td>';
    $html .= '<td class="text-center bold">' . $no_count . '</td>';
    $html .= '</tr>';
}

$html .= '</tbody></table>';

// Footer info
$html .= '<div style="margin-top: 15px; font-size: 12pt;">
    <strong>สัญลักษณ์:</strong> <span class="status-yes">/ (แปรงฟัน)</span>, 
    <span class="status-no">x (ไม่แปรงฟัน)</span>,
    <span style="color: #666;">- (ไม่มาเรียน)</span>,
    <span style="color: #666;">H (วันหยุด)</span>
</div>';

$pdfFormat = 'A4';
$pdfOrientation = 'L'; // Landscape
$filename = 'Toothbrush_' . $classroom['level'] . '_' . $classroom['room'] . '_' . $yearMonth;
$format = $_GET['format'] ?? 'pdf';
require BASE_PATH . '/views/pp5/print/export_helper.php';
