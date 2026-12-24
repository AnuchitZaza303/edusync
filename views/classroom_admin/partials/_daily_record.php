<?php
/**
 * EduSync - View: Daily Bulk Record
 */
$user = \App\Middleware\Auth::user();
$isAdmin = ($user['role'] ?? '') === 'admin';
?>

<div class="w-full animate-fade-in">
    <!-- Header -->
    <div class="mb-6 flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
        <div>
            <h1 class="text-3xl font-black text-gray-900 tracking-tight flex items-center gap-3">
                <div class="w-12 h-12 bg-primary-light rounded-2xl flex items-center justify-center text-primary shadow-sm">
                    <i class="fas fa-tasks text-2xl"></i>
                </div>
                บันทึกกิจกรรมประจำวัน (รวม)
            </h1>
            <p class="mt-2 text-sm font-medium text-gray-600">
                บันทึกการมาเรียน, ดื่มนม, อาหารกลางวัน และแปรงฟัน ในหน้าเดียว
            </p>
        </div>
        <div class="flex gap-3">
            <button type="button" onclick="saveData()" class="py-2.5 px-6 inline-flex justify-center items-center gap-x-2 text-sm font-bold rounded-xl border border-transparent bg-primary text-white hover:bg-primary-dark hover:shadow-lg transition-all <?= !empty($isReadOnlyTerm) ? 'hidden' : '' ?>" id="btn-save">
                <i class="fas fa-save"></i> บันทึกข้อมูลทั้งหมด
            </button>
        </div>
    </div>

    <!-- Filters -->
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5 mb-6 flex flex-wrap gap-4 items-end">
        <div class="w-full sm:w-64">
            <label class="block text-sm font-bold text-gray-700 mb-2">ห้องเรียนประจำชั้น</label>
            <?php if (empty($classrooms)): ?>
                <div class="block w-full py-2.5 px-4 bg-gray-50 border border-gray-200 rounded-xl text-sm font-bold text-gray-500">
                    -- ไม่มีห้องประจำชั้น --
                </div>
                <input type="hidden" id="classroom-select" value="">
            <?php elseif (count($classrooms) === 1): ?>
                <div class="block w-full py-2.5 px-4 bg-gray-50 border border-gray-200 rounded-xl text-sm font-bold text-primary">
                    <?= htmlspecialchars($classrooms[0]['level'] . '/' . $classrooms[0]['room']) ?>
                </div>
                <input type="hidden" id="classroom-select" value="<?= (string)$classrooms[0]['_id'] ?>">
            <?php else: ?>
                <select id="classroom-select" class="block w-full py-2.5 px-4 bg-white border border-gray-200 rounded-xl text-sm focus:border-primary focus:ring-primary font-bold text-primary outline-none cursor-pointer" onchange="loadData()">
                    <option value="" disabled selected>-- กรุณาเลือกห้องเรียน --</option>
                    <?php foreach ($classrooms as $c): ?>
                        <option value="<?= (string)$c['_id'] ?>"><?= htmlspecialchars($c['level'] . '/' . $c['room']) ?></option>
                    <?php endforeach; ?>
                </select>
            <?php endif; ?>
        </div>
        <div class="w-full sm:w-48">
            <label class="block text-sm font-bold text-gray-700 mb-2">ประจำวันที่</label>
            <input type="date" id="date-select" value="<?= htmlspecialchars($defaultDate ?? date('Y-m-d')) ?>" class="block w-full py-2.5 px-4 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:border-primary focus:ring-primary font-bold text-gray-700 outline-none" onchange="loadData()">
        </div>
        
        <div id="holiday-alert" class="hidden flex-grow flex items-center gap-2 p-3 bg-red-50 text-red-600 rounded-xl border border-red-100 text-sm font-bold">
            <i class="fas fa-calendar-times"></i> <span id="holiday-text">วันหยุด</span>
        </div>
    </div>

    <!-- Main Grid -->
    <div class="bg-white rounded-3xl border border-gray-100 shadow-sm overflow-hidden relative">
        <!-- Overlay Loading -->
        <div id="grid-loading" class="absolute inset-0 bg-white/80 backdrop-blur-sm z-10 flex flex-col items-center justify-center hidden">
            <div class="animate-spin inline-block w-8 h-8 border-[3px] border-current border-t-transparent text-primary rounded-full mb-2"></div>
            <span class="text-sm font-bold text-gray-600">กำลังโหลดข้อมูล...</span>
        </div>
        
        <!-- Empty State -->
        <div id="grid-empty" class="text-center py-16 <?= (!empty($classrooms)) ? 'hidden' : '' ?>">
            <?php if (empty($classrooms)): ?>
                <div class="w-20 h-20 bg-red-50 rounded-full flex items-center justify-center mx-auto mb-4 border border-red-100">
                    <i class="fas fa-ban text-3xl text-red-500"></i>
                </div>
                <h3 class="text-lg font-bold text-gray-900 mb-1">คุณไม่ได้รับสิทธิ์</h3>
                <p class="text-sm text-gray-500">ครูไม่ได้รับมอบหมายให้เป็นครูประจำชั้น</p>
            <?php else: ?>
                <div class="w-20 h-20 bg-gray-50 rounded-full flex items-center justify-center mx-auto mb-4 border border-gray-100">
                    <i class="fas fa-hand-pointer text-3xl text-gray-300"></i>
                </div>
                <h3 class="text-lg font-bold text-gray-900 mb-1">กรุณาเลือกห้องเรียน</h3>
                <p class="text-sm text-gray-500">เลือกห้องเรียนและวันที่ เพื่อแสดงแบบฟอร์ม</p>
            <?php endif; ?>
        </div>

        <div class="overflow-x-auto <?= (!empty($classrooms)) ? '' : 'hidden' ?>" id="grid-container">
            <table class="min-w-full border-collapse">
                <thead class="bg-gray-50/80 sticky top-0 z-10">
                    <tr>
                        <th class="px-4 py-3 border-b border-gray-200 text-center text-xs font-black text-gray-500 uppercase w-12">ที่</th>
                        <th class="px-6 py-3 border-b border-gray-200 text-start text-xs font-black text-gray-500 uppercase">รหัส - ชื่อ นามสกุล</th>
                        <th class="px-4 py-3 border-b border-gray-200 text-center text-xs font-black text-gray-500 uppercase w-28">
                            ออมเงิน
                            <div class="mt-1">
                                <span class="text-[10px] text-gray-400 px-2 py-0.5">(บาท)</span>
                            </div>
                        </th>
                        
                        <!-- Check All buttons -->
                        <th class="px-4 py-3 border-b border-gray-200 text-center text-xs font-black text-gray-500 uppercase w-28">
                            มาเรียน
                            <div class="mt-1">
                                <button type="button" onclick="checkAll('attendance')" class="btn-check-all text-[10px] bg-green-100 text-green-700 px-2 py-0.5 rounded-md hover:bg-green-200 transition-colors <?= !empty($isReadOnlyTerm) ? 'hidden' : '' ?>">เช็คทุกคน</button>
                            </div>
                        </th>
                        <th class="px-4 py-3 border-b border-gray-200 text-center text-xs font-black text-gray-500 uppercase w-28">
                            ดื่มนม
                            <div class="mt-1">
                                <button type="button" onclick="checkAll('milk')" class="btn-check-all text-[10px] bg-blue-100 text-blue-700 px-2 py-0.5 rounded-md hover:bg-blue-200 transition-colors <?= !empty($isReadOnlyTerm) ? 'hidden' : '' ?>">เช็คทุกคน</button>
                            </div>
                        </th>
                        <th class="px-4 py-3 border-b border-gray-200 text-center text-xs font-black text-gray-500 uppercase w-28">
                            อาหารกลางวัน
                            <div class="mt-1">
                                <button type="button" onclick="checkAll('lunch')" class="btn-check-all text-[10px] bg-orange-100 text-orange-700 px-2 py-0.5 rounded-md hover:bg-orange-200 transition-colors <?= !empty($isReadOnlyTerm) ? 'hidden' : '' ?>">เช็คทุกคน</button>
                            </div>
                        </th>
                        <th class="px-4 py-3 border-b border-gray-200 text-center text-xs font-black text-gray-500 uppercase w-28">
                            แปรงฟัน
                            <div class="mt-1">
                                <button type="button" onclick="checkAll('toothbrush')" class="btn-check-all text-[10px] bg-red-100 text-red-700 px-2 py-0.5 rounded-md hover:bg-red-200 transition-colors <?= !empty($isReadOnlyTerm) ? 'hidden' : '' ?>">เช็คทุกคน</button>
                            </div>
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 bg-white" id="tbody-students">
                    <!-- Generated by JS -->
                </tbody>
            </table>
        </div>
    </div>
</div>

<style>
/* Modern Checkbox styling */
.custom-checkbox {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 28px;
    height: 28px;
    border-radius: 8px;
    background-color: #f3f4f6;
    border: 2px solid #e5e7eb;
    cursor: pointer;
    transition: all 0.2s;
}
.custom-checkbox i {
    opacity: 0;
    transform: scale(0.5);
    transition: all 0.2s;
    font-size: 14px;
}
.custom-checkbox.checked-attendance {
    background-color: #dcfce7;
    border-color: #22c55e;
    color: #16a34a;
}
.custom-checkbox.checked-milk {
    background-color: #dbeafe;
    border-color: #3b82f6;
    color: #2563eb;
}
.custom-checkbox.checked-lunch {
    background-color: #ffedd5;
    border-color: #f97316;
    color: #ea580c;
}
.custom-checkbox.checked-toothbrush {
    background-color: #fee2e2;
    border-color: #ef4444;
    color: #dc2626;
}
.custom-checkbox.checked i {
    opacity: 1;
    transform: scale(1);
}
</style>

<script>
let currentStudents = [];
let currentData = {}; // { sid: { attendance: '/', milk: '/', lunch: '/', toothbrush: '/', savings: '0' } }
let isLockedDay = false;
let isReadOnly = <?= !empty($isReadOnlyTerm) ? 'true' : 'false' ?>;
const selectedTermId = <?= json_encode($selectedTermId ?? '') ?>;
let activeTermId = selectedTermId;

function applyReadOnlyUI() {
    const saveBtn = document.getElementById('btn-save');
    if (saveBtn) {
        saveBtn.classList.toggle('hidden', isReadOnly);
    }
    document.querySelectorAll('.btn-check-all').forEach(btn => {
        btn.classList.toggle('hidden', isReadOnly);
    });
}

document.addEventListener('DOMContentLoaded', () => {
    const classSelect = document.getElementById('classroom-select');
    if (classSelect) {
        if (classSelect.tagName === 'SELECT' && !classSelect.value) {
            Swal.fire({
                title: 'กรุณาเลือกห้องเรียน',
                text: 'คุณเป็นครูประจำชั้นมากกว่า 1 ห้อง กรุณาเลือกห้องเรียนที่ต้องการบันทึกข้อมูลก่อนครับ',
                icon: 'info',
                confirmButtonText: 'ตกลง',
                customClass: {
                    confirmButton: 'bg-primary hover:bg-primary-dark text-white font-bold py-2.5 px-6 rounded-xl shadow-sm transition-colors'
                }
            }).then(() => {
                classSelect.focus();
            });
        } else if (classSelect.value) {
            loadData();
        }
    }
});

async function loadData() {
    const classroomId = document.getElementById('classroom-select').value;
    const dateVal = document.getElementById('date-select').value;
    
    if (!classroomId) return;
    
    document.getElementById('grid-empty').classList.add('hidden');
    document.getElementById('grid-container').classList.remove('hidden');
    document.getElementById('grid-loading').classList.remove('hidden');
    
    try {
        const termParam = selectedTermId ? `&term_id=${encodeURIComponent(selectedTermId)}` : '';
        const response = await fetch(`<?= BASE_URL ?>/daily_record/load?classroom_id=${classroomId}&date=${dateVal}${termParam}`);
        const data = await response.json();
        
        if (data.success) {
            currentStudents = data.students;
            currentData = data.daily_data || {};
            isLockedDay = !!data.is_holiday;
            isReadOnly = !!data.is_readonly;
            activeTermId = data.term_id || selectedTermId;
            
            applyReadOnlyUI();
            if (typeof window.updateTermReadOnlyBanner === 'function') {
                window.updateTermReadOnlyBanner(data);
            }
            
            const alertDiv = document.getElementById('holiday-alert');
            if (isLockedDay) {
                alertDiv.classList.remove('hidden');
                document.getElementById('holiday-text').innerText = data.holiday_name || 'วันหยุด';
            } else {
                alertDiv.classList.add('hidden');
            }
            
            renderGrid();
        } else {
            Swal.fire('ข้อผิดพลาด', data.message || 'ไม่สามารถโหลดข้อมูลได้', 'error');
        }
    } catch (error) {
        console.error(error);
        Swal.fire('ข้อผิดพลาด', 'เกิดปัญหาในการเชื่อมต่อเซิร์ฟเวอร์', 'error');
    } finally {
        document.getElementById('grid-loading').classList.add('hidden');
    }
}

function renderGrid() {
    const tbody = document.getElementById('tbody-students');
    tbody.innerHTML = '';
    
    if (currentStudents.length === 0) {
        tbody.innerHTML = `<tr><td colspan="7" class="py-10 text-center text-sm font-bold text-gray-500">ไม่มีนักเรียนในห้องนี้</td></tr>`;
        return;
    }
    
    currentStudents.forEach((student, index) => {
        const sId = student.id;
        if (!currentData[sId]) currentData[sId] = { attendance: '', milk: '', lunch: '', toothbrush: '', savings: '0' };
        const record = currentData[sId];
        
        const row = document.createElement('tr');
        row.className = "hover:bg-gray-50 transition-colors";
        
        const isDisabled = isLockedDay || isReadOnly;
        const lockClass = isLockedDay
            ? 'opacity-50 cursor-not-allowed pointer-events-none bg-gray-100'
            : (isReadOnly ? 'bg-gray-50 text-gray-800 cursor-not-allowed' : '');
        
        html = `
            <td class="px-4 py-3 text-center text-xs font-medium text-gray-500">${index + 1}</td>
            <td class="px-6 py-3">
                <div class="text-sm font-bold text-gray-900">${escapeHtml(student.full_name)}</div>
                <div class="text-[10px] text-gray-500 font-mono">${escapeHtml(student.student_id)}</div>
            </td>
            <td class="px-4 py-3 text-center">
                <input type="number" min="0" step="1" 
                       class="border border-gray-300 rounded-lg text-sm px-2 py-1 outline-none focus:border-primary w-16 text-center ${lockClass}"
                       value="${escapeHtml(record.savings || '0')}"
                       onchange="updateSelectValue('${escapeHtml(sId)}', 'savings', this.value)"
                       onkeyup="updateSelectValue('${escapeHtml(sId)}', 'savings', this.value)"
                       ${isDisabled ? 'disabled' : ''} />
            </td>
            
            <td class="px-4 py-3 text-center">
                <select class="border border-gray-300 rounded-lg text-sm px-2 py-1 outline-none focus:border-primary ${lockClass}" 
                        onchange="updateSelectValue('${sId}', 'attendance', this.value)" ${isDisabled ? 'disabled' : ''}>
                    <option value="" ${record.attendance === '' ? 'selected' : ''}>- เลือก -</option>
                    <option value="/" ${record.attendance === '/' ? 'selected' : ''}>มาเรียน (/)</option>
                    <option value="ข" ${record.attendance === 'ข' ? 'selected' : ''}>ขาด (ข)</option>
                    <option value="ล" ${record.attendance === 'ล' ? 'selected' : ''}>ลากิจ (ล)</option>
                    <option value="ป" ${record.attendance === 'ป' ? 'selected' : ''}>ลาป่วย (ป)</option>
                    <option value="ส" ${record.attendance === 'ส' ? 'selected' : ''}>มาสาย (ส)</option>
                </select>
            </td>
            <td class="px-4 py-3 text-center">
                <select class="border border-gray-300 rounded-lg text-sm px-2 py-1 outline-none focus:border-primary ${lockClass}" 
                        onchange="updateSelectValue('${sId}', 'milk', this.value)" ${isDisabled ? 'disabled' : ''}>
                    <option value="" ${record.milk === '' ? 'selected' : ''}>- เลือก -</option>
                    <option value="/" ${record.milk === '/' ? 'selected' : ''}>ดื่ม (/)</option>
                    <option value="x" ${record.milk === 'x' ? 'selected' : ''}>ไม่ดื่ม (x)</option>
                    <option value="-" ${record.milk === '-' ? 'selected' : ''}>ขาดเรียน (-)</option>
                </select>
            </td>
            <td class="px-4 py-3 text-center">
                <select class="border border-gray-300 rounded-lg text-sm px-2 py-1 outline-none focus:border-primary ${lockClass}" 
                        onchange="updateSelectValue('${sId}', 'lunch', this.value)" ${isDisabled ? 'disabled' : ''}>
                    <option value="" ${record.lunch === '' ? 'selected' : ''}>- เลือก -</option>
                    <option value="/" ${record.lunch === '/' ? 'selected' : ''}>ทาน (/)</option>
                    <option value="x" ${record.lunch === 'x' ? 'selected' : ''}>ไม่ทาน (x)</option>
                    <option value="-" ${record.lunch === '-' ? 'selected' : ''}>ขาดเรียน (-)</option>
                </select>
            </td>
            <td class="px-4 py-3 text-center">
                <select class="border border-gray-300 rounded-lg text-sm px-2 py-1 outline-none focus:border-primary ${lockClass}" 
                        onchange="updateSelectValue('${sId}', 'toothbrush', this.value)" ${isDisabled ? 'disabled' : ''}>
                    <option value="" ${record.toothbrush === '' ? 'selected' : ''}>- เลือก -</option>
                    <option value="/" ${record.toothbrush === '/' ? 'selected' : ''}>แปรง (/)</option>
                    <option value="x" ${record.toothbrush === 'x' ? 'selected' : ''}>ไม่แปรง (x)</option>
                    <option value="-" ${record.toothbrush === '-' ? 'selected' : ''}>ขาดเรียน (-)</option>
                </select>
            </td>
        `;
        row.innerHTML = html;
        tbody.appendChild(row);
    });
}

function toggleValue(sId, type, el, checkedClass) {
    if (isLockedDay || isReadOnly) return;
    
    const isChecked = currentData[sId][type] === '/';
    currentData[sId][type] = isChecked ? '' : '/';
    
    if (!isChecked) {
        el.classList.add('checked', checkedClass);
    } else {
        el.classList.remove('checked', checkedClass);
    }
}

function updateSelectValue(sId, type, val) {
    if (isLockedDay || isReadOnly) return;
    currentData[sId][type] = val;
}

function checkAll(type) {
    if (isReadOnly) {
        Swal.fire('โหมดอ่านอย่างเดียว', 'ไม่สามารถแก้ไขข้อมูลของภาคเรียนย้อนหลังได้', 'info');
        return;
    }
    if (isLockedDay) {
        Swal.fire('แจ้งเตือน', 'ไม่สามารถบันทึกในวันหยุดได้', 'warning');
        return;
    }
    
    let checkedClass = '';
    if (type === 'attendance') checkedClass = 'checked-attendance';
    else if (type === 'milk') checkedClass = 'checked-milk';
    else if (type === 'lunch') checkedClass = 'checked-lunch';
    else if (type === 'toothbrush') checkedClass = 'checked-toothbrush';
    
    currentStudents.forEach(student => {
        const sId = student.id;
        currentData[sId][type] = '/';
    });
    
    renderGrid();
}

async function saveData() {
    const classroomId = document.getElementById('classroom-select').value;
    const dateVal = document.getElementById('date-select').value;
    
    if (!classroomId) {
        Swal.fire('แจ้งเตือน', 'กรุณาเลือกห้องเรียนก่อนบันทึก', 'warning');
        return;
    }
    
    if (isReadOnly) {
        Swal.fire('โหมดอ่านอย่างเดียว', 'ไม่สามารถแก้ไขหรือบันทึกข้อมูลของภาคเรียนย้อนหลังได้', 'info');
        return;
    }
    
    if (isLockedDay) {
        Swal.fire('แจ้งเตือน', 'ไม่สามารถบันทึกข้อมูลในวันหยุดได้', 'warning');
        return;
    }
    
    const btn = document.getElementById('btn-save');
    const originalText = btn.innerHTML;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> กำลังบันทึก...';
    btn.disabled = true;
    
    try {
        const formData = new URLSearchParams();
        formData.append('csrf_token', window.CLASSROOM_ADMIN_CSRF || '');
        formData.append('classroom_id', classroomId);
        formData.append('date', dateVal);
        if (activeTermId) formData.append('term_id', activeTermId);
        formData.append('records', JSON.stringify(currentData));
        
        const response = await fetch(`<?= BASE_URL ?>/daily_record/save`, {
            method: 'POST',
            body: formData,
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' }
        });
        
        const data = await response.json();
        if (data.success) {
            Swal.fire({
                title: 'บันทึกสำเร็จ!',
                text: 'กิจกรรมทุกอย่างของวันนี้ถูกบันทึกเรียบร้อยแล้ว',
                icon: 'success',
                timer: 1500,
                showConfirmButton: false
            });
        } else {
            Swal.fire('ข้อผิดพลาด', data.message || 'บันทึกไม่สำเร็จ', 'error');
        }
    } catch (error) {
        console.error(error);
        Swal.fire('ข้อผิดพลาด', 'เกิดปัญหาในการเชื่อมต่อเซิร์ฟเวอร์', 'error');
    } finally {
        btn.innerHTML = originalText;
        btn.disabled = false;
    }
}
</script>
