<?php
$html = '<style>
    body { font-family: "thsarabun", sans-serif; font-size: 11pt; }
    .text-center { text-align: center; }
    .text-right { text-align: right; }
    .bold { font-weight: bold; }
    table { width: 100%; border-collapse: collapse; margin-top: 10px; }
    table, th, td { border: 1px solid black; }
    th, td { padding: 4px; }
    .header-text { text-align: center; font-size: 16pt; font-weight: bold; margin-bottom: 5px; }
    .day-col { width: 20px; text-align: center; }
    .stat-col { width: 25px; text-align: center; }
    .bg-gray { background-color: #d3d3d3; }
    .bg-darkgray { background-color: #888888; }
    .page-break { page-break-after: always; }
</style>';

$months = $attendanceSemesterSummary['months'];
$mIndex = 0;
$mCount = count($months);

foreach ($months as $ym => $mInfo) {
    $mIndex++;
    
    $html .= '<div class="header-text">สรุปเวลาเรียน ปพ.5 - ชั้น '.$level.'/'.$room.' (ประจำเดือน '.$mInfo['short_name'].')</div>';
    $html .= '<div class="text-right">ภาคเรียนที่ '.$semester.' ปีการศึกษา '.$year.'</div>';
    
    $html .= '<table>
        <thead>
            <tr>
                <th rowspan="2" style="width: 3%;">เลขที่</th>
                <th rowspan="2" style="width: 7%;">รหัส</th>
                <th rowspan="2" style="width: 15%;">ชื่อ - สกุล</th>';
    
    $dim = count($mInfo['dates']);
    $html .= '<th colspan="'.$dim.'">วันที่</th>';
    $html .= '<th colspan="6">สรุป</th>';
    $html .= '</tr><tr>';
    
    foreach ($mInfo['dates'] as $d => $dMeta) {
        $class = '';
        if ($dMeta['is_out_of_term']) {
            $class = 'bg-darkgray';
        } elseif ($dMeta['is_weekend'] || $dMeta['is_holiday']) {
            $class = 'bg-gray';
        }
        $html .= '<th class="day-col '.$class.'">'.$d.'</th>';
    }
    $html .= '<th class="stat-col">มา</th><th class="stat-col">กิจกรรม</th><th class="stat-col">ลา</th><th class="stat-col">ป่วย</th><th class="stat-col">ขาด</th><th class="stat-col">สาย</th>';
    $html .= '</tr></thead><tbody>';
    
    foreach ($students as $index => $st) {
        $no = $st['raw_data']['เลขที่'] ?? ($index + 1);
        $stId = $st['student_id'] ?? '';
        $name = ($st['prefix'] ?? '') . ' ' . ($st['first_name'] ?? '') . ' ' . ($st['last_name'] ?? '');
        
        $sid = (string)$st['_id'];
        $stuStat = $attendanceSemesterSummary['students'][$sid] ?? [];
        $monthsData = $stuStat['months'] ?? [];
        $mStat = $monthsData[$ym] ?? ['opened'=>0, 'present'=>0, 'leave'=>0, 'sick'=>0, 'absent'=>0, 'late'=>0, 'activity'=>0, 'daily_records'=>[]];
        $dailyRecords = $mStat['daily_records'] ?? [];
        
        $html .= '<tr>';
        $html .= '<td class="text-center">'.$no.'</td>';
        $html .= '<td class="text-center">'.$stId.'</td>';
        $html .= '<td>'.$name.'</td>';
        
        foreach ($mInfo['dates'] as $d => $dMeta) {
            $class = '';
            if ($dMeta['is_out_of_term']) {
                $class = 'bg-darkgray';
            } elseif ($dMeta['is_weekend'] || $dMeta['is_holiday']) {
                $class = 'bg-gray';
            }
            
            $sym = '';
            if (!empty($dailyRecords[$d])) {
                $sym = $dailyRecords[$d];
            }
            $html .= '<td class="text-center '.$class.'">'.$sym.'</td>';
        }
        
        $mPresentLate = $mStat['present'] + $mStat['late'];
        $html .= '<td class="text-center bold">'.$mPresentLate.'</td>';
        $html .= '<td class="text-center">'.($mStat['activity'] ?? 0).'</td>';
        $html .= '<td class="text-center">'.$mStat['leave'].'</td>';
        $html .= '<td class="text-center">'.$mStat['sick'].'</td>';
        $html .= '<td class="text-center">'.$mStat['absent'].'</td>';
        $html .= '<td class="text-center">'.$mStat['late'].'</td>';
        
        $html .= '</tr>';
    }
    
    $html .= '</tbody></table>';
    
    // Add summary page for entire semester at the very end, or just end.
    if ($mIndex < $mCount) {
        if ($format === 'excel') {
            $html .= '<br><br>';
        } else {
            $html .= '<pagebreak />';
        }
    }
}

// Add an overall summary page for the semester
if ($format === 'excel') {
    $html .= '<br><br>';
} else {
    $html .= '<pagebreak />';
}

$html .= '<div class="header-text">สรุปเวลาเรียน ปพ.5 - ชั้น '.$level.'/'.$room.' (รวมภาคเรียน)</div>';
$html .= '<div class="text-right">ภาคเรียนที่ '.$semester.' ปีการศึกษา '.$year.'</div>';
$html .= '<table>
    <thead>
        <tr>
            <th style="width: 5%;">เลขที่</th>
            <th style="width: 15%;">รหัส</th>
            <th style="width: 30%;">ชื่อ - สกุล</th>
            <th>มา</th>
            <th>กิจกรรม</th>
            <th>ลา</th>
            <th>ป่วย</th>
            <th>ขาด</th>
            <th>สาย</th>
        </tr>
    </thead>
    <tbody>';

foreach ($students as $index => $st) {
    $no = $st['raw_data']['เลขที่'] ?? ($index + 1);
    $stId = $st['student_id'] ?? '';
    $name = ($st['prefix'] ?? '') . ' ' . ($st['first_name'] ?? '') . ' ' . ($st['last_name'] ?? '');
    
    $sid = (string)$st['_id'];
    $stuStat = $attendanceSemesterSummary['students'][$sid] ?? [];
    
    $totalLeave = 0;
    $totalSick = 0;
    $totalAbsent = 0;
    $totalLate = 0;
    $totalPresentLate = 0;
    $totalActivity = 0;

    $monthsData = $stuStat['months'] ?? [];
    foreach ($months as $ym => $mInfo) {
        $mStat = $monthsData[$ym] ?? ['opened'=>0, 'present'=>0, 'leave'=>0, 'sick'=>0, 'absent'=>0, 'late'=>0, 'activity'=>0];
        $mPresentLate = $mStat['present'] + $mStat['late'];
        $totalPresentLate += $mPresentLate;
        $totalActivity += ($mStat['activity'] ?? 0);
        $totalLeave += $mStat['leave'];
        $totalSick += $mStat['sick'];
        $totalAbsent += $mStat['absent'];
        $totalLate += $mStat['late'];
    }

    $html .= '<tr>';
    $html .= '<td class="text-center">'.$no.'</td>';
    $html .= '<td class="text-center">'.$stId.'</td>';
    $html .= '<td>'.$name.'</td>';
    $html .= '<td class="text-center bold">'.$totalPresentLate.'</td>';
    $html .= '<td class="text-center bold">'.$totalActivity.'</td>';
    $html .= '<td class="text-center bold">'.$totalLeave.'</td>';
    $html .= '<td class="text-center bold">'.$totalSick.'</td>';
    $html .= '<td class="text-center bold">'.$totalAbsent.'</td>';
    $html .= '<td class="text-center bold">'.$totalLate.'</td>';
    $html .= '</tr>';
}
$html .= '</tbody></table>';


$pdfFormat = 'A4';
$pdfOrientation = 'L'; // Landscape
$filename = 'PP5_Attendance_'.$level.'_'.$room;
require BASE_PATH . '/views/pp5/print/export_helper.php';

