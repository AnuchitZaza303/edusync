<div class="w-full animate-fade-in">
    <!-- Header -->
    <div class="mb-8 flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
        <div>
            <h1 class="text-3xl font-black text-gray-900 tracking-tight flex items-center gap-3">
                <div class="w-12 h-12 bg-primary-light rounded-2xl flex items-center justify-center text-primary shadow-sm">
                    <i class="fas fa-user-graduate text-2xl"></i>
                </div>
                จัดการนักเรียน
            </h1>
            <p class="mt-2 text-sm font-medium text-gray-600 flex items-center">
                นำเข้าข้อมูลและจัดการรายชื่อนักเรียนในระบบ
            </p>
        </div>
        <div class="flex flex-col sm:flex-row gap-3">
            <button type="button" onclick="openImportModal()" class="py-2.5 px-4 inline-flex justify-center items-center gap-x-2 text-sm font-bold rounded-xl border border-transparent bg-primary text-white hover:bg-primary-dark hover:shadow-lg transition-all">
                <i class="fas fa-file-import"></i> นำเข้าข้อมูล CSV
            </button>
            <?php if (!empty($students)): ?>
            <button type="button" onclick="confirmPromote()" class="py-2.5 px-4 inline-flex justify-center items-center gap-x-2 text-sm font-bold rounded-xl border border-transparent bg-amber-50 text-amber-600 hover:bg-amber-500 hover:text-white hover:shadow-lg transition-all">
                <i class="fas fa-arrow-up-right-dots"></i> เลื่อนชั้นประจำปี
            </button>
            
            <form action="<?= BASE_URL ?>/student/clear" method="POST" id="clearAllForm" class="hidden">
                <input type="hidden" name="confirm" value="1">
            </form>
            <button type="button" onclick="confirmClearAll()" class="py-2.5 px-4 inline-flex justify-center items-center gap-x-2 text-sm font-bold rounded-xl border border-transparent bg-red-50 text-red-600 hover:bg-red-500 hover:text-white hover:shadow-lg transition-all">
                <i class="fas fa-trash-alt"></i> ล้างข้อมูลทั้งหมด
            </button>
            <?php endif; ?>
        </div>
    </div>

    <?php if (isset($_SESSION['error'])): ?>
    <div class="mb-6 bg-red-50 border border-red-200 text-sm text-red-600 rounded-xl p-4 flex gap-x-3 shadow-sm" role="alert">
        <i class="fas fa-triangle-exclamation mt-0.5 text-lg"></i>
        <div class="font-bold"><?= htmlspecialchars($_SESSION['error']) ?></div>
    </div>
    <?php unset($_SESSION['error']); endif; ?>

    <?php if (isset($_SESSION['success'])): ?>
    <div class="mb-6 bg-green-50 border border-green-200 text-sm text-green-600 rounded-xl p-4 flex gap-x-3 shadow-sm" role="alert">
        <i class="fas fa-circle-check mt-0.5 text-lg"></i>
        <div class="font-bold"><?= htmlspecialchars($_SESSION['success']) ?></div>
    </div>
    <?php unset($_SESSION['success']); endif; ?>

    <?php 
    $groupedStudents = [];
    foreach ($students as $s) {
        $status = $s['status'] ?? 'กำลังศึกษา';
        if ($status === 'สำเร็จการศึกษา') {
            $groupName = 'นักเรียนที่สำเร็จการศึกษา';
        } else {
            $class = $s['class'] ?? 'ไม่ระบุระดับชั้น';
            $room = $s['raw_data']['ห้อง'] ?? '';
            $groupName = $class . ($room ? ' ห้อง ' . $room : '');
        }
        $groupedStudents[$groupName][] = $s;
    }
    ksort($groupedStudents, SORT_NATURAL | SORT_FLAG_CASE);
    ?>

    <div class="w-full flex flex-col gap-6">
        <?php if (empty($groupedStudents)): ?>
            <!-- Empty State -->
            <div class="bg-white border-none shadow-[0_8px_30px_rgb(0,0,0,0.04)] rounded-2xl overflow-hidden relative">
                <div class="px-6 py-12 text-center">
                    <div class="inline-flex items-center justify-center w-16 h-16 rounded-2xl bg-gray-50 mb-4 border border-gray-100 shadow-inner">
                        <i class="fas fa-user-slash text-2xl text-gray-400"></i>
                    </div>
                    <p class="text-sm font-bold text-gray-900">ยังไม่มีข้อมูลนักเรียน</p>
                    <p class="text-xs text-gray-500 mt-1">กรุณานำเข้าข้อมูลจากไฟล์ CSV ทางด้านบนขวา</p>
                </div>
            </div>
        <?php else: ?>
            <!-- Room Selector -->
            <div class="bg-white border-none shadow-[0_8px_30px_rgb(0,0,0,0.04)] rounded-2xl p-6 relative z-20 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    <div class="w-12 h-12 bg-blue-50 rounded-full flex items-center justify-center text-primary font-bold shadow-sm border border-blue-100">
                        <i class="fas fa-filter"></i>
                    </div>
                    <div>
                        <h3 class="text-lg font-bold text-gray-900">เลือกข้อมูลที่ต้องการแสดง</h3>
                        <p class="text-xs text-gray-500 mt-0.5">เลือกห้องเรียนเพื่อดูรายชื่อนักเรียน</p>
                    </div>
                </div>
                <div class="w-full sm:w-1/2 lg:w-1/3">
                    <select id="room-selector" onchange="filterRoom(this.value)" class="block w-full py-3 px-4 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:border-primary focus:ring-primary font-bold text-gray-700 shadow-sm cursor-pointer outline-none transition-all hover:bg-gray-100 appearance-none text-center">
                        <option value="">--- กรุณาเลือกห้องเรียน ---</option>
                        <?php foreach ($groupedStudents as $groupName => $groupStudents): ?>
                            <option value="<?= md5($groupName) ?>"><?= htmlspecialchars($groupName) ?> (<?= count($groupStudents) ?> คน)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <!-- Placeholder Card (Default) -->
            <div id="please-select-card" class="bg-white border-none shadow-[0_8px_30px_rgb(0,0,0,0.04)] rounded-2xl overflow-hidden relative transition-all duration-300">
                <div class="px-6 py-16 text-center">
                    <div class="inline-flex items-center justify-center w-20 h-20 rounded-full bg-blue-50 mb-4 border border-blue-100 shadow-inner">
                        <i class="fas fa-chalkboard-teacher text-3xl text-primary opacity-80"></i>
                    </div>
                    <p class="text-xl font-bold text-gray-900 mb-2">ยังไม่ได้เลือกห้องเรียน</p>
                    <p class="text-sm text-gray-500">กรุณาเลือกห้องเรียนจากเมนูตัวกรองด้านบนเพื่อดูรายชื่อนักเรียนในห้องนั้น</p>
                </div>
            </div>

            <?php foreach ($groupedStudents as $groupName => $groupStudents): ?>
                <!-- Group Card -->
                <div id="room-card-<?= md5($groupName) ?>" class="room-card hidden bg-white border-none shadow-[0_8px_30px_rgb(0,0,0,0.04)] rounded-2xl overflow-hidden relative">
                    <div class="px-6 py-4 border-b border-gray-50 flex items-center justify-between bg-white">
                        <h2 class="text-lg font-bold text-gray-900 flex items-center">
                            <i class="fas fa-layer-group mr-2 text-primary"></i> <?= htmlspecialchars($groupName) ?>
                            <span class="ml-3 inline-flex items-center py-1 px-2.5 rounded-md text-xs font-bold bg-primary/10 text-primary border border-primary/20">
                                <?= count($groupStudents) ?> คน
                            </span>
                        </h2>
                    </div>
                    
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50/50">
                                <tr>
                                    <th scope="col" class="px-6 py-4 text-start text-[11px] font-black text-gray-500 uppercase tracking-widest w-1/5">รหัสนักเรียน</th>
                                    <th scope="col" class="px-6 py-4 text-start text-[11px] font-black text-gray-500 uppercase tracking-widest w-2/5">ข้อมูลนักเรียน</th>
                                    <th scope="col" class="px-6 py-4 text-center text-[11px] font-black text-gray-500 uppercase tracking-widest w-1/5">สถานะ</th>
                                    <th scope="col" class="px-6 py-4 text-end text-[11px] font-black text-gray-500 uppercase tracking-widest w-1/5"><i class="fas fa-cogs text-gray-400 mr-1.5"></i>จัดการ</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-50 bg-white">
                                <?php foreach ($groupStudents as $s): ?>
                                    <tr class="hover:bg-blue-50/50 transition-colors duration-200 group">
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="flex items-center gap-2">
                                                <div class="w-10 h-10 bg-blue-50 rounded-xl flex items-center justify-center text-primary font-bold shadow-sm border border-blue-100">
                                                    <i class="fas fa-id-badge"></i>
                                                </div>
                                                <div>
                                                    <span class="block text-sm font-black text-primary"><?= htmlspecialchars($s['student_id'] ?: '-') ?></span>
                                                    <span class="block text-[10px] font-mono text-gray-400 mt-0.5 uppercase" title="MongoDB Object ID">ID: <?= (string)$s['_id'] ?></span>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="flex items-center">
                                                <div class="w-10 h-10 <?= $s['gender'] === 'ชาย' ? 'bg-blue-100 text-blue-600' : ($s['gender'] === 'หญิง' ? 'bg-pink-100 text-pink-600' : 'bg-gray-100 text-gray-600') ?> rounded-full flex items-center justify-center font-bold shadow-sm border border-white ring-2 <?= $s['gender'] === 'ชาย' ? 'ring-blue-50' : ($s['gender'] === 'หญิง' ? 'ring-pink-50' : 'ring-gray-50') ?> mr-4">
                                                    <?= $s['gender'] === 'ชาย' ? '<i class="fas fa-male text-lg"></i>' : ($s['gender'] === 'หญิง' ? '<i class="fas fa-female text-lg"></i>' : '<i class="fas fa-user"></i>') ?>
                                                </div>
                                                <div>
                                                    <span class="block text-sm font-bold text-gray-900 group-hover:text-primary transition-colors">
                                                        <?= htmlspecialchars($s['prefix'] . $s['first_name'] . ' ' . $s['last_name']) ?>
                                                    </span>
                                                    <span class="block text-[11px] font-medium text-gray-500 mt-0.5"><i class="far fa-id-card text-gray-400 mr-1"></i>เลขปชช: <?= htmlspecialchars($s['national_id'] ?: '-') ?></span>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-center">
                                            <?php if (($s['status'] ?? 'กำลังศึกษา') === 'สำเร็จการศึกษา'): ?>
                                                <span class="inline-flex items-center gap-1.5 py-1 px-2.5 rounded-md text-xs font-bold bg-gray-100 text-gray-600 border border-gray-200">
                                                    <i class="fas fa-graduation-cap"></i> สำเร็จการศึกษา
                                                </span>
                                            <?php else: ?>
                                                <span class="inline-flex items-center gap-1.5 py-1 px-2.5 rounded-md text-xs font-bold bg-blue-50 text-blue-600 border border-blue-100">
                                                    <i class="fas fa-check-circle"></i> กำลังศึกษา
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-end text-sm font-medium">
                                            <button type="button" onclick="openEditModal(<?= htmlspecialchars(json_encode([
                                                'id' => (string)$s['_id'],
                                                'student_id' => $s['student_id'] ?? '',
                                                'national_id' => $s['national_id'] ?? '',
                                                'prefix' => $s['prefix'] ?? '',
                                                'first_name' => $s['first_name'] ?? '',
                                                'last_name' => $s['last_name'] ?? '',
                                                'gender' => $s['gender'] ?? '',
                                                'class' => $s['class'] ?? '',
                                                'raw_data' => $s['raw_data'] ?? []
                                            ])) ?>)" class="py-2 px-3 inline-flex justify-center items-center gap-x-2 text-xs font-bold rounded-xl border border-transparent bg-white text-blue-600 hover:bg-blue-50 hover:text-blue-700 shadow-sm hover:shadow-md transition-all border-gray-100 mr-2" title="แก้ไขข้อมูล">
                                                <i class="fas fa-edit"></i> แก้ไข
                                            </button>
                                            <button type="button" onclick="confirmDeleteStudent('<?= (string)$s['_id'] ?>')" class="py-2 px-3 inline-flex justify-center items-center gap-x-2 text-xs font-bold rounded-xl border border-transparent bg-white text-red-500 hover:bg-red-500 hover:text-white shadow-sm hover:shadow-md transition-all border-gray-100" title="ลบข้อมูล">
                                                <i class="fas fa-trash-can"></i> ลบ
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<!-- Modal นำเข้าข้อมูล CSV -->
<div id="import-csv-modal" class="hidden fixed inset-0 z-[100] flex items-center justify-center">
    <!-- Backdrop -->
    <div class="fixed inset-0 bg-gray-900/50 backdrop-blur-sm transition-opacity" onclick="closeImportModal()"></div>
    
    <!-- Modal Content -->
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-lg mx-4 relative z-10 overflow-hidden transform transition-all">
        <div class="absolute top-0 left-0 w-full h-1 bg-gradient-to-r from-primary to-accent"></div>
        <div class="flex justify-between items-center py-4 px-6 border-b border-gray-100">
            <h3 class="font-bold text-lg text-gray-900 flex items-center"><i class="fas fa-file-import text-primary mr-2"></i> นำเข้าข้อมูล CSV</h3>
            <button type="button" onclick="closeImportModal()" class="flex justify-center items-center w-8 h-8 text-sm font-semibold rounded-full border border-transparent text-gray-500 hover:bg-gray-100 hover:text-red-500 transition-colors">
                <i class="fas fa-times text-lg"></i>
            </button>
        </div>
        <div class="p-6">
            <form action="<?= BASE_URL ?>/student/import-csv" method="POST" enctype="multipart/form-data">
                <div class="space-y-6">
                    <div class="w-full">
                        <label for="csv_file" class="block text-sm font-bold text-gray-700 mb-3">เลือกไฟล์ข้อมูล (.CSV)</label>
                        <label for="csv_file" class="flex flex-col items-center justify-center w-full h-40 border-2 border-dashed border-gray-300 rounded-xl cursor-pointer bg-gray-50 hover:bg-gray-100 hover:border-primary transition-all group">
                            <div class="flex flex-col items-center justify-center pt-5 pb-6">
                                <i class="fas fa-cloud-upload-alt text-4xl text-gray-300 mb-3 group-hover:text-primary transition-colors"></i>
                                <p class="mb-2 text-sm text-gray-500 font-bold"><span class="font-semibold text-primary">คลิกเพื่อเลือกไฟล์</span> หรือลากไฟล์มาวาง</p>
                                <p class="text-xs text-gray-400 font-medium">รองรับรูปแบบไฟล์ .csv เท่านั้น</p>
                            </div>
                            <input id="csv_file" name="csv_file" type="file" class="hidden" accept=".csv" required onchange="updateFileName(this)" />
                        </label>
                        <p id="file-name" class="mt-3 text-sm text-center text-primary font-bold hidden"></p>
                    </div>
                    <button type="submit" class="w-full py-3 px-4 inline-flex justify-center items-center gap-x-2 text-sm font-bold rounded-xl border border-transparent bg-gradient-to-r from-primary to-accent text-white hover:shadow-lg hover:scale-[1.02] transition-all duration-300">
                        <i class="fas fa-upload"></i> อัปโหลดและนำเข้าข้อมูล
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal แก้ไขข้อมูลนักเรียน -->
<div id="edit-student-modal" class="hidden fixed inset-0 z-[100] flex items-center justify-center">
    <!-- Backdrop -->
    <div class="fixed inset-0 bg-gray-900/50 backdrop-blur-sm transition-opacity" onclick="closeEditModal()"></div>
    
    <!-- Modal Content -->
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-2xl mx-4 relative z-10 overflow-hidden transform transition-all flex flex-col max-h-[90vh]">
        <div class="absolute top-0 left-0 w-full h-1 bg-gradient-to-r from-blue-500 to-indigo-500"></div>
        <div class="flex justify-between items-center py-4 px-6 border-b border-gray-100 shrink-0">
            <h3 class="font-bold text-lg text-gray-900 flex items-center"><i class="fas fa-user-edit text-blue-500 mr-2"></i> แก้ไขข้อมูลนักเรียน</h3>
            <button type="button" onclick="closeEditModal()" class="flex justify-center items-center w-8 h-8 text-sm font-semibold rounded-full border border-transparent text-gray-500 hover:bg-gray-100 hover:text-red-500 transition-colors">
                <i class="fas fa-times text-lg"></i>
            </button>
        </div>
        <div class="p-6 overflow-y-auto">
            <form id="editStudentForm" action="<?= BASE_URL ?>/student/update" method="POST">
                <input type="hidden" name="id" id="edit_id">
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-2">รหัสนักเรียน</label>
                        <input type="text" name="student_id" id="edit_student_id" class="w-full py-2.5 px-4 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:border-blue-500 focus:ring-blue-500 font-medium text-gray-700 outline-none transition-all">
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-2">เลขประจำตัวประชาชน</label>
                        <input type="text" name="national_id" id="edit_national_id" class="w-full py-2.5 px-4 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:border-blue-500 focus:ring-blue-500 font-medium text-gray-700 outline-none transition-all">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
                    <div class="md:col-span-1">
                        <label class="block text-sm font-bold text-gray-700 mb-2">คำนำหน้า</label>
                        <input type="text" name="prefix" id="edit_prefix" class="w-full py-2.5 px-4 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:border-blue-500 focus:ring-blue-500 font-medium text-gray-700 outline-none transition-all">
                    </div>
                    <div class="md:col-span-1">
                        <label class="block text-sm font-bold text-gray-700 mb-2">ชื่อ</label>
                        <input type="text" name="first_name" id="edit_first_name" class="w-full py-2.5 px-4 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:border-blue-500 focus:ring-blue-500 font-medium text-gray-700 outline-none transition-all">
                    </div>
                    <div class="md:col-span-1">
                        <label class="block text-sm font-bold text-gray-700 mb-2">นามสกุล</label>
                        <input type="text" name="last_name" id="edit_last_name" class="w-full py-2.5 px-4 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:border-blue-500 focus:ring-blue-500 font-medium text-gray-700 outline-none transition-all">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-2">เพศ</label>
                        <select name="gender" id="edit_gender" class="w-full py-2.5 px-4 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:border-blue-500 focus:ring-blue-500 font-medium text-gray-700 outline-none transition-all appearance-none">
                            <option value="ชาย">ชาย</option>
                            <option value="หญิง">หญิง</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-2">ระดับชั้น (เช่น ป.1)</label>
                        <input type="text" name="class" id="edit_class" class="w-full py-2.5 px-4 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:border-blue-500 focus:ring-blue-500 font-medium text-gray-700 outline-none transition-all">
                    </div>
                </div>

                <div class="mb-4 pt-4 border-t border-gray-100">
                    <h4 class="font-bold text-sm text-gray-800 mb-4"><i class="fas fa-list-ul text-primary mr-2"></i> ข้อมูลเพิ่มเติม</h4>
                    <div id="dynamic_fields_container" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <!-- Dynamic fields will be inserted here by JS -->
                    </div>
                </div>

                <div class="flex justify-end gap-3 pt-4 border-t border-gray-100">
                    <button type="button" onclick="closeEditModal()" class="py-2.5 px-5 inline-flex justify-center items-center gap-x-2 text-sm font-bold rounded-xl border border-gray-200 bg-white text-gray-700 hover:bg-gray-50 hover:shadow-sm transition-all">
                        ยกเลิก
                    </button>
                    <button type="submit" class="py-2.5 px-5 inline-flex justify-center items-center gap-x-2 text-sm font-bold rounded-xl border border-transparent bg-blue-600 text-white hover:bg-blue-700 hover:shadow-lg hover:-translate-y-0.5 transition-all">
                        <i class="fas fa-save"></i> บันทึกข้อมูล
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<form id="deleteStudentForm" action="<?= BASE_URL ?>/student/delete" method="POST" style="display: none;">
    <input type="hidden" name="id" id="deleteStudentId" value="">
</form>

<form id="promoteForm" action="<?= BASE_URL ?>/student/promote" method="POST" style="display: none;">
    <input type="hidden" name="confirm" value="1">
</form>

<script>
function filterRoom(roomId) {
    // ซ่อนการ์ดห้องเรียนทั้งหมด
    document.querySelectorAll('.room-card').forEach(card => {
        card.classList.add('hidden');
    });
    
    const pleaseSelectCard = document.getElementById('please-select-card');
    
    if (roomId === '') {
        // ถ้าไม่ได้เลือกห้อง ให้แสดงการ์ดข้อความแนะนำ
        if(pleaseSelectCard) pleaseSelectCard.classList.remove('hidden');
    } else {
        // ถ้าเลือกห้อง ให้ซ่อนข้อความแนะนำ แล้วแสดงเฉพาะห้องที่เลือก
        if(pleaseSelectCard) pleaseSelectCard.classList.add('hidden');
        
        const selectedCard = document.getElementById('room-card-' + roomId);
        if (selectedCard) {
            selectedCard.classList.remove('hidden');
        }
    }
}

function openImportModal() {
    document.getElementById('import-csv-modal').classList.remove('hidden');
}

function closeImportModal() {
    document.getElementById('import-csv-modal').classList.add('hidden');
}

function openEditModal(data) {
    document.getElementById('edit_id').value = data.id;
    document.getElementById('edit_student_id').value = data.student_id;
    document.getElementById('edit_national_id').value = data.national_id;
    document.getElementById('edit_prefix').value = data.prefix;
    document.getElementById('edit_first_name').value = data.first_name;
    document.getElementById('edit_last_name').value = data.last_name;
    document.getElementById('edit_gender').value = data.gender;
    document.getElementById('edit_class').value = data.class;
    
    // จัดการข้อมูล dynamic ใน raw_data
    const container = document.getElementById('dynamic_fields_container');
    container.innerHTML = '';
    
    // ฟิลด์หลักที่ถูกแสดงไปแล้ว ไม่ต้องนำมาสร้างใหม่
    const excludeKeys = ['เลขประจำตัวประชาชน', 'ชั้น', 'เลขประจำตัวนักเรียน', 'คำนำหน้าชื่อ', 'ชื่อ', 'นามสกุล', 'เพศ'];
    
    if (data.raw_data && typeof data.raw_data === 'object') {
        for (const [key, value] of Object.entries(data.raw_data)) {
            if (!excludeKeys.includes(key) && key.trim() !== '') {
                const div = document.createElement('div');
                div.innerHTML = `
                    <label class="block text-sm font-bold text-gray-700 mb-2">${key}</label>
                    <input type="text" name="raw_data[${key}]" value="${value || ''}" class="w-full py-2.5 px-4 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:border-blue-500 focus:ring-blue-500 font-medium text-gray-700 outline-none transition-all">
                `;
                container.appendChild(div);
            }
        }
    }
    
    document.getElementById('edit-student-modal').classList.remove('hidden');
}

function closeEditModal() {
    document.getElementById('edit-student-modal').classList.add('hidden');
}

function updateFileName(input) {
    const fileNameElement = document.getElementById('file-name');
    if (input.files && input.files.length > 0) {
        fileNameElement.textContent = 'ไฟล์ที่เลือก: ' + input.files[0].name;
        fileNameElement.classList.remove('hidden');
    } else {
        fileNameElement.textContent = '';
        fileNameElement.classList.add('hidden');
    }
}

function confirmClearAll() {
    Swal.fire({
        title: 'ยืนยันการล้างข้อมูล?',
        text: "คุณต้องการลบข้อมูลนักเรียนทั้งหมดออกจากระบบใช่หรือไม่? ข้อมูลจะไม่สามารถกู้คืนได้!",
        icon: 'error',
        showCancelButton: true,
        confirmButtonColor: '#ef4444',
        cancelButtonColor: '#6b7280',
        confirmButtonText: 'ใช่, ล้างข้อมูลทั้งหมด!',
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
            document.getElementById('clearAllForm').submit();
        }
    })
}

function confirmPromote() {
    Swal.fire({
        title: 'ยืนยันการเลื่อนชั้น?',
        text: "ระบบจะทำการเลื่อนชั้นนักเรียนทั้งหมดตามลำดับ (ป.6 จะเป็นผู้สำเร็จการศึกษา) ข้อมูลจะถูกอัปเดตทันที!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#f59e0b',
        cancelButtonColor: '#6b7280',
        confirmButtonText: 'ใช่, ดำเนินการเลื่อนชั้น!',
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
            document.getElementById('promoteForm').submit();
        }
    })
}

function confirmDeleteStudent(id) {
    Swal.fire({
        title: 'ยืนยันการลบข้อมูล?',
        text: "คุณต้องการลบนักเรียนคนนี้ใช่หรือไม่?",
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
            document.getElementById('deleteStudentId').value = id;
            document.getElementById('deleteStudentForm').submit();
        }
    })
}
</script>
