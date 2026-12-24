<?php
/**
 * EduSync - View: Savings Grid
 */
$user = \App\Middleware\Auth::user();
$isAdmin = ($user['role'] ?? '') === 'admin';
?>

<div class="w-full animate-fade-in">
    <!-- Header -->
    <div class="mb-6 flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl sm:text-3xl font-black text-gray-900 tracking-tight flex items-center gap-3">
            <div class="w-10 h-10 sm:w-12 sm:h-12 bg-emerald-50 text-emerald-600 rounded-xl flex items-center justify-center shadow-sm border border-emerald-100">
                <i class="fas fa-piggy-bank"></i>
            </div>
            บันทึกการออมเงิน
        </h1>
            <p class="mt-2 text-sm sm:text-base text-gray-500 font-medium max-w-2xl">
            บันทึกและติดตามการออมเงินของนักเรียนในแต่ละวัน พร้อมสรุปยอดเงินฝากรายเดือน
            </p>
        </div>
        <div class="flex gap-3">
            <button type="button" onclick="saveSavings()" class="py-2.5 px-6 inline-flex justify-center items-center gap-x-2 text-sm font-bold rounded-xl border border-transparent bg-emerald-600 text-white hover:bg-emerald-700 hover:shadow-lg transition-all <?= !empty($isReadOnlyTerm) ? 'hidden' : '' ?>" id="btn-save">
                <i class="fas fa-save"></i> บันทึกข้อมูล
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
                <select id="classroom-select" class="block w-full py-2.5 px-4 bg-white border border-gray-200 rounded-xl text-sm focus:border-cyan-500 focus:ring-cyan-500 font-bold text-primary outline-none cursor-pointer" onchange="loadSavings()">
                    <option value="" disabled selected>-- กรุณาเลือกห้องเรียน --</option>
                    <?php foreach ($classrooms as $c): ?>
                        <option value="<?= (string)$c['_id'] ?>"><?= htmlspecialchars($c['level'] . '/' . $c['room']) ?></option>
                    <?php endforeach; ?>
                </select>
            <?php endif; ?>
        </div>
        <div class="w-full sm:w-48">
            <label class="block text-sm font-bold text-gray-700 mb-2">ประจำเดือน</label>
            <input type="month" id="month-select" value="<?= htmlspecialchars($defaultMonth ?? date('Y-m')) ?>" class="block w-full py-2.5 px-4 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:border-emerald-500 focus:ring-emerald-500 font-bold text-gray-700 outline-none" onchange="loadSavings()">
        </div>
        <div class="flex-grow flex justify-end items-center text-xs font-bold text-gray-500 gap-4 mt-2 sm:mt-0">
            <span>ระบุยอดเงินเป็นตัวเลข (บาท)</span>
        </div>
    </div>

    <!-- Main Grid -->
    <div class="bg-white rounded-3xl border border-gray-100 shadow-sm overflow-hidden relative">
        <!-- Overlay Loading -->
        <div id="grid-loading" class="absolute inset-0 bg-white/80 backdrop-blur-sm z-10 flex flex-col items-center justify-center hidden">
            <div class="animate-spin inline-block w-8 h-8 border-[3px] border-current border-t-transparent text-emerald-600 rounded-full mb-2"></div>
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
                <p class="text-sm text-gray-500">เลือกห้องเรียนและเดือนที่ต้องการ เพื่อแสดงตารางบันทึกการออมเงิน</p>
            <?php endif; ?>
        </div>

        <div class="overflow-x-auto <?= (!empty($classrooms)) ? '' : 'hidden' ?>" id="grid-container">
            <table class="min-w-full border-collapse" id="savings-table">
                <thead class="bg-gray-50/80 sticky top-0 z-0">
                    <tr id="thead-row-1">
                        <!-- Generated by JS -->
                    </tr>
                    <tr id="thead-row-2">
                        <!-- Generated by JS -->
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 bg-white" id="tbody-students">
                    <!-- Generated by JS -->
                </tbody>
                <tfoot class="bg-gray-50/80 font-bold" id="tfoot-totals">
                    <!-- Generated by JS -->
                </tfoot>
            </table>
        </div>
    </div>
</div>

<style>
/* Style for grid cells */
.att-cell {
    width: 32px;
    height: 32px;
    text-align: center;
    padding: 0;
    margin: 0;
    font-size: 12px;
    font-weight: bold;
    border: 1px solid #f3f4f6;
    outline: none;
    user-select: none;
    transition: background-color 0.1s;
    line-height: 32px;
    color: #111827;
}
.att-cell[contenteditable="true"]:hover {
    background-color: #ecfdf5;
    cursor: text;
}
.att-cell[contenteditable="true"]:focus {
    border-color: #10b981;
    box-shadow: inset 0 0 0 1px #10b981;
    z-index: 10;
    background-color: #fff;
}
.att-cell.locked {
    background-color: #e5e7eb;
    color: #9ca3af;
    pointer-events: none;
}
.att-cell.readonly-cell {
    background-color: #fafafa;
    color: #374151;
    cursor: default;
}
.att-cell:empty:before {
    content: "";
}

.table-fixed-col {
    position: sticky;
    left: 0;
    background: white;
    z-index: 5;
    border-right: 2px solid #e5e7eb;
}
.table-fixed-col-header {
    position: sticky;
    left: 0;
    z-index: 10;
    background: #f9fafb;
    border-right: 2px solid #e5e7eb;
}
.table-fixed-col-footer {
    position: sticky;
    left: 0;
    z-index: 10;
    background: #f9fafb;
    border-right: 2px solid #e5e7eb;
}
</style>

<script>
// ข้อมูลการออมเงิน
let currentSavingsData = {}; // structure: { student_id: { day: value } }
let currentStudents = [];
let currentHolidays = {};
let daysInMonth = 31;
let currentYear = 2026;
let currentMonth = 1;
let termStartDate = null;
let termEndDate = null;
let isReadOnly = <?= !empty($isReadOnlyTerm) ? 'true' : 'false' ?>;
const selectedTermId = <?= json_encode($selectedTermId ?? '') ?>;
let activeTermId = selectedTermId;

function applyReadOnlyUI() {
    const saveBtn = document.getElementById('btn-save');
    if (saveBtn) saveBtn.classList.toggle('hidden', isReadOnly);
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
                    confirmButton: 'bg-emerald-500 hover:bg-emerald-600 text-white font-bold py-2.5 px-6 rounded-xl shadow-sm transition-colors'
                }
            }).then(() => {
                classSelect.focus();
            });
        } else if (classSelect.value) {
            loadSavings();
        }
    }
});

function getDaysInMonth(year, month) {
    return new Date(year, month, 0).getDate();
}

function isWeekend(year, month, day) {
    const d = new Date(year, month - 1, day);
    const dayOfWeek = d.getDay();
    return dayOfWeek === 0 || dayOfWeek === 6; // 0 = Sunday, 6 = Saturday
}

function isOutsideTerm(year, month, day) {
    if (!termStartDate && !termEndDate) return false;
    
    const m = month.toString().padStart(2, '0');
    const d = day.toString().padStart(2, '0');
    const currentDateStr = `${year}-${m}-${d}`;
    
    if (termStartDate && currentDateStr < termStartDate) return true;
    if (termEndDate && currentDateStr > termEndDate) return true;
    
    return false;
}

async function loadSavings() {
    const classroomId = document.getElementById('classroom-select').value;
    const monthVal = document.getElementById('month-select').value;
    
    if (!classroomId) {
        document.getElementById('grid-empty').classList.remove('hidden');
        document.getElementById('grid-container').classList.add('hidden');
        return;
    }
    
    document.getElementById('grid-empty').classList.add('hidden');
    document.getElementById('grid-container').classList.remove('hidden');
    document.getElementById('grid-loading').classList.remove('hidden');
    
    const parts = monthVal.split('-');
    currentYear = parseInt(parts[0], 10);
    currentMonth = parseInt(parts[1], 10);
    daysInMonth = getDaysInMonth(currentYear, currentMonth);

    try {
        const termParam = selectedTermId ? `&term_id=${encodeURIComponent(selectedTermId)}` : '';
        const response = await fetch(`<?= BASE_URL ?>/savings/load?classroom_id=${classroomId}&month=${monthVal}${termParam}`);
        const data = await response.json();
        
        if (data.success) {
            currentStudents = data.students;
            currentSavingsData = data.savings || {};
            if (Array.isArray(currentSavingsData)) {
                currentSavingsData = Object.assign({}, currentSavingsData);
            }
            currentHolidays = data.holidays || {};
            termStartDate = data.term_start_date;
            termEndDate = data.term_end_date;
            isReadOnly = !!data.is_readonly;
            activeTermId = data.term_id || selectedTermId;
            applyReadOnlyUI();
            if (typeof window.updateTermReadOnlyBanner === 'function') {
                window.updateTermReadOnlyBanner(data);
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
    const thead1 = document.getElementById('thead-row-1');
    const thead2 = document.getElementById('thead-row-2');
    const tbody = document.getElementById('tbody-students');
    const tfoot = document.getElementById('tfoot-totals');
    
    // Clear old
    thead1.innerHTML = '';
    thead2.innerHTML = '';
    tbody.innerHTML = '';
    tfoot.innerHTML = '';
    
    // Build Header 1
    const monthNames = ["มกราคม","กุมภาพันธ์","มีนาคม","เมษายน","พฤษภาคม","มิถุนายน","กรกฎาคม","สิงหาคม","กันยายน","ตุลาคม","พฤศจิกายน","ธันวาคม"];
    let monthLabel = `เดือน ${monthNames[currentMonth-1]} พ.ศ. ${currentYear + 543}`;
    
    thead1.innerHTML = `
        <th rowspan="2" class="px-4 py-2 border-b border-gray-200 text-center text-[11px] font-black text-gray-500 uppercase tracking-widest table-fixed-col-header" style="width: 50px; min-width: 50px; max-width: 50px;">ที่</th>
        <th rowspan="2" class="px-6 py-2 border-b border-gray-200 text-start text-[11px] font-black text-gray-500 uppercase tracking-widest table-fixed-col-header" style="width: 220px; min-width: 220px; max-width: 220px; left: 45px;">ชื่อ-สกุล</th>
        <th colspan="${daysInMonth}" class="px-2 py-2 border border-gray-200 text-center text-xs font-bold text-gray-700 bg-gray-100">${monthLabel}</th>
        <th rowspan="2" class="px-2 py-2 border-b border-gray-200 text-center text-[11px] font-black text-gray-500 bg-emerald-50/50" style="width: 60px;">รวม</th>
        <th rowspan="2" class="px-2 py-2 border-b border-gray-200 text-center text-[11px] font-black text-gray-500 bg-gray-50/50">หมายเหตุ</th>
    `;
    
    // Build Header 2
    let daysHtml = '';
    const thaiDays = ['อา', 'จ', 'อ', 'พ', 'พฤ', 'ศ', 'ส'];
    for (let i = 1; i <= daysInMonth; i++) {
        const weekend = isWeekend(currentYear, currentMonth, i);
        const outOfTerm = isOutsideTerm(currentYear, currentMonth, i);
        let holidayName = currentHolidays[i] || '';
        if (outOfTerm && !holidayName) holidayName = 'ปิดเทอม';
        
        const isLocked = weekend || !!holidayName;
        
        const date = new Date(currentYear, currentMonth - 1, i);
        const dayStr = thaiDays[date.getDay()];
        
        let headerColor = isLocked ? 'bg-gray-200 text-gray-500' : 'text-gray-700';
        let onClickEvent = '';
        let cursorStyle = '';
        if (holidayName) {
            headerColor = 'bg-red-50 text-red-500';
            onClickEvent = `data-holiday="${escapeHtml(holidayName)}" onclick="showHolidayInfo(this.dataset.holiday)"`;
            cursorStyle = 'cursor-pointer hover:bg-red-100 transition-colors';
        }
        
        daysHtml += `<th class="px-1 py-1.5 border border-gray-200 text-center ${headerColor} ${cursorStyle} min-w-[32px] leading-none" title="${escapeHtml(holidayName)}" ${onClickEvent}>
            <div class="text-[11px] font-black">${i}</div>
            <div class="text-[9px] font-medium opacity-75 mt-0.5">${dayStr}</div>
        </th>`;
    }
    thead2.innerHTML = daysHtml;
    
    // Build Body
    if (currentStudents.length === 0) {
        tbody.innerHTML = `<tr><td colspan="${daysInMonth + 4}" class="py-10 text-center text-sm font-bold text-gray-500">ไม่มีนักเรียนในห้องนี้</td></tr>`;
        return;
    }
    
    currentStudents.forEach((student, index) => {
        const sId = student.id;
        if (!currentSavingsData[sId]) currentSavingsData[sId] = {};
        
        const row = document.createElement('tr');
        row.className = "hover:bg-gray-50 group";
        
        // Fixed Columns
        let html = `
            <td class="px-4 py-2 border-b border-gray-100 text-center text-xs font-medium text-gray-500 table-fixed-col group-hover:bg-gray-50" style="width: 50px; left: 0;">${index + 1}</td>
            <td class="px-6 py-2 border-b border-gray-100 whitespace-nowrap table-fixed-col group-hover:bg-gray-50" style="width: 220px; left: 45px;">
                <div class="text-sm font-bold text-gray-900">${escapeHtml(student.full_name)}</div>
            </td>
        `;
        
        // Days Columns
        for (let day = 1; day <= daysInMonth; day++) {
            const weekend = isWeekend(currentYear, currentMonth, day);
            const outOfTerm = isOutsideTerm(currentYear, currentMonth, day);
            const isLocked = weekend || !!currentHolidays[day] || outOfTerm;
            let val = currentSavingsData[sId][day];
            if (val === undefined || val === '') {
                val = '0';
            }
            
            if (isLocked) {
                html += `
                    <td class="border border-gray-100 p-0 bg-gray-100">
                        <div class="att-cell locked" data-sid="${sId}" data-day="${day}"></div>
                    </td>
                `;
            } else if (isReadOnly) {
                html += `
                    <td class="border border-gray-100 p-0">
                        <div class="att-cell readonly-cell" data-sid="${escapeHtml(sId)}" data-day="${day}">${escapeHtml(val)}</div>
                    </td>
                `;
            } else {
                html += `
                    <td class="border border-gray-100 p-0">
                        <div class="att-cell" 
                             contenteditable="true"
                             inputmode="numeric"
                             data-sid="${escapeHtml(sId)}" 
                             data-day="${day}"
                             onblur="updateValue(this)"
                             onkeydown="handleKey(event, this)">${escapeHtml(val)}</div>
                    </td>
                `;
            }
        }
        
        // Totals Columns
        html += `
            <td class="px-2 border border-gray-100 text-center text-sm font-bold text-emerald-600 bg-emerald-50/30" id="total-student-${escapeHtml(sId)}">0</td>
            <td class="px-2 border border-gray-100 text-center text-xs">
                <input type="text" class="w-full text-center outline-none bg-transparent ${isReadOnly ? 'cursor-not-allowed text-gray-600' : ''}" placeholder="${isReadOnly ? '-' : '...'}" value="${escapeHtml(currentSavingsData[sId]['remark'] || '')}" ${isReadOnly ? 'disabled' : `onblur="updateRemark(this, '${escapeHtml(sId)}')"`}>
            </td>
        `;
        
        row.innerHTML = html;
        tbody.appendChild(row);
    });

    // Build Footer (Totals)
    let tfootHtml = `
        <tr class="bg-gray-100/50">
            <td colspan="2" class="px-6 py-3 border-t border-gray-200 text-right text-sm font-black text-gray-700 table-fixed-col-footer" style="left: 0;">รวมทั้งสิ้น</td>
    `;
    for (let day = 1; day <= daysInMonth; day++) {
        tfootHtml += `<td class="border border-gray-200 px-1 py-2 text-center text-[11px] font-bold text-gray-700" id="total-day-${day}">0</td>`;
    }
    tfootHtml += `
            <td class="border border-gray-200 px-2 py-2 text-center text-sm font-black text-emerald-600 bg-emerald-100/50" id="grand-total">0</td>
            <td class="border border-gray-200 bg-gray-100/50"></td>
        </tr>
    `;
    tfoot.innerHTML = tfootHtml;

    // Initial calc
    calcAllTotals();
}

function updateValue(cell) {
    if (isReadOnly) return;
    let val = cell.innerText.trim();
    // Allow only digits
    val = val.replace(/[^0-9]/g, '');
    if (val === '') val = '0';
    cell.innerText = val; // Reflect sanitized input

    const sId = cell.getAttribute('data-sid');
    const day = cell.getAttribute('data-day');
    
    currentSavingsData[sId][day] = val;
    
    calcAllTotals();
}

function updateRemark(input, sId) {
    if (isReadOnly) return;
    currentSavingsData[sId]['remark'] = input.value;
}

function handleKey(e, cell) {
    if (isReadOnly) {
        e.preventDefault();
        return;
    }
    const key = e.key;
    
    // Allow only numbers, backspace, delete, arrows, tab
    if (!/^[0-9]$/.test(key) && !['Backspace', 'Delete', 'ArrowLeft', 'ArrowRight', 'ArrowUp', 'ArrowDown', 'Tab'].includes(key)) {
        e.preventDefault();
    }

    // Navigation
    const day = parseInt(cell.getAttribute('data-day'));
    const sId = cell.getAttribute('data-sid');
    const row = cell.closest('tr');
    
    if (key === 'ArrowRight') {
        const next = row.querySelector(`.att-cell[data-day="${day + 1}"]:not(.locked)`);
        if (next) { next.focus(); e.preventDefault(); }
    } else if (key === 'ArrowLeft') {
        const prev = row.querySelector(`.att-cell[data-day="${day - 1}"]:not(.locked)`);
        if (prev) { prev.focus(); e.preventDefault(); }
    } else if (key === 'ArrowDown') {
        const nextRow = row.nextElementSibling;
        if (nextRow) {
            const target = nextRow.querySelector(`.att-cell[data-day="${day}"]:not(.locked)`);
            if (target) { target.focus(); e.preventDefault(); }
        }
    } else if (key === 'ArrowUp') {
        const prevRow = row.previousElementSibling;
        if (prevRow) {
            const target = prevRow.querySelector(`.att-cell[data-day="${day}"]:not(.locked)`);
            if (target) { target.focus(); e.preventDefault(); }
        }
    }
}

function calcAllTotals() {
    let dayTotals = {};
    let grandTotal = 0;
    
    for (let day = 1; day <= daysInMonth; day++) dayTotals[day] = 0;

    currentStudents.forEach(student => {
        const sId = student.id;
        let studentTotal = 0;
        
        for (let day = 1; day <= daysInMonth; day++) {
            let val = parseInt(currentSavingsData[sId][day]) || 0;
            studentTotal += val;
            dayTotals[day] += val;
        }
        
        document.getElementById(`total-student-${sId}`).innerText = studentTotal || '';
        grandTotal += studentTotal;
    });

    for (let day = 1; day <= daysInMonth; day++) {
        let el = document.getElementById(`total-day-${day}`);
        if(el) el.innerText = dayTotals[day] || '';
    }
    
    document.getElementById('grand-total').innerText = grandTotal || '0';
}

async function saveSavings() {
    if (isReadOnly) {
        Swal.fire('โหมดอ่านอย่างเดียว', 'ไม่สามารถแก้ไขหรือบันทึกข้อมูลของภาคเรียนย้อนหลังได้', 'info');
        return;
    }
    const classroomId = document.getElementById('classroom-select').value;
    const monthVal = document.getElementById('month-select').value;
    
    if (!classroomId) {
        Swal.fire('แจ้งเตือน', 'กรุณาเลือกห้องเรียนก่อนบันทึก', 'warning');
        return;
    }
    
    // trigger blur on active element to ensure last edited cell is saved
    if (document.activeElement && document.activeElement.classList.contains('att-cell')) {
        document.activeElement.blur();
    }

    const btn = document.getElementById('btn-save');
    const originalText = btn.innerHTML;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> กำลังบันทึก...';
    btn.disabled = true;
    
    try {
        const formData = new URLSearchParams();
        formData.append('csrf_token', window.CLASSROOM_ADMIN_CSRF || '');
        formData.append('classroom_id', classroomId);
        formData.append('month', monthVal);
        if (activeTermId) formData.append('term_id', activeTermId);
        formData.append('records', JSON.stringify(currentSavingsData));
        
        const response = await fetch(`<?= BASE_URL ?>/savings/save`, {
            method: 'POST',
            body: formData,
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' }
        });
        
        const data = await response.json();
        if (data.success) {
            Swal.fire({
                title: 'บันทึกสำเร็จ!',
                text: 'ข้อมูลถูกบันทึกเรียบร้อยแล้ว',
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

function showHolidayInfo(holidayName) {
    Swal.fire({
        html: `
            <div class="mt-4">
                <div class="w-20 h-20 bg-red-50 text-red-500 rounded-full flex items-center justify-center mx-auto mb-5 shadow-sm border border-red-100">
                    <i class="fas fa-calendar-alt text-4xl"></i>
                </div>
                <h2 class="text-xl font-black text-gray-900 mb-2">วันหยุด</h2>
                <p class="text-gray-500 text-sm font-medium px-4">${escapeHtml(holidayName)}</p>
            </div>
        `,
        showConfirmButton: true,
        confirmButtonText: 'รับทราบ',
        customClass: {
            popup: 'rounded-3xl shadow-xl border border-gray-100',
            confirmButton: 'bg-emerald-600 hover:bg-emerald-700 text-white font-bold py-2.5 px-8 rounded-xl transition-colors mt-4 shadow-sm'
        },
        buttonsStyling: false
    });
}
</script>
