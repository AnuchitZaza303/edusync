<?php
/**
 * EduSync - Partial: PP5 Subject Scores (บันทึกคะแนนรายวิชา)
 * 
 * แสดงผล 2 สถานะ:
 * 1. หน้ารายการวิชา (List รายวิชาของห้องเรียน) พร้อมแสดงสัดส่วนคะแนน (เช่น 70:30) จากฝ่ายวิชาการ
 * 2. หน้าบันทึกคะแนนตัวชี้วัดและคะแนนสอบปลายภาคของวิชาที่เลือก พร้อมคำนวณเกรดอัตโนมัติ
 */

$selectedSubjectId = trim($_GET['subject_id'] ?? '');
$isSubjectSelected = !empty($currentSubject);

// คำนวณผลรวมคะแนนเต็มของตัวชี้วัดปัจจุบัน
$indicatorsTotalMax = 0;
foreach ($subjectIndicators as $ind) {
    $indicatorsTotalMax += (float) ($ind['max_score'] ?? 0);
}
?>

<?php if (!$isSubjectSelected): ?>
    <!-- ══════════════════════════════════════════════════════════════════════════ -->
    <!-- สถานะที่ 1: รายการวิชาในห้องเรียน (Subject List View)                    -->
    <!-- ══════════════════════════════════════════════════════════════════════════ -->
    <div class="space-y-6">
        <!-- Banner แนะนำและสถิติภาพรวม -->
        <div class="bg-white rounded-2xl p-6 border border-gray-100 shadow-[0_4px_20px_rgb(0,0,0,0.03)] flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="flex items-center gap-4">
                <div class="w-14 h-14 rounded-2xl bg-gradient-to-tr from-purple-600 to-indigo-600 text-white flex items-center justify-center text-2xl shadow-lg shadow-purple-500/20 shrink-0">
                    <i class="fas fa-book-bookmark"></i>
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <h2 class="text-xl font-black text-gray-900 tracking-tight">รายวิชาในหลักสูตร ชั้น <?= htmlspecialchars($level) ?>/<?= htmlspecialchars($room) ?></h2>
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-purple-50 text-purple-700 border border-purple-200">
                            <?= count($gradeableSubjects) ?> รายวิชา
                        </span>
                    </div>
                    <p class="text-xs sm:text-sm text-gray-500 mt-1 font-medium">
                        เลือกรายวิชาเพื่อบันทึกคะแนนรายตัวชี้วัดและคะแนนสอบ โดยดึงสัดส่วนคะแนนที่ฝ่ายวิชาการกำหนดไว้ (เช่น 70:30)
                    </p>
                </div>
            </div>

            <!-- กล่องค้นหารายวิชา -->
            <div class="w-full md:w-72">
                <div class="relative">
                    <i class="fas fa-search absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400 text-xs"></i>
                    <input type="text" id="subjectSearchInput" onkeyup="filterSubjectCards()" placeholder="ค้นหารหัสวิชา หรือชื่อวิชา..." 
                           class="w-full pl-9 pr-4 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-bold text-gray-800 placeholder-gray-400 focus:bg-white focus:border-purple-500 focus:ring-2 focus:ring-purple-200 transition-all outline-none">
                </div>
            </div>
        </div>

        <!-- รายการการ์ดรายวิชา Grid -->
        <?php if (empty($gradeableSubjects)): ?>
            <div class="bg-white rounded-2xl p-12 border border-gray-100 text-center shadow-sm">
                <div class="w-16 h-16 mx-auto mb-4 rounded-2xl bg-gray-50 flex items-center justify-center text-gray-400 text-2xl">
                    <i class="fas fa-folder-open"></i>
                </div>
                <h3 class="text-base font-bold text-gray-800">ไม่พบข้อมูลโครงสร้างรายวิชาสำหรับระดับชั้นนี้</h3>
                <p class="text-xs text-gray-500 mt-1">กรุณาติดต่อฝ่ายวิชาการเพื่อกำหนดโครงสร้างรายวิชาในระบบ</p>
                <div class="mt-4">
                    <a href="<?= BASE_URL ?>/course-structure" class="inline-flex items-center gap-2 px-4 py-2 bg-primary text-white text-xs font-bold rounded-xl hover:bg-primary/90 transition-all">
                        <i class="fas fa-arrow-right"></i> ไปที่โครงสร้างหลักสูตร
                    </a>
                </div>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5" id="subjectGrid">
                <?php 
                foreach ($gradeableSubjects as $subj): 
                    $subId = (string) $subj['_id'];
                    $subCode = $subj['code'] ?? '-';
                    $subName = $subj['name'] ?? '-';
                    $subArea = $subj['learning_area'] ?? 'ทั่วไป';
                    $subType = $subj['type'] ?? 'พื้นฐาน';
                    $subCredits = $subj['credits'] ?? 1.0;
                    $subHours = $subj['hours_per_year'] ?? 40;
                    
                    // สัดส่วนคะแนนจากฝ่ายวิชาการ
                    $midRatio = (int) ($subj['ratio_midterm'] ?? 70);
                    $finRatio = (int) ($subj['ratio_final'] ?? 30);
                    if ($midRatio <= 0) $midRatio = 70;
                    if ($finRatio <= 0) $finRatio = 30;

                    // สรุปสถานะการประเมิน
                    $summaryInfo = $subjectScoreSummaries[$subId] ?? null;
                    $hasGraded = !empty($summaryInfo['has_data']) && ($summaryInfo['graded_count'] ?? 0) > 0;
                    $gradedCount = $summaryInfo['graded_count'] ?? 0;
                    $totalStudentsCount = count($students);
                    $gradedPct = $totalStudentsCount > 0 ? round(($gradedCount / $totalStudentsCount) * 100) : 0;
                    $avgScore = $summaryInfo['average_score'] ?? 0;
                    $gradeObj = $summaryInfo['grade_info'] ?? null;

                    // สีประจำกลุ่มสาระ
                    $areaMeta = \App\Models\Subject::LEARNING_AREAS[$subArea] ?? ['color' => 'purple', 'icon' => 'fa-book'];
                ?>
                    <div class="subject-card bg-white rounded-2xl border border-gray-100 shadow-[0_4px_20px_rgb(0,0,0,0.03)] hover:shadow-lg hover:border-purple-200 transition-all duration-200 flex flex-col justify-between overflow-hidden group"
                         data-code="<?= htmlspecialchars(strtolower($subCode)) ?>"
                         data-name="<?= htmlspecialchars(strtolower($subName)) ?>">
                        
                        <!-- Card Header & Badge -->
                        <div class="p-5 pb-3">
                            <div class="flex items-start justify-between gap-2 mb-3">
                                <span class="px-2.5 py-1 rounded-xl text-xs font-black tracking-wide bg-purple-50 text-purple-700 border border-purple-200/70">
                                    <?= htmlspecialchars($subCode) ?>
                                </span>
                                <div class="flex items-center gap-1.5">
                                    <span class="px-2 py-0.5 rounded-lg text-[10px] font-bold <?= $subType === 'พื้นฐาน' ? 'bg-blue-50 text-blue-700 border border-blue-200' : 'bg-amber-50 text-amber-700 border border-amber-200' ?>">
                                        <?= htmlspecialchars($subType) ?>
                                    </span>
                                    <span class="px-2 py-0.5 rounded-lg text-[10px] font-black bg-gradient-to-r from-purple-600 to-indigo-600 text-white shadow-xs">
                                        <?= $midRatio ?> : <?= $finRatio ?>
                                    </span>
                                </div>
                            </div>

                            <h3 class="text-base font-black text-gray-900 group-hover:text-purple-600 transition-colors line-clamp-1">
                                <?= htmlspecialchars($subName) ?>
                            </h3>
                            
                            <div class="flex items-center gap-2 mt-1 text-xs text-gray-500 font-medium">
                                <span><i class="fas <?= $areaMeta['icon'] ?? 'fa-book' ?> text-purple-500 mr-1"></i><?= htmlspecialchars($subArea) ?></span>
                                <span>•</span>
                                <span><?= $subCredits ?> นก. (<?= $subHours ?> ชม.)</span>
                            </div>

                            <!-- สัดส่วนคะแนนวิชาการ Badge Info -->
                            <div class="mt-4 p-2.5 bg-gray-50 rounded-xl border border-gray-100 flex items-center justify-between text-xs">
                                <div class="text-gray-600">
                                    <span class="text-[11px] text-gray-400 block font-medium">สัดส่วนคะแนน (วิชาการ)</span>
                                    <span class="font-bold text-gray-800">ระหว่างเรียน <?= $midRatio ?> : ปลายภาค <?= $finRatio ?></span>
                                </div>
                                <div class="text-right">
                                    <span class="text-[11px] text-gray-400 block font-medium">รวมคะแนน</span>
                                    <span class="font-black text-purple-700">100 คะแนน</span>
                                </div>
                            </div>

                            <!-- แถบแสดงความคืบหน้าการกรอกคะแนน -->
                            <div class="mt-4">
                                <div class="flex items-center justify-between text-xs font-bold mb-1.5">
                                    <span class="text-gray-500">
                                        <?= $hasGraded ? "บันทึกแล้ว {$gradedCount}/{$totalStudentsCount} คน" : 'ยังไม่ได้บันทึกคะแนน' ?>
                                    </span>
                                    <?php if ($hasGraded): ?>
                                        <span class="text-purple-600"><?= $gradedPct ?>%</span>
                                    <?php else: ?>
                                        <span class="text-gray-400">0%</span>
                                    <?php endif; ?>
                                </div>
                                <div class="w-full h-2 bg-gray-100 rounded-full overflow-hidden">
                                    <div class="h-full bg-gradient-to-r from-purple-500 to-indigo-600 transition-all duration-300 rounded-full" style="width: <?= $gradedPct ?>%"></div>
                                </div>

                                <?php if ($hasGraded && $gradeObj): ?>
                                    <div class="mt-2.5 flex items-center justify-between text-[11px]">
                                        <span class="text-gray-400">คะแนนเฉลี่ยห้อง:</span>
                                        <span class="inline-flex items-center gap-1 font-bold <?= $gradeObj['color'] ? "text-{$gradeObj['color']}-600" : 'text-gray-700' ?>">
                                            <?= $avgScore ?> คะแนน (เกรด <?= $gradeObj['grade'] ?> - <?= $gradeObj['label'] ?>)
                                        </span>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Card Footer Action Button -->
                        <div class="p-4 bg-gray-50/70 border-t border-gray-100">
                            <a href="<?= BASE_URL ?>/pp5?classroom_id=<?= urlencode($selectedClassroomId) ?>&year=<?= urlencode($selectedYear) ?>&semester=<?= urlencode($selectedSemester) ?>&tab=scores&subject_id=<?= urlencode($subId) ?>"
                               class="w-full py-2.5 px-4 rounded-xl font-bold text-xs flex items-center justify-center gap-2 transition-all <?= $hasGraded ? 'bg-purple-600 text-white hover:bg-purple-700 shadow-sm shadow-purple-500/20' : 'bg-white border border-gray-200 text-gray-700 hover:bg-purple-50 hover:text-purple-700 hover:border-purple-300' ?>">
                                <i class="fas fa-file-pen text-xs"></i>
                                <span><?= $hasGraded ? 'จัดการ/แก้ไขคะแนน' : 'บันทึกคะแนนรายวิชา' ?></span>
                                <i class="fas fa-arrow-right text-[10px] opacity-70"></i>
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

<?php else: ?>
    <!-- ══════════════════════════════════════════════════════════════════════════ -->
    <!-- สถานะที่ 2: หน้าบันทึกคะแนนตัวชี้วัด & ปลายภาค (Subject Scoring View)     -->
    <!-- ══════════════════════════════════════════════════════════════════════════ -->
    <div class="space-y-6">
        <!-- Subject Banner + Breadcrumb + Action Controls -->
        <div class="bg-white rounded-2xl p-6 border border-gray-100 shadow-[0_4px_20px_rgb(0,0,0,0.03)] space-y-4">
            <!-- Breadcrumb Navigation -->
            <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                <a href="<?= BASE_URL ?>/pp5?classroom_id=<?= urlencode($selectedClassroomId) ?>&year=<?= urlencode($selectedYear) ?>&semester=<?= urlencode($selectedSemester) ?>&tab=scores"
                   class="inline-flex items-center gap-2 text-xs font-bold text-purple-600 hover:text-purple-800 transition-colors">
                    <i class="fas fa-chevron-left text-[10px]"></i>
                    <span>กลับไปหน้ารายการวิชา</span>
                </a>
                <span class="text-xs text-gray-400 font-medium">
                    แบบบันทึกคะแนนรายวิชา (ปพ.5)
                </span>
            </div>

            <!-- Subject Detail Row -->
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div class="flex items-start gap-3.5">
                    <div class="w-12 h-12 rounded-2xl bg-gradient-to-tr from-purple-600 to-indigo-600 text-white flex items-center justify-center text-xl shadow-md shadow-purple-500/20 shrink-0">
                        <i class="fas fa-graduation-cap"></i>
                    </div>
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="px-2.5 py-0.5 rounded-lg text-xs font-black bg-purple-100 text-purple-800 border border-purple-200">
                                <?= htmlspecialchars($currentSubject['code'] ?? '') ?>
                            </span>
                            <span class="px-2 py-0.5 rounded-lg text-[10px] font-bold bg-gray-100 text-gray-700">
                                <?= htmlspecialchars($currentSubject['type'] ?? 'พื้นฐาน') ?>
                            </span>
                            <span class="px-2 py-0.5 rounded-lg text-[10px] font-black bg-gradient-to-r from-purple-600 to-indigo-600 text-white shadow-xs">
                                สัดส่วนวิชาการ <?= $midtermRatio ?> : <?= $finalRatio ?>
                            </span>
                        </div>
                        <h2 class="text-xl sm:text-2xl font-black text-gray-900 mt-1 tracking-tight">
                            <?= htmlspecialchars($currentSubject['name'] ?? '') ?>
                        </h2>
                        <p class="text-xs text-gray-500 font-medium mt-0.5">
                            กลุ่มสาระฯ: <?= htmlspecialchars($currentSubject['learning_area'] ?? '-') ?> • <?= $currentSubject['credits'] ?? 1.0 ?> หน่วยกิต (<?= $currentSubject['hours_per_year'] ?? 40 ?> ชม./ปี)
                        </p>
                    </div>
                </div>

                <!-- Top Action Buttons -->
                <div class="flex flex-wrap items-center gap-2.5">
                    <button type="button" onclick="openIndicatorConfigModal()" 
                            class="py-2.5 px-4 inline-flex items-center gap-x-2 text-xs sm:text-sm font-bold rounded-xl border border-purple-200 bg-purple-50 text-purple-700 hover:bg-purple-100 hover:border-purple-300 shadow-sm transition-all duration-200">
                        <i class="fas fa-sliders text-purple-600"></i>
                        <span>ตั้งค่าตัวชี้วัด (<?= $midtermRatio ?>:<?= $finalRatio ?>)</span>
                    </button>

                    <button type="button" onclick="saveSubjectScoresBatch()" id="saveSubjectScoresBtn"
                            class="py-2.5 px-5 inline-flex items-center gap-x-2 text-xs sm:text-sm font-bold rounded-xl border border-transparent bg-gradient-to-r from-purple-600 to-indigo-600 text-white hover:shadow-lg hover:shadow-purple-500/25 hover:scale-[1.02] active:scale-[0.98] transition-all duration-200">
                        <i class="fas fa-save"></i>
                        <span>บันทึกคะแนนทั้งหมด</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- Indicator Ratio Summary Strip (สัดส่วนคะแนน 70:30) -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-3 sm:gap-4">
            <!-- Box 1: สัดส่วนคะแนนฝ่ายวิชาการ -->
            <div class="bg-white p-4 rounded-2xl border border-gray-100 shadow-[0_2px_10px_rgb(0,0,0,0.02)] flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center text-base shrink-0">
                    <i class="fas fa-scale-balanced"></i>
                </div>
                <div>
                    <span class="text-[11px] text-gray-400 block font-medium">สัดส่วนคะแนนวิชาการ</span>
                    <span class="text-base font-black text-gray-800"><?= $midtermRatio ?> : <?= $finalRatio ?></span>
                </div>
            </div>

            <!-- Box 2: รวมคะแนนตัวชี้วัด (เฉลี่ย/รวมไม่เกิน midtermRatio) -->
            <div class="bg-white p-4 rounded-2xl border <?= $indicatorsTotalMax > $midtermRatio ? 'border-rose-200 bg-rose-50/20' : 'border-gray-100' ?> shadow-[0_2px_10px_rgb(0,0,0,0.02)] flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl <?= $indicatorsTotalMax > $midtermRatio ? 'bg-rose-50 text-rose-600' : 'bg-emerald-50 text-emerald-600' ?> flex items-center justify-center text-base shrink-0">
                    <i class="fas fa-list-check"></i>
                </div>
                <div>
                    <span class="text-[11px] text-gray-400 block font-medium">ตัวชี้วัดที่ตั้งไว้ (<?= count($subjectIndicators) ?> ข้อ)</span>
                    <span class="text-base font-black <?= $indicatorsTotalMax > $midtermRatio ? 'text-rose-600' : ($indicatorsTotalMax == $midtermRatio ? 'text-emerald-600' : 'text-purple-700') ?>">
                        <?= $indicatorsTotalMax ?> / <?= $midtermRatio ?> <span class="text-xs font-normal text-gray-400">คะแนน</span>
                    </span>
                </div>
            </div>

            <!-- Box 3: คะแนนสอบปลายภาค -->
            <div class="bg-white p-4 rounded-2xl border border-gray-100 shadow-[0_2px_10px_rgb(0,0,0,0.02)] flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-base shrink-0">
                    <i class="fas fa-pen-nib"></i>
                </div>
                <div>
                    <span class="text-[11px] text-gray-400 block font-medium">คะแนนสอบปลายภาค</span>
                    <span class="text-base font-black text-indigo-700"><?= $finalRatio ?> <span class="text-xs font-normal text-gray-400">คะแนนเต็ม</span></span>
                </div>
            </div>

            <!-- Box 4: นักเรียนในห้องเรียน -->
            <div class="bg-white p-4 rounded-2xl border border-gray-100 shadow-[0_2px_10px_rgb(0,0,0,0.02)] flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-base shrink-0">
                    <i class="fas fa-users"></i>
                </div>
                <div>
                    <span class="text-[11px] text-gray-400 block font-medium">นักเรียนที่บันทึกแล้ว</span>
                    <span class="text-base font-black text-gray-800">
                        <span id="gradedCountDisplay">0</span> / <?= count($students) ?> <span class="text-xs font-normal text-gray-400">คน</span>
                    </span>
                </div>
            </div>
        </div>

        <?php if ($indicatorsTotalMax > $midtermRatio): ?>
            <div class="p-4 bg-rose-50 border border-rose-200 rounded-2xl text-rose-700 text-xs font-bold flex items-center gap-3">
                <i class="fas fa-triangle-exclamation text-base text-rose-500"></i>
                <span>คำเตือน: ผลรวมคะแนนเต็มของตัวชี้วัด (<?= $indicatorsTotalMax ?> คะแนน) เกินสัดส่วนคะแนนระหว่างเรียนที่ฝ่ายวิชาการตั้งไว้ (<?= $midtermRatio ?> คะแนน) กรุณากดปุ่ม <b>"ตั้งค่าตัวชี้วัด"</b> เพื่อปรับปรุงคะแนนเต็ม</span>
            </div>
        <?php endif; ?>

        <!-- Quick Fill & Search Bar -->
        <div class="bg-white rounded-2xl p-4 border border-gray-100 shadow-sm flex flex-col sm:flex-row items-center justify-between gap-3">
            <div class="flex items-center gap-2 w-full sm:w-auto">
                <div class="relative w-full sm:w-64">
                    <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-xs"></i>
                    <input type="text" id="scoreStudentSearch" onkeyup="filterGradingTable()" placeholder="ค้นหาเลขที่, รหัสนักเรียน, ชื่อ..." 
                           class="w-full pl-8 pr-3 py-1.5 bg-gray-50 border border-gray-200 rounded-xl text-xs font-bold outline-none focus:bg-white focus:border-purple-400">
                </div>
            </div>

            <!-- เครื่องมือตัวช่วยกรอกคะแนนด่วน -->
            <div class="flex flex-wrap items-center gap-2 w-full sm:w-auto justify-end">
                <button type="button" onclick="quickFillMaxScores()" class="py-1.5 px-3 rounded-xl bg-purple-50 text-purple-700 hover:bg-purple-100 border border-purple-200 text-xs font-bold transition-all">
                    <i class="fas fa-wand-magic-sparkles mr-1"></i> กรอกคะแนนเต็มทุกคน (ทดสอบ)
                </button>
                <button type="button" onclick="clearAllScores()" class="py-1.5 px-3 rounded-xl bg-gray-100 text-gray-600 hover:bg-rose-50 hover:text-rose-600 border border-gray-200 text-xs font-bold transition-all">
                    <i class="fas fa-rotate-left mr-1"></i> ล้างคะแนนทั้งหมด
                </button>
            </div>
        </div>

        <!-- Interactive Scoring Table (ตารางบันทึกคะแนน) -->
        <div class="bg-white rounded-2xl border border-gray-100 shadow-[0_4px_20px_rgb(0,0,0,0.03)] overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse" id="subjectGradingTable">
                    <thead>
                        <tr class="bg-gray-50/80 border-b border-gray-200 text-[11px] font-black text-gray-600 uppercase tracking-wider">
                            <th class="py-3 px-3 text-center w-12">ที่</th>
                            <th class="py-3 px-3 w-24">รหัส</th>
                            <th class="py-3 px-4 min-w-[180px]">ชื่อ - นามสกุล</th>
                            
                            <!-- Dynamic Indicator Columns -->
                            <?php foreach ($subjectIndicators as $idx => $ind): 
                                $indId = $ind['id'];
                                $indCode = $ind['code'] ?? "ตชว." . ($idx + 1);
                                $indName = $ind['name'] ?? '';
                                $indMax = (float) ($ind['max_score'] ?? 0);
                            ?>
                                <th class="py-3 px-2 text-center min-w-[105px] bg-purple-50/40 border-l border-purple-100/60" title="<?= htmlspecialchars($indName) ?>">
                                    <div class="font-black text-purple-800 leading-tight"><?= htmlspecialchars($indCode) ?></div>
                                    <div class="text-[10px] text-gray-400 font-medium truncate max-w-[95px] mx-auto"><?= htmlspecialchars($indName) ?></div>
                                    <div class="inline-block mt-0.5 px-1.5 py-0.2 rounded text-[9px] font-black bg-purple-100/80 text-purple-700">
                                        เต็ม <?= $indMax ?>
                                    </div>
                                </th>
                            <?php endforeach; ?>

                            <!-- Total Indicators (Midterm) Column -->
                            <th class="py-3 px-3 text-center min-w-[110px] bg-indigo-50/60 border-l border-indigo-100">
                                <div class="font-black text-indigo-900 leading-tight">รวมตัวชี้วัด</div>
                                <div class="text-[10px] text-indigo-500 font-medium">ระหว่างเรียน</div>
                                <div class="inline-block mt-0.5 px-1.5 py-0.2 rounded text-[9px] font-black bg-indigo-100 text-indigo-800">
                                    เต็ม <?= $midtermRatio ?>
                                </div>
                            </th>

                            <!-- Final Exam Column -->
                            <th class="py-3 px-3 text-center min-w-[105px] bg-sky-50/60 border-l border-sky-100">
                                <div class="font-black text-sky-900 leading-tight">สอบปลายภาค</div>
                                <div class="text-[10px] text-sky-500 font-medium">ปลายภาค</div>
                                <div class="inline-block mt-0.5 px-1.5 py-0.2 rounded text-[9px] font-black bg-sky-100 text-sky-800">
                                    เต็ม <?= $finalRatio ?>
                                </div>
                            </th>

                            <!-- Grand Total Column (100 pts) -->
                            <th class="py-3 px-3 text-center min-w-[95px] bg-emerald-50/60 border-l border-emerald-100">
                                <div class="font-black text-emerald-900 leading-tight">รวมทั้งสิ้น</div>
                                <div class="text-[10px] text-emerald-600 font-medium">100%</div>
                                <div class="inline-block mt-0.5 px-1.5 py-0.2 rounded text-[9px] font-black bg-emerald-100 text-emerald-800">
                                    เต็ม 100
                                </div>
                            </th>

                            <!-- Grade Column (0 - 4) -->
                            <th class="py-3 px-3 text-center min-w-[85px] bg-amber-50/60 border-l border-amber-100">
                                <div class="font-black text-amber-900 leading-tight">เกรด</div>
                                <div class="text-[10px] text-amber-600 font-medium">0 - 4</div>
                                <div class="inline-block mt-0.5 px-1.5 py-0.2 rounded text-[9px] font-black bg-amber-100 text-amber-800">
                                    ผลการเรียน
                                </div>
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-xs">
                        <?php if (empty($students)): ?>
                            <tr>
                                <td colspan="<?= 7 + count($subjectIndicators) ?>" class="py-10 text-center text-gray-400">
                                    ไม่พบรายชื่อนักเรียนในห้องเรียนนี้
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php 
                            foreach ($students as $index => $st): 
                                $sid = (string) $st['_id'];
                                $scode = $st['student_id'] ?? '';
                                $prefix = $st['prefix'] ?? ($st['raw_data']['คำนำหน้าชื่อ'] ?? '');
                                $fname = $st['first_name'] ?? ($st['raw_data']['ชื่อ'] ?? '');
                                $lname = $st['last_name'] ?? ($st['raw_data']['นามสกุล'] ?? '');
                                $fullName = trim("{$prefix} {$fname} {$lname}");

                                // ดึงคะแนนเดิมที่มีอยู่
                                $savedStudentData = $studentSubjectScores[$sid] ?? [];
                                $savedInds = (array) ($savedStudentData['indicators'] ?? []);
                                $savedFinal = $savedStudentData['final_exam'] ?? null;
                                $savedTotal = $savedStudentData['total'] ?? null;
                                $savedGrade = $savedStudentData['grade'] ?? null;
                                $savedGradeLabel = $savedStudentData['grade_label'] ?? null;
                                $savedGradeBg = $savedStudentData['grade_bg'] ?? 'bg-gray-100 text-gray-500 border-gray-200';
                            ?>
                                <tr class="student-score-row hover:bg-purple-50/20 transition-colors" 
                                    id="row_<?= $sid ?>" 
                                    data-student-id="<?= $sid ?>"
                                    data-student-code="<?= htmlspecialchars($scode) ?>"
                                    data-student-name="<?= htmlspecialchars($fullName) ?>">
                                    
                                    <!-- No. -->
                                    <td class="py-2.5 px-3 text-center text-gray-400 font-bold">
                                        <?= $index + 1 ?>
                                    </td>

                                    <!-- Student Code -->
                                    <td class="py-2.5 px-3 font-mono text-gray-600 font-bold whitespace-nowrap">
                                        <?= htmlspecialchars($scode) ?>
                                    </td>

                                    <!-- Student Name -->
                                    <td class="py-2.5 px-4 font-bold text-gray-800 whitespace-nowrap">
                                        <?= htmlspecialchars($fullName) ?>
                                    </td>

                                    <!-- Indicator Inputs -->
                                    <?php foreach ($subjectIndicators as $ind): 
                                        $indId = $ind['id'];
                                        $indMax = (float) ($ind['max_score'] ?? 0);
                                        $val = isset($savedInds[$indId]) && $savedInds[$indId] !== null ? (float)$savedInds[$indId] : '';
                                    ?>
                                        <td class="py-2 px-2 text-center border-l border-gray-100">
                                            <input type="number" 
                                                   step="0.5" 
                                                   min="0" 
                                                   max="<?= $indMax ?>" 
                                                   value="<?= $val !== '' ? $val : '' ?>" 
                                                   data-ind-id="<?= htmlspecialchars($indId) ?>"
                                                   data-max="<?= $indMax ?>"
                                                   oninput="handleScoreCellInput(this, '<?= $sid ?>')"
                                                   placeholder="-"
                                                   class="score-ind-input w-16 py-1.5 px-1 text-center font-bold text-xs bg-gray-50 border border-gray-200 rounded-lg outline-none focus:bg-white focus:border-purple-500 focus:ring-2 focus:ring-purple-200 transition-all">
                                        </td>
                                    <?php endforeach; ?>

                                    <!-- Midterm Total (Sum of Indicators) -->
                                    <td class="py-2.5 px-3 text-center border-l border-indigo-100 bg-indigo-50/20 font-black text-indigo-700 text-xs">
                                        <span class="row-midterm-total" id="midterm_<?= $sid ?>">
                                            <?= isset($savedStudentData['midterm_total']) && $savedStudentData['midterm_total'] !== null ? $savedStudentData['midterm_total'] : '-' ?>
                                        </span>
                                    </td>

                                    <!-- Final Exam Input -->
                                    <td class="py-2 px-2 text-center border-l border-sky-100 bg-sky-50/20">
                                        <input type="number" 
                                               step="0.5" 
                                               min="0" 
                                               max="<?= $finalRatio ?>" 
                                               value="<?= $savedFinal !== null ? $savedFinal : '' ?>" 
                                               data-max="<?= $finalRatio ?>"
                                               oninput="handleScoreCellInput(this, '<?= $sid ?>')"
                                               placeholder="-"
                                               class="score-final-input w-16 py-1.5 px-1 text-center font-bold text-xs bg-white border border-sky-200 rounded-lg outline-none focus:border-sky-500 focus:ring-2 focus:ring-sky-200 transition-all text-sky-800">
                                    </td>

                                    <!-- Total Score (100) -->
                                    <td class="py-2.5 px-3 text-center border-l border-emerald-100 bg-emerald-50/20 font-black text-emerald-800 text-sm">
                                        <span class="row-grand-total" id="total_<?= $sid ?>">
                                            <?= $savedTotal !== null ? $savedTotal : '-' ?>
                                        </span>
                                    </td>

                                    <!-- Grade Badge (0 - 4) -->
                                    <td class="py-2 px-2 text-center border-l border-amber-100 bg-amber-50/20">
                                        <span class="row-grade-badge inline-flex items-center justify-center px-2 py-1 rounded-lg text-xs font-black border <?= $savedGradeBg ?>" 
                                              id="grade_<?= $sid ?>" 
                                              title="<?= htmlspecialchars($savedGradeLabel ?? '') ?>">
                                            <?= $savedGrade !== null ? $savedGrade : '-' ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Table Bottom Footer & Save CTA -->
            <div class="p-4 bg-gray-50 border-t border-gray-100 flex flex-col sm:flex-row items-center justify-between gap-3">
                <div class="text-xs text-gray-500 font-medium">
                    <i class="fas fa-circle-info text-purple-500 mr-1"></i>
                    เกณฑ์การตัดเกรดอิงตามระเบียบกระทรวงศึกษาธิการ (4, 3.5, 3, 2.5, 2, 1.5, 1, 0) โดยคำนวณจากคะแนนเต็ม 100
                </div>

                <div class="flex items-center gap-3 w-full sm:w-auto">
                    <button type="button" onclick="saveSubjectScoresBatch()" id="saveSubjectScoresBottomBtn"
                            class="w-full sm:w-auto py-2.5 px-6 inline-flex items-center justify-center gap-x-2 text-xs sm:text-sm font-bold rounded-xl border border-transparent bg-gradient-to-r from-purple-600 to-indigo-600 text-white hover:shadow-lg hover:shadow-purple-500/25 hover:scale-[1.02] active:scale-[0.98] transition-all duration-200">
                        <i class="fas fa-save"></i>
                        <span>บันทึกคะแนนวิชานี้</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- ══════════════════════════════════════════════════════════════════════════ -->
    <!-- Modal: ตั้งค่าตัวชี้วัดและคะแนนเต็ม (ครูผู้สอน)                             -->
    <!-- ══════════════════════════════════════════════════════════════════════════ -->
    <div id="indicatorConfigModal" class="hidden fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-3 sm:p-5">
        <div class="bg-white w-full max-w-4xl max-h-[92vh] flex flex-col rounded-3xl shadow-2xl border border-gray-100 overflow-hidden animate-scale-up">
            <!-- Modal Header (Pinned) -->
            <div class="bg-gradient-to-r from-purple-700 via-purple-600 to-indigo-600 text-white p-5 sm:px-6 flex items-center justify-between shrink-0 shadow-md">
                <div class="flex items-center gap-3.5">
                    <div class="w-11 h-11 rounded-2xl bg-white/15 backdrop-blur border border-white/20 flex items-center justify-center text-xl shadow-inner shrink-0">
                        <i class="fas fa-sliders"></i>
                    </div>
                    <div>
                        <h3 class="text-base sm:text-lg font-black tracking-tight">ตั้งค่าตัวชี้วัดรายวิชา (สัดส่วนคะแนน)</h3>
                        <p class="text-xs text-purple-100 font-medium mt-0.5">
                            วิชา <?= htmlspecialchars($currentSubject['name']) ?> (<?= htmlspecialchars($currentSubject['code']) ?>) • ภาคเรียนที่ <?= htmlspecialchars($selectedSemester) ?>/<?= htmlspecialchars($selectedYear) ?>
                        </p>
                    </div>
                </div>
                <button type="button" onclick="closeIndicatorConfigModal()" 
                        class="w-9 h-9 rounded-xl bg-white/10 hover:bg-white/20 text-white/90 hover:text-white flex items-center justify-center transition-all duration-150 shrink-0"
                        title="ปิดหน้าต่าง">
                    <i class="fas fa-times text-base"></i>
                </button>
            </div>

            <!-- Modal Body (Scrollable Middle) -->
            <div class="flex-1 overflow-y-auto min-h-0 p-5 sm:p-6 space-y-4">
                <!-- Academic Ratio Info Banner -->
                <div class="bg-gradient-to-br from-purple-50/80 via-indigo-50/30 to-white p-4 sm:p-5 rounded-2xl border border-purple-100/90 shadow-2xs">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-3">
                        <div class="flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-xl bg-purple-600 text-white flex items-center justify-center text-xs shadow-sm shadow-purple-500/25 shrink-0">
                                <i class="fas fa-scale-balanced"></i>
                            </div>
                            <div>
                                <span class="text-[11px] text-purple-700 font-black uppercase tracking-wider block">เกณฑ์สัดส่วนคะแนนฝ่ายวิชาการ</span>
                                <span class="text-sm font-black text-gray-900">อัตราส่วน <?= $midtermRatio ?> : <?= $finalRatio ?> (รวม 100 คะแนนเต็ม)</span>
                            </div>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <span class="px-2.5 py-1 rounded-xl text-xs font-black bg-purple-100 text-purple-800 border border-purple-200 shadow-2xs">
                                <i class="fas fa-circle-dot text-[9px] text-purple-600 mr-1"></i>ระหว่างเรียน <?= $midtermRatio ?> คะแนน
                            </span>
                            <span class="px-2.5 py-1 rounded-xl text-xs font-black bg-indigo-100 text-indigo-800 border border-indigo-200 shadow-2xs">
                                <i class="fas fa-circle-dot text-[9px] text-indigo-600 mr-1"></i>ปลายภาค <?= $finalRatio ?> คะแนน
                            </span>
                        </div>
                    </div>
                    
                    <!-- Split Ratio Visual Bar -->
                    <div class="w-full bg-gray-200/80 h-2.5 rounded-full overflow-hidden flex shadow-inner">
                        <div class="bg-gradient-to-r from-purple-600 to-indigo-600 h-full transition-all duration-300" style="width: <?= $midtermRatio ?>%;" title="คะแนนระหว่างเรียน (ตัวชี้วัด) <?= $midtermRatio ?>%"></div>
                        <div class="bg-indigo-300 h-full transition-all duration-300" style="width: <?= $finalRatio ?>%;" title="คะแนนสอบปลายภาค <?= $finalRatio ?>%"></div>
                    </div>
                    <div class="flex justify-between items-center text-[10px] text-gray-500 mt-1.5 font-bold">
                        <span class="text-purple-700"><i class="fas fa-arrow-turn-up rotate-90 text-[8px] mr-1"></i>คะแนนเก็บระหว่างเรียน (ผลรวมคะแนนเต็มตัวชี้วัดด้านล่าง รวมไม่เกิน <?= $midtermRatio ?> คะแนน)</span>
                        <span class="text-indigo-600">คะแนนสอบปลายภาค (<?= $finalRatio ?> คะแนน)<i class="fas fa-arrow-turn-up -rotate-90 text-[8px] ml-1"></i></span>
                    </div>
                </div>

                <!-- Section Action Toolbar -->
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-1">
                    <div class="flex items-center gap-2.5">
                        <h4 class="text-xs font-black text-gray-800 uppercase tracking-wide flex items-center gap-1.5">
                            <i class="fas fa-list-check text-purple-600"></i>
                            <span>รายการตัวชี้วัด / ภาระงานการประเมิน</span>
                        </h4>
                        <span id="indicatorCountBadge" class="px-2.5 py-0.5 rounded-full text-[11px] font-black bg-purple-100 text-purple-700 border border-purple-200">
                            <?= count($subjectIndicators) ?> รายการ
                        </span>
                    </div>

                    <div class="flex items-center gap-2">
                        <button type="button" onclick="openCurriculumSelectorModal()" 
                                class="py-1.5 px-3.5 bg-gradient-to-r from-purple-600 to-indigo-600 text-white hover:from-purple-700 hover:to-indigo-700 rounded-xl text-xs font-bold transition-all flex items-center gap-1.5 shadow-sm shadow-purple-500/20 active:scale-95">
                            <i class="fas fa-book-bookmark"></i>
                            <span>เลือกจากตัวชี้วัดหลักสูตร</span>
                        </button>
                        <button type="button" onclick="addIndicatorRow()" 
                                class="py-1.5 px-3.5 bg-white hover:bg-purple-50/50 text-purple-700 hover:text-purple-800 border border-purple-200 hover:border-purple-300 rounded-xl text-xs font-bold transition-all flex items-center gap-1.5 shadow-2xs active:scale-95">
                            <i class="fas fa-plus"></i>
                            <span>เพิ่มตัวชี้วัดเอง</span>
                        </button>
                    </div>
                </div>

                <!-- Indicators Table Container -->
                <div class="border border-gray-200 rounded-2xl overflow-hidden shadow-2xs bg-white">
                    <!-- Column Header Bar -->
                    <div class="grid grid-cols-12 gap-2.5 px-3 py-2.5 bg-slate-100 border-b border-gray-200 text-[11px] font-black text-slate-600 uppercase tracking-wider">
                        <div class="col-span-1 text-center">ลำดับ</div>
                        <div class="col-span-3 sm:col-span-2 text-center">รหัสตัวชี้วัด</div>
                        <div class="col-span-5 sm:col-span-6">คำอธิบายตัวชี้วัด / กิจกรรมการวัดผล</div>
                        <div class="col-span-2 text-center">คะแนนเต็ม</div>
                        <div class="col-span-1 text-center">ลบ</div>
                    </div>

                    <!-- Dynamic Row List -->
                    <div class="p-2 space-y-2 max-h-[36vh] overflow-y-auto" id="indicatorsContainer">
                        <?php foreach ($subjectIndicators as $i => $ind): ?>
                            <div class="indicator-edit-row group grid grid-cols-12 gap-2.5 items-center p-2 bg-white hover:bg-purple-50/40 rounded-xl border border-gray-200/90 hover:border-purple-300 transition-all shadow-2xs">
                                <input type="hidden" name="ind_id[]" value="<?= htmlspecialchars($ind['id'] ?? "ind_" . ($i + 1)) ?>">
                                
                                <div class="col-span-1 flex justify-center">
                                    <span class="indicator-row-num w-7 h-7 rounded-lg bg-gray-100 group-hover:bg-purple-100 text-gray-500 group-hover:text-purple-700 flex items-center justify-center text-xs font-black transition-colors">
                                        <?= $i + 1 ?>
                                    </span>
                                </div>

                                <div class="col-span-3 sm:col-span-2">
                                    <input type="text" name="ind_code[]" value="<?= htmlspecialchars($ind['code'] ?? "ตชว." . ($i + 1)) ?>" 
                                           placeholder="รหัส เช่น ตชว.1" 
                                           class="w-full py-1.5 px-2 text-center text-xs font-black bg-gray-50 group-hover:bg-white border border-gray-200 rounded-lg outline-none focus:bg-white focus:border-purple-500 focus:ring-2 focus:ring-purple-500/20 text-purple-900 transition-all">
                                </div>

                                <div class="col-span-5 sm:col-span-6">
                                    <input type="text" name="ind_name[]" value="<?= htmlspecialchars($ind['name'] ?? '') ?>" 
                                           placeholder="ระบุชื่อตัวชี้วัด หรือรายละเอียดการวัดผล/ภาระงาน" 
                                           class="w-full py-1.5 px-3 text-xs font-bold bg-gray-50 group-hover:bg-white border border-gray-200 rounded-lg outline-none focus:bg-white focus:border-purple-500 focus:ring-2 focus:ring-purple-500/20 text-gray-800 transition-all">
                                </div>

                                <div class="col-span-2">
                                    <div class="relative flex items-center">
                                        <input type="number" name="ind_max_score[]" step="1" min="1" max="<?= $midtermRatio ?>" 
                                               value="<?= htmlspecialchars($ind['max_score'] ?? '20') ?>" 
                                               oninput="calculateModalIndicatorSum()"
                                               class="w-full py-1.5 pl-2 pr-7 text-center text-xs font-black bg-gray-50 group-hover:bg-white border border-gray-200 rounded-lg outline-none focus:bg-white focus:border-purple-500 focus:ring-2 focus:ring-purple-500/20 text-purple-700 transition-all">
                                        <span class="absolute right-2 text-[10px] text-gray-400 font-bold pointer-events-none select-none">คะแนน</span>
                                    </div>
                                </div>

                                <div class="col-span-1 flex justify-center">
                                    <button type="button" onclick="removeIndicatorRow(this)" 
                                            class="w-7 h-7 rounded-lg text-gray-400 hover:text-rose-600 hover:bg-rose-50 flex items-center justify-center transition-all"
                                            title="ลบตัวชี้วัดนี้">
                                        <i class="fas fa-trash-can text-xs"></i>
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Total Score Summary & Dynamic Allocation Bar -->
                <div class="p-3.5 sm:p-4 bg-slate-50 rounded-2xl border border-gray-200/90 space-y-2.5">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span class="text-xs font-bold text-gray-700">ผลรวมคะแนนเต็มตัวชี้วัด:</span>
                            <span id="modalScoreStatusBadge" class="px-2.5 py-0.5 rounded-full text-[11px] font-black"></span>
                        </div>
                        <div class="text-right">
                            <span class="text-xs text-gray-500 font-medium">รวมได้ </span>
                            <span class="text-base font-black" id="modalCurrentSumWrap">
                                <span id="modalCurrentSum" class="text-purple-700"><?= $indicatorsTotalMax ?></span>
                                <span class="text-gray-400 font-medium"> / <?= $midtermRatio ?></span>
                            </span>
                            <span class="text-xs text-gray-500 font-medium"> คะแนน</span>
                        </div>
                    </div>

                    <!-- Progress bar indicating how much of midterm ratio is filled -->
                    <div class="w-full bg-gray-200 h-2 rounded-full overflow-hidden">
                        <div id="modalScoreProgressBar" class="h-full rounded-full transition-all duration-300 bg-purple-600" style="width: 0%;"></div>
                    </div>

                    <div id="modalScoreMessage" class="text-xs font-medium"></div>
                </div>
            </div>

            <!-- Modal Footer (Pinned Bottom) -->
            <div class="p-4 sm:px-6 bg-slate-50/95 backdrop-blur border-t border-gray-200/80 flex flex-wrap items-center justify-between gap-3 shrink-0">
                <button type="button" onclick="resetToDefaultIndicators()" class="text-xs font-bold text-gray-500 hover:text-purple-700 hover:bg-purple-50 py-2 px-3 rounded-xl border border-transparent hover:border-purple-200 transition-all flex items-center gap-1.5">
                    <i class="fas fa-rotate-left"></i>
                    <span>คืนค่าเริ่มต้น (<?= $midtermRatio ?> คะแนน)</span>
                </button>
                <div class="flex items-center gap-2.5">
                    <button type="button" onclick="closeIndicatorConfigModal()" class="py-2 px-4 rounded-xl border border-gray-200 text-xs font-bold text-gray-600 hover:bg-gray-100 transition-all">
                        ยกเลิก
                    </button>
                    <button type="button" onclick="saveIndicatorConfig()" id="saveIndicatorsBtn" class="py-2 px-5 rounded-xl bg-gradient-to-r from-purple-600 to-indigo-600 text-white text-xs font-bold hover:shadow-lg hover:shadow-purple-500/25 transition-all flex items-center gap-2 active:scale-95 disabled:opacity-50 disabled:cursor-not-allowed">
                        <i class="fas fa-check"></i>
                        <span>บันทึกโครงสร้างตัวชี้วัด</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- ══════════════════════════════════════════════════════════════════════════ -->
    <!-- Modal: เลือกตัวชี้วัดตามหลักสูตรแกนกลาง (ฝ่ายวิชาการกำหนด)                -->
    <!-- ══════════════════════════════════════════════════════════════════════════ -->
    <div id="curriculumPickerModal" class="hidden fixed inset-0 z-[60] bg-slate-900/70 backdrop-blur-sm flex items-center justify-center p-3 sm:p-5">
        <div class="bg-white w-full max-w-3xl max-h-[92vh] flex flex-col rounded-3xl shadow-2xl border border-gray-100 overflow-hidden animate-scale-up">
            <!-- Modal Header (Pinned) -->
            <div class="bg-gradient-to-r from-purple-700 via-purple-600 to-indigo-600 text-white p-5 sm:px-6 flex items-center justify-between shrink-0 shadow-md">
                <div class="flex items-center gap-3.5">
                    <div class="w-11 h-11 rounded-2xl bg-white/15 backdrop-blur border border-white/20 flex items-center justify-center text-xl shadow-inner shrink-0">
                        <i class="fas fa-book-bookmark"></i>
                    </div>
                    <div>
                        <h3 class="text-base sm:text-lg font-black tracking-tight">เลือกตัวชี้วัดตามหลักสูตรแกนกลาง</h3>
                        <p class="text-xs text-purple-100 font-medium mt-0.5">
                            วิชา <?= htmlspecialchars($currentSubject['name']) ?> (<?= htmlspecialchars($currentSubject['code']) ?>) • ชั้น <?= htmlspecialchars($level) ?>
                        </p>
                    </div>
                </div>
                <button type="button" onclick="closeCurriculumPickerModal()" 
                        class="w-9 h-9 rounded-xl bg-white/10 hover:bg-white/20 text-white/90 hover:text-white flex items-center justify-center transition-all duration-150 shrink-0"
                        title="ปิดหน้าต่าง">
                    <i class="fas fa-times text-base"></i>
                </button>
            </div>

            <!-- Modal Content & Search (Scrollable) -->
            <div class="flex-1 overflow-y-auto min-h-0 p-5 sm:p-6 space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="relative flex-1">
                        <i class="fas fa-search absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400 text-xs"></i>
                        <input type="text" id="curriculumPickerSearch" onkeyup="filterCurriculumPickerItems()" placeholder="ค้นหารหัส เช่น ท 1.1 หรือข้อความตัวชี้วัด..." 
                               class="w-full pl-9 pr-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-bold outline-none focus:bg-white focus:border-purple-500 focus:ring-2 focus:ring-purple-500/20 transition-all">
                    </div>
                    <div class="text-xs font-bold text-gray-600 bg-purple-50 border border-purple-100 px-3 py-2 rounded-xl flex items-center gap-2 self-start sm:self-auto shrink-0">
                        <span>เลือกแล้ว:</span>
                        <span id="selectedCurriculumCount" class="text-purple-700 font-black text-sm">0</span>
                        <span>ตัวชี้วัด</span>
                    </div>
                </div>

                <!-- Select All Bar -->
                <div class="flex items-center justify-between px-1 text-xs font-bold text-gray-500">
                    <span class="text-[11px] text-gray-500">คลิกเลือกตัวชี้วัดที่ต้องการนำมาจัดโครงสร้างคะแนน:</span>
                    <div class="flex items-center gap-2">
                        <button type="button" onclick="toggleSelectAllCurriculum(true)" class="text-purple-700 hover:text-purple-900 hover:underline">เลือกทั้งหมด</button>
                        <span class="text-gray-300">•</span>
                        <button type="button" onclick="toggleSelectAllCurriculum(false)" class="text-gray-500 hover:text-gray-700 hover:underline">ล้างการเลือก</button>
                    </div>
                </div>

                <!-- Checklist Container -->
                <div class="max-h-[46vh] overflow-y-auto space-y-2 border border-gray-200 p-2.5 rounded-2xl bg-slate-50/60" id="curriculumChecklistContainer">
                    <div class="text-center py-8 text-gray-400 text-xs">
                        <i class="fas fa-spinner fa-spin text-lg mb-2 text-purple-500"></i>
                        <div>กำลังโหลดตัวชี้วัดตามหลักสูตร...</div>
                    </div>
                </div>

                <div class="p-3.5 bg-gradient-to-r from-purple-50 to-indigo-50/50 rounded-2xl border border-purple-200/80 text-xs text-purple-900 flex items-start gap-2.5">
                    <i class="fas fa-wand-magic-sparkles text-purple-600 text-sm mt-0.5 shrink-0"></i>
                    <div class="leading-relaxed">
                        <span class="font-bold">ระบบเฉลี่ยคะแนนอัตโนมัติ:</span> เมื่อเลือกตัวชี้วัดแล้ว ระบบจะคำนวณและกระจายคะแนนเต็มให้ผลรวมเท่ากับ <b class="text-purple-800"><?= $midtermRatio ?> คะแนน</b> ให้โดยอัตโนมัติ และครูผู้สอนสามารถปรับเปลี่ยนคะแนนรายตัวชี้วัดได้อิสระ
                    </div>
                </div>
            </div>

            <!-- Modal Footer (Pinned Bottom) -->
            <div class="p-4 sm:px-6 bg-slate-50/95 backdrop-blur border-t border-gray-200/80 flex items-center justify-between shrink-0">
                <button type="button" onclick="closeCurriculumPickerModal()" class="py-2 px-4 rounded-xl border border-gray-200 text-xs font-bold text-gray-600 hover:bg-gray-100 transition-all">
                    ยกเลิก
                </button>
                <button type="button" onclick="applySelectedCurriculumIndicators()" id="applyCurriculumBtn" class="py-2 px-5 rounded-xl bg-gradient-to-r from-purple-600 to-indigo-600 text-white text-xs font-bold hover:shadow-lg hover:shadow-purple-500/25 transition-all flex items-center gap-2 active:scale-95">
                    <i class="fas fa-check-double"></i>
                    <span>นำตัวชี้วัดที่เลือกไปใช้</span>
                </button>
            </div>
        </div>
    </div>
<?php endif; ?>

<!-- ══════════════════════════════════════════════════════════════════════════ -->
<!-- JavaScript Logic สำหรับการจัดการคะแนนและตัวชี้วัด                             -->
<!-- ══════════════════════════════════════════════════════════════════════════ -->
<script>
const MIDTERM_RATIO = <?= (int) ($midtermRatio ?? 70) ?>;
const FINAL_RATIO = <?= (int) ($finalRatio ?? 30) ?>;
const CURRENT_SUBJECT_ID = '<?= htmlspecialchars($selectedSubjectId ?? '') ?>';

/**
 * กรองค้นหาการ์ดรายวิชา
 */
function filterSubjectCards() {
    const q = (document.getElementById('subjectSearchInput')?.value || '').toLowerCase().trim();
    document.querySelectorAll('.subject-card').forEach(card => {
        const code = card.getAttribute('data-code') || '';
        const name = card.getAttribute('data-name') || '';
        if (code.includes(q) || name.includes(q)) {
            card.style.display = '';
        } else {
            card.style.display = 'none';
        }
    });
}

/**
 * กรองค้นหานักเรียนในตารางคะแนน
 */
function filterGradingTable() {
    const q = (document.getElementById('scoreStudentSearch')?.value || '').toLowerCase().trim();
    document.querySelectorAll('.student-score-row').forEach(row => {
        const code = (row.getAttribute('data-student-code') || '').toLowerCase();
        const name = (row.getAttribute('data-student-name') || '').toLowerCase();
        if (code.includes(q) || name.includes(q)) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
}

/**
 * คำนวณระดับผลการเรียน (เกรด 0-4) ตามเกณฑ์ ศธ.
 */
function calculateGradeJs(score) {
    const s = Math.round(score * 10) / 10;
    if (s >= 79.5) return { grade: '4', label: 'ดีเยี่ยม', bg: 'bg-emerald-50 text-emerald-700 border-emerald-300' };
    if (s >= 74.5) return { grade: '3.5', label: 'ดีมาก', bg: 'bg-teal-50 text-teal-700 border-teal-300' };
    if (s >= 69.5) return { grade: '3', label: 'ดี', bg: 'bg-blue-50 text-blue-700 border-blue-300' };
    if (s >= 64.5) return { grade: '2.5', label: 'ค่อนข้างดี', bg: 'bg-indigo-50 text-indigo-700 border-indigo-300' };
    if (s >= 59.5) return { grade: '2', label: 'ปานกลาง', bg: 'bg-amber-50 text-amber-700 border-amber-300' };
    if (s >= 54.5) return { grade: '1.5', label: 'พอใช้', bg: 'bg-orange-50 text-orange-700 border-orange-300' };
    if (s >= 49.5) return { grade: '1', label: 'ผ่านเกณฑ์ขั้นต่ำ', bg: 'bg-yellow-50 text-yellow-800 border-yellow-300' };
    return { grade: '0', label: 'ไม่ผ่านเกณฑ์', bg: 'bg-rose-50 text-rose-700 border-rose-300' };
}

/**
 * อัปเดตการคำนวณแถวนักเรียน real-time เมื่อผู้ใช้พิมพ์คะแนน
 */
function handleScoreCellInput(inputEl, studentId) {
    const maxVal = parseFloat(inputEl.getAttribute('data-max') || '100');
    let val = parseFloat(inputEl.value);

    // ป้องกันค่าเกินค่าเต็ม
    if (!isNaN(val)) {
        if (val < 0) {
            inputEl.value = 0;
            val = 0;
        } else if (val > maxVal) {
            inputEl.value = maxVal;
            val = maxVal;
        }
    }

    recalculateRow(studentId);
    updateGradedCountDisplay();
}

/**
 * คำนวณคะแนนของแถวนักเรียน 1 คน
 */
function recalculateRow(studentId) {
    const row = document.getElementById(`row_${studentId}`);
    if (!row) return;

    const indInputs = row.querySelectorAll('.score-ind-input');
    let midtermSum = 0;
    let hasAnyInd = false;

    indInputs.forEach(inp => {
        const v = parseFloat(inp.value);
        if (!isNaN(v) && inp.value.trim() !== '') {
            midtermSum += v;
            hasAnyInd = true;
        }
    });

    const finalInp = row.querySelector('.score-final-input');
    const finalVal = finalInp ? parseFloat(finalInp.value) : NaN;
    const hasFinal = !isNaN(finalVal) && finalInp.value.trim() !== '';

    const midtermDisplay = row.querySelector('.row-midterm-total');
    const totalDisplay = row.querySelector('.row-grand-total');
    const gradeBadge = row.querySelector('.row-grade-badge');

    if (hasAnyInd || hasFinal) {
        const currentFinal = hasFinal ? finalVal : 0;
        const total = Math.round((midtermSum + currentFinal) * 10) / 10;
        const gradeInfo = calculateGradeJs(total);

        if (midtermDisplay) midtermDisplay.textContent = Math.round(midtermSum * 10) / 10;
        if (totalDisplay) totalDisplay.textContent = total;
        if (gradeBadge) {
            gradeBadge.textContent = gradeInfo.grade;
            gradeBadge.title = gradeInfo.label;
            gradeBadge.className = `row-grade-badge inline-flex items-center justify-center px-2 py-1 rounded-lg text-xs font-black border ${gradeInfo.bg}`;
        }
    } else {
        if (midtermDisplay) midtermDisplay.textContent = '-';
        if (totalDisplay) totalDisplay.textContent = '-';
        if (gradeBadge) {
            gradeBadge.textContent = '-';
            gradeBadge.title = '';
            gradeBadge.className = 'row-grade-badge inline-flex items-center justify-center px-2 py-1 rounded-lg text-xs font-black border bg-gray-100 text-gray-500 border-gray-200';
        }
    }
}

/**
 * อัปเดตจำนวนนักเรียนที่บันทึกคะแนนแล้ว
 */
function updateGradedCountDisplay() {
    let count = 0;
    document.querySelectorAll('.student-score-row').forEach(row => {
        const totalEl = row.querySelector('.row-grand-total');
        if (totalEl && totalEl.textContent.trim() !== '-' && totalEl.textContent.trim() !== '') {
            count++;
        }
    });
    const display = document.getElementById('gradedCountDisplay');
    if (display) display.textContent = count;
}

/**
 * กรอกคะแนนเต็มทุกคน (สำหรับทดสอบหรือให้คะแนนเต็ม)
 */
function quickFillMaxScores() {
    Swal.fire({
        title: 'ยืนยันกรอกคะแนนเต็มทุกคน?',
        text: 'ระบบจะเติมคะแนนเต็มตามตัวชี้วัดและคะแนนสอบปลายภาคให้นักเรียนทุกคนในห้อง',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#9333ea',
        cancelButtonColor: '#6b7280',
        confirmButtonText: 'ใช่, กรอกคะแนนเต็ม',
        cancelButtonText: 'ยกเลิก'
    }).then((result) => {
        if (result.isConfirmed) {
            document.querySelectorAll('.student-score-row').forEach(row => {
                const sid = row.getAttribute('data-student-id');
                row.querySelectorAll('.score-ind-input').forEach(inp => {
                    inp.value = inp.getAttribute('data-max') || '20';
                });
                const finalInp = row.querySelector('.score-final-input');
                if (finalInp) {
                    finalInp.value = finalInp.getAttribute('data-max') || FINAL_RATIO;
                }
                recalculateRow(sid);
            });
            updateGradedCountDisplay();
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'success',
                title: 'กรอกคะแนนเต็มเรียบร้อยแล้ว (อย่าลืมกดบันทึก)',
                showConfirmButton: false,
                timer: 2000
            });
        }
    });
}

/**
 * ล้างคะแนนทั้งหมด
 */
function clearAllScores() {
    Swal.fire({
        title: 'ยืนยันล้างคะแนนทั้งหมด?',
        text: 'คะแนนในตารางจะถูกล้างออกทั้งหมด',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#e11d48',
        cancelButtonColor: '#6b7280',
        confirmButtonText: 'ใช่, ล้างข้อมูล',
        cancelButtonText: 'ยกเลิก'
    }).then((result) => {
        if (result.isConfirmed) {
            document.querySelectorAll('.student-score-row').forEach(row => {
                const sid = row.getAttribute('data-student-id');
                row.querySelectorAll('.score-ind-input').forEach(inp => inp.value = '');
                const finalInp = row.querySelector('.score-final-input');
                if (finalInp) finalInp.value = '';
                recalculateRow(sid);
            });
            updateGradedCountDisplay();
        }
    });
}

/**
 * บันทึกคะแนนทั้งห้อง (AJAX)
 */
async function saveSubjectScoresBatch() {
    if (!CURRENT_SUBJECT_ID) return;

    const btn1 = document.getElementById('saveSubjectScoresBtn');
    const btn2 = document.getElementById('saveSubjectScoresBottomBtn');
    const originalText1 = btn1 ? btn1.innerHTML : '';
    const originalText2 = btn2 ? btn2.innerHTML : '';

    if (btn1) {
        btn1.disabled = true;
        btn1.innerHTML = '<i class="fas fa-spinner fa-spin"></i> กำลังบันทึก...';
    }
    if (btn2) {
        btn2.disabled = true;
        btn2.innerHTML = '<i class="fas fa-spinner fa-spin"></i> กำลังบันทึก...';
    }

    const scoresObj = {};
    document.querySelectorAll('.student-score-row').forEach(row => {
        const sid = row.getAttribute('data-student-id');
        const indicators = {};
        
        row.querySelectorAll('.score-ind-input').forEach(inp => {
            const indId = inp.getAttribute('data-ind-id');
            const val = inp.value.trim();
            indicators[indId] = val !== '' ? parseFloat(val) : null;
        });

        const finalInp = row.querySelector('.score-final-input');
        const finalVal = finalInp && finalInp.value.trim() !== '' ? parseFloat(finalInp.value) : null;

        scoresObj[sid] = {
            indicators: indicators,
            final_exam: finalVal
        };
    });

    const formData = new FormData();
    formData.append('subject_id', CURRENT_SUBJECT_ID);
    formData.append('classroom_id', '<?= htmlspecialchars($selectedClassroomId) ?>');
    formData.append('academic_year', '<?= htmlspecialchars($selectedYear) ?>');
    formData.append('semester', '<?= htmlspecialchars($selectedSemester) ?>');
    formData.append('scores', JSON.stringify(scoresObj));

    try {
        const res = await fetch('<?= BASE_URL ?>/pp5/save-subject-scores', {
            method: 'POST',
            body: formData
        });
        const data = await res.json();

        if (data.success) {
            Swal.fire({
                icon: 'success',
                title: 'บันทึกสำเร็จ!',
                text: data.message,
                confirmButtonColor: '#9333ea',
                timer: 2000
            });
            updateGradedCountDisplay();
        } else {
            Swal.fire({
                icon: 'error',
                title: 'เกิดข้อผิดพลาด',
                text: data.message || 'ไม่สามารถบันทึกข้อมูลได้',
                confirmButtonColor: '#9333ea'
            });
        }
    } catch (err) {
        console.error(err);
        Swal.fire({
            icon: 'error',
            title: 'การเชื่อมต่อขัดข้อง',
            text: 'ไม่สามารถติดต่อเซิร์ฟเวอร์ได้ กรุณาลองใหม่อีกครั้ง',
            confirmButtonColor: '#9333ea'
        });
    } finally {
        if (btn1) {
            btn1.disabled = false;
            btn1.innerHTML = originalText1;
        }
        if (btn2) {
            btn2.disabled = false;
            btn2.innerHTML = originalText2;
        }
    }
}

// ─── การจัดการ Modal ตัวชี้วัด ─────────────────────────────────────
function openIndicatorConfigModal() {
    document.getElementById('indicatorConfigModal')?.classList.remove('hidden');
    refreshIndicatorRowNumbers();
    calculateModalIndicatorSum();
}

function closeIndicatorConfigModal() {
    document.getElementById('indicatorConfigModal')?.classList.add('hidden');
}

/**
 * ฟังก์ชันสร้าง DOM Element แถวตัวชี้วัด
 */
function createIndicatorRowElement({ id, code, name, maxScore, index }) {
    const div = document.createElement('div');
    div.className = 'indicator-edit-row group grid grid-cols-12 gap-2.5 items-center p-2 bg-white hover:bg-purple-50/40 rounded-xl border border-gray-200/90 hover:border-purple-300 transition-all shadow-2xs';
    div.innerHTML = `
        <input type="hidden" name="ind_id[]" value="${id || ''}">
        
        <!-- ลำดับ -->
        <div class="col-span-1 flex justify-center">
            <span class="indicator-row-num w-7 h-7 rounded-lg bg-gray-100 group-hover:bg-purple-100 text-gray-500 group-hover:text-purple-700 flex items-center justify-center text-xs font-black transition-colors">
                ${index || 1}
            </span>
        </div>

        <!-- รหัสตัวชี้วัด -->
        <div class="col-span-3 sm:col-span-2">
            <input type="text" name="ind_code[]" value="${code || ''}" placeholder="รหัส เช่น ตชว.1" 
                   class="w-full py-1.5 px-2 text-center text-xs font-black bg-gray-50 group-hover:bg-white border border-gray-200 rounded-lg outline-none focus:bg-white focus:border-purple-500 focus:ring-2 focus:ring-purple-500/20 text-purple-900 transition-all">
        </div>

        <!-- รายละเอียดตัวชี้วัด / ภาระงาน -->
        <div class="col-span-5 sm:col-span-6">
            <input type="text" name="ind_name[]" value="${name || ''}" placeholder="ระบุชื่อตัวชี้วัด หรือรายละเอียดการวัดผล/ภาระงาน" 
                   class="w-full py-1.5 px-3 text-xs font-bold bg-gray-50 group-hover:bg-white border border-gray-200 rounded-lg outline-none focus:bg-white focus:border-purple-500 focus:ring-2 focus:ring-purple-500/20 text-gray-800 transition-all">
        </div>

        <!-- คะแนนเต็ม -->
        <div class="col-span-2">
            <div class="relative flex items-center">
                <input type="number" name="ind_max_score[]" step="1" min="1" max="${MIDTERM_RATIO}" value="${maxScore || 10}" 
                       oninput="calculateModalIndicatorSum()"
                       class="w-full py-1.5 pl-2 pr-7 text-center text-xs font-black bg-gray-50 group-hover:bg-white border border-gray-200 rounded-lg outline-none focus:bg-white focus:border-purple-500 focus:ring-2 focus:ring-purple-500/20 text-purple-700 transition-all">
                <span class="absolute right-2 text-[10px] text-gray-400 font-bold pointer-events-none select-none">คะแนน</span>
            </div>
        </div>

        <!-- ลบ -->
        <div class="col-span-1 flex justify-center">
            <button type="button" onclick="removeIndicatorRow(this)" 
                    class="w-7 h-7 rounded-lg text-gray-400 hover:text-rose-600 hover:bg-rose-50 flex items-center justify-center transition-all"
                    title="ลบตัวชี้วัดนี้">
                <i class="fas fa-trash-can text-xs"></i>
            </button>
        </div>
    `;
    return div;
}

/**
 * จัดลำดับตัวเลข 1, 2, 3... และนับจำนวนรายการ
 */
function refreshIndicatorRowNumbers() {
    const container = document.getElementById('indicatorsContainer');
    if (!container) return;
    const rows = container.querySelectorAll('.indicator-edit-row');
    rows.forEach((r, idx) => {
        const numEl = r.querySelector('.indicator-row-num');
        if (numEl) numEl.textContent = idx + 1;
    });

    const badge = document.getElementById('indicatorCountBadge');
    if (badge) badge.textContent = `${rows.length} รายการ`;
}

function calculateModalIndicatorSum() {
    let sum = 0;
    document.querySelectorAll('#indicatorsContainer input[name="ind_max_score[]"]').forEach(inp => {
        const v = parseFloat(inp.value);
        if (!isNaN(v)) sum += v;
    });

    const sumEl = document.getElementById('modalCurrentSum');
    const saveBtn = document.getElementById('saveIndicatorsBtn');
    const progressBar = document.getElementById('modalScoreProgressBar');
    const statusBadge = document.getElementById('modalScoreStatusBadge');
    const messageEl = document.getElementById('modalScoreMessage');

    if (sumEl) sumEl.textContent = sum;

    const percent = Math.min(100, Math.round((sum / Math.max(1, MIDTERM_RATIO)) * 100));
    if (progressBar) {
        progressBar.style.width = `${percent}%`;
    }

    if (sum > MIDTERM_RATIO) {
        const diff = sum - MIDTERM_RATIO;
        if (saveBtn) saveBtn.disabled = true;
        if (sumEl) sumEl.className = 'text-base font-black text-rose-600';
        if (progressBar) {
            progressBar.className = 'h-full rounded-full transition-all duration-300 bg-rose-500';
        }
        if (statusBadge) {
            statusBadge.className = 'px-2.5 py-0.5 rounded-full text-[11px] font-black bg-rose-100 text-rose-800 border border-rose-200';
            statusBadge.innerHTML = `<i class="fas fa-triangle-exclamation mr-1"></i>เกิน ${diff} คะแนน`;
        }
        if (messageEl) {
            messageEl.innerHTML = `<span class="text-rose-600 font-bold"><i class="fas fa-circle-exclamation mr-1"></i>ผลรวมคะแนนเต็มเกินสัดส่วนคะแนนระหว่างเรียน (${MIDTERM_RATIO} คะแนน) กรุณาปรับลดคะแนนก่อนบันทึก</span>`;
        }
    } else if (sum === MIDTERM_RATIO) {
        if (saveBtn) saveBtn.disabled = false;
        if (sumEl) sumEl.className = 'text-base font-black text-emerald-600';
        if (progressBar) {
            progressBar.className = 'h-full rounded-full transition-all duration-300 bg-emerald-500';
        }
        if (statusBadge) {
            statusBadge.className = 'px-2.5 py-0.5 rounded-full text-[11px] font-black bg-emerald-100 text-emerald-800 border border-emerald-200';
            statusBadge.innerHTML = `<i class="fas fa-check-circle mr-1"></i>ครบถ้วนสมบูรณ์ (${MIDTERM_RATIO} คะแนน)`;
        }
        if (messageEl) {
            messageEl.innerHTML = `<span class="text-emerald-700 font-bold"><i class="fas fa-wand-magic-sparkles mr-1"></i>ผลรวมคะแนนถูกต้องครบถ้วนตามสัดส่วนที่ฝ่ายวิชาการกำหนดแล้ว พร้อมบันทึก</span>`;
        }
    } else {
        const diff = MIDTERM_RATIO - sum;
        if (saveBtn) saveBtn.disabled = false;
        if (sumEl) sumEl.className = 'text-base font-black text-purple-700';
        if (progressBar) {
            progressBar.className = 'h-full rounded-full transition-all duration-300 bg-purple-600';
        }
        if (statusBadge) {
            statusBadge.className = 'px-2.5 py-0.5 rounded-full text-[11px] font-black bg-amber-100 text-amber-800 border border-amber-200';
            statusBadge.innerHTML = `<i class="fas fa-circle-info mr-1"></i>ยังขาดอีก ${diff} คะแนน`;
        }
        if (messageEl) {
            messageEl.innerHTML = `<span class="text-amber-700"><i class="fas fa-info-circle mr-1"></i>ยังเหลือคะแนนระหว่างเรียนอีก <b>${diff} คะแนน</b> สามารถปรับคะแนนเต็มของตัวชี้วัดให้รวมกันครบ ${MIDTERM_RATIO} คะแนนได้</span>`;
        }
    }
}

function addIndicatorRow() {
    const container = document.getElementById('indicatorsContainer');
    if (!container) return;

    const count = container.querySelectorAll('.indicator-edit-row').length + 1;
    const newId = `ind_${Date.now()}`;
    const newCode = `ตชว.${count}`;

    const row = createIndicatorRowElement({
        id: newId,
        code: newCode,
        name: `ตัวชี้วัดที่ ${count}`,
        maxScore: 10,
        index: count
    });
    container.appendChild(row);

    refreshIndicatorRowNumbers();
    calculateModalIndicatorSum();
    row.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
}

function removeIndicatorRow(btn) {
    const container = document.getElementById('indicatorsContainer');
    if (!container) return;
    const rows = container.querySelectorAll('.indicator-edit-row');
    if (rows.length <= 1) {
        Swal.fire({
            icon: 'warning',
            title: 'ไม่สามารถลบได้',
            text: 'ต้องมีตัวชี้วัดอย่างน้อย 1 รายการ',
            confirmButtonColor: '#9333ea'
        });
        return;
    }
    btn.closest('.indicator-edit-row').remove();
    refreshIndicatorRowNumbers();
    calculateModalIndicatorSum();
}

function resetToDefaultIndicators() {
    const container = document.getElementById('indicatorsContainer');
    if (!container) return;

    let defaults = [];
    if (MIDTERM_RATIO === 70) {
        defaults = [
            { code: 'ตชว.1', name: 'ตัวชี้วัดที่ 1 (ความรู้ความเข้าใจ)', max: 25 },
            { code: 'ตชว.2', name: 'ตัวชี้วัดที่ 2 (ทักษะและกระบวนการ)', max: 25 },
            { code: 'ตชว.3', name: 'ตัวชี้วัดที่ 3 (ภาระงาน/ชิ้นงาน)', max: 20 }
        ];
    } else if (MIDTERM_RATIO === 80) {
        defaults = [
            { code: 'ตชว.1', name: 'ตัวชี้วัดที่ 1 (ความรู้ความเข้าใจ)', max: 30 },
            { code: 'ตชว.2', name: 'ตัวชี้วัดที่ 2 (ทักษะกระบวนการ)', max: 30 },
            { code: 'ตชว.3', name: 'ตัวชี้วัดที่ 3 (ภาระงาน/ชิ้นงาน)', max: 20 }
        ];
    } else {
        const p1 = Math.ceil(MIDTERM_RATIO / 2);
        const p2 = MIDTERM_RATIO - p1;
        defaults = [
            { code: 'ตชว.1', name: 'ตัวชี้วัดที่ 1', max: p1 },
            { code: 'ตชว.2', name: 'ตัวชี้วัดที่ 2', max: p2 }
        ];
    }

    container.innerHTML = '';
    defaults.forEach((d, i) => {
        const row = createIndicatorRowElement({
            id: `ind_${i + 1}`,
            code: d.code,
            name: d.name,
            maxScore: d.max,
            index: i + 1
        });
        container.appendChild(row);
    });

    refreshIndicatorRowNumbers();
    calculateModalIndicatorSum();
}

async function saveIndicatorConfig() {
    if (!CURRENT_SUBJECT_ID) return;

    const indicators = [];
    const rows = document.querySelectorAll('#indicatorsContainer .indicator-edit-row');

    rows.forEach(r => {
        const id = r.querySelector('input[name="ind_id[]"]')?.value || '';
        const code = r.querySelector('input[name="ind_code[]"]')?.value || '';
        const name = r.querySelector('input[name="ind_name[]"]')?.value || '';
        const maxScore = parseFloat(r.querySelector('input[name="ind_max_score[]"]')?.value || '0');

        if (name.trim()) {
            indicators.push({
                id: id,
                code: code,
                name: name,
                max_score: maxScore
            });
        }
    });

    const formData = new FormData();
    formData.append('subject_id', CURRENT_SUBJECT_ID);
    formData.append('classroom_id', '<?= htmlspecialchars($selectedClassroomId) ?>');
    formData.append('academic_year', '<?= htmlspecialchars($selectedYear) ?>');
    formData.append('semester', '<?= htmlspecialchars($selectedSemester) ?>');
    formData.append('indicators', JSON.stringify(indicators));

    const btn = document.getElementById('saveIndicatorsBtn');
    if (btn) {
        btn.disabled = true;
        btn.textContent = 'กำลังบันทึก...';
    }

    try {
        const res = await fetch('<?= BASE_URL ?>/pp5/save-subject-indicators', {
            method: 'POST',
            body: formData
        });
        const data = await res.json();

        if (data.success) {
            Swal.fire({
                icon: 'success',
                title: 'สำเร็จ',
                text: 'บันทึกโครงสร้างตัวชี้วัดเรียบร้อยแล้ว ระบบจะโหลดข้อมูลใหม่',
                confirmButtonColor: '#9333ea',
                timer: 1500
            }).then(() => {
                location.reload();
            });
        } else {
            Swal.fire({
                icon: 'error',
                title: 'เกิดข้อผิดพลาด',
                text: data.message,
                confirmButtonColor: '#9333ea'
            });
            if (btn) {
                btn.disabled = false;
                btn.textContent = 'บันทึกโครงสร้างตัวชี้วัด';
            }
        }
    } catch (err) {
        console.error(err);
        Swal.fire({
            icon: 'error',
            title: 'เกิดข้อผิดพลาด',
            text: 'ไม่สามารถติดต่อเซิร์ฟเวอร์ได้',
            confirmButtonColor: '#9333ea'
        });
        if (btn) {
            btn.disabled = false;
            btn.textContent = 'บันทึกโครงสร้างตัวชี้วัด';
        }
    }
}

// ─── การเลือกตัวชี้วัดตามหลักสูตรแกนกลาง (ฝ่ายวิชาการกำหนด) ─────────
let cachedCurriculumIndicators = [];

async function openCurriculumSelectorModal() {
    const modal = document.getElementById('curriculumPickerModal');
    if (!modal) return;
    modal.classList.remove('hidden');

    const container = document.getElementById('curriculumChecklistContainer');
    if (!container) return;

    // ถ้ายังไม่ได้โหลดข้อมูล ให้ดึงผ่าน AJAX
    if (cachedCurriculumIndicators.length === 0) {
        container.innerHTML = `
            <div class="text-center py-8 text-gray-400 text-xs">
                <i class="fas fa-spinner fa-spin text-lg mb-2 text-purple-600"></i>
                <div>กำลังดึงข้อมูลตัวชี้วัดตามหลักสูตรจากฝ่ายวิชาการ...</div>
            </div>
        `;

        try {
            const res = await fetch(`<?= BASE_URL ?>/curriculum-indicator/get-by-subject?subject_id=${encodeURIComponent(CURRENT_SUBJECT_ID)}`);
            const json = await res.json();
            if (json.success && Array.isArray(json.indicators)) {
                cachedCurriculumIndicators = json.indicators;
            } else {
                container.innerHTML = `
                    <div class="text-center py-8 text-rose-500 text-xs">
                        <i class="fas fa-circle-exclamation text-lg mb-2"></i>
                        <div>${json.message || 'ไม่พบตัวชี้วัดของวิชานี้ที่ฝ่ายวิชาการกำหนดไว้'}</div>
                    </div>
                `;
                return;
            }
        } catch (e) {
            container.innerHTML = `
                <div class="text-center py-8 text-rose-500 text-xs">
                    <i class="fas fa-circle-exclamation text-lg mb-2"></i>
                    <div>ไม่สามารถโหลดข้อมูลตัวชี้วัดได้</div>
                </div>
            `;
            return;
        }
    }

    renderCurriculumChecklist();
}

function closeCurriculumPickerModal() {
    document.getElementById('curriculumPickerModal')?.classList.add('hidden');
}

function renderCurriculumChecklist() {
    const container = document.getElementById('curriculumChecklistContainer');
    if (!container) return;

    if (cachedCurriculumIndicators.length === 0) {
        container.innerHTML = `
            <div class="text-center py-8 text-gray-400 text-xs">
                <i class="fas fa-folder-open text-3xl mb-2 text-gray-300"></i>
                <div class="font-bold text-gray-600">ยังไม่มีตัวชี้วัดของวิชานี้ในระบบฝ่ายวิชาการ</div>
                <div class="text-[11px] text-gray-400 mt-1">สามารถไปที่เมนู <b>"ฝ่ายวิชาการ &gt; ตัวชี้วัดรายวิชา"</b> เพื่อนำเข้าตัวชี้วัดมาตรฐาน</div>
            </div>
        `;
        return;
    }

    // อ่านตัวชี้วัดที่มีอยู่ในฟอร์มปัจจุบันเพื่อติ๊กเลือกไว้ล่วงหน้า
    const existingCodes = [];
    document.querySelectorAll('#indicatorsContainer input[name="ind_code[]"]').forEach(inp => {
        const c = inp.value.trim().toLowerCase();
        if (c) existingCodes.push(c);
    });

    let html = '';
    cachedCurriculumIndicators.forEach((ind, index) => {
        const code = ind.indicator_code || `ตชว.${index + 1}`;
        const name = ind.indicator_name || '';
        const std = ind.standard_code || '';
        const isChecked = existingCodes.includes(code.toLowerCase());

        html += `
            <label class="curriculum-item flex items-start gap-3 p-3 bg-white hover:bg-purple-50/50 rounded-xl border ${isChecked ? 'border-purple-300 bg-purple-50/30' : 'border-gray-200'} cursor-pointer transition-all duration-150 shadow-2xs hover:shadow-xs"
                   data-code="${code.toLowerCase()}"
                   data-name="${name.toLowerCase()}">
                <input type="checkbox" 
                       class="curriculum-checkbox mt-0.5 w-4 h-4 text-purple-600 rounded border-gray-300 focus:ring-purple-400 cursor-pointer"
                       value="${index}" 
                       ${isChecked ? 'checked' : ''}
                       onchange="updateCurriculumPickerSelectedCount(this)">
                <div class="flex-1 min-w-0">
                    <div class="flex flex-wrap items-center gap-2 mb-1">
                        <span class="px-2 py-0.5 rounded-md text-[11px] font-black bg-purple-100 text-purple-800 border border-purple-200">
                            ${code}
                        </span>
                        ${std ? `<span class="px-2 py-0.5 rounded-md text-[10px] text-gray-500 bg-gray-100 font-bold">${std}</span>` : ''}
                    </div>
                    <p class="text-xs font-bold text-gray-800 leading-relaxed">
                        ${name}
                    </p>
                </div>
            </label>
        `;
    });

    container.innerHTML = html;
    updateCurriculumPickerSelectedCount();
}

function filterCurriculumPickerItems() {
    const q = (document.getElementById('curriculumPickerSearch')?.value || '').toLowerCase().trim();
    document.querySelectorAll('.curriculum-item').forEach(el => {
        const code = el.getAttribute('data-code') || '';
        const name = el.getAttribute('data-name') || '';
        if (code.includes(q) || name.includes(q)) {
            el.style.display = '';
        } else {
            el.style.display = 'none';
        }
    });
}

function updateCurriculumPickerSelectedCount(changedCheckbox) {
    if (changedCheckbox) {
        const label = changedCheckbox.closest('.curriculum-item');
        if (label) {
            if (changedCheckbox.checked) {
                label.classList.add('border-purple-300', 'bg-purple-50/30');
                label.classList.remove('border-gray-200');
            } else {
                label.classList.remove('border-purple-300', 'bg-purple-50/30');
                label.classList.add('border-gray-200');
            }
        }
    }

    const checked = document.querySelectorAll('.curriculum-checkbox:checked').length;
    const badge = document.getElementById('selectedCurriculumCount');
    if (badge) badge.textContent = checked;
    const btn = document.getElementById('applyCurriculumBtn');
    if (btn) {
        btn.innerHTML = `<i class="fas fa-check-double"></i> <span>นำตัวชี้วัดที่เลือกไปใช้ (${checked} ตัวชี้วัด)</span>`;
    }
}

function toggleSelectAllCurriculum(selectAll) {
    document.querySelectorAll('.curriculum-checkbox').forEach(cb => {
        cb.checked = selectAll;
        const label = cb.closest('.curriculum-item');
        if (label) {
            if (selectAll) {
                label.classList.add('border-purple-300', 'bg-purple-50/30');
                label.classList.remove('border-gray-200');
            } else {
                label.classList.remove('border-purple-300', 'bg-purple-50/30');
                label.classList.add('border-gray-200');
            }
        }
    });
    updateCurriculumPickerSelectedCount();
}

function applySelectedCurriculumIndicators() {
    const checkedBoxes = Array.from(document.querySelectorAll('.curriculum-checkbox:checked'));
    if (checkedBoxes.length === 0) {
        Swal.fire({
            icon: 'warning',
            title: 'ยังไม่ได้เลือกตัวชี้วัด',
            text: 'กรุณาติ๊กเลือกตัวชี้วัดอย่างน้อย 1 รายการ',
            confirmButtonColor: '#9333ea'
        });
        return;
    }

    const selectedIndicators = checkedBoxes.map(cb => {
        const idx = parseInt(cb.value);
        return cachedCurriculumIndicators[idx];
    });

    const count = selectedIndicators.length;
    const container = document.getElementById('indicatorsContainer');
    if (!container) return;

    // คำนวณกระจายคะแนนเต็มเฉลี่ยให้ผลรวมเท่ากับ MIDTERM_RATIO (เช่น 70 คะแนน)
    const baseScore = Math.floor(MIDTERM_RATIO / count);
    const remainder = MIDTERM_RATIO % count;

    container.innerHTML = '';
    selectedIndicators.forEach((ind, i) => {
        const newId = `ind_${Date.now()}_${i}`;
        const code = ind.indicator_code || `ตชว.${i + 1}`;
        const name = ind.indicator_name || `ตัวชี้วัดที่ ${i + 1}`;
        
        // ตัวชี้วัดช่วงแรกจะได้รับเศษคะแนน เพื่อให้ผลรวมพอดี MIDTERM_RATIO
        const maxScore = baseScore + (i < remainder ? 1 : 0);

        const row = createIndicatorRowElement({
            id: newId,
            code: code,
            name: name,
            maxScore: maxScore,
            index: i + 1
        });
        container.appendChild(row);
    });

    refreshIndicatorRowNumbers();
    calculateModalIndicatorSum();
    closeCurriculumPickerModal();

    Swal.fire({
        toast: true,
        position: 'top-end',
        icon: 'success',
        title: `นำเข้า ${count} ตัวชี้วัดแล้ว ระบบจัดสรรคะแนนรวม ${MIDTERM_RATIO} คะแนนให้เรียบร้อย`,
        showConfirmButton: false,
        timer: 2500
    });
}

// อัปเดตตัวเลขนับเมื่อโหลดหน้าเสร็จ
document.addEventListener('DOMContentLoaded', () => {
    updateGradedCountDisplay();
});
</script>
