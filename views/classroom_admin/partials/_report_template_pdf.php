<?php
/**
 * HTML Template สำหรับสร้าง PDF ด้วย mPDF
 */

$thaiMonths = [
    '01' => 'มกราคม', '02' => 'กุมภาพันธ์', '03' => 'มีนาคม', '04' => 'เมษายน',
    '05' => 'พฤษภาคม', '06' => 'มิถุนายน', '07' => 'กรกฎาคม', '08' => 'สิงหาคม',
    '09' => 'กันยายน', '10' => 'ตุลาคม', '11' => 'พฤศจิกายน', '12' => 'ธันวาคม'
];
$parts = explode('-', (string)$yearMonth);
$monthName = $thaiMonths[$parts[1] ?? '01'] ?? ($parts[1] ?? '');
$yearThai = (int)($parts[0] ?? date('Y')) + 543;
$esc = static fn($v): string => htmlspecialchars(is_scalar($v) ? (string)$v : '', ENT_QUOTES, 'UTF-8');

$studentCount = count($students ?? []);
$isLandscape = ($reportType !== 'growth');
$effectiveRows = $studentCount + ($reportType === 'savings' ? 1 : 0);

if ($isLandscape) {
    if ($effectiveRows <= 10) {
        $fontSize = '14.5pt';
        $cellPadding = '4.8px 2px';
        $titleFontSize = '19pt';
        $subTitleFontSize = '14.5pt';
        $logoHeight = '38px';
        $subHeaderFontSize = '12.5pt';
        $sigFontSize = '14pt';
        $sigMarginTop = '24px';
        $sigSubFontSize = '11.5pt';
        $headerMarginBottom = '5px';
    } elseif ($effectiveRows <= 15) {
        $fontSize = '14pt';
        $cellPadding = '3.6px 1.5px';
        $titleFontSize = '18pt';
        $subTitleFontSize = '14pt';
        $logoHeight = '36px';
        $subHeaderFontSize = '12pt';
        $sigFontSize = '13.5pt';
        $sigMarginTop = '18px';
        $sigSubFontSize = '11pt';
        $headerMarginBottom = '4px';
    } elseif ($effectiveRows <= 19) {
        $fontSize = '12.5pt';
        $cellPadding = '2.6px 1.2px';
        $titleFontSize = '17pt';
        $subTitleFontSize = '13.5pt';
        $logoHeight = '34px';
        $subHeaderFontSize = '11.5pt';
        $sigFontSize = '12.5pt';
        $sigMarginTop = '12px';
        $sigSubFontSize = '10.5pt';
        $headerMarginBottom = '3px';
    } elseif ($effectiveRows <= 23) {
        $fontSize = '11.5pt';
        $cellPadding = '1.8px 1px';
        $titleFontSize = '16pt';
        $subTitleFontSize = '12.5pt';
        $logoHeight = '32px';
        $subHeaderFontSize = '10.5pt';
        $sigFontSize = '11.5pt';
        $sigMarginTop = '8px';
        $sigSubFontSize = '10pt';
        $headerMarginBottom = '3px';
    } elseif ($effectiveRows <= 28) {
        $fontSize = '10.5pt';
        $cellPadding = '1.2px 0.8px';
        $titleFontSize = '15pt';
        $subTitleFontSize = '12pt';
        $logoHeight = '28px';
        $subHeaderFontSize = '10pt';
        $sigFontSize = '10.5pt';
        $sigMarginTop = '5px';
        $sigSubFontSize = '9.5pt';
        $headerMarginBottom = '2px';
    } else {
        $fontSize = '9.5pt';
        $cellPadding = '0.8px 0.5px';
        $titleFontSize = '14pt';
        $subTitleFontSize = '11pt';
        $logoHeight = '26px';
        $subHeaderFontSize = '9pt';
        $sigFontSize = '10pt';
        $sigMarginTop = '4px';
        $sigSubFontSize = '9pt';
        $headerMarginBottom = '2px';
    }
} else {
    if ($studentCount <= 12) {
        $fontSize = '14pt';
        $cellPadding = '5.5px 3px';
        $titleFontSize = '19pt';
        $subTitleFontSize = '14.5pt';
        $logoHeight = '40px';
        $sigFontSize = '14pt';
        $sigMarginTop = '24px';
        $sigSubFontSize = '12pt';
        $headerMarginBottom = '8px';
        $directorPaddingTop = '32px';
    } elseif ($studentCount <= 18) {
        $fontSize = '13pt';
        $cellPadding = '4px 2.5px';
        $titleFontSize = '18pt';
        $subTitleFontSize = '14pt';
        $logoHeight = '36px';
        $sigFontSize = '13pt';
        $sigMarginTop = '16px';
        $sigSubFontSize = '11pt';
        $headerMarginBottom = '6px';
        $directorPaddingTop = '26px';
    } elseif ($studentCount <= 25) {
        $fontSize = '11.5pt';
        $cellPadding = '2.5px 2px';
        $titleFontSize = '16pt';
        $subTitleFontSize = '13pt';
        $logoHeight = '32px';
        $sigFontSize = '11.5pt';
        $sigMarginTop = '10px';
        $sigSubFontSize = '10.5pt';
        $headerMarginBottom = '4px';
        $directorPaddingTop = '18px';
    } else {
        $fontSize = '10pt';
        $cellPadding = '1.5px 1.5px';
        $titleFontSize = '15pt';
        $subTitleFontSize = '12pt';
        $logoHeight = '28px';
        $sigFontSize = '10.5pt';
        $sigMarginTop = '6px';
        $sigSubFontSize = '9.5pt';
        $headerMarginBottom = '3px';
        $directorPaddingTop = '12px';
    }
}
$directorPaddingTop = $directorPaddingTop ?? '15px';
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>รายงานสรุป</title>
    <style>
        body {
            font-family: "thsarabun", sans-serif;
            font-size: <?= $fontSize ?>;
            line-height: 1.15;
        }
        h1, h2, h3 {
            text-align: center;
            margin: 2px 0;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 0;
        }
        th, td {
            border: 1px solid #000;
            padding: <?= $cellPadding ?>;
            text-align: center;
            line-height: 1.15;
        }
        th {
            background-color: #f2f2f2;
            font-weight: bold;
        }
        .text-left {
            text-align: left;
        }
        .header-info {
            text-align: center;
        }
    </style>
</head>
<body>
    <div style="text-align: center; margin-bottom: <?= $headerMarginBottom ?>;">
        <?php 
        $title = 'รายงานสรุป';
        if ($reportType === 'attendance') {
            $title = 'บันทึกการมาเรียน';
        } else {
            $titles = [
                'milk' => 'บันทึกการดื่มนม',
                'lunch' => 'บันทึกการรับประทานอาหารกลางวัน',
                'toothbrush' => 'บันทึกการแปรงฟัน',
                'savings' => 'บันทึกการออมเงิน',
                'growth' => 'บันทึกน้ำหนักและส่วนสูง'
            ];
            if (isset($titles[$reportType])) {
                $title = $titles[$reportType];
            }
        }
        ?>
        <table style="border: none; width: 100%; margin: 0; padding: 0;">
            <tr>
                <td style="border: none; text-align: center; vertical-align: middle; padding: 0;">
                    <?php
                    $schoolLogoPath = !empty($settings['school_logo'])
                        ? (BASE_PATH . '/' . ltrim((string)$settings['school_logo'], '/'))
                        : '';
                    if ($schoolLogoPath !== '' && is_file($schoolLogoPath)):
                    ?>
                        <img src="<?= $esc($schoolLogoPath) ?>" style="height: <?= $logoHeight ?>; vertical-align: middle; margin-right: 6px;">
                    <?php endif; ?>
                    <span style="font-size: <?= $titleFontSize ?>; font-weight: bold; vertical-align: middle;">
                        <?= htmlspecialchars($title) ?>
                    </span>
                </td>
            </tr>
        </table>
        
        <div style="font-size: <?= $subTitleFontSize ?>; margin-top: 2px; line-height: 1.15;">
            โรงเรียน<?= htmlspecialchars($settings['school_name'] ?? '') ?> 
            สังกัด<?= htmlspecialchars($settings['school_affiliation'] ?? '') ?>
        </div>
        
        <div class="header-info" style="margin-top: 2px; margin-bottom: <?= $headerMarginBottom ?>; font-size: <?= $subTitleFontSize ?>; line-height: 1.15;">
            <?php 
            $levelStr = $classroom['level'] ?? '';
            $levelStr = str_replace('ป.', 'ประถมศึกษาปีที่ ', $levelStr);
            $levelStr = str_replace('ม.', 'มัธยมศึกษาปีที่ ', $levelStr);
            $levelStr = str_replace('อ.', 'อนุบาลปีที่ ', $levelStr);
            ?>
            ระดับชั้น<?= htmlspecialchars($levelStr) ?>/<?= htmlspecialchars($classroom['room'] ?? '') ?> &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
            ปีการศึกษา <?= htmlspecialchars($academicYear ?? $yearThai) ?>
        </div>
    </div>

    <?php if ($reportType !== 'growth'): ?>
        <?php
        $actionLabel = '';
        $noActionLabel = '';
        if ($reportType === 'milk') {
            $actionLabel = 'ดื่ม';
            $noActionLabel = 'ไม่ดื่ม';
        } elseif ($reportType === 'lunch') {
            $actionLabel = 'ทาน';
            $noActionLabel = 'ไม่ทาน';
        } elseif ($reportType === 'toothbrush') {
            $actionLabel = 'แปรง';
            $noActionLabel = 'ไม่แปรง';
        }
        $summaryColspan = ($reportType === 'attendance') ? 4 : 3;
        if ($reportType === 'savings') {
            $summaryColspan = 1;
        }
        ?>
        <table style="width: 100%; margin-top: 2px; font-size: <?= $fontSize ?>; table-layout: fixed; border-collapse: collapse;">
            <thead>
                <tr>
                    <th rowspan="3" width="3%">ที่</th>
                    <th rowspan="3" width="16%">ชื่อ - สกุล</th>
                    <th colspan="<?= $daysInMonth ?>">ภาคเรียนที่ <?= htmlspecialchars($semester) ?> &nbsp;&nbsp;&nbsp;&nbsp; เดือน <?= $monthName ?> &nbsp;&nbsp;&nbsp;&nbsp; พ.ศ. <?= $yearThai ?></th>
                    <th rowspan="3" width="3%">รวม<br>เวลา</th>
                    <th colspan="<?= $summaryColspan ?>" width="12%">สรุปผลรายเดือน</th>
                </tr>
                <tr>
                    <?php 
                    $dayWidth = round(66 / $daysInMonth, 2);
                    for($d=1; $d<=$daysInMonth; $d++): ?>
                        <th width="<?= $dayWidth ?>%"><?= $d ?></th>
                    <?php endfor; ?>
                    <th colspan="<?= $summaryColspan ?>"><?= $monthName ?></th>
                </tr>
                <tr>
                    <?php 
                    $thaiDays = ['อา', 'จ', 'อ', 'พ', 'พฤ', 'ศ', 'ส'];
                    for($d=1; $d<=$daysInMonth; $d++): 
                        $timestamp = mktime(0, 0, 0, $month, $d, $year);
                        $dayOfWeek = date('w', $timestamp);
                    ?>
                        <th><?= $thaiDays[$dayOfWeek] ?></th>
                    <?php endfor; ?>
                    
                    <?php if ($reportType === 'attendance'): ?>
                        <th width="3%">มา</th>
                        <th width="3%">ป่วย</th>
                        <th width="3%">ลา</th>
                        <th width="3%">ขาด</th>
                    <?php elseif ($reportType === 'savings'): ?>
                        <th width="12%" style="font-size: <?= $subHeaderFontSize ?>;">รวมเงิน (บาท)</th>
                    <?php else: ?>
                        <th width="4%" style="font-size: <?= $subHeaderFontSize ?>;"><?= $actionLabel ?></th>
                        <th width="4%" style="font-size: <?= $subHeaderFontSize ?>;"><?= $noActionLabel ?></th>
                        <th width="4%" style="font-size: <?= $subHeaderFontSize ?>;">ขาด</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php 
                $i = 1; 
                $totalOpenedDays = 0;
                $dailyTotals = array_fill(1, $daysInMonth, 0);
                $grandTotalSavings = 0;
                
                for($d=1; $d<=$daysInMonth; $d++) {
                    $timestamp = mktime(0, 0, 0, $month, $d, $year);
                    $currentDateStr = date('Y-m-d', $timestamp);
                    $dayOfWeek = date('w', $timestamp);
                    $isWeekend = ($dayOfWeek == 0 || $dayOfWeek == 6);
                    
                    $outOfTerm = false;
                    if (!empty($term_start_date) && $currentDateStr < $term_start_date) $outOfTerm = true;
                    if (!empty($term_end_date) && $currentDateStr > $term_end_date) $outOfTerm = true;

                    $isLocked = $isWeekend || !empty($holidays[$d]) || $outOfTerm;
                    if (!$isLocked) $totalOpenedDays++;
                }
                
                if (empty($students)): ?>
                    <tr>
                        <td colspan="100">ไม่มีข้อมูลนักเรียน</td>
                    </tr>
                <?php else: 
                    foreach ($students as $student): 
                        $sid = (string)$student['_id'];
                        $stats = ['present' => 0, 'leave' => 0, 'sick' => 0, 'absent' => 0, 'do' => 0, 'not_do' => 0, 'total_savings' => 0];
                ?>
                <tr>
                    <td><?= $i++ ?></td>
                    <td class="text-left" style="white-space: nowrap;">
                        <?= htmlspecialchars(($student['prefix'] ?? '') . ($student['first_name'] ?? '') . ' ' . ($student['last_name'] ?? '')) ?>
                    </td>
                    <?php 
                    for($d=1; $d<=$daysInMonth; $d++): 
                        $rawVal = $activityData[$sid][$d] ?? ($activityData[$sid][(string)$d] ?? '');
                        $val = is_scalar($rawVal) ? (string)$rawVal : '';
                        
                        // เช็คว่าเป็นวันหยุดหรือไม่
                        $timestamp = mktime(0, 0, 0, $month, $d, $year);
                        $currentDateStr = date('Y-m-d', $timestamp);
                        $dayOfWeek = date('w', $timestamp);
                        $isWeekend = ($dayOfWeek == 0 || $dayOfWeek == 6);
                        
                        $outOfTerm = false;
                        if (!empty($term_start_date) && $currentDateStr < $term_start_date) $outOfTerm = true;
                        if (!empty($term_end_date) && $currentDateStr > $term_end_date) $outOfTerm = true;

                        $isLocked = $isWeekend || !empty($holidays[$d]) || $outOfTerm;
                        
                        if ($reportType === 'savings' && $val === '') {
                            $val = $isLocked ? '' : '0';
                        }
                        
                        if ($reportType === 'attendance') {
                            if ($val === '/') $stats['present']++;
                            elseif ($val === 'ล') $stats['leave']++;
                            elseif ($val === 'ป') $stats['sick']++;
                            elseif ($val === 'ข') $stats['absent']++;
                        } elseif ($reportType === 'savings') {
                            $stats['total_savings'] += (int)$val;
                            if (!$isLocked) {
                                $dailyTotals[$d] += (int)$val;
                            }
                        } else {
                            if ($val === '/') $stats['do']++;
                            elseif ($val === 'x') $stats['not_do']++;
                            elseif ($val === '-') $stats['absent']++;
                        }
                    ?>
                        <td><?= $esc($val) ?></td>
                    <?php endfor; 
                        
                        if ($reportType === 'savings') {
                            $grandTotalSavings += $stats['total_savings'];
                        }
                    ?>
                    <td><?= $totalOpenedDays ?></td>
                    
                    <?php if ($reportType === 'attendance'): ?>
                        <td><?= $stats['present'] ?></td>
                        <td><?= $stats['sick'] ?></td>
                        <td><?= $stats['leave'] ?></td>
                        <td><?= $stats['absent'] ?></td>
                    <?php elseif ($reportType === 'savings'): ?>
                        <td><?= $stats['total_savings'] ?: '' ?></td>
                    <?php else: ?>
                        <td><?= $stats['do'] ?></td>
                        <td><?= $stats['not_do'] ?></td>
                        <td><?= $stats['absent'] ?></td>
                    <?php endif; ?>
                </tr>
                <?php endforeach; endif; ?>
                
                <tr>
                    <td colspan="2" style="text-align: right; font-weight: bold; padding-right: 10px;">วันหยุด</td>
                    <?php 
                    for($d=1; $d<=$daysInMonth; $d++): 
                        $timestamp = mktime(0, 0, 0, $month, $d, $year);
                        $currentDateStr = date('Y-m-d', $timestamp);
                        $dayOfWeek = date('w', $timestamp);
                        $isWeekend = ($dayOfWeek == 0 || $dayOfWeek == 6);
                        
                        $outOfTerm = false;
                        if (!empty($term_start_date) && $currentDateStr < $term_start_date) $outOfTerm = true;
                        if (!empty($term_end_date) && $currentDateStr > $term_end_date) $outOfTerm = true;

                        $holidayName = $holidays[$d] ?? '';
                        $isLocked = $isWeekend || !empty($holidayName) || $outOfTerm;
                        $bgColor = $isLocked ? '#e5e7eb' : 'transparent';
                    ?>
                        <td style="background-color: <?= $bgColor ?>;"></td>
                    <?php endfor; ?>
                    <td colspan="<?= 1 + $summaryColspan ?>" style="background-color: #e5e7eb;"></td>
                </tr>
                
                <?php if ($reportType === 'savings'): ?>
                <tr>
                    <td colspan="2" style="text-align: right; font-weight: bold; padding-right: 10px;">รวมยอดเงินแต่ละวัน (บาท)</td>
                    <?php 
                    for($d=1; $d<=$daysInMonth; $d++): 
                        $timestamp = mktime(0, 0, 0, $month, $d, $year);
                        $currentDateStr = date('Y-m-d', $timestamp);
                        $dayOfWeek = date('w', $timestamp);
                        $isWeekend = ($dayOfWeek == 0 || $dayOfWeek == 6);
                        
                        $outOfTerm = false;
                        if (!empty($term_start_date) && $currentDateStr < $term_start_date) $outOfTerm = true;
                        if (!empty($term_end_date) && $currentDateStr > $term_end_date) $outOfTerm = true;

                        $isLocked = $isWeekend || !empty($holidays[$d]) || $outOfTerm;
                        $bgColor = $isLocked ? '#e5e7eb' : '#ecfdf5';
                        $dailyVal = $isLocked ? '' : $dailyTotals[$d];
                    ?>
                        <td style="background-color: <?= $bgColor ?>; font-weight: bold; color: #059669;"><?= $dailyVal ?></td>
                    <?php endfor; ?>
                    <td style="background-color: #ecfdf5; font-weight: bold;"></td>
                    <td style="background-color: #ecfdf5; font-weight: bold; color: #059669;"><?= $grandTotalSavings ?: '0' ?></td>
                </tr>
                <?php endif; ?>
                
            </tbody>
        </table>
    <?php elseif ($reportType === 'growth'): ?>
        <table style="width: 100%; margin-top: 5px; font-size: <?= $fontSize ?>; table-layout: fixed; border-collapse: collapse;">
            <thead>
                <tr>
                    <th rowspan="3" width="4%">เลข<br>ที่</th>
                    <th rowspan="3" width="19%">ชื่อ นามสกุล</th>
                    <th colspan="1">เดือน</th>
                    <th colspan="2"><?= $monthName ?></th>
                    <th colspan="1"><?= $yearThai ?></th>
                    <th colspan="1">วันที่บันทึก</th>
                    <th colspan="2">..................</th>
                    <th colspan="1"></th>
                    <th rowspan="3" width="9%">หมายเหตุ</th>
                </tr>
                <tr>
                    <th rowspan="2" width="6%">เพศ</th>
                    <th colspan="2">อายุ</th>
                    <th rowspan="2" width="9%">น้ำหนัก<br>(ก.ก.)</th>
                    <th rowspan="2" width="9%">ส่วนสูง<br>(ซ.ม.)</th>
                    <th rowspan="2" width="11%" style="font-size: <?= (float)$fontSize - 1.5 ?>pt;">น้ำหนักเทียบกับ<br>อายุ</th>
                    <th rowspan="2" width="11%" style="font-size: <?= (float)$fontSize - 1.5 ?>pt;">ส่วนสูงเทียบกับ<br>อายุ</th>
                    <th rowspan="2" width="12%" style="font-size: <?= (float)$fontSize - 1.5 ?>pt;">น้ำหนักเทียบกับ<br>ส่วนสูง</th>
                </tr>
                <tr>
                    <th width="5%">ปี</th>
                    <th width="5%">เดือน</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($students)): ?>
                    <tr>
                        <td colspan="11">ไม่มีข้อมูลนักเรียน</td>
                    </tr>
                <?php else: ?>
                    <?php 
                    // Build lookup map in case activityData is still a numerical list
                    $growthMap = [];
                    if (is_array($activityData) || is_object($activityData)) {
                        foreach ($activityData as $k => $item) {
                            $itemArr = (array)$item;
                            $sidKey = (string)($itemArr['student_id'] ?? $k);
                            $growthMap[$sidKey] = $itemArr;
                        }
                    }

                    $i = 1; foreach ($students as $student): 
                        $sid = (string)$student['_id'];
                        $data = $growthMap[$sid] ?? ($activityData[$sid] ?? []);
                        
                        $prefix = $student['prefix'] ?? '';
                        $gender = $student['gender'] ?? '';
                        if ($gender === 'M') {
                            $gender = 'ชาย';
                        } elseif ($gender === 'F') {
                            $gender = 'หญิง';
                        }
                        if (empty($gender)) {
                            if ($prefix === 'เด็กชาย' || $prefix === 'นาย') $gender = 'ชาย';
                            if ($prefix === 'เด็กหญิง' || $prefix === 'นางสาว') $gender = 'หญิง';
                        }

                        $weight = $data['weight'] ?? '';
                        $height = $data['height'] ?? '';
                        $weightCriteria = $data['weight_criteria'] ?? ($data['wfa_criteria'] ?? '');
                        $heightCriteria = $data['height_criteria'] ?? ($data['hfa_criteria'] ?? '');
                        $wfhCriteria = $data['wfh_criteria'] ?? '';
                        $remark = $data['remarks'] ?? ($data['remark'] ?? ($data['note'] ?? ''));
                        
                        $ageYearStr = $data['age_years'] ?? '';
                        $ageMonthStr = $data['age_months'] ?? '';
                        if ($ageYearStr === '' || $ageYearStr === null || $ageYearStr === '-') {
                            $birthDateStr = $student['raw_data']['วันเกิด'] ?? ($student['birthdate'] ?? '');
                            if (!empty($birthDateStr)) {
                                $parts = explode('/', $birthDateStr);
                                if (count($parts) === 3) {
                                    $bd = (int)$parts[0];
                                    $bm = (int)$parts[1];
                                    $by = (int)$parts[2] - 543;
                                    try {
                                        $birthDate = new \DateTime("$by-$bm-$bd");
                                        $targetDate = new \DateTime("$year-$month-01");
                                        $interval = $birthDate->diff($targetDate);
                                        if ($interval->invert === 0) {
                                            $ageYearStr = $interval->y;
                                            $ageMonthStr = $interval->m;
                                        }
                                    } catch (\Throwable $e) {}
                                }
                            }
                        }
                    ?>
                    <tr>
                        <td><?= $i++ ?></td>
                        <td class="text-left" style="white-space: nowrap;">
                            <?= htmlspecialchars(($student['prefix'] ?? '') . ($student['first_name'] ?? '') . ' ' . ($student['last_name'] ?? '')) ?>
                        </td>
                        <td><?= $esc($gender) ?></td>
                        <td><?= $esc($ageYearStr) ?></td>
                        <td><?= $esc($ageMonthStr) ?></td>
                        <td><?= $esc($weight) ?></td>
                        <td><?= $esc($height) ?></td>
                        <td><?= $esc($weightCriteria) ?></td>
                        <td><?= $esc($heightCriteria) ?></td>
                        <td><?= $esc($wfhCriteria) ?></td>
                        <td><?= $esc($remark) ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <?php
    $hasTwoTeachers = !empty($teacher2Name);
    $colWidth = $hasTwoTeachers ? '33.33%' : '50%';
    $isGrowthReport = ($reportType === 'growth');
    ?>
    <table style="border: none; width: 100%; margin-top: <?= $sigMarginTop ?>; font-size: <?= $sigFontSize ?>; line-height: 1.2; page-break-inside: avoid;">
        <tr>
            <td style="border: none; width: <?= $colWidth ?>; text-align: center; vertical-align: top; padding: 0;">
                ลงชื่อ ........................................<br>
                ( <?= htmlspecialchars(!empty($teacherName) ? $teacherName : '........................................') ?> )<br>
                ครูประจำชั้น
            </td>
            <?php if ($hasTwoTeachers): ?>
            <td style="border: none; width: <?= $colWidth ?>; text-align: center; vertical-align: top; padding: 0;">
                ลงชื่อ ........................................<br>
                ( <?= htmlspecialchars(!empty($teacher2Name) ? $teacher2Name : '........................................') ?> )<br>
                ครูประจำชั้น
            </td>
            <?php endif; ?>
            <td style="border: none; width: <?= $colWidth ?>; text-align: center; vertical-align: top; padding: 0;">
                ลงชื่อ ........................................<br>
                <?php if ($isGrowthReport): 
                    $headName = !empty(trim($settings['health_head_name'] ?? '')) ? $settings['health_head_name'] : '........................................';
                    $headTitle = !empty(trim($settings['health_head_position'] ?? '')) ? $settings['health_head_position'] : 'หัวหน้างานอนามัย';
                ?>
                    ( <?= htmlspecialchars($headName) ?> )<br>
                    <?= htmlspecialchars($headTitle) ?>
                <?php else: ?>
                    ( <?= htmlspecialchars($settings['director_name'] ?? '........................................') ?> )<br>
                    <?= htmlspecialchars($settings['director_position'] ?? 'ผู้อำนวยการ') ?>
                    <?php if(!empty($settings['director_acting_position'])): ?>
                        <br><span style="font-size: <?= $sigSubFontSize ?>;"><?= htmlspecialchars($settings['director_acting_position']) ?></span>
                    <?php endif; ?>
                <?php endif; ?>
            </td>
        </tr>
        <?php if ($isGrowthReport): ?>
        <tr>
            <td colspan="<?= $hasTwoTeachers ? 3 : 2 ?>" style="border: none; text-align: center; vertical-align: top; padding-top: <?= $directorPaddingTop ?>;">
                ลงชื่อ ........................................<br>
                ( <?= htmlspecialchars($settings['director_name'] ?? '........................................') ?> )<br>
                <?= htmlspecialchars($settings['director_position'] ?? 'ผู้อำนวยการ') ?>
                <?php if(!empty($settings['director_acting_position'])): ?>
                    <br><span style="font-size: <?= $sigSubFontSize ?>;"><?= htmlspecialchars($settings['director_acting_position']) ?></span>
                <?php endif; ?>
            </td>
        </tr>
        <?php endif; ?>
    </table>

</body>
</html>
