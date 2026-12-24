<?php
/**
 * EduSync - Partial: Classroom Administration Header + Tab Switcher + Term Selector
 * แสดงหัวเรื่องของระบบธุรการชั้นเรียน ตัวเลือกภาคเรียน/ปีการศึกษา แจ้งเตือนโหมดอ่านอย่างเดียว และแถบ Tab Switcher ทั้ง 8 ระบบ
 */

$academicYears  = $academicYears ?? [];
$currentTerm    = $currentTerm ?? null;
$selectedTerm   = $selectedTerm ?? $currentTerm;
$selectedTermId = $selectedTermId ?? ($selectedTerm ? (string)$selectedTerm['_id'] : '');
$currentTermId  = $currentTermId ?? ($currentTerm ? (string)$currentTerm['_id'] : '');
$isCurrentTerm  = isset($isCurrentTerm) ? (bool)$isCurrentTerm : ($selectedTermId !== '' && $selectedTermId === $currentTermId);
$isReadOnlyTerm = isset($isReadOnlyTerm) ? (bool)$isReadOnlyTerm : !$isCurrentTerm;
$defaultDate    = $defaultDate ?? date('Y-m-d');
$defaultMonth   = $defaultMonth ?? date('Y-m');

$termQuery = (!$isCurrentTerm && $selectedTermId !== '') ? '&term_id=' . urlencode($selectedTermId) : '';
$selectedYearLabel = $selectedTerm ? (($selectedTerm['semester'] ?? '-') . '/' . ($selectedTerm['year'] ?? '-')) : '-';
$currentYearLabel  = $currentTerm ? (($currentTerm['semester'] ?? '-') . '/' . ($currentTerm['year'] ?? '-')) : '-';

$tabDescriptions = [
    'daily_record' => 'บันทึกกิจกรรมประจำวันรวม (มาเรียน, ดื่มนม, อาหารกลางวัน, แปรงฟัน, ออมเงิน) ครบจบในหน้าเดียว',
    'attendance'   => 'บันทึกและเช็คชื่อการเข้าเรียนของนักเรียนรายวันและรายเดือน อิงตามปีการศึกษาและภาคเรียนที่เลือก',
    'milk'         => 'บันทึกการรับประทานนมโรงเรียนของนักเรียนรายวันและรายเดือน',
    'lunch'        => 'บันทึกการรับประทานอาหารกลางวันของนักเรียนรายวันและรายเดือน',
    'toothbrush'   => 'บันทึกกิจกรรมการแปรงฟันหลังอาหารกลางวันเพื่อสุขอนามัยที่ดีของนักเรียน',
    'growth'       => 'บันทึกน้ำหนักและส่วนสูง พร้อมประเมินเกณฑ์ภาวะโภชนาการและการเจริญเติบโตของนักเรียน',
    'savings'      => 'บันทึกการออมทรัพย์ของนักเรียนรายวันและสรุปยอดเงินออมประจำเดือน',
    'report'       => 'จัดทำและส่งออกรายงานสรุปกิจกรรมธุรการชั้นเรียนในรูปแบบเอกสาร PDF อย่างเป็นทางการ',
];

$activeDesc = $tabDescriptions[$activeTab] ?? $tabDescriptions['daily_record'];

$tabIcons = [
    'daily_record' => 'fa-tasks',
    'attendance'   => 'fa-clipboard-user',
    'milk'         => 'fa-glass-water',
    'lunch'        => 'fa-utensils',
    'toothbrush'   => 'fa-tooth',
    'growth'       => 'fa-weight-scale',
    'savings'      => 'fa-piggy-bank',
    'report'       => 'fa-file-pdf',
];

$tabColors = [
    'daily_record' => 'from-blue-600 to-indigo-600 text-blue-600',
    'attendance'   => 'from-emerald-600 to-teal-500 text-emerald-600',
    'milk'         => 'from-sky-600 to-blue-500 text-sky-600',
    'lunch'        => 'from-amber-600 to-orange-500 text-amber-600',
    'toothbrush'   => 'from-cyan-600 to-teal-500 text-cyan-600',
    'growth'       => 'from-violet-600 to-purple-500 text-violet-600',
    'savings'      => 'from-pink-600 to-rose-500 text-pink-600',
    'report'       => 'from-red-600 to-rose-500 text-red-600',
];
?>

<!-- Header Banner -->
<div class="print:hidden flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 bg-white p-6 rounded-2xl border border-gray-100 shadow-[0_4px_20px_rgb(0,0,0,0.03)]">
    <div>
        <div class="flex items-center gap-3.5">
            <div class="w-12 h-12 bg-gradient-to-tr <?= explode(' ', $tabColors[$activeTab] ?? 'from-primary to-indigo-600')[0] . ' ' . explode(' ', $tabColors[$activeTab] ?? 'from-primary to-indigo-600')[1] ?> rounded-2xl flex items-center justify-center text-white shadow-md shadow-primary/20 flex-shrink-0">
                <i class="fas <?= $tabIcons[$activeTab] ?? 'fa-clipboard-list' ?> text-xl"></i>
            </div>
            <div>
                <h1 class="text-2xl font-black text-gray-900 tracking-tight flex items-center gap-2.5 flex-wrap">
                    งานธุรการชั้นเรียน
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-primary/10 text-primary border border-primary/20">
                        ครูประจำชั้น
                    </span>
                    <span id="header-term-badge" class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-bold <?= $isReadOnlyTerm ? 'bg-amber-100 text-amber-800 border border-amber-200' : 'bg-emerald-50 text-emerald-700 border border-emerald-200' ?>">
                        <i class="fas <?= $isReadOnlyTerm ? 'fa-lock text-[10px]' : 'fa-circle text-[7px] text-emerald-500' ?>"></i>
                        <span id="header-term-badge-text">
                            ภาคเรียนที่ <?= htmlspecialchars($selectedYearLabel) ?><?= $isReadOnlyTerm ? ' (อ่านอย่างเดียว)' : ' (ปัจจุบัน)' ?>
                        </span>
                    </span>
                </h1>
                <p class="text-sm text-gray-500 font-medium mt-1">
                    <?= htmlspecialchars($activeDesc) ?>
                </p>
            </div>
        </div>
    </div>
    
    <div class="flex flex-wrap items-center gap-2.5">
        <?php if (!empty($academicYears)): ?>
        <form method="GET" action="<?= BASE_URL ?>/classroom_admin" class="flex items-center gap-2 bg-gray-50 border border-gray-200 hover:border-primary/40 rounded-xl px-3.5 py-2 shadow-sm transition-colors">
            <input type="hidden" name="tab" value="<?= htmlspecialchars($activeTab) ?>">
            <i class="fas fa-calendar-alt text-primary text-sm"></i>
            <label for="term-selector" class="text-xs font-bold text-gray-500 whitespace-nowrap">ภาคเรียน:</label>
            <select id="term-selector" name="term_id" onchange="this.form.submit()" class="bg-transparent text-sm font-bold text-gray-800 border-none outline-none focus:ring-0 cursor-pointer pr-1">
                <?php foreach ($academicYears as $ay):
                    $ayId = (string)$ay['_id'];
                    $ayIsCurrent = !empty($ay['is_current']);
                    $ayLabel = 'ภาคเรียนที่ ' . ($ay['semester'] ?? '-') . '/' . ($ay['year'] ?? '-');
                    $aySuffix = $ayIsCurrent ? ' (ปัจจุบัน)' : ' (ย้อนหลัง - อ่านอย่างเดียว)';
                ?>
                    <option value="<?= htmlspecialchars($ayId) ?>" <?= $ayId === $selectedTermId ? 'selected' : '' ?>>
                        <?= htmlspecialchars($ayLabel . $aySuffix) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </form>
        <?php endif; ?>

        <a href="<?= BASE_URL ?>/pp5?tab=attendance" class="py-2.5 px-4 inline-flex items-center gap-x-2 text-sm font-bold rounded-xl border border-emerald-200 bg-emerald-50 text-emerald-700 hover:bg-emerald-100 hover:border-emerald-300 shadow-sm transition-all duration-200" title="ไปยังแบบบันทึกเวลาเรียนใน ปพ.5">
            <i class="fas fa-file-shield text-emerald-600"></i> ไปที่ ปพ.5
        </a>
    </div>
</div>

<!-- Read-Only Notice Banner (แสดงเมื่อดูข้อมูลภาคเรียนอื่นที่ไม่ใช่ภาคเรียนปัจจุบัน) -->
<div id="term-readonly-banner" class="print:hidden <?= $isReadOnlyTerm ? '' : 'hidden' ?> flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 bg-amber-50 border border-amber-200/90 text-amber-900 px-5 py-3.5 rounded-2xl shadow-sm">
    <div class="flex items-start sm:items-center gap-3">
        <div class="w-9 h-9 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center flex-shrink-0 border border-amber-200">
            <i class="fas fa-lock text-sm"></i>
        </div>
        <div>
            <div class="text-sm font-black text-amber-900">โหมดดูข้อมูลย้อนหลัง (ไม่สามารถแก้ไขได้)</div>
            <p id="term-readonly-banner-text" class="text-xs font-medium text-amber-800 mt-0.5">
                กำลังแสดงข้อมูลภาคเรียนที่ <?= htmlspecialchars($selectedTerm['semester'] ?? '-') ?> ปีการศึกษา <?= htmlspecialchars($selectedTerm['year'] ?? '-') ?> — สามารถตรวจสอบและพิมพ์รายงานได้ แต่ไม่สามารถแก้ไขหรือบันทึกข้อมูลได้
            </p>
        </div>
    </div>
    <?php if ($currentTerm): ?>
    <a href="<?= BASE_URL ?>/classroom_admin?tab=<?= urlencode($activeTab) ?>" class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl bg-white hover:bg-amber-100/70 text-amber-900 border border-amber-300 text-xs font-bold shadow-sm transition-colors whitespace-nowrap">
        <i class="fas fa-rotate-left text-[11px]"></i>
        กลับภาคเรียนปัจจุบัน (<?= htmlspecialchars($currentYearLabel) ?>)
    </a>
    <?php endif; ?>
</div>

<!-- Tab Switcher (8 Tabs: กิจกรรมรวม, เช็คชื่อ, ดื่มนม, อาหารกลางวัน, แปรงฟัน, น้ำหนัก-ส่วนสูง, ออมเงิน, รายงาน PDF) -->
<div class="print:hidden overflow-x-auto pb-1 -mb-1">
    <div class="flex items-center gap-1.5 bg-gray-100/90 p-1.5 rounded-2xl border border-gray-200/70 min-w-max shadow-inner">
        <!-- Tab 1: กิจกรรมรวม (รายวัน) -->
        <a href="<?= BASE_URL ?>/classroom_admin?tab=daily_record<?= $termQuery ?>"
           class="flex items-center gap-2 px-3.5 py-2.5 rounded-xl font-bold text-xs sm:text-sm transition-all <?= $activeTab === 'daily_record' ? 'bg-white text-blue-700 shadow-sm shadow-blue-500/10' : 'text-gray-600 hover:text-gray-900 hover:bg-white/60' ?>">
            <i class="fas fa-tasks <?= $activeTab === 'daily_record' ? 'text-blue-600' : 'text-gray-400' ?>"></i>
            <span>กิจกรรมรวม</span>
            <span class="px-1.5 py-0.5 rounded-md text-[10px] font-black <?= $activeTab === 'daily_record' ? 'bg-blue-100 text-blue-800' : 'bg-gray-200 text-gray-600' ?>">รายวัน</span>
        </a>

        <!-- Tab 2: เช็คชื่อเข้าเรียน -->
        <a href="<?= BASE_URL ?>/classroom_admin?tab=attendance<?= $termQuery ?>"
           class="flex items-center gap-2 px-3.5 py-2.5 rounded-xl font-bold text-xs sm:text-sm transition-all <?= $activeTab === 'attendance' ? 'bg-white text-emerald-700 shadow-sm shadow-emerald-500/10' : 'text-gray-600 hover:text-gray-900 hover:bg-white/60' ?>">
            <i class="fas fa-clipboard-user <?= $activeTab === 'attendance' ? 'text-emerald-600' : 'text-gray-400' ?>"></i>
            <span>เช็คชื่อเข้าเรียน</span>
        </a>

        <!-- Tab 3: บันทึกการดื่มนม -->
        <a href="<?= BASE_URL ?>/classroom_admin?tab=milk<?= $termQuery ?>"
           class="flex items-center gap-2 px-3.5 py-2.5 rounded-xl font-bold text-xs sm:text-sm transition-all <?= $activeTab === 'milk' ? 'bg-white text-sky-700 shadow-sm shadow-sky-500/10' : 'text-gray-600 hover:text-gray-900 hover:bg-white/60' ?>">
            <i class="fas fa-glass-water <?= $activeTab === 'milk' ? 'text-sky-600' : 'text-gray-400' ?>"></i>
            <span>ดื่มนม</span>
        </a>

        <!-- Tab 4: บันทึกอาหารกลางวัน -->
        <a href="<?= BASE_URL ?>/classroom_admin?tab=lunch<?= $termQuery ?>"
           class="flex items-center gap-2 px-3.5 py-2.5 rounded-xl font-bold text-xs sm:text-sm transition-all <?= $activeTab === 'lunch' ? 'bg-white text-amber-700 shadow-sm shadow-amber-500/10' : 'text-gray-600 hover:text-gray-900 hover:bg-white/60' ?>">
            <i class="fas fa-utensils <?= $activeTab === 'lunch' ? 'text-amber-600' : 'text-gray-400' ?>"></i>
            <span>อาหารกลางวัน</span>
        </a>

        <!-- Tab 5: บันทึกการแปรงฟัน -->
        <a href="<?= BASE_URL ?>/classroom_admin?tab=toothbrush<?= $termQuery ?>"
           class="flex items-center gap-2 px-3.5 py-2.5 rounded-xl font-bold text-xs sm:text-sm transition-all <?= $activeTab === 'toothbrush' ? 'bg-white text-teal-700 shadow-sm shadow-teal-500/10' : 'text-gray-600 hover:text-gray-900 hover:bg-white/60' ?>">
            <i class="fas fa-tooth <?= $activeTab === 'toothbrush' ? 'text-teal-600' : 'text-gray-400' ?>"></i>
            <span>แปรงฟัน</span>
        </a>

        <!-- Tab 6: น้ำหนัก-ส่วนสูง -->
        <a href="<?= BASE_URL ?>/classroom_admin?tab=growth<?= $termQuery ?>"
           class="flex items-center gap-2 px-3.5 py-2.5 rounded-xl font-bold text-xs sm:text-sm transition-all <?= $activeTab === 'growth' ? 'bg-white text-violet-700 shadow-sm shadow-violet-500/10' : 'text-gray-600 hover:text-gray-900 hover:bg-white/60' ?>">
            <i class="fas fa-weight-scale <?= $activeTab === 'growth' ? 'text-violet-600' : 'text-gray-400' ?>"></i>
            <span>น้ำหนัก-ส่วนสูง</span>
        </a>

        <!-- Tab 7: บันทึกการออมเงิน -->
        <a href="<?= BASE_URL ?>/classroom_admin?tab=savings<?= $termQuery ?>"
           class="flex items-center gap-2 px-3.5 py-2.5 rounded-xl font-bold text-xs sm:text-sm transition-all <?= $activeTab === 'savings' ? 'bg-white text-pink-700 shadow-sm shadow-pink-500/10' : 'text-gray-600 hover:text-gray-900 hover:bg-white/60' ?>">
            <i class="fas fa-piggy-bank <?= $activeTab === 'savings' ? 'text-pink-600' : 'text-gray-400' ?>"></i>
            <span>การออมเงิน</span>
        </a>

        <!-- Tab 8: รายงาน PDF -->
        <a href="<?= BASE_URL ?>/classroom_admin?tab=report<?= $termQuery ?>"
           class="flex items-center gap-2 px-3.5 py-2.5 rounded-xl font-bold text-xs sm:text-sm transition-all <?= $activeTab === 'report' ? 'bg-white text-red-700 shadow-sm shadow-red-500/10' : 'text-gray-600 hover:text-gray-900 hover:bg-white/60' ?>">
            <i class="fas fa-file-pdf <?= $activeTab === 'report' ? 'text-red-600' : 'text-gray-400' ?>"></i>
            <span>รายงาน PDF</span>
        </a>
    </div>
</div>

<script>
window.CLASSROOM_ADMIN_CSRF = <?= json_encode(\App\Helpers\ClassroomAdminTermHelper::getCsrfToken()) ?>;

window.escapeHtml = function(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
};

window.CLASSROOM_ADMIN_TERM = {
    selectedTermId: <?= json_encode($selectedTermId) ?>,
    currentTermId: <?= json_encode($currentTermId) ?>,
    isReadOnlyTerm: <?= $isReadOnlyTerm ? 'true' : 'false' ?>,
    activeTermId: <?= json_encode($selectedTermId) ?>
};

window.updateTermReadOnlyBanner = function(data) {
    if (!data) return;
    const isReadOnly = !!data.is_readonly;
    const banner = document.getElementById('term-readonly-banner');
    const bannerText = document.getElementById('term-readonly-banner-text');
    const badge = document.getElementById('header-term-badge');
    const badgeText = document.getElementById('header-term-badge-text');

    if (data.term_id) {
        window.CLASSROOM_ADMIN_TERM.activeTermId = data.term_id;
    }

    const sem = data.semester || '-';
    const yr = data.academic_year || '-';

    if (banner) {
        if (isReadOnly) {
            banner.classList.remove('hidden');
            if (bannerText) {
                bannerText.textContent = `กำลังแสดงข้อมูลภาคเรียนที่ ${sem} ปีการศึกษา ${yr} — สามารถตรวจสอบและพิมพ์รายงานได้ แต่ไม่สามารถแก้ไขหรือบันทึกข้อมูลได้`;
            }
        } else {
            banner.classList.add('hidden');
        }
    }

    if (badge && badgeText) {
        badgeText.textContent = `ภาคเรียนที่ ${sem}/${yr}` + (isReadOnly ? ' (อ่านอย่างเดียว)' : ' (ปัจจุบัน)');
        const icon = badge.querySelector('i');
        if (isReadOnly) {
            badge.className = 'inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-100 text-amber-800 border border-amber-200';
            if (icon) icon.className = 'fas fa-lock text-[10px]';
        } else {
            badge.className = 'inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200';
            if (icon) icon.className = 'fas fa-circle text-[7px] text-emerald-500';
        }
    }
};
</script>
