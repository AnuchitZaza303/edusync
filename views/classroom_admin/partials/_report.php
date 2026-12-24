<?php
/**
 * หน้า UI สำหรับเลือกเงื่อนไขพิมพ์รายงาน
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
?>

<div class="mb-8 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
    <div>
        <h1 class="text-3xl font-extrabold text-transparent bg-clip-text bg-gradient-to-r from-blue-600 to-indigo-600 tracking-tight">รายงาน PDF</h1>
        <p class="text-sm text-gray-500 mt-2 font-medium">ออกรายงานสรุปข้อมูลเพื่อนำไปใช้งานหรือจัดเก็บในรูปแบบที่สวยงาม</p>
    </div>
</div>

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
        <div class="bg-red-50 border border-red-200 text-red-800 rounded-2xl p-5 flex items-start shadow-sm mb-8 animate-pulse">
            <div class="bg-red-100 text-red-600 rounded-full p-2 mr-4 flex-shrink-0">
                <i class="fas fa-exclamation-circle"></i>
            </div>
            <div class="mt-1 font-medium"><?= htmlspecialchars((string)$_SESSION['error']) ?></div>
        </div>
        <?php unset($_SESSION['error']); ?>
    <?php endif; ?>

    <div class="bg-white rounded-[2rem] shadow-[0_8px_30px_rgb(0,0,0,0.04)] border border-gray-100 overflow-hidden max-w-4xl relative group">
        <!-- Decorative background blur elements -->
        <div class="absolute top-0 right-0 w-64 h-64 bg-gradient-to-br from-blue-50 to-indigo-50 rounded-full blur-3xl opacity-50 pointer-events-none group-hover:opacity-80 transition-opacity duration-700"></div>
        <div class="absolute bottom-0 left-0 w-48 h-48 bg-gradient-to-tr from-purple-50 to-pink-50 rounded-full blur-3xl opacity-40 pointer-events-none group-hover:opacity-70 transition-opacity duration-700"></div>

        <div class="p-8 sm:p-10 relative z-10">
            <form id="reportForm" action="<?= BASE_URL ?>/report/export" method="POST">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(\App\Helpers\ClassroomAdminTermHelper::getCsrfToken()) ?>">
                <input type="hidden" name="term_id" value="<?= htmlspecialchars($reportTermId) ?>">
                
                <?php if ($reportTerm): ?>
                <div class="mb-6 flex items-center justify-between flex-wrap gap-2 px-4 py-3 rounded-2xl <?= !empty($isReadOnlyTerm) ? 'bg-amber-50 border border-amber-200 text-amber-900' : 'bg-blue-50/70 border border-blue-100 text-blue-900' ?>">
                    <div class="flex items-center gap-2.5 text-sm font-bold">
                        <i class="fas <?= !empty($isReadOnlyTerm) ? 'fa-clock-rotate-left text-amber-600' : 'fa-calendar-check text-blue-600' ?>"></i>
                        <span>ข้อมูลสำหรับรายงาน: ภาคเรียนที่ <?= htmlspecialchars($reportTerm['semester'] ?? '-') ?> ปีการศึกษา <?= htmlspecialchars($reportTerm['year'] ?? '-') ?></span>
                    </div>
                    <?php if (!empty($isReadOnlyTerm)): ?>
                    <span class="text-xs font-bold px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-800 border border-amber-200">ข้อมูลย้อนหลัง</span>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                    <!-- เลือกห้องเรียน -->
                    <div class="col-span-1 md:col-span-2 group/field">
                        <label class="flex items-center text-sm font-bold text-gray-700 mb-3 cursor-pointer">
                            <span class="w-8 h-8 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center mr-3 group-hover/field:bg-blue-600 group-hover/field:text-white group-hover/field:shadow-md group-hover/field:shadow-blue-500/20 transform group-hover/field:scale-110 transition-all duration-300">
                                <i class="fas fa-chalkboard-teacher text-xs"></i>
                            </span>
                            ห้องเรียนที่ต้องการออกรายงาน
                        </label>
                        <select name="classroom_id" class="w-full bg-gray-50/50 border border-gray-200 text-gray-700 rounded-2xl px-5 py-3.5 focus:ring-4 focus:ring-blue-500/10 focus:border-blue-500 focus:bg-white hover:border-gray-300 outline-none transition-all duration-300 cursor-pointer shadow-sm">
                            <?php foreach ($classrooms as $c): ?>
                                <option value="<?= $c['_id'] ?>">ชั้น <?= htmlspecialchars($c['level'] ?? '') ?> / <?= htmlspecialchars($c['room'] ?? '') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- เลือกประเภทรายงาน -->
                    <div class="col-span-1 group/field">
                        <label class="flex items-center text-sm font-bold text-gray-700 mb-3 cursor-pointer">
                            <span class="w-8 h-8 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center mr-3 group-hover/field:bg-indigo-600 group-hover/field:text-white group-hover/field:shadow-md group-hover/field:shadow-indigo-500/20 transform group-hover/field:scale-110 transition-all duration-300">
                                <i class="fas fa-file-invoice text-xs"></i>
                            </span>
                            ประเภทรายงาน
                        </label>
                        <select name="report_type" class="w-full bg-gray-50/50 border border-gray-200 text-gray-700 rounded-2xl px-5 py-3.5 focus:ring-4 focus:ring-indigo-500/10 focus:border-indigo-500 focus:bg-white hover:border-gray-300 outline-none transition-all duration-300 cursor-pointer shadow-sm">
                            <option value="attendance">สรุปการมาเรียนรายเดือน</option>
                            <option value="attendance_semester">สรุปการมาเรียนรายภาคเรียน</option>
                            <option value="milk">สรุปการดื่มนมรายเดือน</option>
                            <option value="milk_semester">สรุปการดื่มนมรายภาคเรียน</option>
                            <option value="lunch">สรุปการรับประทานอาหารกลางวันรายเดือน</option>
                            <option value="lunch_semester">สรุปการรับประทานอาหารกลางวันรายภาคเรียน</option>
                            <option value="toothbrush">สรุปการแปรงฟันรายเดือน</option>
                            <option value="toothbrush_semester">สรุปการแปรงฟันรายภาคเรียน</option>
                            <option value="savings">สรุปการออมเงินรายเดือน</option>
                            <option value="savings_semester">สรุปการออมเงินรายภาคเรียน</option>
                            <option value="growth">สรุปน้ำหนักและส่วนสูงรายเดือน</option>
                            <option value="growth_semester">สรุปน้ำหนักและส่วนสูงรายภาคเรียน</option>
                        </select>
                    </div>

                    <!-- เลือกเดือน -->
                    <div class="col-span-1 group/field">
                        <label class="flex items-center text-sm font-bold text-gray-700 mb-3 cursor-pointer">
                            <span class="w-8 h-8 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center mr-3 group-hover/field:bg-purple-600 group-hover/field:text-white group-hover/field:shadow-md group-hover/field:shadow-purple-500/20 transform group-hover/field:scale-110 transition-all duration-300">
                                <i class="fas fa-calendar-alt text-xs"></i>
                            </span>
                            ประจำเดือน
                        </label>
                        <select name="month" class="w-full bg-gray-50/50 border border-gray-200 text-gray-700 rounded-2xl px-5 py-3.5 focus:ring-4 focus:ring-purple-500/10 focus:border-purple-500 focus:bg-white hover:border-gray-300 outline-none transition-all duration-300 cursor-pointer shadow-sm">
                            <?php 
                            foreach (array_reverse($termMonths) as $val) {
                                $parts = explode('-', $val);
                                $m = $parts[1] ?? '01';
                                $y = (int)($parts[0] ?? date('Y')) + 543;
                                $label = ($thaiMonths[$m] ?? $m) . ' ' . $y;
                                $selected = ($val === $currentMonth) ? 'selected' : '';
                                echo "<option value=\"{$val}\" {$selected}>{$label}</option>";
                            }
                            ?>
                        </select>
                    </div>
                </div>

                <div class="mt-10 pt-8 border-t border-gray-100 flex justify-end">
                    <button type="submit" id="submitBtn" class="bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white px-8 py-3.5 rounded-2xl font-bold shadow-lg shadow-blue-500/30 hover:shadow-indigo-600/40 transform hover:-translate-y-1 transition-all duration-300 flex items-center gap-3 disabled:opacity-50 disabled:cursor-not-allowed">
                        <i id="btnSpinner" class="fas fa-circle-notch fa-spin hidden"></i>
                        <i class="fas fa-print"></i>
                        <span id="btnText">สร้างรายงาน PDF</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
<?php endif; ?>

<!-- PDF Modal -->
<div id="pdfModal" class="fixed inset-0 z-[70] hidden flex items-center justify-center p-4 sm:p-6 opacity-0 transition-opacity duration-300">
    <div class="absolute inset-0 bg-gray-900/60 backdrop-blur-sm" onclick="closePdfModal()"></div>
    <div class="bg-white rounded-[2rem] shadow-2xl w-full max-w-5xl h-[90vh] flex flex-col relative z-10 overflow-hidden scale-95 transition-transform duration-300" id="pdfModalContent">
        <div class="flex justify-between items-center px-8 py-5 border-b border-gray-100 bg-white">
            <h3 class="text-xl font-extrabold text-gray-800 flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-red-50 text-red-500 flex items-center justify-center">
                    <i class="fas fa-file-pdf"></i>
                </div>
                แสดงตัวอย่างรายงาน
            </h3>
            <button type="button" onclick="closePdfModal()" class="text-gray-400 hover:text-gray-700 hover:bg-gray-100 rounded-xl w-10 h-10 flex items-center justify-center transition-colors">
                <i class="fas fa-times text-lg"></i>
            </button>
        </div>
        <div class="flex-1 bg-gray-50/50 p-4 sm:p-6 relative">
            <iframe id="pdfIframe" class="w-full h-full rounded-xl border border-gray-200 shadow-inner bg-white" src=""></iframe>
        </div>
        <div class="px-8 py-5 border-t border-gray-100 bg-white flex justify-end gap-3">
            <button type="button" onclick="closePdfModal()" class="bg-gray-100 hover:bg-gray-200 text-gray-700 px-6 py-3 rounded-xl font-bold transition-colors">ปิดหน้าต่าง</button>
        </div>
    </div>
</div>

<script>
let objectUrl = null;

document.getElementById('reportForm')?.addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const form = this;
    const btn = document.getElementById('submitBtn');
    const btnText = document.getElementById('btnText');
    const btnSpinner = document.getElementById('btnSpinner');
    
    // Show loading
    btn.disabled = true;
    btnText.textContent = 'กำลังสร้าง...';
    btnSpinner.classList.remove('hidden');
    
    try {
        const formData = new FormData(form);
        const response = await fetch(form.action, {
            method: 'POST',
            body: formData
        });
        
        if (!response.ok) {
            throw new Error('เกิดข้อผิดพลาดจากเซิร์ฟเวอร์');
        }
        
        const blob = await response.blob();
        
        if (blob.type !== 'application/pdf') {
            // ถ้าเซิร์ฟเวอร์ส่งกลับมาไม่ใช่ PDF (เช่นหน้า Error)
            const text = await blob.text();
            console.error('Server response:', text);
            throw new Error('เกิดข้อผิดพลาดในการออกรายงาน กรุณาลองใหม่อีกครั้ง');
        }
        
        // Create Object URL
        if (objectUrl) {
            URL.revokeObjectURL(objectUrl);
        }
        objectUrl = URL.createObjectURL(blob);
        
        // Show modal with animation
        const modal = document.getElementById('pdfModal');
        const modalContent = document.getElementById('pdfModalContent');
        const iframe = document.getElementById('pdfIframe');
        
        iframe.src = objectUrl;
        
        modal.classList.remove('hidden');
        // Trigger reflow
        void modal.offsetWidth;
        modal.classList.remove('opacity-0');
        modalContent.classList.remove('scale-95');
        
    } catch (error) {
        alert(error.message);
    } finally {
        // Reset loading
        btn.disabled = false;
        btnText.textContent = 'สร้างรายงาน PDF';
        btnSpinner.classList.add('hidden');
    }
});

function closePdfModal() {
    const modal = document.getElementById('pdfModal');
    const modalContent = document.getElementById('pdfModalContent');
    const iframe = document.getElementById('pdfIframe');
    
    modal.classList.add('opacity-0');
    modalContent.classList.add('scale-95');
    
    setTimeout(() => {
        modal.classList.add('hidden');
        iframe.src = '';
    }, 300); // Wait for transition
}
</script>
