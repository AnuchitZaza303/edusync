<?php
/**
 * EduSync - Partial: PP5 Page Header + Tab Switcher
 * ส่วนหัวของหน้า ปพ.5 แสดงชื่อหน้า, badge ครูประจำชั้น, ปุ่มพิมพ์/บันทึก
 * และแถบเลือก Tab (หน้าปก / คุณลักษณะ / การอ่านฯ)
 */
?>

<!-- Header (ซ่อนตอนพิมพ์) -->
<div class="print:hidden flex flex-col md:flex-row md:items-center md:justify-between gap-4 bg-white p-6 rounded-2xl border border-gray-100 shadow-[0_4px_20px_rgb(0,0,0,0.03)]">
    <div>
        <div class="flex items-center gap-3">
            <div class="w-12 h-12 bg-gradient-to-tr <?= $isReport ? 'from-emerald-600 to-teal-500' : ($isCover ? 'from-amber-600 to-amber-400' : ($isAttendance ? 'from-emerald-600 to-teal-500' : ($isScores ? 'from-purple-600 to-indigo-600' : ($isReading ? 'from-indigo-600 to-sky-500' : 'from-primary to-indigo-600')))) ?> rounded-2xl flex items-center justify-center text-white shadow-md shadow-primary/20">
                <i class="fas <?= $isReport ? 'fa-print' : ($isCover ? 'fa-file-invoice' : ($isAttendance ? 'fa-clipboard-user' : ($isScores ? 'fa-file-pen' : ($isReading ? 'fa-book-reader' : 'fa-award')))) ?> text-xl"></i>
            </div>
            <div>
                <h1 class="text-2xl font-black text-gray-900 tracking-tight flex items-center gap-2">
                    สมุดบันทึกผลการพัฒนาคุณภาพผู้เรียน (ปพ.5)
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-50 text-amber-800 border border-amber-200">
                        ครูประจำชั้น
                    </span>
                </h1>
                <p class="text-sm text-gray-500 font-medium mt-0.5">
                    <?php if ($isReport): ?>
                        แบบพิมพ์เอกสารและรายงาน ปพ.5 ฉบับทางการ อิงตามหลักสูตรแกนกลางการศึกษาขั้นพื้นฐาน 2551 (ฉบับปรับปรุง 2560)
                    <?php elseif ($isCover): ?>
                        หน้าปกสมุดบันทึกผลการพัฒนาคุณภาพผู้เรียน (ปพ.5) ฉบับทางการ อิงตามหลักสูตรแกนกลาง 2551 (ฉบับปรับปรุง 2560)
                    <?php elseif ($isAttendance): ?>
                        แบบบันทึกเวลาเรียน (ดึงข้อมูลอัตโนมัติจากธุรการชั้นเรียน) อิงตามหลักสูตรแกนกลาง 2551 (ฉบับปรับปรุง 2560)
                    <?php elseif ($isScores): ?>
                        แบบบันทึกคะแนนรายวิชา อิงตามสัดส่วนคะแนนระหว่างเรียนและปลายภาค (เช่น 70:30) ที่ฝ่ายวิชาการกำหนด
                    <?php elseif ($isReading): ?>
                        การประเมินความสามารถในการอ่าน คิดวิเคราะห์ และเขียน 5 ตัวชี้วัด อิงตามหลักสูตรแกนกลาง 2551 (ฉบับปรับปรุง 2560)
                    <?php else: ?>
                        การประเมินคุณลักษณะอันพึงประสงค์ 8 ประการ อิงตามหลักสูตรแกนกลางการศึกษาขั้นพื้นฐาน 2551 (ฉบับปรับปรุง 2560)
                    <?php endif; ?>
                </p>
            </div>
        </div>
    </div>
    
    <div class="flex flex-wrap items-center gap-2.5">
        <?php if ($isAttendance): ?>
            <a href="<?= BASE_URL ?>/classroom_admin?tab=attendance" class="py-2.5 px-4 inline-flex items-center gap-x-2 text-sm font-bold rounded-xl border border-gray-200 bg-white text-gray-700 hover:bg-gray-50 hover:border-gray-300 shadow-sm transition-all duration-200" title="ไปที่ระบบบันทึกการมาเรียน (ธุรการชั้นเรียน)">
                <i class="fas fa-external-link-alt text-emerald-600"></i> บันทึกในธุรการชั้นเรียน
            </a>
        <?php elseif ($isScores): ?>
            <?php if (!empty($currentSubject)): ?>
                <button type="button" onclick="openIndicatorConfigModal()" class="py-2.5 px-4 inline-flex items-center gap-x-2 text-sm font-bold rounded-xl border border-purple-200 bg-purple-50 text-purple-700 hover:bg-purple-100 hover:border-purple-300 shadow-sm transition-all duration-200">
                    <i class="fas fa-sliders text-purple-600"></i> ตั้งค่าตัวชี้วัด (สัดส่วน <?= $midtermRatio ?>:<?= $finalRatio ?>)
                </button>
                <button type="button" onclick="saveSubjectScoresBatch()" id="saveSubjectScoresBtn" class="py-2.5 px-5 inline-flex items-center gap-x-2 text-sm font-bold rounded-xl border border-transparent bg-gradient-to-r from-purple-600 to-indigo-600 text-white hover:shadow-lg hover:shadow-purple-500/25 hover:scale-[1.02] active:scale-[0.98] transition-all duration-200">
                    <i class="fas fa-save"></i> บันทึกคะแนนวิชานี้
                </button>
            <?php endif; ?>
        <?php elseif ($isReport): ?>
            <button type="button" onclick="window.print()" class="py-2.5 px-5 inline-flex items-center gap-x-2 text-sm font-bold rounded-xl border border-transparent bg-gradient-to-r from-emerald-600 to-teal-600 text-white hover:shadow-lg hover:shadow-emerald-500/25 hover:scale-[1.02] active:scale-[0.98] transition-all duration-200">
                <i class="fas fa-print"></i> สั่งพิมพ์เอกสาร
            </button>
        <?php elseif (!$isCover): ?>
            <button type="button" onclick="saveAllStudentsBatch()" id="saveAllTopBtn" class="py-2.5 px-5 inline-flex items-center gap-x-2 text-sm font-bold rounded-xl border border-transparent bg-gradient-to-r from-primary to-indigo-600 text-white hover:shadow-lg hover:shadow-primary/25 hover:scale-[1.02] active:scale-[0.98] transition-all duration-200">
                <i class="fas fa-save"></i> บันทึกข้อมูลทั้งห้อง
            </button>
        <?php endif; ?>
    </div>
</div>

<!-- Tab Switcher (6 Tabs: หน้าปก ปพ.5, บันทึกเวลาเรียน, บันทึกคะแนนรายวิชา, คุณลักษณะ 8 ข้อ, การอ่าน คิดวิเคราะห์ เขียน 5 ข้อ, พิมพ์รายงาน ปพ.5) -->
<div class="print:hidden flex flex-wrap items-center gap-2 bg-gray-100/90 p-1.5 rounded-2xl border border-gray-200/70 max-w-fit shadow-inner">
    <!-- Tab 1: หน้าปก ปพ.5 (Default First Tab) -->
    <a href="<?= BASE_URL ?>/pp5?classroom_id=<?= urlencode($selectedClassroomId) ?>&year=<?= urlencode($selectedYear) ?>&semester=<?= urlencode($selectedSemester) ?>&tab=cover"
       class="flex items-center gap-2.5 px-4 sm:px-5 py-2.5 rounded-xl font-bold text-xs sm:text-sm transition-all <?= $isCover ? 'bg-white text-amber-700 shadow-sm shadow-amber-500/10' : 'text-gray-500 hover:text-gray-900 hover:bg-white/60' ?>">
        <i class="fas fa-file-invoice <?= $isCover ? 'text-amber-600' : 'text-gray-400' ?>"></i>
        <span>หน้าปก ปพ.5</span>
        <span class="px-2 py-0.5 rounded-full text-[10px] font-black <?= $isCover ? 'bg-amber-100 text-amber-800' : 'bg-gray-200 text-gray-600' ?>">หน้าแรก</span>
    </a>

    <!-- Tab 2: บันทึกเวลาเรียน (ดึงจากธุรการชั้นเรียน) -->
    <a href="<?= BASE_URL ?>/pp5?classroom_id=<?= urlencode($selectedClassroomId) ?>&year=<?= urlencode($selectedYear) ?>&semester=<?= urlencode($selectedSemester) ?>&tab=attendance"
       class="flex items-center gap-2.5 px-4 sm:px-5 py-2.5 rounded-xl font-bold text-xs sm:text-sm transition-all <?= $isAttendance ? 'bg-white text-emerald-700 shadow-sm shadow-emerald-500/10' : 'text-gray-500 hover:text-gray-900 hover:bg-white/60' ?>">
        <i class="fas fa-clipboard-user <?= $isAttendance ? 'text-emerald-600' : 'text-gray-400' ?>"></i>
        <span>บันทึกเวลาเรียน</span>
        <span class="px-2 py-0.5 rounded-full text-[10px] font-black <?= $isAttendance ? 'bg-emerald-100 text-emerald-800' : 'bg-gray-200 text-gray-600' ?>">ธุรการ</span>
    </a>

    <!-- Tab 3: บันทึกคะแนนรายวิชา (สัดส่วนคะแนน 70:30) -->
    <a href="<?= BASE_URL ?>/pp5?classroom_id=<?= urlencode($selectedClassroomId) ?>&year=<?= urlencode($selectedYear) ?>&semester=<?= urlencode($selectedSemester) ?>&tab=scores"
       class="flex items-center gap-2.5 px-4 sm:px-5 py-2.5 rounded-xl font-bold text-xs sm:text-sm transition-all <?= $isScores ? 'bg-white text-purple-700 shadow-sm shadow-purple-500/10' : 'text-gray-500 hover:text-gray-900 hover:bg-white/60' ?>">
        <i class="fas fa-file-pen <?= $isScores ? 'text-purple-600' : 'text-gray-400' ?>"></i>
        <span>บันทึกคะแนนรายวิชา</span>
        <span class="px-2 py-0.5 rounded-full text-[10px] font-black <?= $isScores ? 'bg-purple-100 text-purple-800' : 'bg-gray-200 text-gray-600' ?>">70:30</span>
    </a>

    <!-- Tab 4: คุณลักษณะอันพึงประสงค์ -->
    <a href="<?= BASE_URL ?>/pp5?classroom_id=<?= urlencode($selectedClassroomId) ?>&year=<?= urlencode($selectedYear) ?>&semester=<?= urlencode($selectedSemester) ?>&tab=characteristic"
       class="flex items-center gap-2.5 px-4 sm:px-5 py-2.5 rounded-xl font-bold text-xs sm:text-sm transition-all <?= $isCharacteristic ? 'bg-white text-primary shadow-sm shadow-primary/10' : 'text-gray-500 hover:text-gray-900 hover:bg-white/60' ?>">
        <i class="fas fa-award <?= $isCharacteristic ? 'text-primary' : 'text-gray-400' ?>"></i>
        <span>คุณลักษณะอันพึงประสงค์</span>
        <span class="px-2 py-0.5 rounded-full text-[10px] font-black <?= $isCharacteristic ? 'bg-primary/10 text-primary' : 'bg-gray-200 text-gray-600' ?>">8 ข้อ</span>
    </a>

    <!-- Tab 5: การอ่าน คิดวิเคราะห์ และเขียน -->
    <a href="<?= BASE_URL ?>/pp5?classroom_id=<?= urlencode($selectedClassroomId) ?>&year=<?= urlencode($selectedYear) ?>&semester=<?= urlencode($selectedSemester) ?>&tab=reading"
       class="flex items-center gap-2.5 px-4 sm:px-5 py-2.5 rounded-xl font-bold text-xs sm:text-sm transition-all <?= $isReading ? 'bg-white text-indigo-700 shadow-sm shadow-indigo-500/10' : 'text-gray-500 hover:text-gray-900 hover:bg-white/60' ?>">
        <i class="fas fa-book-reader <?= $isReading ? 'text-indigo-600' : 'text-gray-400' ?>"></i>
        <span>การอ่าน คิดวิเคราะห์ และเขียน</span>
        <span class="px-2 py-0.5 rounded-full text-[10px] font-black <?= $isReading ? 'bg-indigo-100 text-indigo-800' : 'bg-gray-200 text-gray-600' ?>">5 ตัวชี้วัด</span>
    </a>

    <!-- Tab 6: พิมพ์รายงาน ปพ.5 -->
    <a href="<?= BASE_URL ?>/pp5?classroom_id=<?= urlencode($selectedClassroomId) ?>&year=<?= urlencode($selectedYear) ?>&semester=<?= urlencode($selectedSemester) ?>&tab=report"
       class="flex items-center gap-2.5 px-4 sm:px-5 py-2.5 rounded-xl font-bold text-xs sm:text-sm transition-all <?= $isReport ? 'bg-white text-emerald-700 shadow-sm shadow-emerald-500/10' : 'text-gray-500 hover:text-gray-900 hover:bg-white/60' ?>">
        <i class="fas fa-print <?= $isReport ? 'text-emerald-600' : 'text-gray-400' ?>"></i>
        <span>พิมพ์รายงาน</span>
        <span class="px-2 py-0.5 rounded-full text-[10px] font-black <?= $isReport ? 'bg-emerald-100 text-emerald-800' : 'bg-gray-200 text-gray-600' ?>">8 แบบ</span>
    </a>
</div>
