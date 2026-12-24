<?php
/**
 * EduSync - Partial: PP5 Filter Banner
 * แถบตัวกรองห้องเรียน, ปีการศึกษา, ภาคเรียน
 * แสดงข้อมูลห้องเรียนปัจจุบัน และชื่อครูประจำชั้น
 */
?>

<!-- Classroom, Academic Year & Semester Filter Banner (ซ่อนตอนพิมพ์) -->
<div class="print:hidden bg-gradient-to-r from-slate-900 via-indigo-950 to-primary text-white p-5 sm:p-6 rounded-2xl shadow-xl shadow-slate-900/10 flex flex-col lg:flex-row lg:items-center justify-between gap-5 relative overflow-hidden">
    <div class="absolute -right-10 -bottom-10 w-48 h-48 bg-white/5 rounded-full blur-2xl pointer-events-none"></div>

    <div class="flex items-center gap-4 relative z-10">
        <div class="w-12 h-12 rounded-2xl bg-white/10 backdrop-blur-md flex items-center justify-center text-white text-xl border border-white/10 shrink-0">
            <i class="fas fa-chalkboard-user"></i>
        </div>
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-[11px] font-black uppercase tracking-wider text-indigo-300">
                    <i class="fas fa-school mr-1"></i> ห้องเรียนที่รับผิดชอบ
                </span>
                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-black bg-emerald-400/20 text-emerald-300 border border-emerald-400/30">
                    ชั้น <?= htmlspecialchars($level) ?>/<?= htmlspecialchars($room) ?>
                </span>
                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-black <?= $isCover ? 'bg-amber-400/20 text-amber-300 border border-amber-400/30' : ($isAttendance ? 'bg-emerald-400/20 text-emerald-300 border border-emerald-400/30' : ($isScores ? 'bg-purple-400/20 text-purple-300 border border-purple-400/30' : ($isReading ? 'bg-sky-400/20 text-sky-300 border border-sky-400/30' : 'bg-primary/20 text-indigo-300 border border-indigo-400/30'))) ?>">
                    <?= $isCover ? 'หน้าปก ปพ.5' : ($isAttendance ? 'บันทึกเวลาเรียน' : ($isScores ? 'บันทึกคะแนนรายวิชา' : ($isReading ? 'การอ่าน คิดวิเคราะห์ และเขียน' : 'คุณลักษณะ 8 ประการ'))) ?>
                </span>
            </div>
            <h2 class="text-xl sm:text-2xl font-black mt-1 tracking-tight">
                ห้องเรียน ชั้น <?= htmlspecialchars($level) ?>/<?= htmlspecialchars($room) ?>
                <span class="text-indigo-200 text-base sm:text-lg font-medium block sm:inline sm:ml-2">
                    ปีการศึกษา <?= htmlspecialchars($selectedYear) ?> <?= !$isCover ? "(ภาคเรียนที่ " . htmlspecialchars($selectedSemester) . ")" : "" ?>
                </span>
            </h2>
            <p class="text-xs text-indigo-200/80 mt-0.5 font-medium">
                <i class="fas fa-user-tie mr-1 text-indigo-300"></i> ครูประจำชั้น: <?= htmlspecialchars($homeroomTeacherName) ?><?= !empty($homeroomTeacherName2) ? ' และ ' . htmlspecialchars($homeroomTeacherName2) : '' ?>
            </p>
        </div>
    </div>

    <!-- Filter Controls Form -->
    <form method="GET" action="<?= BASE_URL ?>/pp5" class="flex flex-wrap items-center gap-3 relative z-10" id="pp5FilterForm">
        <input type="hidden" name="tab" value="<?= htmlspecialchars($activeTab) ?>">
        <?php if (!empty($selectedSubjectId)): ?>
            <input type="hidden" name="subject_id" value="<?= htmlspecialchars($selectedSubjectId) ?>">
        <?php endif; ?>

        <!-- Classroom Selector (ถ้ามีหลายห้อง หรือเป็น Admin) -->
        <?php if (count($assignedClassrooms) > 1 || \App\Middleware\Auth::isAdmin()): ?>
            <div class="flex items-center gap-2 bg-white/10 backdrop-blur-md px-3.5 py-2 rounded-xl border border-white/15">
                <span class="text-xs font-bold text-indigo-200 whitespace-nowrap"><i class="fas fa-door-open mr-1"></i>ห้อง:</span>
                <select name="classroom_id" onchange="this.form.submit()" class="bg-transparent text-white text-xs font-black border-none outline-none focus:ring-0 cursor-pointer">
                    <?php foreach ($assignedClassrooms as $c): 
                        $cid = (string) $c['_id'];
                        $cLabel = $c['level'] . '/' . $c['room'];
                    ?>
                        <option value="<?= $cid ?>" class="text-gray-900" <?= $selectedClassroomId === $cid ? 'selected' : '' ?>>
                            ชั้น <?= htmlspecialchars($cLabel) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        <?php else: ?>
            <input type="hidden" name="classroom_id" value="<?= htmlspecialchars($selectedClassroomId) ?>">
        <?php endif; ?>

        <!-- ปีการศึกษา Selector -->
        <div class="flex items-center gap-2 bg-white/10 backdrop-blur-md px-3.5 py-2 rounded-xl border border-white/15">
            <span class="text-xs font-bold text-indigo-200 whitespace-nowrap"><i class="far fa-calendar mr-1"></i>ปีการศึกษา:</span>
            <select name="year" onchange="this.form.submit()" class="bg-transparent text-white text-xs font-black border-none outline-none focus:ring-0 cursor-pointer">
                <?php 
                $yearOptions = [];
                foreach ($academicYears as $ay) {
                    if (!in_array($ay['year'], $yearOptions)) {
                        $yearOptions[] = $ay['year'];
                    }
                }
                if (empty($yearOptions)) $yearOptions = ['2569', '2568', '2567'];
                foreach ($yearOptions as $y): 
                ?>
                    <option value="<?= htmlspecialchars($y) ?>" class="text-gray-900" <?= $selectedYear === $y ? 'selected' : '' ?>>
                        พ.ศ. <?= htmlspecialchars($y) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <!-- ภาคเรียน Selector (แสดงเมื่อไม่ใช่หน้าปก) -->
        <?php if (!$isCover): ?>
        <div class="flex items-center gap-2 bg-white/10 backdrop-blur-md px-3.5 py-2 rounded-xl border border-white/15">
            <span class="text-xs font-bold text-indigo-200 whitespace-nowrap"><i class="fas fa-layer-group mr-1"></i>ภาคเรียน:</span>
            <select name="semester" onchange="this.form.submit()" class="bg-transparent text-white text-xs font-black border-none outline-none focus:ring-0 cursor-pointer">
                <option value="1" class="text-gray-900" <?= $selectedSemester === '1' ? 'selected' : '' ?>>ภาคเรียนที่ 1</option>
                <option value="2" class="text-gray-900" <?= $selectedSemester === '2' ? 'selected' : '' ?>>ภาคเรียนที่ 2</option>
                <option value="all" class="text-gray-900" <?= $selectedSemester === 'all' ? 'selected' : '' ?>>ตลอดปีการศึกษา</option>
            </select>
        </div>
        <?php else: ?>
            <input type="hidden" name="semester" value="<?= htmlspecialchars($selectedSemester) ?>">
        <?php endif; ?>
    </form>
</div>
