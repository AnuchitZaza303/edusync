<?php
/**
 * HTML Template สำหรับสร้าง PDF สรุปรายภาคเรียน
 */

$thaiMonths = [
    '01' => 'มกราคม', '02' => 'กุมภาพันธ์', '03' => 'มีนาคม', '04' => 'เมษายน',
    '05' => 'พฤษภาคม', '06' => 'มิถุนายน', '07' => 'กรกฎาคม', '08' => 'สิงหาคม',
    '09' => 'กันยายน', '10' => 'ตุลาคม', '11' => 'พฤศจิกายน', '12' => 'ธันวาคม'
];

$months = is_array($activityData ?? null) ? array_keys($activityData) : [];
sort($months);
$esc = static fn($v): string => htmlspecialchars(is_scalar($v) ? (string)$v : '', ENT_QUOTES, 'UTF-8');

$studentCount = count($students ?? []);
$isLandscape = ($baseReportType !== 'growth');
$effectiveRows = $studentCount + ($baseReportType === 'savings' ? 1 : 0);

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
    <title>รายงานสรุปรายภาคเรียน</title>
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
        $title = 'รายงานสรุปรายภาคเรียน';
        if ($baseReportType === 'attendance') {
            $title = 'สรุปการมาเรียนรายภาคเรียน';
        } else {
            $titles = [
                'milk' => 'สรุปการดื่มนมรายภาคเรียน',
                'lunch' => 'สรุปการรับประทานอาหารกลางวันรายภาคเรียน',
                'toothbrush' => 'สรุปการแปรงฟันรายภาคเรียน',
                'savings' => 'สรุปการออมเงินรายภาคเรียน',
                'growth' => 'สรุปน้ำหนักและส่วนสูงรายภาคเรียน'
            ];
            if (isset($titles[$baseReportType])) {
                $title = $titles[$baseReportType];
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
            ภาคเรียนที่ <?= htmlspecialchars($semester) ?> &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
            ปีการศึกษา <?= htmlspecialchars($academicYear) ?>
        </div>
    </div>

    <?php if ($baseReportType !== 'growth'): ?>
        <?php
        $actionLabel = '';
        $noActionLabel = '';
        if ($baseReportType === 'milk') {
            $actionLabel = 'ดื่ม';
            $noActionLabel = 'ไม่ดื่ม';
        } elseif ($baseReportType === 'lunch') {
            $actionLabel = 'ทาน';
            $noActionLabel = 'ไม่ทาน';
        } elseif ($baseReportType === 'toothbrush') {
            $actionLabel = 'แปรง';
            $noActionLabel = 'ไม่แปรง';
        }
        $summaryColspan = ($baseReportType === 'attendance') ? 4 : 3;
        if ($baseReportType === 'savings') {
            $summaryColspan = 1;
        }
        
        $holidayCache = is_array($semesterHolidayCache ?? null) ? $semesterHolidayCache : [];
        $openedDaysCache = is_array($semesterOpenedDaysCache ?? null) ? $semesterOpenedDaysCache : [];
        if (empty($holidayCache) && !empty($months)) {
            $customHolidayModel = new \App\Models\CustomHoliday();
            foreach ($months as $ym) {
                $parts = explode('-', (string)$ym);
                if (count($parts) < 2) continue;
                $y = (int)$parts[0];
                $m = (int)$parts[1];
                $cHol = $customHolidayModel->getHolidays($y, $m);
                $holidays = \App\Helpers\ThaiHolidayHelper::getHolidaysForMonth($y, $m, $cHol);
                $holidayCache[$ym] = $holidays;

                $daysInMonth = (int) date('t', mktime(0, 0, 0, $m, 1, $y));
                $openedDays = 0;
                for($d=1; $d<=$daysInMonth; $d++) {
                    $timestamp = mktime(0, 0, 0, $m, $d, $y);
                    $currentDateStr = date('Y-m-d', $timestamp);
                    $dayOfWeek = date('w', $timestamp);
                    $isWeekend = ($dayOfWeek == 0 || $dayOfWeek == 6);

                    $outOfTerm = false;
                    if (!empty($term_start_date) && $currentDateStr < $term_start_date) $outOfTerm = true;
                    if (!empty($term_end_date) && $currentDateStr > $term_end_date) $outOfTerm = true;

                    $isLocked = $isWeekend || !empty($holidays[$d]) || $outOfTerm;
                    if (!$isLocked) $openedDays++;
                }
                $openedDaysCache[$ym] = $openedDays;
            }
        }
        ?>
        <table style="width: 100%; margin-top: 2px; font-size: <?= $fontSize ?>; table-layout: fixed; border-collapse: collapse;">
            <thead>
                <tr>
                    <th rowspan="2" width="3%">ที่</th>
                    <th rowspan="2" width="16%">ชื่อ - สกุล</th>
                    <?php if (empty($months)): ?>
                        <th>ข้อมูลแต่ละเดือน</th>
                    <?php else: ?>
                        <?php 
                        $totalSemesterDays = 0;
                        foreach ($months as $ym): 
                            $parts = explode('-', $ym);
                            $mName = $thaiMonths[$parts[1]] ?? '';
                            $oDays = $openedDaysCache[$ym] ?? 0;
                            $totalSemesterDays += $oDays;
                        ?>
                            <th colspan="<?= $summaryColspan ?>">
                                <?= $mName ?><br>
                                <span style="font-size: <?= (float)$fontSize - 2 ?>pt; font-weight: normal;">(<?= $oDays ?> วัน)</span>
                            </th>
                        <?php endforeach; ?>
                        <th colspan="<?= $summaryColspan ?>">
                            รวมทั้งสิ้น<br>
                            <span style="font-size: <?= (float)$fontSize - 2 ?>pt; font-weight: normal;">(<?= $totalSemesterDays ?> วัน)</span>
                        </th>
                    <?php endif; ?>
                </tr>
                <tr>
                    <?php if (!empty($months)): ?>
                        <?php foreach ($months as $ym): ?>
                            <?php if ($baseReportType === 'attendance'): ?>
                                <th>มา</th><th>ป่วย</th><th>ลา</th><th>ขาด</th>
                            <?php elseif ($baseReportType === 'savings'): ?>
                                <th style="font-size: <?= $subHeaderFontSize ?>;">รวม (บาท)</th>
                            <?php else: ?>
                                <th style="font-size: <?= $subHeaderFontSize ?>;"><?= $actionLabel ?></th>
                                <th style="font-size: <?= $subHeaderFontSize ?>;"><?= $noActionLabel ?></th>
                                <th>ขาด</th>
                            <?php endif; ?>
                        <?php endforeach; ?>
                        
                        <!-- Columns for Grand Total -->
                        <?php if ($baseReportType === 'attendance'): ?>
                            <th>มา</th><th>ป่วย</th><th>ลา</th><th>ขาด</th>
                        <?php elseif ($baseReportType === 'savings'): ?>
                            <th style="font-size: <?= $subHeaderFontSize ?>;">รวมทั้งสิ้น (บาท)</th>
                        <?php else: ?>
                            <th style="font-size: <?= $subHeaderFontSize ?>;"><?= $actionLabel ?></th>
                            <th style="font-size: <?= $subHeaderFontSize ?>;"><?= $noActionLabel ?></th>
                            <th>ขาด</th>
                        <?php endif; ?>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php 
                $i = 1; 
                $monthlyTotals = [];
                $grandTotalSavingsAll = 0;
                
                if (empty($students) || empty($months)): ?>
                    <tr>
                        <td colspan="100">ไม่มีข้อมูลนักเรียน หรือ ไม่มีข้อมูลการบันทึกในภาคเรียนนี้</td>
                    </tr>
                <?php else: 
                    foreach ($students as $student): 
                        $sid = (string)$student['_id'];
                        $grandStats = ['present' => 0, 'leave' => 0, 'sick' => 0, 'absent' => 0, 'do' => 0, 'not_do' => 0, 'total_savings' => 0];
                ?>
                <tr>
                    <td><?= $i++ ?></td>
                    <td class="text-left" style="white-space: nowrap;">
                        <?= htmlspecialchars(($student['prefix'] ?? '') . ($student['first_name'] ?? '') . ' ' . ($student['last_name'] ?? '')) ?>
                    </td>
                    <?php 
                    foreach ($months as $ym): 
                        $monthData = $activityData[$ym] ?? [];
                        
                        $stats = ['present' => 0, 'leave' => 0, 'sick' => 0, 'absent' => 0, 'do' => 0, 'not_do' => 0, 'total_savings' => 0];
                        
                        $parts = explode('-', (string)$ym);
                        $y = (int)($parts[0] ?? date('Y'));
                        $m = (int)($parts[1] ?? 1);
                        $daysInMonth = (int) date('t', mktime(0, 0, 0, $m, 1, $y));
                        
                        $holidaysForMonth = $holidayCache[$ym] ?? [];

                        for($d=1; $d<=$daysInMonth; $d++) {
                            $rawVal = $monthData[$d][$sid] ?? ($monthData[$sid][$d] ?? ($monthData[$sid][(string)$d] ?? ''));
                            $val = is_scalar($rawVal) ? (string)$rawVal : '';
                            
                            $timestamp = mktime(0, 0, 0, $m, $d, $y);
                            $currentDateStr = date('Y-m-d', $timestamp);
                            $dayOfWeek = date('w', $timestamp);
                            $isWeekend = ($dayOfWeek == 0 || $dayOfWeek == 6);
                            
                            $outOfTerm = false;
                            if (!empty($term_start_date) && $currentDateStr < $term_start_date) $outOfTerm = true;
                            if (!empty($term_end_date) && $currentDateStr > $term_end_date) $outOfTerm = true;

                            $isLocked = $isWeekend || !empty($holidaysForMonth[$d]) || $outOfTerm;
                            
                            if ($baseReportType === 'attendance') {
                                if ($val === '/') $stats['present']++;
                                elseif ($val === 'ล') $stats['leave']++;
                                elseif ($val === 'ป') $stats['sick']++;
                                elseif ($val === 'ข') $stats['absent']++;
                            } elseif ($baseReportType === 'savings') {
                                if ($val === '' && !$isLocked) $val = '0';
                                $stats['total_savings'] += (int)$val;
                            } else {
                                if ($val === '/') $stats['do']++;
                                elseif ($val === 'x') $stats['not_do']++;
                                elseif ($val === '-') $stats['absent']++;
                            }
                        }
                        
                        if ($baseReportType === 'attendance') {
                            echo "<td>{$stats['present']}</td><td>{$stats['sick']}</td><td>{$stats['leave']}</td><td>{$stats['absent']}</td>";
                            $grandStats['present'] += $stats['present'];
                            $grandStats['sick'] += $stats['sick'];
                            $grandStats['leave'] += $stats['leave'];
                            $grandStats['absent'] += $stats['absent'];
                        } elseif ($baseReportType === 'savings') {
                            echo "<td>{$stats['total_savings']}</td>";
                            $grandStats['total_savings'] += $stats['total_savings'];
                            if (!isset($monthlyTotals[$ym])) $monthlyTotals[$ym] = 0;
                            $monthlyTotals[$ym] += $stats['total_savings'];
                        } else {
                            echo "<td>{$stats['do']}</td><td>{$stats['not_do']}</td><td>{$stats['absent']}</td>";
                            $grandStats['do'] += $stats['do'];
                            $grandStats['not_do'] += $stats['not_do'];
                            $grandStats['absent'] += $stats['absent'];
                        }
                    endforeach; 
                    ?>
                    
                    <!-- Grand Totals per student -->
                    <?php if ($baseReportType === 'attendance'): ?>
                        <td style="font-weight: bold; background-color: #f9fafb;"><?= $grandStats['present'] ?></td>
                        <td style="font-weight: bold; background-color: #f9fafb;"><?= $grandStats['sick'] ?></td>
                        <td style="font-weight: bold; background-color: #f9fafb;"><?= $grandStats['leave'] ?></td>
                        <td style="font-weight: bold; background-color: #f9fafb;"><?= $grandStats['absent'] ?></td>
                    <?php elseif ($baseReportType === 'savings'): ?>
                        <td style="font-weight: bold; background-color: #f9fafb;"><?= $grandStats['total_savings'] ?></td>
                        <?php $grandTotalSavingsAll += $grandStats['total_savings']; ?>
                    <?php else: ?>
                        <td style="font-weight: bold; background-color: #f9fafb;"><?= $grandStats['do'] ?></td>
                        <td style="font-weight: bold; background-color: #f9fafb;"><?= $grandStats['not_do'] ?></td>
                        <td style="font-weight: bold; background-color: #f9fafb;"><?= $grandStats['absent'] ?></td>
                    <?php endif; ?>
                </tr>
                <?php endforeach; endif; ?>
                
                <?php if ($baseReportType === 'savings' && !empty($months)): ?>
                <tr>
                    <td colspan="2" style="text-align: right; font-weight: bold; padding-right: 10px;">รวมยอดเงินแต่ละเดือน (บาท)</td>
                    <?php foreach ($months as $ym): ?>
                        <td style="background-color: #ecfdf5; font-weight: bold; color: #059669;"><?= $monthlyTotals[$ym] ?? 0 ?></td>
                    <?php endforeach; ?>
                    <td style="background-color: #ecfdf5; font-weight: bold; color: #059669;"><?= $grandTotalSavingsAll ?></td>
                </tr>
                <?php endif; ?>
                
            </tbody>
        </table>
    <?php elseif ($baseReportType === 'growth'): ?>
        <table style="width: 100%; margin-top: 5px; font-size: <?= $fontSize ?>; table-layout: fixed; border-collapse: collapse;">
            <thead>
                <tr>
                    <th rowspan="2" width="4%">เลข<br>ที่</th>
                    <th rowspan="2" width="16%">ชื่อ นามสกุล</th>
                    <?php if (empty($months)): ?>
                        <th>ข้อมูลแต่ละเดือน</th>
                    <?php else: ?>
                        <?php foreach ($months as $ym): 
                            $parts = explode('-', $ym);
                            $mName = $thaiMonths[$parts[1]] ?? '';
                        ?>
                            <th colspan="2"><?= $mName ?></th>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tr>
                <tr>
                    <?php if (!empty($months)): ?>
                        <?php foreach ($months as $ym): ?>
                            <th>น้ำหนัก</th>
                            <th>ส่วนสูง</th>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($students) || empty($months)): ?>
                    <tr>
                        <td colspan="11">ไม่มีข้อมูลนักเรียน หรือ ไม่มีข้อมูลการบันทึกในภาคเรียนนี้</td>
                    </tr>
                <?php else: ?>
                    <?php 
                    $i = 1; foreach ($students as $student): 
                        $sid = (string)$student['_id'];
                    ?>
                    <tr>
                        <td><?= $i++ ?></td>
                        <td class="text-left" style="white-space: nowrap;">
                            <?= htmlspecialchars(($student['prefix'] ?? '') . ($student['first_name'] ?? '') . ' ' . ($student['last_name'] ?? '')) ?>
                        </td>
                        <?php foreach ($months as $ym): 
                            $data = $activityData[$ym][$sid] ?? [];
                            $weight = $data['weight'] ?? '-';
                            $height = $data['height'] ?? '-';
                        ?>
                            <td><?= $esc($weight) ?></td>
                            <td><?= $esc($height) ?></td>
                        <?php endforeach; ?>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <?php
    $hasTwoTeachers = !empty($teacher2Name);
    $colWidth = $hasTwoTeachers ? '33.33%' : '50%';
    $isGrowthReport = ($baseReportType === 'growth');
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
