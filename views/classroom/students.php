<div class="w-full animate-fade-in">
    <!-- Header -->
    <div class="mb-8 flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 mb-2">
                <a href="<?= BASE_URL ?>/classroom" class="text-sm font-bold text-indigo-600 hover:text-indigo-800 transition-colors">
                    <i class="fas fa-arrow-left mr-1"></i> กลับไปหน้าจัดการชั้นเรียน
                </a>
            </div>
            <h1 class="text-3xl font-black text-gray-900 tracking-tight flex items-center gap-3">
                <div class="w-12 h-12 bg-indigo-50 rounded-2xl flex items-center justify-center text-indigo-600 shadow-sm">
                    <i class="fas fa-users text-2xl"></i>
                </div>
                จัดการนักเรียนห้อง <?= htmlspecialchars($classroom['level'] . '/' . $classroom['room']) ?>
            </h1>
            <p class="mt-2 text-sm font-medium text-gray-600">
                ปีการศึกษา <?= htmlspecialchars($classroom['academic_year'] ?? '-') ?>
            </p>
        </div>
        <div class="flex flex-col sm:flex-row gap-3">
            <button type="button" onclick="openAddStudentModal()" class="py-2.5 px-4 inline-flex justify-center items-center gap-x-2 text-sm font-bold rounded-xl border border-transparent bg-indigo-600 text-white hover:bg-indigo-700 hover:shadow-lg transition-all">
                <i class="fas fa-user-plus"></i> ดึงนักเรียนเข้าห้อง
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

    <!-- Students List -->
    <div class="bg-white rounded-3xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="p-5 border-b border-gray-100 flex justify-between items-center bg-gray-50/50">
            <h3 class="font-black text-gray-900 text-lg">รายชื่อนักเรียนในห้อง <span class="text-indigo-600 bg-indigo-50 px-2 py-0.5 rounded-lg text-sm ml-2"><?= count($studentsInRoom) ?> คน</span></h3>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-100">
                <thead class="bg-gray-50">
                    <tr>
                        <th scope="col" class="px-6 py-4 text-start text-[11px] font-black text-gray-500 uppercase tracking-widest w-1/5">รหัสนักเรียน</th>
                        <th scope="col" class="px-6 py-4 text-start text-[11px] font-black text-gray-500 uppercase tracking-widest w-3/5">ข้อมูลนักเรียน</th>
                        <th scope="col" class="px-6 py-4 text-end text-[11px] font-black text-gray-500 uppercase tracking-widest w-1/5">จัดการ</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 bg-white">
                    <?php if (empty($studentsInRoom)): ?>
                        <tr>
                            <td colspan="3" class="px-6 py-12 text-center">
                                <div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-gray-50 mb-3">
                                    <i class="fas fa-user-slash text-2xl text-gray-300"></i>
                                </div>
                                <h3 class="text-sm font-bold text-gray-900">ยังไม่มีนักเรียนในห้องนี้</h3>
                                <p class="text-xs text-gray-500 mt-1">คลิกปุ่ม "ดึงนักเรียนเข้าห้อง" เพื่อเพิ่มนักเรียน</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($studentsInRoom as $s): ?>
                            <tr class="hover:bg-gray-50/50 transition-colors group">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="block text-sm font-black text-indigo-600"><?= htmlspecialchars($s['student_id'] ?: '-') ?></span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="flex items-center">
                                        <div class="w-10 h-10 <?= $s['gender'] === 'ชาย' ? 'bg-blue-100 text-blue-600' : ($s['gender'] === 'หญิง' ? 'bg-pink-100 text-pink-600' : 'bg-gray-100 text-gray-600') ?> rounded-full flex items-center justify-center font-bold shadow-sm border border-white ring-2 <?= $s['gender'] === 'ชาย' ? 'ring-blue-50' : ($s['gender'] === 'หญิง' ? 'ring-pink-50' : 'ring-gray-50') ?> mr-4">
                                            <?= $s['gender'] === 'ชาย' ? '<i class="fas fa-male text-lg"></i>' : ($s['gender'] === 'หญิง' ? '<i class="fas fa-female text-lg"></i>' : '<i class="fas fa-user"></i>') ?>
                                        </div>
                                        <div>
                                            <span class="block text-sm font-bold text-gray-900">
                                                <?= htmlspecialchars($s['prefix'] . $s['first_name'] . ' ' . $s['last_name']) ?>
                                            </span>
                                            <span class="block text-[11px] font-medium text-gray-500 mt-0.5"><i class="far fa-id-card text-gray-400 mr-1"></i>เลขปชช: <?= htmlspecialchars($s['national_id'] ?: '-') ?></span>
                                            <span class="block text-[9px] font-mono text-gray-400 mt-1 uppercase tracking-wider" title="MongoDB Object ID"><i class="fas fa-fingerprint mr-1"></i><?= (string)$s['_id'] ?></span>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-end text-sm font-medium">
                                    <button type="button" onclick="confirmRemoveStudent('<?= (string)$s['_id'] ?>', '<?= htmlspecialchars($s['first_name'] . ' ' . $s['last_name']) ?>')" class="py-2 px-3 inline-flex justify-center items-center gap-x-2 text-xs font-bold rounded-xl border border-transparent bg-white text-red-500 hover:bg-red-50 hover:text-red-600 shadow-sm hover:shadow-md transition-all border-gray-100" title="นำออกจากห้อง">
                                        <i class="fas fa-user-minus"></i> นำออก
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal เพิ่มนักเรียนเข้าห้อง -->
<div id="add-student-modal" class="hidden fixed inset-0 z-[100] flex items-center justify-center">
    <div class="fixed inset-0 bg-gray-900/50 backdrop-blur-sm transition-opacity" onclick="closeAddStudentModal()"></div>
    
    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-3xl mx-4 relative z-10 overflow-hidden transform transition-all flex flex-col max-h-[90vh]">
        <div class="absolute top-0 left-0 w-full h-1.5 bg-gradient-to-r from-indigo-500 to-purple-500"></div>
        <div class="flex justify-between items-center py-5 px-6 border-b border-gray-100 shrink-0">
            <h3 class="font-bold text-xl text-gray-900 flex items-center"><i class="fas fa-user-plus text-indigo-500 mr-2"></i> ดึงนักเรียนเข้าห้อง <?= htmlspecialchars($classroom['level'] . '/' . $classroom['room']) ?></h3>
            <button type="button" onclick="closeAddStudentModal()" class="flex justify-center items-center w-8 h-8 text-sm font-semibold rounded-full bg-gray-50 text-gray-500 hover:bg-red-50 hover:text-red-500 transition-colors">
                <i class="fas fa-times text-lg"></i>
            </button>
        </div>
        
        <form action="<?= BASE_URL ?>/classroom/add-students" method="POST" class="flex flex-col overflow-hidden">
            <input type="hidden" name="classroom_id" value="<?= (string)$classroom['_id'] ?>">
            
            <div class="p-6 overflow-y-auto bg-gray-50/50">
                <?php if (empty($availableStudents)): ?>
                    <div class="text-center py-12">
                        <div class="w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-3">
                            <i class="fas fa-check-circle text-2xl text-gray-400"></i>
                        </div>
                        <h3 class="text-sm font-bold text-gray-900">ไม่มีนักเรียนชั้น <?= htmlspecialchars($classroom['level']) ?> ที่ยังไม่มีห้อง</h3>
                    </div>
                <?php else: ?>
                    <div class="mb-4">
                        <p class="text-sm font-medium text-gray-600 mb-2">เลือกนักเรียนที่ต้องการเพิ่มเข้าห้อง (มี <?= count($availableStudents) ?> คนที่ยังไม่มีห้อง)</p>
                        <!-- เช็คบ็อกซ์เลือกทั้งหมด -->
                        <div class="flex items-center mb-3 pb-3 border-b border-gray-200">
                            <input type="checkbox" id="selectAll" class="w-4 h-4 text-indigo-600 bg-gray-100 border-gray-300 rounded focus:ring-indigo-500 cursor-pointer">
                            <label for="selectAll" class="ml-2 text-sm font-bold text-gray-900 cursor-pointer">เลือกทั้งหมด</label>
                        </div>
                    </div>
                    
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <?php foreach ($availableStudents as $s): ?>
                            <label class="flex items-center p-3 bg-white border border-gray-200 rounded-xl cursor-pointer hover:bg-indigo-50 hover:border-indigo-200 transition-all group has-[:checked]:bg-indigo-50 has-[:checked]:border-indigo-500 has-[:checked]:ring-1 has-[:checked]:ring-indigo-500">
                                <input type="checkbox" name="student_ids[]" value="<?= (string)$s['_id'] ?>" class="student-checkbox w-4 h-4 text-indigo-600 bg-gray-100 border-gray-300 rounded focus:ring-indigo-500 cursor-pointer">
                                <div class="ml-3 flex items-center gap-3">
                                    <div class="w-8 h-8 <?= $s['gender'] === 'ชาย' ? 'bg-blue-100 text-blue-600' : 'bg-pink-100 text-pink-600' ?> rounded-full flex items-center justify-center text-xs font-bold">
                                        <?= $s['gender'] === 'ชาย' ? '<i class="fas fa-male"></i>' : '<i class="fas fa-female"></i>' ?>
                                    </div>
                                    <div>
                                        <div class="text-sm font-bold text-gray-900 group-has-[:checked]:text-indigo-900">
                                            <?= htmlspecialchars($s['prefix'] . $s['first_name'] . ' ' . $s['last_name']) ?>
                                        </div>
                                        <div class="text-xs text-gray-500">รหัส: <?= htmlspecialchars($s['student_id'] ?: '-') ?></div>
                                        <div class="text-[9px] font-mono text-gray-400 mt-0.5 uppercase tracking-wider"><i class="fas fa-fingerprint mr-1"></i><?= (string)$s['_id'] ?></div>
                                    </div>
                                </div>
                            </label>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
            
            <div class="flex justify-end gap-3 p-5 border-t border-gray-100 shrink-0 bg-white">
                <button type="button" onclick="closeAddStudentModal()" class="py-2.5 px-5 inline-flex justify-center items-center gap-x-2 text-sm font-bold rounded-xl border border-gray-200 bg-white text-gray-700 hover:bg-gray-50 hover:shadow-sm transition-all">
                    ยกเลิก
                </button>
                <?php if (!empty($availableStudents)): ?>
                    <button type="submit" class="py-2.5 px-5 inline-flex justify-center items-center gap-x-2 text-sm font-bold rounded-xl border border-transparent bg-indigo-600 text-white hover:bg-indigo-700 hover:shadow-lg transition-all">
                        <i class="fas fa-save"></i> เพิ่มเข้าห้อง
                    </button>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<form id="removeStudentForm" action="<?= BASE_URL ?>/classroom/remove-student" method="POST" style="display: none;">
    <input type="hidden" name="student_id" id="removeStudentId" value="">
    <input type="hidden" name="classroom_id" value="<?= (string)$classroom['_id'] ?>">
</form>

<script>
function openAddStudentModal() {
    document.getElementById('add-student-modal').classList.remove('hidden');
}

function closeAddStudentModal() {
    document.getElementById('add-student-modal').classList.add('hidden');
}

function confirmRemoveStudent(id, name) {
    Swal.fire({
        title: 'ยืนยันการนำออก?',
        html: `คุณต้องการนำ <b>${name}</b> ออกจากห้องเรียนนี้ใช่หรือไม่?<br><span class="text-sm text-gray-500">ข้อมูลนักเรียนจะยังอยู่ในระบบ แต่จะถูกถอดออกจากห้องนี้</span>`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#ef4444',
        cancelButtonColor: '#6b7280',
        confirmButtonText: 'ใช่, นำออก!',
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
            document.getElementById('removeStudentId').value = id;
            document.getElementById('removeStudentForm').submit();
        }
    })
}

// Select All logic
document.addEventListener('DOMContentLoaded', function() {
    const selectAllBtn = document.getElementById('selectAll');
    const checkboxes = document.querySelectorAll('.student-checkbox');
    
    if (selectAllBtn) {
        selectAllBtn.addEventListener('change', function() {
            checkboxes.forEach(cb => {
                cb.checked = this.checked;
            });
        });
        
        checkboxes.forEach(cb => {
            cb.addEventListener('change', function() {
                const allChecked = Array.from(checkboxes).every(c => c.checked);
                const someChecked = Array.from(checkboxes).some(c => c.checked);
                selectAllBtn.checked = allChecked;
                selectAllBtn.indeterminate = someChecked && !allChecked;
            });
        });
    }
});
</script>
