<?php
/**
 * EduSync - Partial: PP5 Attendance Record (บันทึกเวลาเรียน)
 * 
 * ดึงข้อมูลอัตโนมัติจากระบบธุรการชั้นเรียนที่ครูบันทึกอยู่แล้ว
 * แสดงผลในรูปแบบตารางปฏิทินเวลาเรียนประจำเดือน และตารางสรุปตลอดภาคเรียน (อ่านอย่างเดียว)
 * อิงตามหลักสูตรแกนกลางการศึกษาขั้นพื้นฐาน 2551 (ฉบับปรับปรุง 2560)
 */

$viewMode = trim($_GET['view'] ?? 'month'); // 'month' หรือ 'semester'
$isSemesterView = ($viewMode === 'semester');

// ค้นหาข้อมูลเดือนที่เลือก
$currentMonthMeta = null;
foreach ($attendanceAvailableMonths as $mInfo) {
    if ($mInfo['year_month'] === $attendanceSelectedMonth) {
        $currentMonthMeta = $mInfo;
        break;
    }
}
$monthTitle = $currentMonthMeta['name'] ?? $attendanceSelectedMonth;
?>

<!-- ─── 1. Information Notice Banner (ซ่อนตอนพิมพ์) ───────────── -->
<div class="print:hidden bg-gradient-to-r from-emerald-50 via-teal-50 to-white p-5 rounded-2xl border border-emerald-200/80 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-4">
    <div class="flex items-center gap-3.5">
        <div class="w-11 h-11 rounded-2xl bg-emerald-600 text-white flex items-center justify-center text-xl shadow-md shadow-emerald-500/20 shrink-0">
            <i class="fas fa-clipboard-check"></i>
        </div>
        <div>
            <div class="flex items-center gap-2">
                <h3 class="text-base font-black text-gray-900">
                    แบบบันทึกเวลาเรียน (ปพ.5)
                </h3>
                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-black bg-emerald-100 text-emerald-800 border border-emerald-300">
                    <i class="fas fa-link mr-1 text-[9px]"></i> เชื่อมโยงข้อมูลอัตโนมัติ
                </span>
                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-black bg-gray-100 text-gray-600 border border-gray-200">
                    อ่านอย่างเดียว
                </span>
            </div>
            <p class="text-xs text-gray-600 font-medium mt-0.5">
                ดึงตารางและข้อมูลการมาเรียนจากระบบ <span class="font-bold text-emerald-800">"ธุรการชั้นเรียน"</span> ที่ครูประจำชั้นบันทึกไว้โดยตรง ไม่ต้องกรอกซ้ำ
            </p>
        </div>
    </div>
    
    <div class="flex flex-wrap items-center gap-2">
        <a href="<?= BASE_URL ?>/attendance" target="_blank" class="py-2 px-3.5 inline-flex items-center gap-x-2 text-xs font-bold rounded-xl border border-emerald-300 bg-white text-emerald-700 hover:bg-emerald-50 hover:border-emerald-400 shadow-sm transition-all duration-200" title="เปิดหน้าบันทึกเวลาเรียนในธุรการชั้นเรียน">
            <i class="fas fa-arrow-up-right-from-square text-emerald-600"></i> บันทึกข้อมูลในธุรการชั้นเรียน
        </a>
    </div>
</div>

<!-- ─── 2. Month Switcher & View Mode Navigation (ซ่อนตอนพิมพ์) ── -->
<div class="print:hidden bg-white p-4 sm:p-5 rounded-2xl border border-gray-100 shadow-[0_4px_20px_rgb(0,0,0,0.03)] space-y-4">
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <!-- Month Tabs -->
        <div>
            <span class="block text-[11px] font-black uppercase tracking-wider text-gray-400 mb-2">
                <i class="far fa-calendar-alt mr-1"></i> เลือกเดือนประจำภาคเรียนที่ <?= htmlspecialchars($selectedSemester) ?>
            </span>
            <div class="flex flex-wrap items-center gap-1.5 sm:gap-2">
                <?php foreach ($attendanceAvailableMonths as $mInfo): 
                    $isCur = (!$isSemesterView && $mInfo['year_month'] === $attendanceSelectedMonth);
                    $hasRec = $mInfo['has_data'];
                ?>
                    <a href="<?= BASE_URL ?>/pp5?classroom_id=<?= urlencode($selectedClassroomId) ?>&year=<?= urlencode($selectedYear) ?>&semester=<?= urlencode($selectedSemester) ?>&tab=attendance&month=<?= urlencode($mInfo['year_month']) ?>"
                       class="relative flex items-center gap-2 px-3 sm:px-4 py-2 rounded-xl text-xs font-bold transition-all <?= $isCur ? 'bg-emerald-600 text-white shadow-md shadow-emerald-600/25 scale-[1.02]' : 'bg-gray-50 text-gray-700 hover:bg-gray-100 hover:text-gray-900 border border-gray-200/60' ?>">
                        <span><?= htmlspecialchars($mInfo['name']) ?></span>
                        <?php if ($hasRec): ?>
                            <span class="w-2 h-2 rounded-full <?= $isCur ? 'bg-white' : 'bg-emerald-500' ?>" title="มีข้อมูลบันทึกแล้ว"></span>
                        <?php else: ?>
                            <span class="w-2 h-2 rounded-full <?= $isCur ? 'bg-white/40' : 'bg-gray-300' ?>" title="ยังไม่มีข้อมูล"></span>
                        <?php endif; ?>
                    </a>
                <?php endforeach; ?>

                <!-- Semester Summary Tab -->
                <a href="<?= BASE_URL ?>/pp5?classroom_id=<?= urlencode($selectedClassroomId) ?>&year=<?= urlencode($selectedYear) ?>&semester=<?= urlencode($selectedSemester) ?>&tab=attendance&view=semester"
                   class="flex items-center gap-2 px-3.5 sm:px-4 py-2 rounded-xl text-xs font-bold transition-all <?= $isSemesterView ? 'bg-primary text-white shadow-md shadow-primary/25 scale-[1.02]' : 'bg-indigo-50/60 text-primary hover:bg-indigo-100/60 border border-primary/20' ?>">
                    <i class="fas fa-chart-pie"></i>
                    <span>สรุปตลอดภาคเรียน</span>
                </a>
            </div>
        </div>

        <!-- Custom Month Selector -->
        <div class="flex items-center gap-2 self-start lg:self-end">
            <form method="GET" action="<?= BASE_URL ?>/pp5" class="flex items-center gap-2">
                <input type="hidden" name="classroom_id" value="<?= htmlspecialchars($selectedClassroomId) ?>">
                <input type="hidden" name="year" value="<?= htmlspecialchars($selectedYear) ?>">
                <input type="hidden" name="semester" value="<?= htmlspecialchars($selectedSemester) ?>">
                <input type="hidden" name="tab" value="attendance">
                
                <div class="flex items-center gap-2 bg-gray-50 border border-gray-200 px-3 py-1.5 rounded-xl">
                    <span class="text-xs font-bold text-gray-500 whitespace-nowrap"><i class="far fa-calendar mr-1"></i>ระบุเดือน:</span>
                    <input type="month" name="month" value="<?= htmlspecialchars($attendanceSelectedMonth) ?>" onchange="this.form.submit()" class="bg-transparent text-xs font-black text-gray-700 outline-none cursor-pointer">
                </div>
            </form>
        </div>
    </div>
</div>

<?php if (!$isSemesterView): ?>
    <!-- ─── 3. Monthly Statistics Cards (ซ่อนตอนพิมพ์) ────────────── -->
    <div class="print:hidden grid grid-cols-2 sm:grid-cols-4 gap-3 sm:gap-4">
        <!-- Card 1: วันเปิดเรียน -->
        <div class="bg-white p-4 rounded-2xl border border-gray-100 shadow-[0_4px_20px_rgb(0,0,0,0.03)] flex items-center gap-3.5">
            <div class="w-11 h-11 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-xl shrink-0">
                <i class="fas fa-calendar-day"></i>
            </div>
            <div>
                <p class="text-[11px] font-bold text-gray-500 uppercase">วันเปิดเรียนในเดือนนี้</p>
                <h4 class="text-xl font-black text-gray-900 mt-0.5">
                    <?= number_format($attendanceClassSummary['total_opened_days']) ?> <span class="text-xs font-bold text-gray-500">วัน</span>
                </h4>
            </div>
        </div>

        <!-- Card 2: อัตรามาเรียนเฉลี่ย -->
        <div class="bg-white p-4 rounded-2xl border border-gray-100 shadow-[0_4px_20px_rgb(0,0,0,0.03)] flex items-center gap-3.5">
            <div class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-xl shrink-0">
                <i class="fas fa-user-check"></i>
            </div>
            <div>
                <p class="text-[11px] font-bold text-gray-500 uppercase">มาเรียนเฉลี่ยทั้งห้อง</p>
                <h4 class="text-xl font-black text-emerald-600 mt-0.5">
                    <?= number_format($attendanceClassSummary['average_percent'], 1) ?><span class="text-xs font-bold text-emerald-700">%</span>
                </h4>
            </div>
        </div>

        <!-- Card 3: สรุปมาเรียน (คน-ครั้ง) -->
        <div class="bg-white p-4 rounded-2xl border border-gray-100 shadow-[0_4px_20px_rgb(0,0,0,0.03)] flex items-center gap-3.5">
            <div class="w-11 h-11 rounded-xl bg-teal-50 text-teal-600 flex items-center justify-center text-xl shrink-0">
                <i class="fas fa-clipboard-user"></i>
            </div>
            <div>
                <p class="text-[11px] font-bold text-gray-500 uppercase">ยอดมาเรียนรวม</p>
                <h4 class="text-xl font-black text-teal-700 mt-0.5">
                    <?= number_format($attendanceClassSummary['total_present']) ?> <span class="text-xs font-bold text-gray-500">คน-ครั้ง</span>
                </h4>
            </div>
        </div>

        <!-- Card 4: สรุป ขาด/ลา/ป่วย/สาย -->
        <div class="bg-white p-4 rounded-2xl border border-gray-100 shadow-[0_4px_20px_rgb(0,0,0,0.03)] flex items-center gap-3.5">
            <div class="w-11 h-11 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center text-xl shrink-0">
                <i class="fas fa-user-xmark"></i>
            </div>
            <div>
                <p class="text-[11px] font-bold text-gray-500 uppercase">ขาด / ลา / ป่วย / สาย</p>
                <div class="flex items-center gap-2 mt-0.5 text-xs font-black">
                    <span class="text-rose-600" title="ขาด">ข <?= $attendanceClassSummary['total_absent'] ?></span>
                    <span class="text-amber-600" title="ลา">ล <?= $attendanceClassSummary['total_leave'] ?></span>
                    <span class="text-blue-600" title="ป่วย">ป <?= $attendanceClassSummary['total_sick'] ?></span>
                    <span class="text-yellow-600" title="สาย">ส <?= $attendanceClassSummary['total_late'] ?></span>
                </div>
            </div>
        </div>
    </div>

    <!-- Legend bar (ซ่อนตอนพิมพ์) -->
    <div class="print:hidden flex flex-wrap items-center justify-between gap-3 bg-white p-3 rounded-xl border border-gray-100 text-xs font-bold text-gray-600">
        <div class="flex flex-wrap items-center gap-4">
            <span class="text-gray-400 uppercase text-[10px] font-black"><i class="fas fa-info-circle mr-1"></i>สัญลักษณ์:</span>
            <span class="flex items-center gap-1.5"><span class="w-5 h-5 bg-emerald-50 border border-emerald-200 rounded text-center leading-5 text-emerald-700 font-black">/</span> มาเรียน</span>
            <span class="flex items-center gap-1.5"><span class="w-5 h-5 bg-amber-50 border border-amber-200 rounded text-center leading-5 text-amber-700 font-black">ล</span> ลากิจ</span>
            <span class="flex items-center gap-1.5"><span class="w-5 h-5 bg-blue-50 border border-blue-200 rounded text-center leading-5 text-blue-700 font-black">ป</span> ลาป่วย</span>
            <span class="flex items-center gap-1.5"><span class="w-5 h-5 bg-rose-50 border border-rose-200 rounded text-center leading-5 text-rose-700 font-black">ข</span> ขาดเรียน</span>
            <span class="flex items-center gap-1.5"><span class="w-5 h-5 bg-yellow-50 border border-yellow-200 rounded text-center leading-5 text-yellow-700 font-black">ส</span> มาสาย</span>
            <span class="flex items-center gap-1.5"><span class="w-5 h-5 bg-gray-200 border border-gray-300 rounded text-center leading-5 text-gray-500 font-black">-</span> วันหยุด/ปิดเทอม</span>
        </div>
        <div class="text-xs text-gray-500 font-medium">
            ประจำเดือน: <span class="font-bold text-gray-800"><?= htmlspecialchars($monthTitle) ?></span>
        </div>
    </div>

    <!-- ─── 4. Monthly Attendance Grid Table ────────────────────────── -->
    <div class="bg-white rounded-2xl sm:rounded-3xl border border-gray-100 shadow-[0_4px_20px_rgb(0,0,0,0.03)] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full border-collapse text-center text-xs" id="pp5-attendance-table">
                <!-- Table Header -->
                <thead class="bg-gray-50/90 text-gray-700 font-bold sticky top-0 z-10 print:static">
                    <!-- Row 1 -->
                    <tr class="border-b border-gray-200">
                        <th rowspan="2" class="px-2 py-2 border-r border-gray-200 text-center text-[11px] font-black text-gray-600 bg-gray-100/80 sticky left-0 z-20 print:static" style="width: 45px; min-width: 45px;">
                            ที่
                        </th>
                        <th rowspan="2" class="px-3 py-2 border-r border-gray-200 text-left text-[11px] font-black text-gray-600 bg-gray-100/80 sticky left-[45px] z-20 print:static whitespace-nowrap" style="width: 200px; min-width: 200px;">
                            รหัส - ชื่อ นามสกุล
                        </th>
                        <th colspan="<?= $daysInMonth ?>" class="py-2 px-1 border-r border-gray-200 text-center text-xs font-black text-gray-800 bg-emerald-50/50">
                            <?= htmlspecialchars($monthTitle) ?>
                        </th>
                        <th colspan="7" class="py-2 px-1 text-center text-[11px] font-black text-emerald-800 bg-emerald-100/60">
                            สรุปยอดประจำเดือน
                        </th>
                    </tr>

                    <!-- Row 2: Days & Summary Columns -->
                    <tr class="border-b border-gray-200 text-[10px]">
                        <?php for ($d = 1; $d <= $daysInMonth; $d++): 
                            $dInfo = $attendanceDaysData[$d];
                            $isLocked = $dInfo['is_locked'];
                            $hName = $dInfo['holiday_name'];
                            
                            $thBg = 'bg-gray-50';
                            $thColor = 'text-gray-700';
                            if ($hName) {
                                $thBg = 'bg-rose-50';
                                $thColor = 'text-rose-600';
                            } elseif ($dInfo['is_weekend']) {
                                $thBg = 'bg-gray-100';
                                $thColor = 'text-gray-500';
                            }
                        ?>
                            <th class="p-1 border-r border-gray-200 <?= $thBg ?> <?= $thColor ?> min-w-[28px] max-w-[32px] leading-tight" title="<?= htmlspecialchars($hName ?: ($dInfo['is_weekend'] ? 'วันหยุดสุดสัปดาห์' : '')) ?>">
                                <div class="font-black text-[11px]"><?= $d ?></div>
                                <div class="text-[9px] font-medium opacity-80"><?= htmlspecialchars($dInfo['day_name']) ?></div>
                            </th>
                        <?php endfor; ?>

                        <!-- Summary Column Headers -->
                        <th class="p-1 border-r border-gray-200 bg-gray-100 font-black text-gray-700 min-w-[36px]" title="วันเปิดเรียน">เต็ม</th>
                        <th class="p-1 border-r border-gray-200 bg-emerald-50 text-emerald-700 font-black min-w-[32px]" title="มาเรียน (/)">/</th>
                        <th class="p-1 border-r border-gray-200 bg-amber-50 text-amber-700 font-black min-w-[32px]" title="ลากิจ (ล)">ล</th>
                        <th class="p-1 border-r border-gray-200 bg-blue-50 text-blue-700 font-black min-w-[32px]" title="ลาป่วย (ป)">ป</th>
                        <th class="p-1 border-r border-gray-200 bg-rose-50 text-rose-700 font-black min-w-[32px]" title="ขาดเรียน (ข)">ข</th>
                        <th class="p-1 border-r border-gray-200 bg-yellow-50 text-yellow-700 font-black min-w-[32px]" title="มาสาย (ส)">ส</th>
                        <th class="p-1 bg-emerald-100/70 text-emerald-900 font-black min-w-[42px]" title="ร้อยละมาเรียน">%</th>
                    </tr>
                </thead>

                <!-- Table Body -->
                <tbody class="divide-y divide-gray-100 bg-white font-medium">
                    <?php if (empty($students)): ?>
                        <tr>
                            <td colspan="<?= $daysInMonth + 9 ?>" class="py-12 text-center text-sm font-bold text-gray-400">
                                ไม่พบข้อมูลนักเรียนในห้องเรียนนี้
                            </td>
                        </tr>
                    <?php else: 
                        $idx = 1;
                        foreach ($students as $st): 
                            $sid = (string)$st['_id'];
                            $stats = $attendanceStudentStats[$sid] ?? [
                                'records' => [],
                                'present' => 0, 'leave' => 0, 'sick' => 0, 'absent' => 0, 'late' => 0,
                                'total_attended' => 0, 'total_opened' => $totalOpenedDays, 'percent' => 0
                            ];
                            $recs = $stats['records'];
                            $sCode = $st['student_id'] ?? '-';
                            $fullName = trim(($st['prefix'] ?? '') . ($st['first_name'] ?? '') . ' ' . ($st['last_name'] ?? ''));
                    ?>
                        <tr class="hover:bg-gray-50/80 transition-colors group">
                            <!-- Index -->
                            <td class="px-2 py-1.5 border-r border-gray-100 text-center font-bold text-gray-500 bg-white group-hover:bg-gray-50 sticky left-0 z-10 print:static">
                                <?= $idx++ ?>
                            </td>

                            <!-- Name -->
                            <td class="px-3 py-1.5 border-r border-gray-100 text-left bg-white group-hover:bg-gray-50 sticky left-[45px] z-10 print:static whitespace-nowrap">
                                <div class="font-bold text-gray-900 text-xs truncate max-w-[190px]"><?= htmlspecialchars($fullName) ?></div>
                                <div class="text-[10px] text-gray-400 font-mono"><?= htmlspecialchars($sCode) ?></div>
                            </td>

                            <!-- Days Cells (Read-Only) -->
                            <?php for ($d = 1; $d <= $daysInMonth; $d++): 
                                $dInfo = $attendanceDaysData[$d];
                                $isLocked = $dInfo['is_locked'];
                                $val = trim((string)($recs[$d] ?? ''));

                                $cellClass = 'text-gray-400';
                                $bgClass = 'bg-white';
                                if ($isLocked) {
                                    $bgClass = 'bg-gray-100/70 text-gray-300';
                                } elseif ($val === '/') {
                                    $cellClass = 'text-emerald-700 font-black';
                                    $bgClass = 'bg-emerald-50/40';
                                } elseif ($val === 'ล') {
                                    $cellClass = 'text-amber-600 font-black';
                                    $bgClass = 'bg-amber-50/40';
                                } elseif ($val === 'ป') {
                                    $cellClass = 'text-blue-600 font-black';
                                    $bgClass = 'bg-blue-50/40';
                                } elseif ($val === 'ข') {
                                    $cellClass = 'text-rose-600 font-black';
                                    $bgClass = 'bg-rose-50/40';
                                } elseif ($val === 'ส') {
                                    $cellClass = 'text-yellow-700 font-black';
                                    $bgClass = 'bg-yellow-50/40';
                                }
                            ?>
                                <td class="p-0 border-r border-gray-100 text-center <?= $bgClass ?> text-xs leading-none">
                                    <span class="inline-block w-full py-2 <?= $cellClass ?>" title="<?= htmlspecialchars($dInfo['holiday_name'] ?: ($dInfo['is_weekend'] ? 'วันหยุด' : 'วันที่ ' . $d)) ?>">
                                        <?= htmlspecialchars($val) ?>
                                    </span>
                                </td>
                            <?php endfor; ?>

                            <!-- Summary Columns -->
                            <td class="px-1 py-1.5 border-r border-gray-100 text-center font-bold text-gray-700 bg-gray-50/50">
                                <?= $totalOpenedDays ?>
                            </td>
                            <td class="px-1 py-1.5 border-r border-gray-100 text-center font-black text-emerald-700 bg-emerald-50/30">
                                <?= $stats['present'] ?>
                            </td>
                            <td class="px-1 py-1.5 border-r border-gray-100 text-center font-bold text-amber-600">
                                <?= $stats['leave'] ?: '-' ?>
                            </td>
                            <td class="px-1 py-1.5 border-r border-gray-100 text-center font-bold text-blue-600">
                                <?= $stats['sick'] ?: '-' ?>
                            </td>
                            <td class="px-1 py-1.5 border-r border-gray-100 text-center font-bold text-rose-600">
                                <?= $stats['absent'] ?: '-' ?>
                            </td>
                            <td class="px-1 py-1.5 border-r border-gray-100 text-center font-bold text-yellow-600">
                                <?= $stats['late'] ?: '-' ?>
                            </td>
                            <td class="px-1 py-1.5 text-center font-black <?= $stats['percent'] >= 80 ? 'text-emerald-700 bg-emerald-50/40' : 'text-rose-600 bg-rose-50/40' ?>">
                                <?= number_format($stats['percent'], 1) ?>%
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>

                <!-- Table Footer: Daily Totals -->
                <?php if (!empty($students)): ?>
                    <tfoot class="bg-gray-50 border-t-2 border-gray-200 text-[10px] font-black">
                        <!-- มาเรียนในแต่ละวัน -->
                        <tr>
                            <td colspan="2" class="px-3 py-2 text-right font-black text-emerald-800 bg-emerald-50/70 border-r border-gray-200 sticky left-0 z-10 print:static">
                                รวมมาเรียนรายวัน (คน)
                            </td>
                            <?php for ($d = 1; $d <= $daysInMonth; $d++): 
                                $dInfo = $attendanceDaysData[$d];
                                $pCount = $attendanceClassSummary['daily_present'][$d] ?? 0;
                            ?>
                                <td class="p-1 border-r border-gray-200 text-center <?= $dInfo['is_locked'] ? 'bg-gray-100 text-gray-300' : 'text-emerald-700 font-black bg-emerald-50/30' ?>">
                                    <?= $dInfo['is_locked'] ? '' : $pCount ?>
                                </td>
                            <?php endfor; ?>
                            <td colspan="7" class="px-2 py-2 text-center text-emerald-800 bg-emerald-100/50">
                                มาเรียนรวม <?= number_format($attendanceClassSummary['total_present']) ?> ครั้ง
                            </td>
                        </tr>

                        <!-- ขาดเรียนในแต่ละวัน -->
                        <tr>
                            <td colspan="2" class="px-3 py-1.5 text-right font-black text-rose-800 bg-rose-50/50 border-r border-gray-200 sticky left-0 z-10 print:static">
                                รวมขาดเรียนรายวัน (คน)
                            </td>
                            <?php for ($d = 1; $d <= $daysInMonth; $d++): 
                                $dInfo = $attendanceDaysData[$d];
                                $aCount = $attendanceClassSummary['daily_absent'][$d] ?? 0;
                            ?>
                                <td class="p-1 border-r border-gray-200 text-center <?= $dInfo['is_locked'] ? 'bg-gray-100 text-gray-300' : ($aCount > 0 ? 'text-rose-600 font-black bg-rose-50/40' : 'text-gray-400') ?>">
                                    <?= $dInfo['is_locked'] ? '' : ($aCount ?: '-') ?>
                                </td>
                            <?php endfor; ?>
                            <td colspan="7" class="px-2 py-1.5 text-center text-rose-800 bg-rose-50/50">
                                ขาดเรียนรวม <?= number_format($attendanceClassSummary['total_absent']) ?> ครั้ง
                            </td>
                        </tr>
                    </tfoot>
                <?php endif; ?>
            </table>
        </div>
    </div>

<?php else: ?>
    <!-- ─── 5. Semester Summary Table (สรุปตลอดภาคเรียน) ──────────── -->
    <div class="bg-white rounded-2xl sm:rounded-3xl border border-gray-100 shadow-[0_4px_20px_rgb(0,0,0,0.03)] overflow-hidden print:border-none print:shadow-none print:rounded-none space-y-4">
        <!-- Title Banner -->
        <div class="p-5 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h3 class="text-lg font-black text-gray-900 tracking-tight flex items-center gap-2">
                    <div class="w-8 h-8 rounded-lg bg-primary/10 text-primary flex items-center justify-center text-sm">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    สรุปผลการบันทึกเวลาเรียนตลอดภาคเรียนที่ <?= htmlspecialchars($selectedSemester) ?>
                </h3>
                <p class="text-xs text-gray-500 font-medium mt-1">
                    คำนวณวันเปิดเรียนและการมาเรียนของนักเรียนทุกเดือนในภาคเรียน พร้อมประเมินเกณฑ์ร้อยละ 80
                </p>
            </div>
            <div class="flex items-center gap-2">
                <span class="inline-flex items-center px-3 py-1 rounded-xl text-xs font-black bg-indigo-50 text-indigo-700 border border-indigo-200">
                    วันเปิดเรียนรวม: <?= number_format($attendanceSemesterSummary['grand_opened_days']) ?> วัน
                </span>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full border-collapse text-center text-xs" id="pp5-semester-attendance-table">
                <thead class="bg-gray-50 text-gray-700 font-bold sticky top-0 z-10 print:static">
                    <tr class="border-b border-gray-200 text-[11px]">
                        <th rowspan="2" class="px-2 py-3 border-r border-gray-200 text-center font-black text-gray-600 bg-gray-100" style="width: 45px;">ที่</th>
                        <th rowspan="2" class="px-4 py-3 border-r border-gray-200 text-left font-black text-gray-600 bg-gray-100 whitespace-nowrap" style="width: 220px;">รหัส - ชื่อ นามสกุล</th>
                        <th colspan="<?= count($attendanceSemesterSummary['months']) ?>" class="py-2 px-2 border-r border-gray-200 text-center text-xs font-black text-gray-800 bg-indigo-50/50">
                            จำนวนวันที่มาเรียนในแต่ละเดือน (มา/เต็ม)
                        </th>
                        <th colspan="3" class="py-2 px-2 text-center text-xs font-black text-emerald-800 bg-emerald-50">
                            สรุปตลอดภาคเรียน
                        </th>
                    </tr>
                    <tr class="border-b border-gray-200 text-[10px]">
                        <?php foreach ($attendanceSemesterSummary['months'] as $ym => $mInf): ?>
                            <th class="p-2 border-r border-gray-200 bg-gray-50 text-gray-700 min-w-[70px]">
                                <div class="font-black"><?= htmlspecialchars($mInf['short_name']) ?></div>
                                <div class="text-[9px] text-gray-500 font-normal">เปิด <?= $mInf['opened_days'] ?> วัน</div>
                            </th>
                        <?php endforeach; ?>
                        <th class="p-2 border-r border-gray-200 bg-emerald-50 text-emerald-900 font-black min-w-[80px]">รวมวันมาเรียน</th>
                        <th class="p-2 border-r border-gray-200 bg-emerald-50 text-emerald-900 font-black min-w-[60px]">ร้อยละ (%)</th>
                        <th class="p-2 bg-emerald-100/70 text-emerald-950 font-black min-w-[80px]">ผลการประเมิน</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-gray-100 bg-white font-medium">
                    <?php if (empty($students)): ?>
                        <tr>
                            <td colspan="<?= count($attendanceSemesterSummary['months']) + 5 ?>" class="py-12 text-center text-sm font-bold text-gray-400">
                                ไม่พบข้อมูลนักเรียน
                            </td>
                        </tr>
                    <?php else: 
                        $sIdx = 1;
                        foreach ($students as $st): 
                            $sid = (string)$st['_id'];
                            $sData = $attendanceSemesterSummary['students'][$sid] ?? null;
                            if (!$sData) continue;
                            $fullName = trim(($st['prefix'] ?? '') . ($st['first_name'] ?? '') . ' ' . ($st['last_name'] ?? ''));
                            $sCode = $st['student_id'] ?? '-';
                            $isPassed = $sData['is_passed'];
                    ?>
                        <tr class="hover:bg-gray-50/80 transition-colors">
                            <td class="px-2 py-2 border-r border-gray-100 text-center font-bold text-gray-500"><?= $sIdx++ ?></td>
                            <td class="px-4 py-2 border-r border-gray-100 text-left whitespace-nowrap">
                                <div class="font-bold text-gray-900 text-xs"><?= htmlspecialchars($fullName) ?></div>
                                <div class="text-[10px] text-gray-400 font-mono"><?= htmlspecialchars($sCode) ?></div>
                            </td>

                            <?php foreach ($attendanceSemesterSummary['months'] as $ym => $mInf): 
                                $mDetail = $sData['months'][$ym] ?? ['attended' => 0, 'opened' => $mInf['opened_days']];
                            ?>
                                <td class="px-2 py-2 border-r border-gray-100 text-center font-bold text-gray-700">
                                    <?php if ($mInf['has_data']): ?>
                                        <span class="text-emerald-700"><?= $mDetail['attended'] ?></span>
                                        <span class="text-[10px] text-gray-400">/<?= $mDetail['opened'] ?></span>
                                    <?php else: ?>
                                        <span class="text-gray-300">-</span>
                                    <?php endif; ?>
                                </td>
                            <?php endforeach; ?>

                            <!-- Semester Total -->
                            <td class="px-2 py-2 border-r border-gray-100 text-center font-black text-gray-900 bg-gray-50/50">
                                <span class="text-emerald-700"><?= $sData['total_attended'] ?></span>
                                <span class="text-xs text-gray-400">/<?= $sData['total_opened'] ?></span>
                            </td>

                            <!-- Percent -->
                            <td class="px-2 py-2 border-r border-gray-100 text-center font-black <?= $isPassed ? 'text-emerald-700' : 'text-rose-600' ?>">
                                <?= number_format($sData['overall_percent'], 1) ?>%
                            </td>

                            <!-- Evaluation Result -->
                            <td class="px-2 py-2 text-center">
                                <?php if ($isPassed): ?>
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-black bg-emerald-100 text-emerald-800 border border-emerald-200">
                                        <i class="fas fa-check mr-1 text-[8px]"></i> ผ่านเกณฑ์
                                    </span>
                                <?php else: ?>
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-black bg-rose-100 text-rose-800 border border-rose-200">
                                        <i class="fas fa-times mr-1 text-[8px]"></i> มส (ไม่ผ่าน)
                                    </span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>
