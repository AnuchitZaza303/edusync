<?php
$user = \App\Middleware\Auth::user();
?>

<div class="w-full animate-fade-in">
    <!-- Header -->
    <div class="mb-8 flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
        <div>
            <h1 class="text-3xl font-black text-gray-900 tracking-tight flex items-center gap-3">
                <div class="w-12 h-12 bg-primary-light rounded-2xl flex items-center justify-center text-primary shadow-sm">
                    <i class="fas fa-calendar-alt text-2xl"></i>
                </div>
                จัดการปีการศึกษา
            </h1>
            <p class="mt-2 text-sm font-medium text-gray-600 flex items-center">
                ตั้งค่าปีการศึกษาและภาคเรียนปัจจุบันของระบบ
            </p>
        </div>
    </div>

    <?php if (isset($_SESSION['error'])): ?>
    <div class="mb-6 bg-red-50 border border-red-200 text-sm text-red-600 rounded-xl p-4 flex gap-x-3 shadow-sm" role="alert">
        <i class="fas fa-triangle-exclamation mt-0.5 text-lg"></i>
        <div class="font-bold">
            <?= htmlspecialchars($_SESSION['error']) ?>
        </div>
    </div>
    <?php unset($_SESSION['error']); endif; ?>

    <?php if (isset($_SESSION['success'])): ?>
    <div class="mb-6 bg-green-50 border border-green-200 text-sm text-green-600 rounded-xl p-4 flex gap-x-3 shadow-sm" role="alert">
        <i class="fas fa-circle-check mt-0.5 text-lg"></i>
        <div class="font-bold">
            <?= htmlspecialchars($_SESSION['success']) ?>
        </div>
    </div>
    <?php unset($_SESSION['success']); endif; ?>

    <div class="grid lg:grid-cols-3 gap-6">
        
        <!-- Add Form -->
        <div class="lg:col-span-1">
            <div class="bg-white border-none shadow-[0_8px_30px_rgb(0,0,0,0.04)] rounded-2xl p-6 relative overflow-hidden">
                <div class="absolute top-0 left-0 w-full h-1 bg-gradient-to-r from-primary to-accent"></div>
                <h2 id="formTitle" class="text-lg font-bold text-gray-900 mb-5 flex items-center"><i class="fas fa-plus-circle text-primary mr-2"></i> เพิ่มภาคเรียนใหม่</h2>
                <form id="academicYearForm" action="<?= BASE_URL ?>/academic-year/store" method="POST">
                    <input type="hidden" name="id" id="edit_id" value="">
                    <div class="space-y-4">
                        <div>
                            <label for="year" class="block text-sm font-bold text-gray-700 mb-2">ปีการศึกษา (พ.ศ.)</label>
                            <input type="number" id="year" name="year" class="py-3 px-4 block w-full border-gray-200 rounded-xl text-sm focus:border-primary focus:ring-primary bg-gray-50/50" placeholder="เช่น 2567" required min="2500" max="2600">
                        </div>
                        <div>
                            <label for="semester" class="block text-sm font-bold text-gray-700 mb-2">ภาคเรียน</label>
                            <select id="semester" name="semester" class="py-3 px-4 block w-full border-gray-200 rounded-xl text-sm focus:border-primary focus:ring-primary bg-gray-50/50" required>
                                <option value="" disabled selected>-- เลือกภาคเรียน --</option>
                                <option value="1">ภาคเรียนที่ 1</option>
                                <option value="2">ภาคเรียนที่ 2</option>
                                <option value="3">ภาคเรียนฤดูร้อน (3)</option>
                            </select>
                        </div>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label for="start_date" class="block text-sm font-bold text-gray-700 mb-2">วันเปิดภาคเรียน</label>
                                <input type="date" id="start_date" name="start_date" class="py-3 px-4 block w-full border-gray-200 rounded-xl text-sm focus:border-primary focus:ring-primary bg-gray-50/50" required>
                            </div>
                            <div>
                                <label for="end_date" class="block text-sm font-bold text-gray-700 mb-2">วันปิดภาคเรียน</label>
                                <input type="date" id="end_date" name="end_date" class="py-3 px-4 block w-full border-gray-200 rounded-xl text-sm focus:border-primary focus:ring-primary bg-gray-50/50" required>
                            </div>
                        </div>
                        <div class="flex gap-2">
                            <button type="button" id="cancelEditBtn" onclick="cancelEdit()" class="hidden w-1/3 py-3 px-4 justify-center items-center gap-x-2 text-sm font-bold rounded-xl border border-gray-200 bg-white text-gray-700 hover:bg-gray-50 transition-all duration-300">
                                ยกเลิก
                            </button>
                            <button type="submit" id="submitBtn" class="flex-1 py-3 px-4 inline-flex justify-center items-center gap-x-2 text-sm font-bold rounded-xl border border-transparent bg-gradient-to-r from-primary to-accent text-white hover:shadow-lg hover:scale-[1.02] transition-all duration-300">
                                <i class="fas fa-save"></i> บันทึกข้อมูล
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Data Table -->
        <div class="lg:col-span-2">
            <div class="bg-white border-none shadow-[0_8px_30px_rgb(0,0,0,0.04)] rounded-2xl overflow-hidden relative">
                <div class="px-6 py-5 border-b border-gray-50 flex items-center justify-between bg-white">
                    <h2 class="text-lg font-bold text-gray-900 flex items-center"><i class="fas fa-list-ul mr-2 text-primary"></i> รายการปีการศึกษาทั้งหมด</h2>
                </div>
                
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50/50">
                            <tr>
                                <th scope="col" class="px-6 py-4 text-start text-[11px] font-black text-gray-500 uppercase tracking-widest"><i class="far fa-calendar-alt text-gray-400 mr-1.5"></i>ปีการศึกษา/ภาคเรียน</th>
                                <th scope="col" class="px-6 py-4 text-center text-[11px] font-black text-gray-500 uppercase tracking-widest"><i class="fas fa-signal text-gray-400 mr-1.5"></i>สถานะ</th>
                                <th scope="col" class="px-6 py-4 text-end text-[11px] font-black text-gray-500 uppercase tracking-widest"><i class="fas fa-cogs text-gray-400 mr-1.5"></i>จัดการ</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-50 bg-white">
                            <?php if (empty($years)): ?>
                                <tr>
                                    <td colspan="3" class="px-6 py-12 text-center">
                                        <div class="inline-flex items-center justify-center w-16 h-16 rounded-2xl bg-gray-50 mb-4 border border-gray-100 shadow-inner">
                                            <i class="fas fa-calendar-times text-2xl text-gray-400"></i>
                                        </div>
                                        <p class="text-sm font-bold text-gray-900">ยังไม่มีข้อมูลปีการศึกษา</p>
                                        <p class="text-xs text-gray-500 mt-1">กรุณาเพิ่มข้อมูลใหม่ทางด้านซ้าย</p>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($years as $y): ?>
                                    <tr class="hover:bg-blue-50/50 transition-colors duration-200 group">
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="flex items-center">
                                                <div class="w-10 h-10 bg-primary/10 rounded-xl flex items-center justify-center text-primary font-black shadow-sm mr-3 group-hover:scale-110 group-hover:bg-primary group-hover:text-white transition-all duration-300">
                                                    <?= htmlspecialchars($y['semester']) ?>
                                                </div>
                                                <div>
                                                    <span class="block text-sm font-bold text-gray-900 group-hover:text-primary transition-colors">ภาคเรียนที่ <?= htmlspecialchars($y['semester']) ?></span>
                                                    <span class="block text-[11px] font-medium text-gray-500 mt-0.5">ปีการศึกษา <?= htmlspecialchars($y['year']) ?></span>
                                                    <?php if (!empty($y['start_date']) && !empty($y['end_date'])): ?>
                                                    <span class="block text-[10px] font-medium text-gray-500 mt-0.5"><i class="far fa-calendar-check mr-1"></i> <?= htmlspecialchars(date('d/m/Y', strtotime($y['start_date']))) ?> - <?= htmlspecialchars(date('d/m/Y', strtotime($y['end_date']))) ?></span>
                                                    <?php endif; ?>
                                                    <span class="block text-[9px] font-mono text-gray-400 mt-1 uppercase tracking-wider" title="MongoDB Object ID"><i class="fas fa-fingerprint mr-1"></i><?= (string)$y['_id'] ?></span>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-center">
                                            <?php if (!empty($y['is_current'])): ?>
                                                <span class="inline-flex items-center gap-1.5 py-1 px-2.5 rounded-md text-xs font-bold bg-green-50 text-green-700 border border-green-200">
                                                    <span class="w-1.5 h-1.5 inline-block bg-green-500 rounded-full animate-pulse"></span> เทอมปัจจุบัน
                                                </span>
                                            <?php else: ?>
                                                <span class="inline-flex items-center gap-1.5 py-1 px-2.5 rounded-md text-xs font-bold bg-gray-50 text-gray-600 border border-gray-200">
                                                    รอใช้งาน
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-end text-sm font-medium">
                                            <div class="flex justify-end gap-2">
                                                <?php if (empty($y['is_current'])): ?>
                                                    <form action="<?= BASE_URL ?>/academic-year/set-current" method="POST" class="inline-block">
                                                        <input type="hidden" name="id" value="<?= (string)$y['_id'] ?>">
                                                        <button type="submit" class="py-1.5 px-2.5 inline-flex justify-center items-center gap-x-2 text-xs font-bold rounded-lg border border-transparent bg-primary-light text-primary hover:bg-primary hover:text-white transition-colors" title="ตั้งเป็นเทอมปัจจุบัน">
                                                            <i class="fas fa-check-circle"></i> เลือกใช้
                                                        </button>
                                                    </form>
                                                <?php endif; ?>
                                                
                                                <button type="button" onclick="editYear('<?= (string)$y['_id'] ?>', '<?= htmlspecialchars($y['year']) ?>', '<?= htmlspecialchars($y['semester']) ?>', '<?= htmlspecialchars($y['start_date'] ?? '') ?>', '<?= htmlspecialchars($y['end_date'] ?? '') ?>')" class="py-1.5 px-2.5 inline-flex justify-center items-center gap-x-2 text-xs font-bold rounded-lg border border-transparent bg-blue-50 text-blue-500 hover:bg-blue-500 hover:text-white transition-colors" title="แก้ไขข้อมูล">
                                                    <i class="fas fa-edit"></i>
                                                </button>

                                                <button type="button" onclick="confirmDeleteYear('<?= (string)$y['_id'] ?>')" class="py-1.5 px-2.5 inline-flex justify-center items-center gap-x-2 text-xs font-bold rounded-lg border border-transparent bg-red-50 text-red-500 hover:bg-red-500 hover:text-white transition-colors" title="ลบข้อมูล">
                                                    <i class="fas fa-trash-can"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<form id="deleteYearForm" action="<?= BASE_URL ?>/academic-year/delete" method="POST" style="display: none;">
    <input type="hidden" name="id" id="deleteYearId" value="">
</form>

<script>
function editYear(id, year, semester, startDate, endDate) {
    document.getElementById('formTitle').innerHTML = '<i class="fas fa-edit text-blue-500 mr-2"></i> แก้ไขภาคเรียน';
    document.getElementById('academicYearForm').action = '<?= BASE_URL ?>/academic-year/update';
    document.getElementById('edit_id').value = id;
    document.getElementById('year').value = year;
    document.getElementById('semester').value = semester;
    
    // Format dates for input type="date" if they exist
    if (startDate) {
        document.getElementById('start_date').value = startDate.substring(0, 10);
    }
    if (endDate) {
        document.getElementById('end_date').value = endDate.substring(0, 10);
    }
    
    document.getElementById('submitBtn').innerHTML = '<i class="fas fa-save"></i> อัปเดตข้อมูล';
    document.getElementById('cancelEditBtn').classList.remove('hidden');
    document.getElementById('cancelEditBtn').classList.add('inline-flex');
    
    // Smooth scroll to form
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function cancelEdit() {
    document.getElementById('formTitle').innerHTML = '<i class="fas fa-plus-circle text-primary mr-2"></i> เพิ่มภาคเรียนใหม่';
    document.getElementById('academicYearForm').action = '<?= BASE_URL ?>/academic-year/store';
    document.getElementById('academicYearForm').reset();
    document.getElementById('edit_id').value = '';
    
    document.getElementById('submitBtn').innerHTML = '<i class="fas fa-save"></i> บันทึกข้อมูล';
    document.getElementById('cancelEditBtn').classList.add('hidden');
    document.getElementById('cancelEditBtn').classList.remove('inline-flex');
}

function confirmDeleteYear(id) {
    Swal.fire({
        title: 'ยืนยันการลบข้อมูล?',
        text: "คุณต้องการลบปีการศึกษานี้ใช่หรือไม่? ข้อมูลจะไม่สามารถกู้คืนได้",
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
            document.getElementById('deleteYearId').value = id;
            document.getElementById('deleteYearForm').submit();
        }
    })
}
</script>

