<?php
/**
 * EduSync - View: สมาชิกกิจกรรมชุมนุม/ชมรม (Club Members & Enrollment)
 * หน้าจัดการรายชื่อนักเรียนที่สังกัดในแต่ละชุมนุม
 * มีระบบนำนักเรียนเข้าชุมนุมแบบกลุ่ม (Bulk Import by Classroom) และตรวจสอบการซ้ำซ้อน
 */

$user = \App\Middleware\Auth::user();
$cid = (string) ($club['_id'] ?? '');
$cap = (int) ($club['capacity'] ?? 30);
$enrolled = count($members);
$availableSeats = max(0, $cap - $enrolled);
$pct = $cap > 0 ? round(($enrolled / $cap) * 100) : 0;
$isFull = ($availableSeats <= 0);

$catMeta = $categories[$club['category'] ?? ''] ?? ['icon' => 'fa-shapes', 'color' => 'indigo', 'badge_bg' => 'bg-indigo-50 text-indigo-700 border-indigo-200'];

// คำนวณสรุปตามระดับชั้นของสมาชิกปัจจุบัน
$levelCounts = [];
foreach ($members as $m) {
    $lvl = $m['level'] ?? 'ไม่ระบุ';
    $room = $m['room'] ?? '';
    $key = !empty($room) ? "{$lvl}/{$room}" : $lvl;
    $levelCounts[$key] = ($levelCounts[$key] ?? 0) + 1;
}
ksort($levelCounts);
?>

<div class="w-full animate-fade-in space-y-6 pb-12 print:hidden">
    <!-- Breadcrumb & Back -->
    <div class="flex items-center justify-between">
        <a href="<?= BASE_URL ?>/club?year=<?= htmlspecialchars($club['academic_year'] ?? '2569') ?>&semester=<?= htmlspecialchars($club['semester'] ?? 'all') ?>" class="inline-flex items-center gap-2 text-sm font-bold text-gray-500 hover:text-primary transition-colors">
            <i class="fas fa-arrow-left text-xs"></i>
            <span>กลับหน้ารายการชุมนุม/ชมรม</span>
        </a>

        <div class="flex items-center gap-2">
            <button type="button" onclick="window.print()" class="py-2 px-3.5 rounded-xl border border-gray-200 bg-white text-gray-700 hover:bg-gray-50 font-bold text-xs transition-all shadow-sm flex items-center gap-1.5">
                <i class="fas fa-print text-gray-500"></i> พิมพ์ใบรายชื่อ / บันทึกกิจกรรม
            </button>
            <button type="button" onclick="openAddStudentsModal()" class="py-2 px-4 rounded-xl bg-gradient-to-r from-primary to-indigo-600 text-white font-bold text-xs shadow-md shadow-primary/20 hover:shadow-lg transition-all flex items-center gap-1.5 <?= $isFull ? 'opacity-50 cursor-not-allowed' : '' ?>" <?= $isFull ? 'disabled' : '' ?>>
                <i class="fas fa-user-plus"></i> นำนักเรียนเข้าชุมนุม
            </button>
        </div>
    </div>

    <!-- Club Detail Banner Card -->
    <div class="bg-white rounded-3xl p-6 border border-gray-100 shadow-[0_4px_20px_rgb(0,0,0,0.03)] relative overflow-hidden">
        <!-- Top Gradient Accent -->
        <div class="absolute top-0 left-0 right-0 h-2 bg-gradient-to-r from-primary via-indigo-600 to-purple-600"></div>

        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-6 pt-2">
            <!-- Left Info -->
            <div class="space-y-3 flex-1">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-xl text-xs font-bold border <?= $catMeta['badge_bg'] ?>">
                        <i class="fas <?= $catMeta['icon'] ?>"></i>
                        <?= htmlspecialchars($club['category'] ?? 'ทั่วไป') ?>
                    </span>
                    <span class="px-2.5 py-1 rounded-xl text-xs font-mono font-bold bg-gray-100 text-gray-700 border border-gray-200">
                        <?= htmlspecialchars($club['code'] ?? '-') ?>
                    </span>
                    <span class="px-2.5 py-1 rounded-xl text-xs font-bold bg-slate-100 text-slate-700">
                        <i class="far fa-calendar-alt mr-1"></i>ปีการศึกษา <?= htmlspecialchars($club['academic_year'] ?? '2569') ?>
                        <?= ($club['semester'] ?? 'all') === 'all' ? '(ทั้งเทอม 1-2)' : 'เทอม ' . htmlspecialchars($club['semester']) ?>
                    </span>
                    <?php if ($isFull): ?>
                        <span class="inline-flex items-center px-2.5 py-1 rounded-xl text-xs font-bold bg-rose-50 text-rose-600 border border-rose-200">
                            <i class="fas fa-lock mr-1 text-[10px]"></i>สมาชิกเต็มจำนวนแล้ว
                        </span>
                    <?php else: ?>
                        <span class="inline-flex items-center px-2.5 py-1 rounded-xl text-xs font-bold bg-emerald-50 text-emerald-600 border border-emerald-200">
                            <i class="fas fa-check-circle mr-1 text-[10px]"></i>เปิดรับสมาชิกได้อีก <?= $availableSeats ?> คน
                        </span>
                    <?php endif; ?>
                </div>

                <div>
                    <h1 class="text-2xl sm:text-3xl font-black text-gray-900 tracking-tight">
                        <?= htmlspecialchars($club['name']) ?>
                    </h1>
                    <?php if (!empty($club['description'])): ?>
                        <p class="text-sm text-gray-500 mt-1 max-w-3xl font-medium">
                            <?= htmlspecialchars($club['description']) ?>
                        </p>
                    <?php endif; ?>
                </div>

                <!-- Meta Details -->
                <div class="flex flex-wrap items-center gap-y-2 gap-x-6 text-xs text-gray-600 pt-1">
                    <div class="flex items-center gap-2">
                        <div class="w-6 h-6 rounded-full bg-primary/10 text-primary flex items-center justify-center font-bold text-[10px]">
                            <i class="fas fa-chalkboard-user"></i>
                        </div>
                        <div>
                            <span class="text-gray-400">ครูที่ปรึกษา:</span>
                            <span class="font-bold text-gray-800 ml-1"><?= htmlspecialchars($club['teacher_name'] ?? 'ไม่ระบุ') ?></span>
                            <?php if (!empty($club['co_teacher_name'])): ?>
                                <span class="text-gray-500 ml-1">(ร่วม: <?= htmlspecialchars($club['co_teacher_name']) ?>)</span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="flex items-center gap-1.5">
                        <i class="fas fa-location-dot text-gray-400"></i>
                        <span class="text-gray-400">สถานที่:</span>
                        <span class="font-bold text-gray-800"><?= htmlspecialchars($club['location'] ?? 'ห้องเรียน') ?></span>
                    </div>

                    <div class="flex items-center gap-1.5">
                        <i class="fas fa-clock text-gray-400"></i>
                        <span class="text-gray-400">วัน/เวลา:</span>
                        <span class="font-bold text-gray-800"><?= htmlspecialchars($club['meeting_day_time'] ?? 'ตามตาราง') ?></span>
                    </div>
                </div>
            </div>

            <!-- Right Capacity Box -->
            <div class="bg-gray-50 rounded-2xl p-5 border border-gray-100 flex flex-col justify-center min-w-[240px] space-y-3">
                <div class="flex items-center justify-between text-xs font-bold">
                    <span class="text-gray-500 uppercase tracking-wider">ความจุสมาชิก</span>
                    <span class="<?= $isFull ? 'text-rose-600' : 'text-gray-900' ?>">
                        <?= $enrolled ?> / <?= $cap ?> คน
                    </span>
                </div>

                <div class="w-full bg-gray-200 rounded-full h-2.5 overflow-hidden">
                    <?php 
                    $barCol = 'bg-emerald-500';
                    if ($pct >= 100) $barCol = 'bg-rose-500';
                    elseif ($pct >= 75) $barCol = 'bg-amber-500';
                    ?>
                    <div class="<?= $barCol ?> h-2.5 rounded-full transition-all duration-500" style="width: <?= min(100, $pct) ?>%"></div>
                </div>

                <div class="flex items-center justify-between text-[11px] text-gray-500 font-medium">
                    <span>สังกัดแล้ว: <b><?= $enrolled ?> คน</b></span>
                    <span>ที่นั่งว่าง: <b class="<?= $isFull ? 'text-rose-600' : 'text-emerald-600' ?>"><?= $availableSeats ?> ที่นั่ง</b></span>
                </div>
            </div>
        </div>
    </div>

    <!-- Enrolled Students Table Card -->
    <div class="bg-white rounded-3xl border border-gray-100 shadow-[0_4px_20px_rgb(0,0,0,0.03)] overflow-hidden">
        <!-- Table Toolbar -->
        <div class="p-5 border-b border-gray-100 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="flex flex-wrap items-center gap-3">
                <div class="flex items-center gap-2">
                    <h2 class="text-lg font-black text-gray-900">รายชื่อนักเรียนสมาชิกชุมนุม</h2>
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-primary/10 text-primary">
                        <?= $enrolled ?> คน
                    </span>
                </div>

                <!-- Breakdown by Classroom Pills -->
                <?php if (!empty($levelCounts)): ?>
                    <div class="flex items-center gap-1.5 flex-wrap">
                        <?php foreach ($levelCounts as $roomLabel => $cnt): ?>
                            <span class="px-2 py-0.5 rounded-lg text-[11px] font-bold bg-gray-100 text-gray-700 border border-gray-200">
                                <?= htmlspecialchars($roomLabel) ?>: <span class="text-primary font-black"><?= $cnt ?></span>
                            </span>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Search in Enrolled Members -->
            <div class="flex items-center gap-3">
                <div class="relative w-full sm:w-64">
                    <i class="fas fa-search absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400 text-xs"></i>
                    <input type="text" id="memberSearchInput" onkeyup="filterMembersTable()" placeholder="ค้นหารหัส, ชื่อ, ระดับชั้น..." class="w-full pl-9 pr-3.5 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-medium text-gray-800 placeholder-gray-400 focus:bg-white focus:border-primary focus:ring-2 focus:ring-primary/10 outline-none transition-all">
                </div>

                <button type="button" onclick="openAddStudentsModal()" class="py-2 px-3.5 rounded-xl bg-primary text-white font-bold text-xs hover:bg-primary-dark transition-all flex items-center gap-1.5 shadow-sm shadow-primary/20 shrink-0 <?= $isFull ? 'opacity-50 cursor-not-allowed' : '' ?>" <?= $isFull ? 'disabled' : '' ?>>
                    <i class="fas fa-plus"></i> เพิ่มสมาชิก
                </button>
            </div>
        </div>

        <!-- Table / Empty State -->
        <?php if (empty($members)): ?>
            <div class="p-12 text-center space-y-4">
                <div class="w-16 h-16 bg-indigo-50 rounded-full flex items-center justify-center mx-auto text-primary text-2xl">
                    <i class="fas fa-user-plus"></i>
                </div>
                <div class="max-w-md mx-auto">
                    <h3 class="text-lg font-black text-gray-900">ยังไม่มีนักเรียนในชุมนุมนี้</h3>
                    <p class="text-xs text-gray-500 mt-1">
                        สามารถกดปุ่ม "นำนักเรียนเข้าชุมนุม" เพื่อเลือกห้องเรียนและนำรายชื่อนักเรียนเข้าชุมนุมได้ทันที
                    </p>
                </div>
                <button type="button" onclick="openAddStudentsModal()" class="py-2.5 px-5 rounded-xl bg-primary text-white hover:bg-primary-dark font-bold text-xs transition-all shadow-md shadow-primary/20 inline-flex items-center gap-2">
                    <i class="fas fa-user-plus"></i> นำนักเรียนเข้าชุมนุมตอนนี้
                </button>
            </div>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs" id="membersTable">
                    <thead>
                        <tr class="bg-gray-50/80 border-b border-gray-100 text-gray-500 font-bold uppercase tracking-wider">
                            <th class="py-3 px-4 w-12 text-center">ลำดับ</th>
                            <th class="py-3 px-4 w-28">รหัสประจำตัว</th>
                            <th class="py-3 px-4">ชื่อ - นามสกุล</th>
                            <th class="py-3 px-4 w-24">ระดับชั้น / ห้อง</th>
                            <th class="py-3 px-4 w-20 text-center">เพศ</th>
                            <th class="py-3 px-4 w-32">วันที่เข้าชุมนุม</th>
                            <th class="py-3 px-4 w-24 text-center">สถานะ</th>
                            <th class="py-3 px-4 w-20 text-right">นำออก</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 font-medium text-gray-800">
                        <?php 
                        $idx = 1;
                        foreach ($members as $m): 
                            $mid = (string) ($m['_id'] ?? '');
                            $enrolledDate = '-';
                            if (!empty($m['enrolled_date']) && $m['enrolled_date'] instanceof MongoDB\BSON\UTCDateTime) {
                                $dt = $m['enrolled_date']->toDateTime();
                                $dt->setTimezone(new DateTimeZone('Asia/Bangkok'));
                                $enrolledDate = $dt->format('d/m/Y');
                            }
                            $gender = $m['gender'] ?? '';
                        ?>
                            <tr class="hover:bg-indigo-50/30 transition-colors member-row"
                                data-code="<?= htmlspecialchars(mb_strtolower($m['student_code'] ?? '')) ?>"
                                data-name="<?= htmlspecialchars(mb_strtolower($m['student_name'] ?? '')) ?>"
                                data-class="<?= htmlspecialchars(mb_strtolower(($m['level'] ?? '') . '/' . ($m['room'] ?? ''))) ?>">
                                <td class="py-3.5 px-4 text-center font-bold text-gray-400">
                                    <?= $idx++ ?>
                                </td>
                                <td class="py-3.5 px-4 font-mono font-bold text-gray-700">
                                    <?= htmlspecialchars($m['student_code'] ?? '-') ?>
                                </td>
                                <td class="py-3.5 px-4">
                                    <div class="font-bold text-gray-900 text-sm flex items-center gap-2">
                                        <?= htmlspecialchars($m['student_name'] ?? '-') ?>
                                    </div>
                                </td>
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <span class="px-2 py-0.5 rounded-md text-[11px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-100">
                                        <?= htmlspecialchars($m['level'] ?? '-') ?><?= !empty($m['room']) ? '/' . htmlspecialchars($m['room']) : '' ?>
                                    </span>
                                </td>
                                <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                    <?php if ($gender === 'ชาย'): ?>
                                        <span class="inline-flex items-center gap-1 text-[11px] font-bold text-blue-600">
                                            <i class="fas fa-mars"></i> ชาย
                                        </span>
                                    <?php elseif ($gender === 'หญิง'): ?>
                                        <span class="inline-flex items-center gap-1 text-[11px] font-bold text-rose-500">
                                            <i class="fas fa-venus"></i> หญิง
                                        </span>
                                    <?php else: ?>
                                        <span class="text-gray-400">-</span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-3.5 px-4 text-gray-500 whitespace-nowrap">
                                    <i class="far fa-calendar-check mr-1 text-gray-400 text-[10px]"></i><?= $enrolledDate ?>
                                </td>
                                <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-600 border border-emerald-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 mr-1"></span> สมาชิกปกติ
                                    </span>
                                </td>
                                <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                    <button type="button" onclick="confirmRemoveMember('<?= $mid ?>', '<?= htmlspecialchars(addslashes($m['student_name'] ?? '')) ?>')" class="w-8 h-8 rounded-xl bg-gray-50 hover:bg-rose-50 text-gray-400 hover:text-rose-600 border border-gray-200 hover:border-rose-200 inline-flex items-center justify-center transition-all" title="นำนักเรียนออกจากชุมนุมนี้">
                                        <i class="fas fa-user-minus text-xs"></i>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- ============================================== -->
<!-- MODAL: นำนักเรียนเข้าชุมนุม (Add Students Modal) -->
<!-- ============================================== -->
<div id="addStudentsModal" class="fixed inset-0 z-50 hidden overflow-y-auto bg-slate-900/60 backdrop-blur-sm transition-opacity duration-300 flex items-center justify-center p-4 print:hidden">
    <div class="bg-white rounded-3xl max-w-3xl w-full shadow-2xl border border-gray-100 overflow-hidden transform transition-all duration-300 scale-95 opacity-0 flex flex-col max-h-[90vh]" id="addStudentsModalContent">
        <!-- Modal Header -->
        <div class="px-6 py-5 bg-gradient-to-r from-slate-900 via-indigo-950 to-primary text-white flex items-center justify-between shrink-0">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-white/10 flex items-center justify-center text-white text-lg border border-white/10">
                    <i class="fas fa-user-plus"></i>
                </div>
                <div>
                    <h3 class="text-lg font-black text-white tracking-tight">นำนักเรียนเข้าชุมนุม: <?= htmlspecialchars($club['name']) ?></h3>
                    <p class="text-xs text-indigo-200">เลือกห้องเรียน และทำเครื่องหมายหน้ารายชื่อนักเรียนที่ต้องการนำเข้า</p>
                </div>
            </div>
            <button type="button" onclick="closeAddStudentsModal()" class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center text-sm transition-colors">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <!-- Filter Bar: เลือกระดับชั้น และ ห้อง -->
        <div class="p-5 bg-gray-50 border-b border-gray-100 shrink-0 space-y-3">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex items-center gap-3 flex-1">
                    <div class="space-y-1">
                        <label class="text-[11px] font-bold text-gray-500 uppercase tracking-wider block">ระดับชั้น</label>
                        <select id="modal_filter_level" onchange="loadAvailableStudents()" class="py-2 px-3 bg-white border border-gray-200 rounded-xl text-xs font-bold text-gray-800 outline-none focus:border-primary focus:ring-2 focus:ring-primary/10">
                            <?php foreach ($levels as $lvl): ?>
                                <option value="<?= htmlspecialchars($lvl) ?>"><?= htmlspecialchars($lvl) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="space-y-1">
                        <label class="text-[11px] font-bold text-gray-500 uppercase tracking-wider block">ห้องเรียน</label>
                        <select id="modal_filter_room" onchange="loadAvailableStudents()" class="py-2 px-3 bg-white border border-gray-200 rounded-xl text-xs font-bold text-gray-800 outline-none focus:border-primary focus:ring-2 focus:ring-primary/10">
                            <option value="">ทุกห้อง</option>
                            <option value="1">ห้อง 1</option>
                            <option value="2">ห้อง 2</option>
                            <option value="3">ห้อง 3</option>
                        </select>
                    </div>

                    <button type="button" onclick="loadAvailableStudents()" class="mt-5 py-2 px-3 rounded-xl bg-gray-200 hover:bg-gray-300 text-gray-700 font-bold text-xs transition-all flex items-center gap-1" title="รีเฟรชรายชื่อ">
                        <i class="fas fa-sync-alt text-[10px]"></i> โหลดรายชื่อ
                    </button>
                </div>

                <!-- Capacity Info Card -->
                <div class="bg-white px-3.5 py-2 rounded-xl border border-gray-200 text-xs font-medium flex items-center gap-3">
                    <div>
                        <span class="text-gray-400 block text-[10px]">ความจุชุมนุม</span>
                        <span class="font-bold text-gray-800"><?= $enrolled ?> / <?= $cap ?></span>
                    </div>
                    <div class="h-6 w-px bg-gray-200"></div>
                    <div>
                        <span class="text-gray-400 block text-[10px]">ว่างคงเหลือ</span>
                        <span class="font-black text-emerald-600" id="modalRemainingCapacity"><?= $availableSeats ?> ที่นั่ง</span>
                    </div>
                </div>
            </div>

            <!-- Selection helper buttons -->
            <div class="flex items-center justify-between pt-1 text-xs">
                <div class="flex items-center gap-2">
                    <button type="button" onclick="toggleSelectAllAvailable(true)" class="py-1 px-2.5 rounded-lg bg-indigo-50 text-indigo-700 hover:bg-indigo-100 font-bold text-[11px] transition-all flex items-center gap-1">
                        <i class="fas fa-check-double"></i> เลือกที่ว่างทั้งหมด
                    </button>
                    <button type="button" onclick="toggleSelectAllAvailable(false)" class="py-1 px-2.5 rounded-lg bg-gray-100 text-gray-600 hover:bg-gray-200 font-bold text-[11px] transition-all">
                        ยกเลิกทั้งหมด
                    </button>
                </div>

                <div class="text-gray-500 font-bold text-xs">
                    เลือกแล้ว: <span id="selectedCountBadge" class="font-black text-primary text-sm">0</span> คน
                </div>
            </div>
        </div>

        <!-- Student List Container -->
        <div class="flex-1 overflow-y-auto p-5" id="studentsListModalBody">
            <div class="text-center py-12 text-gray-400">
                <i class="fas fa-spinner fa-spin text-2xl mb-2 text-primary"></i>
                <p class="text-xs">กำลังโหลดรายชื่อนักเรียน...</p>
            </div>
        </div>

        <!-- Modal Footer -->
        <div class="px-6 py-4 bg-gray-50 border-t border-gray-100 flex items-center justify-between shrink-0">
            <div class="text-xs text-gray-500">
                <span class="text-rose-500 font-bold">*</span> นักเรียน 1 คน สังกัดได้เพียง 1 ชุมนุมในแต่ละปีการศึกษา
            </div>

            <div class="flex items-center gap-2.5">
                <button type="button" onclick="closeAddStudentsModal()" class="py-2.5 px-4 rounded-xl border border-gray-200 bg-white text-gray-700 hover:bg-gray-50 font-bold text-xs transition-all">
                    ยกเลิก
                </button>
                <button type="button" onclick="submitAddMembers()" id="submitAddMembersBtn" class="py-2.5 px-5 rounded-xl bg-gradient-to-r from-primary to-indigo-600 text-white font-bold text-xs shadow-md shadow-primary/20 hover:shadow-lg transition-all flex items-center gap-1.5">
                    <i class="fas fa-check"></i> บันทึกนำนักเรียนเข้าชุมนุม
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ============================================== -->
<!-- PRINTABLE TEMPLATE (ซ่อนบนหน้าจอ แสดงตอนพิมพ์) -->
<!-- ============================================== -->
<div class="hidden print:block text-black p-8 font-['Sarabun'] space-y-4">
    <div class="text-center space-y-1">
        <h2 class="text-xl font-bold">แบบบันทึกการจัดกิจกรรมพัฒนาผู้เรียน (กิจกรรมชุมนุม / ชมรม)</h2>
        <p class="text-sm">โรงเรียนเทศบาล ๑ (สังกัดสำนักการศึกษา)</p>
        <p class="text-sm">
            ปีการศึกษา <?= htmlspecialchars($club['academic_year'] ?? '2569') ?> 
            <?= ($club['semester'] ?? 'all') === 'all' ? '(ตลอดปีการศึกษา)' : 'ภาคเรียนที่ ' . htmlspecialchars($club['semester']) ?>
        </p>
    </div>

    <div class="border border-black p-3 text-xs leading-relaxed grid grid-cols-2 gap-2 mt-4">
        <div><b>ชื่อชุมนุม / ชมรม:</b> <?= htmlspecialchars($club['name']) ?> (รหัส: <?= htmlspecialchars($club['code'] ?? '-') ?>)</div>
        <div><b>หมวดหมู่:</b> <?= htmlspecialchars($club['category'] ?? '-') ?></div>
        <div><b>ครูที่ปรึกษา:</b> <?= htmlspecialchars($club['teacher_name'] ?? '-') ?><?= !empty($club['co_teacher_name']) ? ' / ' . htmlspecialchars($club['co_teacher_name']) : '' ?></div>
        <div><b>วัน/เวลา และสถานที่:</b> <?= htmlspecialchars($club['meeting_day_time'] ?? '-') ?> ณ <?= htmlspecialchars($club['location'] ?? '-') ?></div>
        <div><b>จำนวนสมาชิกตามเกณฑ์:</b> รับได้ <?= $cap ?> คน / สังกัดจริง <?= $enrolled ?> คน</div>
        <div><b>ระดับชั้นที่เปิดรับ:</b> <?= is_array($club['target_levels'] ?? null) ? (in_array('all', $club['target_levels']) ? 'ทุกระดับชั้น (ป.1 - ป.6)' : implode(', ', $club['target_levels'])) : 'ทุกระดับชั้น' ?></div>
    </div>

    <!-- Attendance Checklist Table -->
    <table class="w-full border-collapse border border-black text-[11px] mt-4">
        <thead>
            <tr class="bg-gray-100 text-center font-bold">
                <th class="border border-black p-1 w-8">ที่</th>
                <th class="border border-black p-1 w-20">รหัส</th>
                <th class="border border-black p-1 text-left px-2">ชื่อ - สกุล</th>
                <th class="border border-black p-1 w-12">ชั้น/ห้อง</th>
                <!-- คอลัมน์สัปดาห์ 1 - 16 -->
                <?php for ($w = 1; $w <= 16; $w++): ?>
                    <th class="border border-black p-0.5 w-5 text-[9px]"><?= $w ?></th>
                <?php endfor; ?>
                <th class="border border-black p-1 w-12 text-[10px]">รวมเวลา</th>
                <th class="border border-black p-1 w-12 text-[10px]">ผลประเมิน</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            $pIdx = 1;
            foreach ($members as $m): 
            ?>
                <tr>
                    <td class="border border-black p-1 text-center"><?= $pIdx++ ?></td>
                    <td class="border border-black p-1 text-center font-mono"><?= htmlspecialchars($m['student_code'] ?? '') ?></td>
                    <td class="border border-black p-1 px-2"><?= htmlspecialchars($m['student_name'] ?? '') ?></td>
                    <td class="border border-black p-1 text-center"><?= htmlspecialchars($m['level'] ?? '') ?><?= !empty($m['room']) ? '/' . htmlspecialchars($m['room']) : '' ?></td>
                    <?php for ($w = 1; $w <= 16; $w++): ?>
                        <td class="border border-black p-0.5 text-center"></td>
                    <?php endfor; ?>
                    <td class="border border-black p-1 text-center"></td>
                    <td class="border border-black p-1 text-center text-[10px]">ผ่าน / ผ</td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <!-- Signature Signoff Footer -->
    <div class="grid grid-cols-2 gap-8 pt-8 text-xs text-center">
        <div class="space-y-6">
            <p>ลงชื่อ........................................................ ครูที่ปรึกษาชุมนุม<br>(<?= htmlspecialchars($club['teacher_name'] ?? '........................................................') ?>)<br>ตำแหน่ง ครู</p>
        </div>
        <div class="space-y-6">
            <p>ลงชื่อ........................................................ หัวหน้าฝ่ายวิชาการ<br>(........................................................)<br>ตำแหน่ง หัวหน้าฝ่ายวิชาการ</p>
        </div>
    </div>
</div>

<script>
const BASE_URL = '<?= BASE_URL ?>';
const CURRENT_CLUB_ID = '<?= $cid ?>';
const CLUB_ACADEMIC_YEAR = '<?= htmlspecialchars($club['academic_year'] ?? '2569') ?>';
let clubRemainingCapacity = <?= $availableSeats ?>;

/**
 * ค้นหาแบบเรียลไทม์ในตารางสมาชิกปัจจุบัน
 */
function filterMembersTable() {
    const q = (document.getElementById('memberSearchInput')?.value || '').toLowerCase().trim();
    const rows = document.querySelectorAll('.member-row');

    rows.forEach(row => {
        const code = row.getAttribute('data-code') || '';
        const name = row.getAttribute('data-name') || '';
        const cls = row.getAttribute('data-class') || '';

        if (code.includes(q) || name.includes(q) || cls.includes(q)) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
}

/**
 * เปิด Modal นำนักเรียนเข้าชุมนุม
 */
function openAddStudentsModal() {
    const modal = document.getElementById('addStudentsModal');
    const content = document.getElementById('addStudentsModalContent');

    modal.classList.remove('hidden');
    setTimeout(() => {
        content.classList.remove('scale-95', 'opacity-0');
        content.classList.add('scale-100', 'opacity-100');
    }, 10);

    loadAvailableStudents();
}

/**
 * ปิด Modal
 */
function closeAddStudentsModal() {
    const modal = document.getElementById('addStudentsModal');
    const content = document.getElementById('addStudentsModalContent');

    content.classList.remove('scale-100', 'opacity-100');
    content.classList.add('scale-95', 'opacity-0');
    setTimeout(() => {
        modal.classList.add('hidden');
    }, 200);
}

/**
 * โหลดรายชื่อนักเรียนในระดับชั้น/ห้อง พร้อมสถานะว่าสังกัดชุมนุมใดแล้วบ้าง
 */
async function loadAvailableStudents() {
    const level = document.getElementById('modal_filter_level')?.value || 'ป.1';
    const room = document.getElementById('modal_filter_room')?.value || '';
    const container = document.getElementById('studentsListModalBody');

    container.innerHTML = `
        <div class="text-center py-12 text-gray-400">
            <i class="fas fa-spinner fa-spin text-2xl mb-2 text-primary"></i>
            <p class="text-xs">กำลังโหลดรายชื่อนักเรียนชั้น ${level} ${room ? 'ห้อง ' + room : ''}...</p>
        </div>
    `;

    try {
        const url = `${BASE_URL}/club/get-available-students?club_id=${encodeURIComponent(CURRENT_CLUB_ID)}&level=${encodeURIComponent(level)}&room=${encodeURIComponent(room)}&year=${encodeURIComponent(CLUB_ACADEMIC_YEAR)}`;
        const res = await fetch(url);
        const data = await res.json();

        if (!data.success || !Array.isArray(data.students)) {
            container.innerHTML = `
                <div class="text-center py-8 text-rose-500">
                    <i class="fas fa-exclamation-triangle text-2xl mb-2"></i>
                    <p class="text-xs font-bold">${data.message || 'ไม่สามารถโหลดข้อมูลนักเรียนได้'}</p>
                </div>
            `;
            return;
        }

        const students = data.students;
        if (students.length === 0) {
            container.innerHTML = `
                <div class="text-center py-12 text-gray-400">
                    <i class="fas fa-user-slash text-2xl mb-2"></i>
                    <p class="text-xs font-bold">ไม่พบข้อมูลนักเรียนในชั้น ${level} ${room ? 'ห้อง ' + room : ''}</p>
                </div>
            `;
            updateSelectedBadge();
            return;
        }

        // Render List
        let html = '<div class="space-y-2">';
        students.forEach(st => {
            const isCurrent = st.is_current_club;
            const isOther = st.is_enrolled && !isCurrent;
            const isFree = !st.is_enrolled;

            let badgeHtml = '';
            let inputAttr = '';

            if (isCurrent) {
                badgeHtml = '<span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-blue-50 text-blue-700 border border-blue-200"><i class="fas fa-check-circle mr-1"></i>เป็นสมาชิกชุมนุมนี้แล้ว</span>';
                inputAttr = 'disabled checked';
            } else if (isOther) {
                badgeHtml = `<span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200" title="สังกัดชุมนุม ${st.enrolled_club_name || 'อื่น'} แล้ว"><i class="fas fa-info-circle mr-1"></i>สังกัดชุมนุม: ${st.enrolled_club_name || 'อื่น'} แล้ว</span>`;
                inputAttr = 'disabled';
            } else {
                badgeHtml = '<span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200"><i class="fas fa-sparkles mr-1"></i>ยังไม่มีสังกัด (ว่าง)</span>';
                inputAttr = 'class="student-cb text-primary rounded focus:ring-primary/20 border-gray-300" onchange="updateSelectedBadge()"';
            }

            html += `
                <label class="flex items-center justify-between p-3 rounded-2xl border transition-all cursor-pointer ${isCurrent ? 'bg-blue-50/30 border-blue-100 opacity-80 cursor-not-allowed' : (isOther ? 'bg-gray-50 border-gray-200 opacity-60 cursor-not-allowed' : 'bg-white hover:bg-indigo-50/30 border-gray-200 hover:border-primary/50')}">
                    <div class="flex items-center gap-3">
                        <input type="checkbox" name="student_ids[]" value="${st.id}" ${inputAttr}>
                        <div>
                            <div class="font-bold text-gray-900 text-xs flex items-center gap-2">
                                <span>${st.full_name}</span>
                                <span class="font-mono text-[11px] text-gray-400">(${st.student_code})</span>
                            </div>
                            <div class="text-[11px] text-gray-500 font-medium">
                                ระดับชั้น: ${st.level || '-'}${st.room ? '/' + st.room : ''} ${st.gender ? '• เพศ: ' + st.gender : ''}
                            </div>
                        </div>
                    </div>
                    <div>
                        ${badgeHtml}
                    </div>
                </label>
            `;
        });
        html += '</div>';

        container.innerHTML = html;
        updateSelectedBadge();
    } catch (e) {
        container.innerHTML = `
            <div class="text-center py-8 text-rose-500">
                <i class="fas fa-exclamation-triangle text-2xl mb-2"></i>
                <p class="text-xs font-bold">เกิดข้อผิดพลาดในการโหลดข้อมูล</p>
            </div>
        `;
    }
}

/**
 * เลือก/ยกเลิก นักเรียนที่ว่างทั้งหมด
 */
function toggleSelectAllAvailable(select) {
    const cbs = document.querySelectorAll('.student-cb');
    let count = 0;
    cbs.forEach(cb => {
        if (!cb.disabled) {
            if (select) {
                // เช็คว่าไม่เกินความจุ
                if (count < clubRemainingCapacity) {
                    cb.checked = true;
                    count++;
                } else {
                    cb.checked = false;
                }
            } else {
                cb.checked = false;
            }
        }
    });

    if (select && count >= clubRemainingCapacity && clubRemainingCapacity > 0) {
        Swal.fire({
            toast: true,
            position: 'top-end',
            icon: 'info',
            title: `เลือกได้สูงสุดตามที่นั่งว่าง (${clubRemainingCapacity} คน)`,
            showConfirmButton: false,
            timer: 2500
        });
    }

    updateSelectedBadge();
}

/**
 * อัปเดตตัวเลข badge นักเรียนที่เลือก
 */
function updateSelectedBadge() {
    const checked = document.querySelectorAll('.student-cb:checked');
    const badge = document.getElementById('selectedCountBadge');
    const submitBtn = document.getElementById('submitAddMembersBtn');

    if (badge) badge.innerText = checked.length;

    if (checked.length > clubRemainingCapacity && clubRemainingCapacity > 0) {
        badge.classList.remove('text-primary');
        badge.classList.add('text-rose-600');
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.classList.add('opacity-50', 'cursor-not-allowed');
        }
    } else {
        badge.classList.remove('text-rose-600');
        badge.classList.add('text-primary');
        if (submitBtn) {
            submitBtn.disabled = (checked.length === 0);
            if (checked.length === 0) {
                submitBtn.classList.add('opacity-50', 'cursor-not-allowed');
            } else {
                submitBtn.classList.remove('opacity-50', 'cursor-not-allowed');
            }
        }
    }
}

/**
 * ยืนยันการนำนักเรียนเข้าชุมนุม
 */
async function submitAddMembers() {
    const checked = document.querySelectorAll('.student-cb:checked');
    if (checked.length === 0) {
        Swal.fire({
            icon: 'warning',
            title: 'ยังไม่ได้เลือกนักเรียน',
            text: 'กรุณาทำเครื่องหมายหน้ารายชื่อนักเรียนที่ต้องการนำเข้าชุมนุม'
        });
        return;
    }

    if (checked.length > clubRemainingCapacity) {
        Swal.fire({
            icon: 'error',
            title: 'เกินจำนวนความจุที่รับได้',
            text: `ชุมนุมนี้มีที่นั่งว่างเพียง ${clubRemainingCapacity} ที่นั่ง แต่เลือกนักเรียน ${checked.length} คน`
        });
        return;
    }

    const studentIds = Array.from(checked).map(cb => cb.value);

    const btn = document.getElementById('submitAddMembersBtn');
    const origHtml = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> กำลังบันทึก...';

    try {
        const formData = new FormData();
        formData.append('club_id', CURRENT_CLUB_ID);
        studentIds.forEach(id => {
            formData.append('student_ids[]', id);
        });

        const res = await fetch(`${BASE_URL}/club/add-members`, {
            method: 'POST',
            body: formData
        });
        const data = await res.json();

        if (data.success) {
            Swal.fire({
                icon: 'success',
                title: 'นำนักเรียนเข้าชุมนุมสำเร็จ',
                text: data.message,
                timer: 1500,
                showConfirmButton: false
            }).then(() => {
                window.location.reload();
            });
        } else {
            Swal.fire({
                icon: 'error',
                title: 'ไม่สำเร็จ',
                text: data.message || 'เกิดข้อผิดพลาดในการนำนักเรียนเข้าชุมนุม'
            });
            btn.disabled = false;
            btn.innerHTML = origHtml;
        }
    } catch (e) {
        Swal.fire({
            icon: 'error',
            title: 'ผิดพลาด',
            text: 'ไม่สามารถติดต่อเซิร์ฟเวอร์ได้'
        });
        btn.disabled = false;
        btn.innerHTML = origHtml;
    }
}

/**
 * ยืนยันนำนักเรียนออกจากชุมนุม
 */
function confirmRemoveMember(membershipId, studentName) {
    Swal.fire({
        title: 'ยืนยันนำนักเรียนออก?',
        html: `คุณกำลังจะนำ <b>"${studentName}"</b> ออกจากชุมนุมนี้`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#ef4444',
        cancelButtonColor: '#6b7280',
        confirmButtonText: 'นำออก',
        cancelButtonText: 'ยกเลิก'
    }).then(async (result) => {
        if (result.isConfirmed) {
            try {
                const formData = new FormData();
                formData.append('membership_id', membershipId);
                formData.append('club_id', CURRENT_CLUB_ID);

                const res = await fetch(`${BASE_URL}/club/remove-member`, {
                    method: 'POST',
                    body: formData
                });
                const data = await res.json();

                if (data.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'สำเร็จ',
                        text: data.message || 'นำนักเรียนออกจากชุมนุมเรียบร้อยแล้ว',
                        timer: 1200,
                        showConfirmButton: false
                    }).then(() => {
                        window.location.reload();
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'ไม่สำเร็จ',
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
</script>
