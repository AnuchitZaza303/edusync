<?php
/**
 * EduSync - View: โครงสร้างรายวิชา (Course Structure / Curriculum)
 * เมนูฝ่ายวิชาการ สำหรับจัดการโครงสร้างหลักสูตรและรายวิชาของแต่ละระดับชั้น
 * อิงตามปีการศึกษาและภาคเรียน เพื่อการบริหารจัดการและย้อนดูประวัติหลักสูตรได้อย่างเป็นระบบ
 */

$user = \App\Middleware\Auth::user();
$isCurrentTerm = (($currentTerm['year'] ?? '') === $selectedYear && ($currentTerm['semester'] ?? '') === $selectedSemester);
?>

<div class="w-full animate-fade-in space-y-6 pb-12">
    <!-- Header -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 bg-white p-6 rounded-2xl border border-gray-100 shadow-[0_4px_20px_rgb(0,0,0,0.03)]">
        <div>
            <div class="flex items-center gap-3">
                <div class="w-12 h-12 bg-gradient-to-tr from-primary to-indigo-600 rounded-2xl flex items-center justify-center text-white shadow-md shadow-primary/20">
                    <i class="fas fa-book-bookmark text-xl"></i>
                </div>
                <div>
                    <h1 class="text-2xl font-black text-gray-900 tracking-tight flex items-center gap-2">
                        โครงสร้างรายวิชา
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-primary/10 text-primary border border-primary/20">
                            ฝ่ายวิชาการ
                        </span>
                    </h1>
                    <p class="text-sm text-gray-500 font-medium mt-0.5">
                        จัดการโครงสร้างหลักสูตร รายวิชาพื้นฐาน รายวิชาเพิ่มเติม และกิจกรรมพัฒนาผู้เรียน อิงตามปีการศึกษาและภาคเรียน
                    </p>
                </div>
            </div>
        </div>
        
        <div class="flex flex-wrap items-center gap-2.5">
            <button type="button" onclick="confirmSeedCurriculum()" class="py-2.5 px-4 inline-flex items-center gap-x-2 text-sm font-bold rounded-xl border border-indigo-200 bg-indigo-50 text-indigo-700 hover:bg-indigo-100 hover:border-indigo-300 shadow-sm transition-all duration-200" title="นำเข้าโครงสร้างรายวิชาหลักสูตรแกนกลาง 2551 (ฉบับปรับปรุง 2560)">
                <i class="fas fa-file-import text-indigo-600"></i> โหลดหลักสูตรแกนกลาง 2551
            </button>
            <button type="button" onclick="openCopyCurriculumModal()" class="py-2.5 px-4 inline-flex items-center gap-x-2 text-sm font-bold rounded-xl border border-emerald-200 bg-emerald-50 text-emerald-700 hover:bg-emerald-100 hover:border-emerald-300 shadow-sm transition-all duration-200" title="คัดลอกโครงสร้างรายวิชาจากปีการศึกษาอื่น">
                <i class="fas fa-copy text-emerald-600"></i> คัดลอกข้ามปีการศึกษา
            </button>
            <button type="button" onclick="window.print()" class="py-2.5 px-4 inline-flex items-center gap-x-2 text-sm font-bold rounded-xl border border-gray-200 bg-white text-gray-700 hover:bg-gray-50 hover:border-gray-300 shadow-sm transition-all duration-200">
                <i class="fas fa-print text-gray-500"></i> พิมพ์โครงสร้าง
            </button>
            <button type="button" onclick="openAddSubjectModal()" class="py-2.5 px-4 inline-flex items-center gap-x-2 text-sm font-bold rounded-xl border border-transparent bg-gradient-to-r from-primary to-accent text-white hover:shadow-lg hover:shadow-primary/25 hover:scale-[1.02] active:scale-[0.98] transition-all duration-200">
                <i class="fas fa-plus"></i> เพิ่มรายวิชา
            </button>
        </div>
    </div>

    <!-- Academic Year & Semester Selector Banner -->
    <div class="bg-gradient-to-r from-slate-900 via-indigo-950 to-primary text-white p-5 sm:p-6 rounded-2xl shadow-xl shadow-slate-900/10 flex flex-col lg:flex-row lg:items-center justify-between gap-5 relative overflow-hidden">
        <div class="absolute -right-10 -bottom-10 w-48 h-48 bg-white/5 rounded-full blur-2xl pointer-events-none"></div>

        <div class="flex items-center gap-4 relative z-10">
            <div class="w-12 h-12 rounded-2xl bg-white/10 backdrop-blur-md flex items-center justify-center text-white text-xl border border-white/10 shrink-0">
                <i class="fas fa-calendar-alt"></i>
            </div>
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-[11px] font-black uppercase tracking-wider text-indigo-300">
                        <i class="fas fa-database mr-1"></i> ข้อมูลโครงสร้างอิงตาม
                    </span>
                    <?php if ($isCurrentTerm): ?>
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-black bg-emerald-400/20 text-emerald-300 border border-emerald-400/30">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 mr-1.5 animate-pulse"></span> ปีการศึกษาปัจจุบัน
                        </span>
                    <?php else: ?>
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-black bg-amber-400/20 text-amber-300 border border-amber-400/30">
                            <i class="fas fa-history mr-1 text-[9px]"></i> ข้อมูลย้อนหลัง / นอกภาคปัจจุบัน
                        </span>
                    <?php endif; ?>
                </div>
                <h2 class="text-xl sm:text-2xl font-black mt-1 tracking-tight">
                    ปีการศึกษา <?= htmlspecialchars($selectedYear === 'all' ? 'ทุกปี' : $selectedYear) ?>
                    <?php if ($selectedSemester === 'all'): ?>
                        <span class="text-indigo-200 text-base sm:text-lg font-bold block sm:inline sm:ml-2">
                            <i class="fas fa-check-double text-emerald-400 mr-1 text-sm"></i>(ใช้ทั้งเทอม 1 และ 2)
                        </span>
                    <?php else: ?>
                        <span class="text-indigo-200 text-base sm:text-lg font-medium block sm:inline sm:ml-2">
                            (ภาคเรียนที่ <?= htmlspecialchars($selectedSemester) ?>)
                        </span>
                    <?php endif; ?>
                </h2>
                <p class="text-xs text-indigo-200/80 mt-0.5 font-medium">
                    <i class="fas fa-info-circle mr-1 text-indigo-300"></i> โครงสร้างหลักสูตรและรายวิชามาตรฐานใช้ตลอดปีการศึกษา (ทั้งภาคเรียนที่ 1 และ 2)
                </p>
            </div>
        </div>

        <!-- Filter Controls -->
        <form method="GET" action="<?= BASE_URL ?>/subject" class="flex flex-wrap items-center gap-3 relative z-10" id="termFilterForm">
            <input type="hidden" name="level" value="<?= htmlspecialchars($selectedLevel) ?>">

            <!-- ปีการศึกษา Selector -->
            <div class="flex items-center gap-2 bg-white/10 backdrop-blur-md px-3.5 py-2 rounded-xl border border-white/15">
                <span class="text-xs font-bold text-indigo-200 whitespace-nowrap"><i class="far fa-calendar mr-1"></i>ปีการศึกษา:</span>
                <select name="year" id="filter_year" onchange="this.form.submit()" class="bg-transparent text-white text-xs font-black border-none outline-none focus:ring-0 cursor-pointer">
                    <option value="all" class="text-gray-900" <?= $selectedYear === 'all' ? 'selected' : '' ?>>-- ทั้งหมด --</option>
                    <?php 
                    $yearOptions = [];
                    foreach ($academicYears as $ay) {
                        if (!in_array($ay['year'], $yearOptions)) {
                            $yearOptions[] = $ay['year'];
                        }
                    }
                    if (empty($yearOptions)) $yearOptions = ['2569', '2568', '2567'];
                    foreach ($yearOptions as $y): 
                        $isCurY = (($currentTerm['year'] ?? '') === $y);
                    ?>
                        <option value="<?= htmlspecialchars($y) ?>" class="text-gray-900" <?= $selectedYear === $y ? 'selected' : '' ?>>
                            พ.ศ. <?= htmlspecialchars($y) ?> <?= $isCurY ? '(ปัจจุบัน)' : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- ภาคเรียน Selector -->
            <div class="flex items-center gap-2 bg-white/10 backdrop-blur-md px-3.5 py-2 rounded-xl border border-white/15">
                <span class="text-xs font-bold text-indigo-200 whitespace-nowrap"><i class="fas fa-layer-group mr-1"></i>ภาคเรียน:</span>
                <select name="semester" id="filter_semester" onchange="this.form.submit()" class="bg-transparent text-white text-xs font-black border-none outline-none focus:ring-0 cursor-pointer">
                    <option value="all" class="text-gray-900" <?= $selectedSemester === 'all' ? 'selected' : '' ?>>ใช้ทั้งเทอม 1 และ 2 (ตลอดปีการศึกษา) - แนะนำ</option>
                    <option value="1" class="text-gray-900" <?= $selectedSemester === '1' ? 'selected' : '' ?>>ภาคเรียนที่ 1 (รวมวิชาที่ใช้ทั้งสองเทอม)</option>
                    <option value="2" class="text-gray-900" <?= $selectedSemester === '2' ? 'selected' : '' ?>>ภาคเรียนที่ 2 (รวมวิชาที่ใช้ทั้งสองเทอม)</option>
                </select>
            </div>
        </form>
    </div>

    <!-- Summary Stats Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- Card 1: All Subjects -->
        <div class="bg-white rounded-2xl p-5 border border-gray-100 shadow-[0_4px_20px_rgb(0,0,0,0.02)] relative overflow-hidden group hover:border-primary/30 transition-all">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-gray-500">รายวิชาทั้งหมด</p>
                    <h3 class="text-2xl font-black text-gray-900 mt-1"><?= number_format($summary['total_subjects'] ?? 0) ?> <span class="text-sm font-medium text-gray-400">วิชา</span></h3>
                    <p class="text-xs text-gray-500 mt-1">
                        ชั้น <?= $selectedLevel === 'all' ? 'ทุกระดับชั้น' : htmlspecialchars($selectedLevel) ?> (ปี <?= htmlspecialchars($selectedYear) ?>)
                    </p>
                </div>
                <div class="w-12 h-12 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-xl group-hover:scale-110 transition-transform">
                    <i class="fas fa-layer-group"></i>
                </div>
            </div>
            <div class="absolute bottom-0 left-0 right-0 h-1 bg-gradient-to-r from-blue-500 to-indigo-500"></div>
        </div>

        <!-- Card 2: Basic Subjects -->
        <div class="bg-white rounded-2xl p-5 border border-gray-100 shadow-[0_4px_20px_rgb(0,0,0,0.02)] relative overflow-hidden group hover:border-emerald-500/30 transition-all">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-gray-500">รายวิชาพื้นฐาน</p>
                    <h3 class="text-2xl font-black text-emerald-600 mt-1"><?= number_format($summary['basic_count'] ?? 0) ?> <span class="text-sm font-medium text-gray-400">วิชา</span></h3>
                    <p class="text-xs text-gray-500 mt-1">กลุ่มสาระการเรียนรู้แกนกลาง</p>
                </div>
                <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-xl group-hover:scale-110 transition-transform">
                    <i class="fas fa-book-open"></i>
                </div>
            </div>
            <div class="absolute bottom-0 left-0 right-0 h-1 bg-gradient-to-r from-emerald-500 to-teal-500"></div>
        </div>

        <!-- Card 3: Additional Subjects -->
        <div class="bg-white rounded-2xl p-5 border border-gray-100 shadow-[0_4px_20px_rgb(0,0,0,0.02)] relative overflow-hidden group hover:border-purple-500/30 transition-all">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-gray-500">รายวิชาเพิ่มเติม</p>
                    <h3 class="text-2xl font-black text-purple-600 mt-1"><?= number_format($summary['additional_count'] ?? 0) ?> <span class="text-sm font-medium text-gray-400">วิชา</span></h3>
                    <p class="text-xs text-gray-500 mt-1">วิชาส่งเสริมทักษะเฉพาะทาง</p>
                </div>
                <div class="w-12 h-12 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center text-xl group-hover:scale-110 transition-transform">
                    <i class="fas fa-sparkles"></i>
                </div>
            </div>
            <div class="absolute bottom-0 left-0 right-0 h-1 bg-gradient-to-r from-purple-500 to-pink-500"></div>
        </div>

        <!-- Card 4: Hours & Credits -->
        <div class="bg-white rounded-2xl p-5 border border-gray-100 shadow-[0_4px_20px_rgb(0,0,0,0.02)] relative overflow-hidden group hover:border-amber-500/30 transition-all">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-gray-500">เวลาเรียน & หน่วยกิต</p>
                    <h3 class="text-2xl font-black text-amber-600 mt-1">
                        <?= number_format($summary['total_hours'] ?? 0) ?> <span class="text-xs font-bold text-gray-500">ชม./ปี</span>
                    </h3>
                    <p class="text-xs text-gray-600 font-bold mt-1">
                        รวม <?= number_format($summary['total_credits'] ?? 0, 1) ?> หน่วยกิต
                    </p>
                </div>
                <div class="w-12 h-12 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-xl group-hover:scale-110 transition-transform">
                    <i class="fas fa-clock"></i>
                </div>
            </div>
            <div class="absolute bottom-0 left-0 right-0 h-1 bg-gradient-to-r from-amber-500 to-orange-500"></div>
        </div>
    </div>

    <!-- Level Filter & Table Card -->
    <div class="bg-white rounded-2xl border border-gray-100 shadow-[0_8px_30px_rgb(0,0,0,0.03)] overflow-hidden">
        
        <!-- Filter Tabs & Search -->
        <div class="p-5 border-b border-gray-100 flex flex-col md:flex-row md:items-center md:justify-between gap-4 bg-gray-50/40">
            <!-- Level Tabs (รักษาค่าปีการศึกษาและภาคเรียนไว้) -->
            <div class="flex items-center gap-1.5 overflow-x-auto pb-1 md:pb-0 scrollbar-thin">
                <span class="text-xs font-bold text-gray-400 uppercase mr-1 whitespace-nowrap">
                    <i class="fas fa-filter mr-1"></i> ชั้นเรียน:
                </span>
                
                <a href="<?= BASE_URL ?>/subject?level=all&year=<?= urlencode($selectedYear) ?>&semester=<?= urlencode($selectedSemester) ?>" 
                   class="px-3.5 py-1.5 rounded-xl text-xs font-bold whitespace-nowrap transition-all <?= $selectedLevel === 'all' ? 'bg-primary text-white shadow-sm' : 'bg-white text-gray-600 hover:bg-gray-100 border border-gray-200' ?>">
                    ทั้งหมด
                </a>

                <?php 
                $standardLevels = ['ป.1', 'ป.2', 'ป.3', 'ป.4', 'ป.5', 'ป.6', 'อ.2', 'อ.3'];
                $displayLevels = array_unique(array_merge(['ป.1', 'ป.2', 'ป.3', 'ป.4', 'ป.5', 'ป.6', 'อ.2', 'อ.3'], $levels));
                foreach ($displayLevels as $lvl): 
                ?>
                    <a href="<?= BASE_URL ?>/subject?level=<?= urlencode($lvl) ?>&year=<?= urlencode($selectedYear) ?>&semester=<?= urlencode($selectedSemester) ?>" 
                       class="px-3.5 py-1.5 rounded-xl text-xs font-bold whitespace-nowrap transition-all <?= $selectedLevel === $lvl ? 'bg-primary text-white shadow-sm' : 'bg-white text-gray-600 hover:bg-gray-100 border border-gray-200' ?>">
                        <?= htmlspecialchars($lvl) ?>
                    </a>
                <?php endforeach; ?>
            </div>

            <!-- Instant Search -->
            <div class="relative w-full md:w-72">
                <div class="absolute inset-y-0 left-0 flex items-center pl-3.5 pointer-events-none text-gray-400">
                    <i class="fas fa-search text-xs"></i>
                </div>
                <input type="text" id="tableSearch" onkeyup="filterSubjectTable()" 
                       placeholder="ค้นหารหัสวิชา หรือ ชื่อวิชา..." 
                       class="w-full pl-9 pr-4 py-2 bg-white border border-gray-200 rounded-xl text-xs font-medium focus:border-primary focus:ring-primary outline-none transition-all placeholder-gray-400">
            </div>
        </div>

        <!-- Table View -->
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200" id="subjectTable">
                <thead>
                    <tr class="bg-gray-50/80 text-gray-600 text-xs font-black uppercase tracking-wider">
                        <th scope="col" class="px-4 py-3.5 text-center w-12 border-r border-gray-200/60">ที่</th>
                        <th scope="col" class="px-4 py-3.5 text-center w-28 border-r border-gray-200/60">รหัสวิชา</th>
                        <th scope="col" class="px-5 py-3.5 text-start border-r border-gray-200/60">ชื่อวิชา</th>
                        <th scope="col" class="px-4 py-3.5 text-start border-r border-gray-200/60">กลุ่มสาระการเรียนรู้</th>
                        <th scope="col" class="px-3 py-3.5 text-center w-16 border-r border-gray-200/60">ชั้น</th>
                        <th scope="col" class="px-3 py-3.5 text-center w-32 border-r border-gray-200/60">ภาคเรียนที่ใช้</th>
                        <th scope="col" class="px-4 py-3.5 text-center w-28 border-r border-gray-200/60">
                            เวลาเรียน<br><span class="text-[10px] text-gray-600 font-semibold normal-case">ชั่วโมง/ปี</span>
                        </th>
                        <th scope="col" class="px-4 py-3.5 text-center w-24 border-r border-gray-200/60">ประเภทวิชา</th>
                        <th scope="col" class="px-4 py-3.5 text-center w-24 border-r border-gray-200/60">
                            ค่าน้ำหนัก<br><span class="text-[10px] text-gray-600 font-semibold normal-case">หน่วยกิต</span>
                        </th>
                        <th scope="col" class="px-4 py-3.5 text-center w-28 border-r border-gray-200/60" colspan="2">
                            อัตราส่วนคะแนน<br><span class="text-[10px] text-gray-600 font-semibold normal-case">ระหว่างภาค : ปลายภาค</span>
                        </th>
                        <th scope="col" class="px-4 py-3.5 text-center w-24 print:hidden">จัดการ</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 bg-white text-sm" id="subjectTableBody">
                    <?php if (empty($subjects)): ?>
                        <tr>
                            <td colspan="11" class="text-center py-12 text-gray-400">
                                <div class="w-16 h-16 bg-gray-50 rounded-full flex items-center justify-center mx-auto mb-3 text-gray-300 text-2xl">
                                    <i class="fas fa-folder-open"></i>
                                </div>
                                <p class="text-sm font-bold text-gray-600">ยังไม่มีรายวิชาในระดับชั้น <?= htmlspecialchars($selectedLevel) ?> สำหรับปีการศึกษา <?= htmlspecialchars($selectedYear) ?></p>
                                <p class="text-xs text-gray-400 mt-1">คลิกปุ่ม "โหลดหลักสูตรแกนกลาง 2551" หรือ "คัดลอกข้ามปีการศึกษา" หรือ "เพิ่มรายวิชา"</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php 
                        $rowIndex = 1;
                        $sumHours = 0;
                        $sumCredits = 0.0;
                        foreach ($subjects as $s): 
                            $hours = (int) ($s['hours_per_year'] ?? 0);
                            $credits = (float) ($s['credits'] ?? 0);
                            $sumHours += $hours;
                            $sumCredits += $credits;

                            $area = $s['learning_area'] ?? '';
                            $areaConfig = $learningAreas[$area] ?? ['color' => 'gray', 'icon' => 'fa-book'];
                            $type = $s['type'] ?? \App\Models\Subject::TYPE_BASIC;
                        ?>
                            <tr class="hover:bg-blue-50/30 transition-colors group" data-code="<?= htmlspecialchars($s['code'] ?? '') ?>" data-name="<?= htmlspecialchars($s['name'] ?? '') ?>" data-area="<?= htmlspecialchars($area) ?>">
                                <!-- 1. ที่ -->
                                <td class="px-4 py-3.5 text-center font-bold text-gray-600 border-r border-gray-100">
                                    <?= $rowIndex++ ?>
                                </td>

                                <!-- 2. รหัสวิชา -->
                                <td class="px-4 py-3.5 text-center border-r border-gray-100">
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-mono font-black <?= ($type === \App\Models\Subject::TYPE_BASIC) ? 'bg-indigo-50 text-indigo-700 border border-indigo-100' : 'bg-purple-50 text-purple-700 border border-purple-100' ?>">
                                        <?= htmlspecialchars($s['code'] ?? '') ?>
                                    </span>
                                </td>

                                <!-- 3. ชื่อวิชา -->
                                <td class="px-5 py-3.5 font-bold text-gray-900 border-r border-gray-100">
                                    <div class="flex items-center gap-2">
                                        <span><?= htmlspecialchars($s['name'] ?? '') ?></span>
                                        <?php if (!empty($s['description'])): ?>
                                            <span class="text-xs text-gray-400" title="<?= htmlspecialchars($s['description']) ?>">
                                                <i class="fas fa-info-circle"></i>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </td>

                                <!-- 4. กลุ่มสาระการเรียนรู้ -->
                                <td class="px-4 py-3.5 text-gray-700 border-r border-gray-100">
                                    <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-gray-800">
                                        <i class="fas <?= $areaConfig['icon'] ?> text-primary"></i>
                                        <?= htmlspecialchars($area) ?>
                                    </span>
                                </td>

                                <!-- ระดับชั้น -->
                                <td class="px-3 py-3.5 text-center font-bold text-gray-600 border-r border-gray-100 text-xs">
                                    <?= htmlspecialchars($s['level'] ?? '') ?>
                                </td>

                                <!-- ภาคเรียนที่ใช้ -->
                                <td class="px-3 py-3.5 text-center border-r border-gray-100 text-xs">
                                    <?php 
                                    $semVal = $s['semester'] ?? 'all';
                                    if ($semVal === 'all' || $semVal === '1,2' || $semVal === 'ตลอดปีการศึกษา' || $semVal === 'ทั้งเทอม 1 และ 2'): 
                                    ?>
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200" title="โครงสร้างใช้ทั้งเทอม 1 และ 2">
                                            <i class="fas fa-check-double text-[9px] text-indigo-500"></i> เทอม 1 และ 2
                                        </span>
                                    <?php elseif ($semVal === '1'): ?>
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-bold bg-blue-50 text-blue-700 border border-blue-200">
                                            <i class="fas fa-circle-1 text-[9px]"></i> เฉพาะเทอม 1
                                        </span>
                                    <?php elseif ($semVal === '2'): ?>
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-bold bg-purple-50 text-purple-700 border border-purple-200">
                                            <i class="fas fa-circle-2 text-[9px]"></i> เฉพาะเทอม 2
                                        </span>
                                    <?php else: ?>
                                        <span class="text-xs text-gray-500 font-semibold"><?= htmlspecialchars($semVal) ?></span>
                                    <?php endif; ?>
                                </td>

                                <!-- 5. เวลาเรียน ชม./ปี -->
                                <td class="px-4 py-3.5 text-center font-bold text-gray-900 border-r border-gray-100">
                                    <?= number_format($hours) ?>
                                </td>

                                <!-- 6. ประเภทวิชา -->
                                <td class="px-4 py-3.5 text-center border-r border-gray-100">
                                    <?php if ($type === \App\Models\Subject::TYPE_BASIC): ?>
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            พื้นฐาน
                                        </span>
                                    <?php elseif ($type === \App\Models\Subject::TYPE_ADDITIONAL): ?>
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-bold bg-purple-50 text-purple-700 border border-purple-200">
                                            เพิ่มเติม
                                        </span>
                                    <?php else: ?>
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold bg-teal-50 text-teal-700 border border-teal-200">
                                            กิจกรรม
                                        </span>
                                    <?php endif; ?>
                                </td>

                                <!-- 7. ค่าน้ำหนัก หน่วยกิต -->
                                <td class="px-4 py-3.5 text-center font-black text-gray-900 border-r border-gray-100">
                                    <?= ($credits > 0) ? rtrim(rtrim(number_format($credits, 1), '0'), '.') : '-' ?>
                                </td>

                                <!-- 8. อัตราส่วนคะแนน (2 คอลัมน์ย่อย 70 : 30 หรือ ผ/มผ สำหรับกิจกรรม) -->
                                <?php if ($type === \App\Models\Subject::TYPE_ACTIVITY): ?>
                                    <td colspan="2" class="px-3 py-3.5 text-center font-bold text-teal-700 border-r border-gray-100 text-xs bg-teal-50/20">
                                        ผ / มผ
                                    </td>
                                <?php else: ?>
                                    <td class="px-3 py-3.5 text-center font-bold text-gray-700 border-r border-gray-100 w-14">
                                        <?= (int)($s['ratio_midterm'] ?? 70) ?>
                                    </td>
                                    <td class="px-3 py-3.5 text-center font-bold text-gray-700 border-r border-gray-100 w-14">
                                        <?= (int)($s['ratio_final'] ?? 30) ?>
                                    </td>
                                <?php endif; ?>

                                <!-- 9. จัดการ -->
                                <td class="px-4 py-3.5 text-center print:hidden">
                                    <div class="flex items-center justify-center gap-1.5">
                                        <button type="button" 
                                                onclick="editSubject('<?= (string)$s['_id'] ?>')" 
                                                class="w-7 h-7 inline-flex justify-center items-center rounded-lg border border-blue-200 bg-blue-50 text-blue-600 hover:bg-blue-600 hover:text-white transition-all text-xs" 
                                                title="แก้ไขรายวิชา">
                                            <i class="fas fa-pen"></i>
                                        </button>
                                        <button type="button" 
                                                onclick="deleteSubject('<?= (string)$s['_id'] ?>', '<?= htmlspecialchars($s['code']) ?>', '<?= htmlspecialchars($s['name']) ?>')" 
                                                class="w-7 h-7 inline-flex justify-center items-center rounded-lg border border-red-200 bg-red-50 text-red-500 hover:bg-red-500 hover:text-white transition-all text-xs" 
                                                title="ลบรายวิชา">
                                            <i class="fas fa-trash-can"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
                
                <!-- Table Footer Summaries (ตรงตามหลักสูตร) -->
                <?php if (!empty($subjects)): ?>
                <tfoot class="bg-gray-100/90 font-black text-xs text-gray-900 border-t-2 border-gray-300">
                    <tr>
                        <td colspan="<?= ($selectedYear === 'all' || $selectedSemester === 'all') ? 6 : 5 ?>" class="px-5 py-3.5 text-end uppercase tracking-wider text-gray-700">
                            รวมเวลาเรียนและหน่วยกิตทั้งหมด (ปี <?= htmlspecialchars($selectedYear) ?>):
                        </td>
                        <td class="px-4 py-3.5 text-center text-primary font-black text-sm">
                            <span id="footerTotalHours"><?= number_format($sumHours) ?></span> <span class="text-[10px] font-normal text-gray-500">ชม.</span>
                        </td>
                        <td class="px-4 py-3.5 text-center text-gray-500 text-[11px]">
                            <?= count($subjects) ?> วิชา
                        </td>
                        <td class="px-4 py-3.5 text-center text-primary font-black text-sm">
                            <span id="footerTotalCredits"><?= rtrim(rtrim(number_format($sumCredits, 1), '0'), '.') ?></span> <span class="text-[10px] font-normal text-gray-500">นก.</span>
                        </td>
                        <td colspan="2" class="px-3 py-3.5 text-center text-gray-500 text-[11px]">
                            เฉลี่ย 70 : 30
                        </td>
                        <td class="px-4 py-3.5 print:hidden"></td>
                    </tr>
                </tfoot>
                <?php endif; ?>
            </table>
        </div>
    </div>
</div>

<!-- ========================================== -->
<!-- Modal: เพิ่ม / แก้ไข รายวิชา                     -->
<!-- ========================================== -->
<div id="subjectModal" class="fixed inset-0 z-50 overflow-y-auto bg-gray-900/60 backdrop-blur-xs flex items-center justify-center p-4 hidden animate-fade-in">
    <div class="bg-white rounded-3xl max-w-2xl w-full p-6 sm:p-8 shadow-2xl border border-gray-100 transform transition-all duration-300 scale-95 opacity-0" id="subjectModalCard">
        
        <div class="flex items-center justify-between pb-5 border-b border-gray-100 mb-6">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-primary/10 text-primary flex items-center justify-center text-lg font-bold" id="modalIcon">
                    <i class="fas fa-book"></i>
                </div>
                <div>
                    <h3 class="text-lg font-black text-gray-900" id="subjectModalTitle">เพิ่มรายวิชาใหม่</h3>
                    <p class="text-xs text-gray-500">กรอกข้อมูลโครงสร้างรายวิชาและเวลาเรียนตามหลักสูตร</p>
                </div>
            </div>
            <button type="button" onclick="closeSubjectModal()" class="w-9 h-9 rounded-xl bg-gray-100 hover:bg-gray-200 text-gray-500 hover:text-gray-800 flex items-center justify-center transition-all">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <form id="subjectForm" onsubmit="submitSubjectForm(event)" class="space-y-5">
            <input type="hidden" name="id" id="subj_id" value="">

            <!-- แถวที่ 1: ปีการศึกษา และ ภาคเรียน -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 bg-indigo-50/50 p-4 rounded-2xl border border-indigo-100/60">
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1.5">
                        <i class="far fa-calendar-alt text-indigo-500 mr-1"></i> ปีการศึกษา <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="academic_year" id="subj_academic_year" required 
                           value="<?= $selectedYear === 'all' ? ($currentTerm['year'] ?? '2569') : htmlspecialchars($selectedYear) ?>"
                           placeholder="เช่น 2569" 
                           class="w-full py-2.5 px-3.5 bg-white border border-gray-200 rounded-xl text-sm font-bold text-gray-800 focus:border-primary focus:ring-primary outline-none transition-all">
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1.5">
                        <i class="fas fa-layer-group text-indigo-500 mr-1"></i> ภาคเรียนที่เปิดสอน <span class="text-red-500">*</span>
                    </label>
                    <select name="semester" id="subj_semester" required class="w-full py-2.5 px-3.5 bg-white border border-gray-200 rounded-xl text-sm font-bold text-gray-800 focus:border-primary focus:ring-primary outline-none transition-all">
                        <option value="all" <?= ($selectedSemester === 'all' || empty($selectedSemester)) ? 'selected' : '' ?>>ใช้ทั้งเทอม 1 และ 2 (ตลอดปีการศึกษา) - แนะนำ</option>
                        <option value="1" <?= $selectedSemester === '1' ? 'selected' : '' ?>>เฉพาะภาคเรียนที่ 1</option>
                        <option value="2" <?= $selectedSemester === '2' ? 'selected' : '' ?>>เฉพาะภาคเรียนที่ 2</option>
                    </select>
                    <span class="text-[11px] text-gray-400 mt-1 block">วิชาในโครงสร้างหลักสูตรส่วนใหญ่จะใช้ทั้งเทอม 1 และ 2</span>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <!-- ระดับชั้น -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1.5">
                        ระดับชั้น <span class="text-red-500">*</span>
                    </label>
                    <select name="level" id="subj_level" required class="w-full py-2.5 px-3.5 bg-gray-50 border border-gray-200 rounded-xl text-sm font-semibold text-gray-800 focus:border-primary focus:ring-primary outline-none transition-all">
                        <?php foreach ($displayLevels as $lvl): ?>
                            <option value="<?= htmlspecialchars($lvl) ?>" <?= ($selectedLevel === $lvl) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($lvl) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- รหัสวิชา -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1.5">
                        รหัสวิชา <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="code" id="subj_code" required 
                           placeholder="เช่น ท11101, ว11101" 
                           class="w-full py-2.5 px-3.5 bg-gray-50 border border-gray-200 rounded-xl text-sm font-mono font-bold text-gray-800 focus:border-primary focus:ring-primary outline-none transition-all">
                </div>

                <!-- ลำดับที่จัดเรียง -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1.5">
                        ลำดับการแสดงผล
                    </label>
                    <input type="number" name="order" id="subj_order" min="1" max="99" value="<?= count($subjects) + 1 ?>" 
                           class="w-full py-2.5 px-3.5 bg-gray-50 border border-gray-200 rounded-xl text-sm font-semibold text-gray-800 focus:border-primary focus:ring-primary outline-none transition-all">
                </div>
            </div>

            <!-- ชื่อวิชา -->
            <div>
                <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1.5">
                    ชื่อวิชา (ภาษาไทย) <span class="text-red-500">*</span>
                </label>
                <input type="text" name="name" id="subj_name" required 
                       placeholder="เช่น ภาษาไทย, คณิตศาสตร์, วิทยาศาสตร์และเทคโนโลยี" 
                       class="w-full py-2.5 px-3.5 bg-gray-50 border border-gray-200 rounded-xl text-sm font-bold text-gray-900 focus:border-primary focus:ring-primary outline-none transition-all">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <!-- กลุ่มสาระการเรียนรู้ -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1.5">
                        กลุ่มสาระการเรียนรู้ <span class="text-red-500">*</span>
                    </label>
                    <select name="learning_area" id="subj_learning_area" required class="w-full py-2.5 px-3.5 bg-gray-50 border border-gray-200 rounded-xl text-sm font-semibold text-gray-800 focus:border-primary focus:ring-primary outline-none transition-all">
                        <?php foreach ($learningAreas as $areaName => $conf): ?>
                            <option value="<?= htmlspecialchars($areaName) ?>">
                                <?= htmlspecialchars($areaName) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- ประเภทวิชา -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1.5">
                        ประเภทวิชา <span class="text-red-500">*</span>
                    </label>
                    <select name="type" id="subj_type" required class="w-full py-2.5 px-3.5 bg-gray-50 border border-gray-200 rounded-xl text-sm font-semibold text-gray-800 focus:border-primary focus:ring-primary outline-none transition-all">
                        <option value="<?= \App\Models\Subject::TYPE_BASIC ?>">รายวิชาพื้นฐาน</option>
                        <option value="<?= \App\Models\Subject::TYPE_ADDITIONAL ?>">รายวิชาเพิ่มเติม</option>
                        <option value="<?= \App\Models\Subject::TYPE_ACTIVITY ?>">กิจกรรมพัฒนาผู้เรียน</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 bg-gray-50 p-4 rounded-2xl border border-gray-100">
                <!-- เวลาเรียน (ชม./ปี) -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1.5">
                        เวลาเรียน (ชั่วโมง/ปี) <span class="text-red-500">*</span>
                    </label>
                    <div class="relative">
                        <input type="number" name="hours_per_year" id="subj_hours" min="0" max="600" step="10" value="40" required 
                               oninput="autoCalculateCredits(this.value)"
                               class="w-full py-2.5 px-3.5 pr-14 bg-white border border-gray-200 rounded-xl text-sm font-bold text-gray-900 focus:border-primary focus:ring-primary outline-none transition-all">
                        <span class="absolute inset-y-0 right-0 flex items-center pr-3 text-xs font-bold text-gray-400">ชม./ปี</span>
                    </div>
                </div>

                <!-- ค่าน้ำหนัก หน่วยกิต -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1.5">
                        ค่าน้ำหนัก (หน่วยกิต) <span class="text-red-500">*</span>
                    </label>
                    <div class="relative">
                        <input type="number" name="credits" id="subj_credits" min="0" max="20" step="0.5" value="1.0" required 
                               class="w-full py-2.5 px-3.5 pr-14 bg-white border border-gray-200 rounded-xl text-sm font-bold text-gray-900 focus:border-primary focus:ring-primary outline-none transition-all">
                        <span class="absolute inset-y-0 right-0 flex items-center pr-3 text-xs font-bold text-gray-400">หน่วยกิต</span>
                    </div>
                    <span class="text-[11px] text-gray-400 mt-1 block">แนะนำ: 40 ชั่วโมง = 1 หน่วยกิต</span>
                </div>
            </div>

            <!-- อัตราส่วนคะแนน -->
            <div>
                <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-2">
                    อัตราส่วนคะแนนประเมินผล (ระหว่างภาค : ปลายภาค)
                </label>
                <div class="grid grid-cols-2 gap-4">
                    <div class="relative">
                        <label class="block text-[11px] font-semibold text-gray-500 mb-1">คะแนนระหว่างภาค</label>
                        <input type="number" name="ratio_midterm" id="subj_ratio_midterm" min="0" max="100" value="70" required 
                               oninput="syncScoreRatio('midterm')"
                               class="w-full py-2.5 px-3.5 bg-gray-50 border border-gray-200 rounded-xl text-sm font-bold text-gray-900 focus:border-primary focus:ring-primary outline-none transition-all text-center">
                    </div>
                    <div class="relative">
                        <label class="block text-[11px] font-semibold text-gray-500 mb-1">คะแนนปลายภาค</label>
                        <input type="number" name="ratio_final" id="subj_ratio_final" min="0" max="100" value="30" required 
                               oninput="syncScoreRatio('final')"
                               class="w-full py-2.5 px-3.5 bg-gray-50 border border-gray-200 rounded-xl text-sm font-bold text-gray-900 focus:border-primary focus:ring-primary outline-none transition-all text-center">
                    </div>
                </div>
            </div>

            <!-- คำอธิบายเพิ่มเติม -->
            <div>
                <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1.5">
                    คำอธิบายรายวิชา / หมายเหตุ (ถ้ามี)
                </label>
                <textarea name="description" id="subj_description" rows="2" 
                          placeholder="รายละเอียดสาระการเรียนรู้ หรือจุดประสงค์การเรียนรู้..." 
                          class="w-full py-2.5 px-3.5 bg-gray-50 border border-gray-200 rounded-xl text-xs font-medium text-gray-800 focus:border-primary focus:ring-primary outline-none transition-all resize-none"></textarea>
            </div>

            <!-- Buttons -->
            <div class="flex items-center justify-end gap-3 pt-4 border-t border-gray-100">
                <button type="button" onclick="closeSubjectModal()" class="py-2.5 px-5 rounded-xl border border-gray-200 bg-white text-gray-700 font-bold text-sm hover:bg-gray-50 transition-all">
                    ยกเลิก
                </button>
                <button type="submit" id="saveSubjectBtn" class="py-2.5 px-6 rounded-xl border border-transparent bg-gradient-to-r from-primary to-accent text-white font-bold text-sm hover:shadow-lg hover:shadow-primary/25 hover:scale-[1.01] active:scale-[0.99] transition-all flex items-center gap-2">
                    <i class="fas fa-save"></i> บันทึกข้อมูล
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ========================================== -->
<!-- Modal: คัดลอกโครงสร้างรายวิชาข้ามปีการศึกษา       -->
<!-- ========================================== -->
<div id="copyCurriculumModal" class="fixed inset-0 z-50 overflow-y-auto bg-gray-900/60 backdrop-blur-xs flex items-center justify-center p-4 hidden animate-fade-in">
    <div class="bg-white rounded-3xl max-w-lg w-full p-6 sm:p-8 shadow-2xl border border-gray-100 transform transition-all duration-300 scale-95 opacity-0" id="copyCurriculumCard">
        
        <div class="flex items-center justify-between pb-5 border-b border-gray-100 mb-6">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-lg font-bold">
                    <i class="fas fa-copy"></i>
                </div>
                <div>
                    <h3 class="text-lg font-black text-gray-900">คัดลอกโครงสร้างรายวิชา</h3>
                    <p class="text-xs text-gray-500">คัดลอกรายวิชาจากปีการศึกษาเดิมไปยังปีการศึกษาใหม่</p>
                </div>
            </div>
            <button type="button" onclick="closeCopyCurriculumModal()" class="w-9 h-9 rounded-xl bg-gray-100 hover:bg-gray-200 text-gray-500 hover:text-gray-800 flex items-center justify-center transition-all">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <form id="copyCurriculumForm" onsubmit="submitCopyCurriculum(event)" class="space-y-5">
            <!-- ต้นทาง -->
            <div class="p-4 bg-gray-50 rounded-2xl border border-gray-200/80">
                <h4 class="text-xs font-black uppercase tracking-wider text-gray-500 mb-3 flex items-center gap-1.5">
                    <i class="fas fa-arrow-right-from-bracket text-gray-400"></i> แหล่งข้อมูลต้นทาง
                </h4>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-bold text-gray-600 mb-1">ปีการศึกษาต้นทาง</label>
                        <select name="source_year" id="copy_source_year" required class="w-full py-2 px-3 bg-white border border-gray-200 rounded-xl text-xs font-bold text-gray-800 focus:border-primary focus:ring-primary outline-none">
                            <?php foreach ($yearOptions as $y): ?>
                                <option value="<?= htmlspecialchars($y) ?>" <?= $selectedYear === $y ? 'selected' : '' ?>>
                                    พ.ศ. <?= htmlspecialchars($y) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-gray-600 mb-1">ภาคเรียนต้นทาง</label>
                        <select name="source_semester" id="copy_source_semester" required class="w-full py-2 px-3 bg-white border border-gray-200 rounded-xl text-xs font-bold text-gray-800 focus:border-primary focus:ring-primary outline-none">
                            <option value="all" selected>ใช้ทั้งเทอม 1 และ 2 (ตลอดปีการศึกษา) - แนะนำ</option>
                            <option value="1">เฉพาะภาคเรียนที่ 1</option>
                            <option value="2">เฉพาะภาคเรียนที่ 2</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- ไอคอนลูกศรชี้ลง -->
            <div class="text-center -my-2">
                <div class="w-8 h-8 rounded-full bg-emerald-100 text-emerald-600 mx-auto flex items-center justify-center text-xs shadow-xs">
                    <i class="fas fa-arrow-down"></i>
                </div>
            </div>

            <!-- ปลายทาง -->
            <div class="p-4 bg-emerald-50/50 rounded-2xl border border-emerald-100">
                <h4 class="text-xs font-black uppercase tracking-wider text-emerald-800 mb-3 flex items-center gap-1.5">
                    <i class="fas fa-arrow-right-to-bracket text-emerald-600"></i> ปลายทางที่ต้องการคัดลอกไป
                </h4>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-bold text-emerald-900 mb-1">ปีการศึกษาปลายทาง <span class="text-red-500">*</span></label>
                        <input type="text" name="target_year" id="copy_target_year" required 
                               value="<?= is_numeric($selectedYear) ? ((int)$selectedYear + 1) : '2570' ?>"
                               placeholder="เช่น 2570" 
                               class="w-full py-2 px-3 bg-white border border-emerald-200 rounded-xl text-xs font-bold text-gray-800 focus:border-emerald-500 focus:ring-emerald-500 outline-none">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-emerald-900 mb-1">ภาคเรียนปลายทาง <span class="text-red-500">*</span></label>
                        <select name="target_semester" id="copy_target_semester" required class="w-full py-2 px-3 bg-white border border-emerald-200 rounded-xl text-xs font-bold text-gray-800 focus:border-emerald-500 focus:ring-emerald-500 outline-none">
                            <option value="all" selected>ใช้ทั้งเทอม 1 และ 2 (ตลอดปีการศึกษา) - แนะนำ</option>
                            <option value="1">เฉพาะภาคเรียนที่ 1</option>
                            <option value="2">เฉพาะภาคเรียนที่ 2</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- ตัวเลือกล้างข้อมูลก่อน -->
            <div class="p-3 bg-gray-50 rounded-xl border border-gray-200 text-xs text-gray-600">
                <label class="flex items-center gap-2 cursor-pointer font-bold select-none text-gray-800">
                    <input type="checkbox" name="overwrite" value="1" id="copy_overwrite" class="rounded text-emerald-600 focus:ring-emerald-500 w-4 h-4">
                    <span>ลบข้อมูลวิชาเดิมที่ปลายทางก่อนคัดลอก (Overwrite)</span>
                </label>
                <span class="text-[11px] text-gray-400 block ml-6 mt-0.5">หากไม่เลือก ระบบจะข้ามเฉพาะวิชาที่มีรหัสซ้ำอยู่แล้ว</span>
            </div>

            <!-- Buttons -->
            <div class="flex items-center justify-end gap-3 pt-3 border-t border-gray-100">
                <button type="button" onclick="closeCopyCurriculumModal()" class="py-2.5 px-5 rounded-xl border border-gray-200 bg-white text-gray-700 font-bold text-sm hover:bg-gray-50 transition-all">
                    ยกเลิก
                </button>
                <button type="submit" id="copyCurriculumSubmitBtn" class="py-2.5 px-6 rounded-xl border border-transparent bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm shadow-md hover:shadow-lg transition-all flex items-center gap-2">
                    <i class="fas fa-copy"></i> เริ่มต้นคัดลอก
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ========================================== -->
<!-- JavaScript Logic                           -->
<!-- ========================================== -->
<script>
const BASE_URL = '<?= BASE_URL ?>';
const CURRENT_SELECTED_YEAR = '<?= $selectedYear === 'all' ? ($currentTerm['year'] ?? '2569') : htmlspecialchars($selectedYear) ?>';
const CURRENT_SELECTED_SEMESTER = '<?= $selectedSemester === 'all' ? ($currentTerm['semester'] ?? '1') : htmlspecialchars($selectedSemester) ?>';

// เปิด Modal เพิ่มรายวิชา
function openAddSubjectModal() {
    document.getElementById('subjectForm').reset();
    document.getElementById('subj_id').value = '';
    document.getElementById('subj_level').value = '<?= $selectedLevel === 'all' ? 'ป.1' : htmlspecialchars($selectedLevel) ?>';
    document.getElementById('subj_academic_year').value = CURRENT_SELECTED_YEAR;
    document.getElementById('subj_semester').value = (CURRENT_SELECTED_SEMESTER === 'all' || !CURRENT_SELECTED_SEMESTER) ? 'all' : CURRENT_SELECTED_SEMESTER;
    document.getElementById('subj_ratio_midterm').value = '70';
    document.getElementById('subj_ratio_final').value = '30';
    document.getElementById('subjectModalTitle').textContent = 'เพิ่มรายวิชาใหม่';
    document.getElementById('modalIcon').innerHTML = '<i class="fas fa-plus"></i>';
    
    showModal('subjectModal', 'subjectModalCard');
}

// เปิด Modal แก้ไขรายวิชา
async function editSubject(id) {
    try {
        const response = await fetch(`${BASE_URL}/subject/get?id=${encodeURIComponent(id)}`);
        const res = await response.json();

        if (res.success && res.subject) {
            const s = res.subject;
            document.getElementById('subj_id').value = s.id;
            document.getElementById('subj_level').value = s.level || 'ป.1';
            document.getElementById('subj_academic_year').value = s.academic_year || CURRENT_SELECTED_YEAR;
            document.getElementById('subj_semester').value = s.semester || 'all';
            document.getElementById('subj_code').value = s.code || '';
            document.getElementById('subj_name').value = s.name || '';
            document.getElementById('subj_learning_area').value = s.learning_area || 'ภาษาไทย';
            document.getElementById('subj_type').value = s.type || 'พื้นฐาน';
            document.getElementById('subj_hours').value = s.hours_per_year || 40;
            document.getElementById('subj_credits').value = s.credits || 1.0;
            document.getElementById('subj_ratio_midterm').value = s.ratio_midterm ?? 70;
            document.getElementById('subj_ratio_final').value = s.ratio_final ?? 30;
            document.getElementById('subj_order').value = s.order || 1;
            document.getElementById('subj_description').value = s.description || '';

            document.getElementById('subjectModalTitle').textContent = `แก้ไขรายวิชา ${s.code} ${s.name}`;
            document.getElementById('modalIcon').innerHTML = '<i class="fas fa-pen text-blue-600"></i>';

            showModal('subjectModal', 'subjectModalCard');
        } else {
            Swal.fire({
                icon: 'error',
                title: 'ไม่พบข้อมูล',
                text: res.message || 'ไม่สามารถโหลดข้อมูลรายวิชาได้',
                customClass: { confirmButton: 'rounded-xl font-bold font-sans' }
            });
        }
    } catch (err) {
        Swal.fire({
            icon: 'error',
            title: 'เกิดข้อผิดพลาด',
            text: 'ไม่สามารถติดต่อเซิร์ฟเวอร์ได้: ' + err.message,
            customClass: { confirmButton: 'rounded-xl font-bold font-sans' }
        });
    }
}

// Modal Helper Functions
function showModal(modalId, cardId) {
    const modal = document.getElementById(modalId);
    const card = document.getElementById(cardId);
    modal.classList.remove('hidden');
    setTimeout(() => {
        card.classList.remove('scale-95', 'opacity-0');
        card.classList.add('scale-100', 'opacity-100');
    }, 10);
}

function closeModal(modalId, cardId) {
    const modal = document.getElementById(modalId);
    const card = document.getElementById(cardId);
    card.classList.remove('scale-100', 'opacity-100');
    card.classList.add('scale-95', 'opacity-0');
    setTimeout(() => {
        modal.classList.add('hidden');
    }, 200);
}

function closeSubjectModal() {
    closeModal('subjectModal', 'subjectModalCard');
}

function openCopyCurriculumModal() {
    showModal('copyCurriculumModal', 'copyCurriculumCard');
}

function closeCopyCurriculumModal() {
    closeModal('copyCurriculumModal', 'copyCurriculumCard');
}

// คำนวณหน่วยกิตอัตโนมัติจากชั่วโมงเรียน (40 ชม. = 1 หน่วยกิต)
function autoCalculateCredits(hours) {
    const h = parseInt(hours) || 0;
    if (h > 0) {
        const credit = (h / 40).toFixed(1);
        document.getElementById('subj_credits').value = credit;
    }
}

// ปรับสัดส่วนคะแนนระหว่างภาคและปลายภาคให้อยู่ในผลรวม 100
function syncScoreRatio(source) {
    const midtermInput = document.getElementById('subj_ratio_midterm');
    const finalInput = document.getElementById('subj_ratio_final');
    
    if (source === 'midterm') {
        let m = parseInt(midtermInput.value) || 0;
        if (m > 100) m = 100;
        if (m < 0) m = 0;
        midtermInput.value = m;
        finalInput.value = 100 - m;
    } else {
        let f = parseInt(finalInput.value) || 0;
        if (f > 100) f = 100;
        if (f < 0) f = 0;
        finalInput.value = f;
        midtermInput.value = 100 - f;
    }
}

// ส่งฟอร์มบันทึก / อัปเดตรายวิชา
async function submitSubjectForm(e) {
    e.preventDefault();
    const btn = document.getElementById('saveSubjectBtn');
    const originalText = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> กำลังบันทึก...';

    const form = document.getElementById('subjectForm');
    const formData = new FormData(form);
    const isEdit = !!formData.get('id');
    const endpoint = isEdit ? `${BASE_URL}/subject/update` : `${BASE_URL}/subject/store`;

    try {
        const response = await fetch(endpoint, {
            method: 'POST',
            body: formData
        });
        const res = await response.json();

        if (res.success) {
            closeSubjectModal();
            Swal.fire({
                icon: 'success',
                title: 'สำเร็จ',
                text: res.message,
                timer: 1400,
                showConfirmButton: false,
                customClass: { popup: 'rounded-2xl font-sans' }
            }).then(() => {
                window.location.reload();
            });
        } else {
            Swal.fire({
                icon: 'warning',
                title: 'แจ้งเตือน',
                text: res.message || 'เกิดข้อผิดพลาดในการบันทึกข้อมูล',
                customClass: { confirmButton: 'rounded-xl font-bold font-sans' }
            });
        }
    } catch (err) {
        Swal.fire({
            icon: 'error',
            title: 'เกิดข้อผิดพลาด',
            text: 'ไม่สามารถบันทึกข้อมูลได้: ' + err.message,
            customClass: { confirmButton: 'rounded-xl font-bold font-sans' }
        });
    } finally {
        btn.disabled = false;
        btn.innerHTML = originalText;
    }
}

// ส่งฟอร์มคัดลอกโครงสร้างรายวิชาข้ามปีการศึกษา
async function submitCopyCurriculum(e) {
    e.preventDefault();
    const btn = document.getElementById('copyCurriculumSubmitBtn');
    const originalText = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> กำลังคัดลอก...';

    const form = document.getElementById('copyCurriculumForm');
    const formData = new FormData(form);

    try {
        const response = await fetch(`${BASE_URL}/subject/copy-curriculum`, {
            method: 'POST',
            body: formData
        });
        const res = await response.json();

        if (res.success) {
            closeCopyCurriculumModal();
            Swal.fire({
                icon: 'success',
                title: 'คัดลอกสำเร็จ',
                text: res.message,
                customClass: { popup: 'rounded-2xl font-sans', confirmButton: 'rounded-xl font-bold font-sans' }
            }).then(() => {
                const targetYear = formData.get('target_year');
                const targetSemester = formData.get('target_semester');
                window.location.href = `${BASE_URL}/subject?year=${encodeURIComponent(targetYear)}&semester=${encodeURIComponent(targetSemester)}`;
            });
        } else {
            Swal.fire({
                icon: 'warning',
                title: 'ไม่สามารถคัดลอกได้',
                text: res.message || 'เกิดข้อผิดพลาดในการคัดลอกข้อมูล',
                customClass: { confirmButton: 'rounded-xl font-bold font-sans' }
            });
        }
    } catch (err) {
        Swal.fire({
            icon: 'error',
            title: 'เกิดข้อผิดพลาด',
            text: 'ไม่สามารถติดต่อเซิร์ฟเวอร์ได้: ' + err.message,
            customClass: { confirmButton: 'rounded-xl font-bold font-sans' }
        });
    } finally {
        btn.disabled = false;
        btn.innerHTML = originalText;
    }
}

// ยืนยันการลบรายวิชา
function deleteSubject(id, code, name) {
    Swal.fire({
        title: 'ยืนยันการลบรายวิชา?',
        html: `คุณต้องการลบรายวิชา <b>${code} ${name}</b> ใช่หรือไม่?<br><span class="text-xs text-red-500">ข้อมูลรายวิชาจะถูกลบออกจากโครงสร้างหลักสูตรปีนี้</span>`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#ef4444',
        cancelButtonColor: '#6b7280',
        confirmButtonText: 'ใช่, ลบเลย',
        cancelButtonText: 'ยกเลิก',
        reverseButtons: true,
        customClass: {
            title: 'font-sans font-black',
            htmlContainer: 'font-sans',
            confirmButton: 'font-sans font-bold rounded-xl',
            cancelButton: 'font-sans font-bold rounded-xl',
            popup: 'rounded-3xl'
        }
    }).then(async (result) => {
        if (result.isConfirmed) {
            try {
                const formData = new FormData();
                formData.append('id', id);

                const response = await fetch(`${BASE_URL}/subject/delete`, {
                    method: 'POST',
                    body: formData
                });
                const res = await response.json();

                if (res.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'ลบสำเร็จ',
                        text: res.message,
                        timer: 1200,
                        showConfirmButton: false,
                        customClass: { popup: 'rounded-2xl font-sans' }
                    }).then(() => {
                        window.location.reload();
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'ไม่สามารถลบได้',
                        text: res.message,
                        customClass: { confirmButton: 'rounded-xl font-bold font-sans' }
                    });
                }
            } catch (err) {
                Swal.fire({
                    icon: 'error',
                    title: 'เกิดข้อผิดพลาด',
                    text: err.message,
                    customClass: { confirmButton: 'rounded-xl font-bold font-sans' }
                });
            }
        }
    });
}

// ค้นหาในตารางแบบ Instant Search
function filterSubjectTable() {
    const input = document.getElementById('tableSearch');
    const filter = input.value.toLowerCase().trim();
    const rows = document.querySelectorAll('#subjectTableBody tr[data-code]');

    rows.forEach(row => {
        const code = (row.getAttribute('data-code') || '').toLowerCase();
        const name = (row.getAttribute('data-name') || '').toLowerCase();
        const area = (row.getAttribute('data-area') || '').toLowerCase();

        if (code.includes(filter) || name.includes(filter) || area.includes(filter)) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
}

// ยืนยันการนำเข้าโครงสร้างหลักสูตรแกนกลาง 2551 (ฉบับปรับปรุง 2560) สำหรับปีการศึกษาปัจจุบันที่เลือก
function confirmSeedCurriculum() {
    const targetYear = CURRENT_SELECTED_YEAR;
    const targetSem = 'all';

    Swal.fire({
        title: 'โหลดหลักสูตรแกนกลาง 2551?',
        html: `คุณต้องการนำเข้าโครงสร้างรายวิชามาตรฐานตาม<br><b class="text-indigo-600">หลักสูตรแกนกลางการศึกษาขั้นพื้นฐาน พ.ศ. 2551 (ฉบับปรับปรุง พ.ศ. 2560)</b><br>
        สำหรับ <b>ปีการศึกษา ${targetYear} (ใช้ทั้งเทอม 1 และ 2)</b> ใช่หรือไม่?<br><br>
        <div class="text-left text-xs bg-gray-50 p-3.5 rounded-2xl border border-gray-200 text-gray-700 space-y-1.5">
            <label class="flex items-center gap-2 cursor-pointer font-bold select-none text-gray-800">
                <input type="checkbox" id="forceResetCheck" class="rounded text-indigo-600 focus:ring-indigo-500 w-4 h-4">
                <span>รีเซ็ตข้อมูลของปี ${targetYear} ทั้งหมดแล้วลงใหม่</span>
            </label>
            <span class="text-[11px] text-gray-500 block ml-6">หากไม่เลือก ระบบจะเพิ่มเฉพาะรายวิชาที่ยังไม่มีอยู่ในปีการศึกษานี้</span>
        </div>`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#4f46e5',
        cancelButtonColor: '#6b7280',
        confirmButtonText: '<i class="fas fa-check-circle mr-1"></i> ยืนยัน โหลดข้อมูล',
        cancelButtonText: 'ยกเลิก',
        reverseButtons: true,
        customClass: {
            title: 'font-sans font-black',
            htmlContainer: 'font-sans',
            confirmButton: 'font-sans font-bold rounded-xl',
            cancelButton: 'font-sans font-bold rounded-xl',
            popup: 'rounded-3xl'
        }
    }).then(async (result) => {
        if (result.isConfirmed) {
            const forceReset = document.getElementById('forceResetCheck')?.checked ? '1' : '0';
            try {
                const formData = new FormData();
                formData.append('academic_year', targetYear);
                formData.append('semester', targetSem);
                formData.append('force_reset', forceReset);

                Swal.fire({
                    title: 'กำลังนำเข้าข้อมูล...',
                    text: `ระบบกำลังสร้างโครงสร้างรายวิชาสำหรับปีการศึกษา ${targetYear} กรุณารอสักครู่`,
                    allowOutsideClick: false,
                    didOpen: () => { Swal.showLoading(); }
                });

                const res = await fetch(`${BASE_URL}/subject/seed-curriculum`, {
                    method: 'POST',
                    body: formData
                });
                const data = await res.json();

                if (data.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'นำเข้าสำเร็จ!',
                        text: data.message,
                        timer: 1600,
                        showConfirmButton: false,
                        customClass: { popup: 'rounded-2xl font-sans' }
                    }).then(() => {
                        window.location.reload();
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'เกิดข้อผิดพลาด',
                        text: data.message || 'ไม่สามารถนำเข้าข้อมูลได้',
                        customClass: { confirmButton: 'rounded-xl font-bold font-sans' }
                    });
                }
            } catch (err) {
                Swal.fire({
                    icon: 'error',
                    title: 'ข้อผิดพลาดเครือข่าย',
                    text: err.message,
                    customClass: { confirmButton: 'rounded-xl font-bold font-sans' }
                });
            }
        }
    });
}
</script>
