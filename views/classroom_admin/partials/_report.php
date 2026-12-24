<?php
/**
 * EduSync - View: รายงาน PDF (แยกหมวดหมู่ รายเดือน และ รายภาคเรียน อย่างเป็นระบบ)
 */
$reportTerm = $selectedTerm ?? ($currentTerm ?? null);
$reportTermId = $selectedTermId ?? ($reportTerm ? (string)$reportTerm['_id'] : '');
$termMonths = \App\Helpers\ClassroomAdminTermHelper::getTermMonths($reportTerm);
$currentMonth = $defaultMonth ?? date('Y-m');
if (!in_array($currentMonth, $termMonths, true) && !empty($termMonths)) {
    $currentMonth = end($termMonths);
}
$thaiMonths = [
    '01' => 'มกราคม', '02' => 'กุมภาพันธ์', '03' => 'มีนาคม', '04' => 'เมษายน',
    '05' => 'พฤษภาคม', '06' => 'มิถุนายน', '07' => 'กรกฎาคม', '08' => 'สิงหาคม',
    '09' => 'กันยายน', '10' => 'ตุลาคม', '11' => 'พฤศจิกายน', '12' => 'ธันวาคม'
];

$formatThaiDateShort = function (?string $isoDate) use ($thaiMonths): string {
    if (!$isoDate || !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $isoDate, $m)) {
        return '-';
    }
    $d = (int)$m[3];
    $mo = $thaiMonths[$m[2]] ?? $m[2];
    $y = (int)$m[1] + 543;
    return "{$d} {$mo} {$y}";
};

$termSemesterLabel = $reportTerm
    ? ('ภาคเรียนที่ ' . ($reportTerm['semester'] ?? '-') . ' ปีการศึกษา ' . ($reportTerm['year'] ?? '-'))
    : 'ภาคเรียนปัจจุบัน';
$termDateRangeLabel = ($reportTerm && !empty($reportTerm['start_date']) && !empty($reportTerm['end_date']))
    ? ($formatThaiDateShort($reportTerm['start_date']) . ' – ' . $formatThaiDateShort($reportTerm['end_date']))
    : '';

$activeReportScope = (($_GET['scope'] ?? '') === 'semester') ? 'semester' : 'monthly';

$monthlyReports = [
    [
        'type'        => 'attendance',
        'title'       => 'สรุปการมาเรียนรายเดือน',
        'desc'        => 'ตารางเช็คชื่อรายวันครบทั้งเดือน พร้อมสรุปยอด มา / ป่วย / ลา / ขาด / สาย',
        'icon'        => 'fa-clipboard-user',
        'iconBg'      => 'bg-emerald-50 text-emerald-600 border-emerald-100',
        'btnClass'    => 'bg-emerald-600 hover:bg-emerald-700 shadow-emerald-500/20',
        'orientation' => 'A4 แนวนอน',
    ],
    [
        'type'        => 'milk',
        'title'       => 'สรุปการดื่มนมรายเดือน',
        'desc'        => 'บันทึกการดื่มนมโรงเรียนของนักเรียนรายวัน พร้อมสรุปยอดรายบุคคล',
        'icon'        => 'fa-glass-water',
        'iconBg'      => 'bg-sky-50 text-sky-600 border-sky-100',
        'btnClass'    => 'bg-sky-600 hover:bg-sky-700 shadow-sky-500/20',
        'orientation' => 'A4 แนวนอน',
    ],
    [
        'type'        => 'lunch',
        'title'       => 'สรุปอาหารกลางวันรายเดือน',
        'desc'        => 'บันทึกการรับประทานอาหารกลางวันรายวัน พร้อมสรุปจำนวนวันรับประทาน',
        'icon'        => 'fa-utensils',
        'iconBg'      => 'bg-amber-50 text-amber-600 border-amber-100',
        'btnClass'    => 'bg-amber-600 hover:bg-amber-700 shadow-amber-500/20',
        'orientation' => 'A4 แนวนอน',
    ],
    [
        'type'        => 'toothbrush',
        'title'       => 'สรุปการแปรงฟันรายเดือน',
        'desc'        => 'บันทึกกิจกรรมการแปรงฟันหลังอาหารกลางวันรายวัน พร้อมสรุปยอด',
        'icon'        => 'fa-tooth',
        'iconBg'      => 'bg-teal-50 text-teal-600 border-teal-100',
        'btnClass'    => 'bg-teal-600 hover:bg-teal-700 shadow-teal-500/20',
        'orientation' => 'A4 แนวนอน',
    ],
    [
        'type'        => 'savings',
        'title'       => 'สรุปการออมเงินรายเดือน',
        'desc'        => 'บันทึกยอดเงินออมรายวันของนักเรียน พร้อมรวมยอดรายคนและยอดทั้งห้อง',
        'icon'        => 'fa-piggy-bank',
        'iconBg'      => 'bg-pink-50 text-pink-600 border-pink-100',
        'btnClass'    => 'bg-pink-600 hover:bg-pink-700 shadow-pink-500/20',
        'orientation' => 'A4 แนวนอน',
    ],
    [
        'type'        => 'growth',
        'title'       => 'สรุปน้ำหนักและส่วนสูงรายเดือน',
        'desc'        => 'ข้อมูลน้ำหนัก ส่วนสูง อายุ และผลการประเมินเกณฑ์กรมอนามัยประจำเดือน',
        'icon'        => 'fa-weight-scale',
        'iconBg'      => 'bg-violet-50 text-violet-600 border-violet-100',
        'btnClass'    => 'bg-violet-600 hover:bg-violet-700 shadow-violet-500/20',
        'orientation' => 'A4 แนวตั้ง',
    ],
];

$semesterReports = [
    [
        'type'        => 'attendance_semester',
        'title'       => 'สรุปการมาเรียนรายภาคเรียน',
        'desc'        => 'รวมยอด มา / ป่วย / ลา / ขาด แยกแต่ละเดือนและยอดรวมตลอดทั้งภาคเรียน',
        'icon'        => 'fa-clipboard-user',
        'iconBg'      => 'bg-emerald-50 text-emerald-600 border-emerald-100',
        'btnClass'    => 'bg-emerald-600 hover:bg-emerald-700 shadow-emerald-500/20',
        'orientation' => 'A4 แนวนอน',
    ],
    [
        'type'        => 'milk_semester',
        'title'       => 'สรุปการดื่มนมรายภาคเรียน',
        'desc'        => 'สรุปจำนวนวันที่ดื่ม / ไม่ดื่ม / ขาด แยกทุกเดือนและรวมตลอดภาคเรียน',
        'icon'        => 'fa-glass-water',
        'iconBg'      => 'bg-sky-50 text-sky-600 border-sky-100',
        'btnClass'    => 'bg-sky-600 hover:bg-sky-700 shadow-sky-500/20',
        'orientation' => 'A4 แนวนอน',
    ],
    [
        'type'        => 'lunch_semester',
        'title'       => 'สรุปอาหารกลางวันรายภาคเรียน',
        'desc'        => 'สรุปจำนวนวันรับประทานอาหารกลางวันแยกแต่ละเดือนและรวมทั้งภาคเรียน',
        'icon'        => 'fa-utensils',
        'iconBg'      => 'bg-amber-50 text-amber-600 border-amber-100',
        'btnClass'    => 'bg-amber-600 hover:bg-amber-700 shadow-amber-500/20',
        'orientation' => 'A4 แนวนอน',
    ],
    [
        'type'        => 'toothbrush_semester',
        'title'       => 'สรุปการแปรงฟันรายภาคเรียน',
        'desc'        => 'สรุปจำนวนวันแปรงฟัน / ไม่แปรง / ขาด แยกแต่ละเดือนและรวมทั้งภาคเรียน',
        'icon'        => 'fa-tooth',
        'iconBg'      => 'bg-teal-50 text-teal-600 border-teal-100',
        'btnClass'    => 'bg-teal-600 hover:bg-teal-700 shadow-teal-500/20',
        'orientation' => 'A4 แนวนอน',
    ],
    [
        'type'        => 'savings_semester',
        'title'       => 'สรุปการออมเงินรายภาคเรียน',
        'desc'        => 'สรุปยอดเงินออมรวมแยกทุกเดือนและยอดสะสมทั้งภาคเรียน (บาท)',
        'icon'        => 'fa-piggy-bank',
        'iconBg'      => 'bg-pink-50 text-pink-600 border-pink-100',
        'btnClass'    => 'bg-pink-600 hover:bg-pink-700 shadow-pink-500/20',
        'orientation' => 'A4 แนวนอน',
    ],
    [
        'type'        => 'growth_semester',
        'title'       => 'สรุปน้ำหนักและส่วนสูงรายภาคเรียน',
        'desc'        => 'ตารางเปรียบเทียบพัฒนาการน้ำหนักและส่วนสูงของนักเรียนทุกเดือนในภาคเรียน',
        'icon'        => 'fa-weight-scale',
        'iconBg'      => 'bg-violet-50 text-violet-600 border-violet-100',
        'btnClass'    => 'bg-violet-600 hover:bg-violet-700 shadow-violet-500/20',
        'orientation' => 'A4 แนวตั้ง',
    ],
];
?>

<div class="space-y-6">
    <?php if (empty($classrooms)): ?>
        <div class="bg-yellow-50 border border-yellow-200 text-yellow-800 rounded-2xl p-5 flex items-start shadow-sm">
            <div class="bg-yellow-100 text-yellow-600 rounded-full p-2 mr-4 flex-shrink-0">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
            <div>
                <h3 class="font-bold text-lg">ไม่พบข้อมูลห้องเรียน</h3>
                <p class="text-sm mt-1 opacity-90">คุณยังไม่ได้รับมอบหมายให้ดูแลห้องเรียนใดๆ ไม่สามารถออกรายงานได้</p>
            </div>
        </div>
    <?php else: ?>
        <?php if (isset($_SESSION['error'])): ?>
            <div class="bg-red-50 border border-red-200 text-red-800 rounded-2xl p-4 flex items-center gap-3 shadow-sm">
                <div class="w-9 h-9 bg-red-100 text-red-600 rounded-xl flex items-center justify-center flex-shrink-0">
                    <i class="fas fa-exclamation-circle"></i>
                </div>
                <div class="font-bold text-sm"><?= htmlspecialchars((string)$_SESSION['error']) ?></div>
            </div>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>

        <!-- 1. Control Bar: ห้องเรียน + รูปแบบรายงาน (รายเดือน / รายภาคเรียน) -->
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5 sm:p-6">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                <!-- Classroom & Term Scope -->
                <div class="flex flex-col sm:flex-row sm:items-center gap-3 flex-wrap">
                    <div class="flex items-center gap-2.5">
                        <span class="w-9 h-9 rounded-xl bg-blue-50 text-blue-600 border border-blue-100 flex items-center justify-center flex-shrink-0">
                            <i class="fas fa-chalkboard-teacher text-sm"></i>
                        </span>
                        <div>
                            <label for="report-classroom-select" class="block text-[11px] font-bold text-gray-500 uppercase tracking-wide">ห้องเรียนที่ต้องการออกรายงาน</label>
                            <?php if (count($classrooms) === 1): ?>
                                <div class="text-sm font-black text-gray-900">
                                    ชั้น <?= htmlspecialchars(($classrooms[0]['level'] ?? '') . ' / ' . ($classrooms[0]['room'] ?? '')) ?>
                                </div>
                                <input type="hidden" id="report-classroom-select" value="<?= htmlspecialchars((string)$classrooms[0]['_id']) ?>">
                            <?php else: ?>
                                <select id="report-classroom-select" class="mt-0.5 bg-gray-50 border border-gray-200 text-gray-900 rounded-xl px-3 py-1.5 text-sm font-bold focus:border-blue-500 focus:ring-2 focus:ring-blue-500/15 outline-none cursor-pointer min-w-[180px]">
                                    <?php foreach ($classrooms as $c): ?>
                                        <option value="<?= htmlspecialchars((string)$c['_id']) ?>">ชั้น <?= htmlspecialchars(($c['level'] ?? '') . ' / ' . ($c['room'] ?? '')) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="hidden sm:block h-8 w-px bg-gray-200 mx-1"></div>

                    <div class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl border <?= !empty($isReadOnlyTerm) ? 'bg-amber-50 border-amber-200 text-amber-900' : 'bg-blue-50/70 border-blue-100 text-blue-900' ?>">
                        <i class="fas <?= !empty($isReadOnlyTerm) ? 'fa-clock-rotate-left text-amber-600' : 'fa-calendar-check text-blue-600' ?> text-xs"></i>
                        <span class="text-xs font-bold"><?= htmlspecialchars($termSemesterLabel) ?></span>
                        <?php if (!empty($isReadOnlyTerm)): ?>
                            <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 border border-amber-200 text-[10px] font-black">ย้อนหลัง</span>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Segmented Switcher: รายเดือน vs รายภาคเรียน -->
                <div class="inline-flex items-center bg-gray-100/90 p-1.5 rounded-2xl border border-gray-200/80 shadow-inner w-full sm:w-auto">
                    <button type="button" id="btnScopeMonthly" onclick="switchReportScope('monthly')"
                            class="flex-1 sm:flex-none inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl text-xs sm:text-sm font-bold transition-all <?= $activeReportScope === 'monthly' ? 'bg-white text-blue-700 shadow-sm' : 'text-gray-600 hover:text-gray-900' ?>">
                        <i class="fas fa-calendar-day <?= $activeReportScope === 'monthly' ? 'text-blue-600' : 'text-gray-400' ?>"></i>
                        <span>รายงานรายเดือน</span>
                        <span class="px-1.5 py-0.5 rounded-md text-[10px] font-black <?= $activeReportScope === 'monthly' ? 'bg-blue-100 text-blue-700' : 'bg-gray-200 text-gray-600' ?>">6</span>
                    </button>
                    <button type="button" id="btnScopeSemester" onclick="switchReportScope('semester')"
                            class="flex-1 sm:flex-none inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl text-xs sm:text-sm font-bold transition-all <?= $activeReportScope === 'semester' ? 'bg-white text-indigo-700 shadow-sm' : 'text-gray-600 hover:text-gray-900' ?>">
                        <i class="fas fa-layer-group <?= $activeReportScope === 'semester' ? 'text-indigo-600' : 'text-gray-400' ?>"></i>
                        <span>รายงานรายภาคเรียน</span>
                        <span class="px-1.5 py-0.5 rounded-md text-[10px] font-black <?= $activeReportScope === 'semester' ? 'bg-indigo-100 text-indigo-700' : 'bg-gray-200 text-gray-600' ?>">6</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- ================================================================== -->
        <!-- หมวด 1: รายงานรายเดือน (Monthly Reports)                           -->
        <!-- ================================================================== -->
        <div id="reportSectionMonthly" class="space-y-4 <?= $activeReportScope === 'monthly' ? '' : 'hidden' ?>">
            <!-- Monthly Sub-header + Month Picker -->
            <div class="bg-gradient-to-r from-blue-50/90 via-sky-50/60 to-white rounded-2xl border border-blue-100 p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div class="flex items-start sm:items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-blue-600 text-white flex items-center justify-center shadow-sm flex-shrink-0">
                        <i class="fas fa-calendar-day text-base"></i>
                    </div>
                    <div>
                        <h2 class="text-base sm:text-lg font-black text-gray-900">รายงานสรุปรายเดือน (Monthly Reports)</h2>
                        <p class="text-xs text-gray-600 mt-0.5">เลือกเดือนที่ต้องการ จากนั้นกด <strong>"สร้าง PDF"</strong> บนรายงานที่ต้องการได้ทันที</p>
                    </div>
                </div>

                <div class="flex items-center gap-2.5 bg-white border border-blue-200 rounded-xl px-3.5 py-2 shadow-sm w-full sm:w-auto">
                    <i class="fas fa-calendar-alt text-blue-600 text-sm"></i>
                    <label for="report-month-select" class="text-xs font-bold text-gray-500 whitespace-nowrap">ประจำเดือน:</label>
                    <select id="report-month-select" class="bg-transparent text-sm font-black text-gray-800 border-none outline-none focus:ring-0 cursor-pointer flex-1 sm:flex-none pr-1">
                        <?php
                        foreach (array_reverse($termMonths) as $val) {
                            $parts = explode('-', $val);
                            $m = $parts[1] ?? '01';
                            $y = (int)($parts[0] ?? date('Y')) + 543;
                            $label = ($thaiMonths[$m] ?? $m) . ' ' . $y;
                            $selected = ($val === $currentMonth) ? 'selected' : '';
                            echo '<option value="' . htmlspecialchars($val) . '" ' . $selected . '>' . htmlspecialchars($label) . '</option>';
                        }
                        ?>
                    </select>
                </div>
            </div>

            <!-- 6 Monthly Report Cards -->
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                <?php foreach ($monthlyReports as $rep): ?>
                <div class="bg-white rounded-2xl border border-gray-100 hover:border-blue-200 shadow-sm hover:shadow-md transition-all duration-200 p-5 flex flex-col justify-between gap-4 group">
                    <div>
                        <div class="flex items-start justify-between gap-3 mb-3">
                            <div class="w-11 h-11 rounded-xl border flex items-center justify-center flex-shrink-0 transition-transform duration-200 group-hover:scale-105 <?= $rep['iconBg'] ?>">
                                <i class="fas <?= $rep['icon'] ?> text-lg"></i>
                            </div>
                            <span class="px-2.5 py-1 rounded-full bg-gray-50 border border-gray-200 text-gray-500 text-[10px] font-bold">
                                <?= htmlspecialchars($rep['orientation']) ?>
                            </span>
                        </div>
                        <h3 class="text-base font-black text-gray-900"><?= htmlspecialchars($rep['title']) ?></h3>
                        <p class="text-xs text-gray-500 mt-1.5 leading-relaxed"><?= htmlspecialchars($rep['desc']) ?></p>
                    </div>
                    <div class="pt-3 border-t border-gray-100 flex items-center justify-between gap-2">
                        <span class="text-[11px] font-bold text-blue-600/80 flex items-center gap-1">
                            <i class="far fa-calendar"></i>
                            <span class="monthly-card-month-label"></span>
                        </span>
                        <button type="button"
                                data-report-type="<?= htmlspecialchars($rep['type']) ?>"
                                data-report-title="<?= htmlspecialchars($rep['title']) ?>"
                                onclick="generateClassroomReport(this)"
                                class="report-gen-btn px-4 py-2 rounded-xl text-white text-xs font-bold shadow-sm transition-all inline-flex items-center gap-2 disabled:opacity-50 disabled:cursor-not-allowed <?= $rep['btnClass'] ?>">
                            <i class="fas fa-file-pdf"></i>
                            <span>สร้าง PDF</span>
                        </button>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- ================================================================== -->
        <!-- หมวด 2: รายงานรายภาคเรียน (Semester Reports)                        -->
        <!-- ================================================================== -->
        <div id="reportSectionSemester" class="space-y-4 <?= $activeReportScope === 'semester' ? '' : 'hidden' ?>">
            <!-- Semester Sub-header -->
            <div class="bg-gradient-to-r from-indigo-50/90 via-purple-50/60 to-white rounded-2xl border border-indigo-100 p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div class="flex items-start sm:items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-indigo-600 text-white flex items-center justify-center shadow-sm flex-shrink-0">
                        <i class="fas fa-layer-group text-base"></i>
                    </div>
                    <div>
                        <h2 class="text-base sm:text-lg font-black text-gray-900">รายงานสรุปรายภาคเรียน (Semester Reports)</h2>
                        <p class="text-xs text-gray-600 mt-0.5">รวมข้อมูลทุกเดือนตลอดทั้ง<?= htmlspecialchars($termSemesterLabel) ?> ไว้ในเอกสารสรุปฉบับเดียว (ไม่ต้องเลือกเดือน)</p>
                    </div>
                </div>

                <?php if ($termDateRangeLabel !== ''): ?>
                <div class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-white border border-indigo-200 text-xs font-bold text-indigo-800 shadow-sm whitespace-nowrap">
                    <i class="fas fa-calendar-week text-indigo-500"></i>
                    <span><?= htmlspecialchars($termDateRangeLabel) ?></span>
                </div>
                <?php endif; ?>
            </div>

            <!-- 6 Semester Report Cards -->
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                <?php foreach ($semesterReports as $rep): ?>
                <div class="bg-white rounded-2xl border border-gray-100 hover:border-indigo-200 shadow-sm hover:shadow-md transition-all duration-200 p-5 flex flex-col justify-between gap-4 group">
                    <div>
                        <div class="flex items-start justify-between gap-3 mb-3">
                            <div class="w-11 h-11 rounded-xl border flex items-center justify-center flex-shrink-0 transition-transform duration-200 group-hover:scale-105 <?= $rep['iconBg'] ?>">
                                <i class="fas <?= $rep['icon'] ?> text-lg"></i>
                            </div>
                            <span class="px-2.5 py-1 rounded-full bg-indigo-50 border border-indigo-100 text-indigo-700 text-[10px] font-bold">
                                <?= htmlspecialchars($rep['orientation']) ?>
                            </span>
                        </div>
                        <h3 class="text-base font-black text-gray-900"><?= htmlspecialchars($rep['title']) ?></h3>
                        <p class="text-xs text-gray-500 mt-1.5 leading-relaxed"><?= htmlspecialchars($rep['desc']) ?></p>
                    </div>
                    <div class="pt-3 border-t border-gray-100 flex items-center justify-between gap-2">
                        <span class="text-[11px] font-bold text-indigo-600/80 flex items-center gap-1">
                            <i class="fas fa-layer-group"></i>
                            <span>ตลอด<?= htmlspecialchars($termSemesterLabel) ?></span>
                        </span>
                        <button type="button"
                                data-report-type="<?= htmlspecialchars($rep['type']) ?>"
                                data-report-title="<?= htmlspecialchars($rep['title']) ?>"
                                onclick="generateClassroomReport(this)"
                                class="report-gen-btn px-4 py-2 rounded-xl text-white text-xs font-bold shadow-sm transition-all inline-flex items-center gap-2 disabled:opacity-50 disabled:cursor-not-allowed <?= $rep['btnClass'] ?>">
                            <i class="fas fa-file-pdf"></i>
                            <span>สร้าง PDF</span>
                        </button>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- PDF Modal -->
<div id="pdfModal" class="fixed inset-0 z-[70] hidden flex items-center justify-center p-4 sm:p-6 opacity-0 transition-opacity duration-300">
    <div class="absolute inset-0 bg-gray-900/60 backdrop-blur-sm" onclick="closePdfModal()"></div>
    <div class="bg-white rounded-[2rem] shadow-2xl w-full max-w-5xl h-[90vh] flex flex-col relative z-10 overflow-hidden scale-95 transition-transform duration-300" id="pdfModalContent">
        <div class="flex justify-between items-center px-6 sm:px-8 py-4 sm:py-5 border-b border-gray-100 bg-white gap-3">
            <h3 class="text-base sm:text-lg font-extrabold text-gray-800 flex items-center gap-3 min-w-0">
                <div class="w-10 h-10 rounded-xl bg-red-50 text-red-500 flex items-center justify-center flex-shrink-0">
                    <i class="fas fa-file-pdf"></i>
                </div>
                <span id="pdfModalTitle" class="truncate">แสดงตัวอย่างรายงาน</span>
            </h3>
            <button type="button" onclick="closePdfModal()" class="text-gray-400 hover:text-gray-700 hover:bg-gray-100 rounded-xl w-10 h-10 flex items-center justify-center flex-shrink-0 transition-colors">
                <i class="fas fa-times text-lg"></i>
            </button>
        </div>
        <div class="flex-1 bg-gray-50/50 p-4 sm:p-6 relative">
            <iframe id="pdfIframe" class="w-full h-full rounded-xl border border-gray-200 shadow-inner bg-white" src=""></iframe>
        </div>
        <div class="px-6 sm:px-8 py-4 border-t border-gray-100 bg-white flex justify-end gap-3">
            <a id="pdfDownloadLink" href="#" download="report.pdf" class="bg-blue-600 hover:bg-blue-700 text-white px-5 py-2.5 rounded-xl text-sm font-bold inline-flex items-center gap-2 shadow-sm transition-colors">
                <i class="fas fa-download"></i> ดาวน์โหลด PDF
            </a>
            <button type="button" onclick="closePdfModal()" class="bg-gray-100 hover:bg-gray-200 text-gray-700 px-5 py-2.5 rounded-xl text-sm font-bold transition-colors">ปิดหน้าต่าง</button>
        </div>
    </div>
</div>

<script>
let reportObjectUrl = null;
const reportTermId = <?= json_encode($reportTermId) ?>;
const reportDefaultMonth = <?= json_encode($currentMonth) ?>;
const reportSemesterLabel = <?= json_encode($termSemesterLabel) ?>;
const reportCsrfToken = <?= json_encode(\App\Helpers\ClassroomAdminTermHelper::getCsrfToken()) ?>;

function syncMonthlyCardLabels() {
    const sel = document.getElementById('report-month-select');
    if (!sel) return;
    const label = sel.options[sel.selectedIndex] ? sel.options[sel.selectedIndex].text : '';
    document.querySelectorAll('.monthly-card-month-label').forEach(el => {
        el.textContent = label;
    });
}

function switchReportScope(scope) {
    const isSem = scope === 'semester';
    const secMonthly = document.getElementById('reportSectionMonthly');
    const secSemester = document.getElementById('reportSectionSemester');
    const btnMonthly = document.getElementById('btnScopeMonthly');
    const btnSemester = document.getElementById('btnScopeSemester');

    if (secMonthly) secMonthly.classList.toggle('hidden', isSem);
    if (secSemester) secSemester.classList.toggle('hidden', !isSem);

    if (btnMonthly) {
        btnMonthly.className = 'flex-1 sm:flex-none inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl text-xs sm:text-sm font-bold transition-all ' +
            (!isSem ? 'bg-white text-blue-700 shadow-sm' : 'text-gray-600 hover:text-gray-900');
        const icon = btnMonthly.querySelector('i');
        const badge = btnMonthly.querySelector('span:last-child');
        if (icon) icon.className = 'fas fa-calendar-day ' + (!isSem ? 'text-blue-600' : 'text-gray-400');
        if (badge) badge.className = 'px-1.5 py-0.5 rounded-md text-[10px] font-black ' + (!isSem ? 'bg-blue-100 text-blue-700' : 'bg-gray-200 text-gray-600');
    }

    if (btnSemester) {
        btnSemester.className = 'flex-1 sm:flex-none inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl text-xs sm:text-sm font-bold transition-all ' +
            (isSem ? 'bg-white text-indigo-700 shadow-sm' : 'text-gray-600 hover:text-gray-900');
        const icon = btnSemester.querySelector('i');
        const badge = btnSemester.querySelector('span:last-child');
        if (icon) icon.className = 'fas fa-layer-group ' + (isSem ? 'text-indigo-600' : 'text-gray-400');
        if (badge) badge.className = 'px-1.5 py-0.5 rounded-md text-[10px] font-black ' + (isSem ? 'bg-indigo-100 text-indigo-700' : 'bg-gray-200 text-gray-600');
    }

    try {
        const url = new URL(window.location.href);
        url.searchParams.set('tab', 'report');
        if (isSem) {
            url.searchParams.set('scope', 'semester');
        } else {
            url.searchParams.delete('scope');
        }
        window.history.replaceState({}, '', url.toString());
    } catch (e) {
        // ignore
    }
}

async function generateClassroomReport(btn) {
    const classroomEl = document.getElementById('report-classroom-select');
    const monthEl = document.getElementById('report-month-select');
    const classroomId = classroomEl ? classroomEl.value : '';
    const reportType = btn.dataset.reportType || '';
    const reportTitle = btn.dataset.reportTitle || 'รายงาน PDF';
    const isSemester = reportType.endsWith('_semester');
    const monthVal = (monthEl && monthEl.value) ? monthEl.value : reportDefaultMonth;
    const monthLabel = (monthEl && monthEl.options[monthEl.selectedIndex]) ? monthEl.options[monthEl.selectedIndex].text : '';

    if (!classroomId) {
        Swal.fire('แจ้งเตือน', 'กรุณาเลือกห้องเรียนก่อนสร้างรายงาน', 'warning');
        return;
    }

    const allBtns = document.querySelectorAll('.report-gen-btn');
    const originalHtml = btn.innerHTML;
    allBtns.forEach(b => { b.disabled = true; });
    btn.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i> <span>กำลังสร้าง...</span>';

    try {
        const formData = new FormData();
        formData.append('csrf_token', reportCsrfToken || window.CLASSROOM_ADMIN_CSRF || '');
        formData.append('term_id', reportTermId);
        formData.append('classroom_id', classroomId);
        formData.append('report_type', reportType);
        formData.append('month', monthVal);

        const response = await fetch('<?= BASE_URL ?>/report/export', {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/pdf, application/json'
            },
            body: formData
        });

        const contentType = (response.headers.get('content-type') || '').toLowerCase();

        if (!response.ok) {
            let errMsg = 'เกิดข้อผิดพลาดจากเซิร์ฟเวอร์ (HTTP ' + response.status + ')';
            let errDetail = '';
            if (contentType.includes('application/json')) {
                try {
                    const errJson = await response.json();
                    if (errJson && errJson.message) errMsg = errJson.message;
                    if (errJson && errJson.detail) errDetail = errJson.detail;
                } catch (e) {}
            }
            const err = new Error(errMsg);
            err.detail = errDetail;
            throw err;
        }

        if (contentType.includes('application/json')) {
            const json = await response.json();
            const err = new Error((json && json.message) ? json.message : 'ไม่สามารถสร้างไฟล์ PDF ได้');
            err.detail = (json && json.detail) ? json.detail : '';
            throw err;
        }

        const blob = await response.blob();
        const isPdf = contentType.includes('application/pdf') || (blob.type || '').toLowerCase().includes('pdf');
        if (!isPdf || blob.size === 0) {
            throw new Error('ไม่สามารถสร้างไฟล์ PDF ได้ กรุณาลองใหม่อีกครั้ง');
        }

        if (reportObjectUrl) {
            URL.revokeObjectURL(reportObjectUrl);
        }
        reportObjectUrl = URL.createObjectURL(blob);

        const modal = document.getElementById('pdfModal');
        const modalContent = document.getElementById('pdfModalContent');
        const iframe = document.getElementById('pdfIframe');
        const titleEl = document.getElementById('pdfModalTitle');
        const dlLink = document.getElementById('pdfDownloadLink');

        const scopeSuffix = isSemester ? reportSemesterLabel : ('ประจำเดือน ' + monthLabel);
        if (titleEl) titleEl.textContent = reportTitle + ' — ' + scopeSuffix;
        if (dlLink) {
            dlLink.href = reportObjectUrl;
            dlLink.download = reportType + '_' + (isSemester ? 'semester' : monthVal) + '.pdf';
        }

        iframe.src = reportObjectUrl;
        modal.classList.remove('hidden');
        void modal.offsetWidth;
        modal.classList.remove('opacity-0');
        modalContent.classList.remove('scale-95');
    } catch (error) {
        if (typeof Swal !== 'undefined') {
            const detailText = error.detail ? ('\n\nรายละเอียด: ' + error.detail) : '';
            Swal.fire({
                icon: 'error',
                title: 'เกิดข้อผิดพลาด',
                text: (error.message || 'ไม่สามารถสร้างรายงาน PDF ได้') + detailText
            });
        } else {
            alert(error.message);
        }
    } finally {
        btn.innerHTML = originalHtml;
        allBtns.forEach(b => { b.disabled = false; });
    }
}

function closePdfModal() {
    const modal = document.getElementById('pdfModal');
    const modalContent = document.getElementById('pdfModalContent');
    const iframe = document.getElementById('pdfIframe');

    modal.classList.add('opacity-0');
    modalContent.classList.add('scale-95');

    setTimeout(() => {
        modal.classList.add('hidden');
        iframe.src = '';
    }, 300);
}

document.addEventListener('DOMContentLoaded', () => {
    const monthEl = document.getElementById('report-month-select');
    if (monthEl) {
        monthEl.addEventListener('change', syncMonthlyCardLabels);
        syncMonthlyCardLabels();
    }
});
</script>
