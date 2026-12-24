<?php
/**
 * EduSync - Partial: PP5 JavaScript
 * สคริปต์ทั้งหมดสำหรับหน้า ปพ.5
 * - updateSelectColor: เปลี่ยนสี dropdown ตามคะแนน
 * - onScoreChange: คำนวณเฉลี่ยและระดับคุณภาพ real-time
 * - recalculateSummaryStats: อัปเดตสถิติ 4 การ์ด
 * - saveSingleStudent: บันทึกรายคน (AJAX)
 * - saveAllStudentsBatch: บันทึกทั้งห้อง (AJAX)
 * - setQuickScoreAll: ตั้งคะแนนเร็วทั้งห้อง
 * - filterStudentTable: ค้นหานักเรียน
 */
?>

<script>
const BASE_URL = '<?= BASE_URL ?>';
const CURRENT_CLASS = '<?= htmlspecialchars($level) ?>';
const CURRENT_ROOM = '<?= htmlspecialchars($room) ?>';
const CURRENT_CLASSROOM_ID = '<?= htmlspecialchars($selectedClassroomId) ?>';
const CURRENT_YEAR = '<?= htmlspecialchars($selectedYear) ?>';
const CURRENT_SEMESTER = '<?= htmlspecialchars($selectedSemester) ?>';
const CURRENT_EVAL_TYPE = '<?= htmlspecialchars($activeTab) ?>';
const INDICATOR_COUNT = <?= $isReading ? 5 : 8 ?>;

/**
 * เปลี่ยนสี Dropdown ตามคะแนน 0-3
 */
function updateSelectColor(select) {
    const val = parseInt(select.value);
    select.className = 'score-select py-1 px-1 rounded-lg text-center font-black text-xs border outline-none focus:ring-2 focus:ring-primary/20 transition-all cursor-pointer';
    if (val === -1) {
        select.classList.add('bg-gray-100', 'text-gray-500', 'border-gray-300');
    } else if (val === 3) {
        select.classList.add('bg-emerald-50', 'text-emerald-700', 'border-emerald-300');
    } else if (val === 2) {
        select.classList.add('bg-blue-50', 'text-blue-700', 'border-blue-300');
    } else if (val === 1) {
        select.classList.add('bg-amber-50', 'text-amber-700', 'border-amber-300');
    } else {
        select.classList.add('bg-rose-50', 'text-rose-700', 'border-rose-300');
    }
}

/**
 * คำนวณคะแนนเฉลี่ยและระดับคุณภาพรายคนเมื่อคะแนนเปลี่ยน
 */
function onScoreChange(studentId) {
    const row = document.getElementById(`row_${studentId}`);
    if (!row) return;

    const selects = row.querySelectorAll('.score-select');
    let sum = 0;
    let validCount = 0;
    selects.forEach(sel => {
        updateSelectColor(sel);
        const v = parseInt(sel.value);
        if (v >= 0) {
            sum += v;
            validCount++;
        }
    });

    // ถ้ายังไม่มีการประเมินเลย แสดง "รอการประเมิน"
    const isPending = validCount === 0;
    const avg = isPending ? -1 : (sum / validCount);
    const avgFormatted = isPending ? '-' : avg.toFixed(2);
    row.querySelector('.avg-cell').innerText = avgFormatted;

    let lvl, label, badge, res;
    if (isPending) {
        lvl = -1; label = 'รอการประเมิน'; badge = 'bg-gray-100 text-gray-500 border-gray-300'; res = 'รอการประเมิน';
    } else if (avg >= 2.51) {
        lvl = 3; label = 'ดีเยี่ยม'; badge = 'bg-emerald-50 text-emerald-700 border-emerald-200'; res = 'ผ่าน';
    } else if (avg >= 1.51) {
        lvl = 2; label = 'ดี'; badge = 'bg-blue-50 text-blue-700 border-blue-200'; res = 'ผ่าน';
    } else if (avg >= 1.00) {
        lvl = 1; label = 'ผ่าน'; badge = 'bg-amber-50 text-amber-700 border-amber-200'; res = 'ผ่าน';
    } else {
        lvl = 0; label = 'ไม่ผ่าน'; badge = 'bg-rose-50 text-rose-700 border-rose-200'; res = 'ไม่ผ่าน';
    }

    const levelDisplay = lvl >= 0 ? ` (${lvl})` : '';
    row.querySelector('.quality-cell').innerHTML = `<span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold border ${badge}">${label}${levelDisplay}</span>`;
    const resCell = row.querySelector('.result-cell');
    resCell.innerText = res;
    resCell.className = `py-3 px-3 text-center whitespace-nowrap result-cell font-bold ${res === 'ผ่าน' ? 'text-emerald-600' : (res === 'รอการประเมิน' ? 'text-gray-400' : 'text-rose-600')}`;

    recalculateSummaryStats();
}

/**
 * คำนวณสรุปสถิติภาพรวม 4 การ์ด
 */
function recalculateSummaryStats() {
    const rows = document.querySelectorAll('.student-row');
    let total = rows.length;
    let cnt3 = 0, cnt2 = 0, cnt1 = 0, cnt0 = 0, cntPass = 0;

    rows.forEach(r => {
        const text = r.querySelector('.quality-cell')?.innerText || '';
        if (text.includes('ดีเยี่ยม')) cnt3++;
        else if (text.includes('ดี')) cnt2++;
        else if (text.includes('ผ่าน') && !text.includes('ไม่ผ่าน')) cnt1++;
        else cnt0++;

        const resText = r.querySelector('.result-cell')?.innerText || '';
        if (resText.includes('ผ่าน') && !resText.includes('ไม่ผ่าน')) cntPass++;
    });

    const elL3 = document.getElementById('statLevel3');
    const elP3 = document.getElementById('statPct3');
    const elL2 = document.getElementById('statLevel2');
    const elP2 = document.getElementById('statPct2');
    const elPass = document.getElementById('statPass');
    const elPassPct = document.getElementById('statPassPct');
    const elFail = document.getElementById('statFail');

    if (elL3) elL3.innerText = cnt3;
    if (elP3) elP3.innerText = total > 0 ? ((cnt3 / total) * 100).toFixed(1) : 0;
    if (elL2) elL2.innerText = cnt2;
    if (elP2) elP2.innerText = total > 0 ? ((cnt2 / total) * 100).toFixed(1) : 0;
    if (elPass) elPass.innerText = cntPass;
    if (elPassPct) elPassPct.innerText = total > 0 ? ((cntPass / total) * 100).toFixed(1) : 0;
    if (elFail) elFail.innerText = cnt0;
}

/**
 * ให้คะแนนเร็วทุกคน (2 หรือ 3)
 */
function setQuickScoreAll(score) {
    document.querySelectorAll('.score-select').forEach(sel => {
        sel.value = score;
        updateSelectColor(sel);
    });

    document.querySelectorAll('.student-row').forEach(row => {
        const sid = row.getAttribute('data-student-id');
        if (sid) onScoreChange(sid);
    });

    Swal.fire({
        toast: true,
        position: 'top-end',
        icon: 'info',
        title: `ตั้งค่าคะแนน ${score} ให้กับนักเรียนทุกคนแล้ว (อย่าลืมกดบันทึก)`,
        showConfirmButton: false,
        timer: 2000
    });
}

/**
 * กรองค้นหาในตาราง
 */
function filterStudentTable() {
    const q = (document.getElementById('pp5SearchInput')?.value || '').toLowerCase().trim();
    document.querySelectorAll('.student-row').forEach(row => {
        const code = (row.getAttribute('data-student-code') || '').toLowerCase();
        const name = (row.getAttribute('data-student-name') || '').toLowerCase();
        if (code.includes(q) || name.includes(q)) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
}

/**
 * บันทึกคะแนนนักเรียนรายบุคคล
 */
async function saveSingleStudent(studentId) {
    const row = document.getElementById(`row_${studentId}`);
    if (!row) return;

    const studentCode = row.getAttribute('data-student-code');
    const studentName = row.getAttribute('data-student-name');

    const formData = new FormData();
    formData.append('student_id', studentId);
    formData.append('student_code', studentCode);
    formData.append('student_name', studentName);
    formData.append('class', CURRENT_CLASS);
    formData.append('room', CURRENT_ROOM);
    formData.append('classroom_id', CURRENT_CLASSROOM_ID);
    formData.append('academic_year', CURRENT_YEAR);
    formData.append('semester', CURRENT_SEMESTER);
    formData.append('eval_type', CURRENT_EVAL_TYPE);

    const selects = row.querySelectorAll('.score-select');
    selects.forEach(sel => {
        formData.append(sel.name, sel.value);
    });

    try {
        const res = await fetch(`${BASE_URL}/pp5/save`, {
            method: 'POST',
            body: formData
        });
        const data = await res.json();

        if (data.success) {
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'success',
                title: `บันทึก ปพ.5: ${studentName} สำเร็จ`,
                showConfirmButton: false,
                timer: 1500
            });
        } else {
            Swal.fire({ icon: 'error', title: 'ผิดพลาด', text: data.message });
        }
    } catch (e) {
        Swal.fire({ icon: 'error', title: 'ผิดพลาด', text: 'ไม่สามารถติดต่อเซิร์ฟเวอร์ได้' });
    }
}

/**
 * บันทึกคะแนนทั้งห้องเรียน (Batch Save)
 */
async function saveAllStudentsBatch() {
    const rows = document.querySelectorAll('.student-row');
    if (rows.length === 0) return;

    const btnTop = document.getElementById('saveAllTopBtn');
    const btnBtm = document.getElementById('saveAllBottomBtn');
    if (btnTop) { btnTop.disabled = true; btnTop.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> กำลังบันทึก...'; }
    if (btnBtm) { btnBtm.disabled = true; btnBtm.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> กำลังบันทึก...'; }

    const records = [];
    rows.forEach(row => {
        const studentId = row.getAttribute('data-student-id');
        const studentCode = row.getAttribute('data-student-code');
        const studentName = row.getAttribute('data-student-name');

        const scores = {};
        row.querySelectorAll('.score-select').forEach(sel => {
            const m = sel.name.match(/scores\[((?:char|rw)_\d+)\]/);
            if (m && m[1]) {
                scores[m[1]] = parseInt(sel.value || 3);
            }
        });

        records.push({
            student_id: studentId,
            student_code: studentCode,
            student_name: studentName,
            scores: scores
        });
    });

    try {
        const formData = new FormData();
        formData.append('class', CURRENT_CLASS);
        formData.append('room', CURRENT_ROOM);
        formData.append('academic_year', CURRENT_YEAR);
        formData.append('semester', CURRENT_SEMESTER);
        formData.append('eval_type', CURRENT_EVAL_TYPE);
        formData.append('records', JSON.stringify(records));

        const res = await fetch(`${BASE_URL}/pp5/save-batch`, {
            method: 'POST',
            body: formData
        });
        const data = await res.json();

        if (data.success) {
            Swal.fire({
                icon: 'success',
                title: 'บันทึกสำเร็จ',
                text: data.message,
                timer: 1800,
                showConfirmButton: false
            });
            const statAssessed = document.getElementById('statAssessed');
            if (statAssessed) statAssessed.innerText = records.length;
        } else {
            Swal.fire({ icon: 'error', title: 'ไม่สำเร็จ', text: data.message });
        }
    } catch (e) {
        Swal.fire({ icon: 'error', title: 'ผิดพลาด', text: 'ไม่สามารถติดต่อเซิร์ฟเวอร์ได้' });
    } finally {
        if (btnTop) { btnTop.disabled = false; btnTop.innerHTML = '<i class="fas fa-save mr-1"></i> บันทึกข้อมูลทั้งห้อง'; }
        if (btnBtm) { btnBtm.disabled = false; btnBtm.innerHTML = '<i class="fas fa-save mr-1"></i> บันทึกผลการประเมิน ปพ.5 ทั้งหมด'; }
    }
}
</script>
