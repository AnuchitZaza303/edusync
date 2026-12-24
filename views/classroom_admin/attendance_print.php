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
    .holiday { background-color: #f0f0f0; }
    .stat-col { text-align: center; font-size: 12pt; }
    .status-text { font-size: 11pt; }
    .status-present { color: black; }
    .status-leave { color: #856404; }
    .status-sick { color: #0c5460; }
    .status-absent { color: #721c24; }
    .status-late { color: #d39e00; }
</style>';

$html .= '<div class="header-text">รายงานการมาเรียน - ชั้น ' . htmlspecialchars($classroom['level']) . '/' . htmlspecialchars($classroom['room']) . '</div>';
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

$html .= '<th colspan="5">สรุป</th>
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

$html .= '<th class="stat-col" style="width: 4%;">มา</th>
          <th class="stat-col" style="width: 4%;">ลา</th>
          <th class="stat-col" style="width: 4%;">ป่วย</th>
          <th class="stat-col" style="width: 4%;">ขาด</th>
          <th class="stat-col" style="width: 4%;">สาย</th>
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
    
    $present = 0;
    $leave = 0;
    $sick = 0;
    $absent = 0;
    $late = 0;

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
            $cssClass = 'status-present';
            $present++;
        } elseif ($status === 'ล') {
            $symbol = 'ล';
            $cssClass = 'status-leave';
            $leave++;
        } elseif ($status === 'ป') {
            $symbol = 'ป';
            $cssClass = 'status-sick';
            $sick++;
        } elseif ($status === 'ข') {
            $symbol = 'ข';
            $cssClass = 'status-absent';
            $absent++;
        } elseif ($status === 'ส') {
            $symbol = 'ส';
            $cssClass = 'status-late';
            $late++;
        }

        $html .= '<td class="text-center ' . $bgClass . ' status-text ' . $cssClass . '">' . $symbol . '</td>';
    }
    
    $html .= '<td class="text-center bold">' . ($present + $late) . '</td>';
    $html .= '<td class="text-center bold">' . $leave . '</td>';
    $html .= '<td class="text-center bold">' . $sick . '</td>';
    $html .= '<td class="text-center bold">' . $absent . '</td>';
    $html .= '<td class="text-center bold">' . $late . '</td>';
    $html .= '</tr>';
}

$html .= '</tbody></table>';

// Footer info
$html .= '<div style="margin-top: 15px; font-size: 12pt;">
    <strong>สัญลักษณ์:</strong> <span class="status-present">/ (มา)</span>, 
    <span class="status-leave">ล (ลากิจ)</span>, 
    <span class="status-sick">ป (ป่วย)</span>, 
    <span class="status-absent">ข (ขาด)</span>, 
    <span class="status-late">ส (สาย)</span>,
    <span style="color: #666;">H (วันหยุด)</span>
</div>';

$pdfFormat = 'A4';
$pdfOrientation = 'L'; // Landscape
$filename = 'Attendance_' . $classroom['level'] . '_' . $classroom['room'] . '_' . $yearMonth;
$format = 'pdf'; // Default to pdf
require BASE_PATH . '/views/pp5/print/export_helper.php';
