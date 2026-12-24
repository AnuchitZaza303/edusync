<div class="w-full animate-fade-in">
    <!-- Header -->
    <div class="mb-8 flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
        <div>
            <h1 class="text-3xl font-black text-gray-900 tracking-tight flex items-center gap-3">
                <div class="w-12 h-12 bg-indigo-50 rounded-2xl flex items-center justify-center text-indigo-600 shadow-sm">
                    <i class="fas fa-chalkboard-teacher text-2xl"></i>
                </div>
                จัดการชั้นเรียน
            </h1>
            <p class="mt-2 text-sm font-medium text-gray-600 flex items-center">
                จัดการห้องเรียน และมอบหมายครูประจำชั้น ปีการศึกษา <?= htmlspecialchars($currentYear['year'] ?? 'ไม่ระบุ') ?>
            </p>
        </div>
        <div class="flex flex-col sm:flex-row gap-3">
            <button type="button" onclick="openCreateModal()" class="py-2.5 px-4 inline-flex justify-center items-center gap-x-2 text-sm font-bold rounded-xl border border-transparent bg-indigo-600 text-white hover:bg-indigo-700 hover:shadow-lg transition-all">
                <i class="fas fa-plus"></i> สร้างห้องเรียน
            </button>
        </div>
    </div>

    <?php if (isset($_SESSION['success'])): ?>
        <div class="mb-6 p-4 rounded-xl bg-green-50 border border-green-200 flex items-center text-green-800">
            <i class="fas fa-check-circle text-xl mr-3 text-green-500"></i>
            <span class="font-bold text-sm"><?= $_SESSION['success']; unset($_SESSION['success']); ?></span>
        </div>
    <?php endif; ?>
    <?php if (isset($_SESSION['error'])): ?>
        <div class="mb-6 p-4 rounded-xl bg-red-50 border border-red-200 flex items-center text-red-800">
            <i class="fas fa-exclamation-circle text-xl mr-3 text-red-500"></i>
            <span class="font-bold text-sm"><?= $_SESSION['error']; unset($_SESSION['error']); ?></span>
        </div>
    <?php endif; ?>

    <!-- Classrooms Grid -->
    <?php if (empty($classrooms)): ?>
        <div class="text-center py-16 bg-white rounded-3xl border border-gray-100 shadow-sm">
            <div class="w-24 h-24 bg-gray-50 rounded-full flex items-center justify-center mx-auto mb-4">
                <i class="fas fa-chalkboard text-4xl text-gray-300"></i>
            </div>
            <h3 class="text-xl font-bold text-gray-900 mb-2">ยังไม่มีข้อมูลห้องเรียน</h3>
            <p class="text-gray-500 font-medium mb-6">คลิกปุ่ม "สร้างห้องเรียน" ด้านบนเพื่อเพิ่มห้องเรียนใหม่</p>
        </div>
    <?php else: ?>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 2xl:grid-cols-5 gap-4">
            <?php foreach ($classrooms as $c): ?>
                <?php 
                    $key = $c['level'] . '_' . $c['room'];
                    $studentCount = $studentCounts[$key] ?? 0;
                ?>
                <div class="bg-white rounded-2xl border border-gray-100 shadow-sm hover:shadow-xl transition-all duration-300 overflow-hidden group">
                    <div class="h-1.5 w-full bg-gradient-to-r from-indigo-500 to-purple-500"></div>
                    <div class="p-5">
                        <div class="flex justify-between items-start mb-3">
                            <div>
                                <h3 class="text-xl font-black text-gray-900"><?= htmlspecialchars($c['level'] . '/' . $c['room']) ?></h3>
                                <div class="mt-1 space-y-0.5">
                                    <p class="text-[10px] text-gray-400 font-mono"><i class="fas fa-fingerprint mr-1"></i><?= htmlspecialchars((string)$c['_id']) ?></p>
                                    <p class="text-xs text-gray-500 font-medium">ปีการศึกษา <?= htmlspecialchars($c['academic_year'] ?? '-') ?></p>
                                </div>
                            </div>
                            <span class="inline-flex items-center gap-1 py-1 px-2.5 rounded-md text-xs font-bold <?= $studentCount > 0 ? 'bg-blue-50 text-blue-600' : 'bg-gray-100 text-gray-500' ?>">
                                <i class="fas fa-users"></i> <?= $studentCount ?> คน
                            </span>
                        </div>

                        <div class="mb-4 p-3 bg-gray-50 rounded-xl border border-gray-100">
                            <form action="<?= BASE_URL ?>/classroom/assign-teacher" method="POST" class="flex flex-col gap-1.5">
                                <input type="hidden" name="id" value="<?= (string)$c['_id'] ?>">
                                <label class="text-[10px] font-bold text-gray-500 uppercase tracking-wider">ครูประจำชั้นคนที่ 1</label>
                                <div class="flex gap-2 mb-1.5">
                                    <select name="teacher_id" class="w-full py-1.5 px-2 bg-white border border-gray-200 rounded-lg text-xs font-medium focus:border-indigo-500 focus:ring-indigo-500 outline-none transition-all" onchange="this.form.submit()">
                                        <option value="">-- ไม่ระบุ --</option>
                                        <?php foreach ($teachers as $t): ?>
                                            <option value="<?= (string)$t['_id'] ?>" <?= ($c['teacher_id'] ?? '') === (string)$t['_id'] ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($t['first_name'] . ' ' . $t['last_name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <label class="text-[10px] font-bold text-gray-500 uppercase tracking-wider">ครูประจำชั้นคนที่ 2</label>
                                <div class="flex gap-2">
                                    <select name="teacher_id_2" class="w-full py-1.5 px-2 bg-white border border-gray-200 rounded-lg text-xs font-medium focus:border-indigo-500 focus:ring-indigo-500 outline-none transition-all" onchange="this.form.submit()">
                                        <option value="">-- ไม่ระบุ --</option>
                                        <?php foreach ($teachers as $t): ?>
                                            <option value="<?= (string)$t['_id'] ?>" <?= ($c['teacher_id_2'] ?? '') === (string)$t['_id'] ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($t['first_name'] . ' ' . $t['last_name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </form>
                        </div>

                        <div class="flex gap-2">
                            <a href="<?= BASE_URL ?>/classroom/students?id=<?= (string)$c['_id'] ?>" class="flex-1 py-2 px-3 inline-flex justify-center items-center gap-x-2 text-xs font-bold rounded-xl border border-indigo-200 bg-indigo-50 text-indigo-600 hover:bg-indigo-600 hover:text-white transition-all">
                                <i class="fas fa-user-cog"></i> จัดการนักเรียน
                            </a>
                            <button type="button" onclick="confirmDeleteClassroom('<?= (string)$c['_id'] ?>', '<?= htmlspecialchars($c['level'].'/'.$c['room']) ?>')" class="py-2 px-3 inline-flex justify-center items-center gap-x-2 text-xs font-bold rounded-xl border border-gray-200 bg-white text-red-500 hover:bg-red-500 hover:text-white hover:border-transparent transition-all" title="ลบห้องเรียน">
                                <i class="fas fa-trash-alt"></i>
                            </button>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<!-- Modal สร้างห้องเรียน -->
<div id="create-modal" class="hidden fixed inset-0 z-[100] flex items-center justify-center">
    <div class="fixed inset-0 bg-gray-900/50 backdrop-blur-sm transition-opacity" onclick="closeCreateModal()"></div>
    
    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-md mx-4 relative z-10 overflow-hidden transform transition-all">
        <div class="absolute top-0 left-0 w-full h-1.5 bg-gradient-to-r from-indigo-500 to-purple-500"></div>
        <div class="flex justify-between items-center py-5 px-6 border-b border-gray-100">
            <h3 class="font-bold text-xl text-gray-900 flex items-center"><i class="fas fa-plus-circle text-indigo-500 mr-2"></i> สร้างห้องเรียนใหม่</h3>
            <button type="button" onclick="closeCreateModal()" class="flex justify-center items-center w-8 h-8 text-sm font-semibold rounded-full bg-gray-50 text-gray-500 hover:bg-red-50 hover:text-red-500 transition-colors">
                <i class="fas fa-times text-lg"></i>
            </button>
        </div>
        <div class="p-6">
            <form action="<?= BASE_URL ?>/classroom/store" method="POST">
                <div class="space-y-5">
                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-2">ระดับชั้น (เช่น ป.1, อ.3)</label>
                        <input type="text" name="level" required class="w-full py-3 px-4 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:border-indigo-500 focus:ring-indigo-500 font-bold text-gray-900 outline-none transition-all placeholder-gray-400" placeholder="ระบุระดับชั้น...">
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-2">ห้อง (เช่น 1, 2, A)</label>
                        <input type="text" name="room" required class="w-full py-3 px-4 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:border-indigo-500 focus:ring-indigo-500 font-bold text-gray-900 outline-none transition-all placeholder-gray-400" placeholder="ระบุห้อง...">
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-bold text-gray-700 mb-2">ครูประจำชั้นคนที่ 1</label>
                            <select name="teacher_id" class="w-full py-3 px-4 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:border-indigo-500 focus:ring-indigo-500 font-bold text-gray-900 outline-none transition-all">
                                <option value="">-- ไม่ระบุ --</option>
                                <?php foreach ($teachers as $t): ?>
                                    <option value="<?= (string)$t['_id'] ?>">
                                        <?= htmlspecialchars($t['first_name'] . ' ' . $t['last_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-bold text-gray-700 mb-2">ครูประจำชั้นคนที่ 2</label>
                            <select name="teacher_id_2" class="w-full py-3 px-4 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:border-indigo-500 focus:ring-indigo-500 font-bold text-gray-900 outline-none transition-all">
                                <option value="">-- ไม่ระบุ --</option>
                                <?php foreach ($teachers as $t): ?>
                                    <option value="<?= (string)$t['_id'] ?>">
                                        <?= htmlspecialchars($t['first_name'] . ' ' . $t['last_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="flex justify-end gap-3 mt-8">
                    <button type="button" onclick="closeCreateModal()" class="py-3 px-5 inline-flex justify-center items-center gap-x-2 text-sm font-bold rounded-xl border border-gray-200 bg-white text-gray-700 hover:bg-gray-50 hover:shadow-sm transition-all">
                        ยกเลิก
                    </button>
                    <button type="submit" class="py-3 px-5 inline-flex justify-center items-center gap-x-2 text-sm font-bold rounded-xl border border-transparent bg-indigo-600 text-white hover:bg-indigo-700 hover:shadow-lg transition-all">
                        <i class="fas fa-save"></i> บันทึกข้อมูล
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<form id="deleteForm" action="<?= BASE_URL ?>/classroom/delete" method="POST" style="display: none;">
    <input type="hidden" name="id" id="deleteId" value="">
</form>

<script>
function openCreateModal() {
    document.getElementById('create-modal').classList.remove('hidden');
}

function closeCreateModal() {
    document.getElementById('create-modal').classList.add('hidden');
}

function confirmDeleteClassroom(id, name) {
    Swal.fire({
        title: 'ยืนยันการลบห้องเรียน?',
        html: `คุณต้องการลบห้องเรียน <b>${name}</b> ใช่หรือไม่?<br><span class="text-sm text-red-500">การลบห้องเรียนจะไม่ลบข้อมูลนักเรียน แต่นักเรียนจะไม่มีห้องเรียน</span>`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#ef4444',
        cancelButtonColor: '#6b7280',
        confirmButtonText: 'ใช่, ลบเลย!',
        cancelButtonText: 'ยกเลิก',
        reverseButtons: true,
        customClass: {
            title: 'font-sans font-bold',
            htmlContainer: 'font-sans',
            confirmButton: 'font-sans font-bold rounded-xl',
            cancelButton: 'font-sans font-bold rounded-xl'
        }
    }).then((result) => {
        if (result.isConfirmed) {
            document.getElementById('deleteId').value = id;
            document.getElementById('deleteForm').submit();
        }
    })
}
</script>
