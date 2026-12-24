<?php
/**
 * EduSync - View: Attendance Grid
 */
$user = \App\Middleware\Auth::user();
$isAdmin = ($user['role'] ?? '') === 'admin';
?>

<div class="w-full animate-fade-in">
    <!-- Header -->
    <div class="mb-6 flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
        <div>
            <h1 class="text-3xl font-black text-gray-900 tracking-tight flex items-center gap-3">
                <div class="w-12 h-12 bg-green-50 rounded-2xl flex items-center justify-center text-green-600 shadow-sm">
                    <i class="fas fa-clipboard-user text-2xl"></i>
                </div>
                บันทึกการมาเรียน
            </h1>
            <p class="mt-2 text-sm font-medium text-gray-600">
                บันทึกสถานะการเข้าเรียนรายวัน (<span id="att-term-label">ปีการศึกษา <?= htmlspecialchars(($selectedTerm ?? $currentTerm)['year'] ?? '-') ?>/<?= htmlspecialchars(($selectedTerm ?? $currentTerm)['semester'] ?? '-') ?></span>)
            </p>
        </div>
        <div class="flex gap-3">
            <button type="button" onclick="printAttendance()" class="py-2.5 px-6 inline-flex justify-center items-center gap-x-2 text-sm font-bold rounded-xl border border-gray-200 bg-white text-gray-700 hover:bg-gray-50 hover:shadow-sm transition-all" id="btn-print">
                <i class="fas fa-print"></i> พิมพ์
            </button>
            <button type="button" onclick="saveAttendance()" class="py-2.5 px-6 inline-flex justify-center items-center gap-x-2 text-sm font-bold rounded-xl border border-transparent bg-green-600 text-white hover:bg-green-700 hover:shadow-lg transition-all <?= !empty($isReadOnlyTerm) ? 'hidden' : '' ?>" id="btn-save">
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
                <select id="classroom-select" class="block w-full py-2.5 px-4 bg-white border border-gray-200 rounded-xl text-sm focus:border-green-500 focus:ring-green-500 font-bold text-primary outline-none cursor-pointer" onchange="loadAttendance()">
                    <option value="" disabled selected>-- กรุณาเลือกห้องเรียน --</option>
                    <?php foreach ($classrooms as $c): ?>
                        <option value="<?= (string)$c['_id'] ?>"><?= htmlspecialchars($c['level'] . '/' . $c['room']) ?></option>
                    <?php endforeach; ?>
                </select>
            <?php endif; ?>
        </div>
        <div class="w-full sm:w-48">
            <label class="block text-sm font-bold text-gray-700 mb-2">ประจำเดือน</label>
            <input type="month" id="month-select" value="<?= htmlspecialchars($defaultMonth ?? date('Y-m')) ?>" class="block w-full py-2.5 px-4 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:border-green-500 focus:ring-green-500 font-bold text-gray-700 outline-none" onchange="loadAttendance()">
        </div>
        <div class="w-full sm:w-auto flex items-end <?= !empty($isReadOnlyTerm) ? 'hidden' : '' ?>" id="btn-mark-all-wrapper">
            <button type="button" onclick="markAllPresentByDate()" class="w-full sm:w-auto py-2.5 px-5 bg-blue-50 text-blue-600 hover:bg-blue-100 border border-blue-100 rounded-xl text-sm font-bold transition-colors flex items-center justify-center gap-2 shadow-sm" title="เช็คมาเรียนให้ทุกคนแบบระบุวัน">
                <i class="fas fa-check-double"></i> เช็คมาครบรายวัน
            </button>
        </div>
        <div class="flex-grow flex justify-end items-center text-xs font-bold text-gray-500 gap-4 mt-2 sm:mt-0">
            <span class="flex items-center gap-1"><span class="w-4 h-4 bg-gray-50 border border-gray-200 rounded text-center leading-4 text-green-600">/</span> มา</span>
            <span class="flex items-center gap-1"><span class="w-4 h-4 bg-gray-50 border border-gray-200 rounded text-center leading-4 text-orange-500">ล</span> ลา</span>
            <span class="flex items-center gap-1"><span class="w-4 h-4 bg-gray-50 border border-gray-200 rounded text-center leading-4 text-blue-500">ป</span> ป่วย</span>
            <span class="flex items-center gap-1"><span class="w-4 h-4 bg-gray-50 border border-gray-200 rounded text-center leading-4 text-red-500">ข</span> ขาด</span>
            <span class="flex items-center gap-1"><span class="w-4 h-4 bg-gray-50 border border-gray-200 rounded text-center leading-4 text-yellow-500">ส</span> สาย</span>
        </div>
    </div>

    <!-- Main Grid -->
    <div class="bg-white rounded-3xl border border-gray-100 shadow-sm overflow-hidden relative">
        <!-- Overlay Loading -->
        <div id="grid-loading" class="absolute inset-0 bg-white/80 backdrop-blur-sm z-10 flex flex-col items-center justify-center hidden">
            <div class="animate-spin inline-block w-8 h-8 border-[3px] border-current border-t-transparent text-green-600 rounded-full mb-2"></div>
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
                <p class="text-sm text-gray-500">เลือกห้องเรียนและเดือนที่ต้องการ เพื่อแสดงตารางบันทึกการมาเรียน</p>
            <?php endif; ?>
        </div>

        <div class="overflow-x-auto <?= (!empty($classrooms)) ? '' : 'hidden' ?>" id="grid-container">
            <table class="min-w-full border-collapse" id="attendance-table">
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
    font-size: 13px;
    font-weight: bold;
    border: 1px solid #f3f4f6;
    outline: none;
    cursor: pointer;
    user-select: none;
    transition: background-color 0.1s;
}
.att-cell:hover:not(.locked):not(.readonly-cell) {
    background-color: #f0fdf4;
}
.att-cell.locked {
    background-color: #e5e7eb;
    color: #9ca3af;
    pointer-events: none;
}
.att-cell.readonly-cell {
    background-color: #fafafa;
    cursor: default;
}
/* Focus state for keyboard nav */
.att-cell:focus {
    border-color: #22c55e;
    box-shadow: inset 0 0 0 1px #22c55e;
    z-index: 10;
}
/* Color coding */
.att-val-มา { color: #16a34a; }
.att-val-ล { color: #f97316; }
.att-val-ป { color: #3b82f6; }
.att-val-ข { color: #ef4444; }
.att-val-ส { color: #eab308; }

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
</style>

<script>
// ข้อมูลการเข้าเรียน
let currentAttendanceData = {}; // structure: { student_id: { day: value } }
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
    const markAllWrapper = document.getElementById('btn-mark-all-wrapper');
    if (saveBtn) saveBtn.classList.toggle('hidden', isReadOnly);
    if (markAllWrapper) markAllWrapper.classList.toggle('hidden', isReadOnly);
}

// Cycle values
const ATT_VALUES = ['/', 'ล', 'ป', 'ข', 'ส', '']; 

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
                    confirmButton: 'bg-green-600 hover:bg-green-700 text-white font-bold py-2.5 px-6 rounded-xl shadow-sm transition-colors'
                }
            }).then(() => {
                classSelect.focus();
            });
        } else if (classSelect.value) {
            loadAttendance();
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

async function loadAttendance() {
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
    
    // Parse year and month
    const parts = monthVal.split('-');
    currentYear = parseInt(parts[0], 10);
    currentMonth = parseInt(parts[1], 10);
    daysInMonth = getDaysInMonth(currentYear, currentMonth);

    try {
        const termParam = selectedTermId ? `&term_id=${encodeURIComponent(selectedTermId)}` : '';
        const response = await fetch(`<?= BASE_URL ?>/attendance/load?classroom_id=${classroomId}&month=${monthVal}${termParam}`);
        const data = await response.json();
        
        if (data.success) {
            currentStudents = data.students;
            currentAttendanceData = data.attendance || {};
            if (Array.isArray(currentAttendanceData)) {
                currentAttendanceData = Object.assign({}, currentAttendanceData);
            }
            currentHolidays = data.holidays || {};
            termStartDate = data.term_start_date;
            termEndDate = data.term_end_date;
            isReadOnly = !!data.is_readonly;
            activeTermId = data.term_id || selectedTermId;
            applyReadOnlyUI();
            const termLabelEl = document.getElementById('att-term-label');
            if (termLabelEl && data.academic_year && data.semester) {
                termLabelEl.textContent = `ปีการศึกษา ${data.academic_year}/${data.semester}`;
            }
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
    
    // Clear old
    thead1.innerHTML = '';
    thead2.innerHTML = '';
    tbody.innerHTML = '';
    
    // Build Header 1 (Month label)
    const monthNames = ["มกราคม","กุมภาพันธ์","มีนาคม","เมษายน","พฤษภาคม","มิถุนายน","กรกฎาคม","สิงหาคม","กันยายน","ตุลาคม","พฤศจิกายน","ธันวาคม"];
    let monthLabel = `เดือน ${monthNames[currentMonth-1]} พ.ศ. ${currentYear + 543}`;
    
    thead1.innerHTML = `
        <th rowspan="2" class="px-4 py-2 border-b border-gray-200 text-center text-[11px] font-black text-gray-500 uppercase tracking-widest table-fixed-col-header" style="width: 50px; min-width: 50px; max-width: 50px; left: 0; z-index: 11;">ที่</th>
        <th rowspan="2" class="px-6 py-2 border-b border-gray-200 text-start text-[11px] font-black text-gray-500 uppercase tracking-widest table-fixed-col-header" style="width: 220px; min-width: 220px; max-width: 220px; left: 45px; z-index: 10;">รหัส - ชื่อ นามสกุล</th>
        <th colspan="${daysInMonth}" class="px-2 py-2 border border-gray-200 text-center text-xs font-bold text-gray-700 bg-gray-100">${monthLabel}</th>
        <th colspan="6" class="px-2 py-2 border border-gray-200 text-center text-[10px] font-black text-gray-500 bg-green-50/50">รวมยอด</th>
    `;
    
    // Build Header 2 (Days & Totals)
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
            headerColor = 'bg-red-50 text-red-500'; // ไฮไลท์วันหยุดราชการ
            onClickEvent = `data-holiday="${escapeHtml(holidayName)}" onclick="showHolidayInfo(this.dataset.holiday)"`;
            cursorStyle = 'cursor-pointer hover:bg-red-100 transition-colors';
        }
        
        daysHtml += `<th class="px-1 py-1.5 border border-gray-200 text-center ${headerColor} ${cursorStyle} min-w-[32px] leading-none" title="${escapeHtml(holidayName)}" ${onClickEvent}>
            <div class="text-[11px] font-black">${i}</div>
            <div class="text-[9px] font-medium opacity-75 mt-0.5">${dayStr}</div>
        </th>`;
    }
    
    daysHtml += `
        <th class="px-1 py-1 border border-gray-200 text-center text-[10px] font-bold text-gray-700 bg-gray-100" title="วันเปิดเรียน (รวม)">เต็ม</th>
        <th class="px-1 py-1 border border-gray-200 text-center text-[10px] font-bold text-green-600 bg-green-50" title="มา (/)">/</th>
        <th class="px-1 py-1 border border-gray-200 text-center text-[10px] font-bold text-orange-500" title="ลา (ล)">ล</th>
        <th class="px-1 py-1 border border-gray-200 text-center text-[10px] font-bold text-blue-500" title="ป่วย (ป)">ป</th>
        <th class="px-1 py-1 border border-gray-200 text-center text-[10px] font-bold text-red-500" title="ขาด (ข)">ข</th>
        <th class="px-1 py-1 border border-gray-200 text-center text-[10px] font-bold text-yellow-600" title="สาย (ส)">ส</th>
    `;
    thead2.innerHTML = daysHtml;
    
    // Calculate total opened days
    let totalOpenedDays = 0;
    for (let day = 1; day <= daysInMonth; day++) {
        const weekend = isWeekend(currentYear, currentMonth, day);
        const outOfTerm = isOutsideTerm(currentYear, currentMonth, day);
        const isLocked = weekend || !!currentHolidays[day] || outOfTerm;
        if (!isLocked) totalOpenedDays++;
    }
    
    // Build Body
    if (currentStudents.length === 0) {
        tbody.innerHTML = `<tr><td colspan="${daysInMonth + 8}" class="py-10 text-center text-sm font-bold text-gray-500">ไม่มีนักเรียนในห้องนี้</td></tr>`;
        return;
    }
    
    currentStudents.forEach((student, index) => {
        const sId = student.id;
        if (!currentAttendanceData[sId]) currentAttendanceData[sId] = {};
        
        const row = document.createElement('tr');
        row.className = "hover:bg-gray-50 group";
        
        // Fixed Columns
        let html = `
            <td class="px-4 py-2 border-b border-gray-100 text-center text-xs font-medium text-gray-500 table-fixed-col group-hover:bg-gray-50" style="width: 50px; min-width: 50px; max-width: 50px; left: 0; z-index: 6;">${index + 1}</td>
            <td class="px-6 py-2 border-b border-gray-100 whitespace-nowrap table-fixed-col group-hover:bg-gray-50" style="width: 220px; min-width: 220px; max-width: 220px; left: 45px; z-index: 5;">
                <div class="text-sm font-bold text-gray-900">${escapeHtml(student.full_name)}</div>
                <div class="text-[10px] text-gray-500 font-mono">${escapeHtml(student.student_id)}</div>
            </td>
        `;
        
        // Days Columns
        for (let day = 1; day <= daysInMonth; day++) {
            const weekend = isWeekend(currentYear, currentMonth, day);
            const outOfTerm = isOutsideTerm(currentYear, currentMonth, day);
            const isLocked = weekend || !!currentHolidays[day] || outOfTerm;
            const val = currentAttendanceData[sId][day] || '';
            
            // Map / to display green color class
            let colorClass = '';
            if(val === '/') colorClass = 'text-green-600';
            else if(val === 'ล') colorClass = 'text-orange-500';
            else if(val === 'ป') colorClass = 'text-blue-500';
            else if(val === 'ข') colorClass = 'text-red-500';
            else if(val === 'ส') colorClass = 'text-yellow-500';

            html += `
                <td class="border border-gray-100 p-0">
                    <div ${(!isLocked && !isReadOnly) ? 'tabindex="0"' : ''}
                         class="att-cell flex items-center justify-center ${isLocked ? 'locked' : (isReadOnly ? 'readonly-cell' : '')} ${colorClass}"
                         data-sid="${sId}" data-day="${day}"
                         ${(!isLocked && !isReadOnly) ? 'onclick="openDropdown(event, this)" onkeydown="handleKey(event, this)"' : ''}>${escapeHtml(val)}</div>
                </td>
            `;
        }
        
        // Totals Columns
        html += `
            <td class="px-1 border border-gray-100 text-center text-xs font-bold text-gray-700 bg-gray-50">${totalOpenedDays}</td>
            <td class="px-1 border border-gray-100 text-center text-xs font-bold text-green-600 bg-green-50/30" id="total-มา-${sId}">0</td>
            <td class="px-1 border border-gray-100 text-center text-xs font-bold text-orange-500" id="total-ล-${sId}">0</td>
            <td class="px-1 border border-gray-100 text-center text-xs font-bold text-blue-500" id="total-ป-${sId}">0</td>
            <td class="px-1 border border-gray-100 text-center text-xs font-bold text-red-500" id="total-ข-${sId}">0</td>
            <td class="px-1 border border-gray-100 text-center text-xs font-bold text-yellow-600" id="total-ส-${sId}">0</td>
        `;
        
        row.innerHTML = html;
        tbody.appendChild(row);
        
        // Initial calc
        calcTotals(sId);
    });
}

let activeCell = null;

function openDropdown(e, cell) {
    if (isReadOnly || cell.classList.contains('locked')) return;
    
    activeCell = cell;
    const dropdown = document.getElementById('att-dropdown');
    
    // Move to body to prevent parent transform from breaking fixed positioning
    if (dropdown.parentElement !== document.body) {
        document.body.appendChild(dropdown);
    }
    
    // Position the dropdown below the cell initially to calculate its height
    dropdown.classList.remove('hidden');
    const rect = cell.getBoundingClientRect();
    const dropdownHeight = dropdown.offsetHeight;
    
    // Check if it goes off the bottom of the screen
    if (rect.bottom + dropdownHeight + 5 > window.innerHeight) {
        // Position above the cell
        dropdown.style.top = (rect.top - dropdownHeight - 5) + 'px';
    } else {
        // Position below the cell
        dropdown.style.top = (rect.bottom + 5) + 'px';
    }
    
    dropdown.style.left = rect.left + 'px';
    
    e.stopPropagation();
}

function selectDropdownValue(val) {
    if (activeCell) {
        setValue(activeCell, val);
        document.getElementById('att-dropdown').classList.add('hidden');
        activeCell.focus();
    }
}

// Close dropdown when clicking outside
document.addEventListener('click', function(e) {
    const dropdown = document.getElementById('att-dropdown');
    if (dropdown && !dropdown.classList.contains('hidden')) {
        dropdown.classList.add('hidden');
    }
});

function setValue(cell, val) {
    if (isReadOnly || cell.classList.contains('locked')) return;
    
    const validValues = ['/', 'ล', 'ป', 'ข', 'ส', ''];
    if (!validValues.includes(val)) val = '';

    cell.innerText = val;
    
    // Update color
    cell.className = cell.className.replace(/text-(green|orange|blue|red|yellow)-[0-9]+/g, '');
    if(val === '/') cell.classList.add('text-green-600');
    else if(val === 'ล') cell.classList.add('text-orange-500');
    else if(val === 'ป') cell.classList.add('text-blue-500');
    else if(val === 'ข') cell.classList.add('text-red-500');
    else if(val === 'ส') cell.classList.add('text-yellow-500');
    
    // Update Data
    const sId = cell.getAttribute('data-sid');
    const day = cell.getAttribute('data-day');
    currentAttendanceData[sId][day] = val;
    
    calcTotals(sId);
}

function handleKey(e, cell) {
    if (isReadOnly || cell.classList.contains('locked')) return;
    
    const key = e.key.toLowerCase();
    
    // Mapping key
    if (key === '/' || key === 'ฝ') setValue(cell, '/'); // ฝ is / in thai layout
    else if (key === 'ล' || key === ']') setValue(cell, 'ล');
    else if (key === 'ป' || key === 'x') setValue(cell, 'ป');
    else if (key === 'ข' || key === '-') setValue(cell, 'ข');
    else if (key === 'ส' || key === 'l') setValue(cell, 'ส');
    else if (key === 'backspace' || key === 'delete' || key === ' ') setValue(cell, '');
    
    // Navigation
    const day = parseInt(cell.getAttribute('data-day'));
    const sId = cell.getAttribute('data-sid');
    const row = cell.closest('tr');
    
    if (key === 'arrowright') {
        const next = row.querySelector(`.att-cell[data-day="${day + 1}"]`);
        if (next) next.focus();
    } else if (key === 'arrowleft') {
        const prev = row.querySelector(`.att-cell[data-day="${day - 1}"]`);
        if (prev) prev.focus();
    } else if (key === 'arrowdown') {
        const nextRow = row.nextElementSibling;
        if (nextRow) {
            const target = nextRow.querySelector(`.att-cell[data-day="${day}"]`);
            if (target) target.focus();
        }
    } else if (key === 'arrowup') {
        const prevRow = row.previousElementSibling;
        if (prevRow) {
            const target = prevRow.querySelector(`.att-cell[data-day="${day}"]`);
            if (target) target.focus();
        }
    }
}

function calcTotals(sId) {
    let counts = { '/': 0, 'ล': 0, 'ป': 0, 'ข': 0, 'ส': 0 };
    const data = currentAttendanceData[sId];
    for (let day in data) {
        let val = data[day];
        if (counts[val] !== undefined) counts[val]++;
    }
    
    document.getElementById(`total-มา-${sId}`).innerText = counts['/'] || 0;
    document.getElementById(`total-ล-${sId}`).innerText = counts['ล'] || 0;
    document.getElementById(`total-ป-${sId}`).innerText = counts['ป'] || 0;
    document.getElementById(`total-ข-${sId}`).innerText = counts['ข'] || 0;
    document.getElementById(`total-ส-${sId}`).innerText = counts['ส'] || 0;
}

async function saveAttendance() {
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
        formData.append('records', JSON.stringify(currentAttendanceData));
        
        const response = await fetch(`<?= BASE_URL ?>/attendance/save`, {
            method: 'POST',
            body: formData,
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' }
        });
        
        const data = await response.json();
        if (data.success) {
            Swal.fire({
                title: 'บันทึกสำเร็จ!',
                text: 'ข้อมูลการมาเรียนถูกบันทึกเรียบร้อยแล้ว',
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

function printAttendance() {
    const classroomId = document.getElementById('classroom-select').value;
    const monthVal = document.getElementById('month-select').value;
    
    if (!classroomId) {
        Swal.fire('แจ้งเตือน', 'กรุณาเลือกห้องเรียนก่อนพิมพ์', 'warning');
        return;
    }
    
    const termParam = activeTermId ? `&term_id=${encodeURIComponent(activeTermId)}` : '';
    window.open(`<?= BASE_URL ?>/attendance/print?classroom_id=${classroomId}&month=${monthVal}${termParam}`, '_blank');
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
            confirmButton: 'bg-primary hover:bg-primary-dark text-white font-bold py-2.5 px-8 rounded-xl transition-colors mt-4 shadow-sm'
        },
        buttonsStyling: false,
        showClass: {
            popup: 'animate__animated animate__zoomIn animate__faster'
        },
        hideClass: {
            popup: 'animate__animated animate__zoomOut animate__faster'
        }
    });
}

function markAllPresentByDate() {
    if (isReadOnly) {
        Swal.fire('โหมดอ่านอย่างเดียว', 'ไม่สามารถแก้ไขข้อมูลของภาคเรียนย้อนหลังได้', 'info');
        return;
    }
    if (currentStudents.length === 0) {
        Swal.fire('แจ้งเตือน', 'ไม่มีนักเรียนในห้องนี้', 'warning');
        return;
    }

    let optionsHtml = '<select id="swal-day-select" class="w-full py-2 px-3 border border-gray-300 rounded-lg focus:ring-green-500 focus:border-green-500 text-gray-700 outline-none">';
    let validDays = 0;
    
    const today = new Date();
    const currentMonthStr = today.getFullYear() + '-' + String(today.getMonth() + 1).padStart(2, '0');
    const selectedMonth = document.getElementById('month-select').value;
    const isCurrentMonth = (currentMonthStr === selectedMonth);
    const todayDate = today.getDate();

    for (let day = 1; day <= daysInMonth; day++) {
        const weekend = isWeekend(currentYear, currentMonth, day);
        const outOfTerm = isOutsideTerm(currentYear, currentMonth, day);
        const isLocked = weekend || !!currentHolidays[day] || outOfTerm;
        if (!isLocked) {
            validDays++;
            let selected = (isCurrentMonth && day === todayDate) ? 'selected' : '';
            optionsHtml += `<option value="${day}" ${selected}>วันที่ ${day}</option>`;
        }
    }
    optionsHtml += '</select>';

    if (validDays === 0) {
        Swal.fire('แจ้งเตือน', 'ไม่มีวันเปิดเรียนในเดือนนี้', 'warning');
        return;
    }
    
    Swal.fire({
        title: 'เลือกวันที่',
        html: `
            <div class="text-left mt-2">
                <label class="block text-sm font-bold text-gray-700 mb-2">เช็ค "มาเรียน" ให้ทุกคนในวันที่:</label>
                ${optionsHtml}
            </div>
        `,
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'ตกลง',
        cancelButtonText: 'ยกเลิก',
        customClass: {
            confirmButton: 'bg-primary hover:bg-primary-dark text-white font-bold py-2.5 px-6 rounded-xl transition-colors shadow-sm',
            cancelButton: 'bg-gray-100 hover:bg-gray-200 text-gray-800 font-bold py-2.5 px-6 rounded-xl transition-colors ml-3 shadow-sm'
        },
        buttonsStyling: false,
        preConfirm: () => {
            return document.getElementById('swal-day-select').value;
        }
    }).then((result) => {
        if (result.isConfirmed) {
            const day = result.value;
            let count = 0;
            currentStudents.forEach(student => {
                const sId = student.id;
                const cell = document.querySelector(`.att-cell[data-sid="${sId}"][data-day="${day}"]`);
                if (cell && !cell.classList.contains('locked')) {
                    setValue(cell, '/');
                    count++;
                }
            });
            
            Swal.fire({
                title: 'เรียบร้อย!',
                text: `เช็คมาเรียนวันที่ ${day} ให้จำนวน ${count} คน สำเร็จ`,
                icon: 'success',
                timer: 1500,
                showConfirmButton: false
            });
        }
    });
}
</script>

<!-- Global Dropdown Menu -->
<div id="att-dropdown" class="hidden fixed z-[100] bg-white border border-gray-200 shadow-xl rounded-xl py-2 w-28 flex flex-col gap-0.5">
    <button type="button" class="w-full text-left px-4 py-2 text-sm font-bold hover:bg-gray-50 text-green-600 flex items-center justify-between" onclick="selectDropdownValue('/')">มา <span>/</span></button>
    <button type="button" class="w-full text-left px-4 py-2 text-sm font-bold hover:bg-gray-50 text-orange-500 flex items-center justify-between" onclick="selectDropdownValue('ล')">ลา <span>ล</span></button>
    <button type="button" class="w-full text-left px-4 py-2 text-sm font-bold hover:bg-gray-50 text-blue-500 flex items-center justify-between" onclick="selectDropdownValue('ป')">ป่วย <span>ป</span></button>
    <button type="button" class="w-full text-left px-4 py-2 text-sm font-bold hover:bg-gray-50 text-red-500 flex items-center justify-between" onclick="selectDropdownValue('ข')">ขาด <span>ข</span></button>
    <button type="button" class="w-full text-left px-4 py-2 text-sm font-bold hover:bg-gray-50 text-yellow-500 flex items-center justify-between" onclick="selectDropdownValue('ส')">สาย <span>ส</span></button>
    <hr class="my-1 border-gray-100">
    <button type="button" class="w-full text-left px-4 py-2 text-sm font-medium hover:bg-gray-50 text-gray-500" onclick="selectDropdownValue('')">ล้างข้อมูล</button>
</div>
