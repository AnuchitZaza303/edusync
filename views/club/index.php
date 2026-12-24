<?php
/**
 * EduSync - View: กิจกรรมชุมนุม/ชมรม (Clubs & Student Activities)
 * เมนูฝ่ายวิชาการ สำหรับสร้างและจัดการชุมนุม/ชมรมที่ครูแต่ละท่านเปิดสอน
 * นำรายชื่อนักเรียนเข้าชุมนุม และติดตามจำนวนที่นั่ง/ความจุ อิงตามปีการศึกษาและภาคเรียน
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
                    <i class="fas fa-users-rectangle text-xl"></i>
                </div>
                <div>
                    <h1 class="text-2xl font-black text-gray-900 tracking-tight flex items-center gap-2">
                        กิจกรรมชุมนุม / ชมรม
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-primary/10 text-primary border border-primary/20">
                            ฝ่ายวิชาการ
                        </span>
                    </h1>
                    <p class="text-sm text-gray-500 font-medium mt-0.5">
                        สร้างชุมนุมที่ครูแต่ละท่านเปิดสอน กำหนดความจุ และนำรายชื่อนักเรียนเข้าชุมนุม อิงตามปีการศึกษา
                    </p>
                </div>
            </div>
        </div>
        
        <div class="flex flex-wrap items-center gap-2.5">
            <button type="button" onclick="confirmSeedDemoClubs()" class="py-2.5 px-4 inline-flex items-center gap-x-2 text-sm font-bold rounded-xl border border-indigo-200 bg-indigo-50 text-indigo-700 hover:bg-indigo-100 hover:border-indigo-300 shadow-sm transition-all duration-200" title="นำเข้าชุมนุมตัวอย่างมาตรฐาน">
                <i class="fas fa-magic text-indigo-600"></i> โหลดชุมนุมตัวอย่าง
            </button>
            <button type="button" onclick="window.print()" class="py-2.5 px-4 inline-flex items-center gap-x-2 text-sm font-bold rounded-xl border border-gray-200 bg-white text-gray-700 hover:bg-gray-50 hover:border-gray-300 shadow-sm transition-all duration-200">
                <i class="fas fa-print text-gray-500"></i> พิมพ์สรุปชุมนุม
            </button>
            <button type="button" onclick="openAddClubModal()" class="py-2.5 px-4 inline-flex items-center gap-x-2 text-sm font-bold rounded-xl border border-transparent bg-gradient-to-r from-primary to-accent text-white hover:shadow-lg hover:shadow-primary/25 hover:scale-[1.02] active:scale-[0.98] transition-all duration-200">
                <i class="fas fa-plus"></i> เพิ่มชุมนุมใหม่
            </button>
        </div>
    </div>

    <!-- Academic Year & Semester Selector Banner -->
    <div class="bg-gradient-to-r from-slate-900 via-indigo-950 to-primary text-white p-5 sm:p-6 rounded-2xl shadow-xl shadow-slate-900/10 flex flex-col lg:flex-row lg:items-center justify-between gap-5 relative overflow-hidden">
        <div class="absolute -right-10 -bottom-10 w-48 h-48 bg-white/5 rounded-full blur-2xl pointer-events-none"></div>

        <div class="flex items-center gap-4 relative z-10">
            <div class="w-12 h-12 rounded-2xl bg-white/10 backdrop-blur-md flex items-center justify-center text-white text-xl border border-white/10 shrink-0">
                <i class="fas fa-calendar-check"></i>
            </div>
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-[11px] font-black uppercase tracking-wider text-indigo-300">
                        <i class="fas fa-database mr-1"></i> รอบการลงทะเบียนชุมนุม
                    </span>
                    <?php if ($isCurrentTerm): ?>
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-black bg-emerald-400/20 text-emerald-300 border border-emerald-400/30">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 mr-1.5 animate-pulse"></span> ภาคเรียนปัจจุบัน
                        </span>
                    <?php else: ?>
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-black bg-amber-400/20 text-amber-300 border border-amber-400/30">
                            <i class="fas fa-history mr-1 text-[9px]"></i> ข้อมูลปีการศึกษาอื่น
                        </span>
                    <?php endif; ?>
                </div>
                <h2 class="text-xl sm:text-2xl font-black mt-1 tracking-tight">
                    ปีการศึกษา <?= htmlspecialchars($selectedYear === 'all' ? 'ทุกปีการศึกษา' : $selectedYear) ?>
                    <?php if ($selectedSemester === 'all'): ?>
                        <span class="text-indigo-200 text-base sm:text-lg font-bold block sm:inline sm:ml-2">
                            <i class="fas fa-check-double text-emerald-400 mr-1 text-sm"></i>(ตลอดปีการศึกษา / ทั้งเทอม 1 และ 2)
                        </span>
                    <?php else: ?>
                        <span class="text-indigo-200 text-base sm:text-lg font-medium block sm:inline sm:ml-2">
                            (ภาคเรียนที่ <?= htmlspecialchars($selectedSemester) ?>)
                        </span>
                    <?php endif; ?>
                </h2>
                <p class="text-xs text-indigo-200/80 mt-0.5 font-medium">
                    <i class="fas fa-info-circle mr-1 text-indigo-300"></i> ชุมนุม/ชมรมมักเปิดต่อเนื่องตลอดปีการศึกษา หรือแยกภาคเรียนตามแผนของสถานศึกษา
                </p>
            </div>
        </div>

        <!-- Filter Controls Form -->
        <form method="GET" action="<?= BASE_URL ?>/club" class="flex flex-wrap items-center gap-3 relative z-10" id="clubFilterForm">
            <!-- ปีการศึกษา Selector -->
            <div class="flex items-center gap-2 bg-white/10 backdrop-blur-md px-3.5 py-2 rounded-xl border border-white/15">
                <span class="text-xs font-bold text-indigo-200 whitespace-nowrap"><i class="far fa-calendar mr-1"></i>ปีการศึกษา:</span>
                <select name="year" id="filter_year" onchange="this.form.submit()" class="bg-transparent text-white text-xs font-black border-none outline-none focus:ring-0 cursor-pointer">
                    <option value="all" class="text-gray-900" <?= $selectedYear === 'all' ? 'selected' : '' ?>>-- ทุกปีการศึกษา --</option>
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
                    <option value="all" class="text-gray-900" <?= $selectedSemester === 'all' ? 'selected' : '' ?>>ทั้งปี (เทอม 1 & 2)</option>
                    <option value="1" class="text-gray-900" <?= $selectedSemester === '1' ? 'selected' : '' ?>>ภาคเรียนที่ 1</option>
                    <option value="2" class="text-gray-900" <?= $selectedSemester === '2' ? 'selected' : '' ?>>ภาคเรียนที่ 2</option>
                </select>
            </div>

            <!-- ปุ่มรีเซ็ต -->
            <?php if ($selectedYear !== ($currentTerm['year'] ?? '2569') || $selectedSemester !== 'all' || $selectedCategory !== 'all' || $selectedLevel !== 'all' || !empty($search)): ?>
                <a href="<?= BASE_URL ?>/club" class="px-3 py-2 rounded-xl bg-white/20 hover:bg-white/30 text-white text-xs font-bold transition-all flex items-center gap-1.5" title="ล้างตัวกรองทั้งหมด">
                    <i class="fas fa-undo-alt text-[10px]"></i> รีเซ็ต
                </a>
            <?php endif; ?>
        </form>
    </div>

    <!-- Overview Stats Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- ชุมนุมทั้งหมด -->
        <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-[0_4px_20px_rgb(0,0,0,0.03)] flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-gray-500 uppercase tracking-wider">ชุมนุมที่เปิดสอน</p>
                <div class="flex items-baseline gap-2 mt-1">
                    <h3 class="text-2xl font-black text-gray-900"><?= number_format($summary['total_clubs'] ?? 0) ?></h3>
                    <span class="text-xs font-bold text-gray-400">ชุมนุม</span>
                </div>
                <p class="text-[11px] text-gray-400 mt-1 font-medium">
                    <i class="fas fa-layer-group text-primary mr-1"></i><?= count($categories) ?> หมวดหมู่กิจกรรม
                </p>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-indigo-50 border border-indigo-100 flex items-center justify-center text-primary text-xl">
                <i class="fas fa-shapes"></i>
            </div>
        </div>

        <!-- ความจุที่นั่งทั้งหมด -->
        <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-[0_4px_20px_rgb(0,0,0,0.03)] flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-gray-500 uppercase tracking-wider">ที่นั่งรับได้ทั้งหมด</p>
                <div class="flex items-baseline gap-2 mt-1">
                    <h3 class="text-2xl font-black text-blue-600"><?= number_format($summary['total_capacity'] ?? 0) ?></h3>
                    <span class="text-xs font-bold text-gray-400">ที่นั่ง</span>
                </div>
                <p class="text-[11px] text-gray-400 mt-1 font-medium">
                    <i class="fas fa-school text-blue-500 mr-1"></i>จากนักเรียนทั้งหมด <?= number_format($summary['total_students'] ?? 0) ?> คน
                </p>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-blue-50 border border-blue-100 flex items-center justify-center text-blue-600 text-xl">
                <i class="fas fa-chair"></i>
            </div>
        </div>

        <!-- นักเรียนเข้าชุมนุมแล้ว -->
        <?php 
        $enrolledPercent = ($summary['total_capacity'] ?? 0) > 0 
            ? round((($summary['total_enrolled'] ?? 0) / $summary['total_capacity']) * 100, 1) 
            : 0;
        ?>
        <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-[0_4px_20px_rgb(0,0,0,0.03)] flex items-center justify-between">
            <div class="w-full pr-3">
                <p class="text-xs font-bold text-gray-500 uppercase tracking-wider">นักเรียนสังกัดแล้ว</p>
                <div class="flex items-baseline gap-2 mt-1">
                    <h3 class="text-2xl font-black text-emerald-600"><?= number_format($summary['total_enrolled'] ?? 0) ?></h3>
                    <span class="text-xs font-bold text-gray-400">คน (<?= $enrolledPercent ?>%)</span>
                </div>
                <div class="w-full bg-gray-100 rounded-full h-1.5 mt-2 overflow-hidden">
                    <div class="bg-emerald-500 h-1.5 rounded-full transition-all duration-500" style="width: <?= min(100, $enrolledPercent) ?>%"></div>
                </div>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-emerald-50 border border-emerald-100 flex items-center justify-center text-emerald-600 text-xl shrink-0">
                <i class="fas fa-user-check"></i>
            </div>
        </div>

        <!-- ที่นั่งว่างคงเหลือ -->
        <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-[0_4px_20px_rgb(0,0,0,0.03)] flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-gray-500 uppercase tracking-wider">ที่นั่งว่างคงเหลือ</p>
                <div class="flex items-baseline gap-2 mt-1">
                    <h3 class="text-2xl font-black text-amber-600"><?= number_format($summary['available_seats'] ?? 0) ?></h3>
                    <span class="text-xs font-bold text-gray-400">ที่นั่ง</span>
                </div>
                <p class="text-[11px] text-gray-400 mt-1 font-medium">
                    <?php if (($summary['full_clubs_count'] ?? 0) > 0): ?>
                        <span class="text-rose-600 font-bold"><i class="fas fa-lock mr-1"></i>เต็มแล้ว <?= $summary['full_clubs_count'] ?> ชุมนุม</span>
                    <?php else: ?>
                        <span class="text-emerald-600 font-bold"><i class="fas fa-check-circle mr-1"></i>เปิดรับได้ทุกชุมนุม</span>
                    <?php endif; ?>
                </p>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-amber-50 border border-amber-100 flex items-center justify-center text-amber-600 text-xl">
                <i class="fas fa-user-plus"></i>
            </div>
        </div>
    </div>

    <!-- Category Filters & Search Bar -->
    <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-[0_4px_20px_rgb(0,0,0,0.03)] space-y-4">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <!-- Search Input -->
            <div class="relative flex-1 max-w-md">
                <i class="fas fa-search absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 text-sm"></i>
                <input type="text" id="clubSearchInput" onkeyup="filterClubsLocally()" placeholder="ค้นหาชื่อชุมนุม, รหัส, ครูที่ปรึกษา, สถานที่..." class="w-full pl-11 pr-4 py-2.5 bg-gray-50/80 border border-gray-200 rounded-xl text-sm font-medium text-gray-800 placeholder-gray-400 focus:bg-white focus:border-primary focus:ring-4 focus:ring-primary/10 transition-all duration-200 outline-none">
            </div>

            <!-- Level Selector & View Mode Switcher -->
            <div class="flex flex-wrap items-center gap-3">
                <!-- Level Filter -->
                <div class="flex items-center gap-2">
                    <span class="text-xs font-bold text-gray-500 whitespace-nowrap"><i class="fas fa-graduation-cap mr-1"></i>ระดับชั้น:</span>
                    <select id="levelFilterSelect" onchange="onLevelFilterChange(this.value)" class="py-2 px-3 bg-gray-50 border border-gray-200 rounded-xl text-xs font-bold text-gray-700 outline-none focus:border-primary focus:ring-2 focus:ring-primary/10 cursor-pointer">
                        <option value="all" <?= $selectedLevel === 'all' ? 'selected' : '' ?>>ทุกระดับชั้น</option>
                        <?php foreach ($levels as $lvl): ?>
                            <option value="<?= htmlspecialchars($lvl) ?>" <?= $selectedLevel === $lvl ? 'selected' : '' ?>><?= htmlspecialchars($lvl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- View Toggle Buttons (Grid / Table) -->
                <div class="inline-flex rounded-xl p-1 bg-gray-100 border border-gray-200/80">
                    <button type="button" onclick="switchView('grid')" id="viewBtnGrid" class="py-1.5 px-3 rounded-lg text-xs font-bold transition-all bg-white text-gray-900 shadow-sm">
                        <i class="fas fa-th-large mr-1"></i> การ์ด
                    </button>
                    <button type="button" onclick="switchView('table')" id="viewBtnTable" class="py-1.5 px-3 rounded-lg text-xs font-bold transition-all text-gray-500 hover:text-gray-900">
                        <i class="fas fa-list mr-1"></i> ตาราง
                    </button>
                </div>
            </div>
        </div>

        <!-- Category Pills -->
        <div class="flex items-center gap-2 overflow-x-auto pb-1 scrollbar-none text-xs font-bold pt-1 border-t border-gray-100">
            <span class="text-gray-400 whitespace-nowrap mr-1"><i class="fas fa-tags mr-1"></i>หมวดหมู่:</span>
            <button type="button" onclick="filterByCategory('all')" class="cat-pill px-3 py-1.5 rounded-xl border transition-all whitespace-nowrap <?= $selectedCategory === 'all' ? 'bg-primary text-white border-primary shadow-sm' : 'bg-gray-50 text-gray-600 border-gray-200 hover:bg-gray-100' ?>" data-cat="all">
                ทั้งหมด (<?= count($clubs) ?>)
            </button>
            <?php foreach ($categories as $catName => $catMeta): 
                $isActiveCat = ($selectedCategory === $catName);
                $catCount = 0;
                foreach ($clubs as $c) {
                    if (($c['category'] ?? '') === $catName) $catCount++;
                }
            ?>
                <button type="button" onclick="filterByCategory('<?= htmlspecialchars($catName) ?>')" class="cat-pill px-3 py-1.5 rounded-xl border transition-all whitespace-nowrap flex items-center gap-1.5 <?= $isActiveCat ? 'bg-primary text-white border-primary shadow-sm' : 'bg-gray-50 text-gray-600 border-gray-200 hover:bg-gray-100' ?>" data-cat="<?= htmlspecialchars($catName) ?>">
                    <i class="fas <?= $catMeta['icon'] ?> text-xs"></i>
                    <span><?= htmlspecialchars($catName) ?></span>
                    <span class="px-1.5 py-0.2 rounded-md text-[10px] <?= $isActiveCat ? 'bg-white/20 text-white' : 'bg-gray-200/80 text-gray-600' ?>"><?= $catCount ?></span>
                </button>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Empty State (No Clubs) -->
    <?php if (empty($clubs)): ?>
        <div class="bg-white rounded-3xl p-12 text-center border border-gray-100 shadow-[0_4px_20px_rgb(0,0,0,0.03)] space-y-4">
            <div class="w-20 h-20 bg-indigo-50 rounded-full flex items-center justify-center mx-auto text-primary text-3xl">
                <i class="fas fa-users-slash"></i>
            </div>
            <div class="max-w-md mx-auto">
                <h3 class="text-xl font-black text-gray-900">ยังไม่มีข้อมูลกิจกรรมชุมนุม/ชมรม</h3>
                <p class="text-sm text-gray-500 mt-1">
                    ยังไม่มีการสร้างชุมนุมสำหรับปีการศึกษา <?= htmlspecialchars($selectedYear) ?> คุณสามารถกดโหลดชุมนุมตัวอย่างมาตรฐาน หรือกดสร้างชุมนุมใหม่ได้ทันที
                </p>
            </div>
            <div class="flex flex-wrap items-center justify-center gap-3 pt-2">
                <button type="button" onclick="confirmSeedDemoClubs()" class="py-2.5 px-5 rounded-xl bg-indigo-50 text-indigo-700 hover:bg-indigo-100 font-bold text-sm transition-all border border-indigo-200 flex items-center gap-2">
                    <i class="fas fa-magic"></i> โหลดชุมนุมตัวอย่าง 6 ชุมนุม
                </button>
                <button type="button" onclick="openAddClubModal()" class="py-2.5 px-5 rounded-xl bg-primary text-white hover:bg-primary-dark font-bold text-sm transition-all shadow-md shadow-primary/20 flex items-center gap-2">
                    <i class="fas fa-plus"></i> เพิ่มชุมนุมใหม่
                </button>
            </div>
        </div>
    <?php else: ?>

        <!-- GRID VIEW (Default) -->
        <div id="clubGridView" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            <?php foreach ($clubs as $club): 
                $cid = (string) $club['_id'];
                $catMeta = $categories[$club['category'] ?? ''] ?? ['icon' => 'fa-shapes', 'color' => 'indigo', 'badge_bg' => 'bg-indigo-50 text-indigo-700 border-indigo-200'];
                $cap = (int) ($club['capacity'] ?? 30);
                $enrolled = (int) ($club['enrolled_count'] ?? 0);
                $pct = $cap > 0 ? round(($enrolled / $cap) * 100) : 0;
                $isFull = ($cap > 0 && $enrolled >= $cap);
                $levelsArr = $club['target_levels'] ?? ['all'];
                if (!is_array($levelsArr)) {
                    $levelsArr = array_filter(explode(',', (string)$levelsArr));
                }
            ?>
                <div class="club-card bg-white rounded-2xl border border-gray-100 shadow-[0_4px_20px_rgb(0,0,0,0.03)] hover:shadow-xl hover:shadow-indigo-500/5 hover:-translate-y-1 transition-all duration-300 flex flex-col justify-between overflow-hidden group"
                     data-name="<?= htmlspecialchars(mb_strtolower($club['name'])) ?>"
                     data-code="<?= htmlspecialchars(mb_strtolower($club['code'] ?? '')) ?>"
                     data-teacher="<?= htmlspecialchars(mb_strtolower($club['teacher_name'] ?? '')) ?>"
                     data-location="<?= htmlspecialchars(mb_strtolower($club['location'] ?? '')) ?>"
                     data-category="<?= htmlspecialchars($club['category'] ?? '') ?>"
                     data-levels="<?= htmlspecialchars(implode(',', $levelsArr)) ?>">
                    
                    <!-- Card Top Accent Bar -->
                    <div class="h-1.5 w-full bg-gradient-to-r from-primary to-indigo-600"></div>

                    <div class="p-5 flex-1 space-y-4">
                        <!-- Category Badge & Code -->
                        <div class="flex items-center justify-between gap-2">
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-bold border <?= $catMeta['badge_bg'] ?>">
                                <i class="fas <?= $catMeta['icon'] ?> text-[11px]"></i>
                                <?= htmlspecialchars($club['category'] ?? 'ทั่วไป') ?>
                            </span>

                            <div class="flex items-center gap-1.5">
                                <span class="px-2 py-0.5 rounded-md text-[11px] font-mono font-bold bg-gray-100 text-gray-600 border border-gray-200">
                                    <?= htmlspecialchars($club['code'] ?? '-') ?>
                                </span>
                                <?php if ($isFull): ?>
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold bg-rose-50 text-rose-600 border border-rose-200">
                                        <i class="fas fa-lock mr-1 text-[9px]"></i>เต็ม
                                    </span>
                                <?php else: ?>
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold bg-emerald-50 text-emerald-600 border border-emerald-200">
                                        <i class="fas fa-door-open mr-1 text-[9px]"></i>เปิดรับ
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Club Name & Description -->
                        <div>
                            <h3 class="text-lg font-black text-gray-900 group-hover:text-primary transition-colors line-clamp-1" title="<?= htmlspecialchars($club['name']) ?>">
                                <?= htmlspecialchars($club['name']) ?>
                            </h3>
                            <?php if (!empty($club['description'])): ?>
                                <p class="text-xs text-gray-500 mt-1 line-clamp-2 font-medium">
                                    <?= htmlspecialchars($club['description']) ?>
                                </p>
                            <?php else: ?>
                                <p class="text-xs text-gray-400 mt-1 italic">ไม่มีรายละเอียดเพิ่มเติม</p>
                            <?php endif; ?>
                        </div>

                        <!-- Teacher & Advisor Info -->
                        <div class="bg-gray-50/80 rounded-xl p-3 border border-gray-100 space-y-1.5">
                            <div class="flex items-center gap-2 text-xs">
                                <div class="w-6 h-6 rounded-full bg-primary/10 text-primary flex items-center justify-center font-bold text-[10px] shrink-0">
                                    <i class="fas fa-chalkboard-user"></i>
                                </div>
                                <div class="truncate">
                                    <span class="text-gray-400 font-medium">ครูที่ปรึกษา:</span>
                                    <span class="font-bold text-gray-800 ml-1"><?= htmlspecialchars($club['teacher_name'] ?? 'ไม่ระบุ') ?></span>
                                    <?php if (!empty($club['co_teacher_name'])): ?>
                                        <span class="text-gray-500 text-[11px] block font-normal">ร่วม: <?= htmlspecialchars($club['co_teacher_name']) ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="flex items-center gap-2 text-xs text-gray-600 pt-1 border-t border-gray-200/50">
                                <i class="fas fa-location-dot text-gray-400 w-4 text-center shrink-0"></i>
                                <span class="truncate"><?= htmlspecialchars($club['location'] ?? 'ห้องเรียน') ?></span>
                            </div>

                            <div class="flex items-center gap-2 text-xs text-gray-600">
                                <i class="fas fa-clock text-gray-400 w-4 text-center shrink-0"></i>
                                <span class="truncate"><?= htmlspecialchars($club['meeting_day_time'] ?? 'ตามตารางกิจกรรม') ?></span>
                            </div>
                        </div>

                        <!-- Target Grade Levels -->
                        <div class="space-y-1">
                            <span class="text-[11px] font-bold text-gray-400 uppercase tracking-wider block">ระดับชั้นที่รับ:</span>
                            <div class="flex flex-wrap gap-1">
                                <?php if (in_array('all', $levelsArr) || empty($levelsArr)): ?>
                                    <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-slate-100 text-slate-700">ทุกระดับชั้น (ป.1 - ป.6)</span>
                                <?php else: ?>
                                    <?php foreach ($levelsArr as $lvl): ?>
                                        <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-100"><?= htmlspecialchars($lvl) ?></span>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Capacity Meter -->
                        <div class="space-y-1.5 pt-1">
                            <div class="flex items-center justify-between text-xs font-bold">
                                <span class="text-gray-600">จำนวนสมาชิก:</span>
                                <span class="<?= $isFull ? 'text-rose-600 font-black' : 'text-gray-900' ?>">
                                    <?= $enrolled ?> / <?= $cap ?> คน
                                    <span class="text-[11px] font-normal text-gray-400">(<?= $pct ?>%)</span>
                                </span>
                            </div>
                            <div class="w-full bg-gray-100 rounded-full h-2 overflow-hidden">
                                <?php 
                                $barColor = 'bg-emerald-500';
                                if ($pct >= 100) $barColor = 'bg-rose-500';
                                elseif ($pct >= 75) $barColor = 'bg-amber-500';
                                ?>
                                <div class="<?= $barColor ?> h-2 rounded-full transition-all duration-300" style="width: <?= min(100, $pct) ?>%"></div>
                            </div>
                        </div>
                    </div>

                    <!-- Card Actions -->
                    <div class="px-5 py-3.5 bg-gray-50/80 border-t border-gray-100 flex items-center justify-between gap-2">
                        <a href="<?= BASE_URL ?>/club/members?id=<?= $cid ?>" class="flex-1 py-2 px-3 rounded-xl bg-primary text-white text-xs font-bold hover:bg-primary-dark transition-all flex items-center justify-center gap-1.5 shadow-sm shadow-primary/20">
                            <i class="fas fa-user-plus"></i> นำนักเรียนเข้า / สมาชิก (<?= $enrolled ?>)
                        </a>

                        <button type="button" onclick="openEditClubModal('<?= $cid ?>')" class="w-8 h-8 rounded-xl bg-white border border-gray-200 text-gray-600 hover:text-indigo-600 hover:border-indigo-300 flex items-center justify-center text-xs transition-all shadow-sm" title="แก้ไขข้อมูลชุมนุม">
                            <i class="fas fa-pen"></i>
                        </button>

                        <button type="button" onclick="confirmDeleteClub('<?= $cid ?>', '<?= htmlspecialchars(addslashes($club['name'])) ?>')" class="w-8 h-8 rounded-xl bg-white border border-gray-200 text-gray-600 hover:text-rose-600 hover:border-rose-300 flex items-center justify-center text-xs transition-all shadow-sm" title="ลบชุมนุม">
                            <i class="fas fa-trash-alt"></i>
                        </button>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- TABLE VIEW (Alternative) -->
        <div id="clubTableView" class="hidden bg-white rounded-2xl border border-gray-100 shadow-[0_4px_20px_rgb(0,0,0,0.03)] overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-gray-50/80 border-b border-gray-100 text-gray-500 font-bold uppercase tracking-wider">
                            <th class="py-3.5 px-4">รหัส</th>
                            <th class="py-3.5 px-4">ชื่อชุมนุม / ชมรม</th>
                            <th class="py-3.5 px-4">หมวดหมู่</th>
                            <th class="py-3.5 px-4">ครูที่ปรึกษา</th>
                            <th class="py-3.5 px-4">ระดับชั้นที่รับ</th>
                            <th class="py-3.5 px-4">วัน/เวลา & สถานที่</th>
                            <th class="py-3.5 px-4 text-center">สมาชิก / ความจุ</th>
                            <th class="py-3.5 px-4 text-right">จัดการ</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 font-medium text-gray-800">
                        <?php foreach ($clubs as $club): 
                            $cid = (string) $club['_id'];
                            $catMeta = $categories[$club['category'] ?? ''] ?? ['icon' => 'fa-shapes', 'color' => 'indigo', 'badge_bg' => 'bg-indigo-50 text-indigo-700 border-indigo-200'];
                            $cap = (int) ($club['capacity'] ?? 30);
                            $enrolled = (int) ($club['enrolled_count'] ?? 0);
                            $pct = $cap > 0 ? round(($enrolled / $cap) * 100) : 0;
                            $isFull = ($cap > 0 && $enrolled >= $cap);
                            $levelsArr = $club['target_levels'] ?? ['all'];
                            if (!is_array($levelsArr)) $levelsArr = array_filter(explode(',', (string)$levelsArr));
                        ?>
                            <tr class="hover:bg-indigo-50/30 transition-colors club-row"
                                data-name="<?= htmlspecialchars(mb_strtolower($club['name'])) ?>"
                                data-code="<?= htmlspecialchars(mb_strtolower($club['code'] ?? '')) ?>"
                                data-teacher="<?= htmlspecialchars(mb_strtolower($club['teacher_name'] ?? '')) ?>"
                                data-location="<?= htmlspecialchars(mb_strtolower($club['location'] ?? '')) ?>"
                                data-category="<?= htmlspecialchars($club['category'] ?? '') ?>"
                                data-levels="<?= htmlspecialchars(implode(',', $levelsArr)) ?>">
                                <td class="py-3.5 px-4 font-mono font-bold text-gray-500 whitespace-nowrap">
                                    <?= htmlspecialchars($club['code'] ?? '-') ?>
                                </td>
                                <td class="py-3.5 px-4">
                                    <div class="font-bold text-gray-900 text-sm"><?= htmlspecialchars($club['name']) ?></div>
                                    <?php if (!empty($club['description'])): ?>
                                        <div class="text-[11px] text-gray-400 line-clamp-1"><?= htmlspecialchars($club['description']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-lg text-[11px] font-bold border <?= $catMeta['badge_bg'] ?>">
                                        <i class="fas <?= $catMeta['icon'] ?>"></i>
                                        <?= htmlspecialchars($club['category'] ?? 'ทั่วไป') ?>
                                    </span>
                                </td>
                                <td class="py-3.5 px-4">
                                    <div class="font-bold text-gray-800"><?= htmlspecialchars($club['teacher_name'] ?? '-') ?></div>
                                    <?php if (!empty($club['co_teacher_name'])): ?>
                                        <div class="text-[11px] text-gray-500">ร่วม: <?= htmlspecialchars($club['co_teacher_name']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="py-3.5 px-4">
                                    <?php if (in_array('all', $levelsArr) || empty($levelsArr)): ?>
                                        <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-slate-100 text-slate-700">ทุกชั้น (ป.1 - ป.6)</span>
                                    <?php else: ?>
                                        <div class="flex flex-wrap gap-1">
                                            <?php foreach ($levelsArr as $lvl): ?>
                                                <span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-100"><?= htmlspecialchars($lvl) ?></span>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="py-3.5 px-4 whitespace-nowrap text-gray-600">
                                    <div><i class="fas fa-location-dot text-gray-400 mr-1 text-[11px]"></i><?= htmlspecialchars($club['location'] ?? '-') ?></div>
                                    <div class="text-[11px] text-gray-400"><i class="fas fa-clock text-gray-400 mr-1 text-[10px]"></i><?= htmlspecialchars($club['meeting_day_time'] ?? '-') ?></div>
                                </td>
                                <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                    <div class="font-bold <?= $isFull ? 'text-rose-600' : 'text-gray-900' ?>">
                                        <?= $enrolled ?> / <?= $cap ?>
                                    </div>
                                    <div class="w-16 bg-gray-100 rounded-full h-1.5 mx-auto mt-1 overflow-hidden">
                                        <div class="<?= $isFull ? 'bg-rose-500' : 'bg-emerald-500' ?> h-1.5 rounded-full" style="width: <?= min(100, $pct) ?>%"></div>
                                    </div>
                                </td>
                                <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <a href="<?= BASE_URL ?>/club/members?id=<?= $cid ?>" class="py-1 px-2.5 rounded-lg bg-primary/10 text-primary hover:bg-primary hover:text-white font-bold text-xs transition-all flex items-center gap-1">
                                            <i class="fas fa-users"></i> สมาชิก
                                        </a>
                                        <button type="button" onclick="openEditClubModal('<?= $cid ?>')" class="p-1.5 rounded-lg text-gray-500 hover:text-indigo-600 hover:bg-indigo-50 transition-all" title="แก้ไข">
                                            <i class="fas fa-pen"></i>
                                        </button>
                                        <button type="button" onclick="confirmDeleteClub('<?= $cid ?>', '<?= htmlspecialchars(addslashes($club['name'])) ?>')" class="p-1.5 rounded-lg text-gray-500 hover:text-rose-600 hover:bg-rose-50 transition-all" title="ลบ">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

    <?php endif; ?>
</div>

<!-- ========================================== -->
<!-- MODAL: เพิ่ม / แก้ไข ชุมนุม (Add/Edit Club) -->
<!-- ========================================== -->
<div id="clubModal" class="fixed inset-0 z-50 hidden overflow-y-auto bg-slate-900/60 backdrop-blur-sm transition-opacity duration-300 flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-2xl w-full shadow-2xl border border-gray-100 overflow-hidden transform transition-all duration-300 scale-95 opacity-0" id="clubModalContent">
        <!-- Modal Header -->
        <div class="px-6 py-5 bg-gradient-to-r from-slate-900 via-indigo-950 to-primary text-white flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-white/10 flex items-center justify-center text-white text-lg border border-white/10" id="clubModalIcon">
                    <i class="fas fa-users-rectangle"></i>
                </div>
                <div>
                    <h3 class="text-lg font-black text-white tracking-tight" id="clubModalTitle">สร้างชุมนุมใหม่</h3>
                    <p class="text-xs text-indigo-200" id="clubModalSubtitle">กำหนดครูที่ปรึกษา ความจุ และระดับชั้นที่เปิดรับ</p>
                </div>
            </div>
            <button type="button" onclick="closeClubModal()" class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center text-sm transition-colors">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <!-- Modal Body Form -->
        <form id="clubForm" onsubmit="saveClub(event)" class="p-6 space-y-4 max-h-[80vh] overflow-y-auto">
            <input type="hidden" name="club_id" id="club_id" value="">
            <input type="hidden" name="academic_year" id="form_academic_year" value="<?= htmlspecialchars($selectedYear === 'all' ? ($currentTerm['year'] ?? '2569') : $selectedYear) ?>">
            <input type="hidden" name="semester" id="form_semester" value="<?= htmlspecialchars($selectedSemester) ?>">

            <!-- Grid 1: ชื่อชุมนุม & รหัส -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="md:col-span-2 space-y-1">
                    <label class="text-xs font-bold text-gray-700 flex items-center gap-1">
                        ชื่อชุมนุม / ชมรม <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" name="name" id="club_name" required placeholder="เช่น ชุมนุมโรบอทและปัญญาประดิษฐ์, ชุมนุมฟุตบอล" class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm font-medium focus:bg-white focus:border-primary focus:ring-2 focus:ring-primary/20 outline-none transition-all">
                </div>

                <div class="space-y-1">
                    <label class="text-xs font-bold text-gray-700">รหัสชุมนุม</label>
                    <input type="text" name="code" id="club_code" placeholder="เช่น ACT-01 (ว่างจะสุ่มให้อัตโนมัติ)" class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm font-mono focus:bg-white focus:border-primary focus:ring-2 focus:ring-primary/20 outline-none transition-all">
                </div>
            </div>

            <!-- Grid 2: หมวดหมู่ชุมนุม & ความจุ -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="space-y-1">
                    <label class="text-xs font-bold text-gray-700 flex items-center gap-1">
                        หมวดหมู่กิจกรรม <span class="text-rose-500">*</span>
                    </label>
                    <select name="category" id="club_category" required class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm font-medium focus:bg-white focus:border-primary focus:ring-2 focus:ring-primary/20 outline-none transition-all">
                        <?php foreach ($categories as $catName => $catMeta): ?>
                            <option value="<?= htmlspecialchars($catName) ?>"><?= htmlspecialchars($catName) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="space-y-1">
                    <label class="text-xs font-bold text-gray-700 flex items-center gap-1">
                        ความจุสมาชิก (คน) <span class="text-rose-500">*</span>
                    </label>
                    <input type="number" name="capacity" id="club_capacity" required min="1" max="500" value="30" class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm font-medium focus:bg-white focus:border-primary focus:ring-2 focus:ring-primary/20 outline-none transition-all">
                </div>
            </div>

            <!-- Grid 3: ครูที่ปรึกษา & ครูร่วม -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="space-y-1">
                    <label class="text-xs font-bold text-gray-700 flex items-center gap-1">
                        ครูที่ปรึกษา (ผู้รับผิดชอบหลัก) <span class="text-rose-500">*</span>
                    </label>
                    <div class="space-y-1.5">
                        <select id="teacher_select" onchange="onTeacherSelectChange(this)" class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-medium focus:bg-white focus:border-primary focus:ring-2 focus:ring-primary/20 outline-none">
                            <option value="">-- เลือกจากบุคลากรในระบบ --</option>
                            <?php foreach ($teachers as $t): ?>
                                <option value="<?= htmlspecialchars($t['id']) ?>" data-name="<?= htmlspecialchars($t['name']) ?>">
                                    <?= htmlspecialchars($t['name']) ?> (<?= htmlspecialchars($t['role']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <input type="text" name="teacher_name" id="club_teacher_name" required placeholder="หรือพิมพ์ชื่อ-นามสกุล ครูผู้สอน" class="w-full px-3.5 py-2 bg-gray-50 border border-gray-200 rounded-xl text-sm font-medium focus:bg-white focus:border-primary focus:ring-2 focus:ring-primary/20 outline-none transition-all">
                        <input type="hidden" name="teacher_id" id="club_teacher_id" value="">
                    </div>
                </div>

                <div class="space-y-1">
                    <label class="text-xs font-bold text-gray-700">ครูที่ปรึกษาร่วม (ถ้ามี)</label>
                    <input type="text" name="co_teacher_name" id="club_co_teacher_name" placeholder="ชื่อ-นามสกุล ครูที่ปรึกษาร่วม" class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm font-medium focus:bg-white focus:border-primary focus:ring-2 focus:ring-primary/20 outline-none transition-all">
                </div>
            </div>

            <!-- Grid 4: วัน/เวลา และ สถานที่ -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="space-y-1">
                    <label class="text-xs font-bold text-gray-700">วัน / เวลาเรียน</label>
                    <input type="text" name="meeting_day_time" id="club_meeting_day_time" value="วันพุธ คาบที่ 7 (14:30 - 15:30)" placeholder="เช่น วันพุธ คาบที่ 7" class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm font-medium focus:bg-white focus:border-primary focus:ring-2 focus:ring-primary/20 outline-none transition-all">
                </div>

                <div class="space-y-1">
                    <label class="text-xs font-bold text-gray-700">สถานที่เรียน / ห้องกิจกรรม</label>
                    <input type="text" name="location" id="club_location" value="ห้องเรียน" placeholder="เช่น ห้องคอมพิวเตอร์ 1, สนามกีฬา, ห้องดนตรี" class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm font-medium focus:bg-white focus:border-primary focus:ring-2 focus:ring-primary/20 outline-none transition-all">
                </div>
            </div>

            <!-- ระดับชั้นที่เปิดรับ (Target Levels Multi-select) -->
            <div class="space-y-1.5 bg-gray-50/80 p-3.5 rounded-2xl border border-gray-200/80">
                <div class="flex items-center justify-between">
                    <label class="text-xs font-bold text-gray-700">
                        ระดับชั้นที่เปิดรับสมาชิก
                    </label>
                    <div class="flex items-center gap-2">
                        <button type="button" onclick="selectAllLevels(true)" class="text-[11px] text-primary hover:underline font-bold">เลือกทุกชั้น</button>
                        <span class="text-gray-300">|</span>
                        <button type="button" onclick="selectAllLevels(false)" class="text-[11px] text-gray-500 hover:underline font-bold">ล้างทั้งหมด</button>
                    </div>
                </div>

                <div class="grid grid-cols-3 sm:grid-cols-6 gap-2 pt-1" id="levelCheckboxesContainer">
                    <?php foreach ($levels as $lvl): ?>
                        <label class="flex items-center gap-2 p-2 bg-white rounded-xl border border-gray-200 hover:border-primary/50 cursor-pointer text-xs font-medium transition-all select-none">
                            <input type="checkbox" name="target_levels[]" value="<?= htmlspecialchars($lvl) ?>" class="target-level-cb text-primary rounded focus:ring-primary/20 border-gray-300">
                            <span><?= htmlspecialchars($lvl) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- รายละเอียด / วัตถุประสงค์ -->
            <div class="space-y-1">
                <label class="text-xs font-bold text-gray-700">รายละเอียด / จุดประสงค์ชุมนุม</label>
                <textarea name="description" id="club_description" rows="2" placeholder="อธิบายกิจกรรมสังเขป หรือทักษะที่ผู้เรียนจะได้รับ..." class="w-full px-3.5 py-2 bg-gray-50 border border-gray-200 rounded-xl text-sm font-medium focus:bg-white focus:border-primary focus:ring-2 focus:ring-primary/20 outline-none transition-all"></textarea>
            </div>

            <!-- Modal Footer Buttons -->
            <div class="pt-3 border-t border-gray-100 flex items-center justify-end gap-2.5">
                <button type="button" onclick="closeClubModal()" class="py-2.5 px-5 rounded-xl border border-gray-200 bg-white text-gray-700 hover:bg-gray-50 font-bold text-sm transition-all">
                    ยกเลิก
                </button>
                <button type="submit" id="submitClubBtn" class="py-2.5 px-6 rounded-xl bg-gradient-to-r from-primary to-indigo-600 text-white font-bold text-sm shadow-md shadow-primary/20 hover:shadow-lg hover:shadow-primary/30 transition-all flex items-center gap-2">
                    <i class="fas fa-save"></i> บันทึกข้อมูล
                </button>
            </div>
        </form>
    </div>
</div>

<script>
const BASE_URL = '<?= BASE_URL ?>';
let currentActiveCategory = '<?= htmlspecialchars($selectedCategory) ?>';

/**
 * สลับมุมมอง การ์ด / ตาราง
 */
function switchView(mode) {
    const gridEl = document.getElementById('clubGridView');
    const tableEl = document.getElementById('clubTableView');
    const btnGrid = document.getElementById('viewBtnGrid');
    const btnTable = document.getElementById('viewBtnTable');

    if (!gridEl || !tableEl) return;

    if (mode === 'grid') {
        gridEl.classList.remove('hidden');
        tableEl.classList.add('hidden');
        btnGrid.className = 'py-1.5 px-3 rounded-lg text-xs font-bold transition-all bg-white text-gray-900 shadow-sm';
        btnTable.className = 'py-1.5 px-3 rounded-lg text-xs font-bold transition-all text-gray-500 hover:text-gray-900';
    } else {
        gridEl.classList.add('hidden');
        tableEl.classList.remove('hidden');
        btnTable.className = 'py-1.5 px-3 rounded-lg text-xs font-bold transition-all bg-white text-gray-900 shadow-sm';
        btnGrid.className = 'py-1.5 px-3 rounded-lg text-xs font-bold transition-all text-gray-500 hover:text-gray-900';
    }
}

/**
 * ค้นหาแบบเรียลไทม์ฝั่ง Client
 */
function filterClubsLocally() {
    const q = (document.getElementById('clubSearchInput')?.value || '').toLowerCase().trim();
    const cards = document.querySelectorAll('.club-card');
    const rows = document.querySelectorAll('.club-row');

    cards.forEach(card => {
        const name = card.getAttribute('data-name') || '';
        const code = card.getAttribute('data-code') || '';
        const teacher = card.getAttribute('data-teacher') || '';
        const loc = card.getAttribute('data-location') || '';
        const cat = card.getAttribute('data-category') || '';

        const matchCat = (currentActiveCategory === 'all' || cat === currentActiveCategory);
        const matchQ = (name.includes(q) || code.includes(q) || teacher.includes(q) || loc.includes(q));

        if (matchCat && matchQ) {
            card.style.display = '';
        } else {
            card.style.display = 'none';
        }
    });

    rows.forEach(row => {
        const name = row.getAttribute('data-name') || '';
        const code = row.getAttribute('data-code') || '';
        const teacher = row.getAttribute('data-teacher') || '';
        const loc = row.getAttribute('data-location') || '';
        const cat = row.getAttribute('data-category') || '';

        const matchCat = (currentActiveCategory === 'all' || cat === currentActiveCategory);
        const matchQ = (name.includes(q) || code.includes(q) || teacher.includes(q) || loc.includes(q));

        if (matchCat && matchQ) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
}

/**
 * กรองตามหมวดหมู่
 */
function filterByCategory(cat) {
    currentActiveCategory = cat;
    document.querySelectorAll('.cat-pill').forEach(btn => {
        if (btn.getAttribute('data-cat') === cat) {
            btn.className = 'cat-pill px-3 py-1.5 rounded-xl border transition-all whitespace-nowrap flex items-center gap-1.5 bg-primary text-white border-primary shadow-sm';
        } else {
            btn.className = 'cat-pill px-3 py-1.5 rounded-xl border transition-all whitespace-nowrap flex items-center gap-1.5 bg-gray-50 text-gray-600 border-gray-200 hover:bg-gray-100';
        }
    });
    filterClubsLocally();
}

/**
 * กรองระดับชั้น
 */
function onLevelFilterChange(lvl) {
    const url = new URL(window.location.href);
    if (lvl === 'all') {
        url.searchParams.delete('level');
    } else {
        url.searchParams.set('level', lvl);
    }
    window.location.href = url.toString();
}

/**
 * เลือกครูจาก Dropdown ใส่ใน text input
 */
function onTeacherSelectChange(sel) {
    const opt = sel.options[sel.selectedIndex];
    const name = opt.getAttribute('data-name') || '';
    const id = sel.value;
    if (name) {
        document.getElementById('club_teacher_name').value = name;
        document.getElementById('club_teacher_id').value = id;
    }
}

/**
 * เลือกทุกระดับชั้น
 */
function selectAllLevels(check) {
    document.querySelectorAll('.target-level-cb').forEach(cb => {
        cb.checked = check;
    });
}

/**
 * เปิด Modal สร้างชุมนุมใหม่
 */
function openAddClubModal() {
    document.getElementById('clubForm').reset();
    document.getElementById('club_id').value = '';
    document.getElementById('clubModalTitle').innerText = 'สร้างชุมนุมใหม่';
    document.getElementById('clubModalSubtitle').innerText = 'กำหนดครูที่ปรึกษา ความจุ และระดับชั้นที่เปิดรับ';
    document.getElementById('club_teacher_id').value = '';
    selectAllLevels(true);

    const modal = document.getElementById('clubModal');
    const content = document.getElementById('clubModalContent');
    modal.classList.remove('hidden');
    setTimeout(() => {
        content.classList.remove('scale-95', 'opacity-0');
        content.classList.add('scale-100', 'opacity-100');
    }, 10);
}

/**
 * เปิด Modal แก้ไขชุมนุม
 */
async function openEditClubModal(id) {
    try {
        const res = await fetch(`${BASE_URL}/club/get?id=${encodeURIComponent(id)}`);
        const data = await res.json();

        if (!data.success || !data.club) {
            Swal.fire({
                icon: 'error',
                title: 'ผิดพลาด',
                text: data.message || 'ไม่สามารถโหลดข้อมูลชุมนุมได้'
            });
            return;
        }

        const club = data.club;
        document.getElementById('club_id').value = id;
        document.getElementById('club_name').value = club.name || '';
        document.getElementById('club_code').value = club.code || '';
        document.getElementById('club_category').value = club.category || '';
        document.getElementById('club_capacity').value = club.capacity || 30;
        document.getElementById('club_teacher_name').value = club.teacher_name || '';
        document.getElementById('club_teacher_id').value = club.teacher_id || '';
        document.getElementById('club_co_teacher_name').value = club.co_teacher_name || '';
        document.getElementById('club_meeting_day_time').value = club.meeting_day_time || '';
        document.getElementById('club_location').value = club.location || '';
        document.getElementById('club_description').value = club.description || '';

        // เช็ค levels
        const targetLevels = club.target_levels || ['all'];
        if (targetLevels.includes('all')) {
            selectAllLevels(true);
        } else {
            document.querySelectorAll('.target-level-cb').forEach(cb => {
                cb.checked = targetLevels.includes(cb.value);
            });
        }

        document.getElementById('clubModalTitle').innerText = 'แก้ไขข้อมูลชุมนุม';
        document.getElementById('clubModalSubtitle').innerText = `รหัส ${club.code || '-'} (${club.name})`;

        const modal = document.getElementById('clubModal');
        const content = document.getElementById('clubModalContent');
        modal.classList.remove('hidden');
        setTimeout(() => {
            content.classList.remove('scale-95', 'opacity-0');
            content.classList.add('scale-100', 'opacity-100');
        }, 10);
    } catch (e) {
        Swal.fire({
            icon: 'error',
            title: 'เกิดข้อผิดพลาด',
            text: 'ไม่สามารถติดต่อเซิร์ฟเวอร์ได้'
        });
    }
}

/**
 * ปิด Modal
 */
function closeClubModal() {
    const modal = document.getElementById('clubModal');
    const content = document.getElementById('clubModalContent');
    content.classList.remove('scale-100', 'opacity-100');
    content.classList.add('scale-95', 'opacity-0');
    setTimeout(() => {
        modal.classList.add('hidden');
    }, 200);
}

/**
 * บันทึกข้อมูลชุมนุม (สร้าง หรือ แก้ไข)
 */
async function saveClub(e) {
    e.preventDefault();
    const btn = document.getElementById('submitClubBtn');
    const origHtml = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> กำลังบันทึก...';

    const form = document.getElementById('clubForm');
    const formData = new FormData(form);
    const clubId = document.getElementById('club_id').value;
    const endpoint = clubId ? `${BASE_URL}/club/update` : `${BASE_URL}/club/store`;

    try {
        const res = await fetch(endpoint, {
            method: 'POST',
            body: formData
        });
        const data = await res.json();

        if (data.success) {
            Swal.fire({
                icon: 'success',
                title: 'สำเร็จ',
                text: data.message || 'บันทึกข้อมูลชุมนุมเรียบร้อยแล้ว',
                timer: 1500,
                showConfirmButton: false
            }).then(() => {
                window.location.reload();
            });
        } else {
            Swal.fire({
                icon: 'error',
                title: 'ไม่สำเร็จ',
                text: data.message || 'เกิดข้อผิดพลาดในการบันทึก'
            });
            btn.disabled = false;
            btn.innerHTML = origHtml;
        }
    } catch (err) {
        Swal.fire({
            icon: 'error',
            title: 'ผิดพลาด',
            text: 'เกิดข้อผิดพลาดทางเทคนิคในการเชื่อมต่อ'
        });
        btn.disabled = false;
        btn.innerHTML = origHtml;
    }
}

/**
 * ลบชุมนุม
 */
function confirmDeleteClub(id, name) {
    Swal.fire({
        title: 'ยืนยันการลบชุมนุม?',
        html: `คุณกำลังจะลบ <b>"${name}"</b><br><span class="text-xs text-rose-500">รายชื่อนักเรียนที่สังกัดในชุมนุมนี้จะถูกนำออกทั้งหมด</span>`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#ef4444',
        cancelButtonColor: '#6b7280',
        confirmButtonText: 'ลบชุมนุม',
        cancelButtonText: 'ยกเลิก'
    }).then(async (result) => {
        if (result.isConfirmed) {
            try {
                const formData = new FormData();
                formData.append('id', id);

                const res = await fetch(`${BASE_URL}/club/delete`, {
                    method: 'POST',
                    body: formData
                });
                const data = await res.json();

                if (data.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'ลบสำเร็จ',
                        text: data.message || 'ลบข้อมูลชุมนุมเรียบร้อยแล้ว',
                        timer: 1200,
                        showConfirmButton: false
                    }).then(() => {
                        window.location.reload();
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'ไม่สามารถลบได้',
                        text: data.message || 'เกิดข้อผิดพลาด'
                    });
                }
            } catch (e) {
                Swal.fire({
                    icon: 'error',
                    title: 'ผิดพลาด',
                    text: 'ไม่สามารถติดต่อเซิร์ฟเวอร์ได้'
                });
            }
        }
    });
}

/**
 * โหลดชุมนุมตัวอย่างมาตรฐาน
 */
function confirmSeedDemoClubs() {
    const year = document.getElementById('filter_year')?.value || '2569';
    const semester = document.getElementById('filter_semester')?.value || 'all';

    Swal.fire({
        title: 'โหลดชุมนุมตัวอย่างมาตรฐาน?',
        html: `ระบบจะสร้างชุมนุมมาตรฐาน 6 ชุมนุม (วิทยาการหุ่นยนต์, ฟุตบอล, ศิลปะสร้างสรรค์, ภาษาอังกฤษเพื่อการสื่อสาร, จิตอาสา, ทำอาหาร) สำหรับปีการศึกษา <b>${year === 'all' ? '2569' : year}</b>`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#4f46e5',
        cancelButtonColor: '#6b7280',
        confirmButtonText: 'นำเข้าชุมนุมตัวอย่าง',
        cancelButtonText: 'ยกเลิก'
    }).then(async (result) => {
        if (result.isConfirmed) {
            Swal.fire({
                title: 'กำลังนำเข้าข้อมูล...',
                allowOutsideClick: false,
                didOpen: () => { Swal.showLoading(); }
            });

            try {
                const formData = new FormData();
                formData.append('academic_year', year === 'all' ? '2569' : year);
                formData.append('semester', semester);

                const res = await fetch(`${BASE_URL}/club/seed-demo`, {
                    method: 'POST',
                    body: formData
                });
                const data = await res.json();

                if (data.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'นำเข้าสำเร็จ',
                        text: data.message,
                        timer: 1500,
                        showConfirmButton: false
                    }).then(() => {
                        window.location.reload();
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'ผิดพลาด',
                        text: data.message || 'เกิดข้อผิดพลาดในการโหลดตัวอย่าง'
                    });
                }
            } catch (e) {
                Swal.fire({
                    icon: 'error',
                    title: 'เกิดข้อผิดพลาด',
                    text: 'ไม่สามารถติดต่อเซิร์ฟเวอร์ได้'
                });
            }
        }
    });
}
</script>
