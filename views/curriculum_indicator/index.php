<?php
/**
 * EduSync - View: ตัวชี้วัดรายวิชาตามหลักสูตร (ฝ่ายวิชาการ)
 * 
 * สำหรับกำหนดและจัดการตัวชี้วัดของแต่ละรายวิชา แต่ละระดับชั้น
 * อิงตามหลักสูตรแกนกลางการศึกษาขั้นพื้นฐาน พ.ศ. 2551 (ฉบับปรับปรุง 2560)
 */

$user = \App\Middleware\Auth::user();
?>

<div class="w-full animate-fade-in space-y-6 pb-12">
    <!-- Header Card -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 bg-white p-6 rounded-2xl border border-gray-100 shadow-[0_4px_20px_rgb(0,0,0,0.03)]">
        <div class="flex items-center gap-4">
            <div class="w-14 h-14 rounded-2xl bg-gradient-to-tr from-purple-600 to-indigo-600 text-white flex items-center justify-center text-2xl shadow-lg shadow-purple-500/20 shrink-0">
                <i class="fas fa-list-check"></i>
            </div>
            <div>
                <div class="flex items-center gap-2">
                    <h1 class="text-2xl font-black text-gray-900 tracking-tight">ตัวชี้วัดรายวิชาตามหลักสูตร</h1>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-purple-50 text-purple-700 border border-purple-200">
                        ฝ่ายวิชาการ
                    </span>
                </div>
                <p class="text-xs sm:text-sm text-gray-500 font-medium mt-0.5">
                    แสดงรายการตัวชี้วัดมาตรฐานตามหลักสูตรแกนกลาง เพื่อให้ครูผู้สอนเลือกนำไปใช้ และครูผู้สอนจะเป็นผู้กำหนดคะแนนของแต่ละตัวชี้วัดเอง
                </p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <button type="button" onclick="seedDefaultCurriculum()" class="py-2.5 px-4 inline-flex items-center gap-x-2 text-xs sm:text-sm font-bold rounded-xl border border-gray-200 bg-white text-gray-700 hover:bg-gray-50 shadow-sm transition-all" title="นำเข้าตัวชี้วัดมาตรฐานแกนกลางอัตโนมัติ">
                <i class="fas fa-cloud-arrow-down text-purple-600"></i>
                <span>นำเข้าตัวชี้วัดมาตรฐาน</span>
            </button>

            <button type="button" onclick="openAddIndicatorModal()" class="py-2.5 px-5 inline-flex items-center gap-x-2 text-xs sm:text-sm font-bold rounded-xl border border-transparent bg-gradient-to-r from-purple-600 to-indigo-600 text-white hover:shadow-lg hover:shadow-purple-500/25 hover:scale-[1.02] active:scale-[0.98] transition-all">
                <i class="fas fa-plus-circle"></i>
                <span>เพิ่มตัวชี้วัดใหม่</span>
            </button>
        </div>
    </div>

    <!-- Filter Bar: Level Selector & Search -->
    <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm space-y-4">
        <!-- ระดับชั้น Tabs/Pills -->
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-1.5">
                <span class="text-xs font-bold text-gray-400 mr-2 uppercase tracking-wide">
                    <i class="fas fa-layer-group mr-1"></i> เลือกระดับชั้น:
                </span>
                <?php foreach ($availableLevels as $lvl): 
                    $isActive = ($selectedLevel === $lvl);
                ?>
                    <a href="<?= BASE_URL ?>/curriculum-indicator?level=<?= urlencode($lvl) ?>&area=<?= urlencode($selectedArea) ?>"
                       class="px-4 py-2 rounded-xl text-xs font-black transition-all <?= $isActive ? 'bg-gradient-to-r from-purple-600 to-indigo-600 text-white shadow-md shadow-purple-500/20 scale-105' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' ?>">
                        ชั้น <?= htmlspecialchars($lvl) ?>
                    </a>
                <?php endforeach; ?>
            </div>

            <!-- ค้นหาตัวชี้วัด -->
            <div class="w-full sm:w-64">
                <div class="relative">
                    <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-xs"></i>
                    <input type="text" id="curriculumSearchInput" onkeyup="filterCurriculumCards()" placeholder="ค้นหารหัส หรือข้อความตัวชี้วัด..." 
                           class="w-full pl-8 pr-3 py-1.5 bg-gray-50 border border-gray-200 rounded-xl text-xs font-bold outline-none focus:bg-white focus:border-purple-400">
                </div>
            </div>
        </div>

        <!-- ตัวกรองกลุ่มสาระการเรียนรู้ -->
        <div class="flex flex-wrap items-center gap-2 pt-2 border-t border-gray-100">
            <span class="text-xs font-bold text-gray-400 mr-2">กลุ่มสาระฯ:</span>
            <a href="<?= BASE_URL ?>/curriculum-indicator?level=<?= urlencode($selectedLevel) ?>&area=all"
               class="px-3 py-1.5 rounded-lg text-xs font-bold <?= $selectedArea === 'all' ? 'bg-purple-100 text-purple-800 border border-purple-300' : 'bg-gray-50 text-gray-600 hover:bg-gray-100 border border-gray-200' ?>">
                ทั้งหมด
            </a>
            <?php foreach (\App\Models\Subject::LEARNING_AREAS as $areaName => $meta): 
                if ($areaName === 'กิจกรรมพัฒนาผู้เรียน') continue;
                $isAreaActive = ($selectedArea === $areaName);
            ?>
                <a href="<?= BASE_URL ?>/curriculum-indicator?level=<?= urlencode($selectedLevel) ?>&area=<?= urlencode($areaName) ?>"
                   class="px-3 py-1.5 rounded-lg text-xs font-bold transition-all <?= $isAreaActive ? 'bg-purple-100 text-purple-800 border border-purple-300' : 'bg-gray-50 text-gray-600 hover:bg-gray-100 border border-gray-200' ?>">
                    <i class="fas <?= $meta['icon'] ?? 'fa-book' ?> mr-1 text-[10px]"></i>
                    <?= htmlspecialchars($areaName) ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Summary Statistics Cards -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="bg-white p-4 rounded-2xl border border-gray-100 shadow-sm flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center text-lg shrink-0">
                <i class="fas fa-list-ol"></i>
            </div>
            <div>
                <span class="text-[11px] text-gray-400 block font-medium">ตัวชี้วัดในชั้น <?= htmlspecialchars($selectedLevel) ?></span>
                <span class="text-lg font-black text-gray-800"><?= $totalIndicatorsCount ?> <span class="text-xs font-normal text-gray-400">รายการ</span></span>
            </div>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-gray-100 shadow-sm flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-lg shrink-0">
                <i class="fas fa-shapes"></i>
            </div>
            <div>
                <span class="text-[11px] text-gray-400 block font-medium">กลุ่มสาระในชั้นนี้</span>
                <span class="text-lg font-black text-indigo-700"><?= count($groupedIndicators) ?> <span class="text-xs font-normal text-gray-400">กลุ่มสาระ</span></span>
            </div>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-gray-100 shadow-sm flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-lg shrink-0">
                <i class="fas fa-database"></i>
            </div>
            <div>
                <span class="text-[11px] text-gray-400 block font-medium">ตัวชี้วัดทุกระดับชั้น (ป.1-6)</span>
                <span class="text-lg font-black text-blue-700"><?= $totalAllLevelsCount ?> <span class="text-xs font-normal text-gray-400">รายการ</span></span>
            </div>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-gray-100 shadow-sm flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-lg shrink-0">
                <i class="fas fa-award"></i>
            </div>
            <div>
                <span class="text-[11px] text-gray-400 block font-medium">อิงหลักสูตร</span>
                <span class="text-xs font-black text-emerald-700">แกนกลาง 2551 (ปรับปรุง 60)</span>
            </div>
        </div>
    </div>

    <!-- Indicators Grouped List View -->
    <?php if (empty($groupedIndicators)): ?>
        <div class="bg-white rounded-2xl p-12 border border-gray-100 text-center shadow-sm">
            <div class="w-16 h-16 mx-auto mb-4 rounded-2xl bg-purple-50 text-purple-500 flex items-center justify-center text-3xl">
                <i class="fas fa-inbox"></i>
            </div>
            <h3 class="text-base font-bold text-gray-800">ยังไม่มีตัวชี้วัดในเงื่อนไขที่เลือก</h3>
            <p class="text-xs text-gray-500 mt-1 max-w-md mx-auto">
                คุณสามารถกดปุ่ม "นำเข้าตัวชี้วัดมาตรฐาน" เพื่อดึงข้อมูลตามหลักสูตรแกนกลางของกระทรวงศึกษาธิการ หรือกด "เพิ่มตัวชี้วัดใหม่" ได้ทันที
            </p>
            <div class="mt-5 flex justify-center gap-3">
                <button type="button" onclick="seedDefaultCurriculum()" class="px-4 py-2 rounded-xl bg-purple-600 text-white text-xs font-bold hover:bg-purple-700 transition-all">
                    <i class="fas fa-cloud-arrow-down mr-1"></i> นำเข้าตัวชี้วัดมาตรฐาน
                </button>
            </div>
        </div>
    <?php else: ?>
        <div class="space-y-6" id="indicatorsListContainer">
            <?php foreach ($groupedIndicators as $areaName => $items): 
                $areaMeta = \App\Models\Subject::LEARNING_AREAS[$areaName] ?? ['color' => 'purple', 'icon' => 'fa-book'];
            ?>
                <div class="curriculum-area-group bg-white rounded-2xl border border-gray-100 shadow-[0_4px_20px_rgb(0,0,0,0.03)] overflow-hidden">
                    <!-- Area Group Header -->
                    <div class="p-4 bg-gray-50/70 border-b border-gray-100 flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 rounded-lg bg-purple-100 text-purple-700 flex items-center justify-center text-sm font-bold">
                                <i class="fas <?= $areaMeta['icon'] ?? 'fa-book' ?>"></i>
                            </div>
                            <div>
                                <h3 class="text-sm font-black text-gray-800">
                                    กลุ่มสาระการเรียนรู้<?= htmlspecialchars($areaName) ?>
                                </h3>
                                <span class="text-[11px] text-gray-500 font-medium">
                                    ระดับชั้น <?= htmlspecialchars($selectedLevel) ?> • <?= count($items) ?> ตัวชี้วัด
                                </span>
                            </div>
                        </div>

                        <button type="button" onclick="openAddIndicatorModal('<?= htmlspecialchars($areaName) ?>')" 
                                class="py-1 px-3 bg-white border border-gray-200 text-purple-700 hover:bg-purple-50 rounded-lg text-xs font-bold transition-all">
                            <i class="fas fa-plus mr-1"></i> เพิ่มในกลุ่มสาระนี้
                        </button>
                    </div>

                    <!-- Indicators Table -->
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-gray-50/30 border-b border-gray-100 text-[11px] font-black text-gray-500 uppercase tracking-wider">
                                    <th class="py-2.5 px-4 w-32">รหัสตัวชี้วัด</th>
                                    <th class="py-2.5 px-4 w-44">มาตรฐานการเรียนรู้</th>
                                    <th class="py-2.5 px-4">ข้อความตัวชี้วัด (รายละเอียด)</th>
                                    <th class="py-2.5 px-4 text-right w-24">จัดการ</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 text-xs">
                                <?php foreach ($items as $item): 
                                    $iid = (string) $item['_id'];
                                    $icode = $item['indicator_code'] ?? '';
                                    $iname = $item['indicator_name'] ?? '';
                                    $stdCode = $item['standard_code'] ?? '';
                                    $stdName = $item['standard_name'] ?? '';
                                ?>
                                    <tr class="indicator-row hover:bg-purple-50/15 transition-colors"
                                        data-code="<?= htmlspecialchars(strtolower($icode)) ?>"
                                        data-name="<?= htmlspecialchars(strtolower($iname)) ?>">
                                        
                                        <!-- Indicator Code Badge -->
                                        <td class="py-3 px-4 font-mono font-black text-purple-700 whitespace-nowrap">
                                            <span class="px-2 py-0.5 rounded-lg bg-purple-50 text-purple-800 border border-purple-200">
                                                <?= htmlspecialchars($icode) ?>
                                            </span>
                                        </td>

                                        <!-- Standard Code & Name -->
                                        <td class="py-3 px-4 text-gray-600 font-bold" title="<?= htmlspecialchars($stdName) ?>">
                                            <span class="block text-gray-800 font-black"><?= htmlspecialchars($stdCode) ?></span>
                                            <span class="text-[11px] text-gray-400 font-medium truncate block max-w-[150px]"><?= htmlspecialchars($stdName) ?></span>
                                        </td>

                                        <!-- Indicator Name -->
                                        <td class="py-3 px-4 text-gray-800 font-bold leading-relaxed">
                                            <?= htmlspecialchars($iname) ?>
                                        </td>

                                        <!-- Actions -->
                                        <td class="py-3 px-4 text-right whitespace-nowrap">
                                            <div class="flex items-center justify-end gap-1.5">
                                                <button type="button" onclick="editIndicator('<?= $iid ?>')" class="p-1.5 text-gray-400 hover:text-purple-600 hover:bg-purple-50 rounded-lg transition-colors" title="แก้ไข">
                                                    <i class="fas fa-edit text-xs"></i>
                                                </button>
                                                <button type="button" onclick="deleteIndicator('<?= $iid ?>', '<?= htmlspecialchars($icode) ?>')" class="p-1.5 text-gray-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition-colors" title="ลบ">
                                                    <i class="fas fa-trash-can text-xs"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<!-- Modal: เพิ่ม / แก้ไขตัวชี้วัดตามหลักสูตร -->
<div id="indicatorModal" class="hidden fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white w-full max-w-xl rounded-2xl shadow-2xl border border-gray-100 overflow-hidden animate-scale-up">
        <!-- Header -->
        <div class="bg-gradient-to-r from-purple-600 to-indigo-600 text-white p-5 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-white/20 flex items-center justify-center text-lg">
                    <i class="fas fa-list-check"></i>
                </div>
                <div>
                    <h3 class="text-base font-black" id="modalTitle">เพิ่มตัวชี้วัดตามหลักสูตร</h3>
                    <p class="text-xs text-purple-100 font-medium">ฝ่ายวิชาการ • หลักสูตรแกนกลางการศึกษาขั้นพื้นฐาน</p>
                </div>
            </div>
            <button type="button" onclick="closeIndicatorModal()" class="text-white/80 hover:text-white p-2 text-lg">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <!-- Form Body -->
        <form id="indicatorForm" onsubmit="submitIndicatorForm(event)" class="p-6 space-y-4">
            <input type="hidden" name="id" id="form_id">

            <div class="grid grid-cols-2 gap-4">
                <!-- ระดับชั้น -->
                <div>
                    <label class="block text-xs font-black text-gray-700 mb-1">ระดับชั้น <span class="text-rose-500">*</span></label>
                    <select name="level" id="form_level" required class="w-full py-2 px-3 bg-gray-50 border border-gray-200 rounded-xl text-xs font-bold outline-none focus:bg-white focus:border-purple-500">
                        <?php foreach ($availableLevels as $lvl): ?>
                            <option value="<?= $lvl ?>" <?= $selectedLevel === $lvl ? 'selected' : '' ?>>ชั้น <?= $lvl ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- กลุ่มสาระการเรียนรู้ -->
                <div>
                    <label class="block text-xs font-black text-gray-700 mb-1">กลุ่มสาระการเรียนรู้ <span class="text-rose-500">*</span></label>
                    <select name="learning_area" id="form_learning_area" required class="w-full py-2 px-3 bg-gray-50 border border-gray-200 rounded-xl text-xs font-bold outline-none focus:bg-white focus:border-purple-500">
                        <?php foreach (\App\Models\Subject::LEARNING_AREAS as $areaName => $meta): 
                            if ($areaName === 'กิจกรรมพัฒนาผู้เรียน') continue;
                        ?>
                            <option value="<?= $areaName ?>"><?= $areaName ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <!-- รหัสมาตรฐาน -->
                <div>
                    <label class="block text-xs font-black text-gray-700 mb-1">รหัสมาตรฐานการเรียนรู้</label>
                    <input type="text" name="standard_code" id="form_standard_code" placeholder="เช่น ท 1.1 หรือ ค 1.1" 
                           class="w-full py-2 px-3 bg-gray-50 border border-gray-200 rounded-xl text-xs font-bold outline-none focus:bg-white focus:border-purple-500">
                </div>

                <!-- รหัสตัวชี้วัด -->
                <div>
                    <label class="block text-xs font-black text-gray-700 mb-1">รหัสตัวชี้วัด <span class="text-rose-500">*</span></label>
                    <input type="text" name="indicator_code" id="form_indicator_code" required placeholder="เช่น ท 1.1 ป.4/1 หรือ ค 1.1 ป.4/1" 
                           class="w-full py-2 px-3 bg-gray-50 border border-gray-200 rounded-xl text-xs font-bold outline-none focus:bg-white focus:border-purple-500">
                </div>
            </div>

            <!-- ข้อความตัวชี้วัด -->
            <div>
                <label class="block text-xs font-black text-gray-700 mb-1">ข้อความตัวชี้วัด (คำอธิบายการประเมิน) <span class="text-rose-500">*</span></label>
                <textarea name="indicator_name" id="form_indicator_name" required rows="3" placeholder="ระบุข้อความตัวชี้วัดตามหลักสูตร เช่น อ่านออกเสียงข้อความ บทร้อยแก้ว และบทร้อยกรองได้ถูกต้อง..." 
                          class="w-full py-2 px-3 bg-gray-50 border border-gray-200 rounded-xl text-xs font-bold outline-none focus:bg-white focus:border-purple-500 leading-relaxed"></textarea>
            </div>

            <!-- ลำดับ -->
            <div>
                <label class="block text-xs font-black text-gray-700 mb-1">ลำดับการแสดงผล</label>
                <input type="number" name="order" id="form_order" value="1" min="1" 
                       class="w-full py-2 px-3 bg-gray-50 border border-gray-200 rounded-xl text-xs font-bold outline-none focus:bg-white focus:border-purple-500">
            </div>

            <!-- Modal Footer -->
            <div class="pt-4 border-t border-gray-100 flex items-center justify-end gap-2.5">
                <button type="button" onclick="closeIndicatorModal()" class="py-2 px-4 rounded-xl border border-gray-200 text-xs font-bold text-gray-600 hover:bg-gray-100">
                    ยกเลิก
                </button>
                <button type="submit" id="saveIndicatorBtn" class="py-2 px-5 rounded-xl bg-purple-600 text-white text-xs font-bold hover:bg-purple-700 shadow-sm transition-all">
                    บันทึกข้อมูล
                </button>
            </div>
        </form>
    </div>
</div>

<script>
/**
 * กรองค้นหาตัวชี้วัด Real-time
 */
function filterCurriculumCards() {
    const q = (document.getElementById('curriculumSearchInput')?.value || '').toLowerCase().trim();
    document.querySelectorAll('.indicator-row').forEach(row => {
        const code = row.getAttribute('data-code') || '';
        const name = row.getAttribute('data-name') || '';
        if (code.includes(q) || name.includes(q)) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
}

function openAddIndicatorModal(preselectedArea = '') {
    document.getElementById('indicatorForm').reset();
    document.getElementById('form_id').value = '';
    document.getElementById('modalTitle').textContent = 'เพิ่มตัวชี้วัดตามหลักสูตร';
    if (preselectedArea) {
        document.getElementById('form_learning_area').value = preselectedArea;
    }
    document.getElementById('indicatorModal').classList.remove('hidden');
}

function closeIndicatorModal() {
    document.getElementById('indicatorModal').classList.add('hidden');
}

async function editIndicator(id) {
    try {
        const res = await fetch(`<?= BASE_URL ?>/curriculum-indicator/get?id=${encodeURIComponent(id)}`);
        const json = await res.json();
        if (json.success && json.data) {
            const d = json.data;
            document.getElementById('form_id').value = d._id;
            document.getElementById('form_level').value = d.level || '<?= $selectedLevel ?>';
            document.getElementById('form_learning_area').value = d.learning_area || '';
            document.getElementById('form_standard_code').value = d.standard_code || '';
            document.getElementById('form_indicator_code').value = d.indicator_code || '';
            document.getElementById('form_indicator_name').value = d.indicator_name || '';
            document.getElementById('form_order').value = d.order || 1;
            document.getElementById('modalTitle').textContent = 'แก้ไขตัวชี้วัดตามหลักสูตร';
            document.getElementById('indicatorModal').classList.remove('hidden');
        }
    } catch (e) {
        console.error(e);
    }
}

async function submitIndicatorForm(e) {
    e.preventDefault();
    const form = document.getElementById('indicatorForm');
    const formData = new FormData(form);
    const id = formData.get('id');
    const url = id ? '<?= BASE_URL ?>/curriculum-indicator/update' : '<?= BASE_URL ?>/curriculum-indicator/store';

    const btn = document.getElementById('saveIndicatorBtn');
    btn.disabled = true;
    btn.textContent = 'กำลังบันทึก...';

    try {
        const res = await fetch(url, {
            method: 'POST',
            body: formData
        });
        const data = await res.json();
        if (data.success) {
            Swal.fire({
                icon: 'success',
                title: 'สำเร็จ',
                text: data.message,
                confirmButtonColor: '#9333ea',
                timer: 1500
            }).then(() => location.reload());
        } else {
            Swal.fire({
                icon: 'error',
                title: 'เกิดข้อผิดพลาด',
                text: data.message,
                confirmButtonColor: '#9333ea'
            });
            btn.disabled = false;
            btn.textContent = 'บันทึกข้อมูล';
        }
    } catch (err) {
        Swal.fire({
            icon: 'error',
            title: 'เกิดข้อผิดพลาด',
            text: 'ไม่สามารถติดต่อเซิร์ฟเวอร์ได้',
            confirmButtonColor: '#9333ea'
        });
        btn.disabled = false;
        btn.textContent = 'บันทึกข้อมูล';
    }
}

function deleteIndicator(id, code) {
    Swal.fire({
        title: `ยืนยันลบตัวชี้วัด ${code}?`,
        text: 'หากลบแล้วจะไม่สามารถกู้คืนได้',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#e11d48',
        cancelButtonColor: '#6b7280',
        confirmButtonText: 'ใช่, ลบเลย',
        cancelButtonText: 'ยกเลิก'
    }).then(async (result) => {
        if (result.isConfirmed) {
            const formData = new FormData();
            formData.append('id', id);

            const res = await fetch('<?= BASE_URL ?>/curriculum-indicator/delete', {
                method: 'POST',
                body: formData
            });
            const data = await res.json();
            if (data.success) {
                Swal.fire({
                    icon: 'success',
                    title: 'ลบสำเร็จ',
                    text: data.message,
                    confirmButtonColor: '#9333ea',
                    timer: 1200
                }).then(() => location.reload());
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'เกิดข้อผิดพลาด',
                    text: data.message,
                    confirmButtonColor: '#9333ea'
                });
            }
        }
    });
}

function seedDefaultCurriculum() {
    Swal.fire({
        title: 'นำเข้าตัวชี้วัดมาตรฐานตามหลักสูตร?',
        text: 'ระบบจะนำเข้าตัวชี้วัดมาตรฐานตามหลักสูตรแกนกลาง 2551 (ฉบับปรับปรุง 2560) สำหรับชั้น ป.1 ถึง ป.6 ครบทุกกลุ่มสาระ',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#9333ea',
        cancelButtonColor: '#6b7280',
        confirmButtonText: 'ใช่, นำเข้าข้อมูล',
        cancelButtonText: 'ยกเลิก'
    }).then(async (result) => {
        if (result.isConfirmed) {
            Swal.fire({
                title: 'กำลังนำเข้าข้อมูล...',
                allowOutsideClick: false,
                didOpen: () => Swal.showLoading()
            });

            const res = await fetch('<?= BASE_URL ?>/curriculum-indicator/seed-defaults', {
                method: 'POST'
            });
            const data = await res.json();
            if (data.success) {
                Swal.fire({
                    icon: 'success',
                    title: 'สำเร็จ',
                    text: data.message,
                    confirmButtonColor: '#9333ea'
                }).then(() => location.reload());
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'เกิดข้อผิดพลาด',
                    text: data.message,
                    confirmButtonColor: '#9333ea'
                });
            }
        }
    });
}
</script>
