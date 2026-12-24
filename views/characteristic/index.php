<?php
/**
 * EduSync - View: ตัวชี้วัดคุณลักษณะอันพึงประสงค์ (Desired Characteristics Indicators)
 * เมนูฝ่ายวิชาการ อิงตามหลักสูตรแกนกลางการศึกษาขั้นพื้นฐาน พ.ศ. 2551 (ฉบับปรับปรุง 2560)
 * กำหนดข้อตัวชี้วัด พฤติกรรมบ่งชี้ และเกณฑ์การประเมินเพื่อให้ครูประจำชั้นนำไปใช้ในเอกสาร ปพ.5
 */

$user = \App\Middleware\Auth::user();
?>

<div class="w-full animate-fade-in space-y-6 pb-12">
    <!-- Header -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 bg-white p-6 rounded-2xl border border-gray-100 shadow-[0_4px_20px_rgb(0,0,0,0.03)]">
        <div>
            <div class="flex items-center gap-3">
                <div class="w-12 h-12 bg-gradient-to-tr from-primary to-indigo-600 rounded-2xl flex items-center justify-center text-white shadow-md shadow-primary/20">
                    <i class="fas fa-award text-xl"></i>
                </div>
                <div>
                    <h1 class="text-2xl font-black text-gray-900 tracking-tight flex items-center gap-2">
                        ตัวชี้วัดคุณลักษณะอันพึงประสงค์
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-primary/10 text-primary border border-primary/20">
                            ฝ่ายวิชาการ
                        </span>
                    </h1>
                    <p class="text-sm text-gray-500 font-medium mt-0.5">
                        อิงตามหลักสูตรแกนกลางการศึกษาขั้นพื้นฐาน พ.ศ. 2551 (ฉบับปรับปรุง 2560) สำหรับครูประจำชั้นนำไปประเมินในเอกสาร ปพ.5
                    </p>
                </div>
            </div>
        </div>
        
        <div class="flex flex-wrap items-center gap-2.5">
            <button type="button" onclick="confirmResetDefaults()" class="py-2.5 px-4 inline-flex items-center gap-x-2 text-sm font-bold rounded-xl border border-indigo-200 bg-indigo-50 text-indigo-700 hover:bg-indigo-100 hover:border-indigo-300 shadow-sm transition-all duration-200" title="คืนค่าตัวชี้วัดมาตรฐานกระทรวงศึกษาธิการ">
                <i class="fas fa-rotate-left text-indigo-600"></i> โหลดมาตรฐานหลักสูตร 2551
            </button>
            <button type="button" onclick="window.print()" class="py-2.5 px-4 inline-flex items-center gap-x-2 text-sm font-bold rounded-xl border border-gray-200 bg-white text-gray-700 hover:bg-gray-50 hover:border-gray-300 shadow-sm transition-all duration-200">
                <i class="fas fa-print text-gray-500"></i> พิมพ์โครงสร้างตัวชี้วัด
            </button>
            <?php if (\App\Middleware\Auth::isHomeroomTeacherOrAdmin()): ?>
            <a href="<?= BASE_URL ?>/pp5" class="py-2.5 px-4 inline-flex items-center gap-x-2 text-sm font-bold rounded-xl border border-transparent bg-gradient-to-r from-emerald-600 to-teal-600 text-white hover:shadow-lg hover:shadow-emerald-500/25 hover:scale-[1.02] active:scale-[0.98] transition-all duration-200">
                <i class="fas fa-clipboard-check"></i> ไปที่บันทึก ปพ.5
            </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Curriculum Banner -->
    <div class="bg-gradient-to-r from-slate-900 via-indigo-950 to-primary text-white p-5 sm:p-6 rounded-2xl shadow-xl shadow-slate-900/10 flex flex-col lg:flex-row lg:items-center justify-between gap-5 relative overflow-hidden">
        <div class="absolute -right-10 -bottom-10 w-48 h-48 bg-white/5 rounded-full blur-2xl pointer-events-none"></div>

        <div class="flex items-center gap-4 relative z-10">
            <div class="w-12 h-12 rounded-2xl bg-white/10 backdrop-blur-md flex items-center justify-center text-white text-xl border border-white/10 shrink-0">
                <i class="fas fa-book-bookmark"></i>
            </div>
            <div>
                <span class="text-[11px] font-black uppercase tracking-wider text-indigo-300">
                    <i class="fas fa-certificate mr-1"></i> มาตรฐานการประเมินตามหลักสูตร
                </span>
                <h2 class="text-xl sm:text-2xl font-black mt-1 tracking-tight">
                    คุณลักษณะอันพึงประสงค์ 8 ประการ
                </h2>
                <p class="text-xs text-indigo-200/80 mt-0.5 font-medium">
                    มุ่งพัฒนาผู้เรียนให้มีคุณธรรม จริยธรรม ค่านิยมที่พึงประสงค์ สามารถอยู่ร่วมกับผู้อื่นในสังคมได้อย่างมีความสุขในฐานะพลเมืองไทยและพลโลก
                </p>
            </div>
        </div>

        <div class="flex items-center gap-2 relative z-10 bg-white/10 backdrop-blur-md px-4 py-2.5 rounded-xl border border-white/15 text-xs">
            <i class="fas fa-check-double text-emerald-400 text-sm"></i>
            <span>ครอบคลุม <b>8 คุณลักษณะ 17 ตัวชี้วัด</b></span>
        </div>
    </div>

    <!-- Quality Scale Cards (เกณฑ์การตัดสินระดับคุณภาพ) -->
    <div class="space-y-2">
        <h3 class="text-xs font-bold text-gray-500 uppercase tracking-wider px-1">
            <i class="fas fa-sliders mr-1 text-primary"></i> เกณฑ์การตัดสินระดับคุณภาพคุณลักษณะอันพึงประสงค์ (ระดับผลการประเมิน 0 - 3)
        </h3>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <?php foreach ($qualityLevels as $lvl => $q): ?>
                <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-[0_4px_20px_rgb(0,0,0,0.03)] flex flex-col justify-between space-y-3">
                    <div class="flex items-center justify-between">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-xl text-xs font-black border <?= $q['badge'] ?>">
                            ระดับ <?= $lvl ?> (<?= $q['label'] ?>)
                        </span>
                        <span class="font-mono text-xs font-black text-gray-400">
                            <?= $q['score_range'] ?>
                        </span>
                    </div>
                    <p class="text-xs text-gray-600 font-medium leading-relaxed">
                        <?= htmlspecialchars($q['description']) ?>
                    </p>
                    <div class="pt-2 border-t border-gray-50 flex items-center justify-between text-[11px] font-bold text-gray-400">
                        <span>ผลสรุป: <b class="<?= $lvl > 0 ? 'text-emerald-600' : 'text-rose-600' ?>"><?= $lvl > 0 ? 'ผ่านเกณฑ์' : 'ไม่ผ่าน' ?></b></span>
                        <span class="font-mono"><?= $q['symbol'] ?></span>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- 8 Characteristics List Cards -->
    <div class="space-y-4">
        <div class="flex items-center justify-between px-1">
            <h3 class="text-xs font-bold text-gray-500 uppercase tracking-wider">
                <i class="fas fa-list-check mr-1 text-primary"></i> รายละเอียดคุณลักษณะและตัวชี้วัดย่อยทั้ง 8 ข้อ
            </h3>
            <span class="text-xs text-gray-400">คลิกปุ่ม "แก้ไข" เพื่อปรับข้อความตัวชี้วัดหรือพฤติกรรมบ่งชี้</span>
        </div>

        <div class="grid grid-cols-1 gap-5">
            <?php foreach ($characteristics as $char): 
                $cid = (string) $char['_id'];
                $cNum = $char['number'] ?? 1;
                $cName = $char['name'] ?? '';
                $cTarget = $char['target'] ?? '';
                $cIcon = $char['icon'] ?? 'fa-award';
                $cColor = $char['color'] ?? 'indigo';
                $indicators = $char['indicators'] ?? [];
            ?>
                <div class="bg-white rounded-3xl border border-gray-100 shadow-[0_4px_20px_rgb(0,0,0,0.03)] overflow-hidden transition-all duration-200 hover:shadow-lg">
                    <!-- Top Bar -->
                    <div class="p-5 border-b border-gray-100 bg-gray-50/50 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="flex items-start sm:items-center gap-3.5">
                            <div class="w-11 h-11 rounded-2xl bg-primary/10 text-primary border border-primary/20 flex items-center justify-center text-lg font-black shrink-0">
                                <?= $cNum ?>
                            </div>
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="px-2 py-0.5 rounded-md text-[10px] font-mono font-bold bg-gray-200/80 text-gray-700">
                                        <?= htmlspecialchars($char['code'] ?? "CHAR-0{$cNum}") ?>
                                    </span>
                                    <h3 class="text-lg font-black text-gray-900 tracking-tight">
                                        ข้อที่ <?= $cNum ?>: <?= htmlspecialchars($cName) ?>
                                    </h3>
                                </div>
                                <p class="text-xs text-gray-500 mt-1 font-medium max-w-3xl">
                                    <b>เป้าหมาย/นิยาม:</b> <?= htmlspecialchars($cTarget) ?>
                                </p>
                            </div>
                        </div>

                        <div class="flex items-center gap-2 self-end sm:self-center shrink-0">
                            <button type="button" onclick="openEditModal('<?= $cid ?>')" class="py-2 px-3.5 rounded-xl border border-gray-200 bg-white text-gray-700 hover:text-primary hover:border-primary/40 font-bold text-xs shadow-sm transition-all flex items-center gap-1.5">
                                <i class="fas fa-pen text-xs"></i> แก้ไขข้อความ
                            </button>
                        </div>
                    </div>

                    <!-- Indicators Table -->
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr class="bg-gray-50/30 border-b border-gray-100 text-gray-500 font-bold uppercase tracking-wider">
                                    <th class="py-3 px-5 w-28">ตัวชี้วัด</th>
                                    <th class="py-3 px-5 w-72">ชื่อตัวชี้วัด</th>
                                    <th class="py-3 px-5">พฤติกรรมบ่งชี้สำคัญ (ระดับการปฏิบัติ)</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 font-medium text-gray-800">
                                <?php foreach ($indicators as $ind): ?>
                                    <tr class="hover:bg-indigo-50/30 transition-colors">
                                        <td class="py-3.5 px-5 font-mono font-bold text-primary whitespace-nowrap">
                                            ตัวชี้วัด <?= htmlspecialchars($ind['code'] ?? '-') ?>
                                        </td>
                                        <td class="py-3.5 px-5 font-bold text-gray-900">
                                            <?= htmlspecialchars($ind['name'] ?? '-') ?>
                                        </td>
                                        <td class="py-3.5 px-5 text-gray-600 leading-relaxed">
                                            <?= htmlspecialchars($ind['behavior'] ?? '-') ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- ============================================= -->
<!-- MODAL: แก้ไขตัวชี้วัด (Edit Indicator Modal) -->
<!-- ============================================= -->
<div id="editCharModal" class="fixed inset-0 z-50 hidden overflow-y-auto bg-slate-900/60 backdrop-blur-sm transition-opacity duration-300 flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-3xl w-full shadow-2xl border border-gray-100 overflow-hidden transform transition-all duration-300 scale-95 opacity-0 flex flex-col max-h-[90vh]" id="editCharModalContent">
        <!-- Modal Header -->
        <div class="px-6 py-5 bg-gradient-to-r from-slate-900 via-indigo-950 to-primary text-white flex items-center justify-between shrink-0">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-white/10 flex items-center justify-center text-white text-lg border border-white/10">
                    <i class="fas fa-award"></i>
                </div>
                <div>
                    <h3 class="text-lg font-black text-white tracking-tight" id="modalCharTitle">แก้ไขตัวชี้วัด</h3>
                    <p class="text-xs text-indigo-200">ปรับปรุงคำอธิบายเป้าหมายและพฤติกรรมบ่งชี้</p>
                </div>
            </div>
            <button type="button" onclick="closeEditModal()" class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center text-sm transition-colors">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <!-- Modal Form -->
        <form id="editCharForm" onsubmit="saveCharForm(event)" class="flex-1 overflow-y-auto p-6 space-y-4">
            <input type="hidden" name="id" id="edit_char_id" value="">

            <div class="space-y-1">
                <label class="text-xs font-bold text-gray-700">เป้าหมาย / นิยามคุณลักษณะ</label>
                <textarea name="target" id="edit_char_target" rows="3" class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs font-medium focus:bg-white focus:border-primary focus:ring-2 focus:ring-primary/10 outline-none leading-relaxed" required></textarea>
            </div>

            <div class="space-y-3 pt-2">
                <div class="flex items-center justify-between border-b border-gray-100 pb-2">
                    <h4 class="text-xs font-bold text-gray-700 uppercase tracking-wider">
                        ตัวชี้วัดย่อยและพฤติกรรมบ่งชี้
                    </h4>
                </div>

                <div id="indicatorsContainer" class="space-y-4">
                    <!-- Populated via JavaScript -->
                </div>
            </div>

            <!-- Footer Buttons -->
            <div class="pt-4 border-t border-gray-100 flex items-center justify-end gap-2.5 shrink-0">
                <button type="button" onclick="closeEditModal()" class="py-2.5 px-4 rounded-xl border border-gray-200 bg-white text-gray-700 hover:bg-gray-50 font-bold text-xs transition-all">
                    ยกเลิก
                </button>
                <button type="submit" id="submitCharBtn" class="py-2.5 px-6 rounded-xl bg-gradient-to-r from-primary to-indigo-600 text-white font-bold text-xs shadow-md shadow-primary/20 hover:shadow-lg transition-all flex items-center gap-1.5">
                    <i class="fas fa-save"></i> บันทึกการเปลี่ยนแปลง
                </button>
            </div>
        </form>
    </div>
</div>

<script>
const BASE_URL = '<?= BASE_URL ?>';

/**
 * เปิด Modal แก้ไข
 */
async function openEditModal(id) {
    try {
        const res = await fetch(`${BASE_URL}/characteristic/get?id=${encodeURIComponent(id)}`);
        const data = await res.json();

        if (!data.success || !data.data) {
            Swal.fire({ icon: 'error', title: 'ผิดพลาด', text: data.message || 'ไม่สามารถโหลดข้อมูลได้' });
            return;
        }

        const char = data.data;
        document.getElementById('edit_char_id').value = id;
        document.getElementById('modalCharTitle').innerText = `ข้อที่ ${char.number}: ${char.name}`;
        document.getElementById('edit_char_target').value = char.target || '';

        const container = document.getElementById('indicatorsContainer');
        container.innerHTML = '';

        const indicators = char.indicators || [];
        indicators.forEach((ind, idx) => {
            const div = document.createElement('div');
            div.className = 'p-4 rounded-2xl bg-gray-50 border border-gray-200/80 space-y-2';
            div.innerHTML = `
                <div class="grid grid-cols-1 sm:grid-cols-4 gap-2">
                    <div class="space-y-1">
                        <label class="text-[11px] font-bold text-gray-500">รหัสตัวชี้วัด</label>
                        <input type="text" name="indicator_code[]" value="${ind.code || ''}" class="w-full px-3 py-2 bg-white border border-gray-200 rounded-xl text-xs font-mono font-bold" required>
                    </div>
                    <div class="sm:col-span-3 space-y-1">
                        <label class="text-[11px] font-bold text-gray-500">ชื่อตัวชี้วัด</label>
                        <input type="text" name="indicator_name[]" value="${ind.name || ''}" class="w-full px-3 py-2 bg-white border border-gray-200 rounded-xl text-xs font-bold" required>
                    </div>
                </div>
                <div class="space-y-1">
                    <label class="text-[11px] font-bold text-gray-500">พฤติกรรมบ่งชี้สำคัญ</label>
                    <textarea name="indicator_behavior[]" rows="2" class="w-full px-3 py-2 bg-white border border-gray-200 rounded-xl text-xs font-medium leading-relaxed" required>${ind.behavior || ''}</textarea>
                </div>
            `;
            container.appendChild(div);
        });

        const modal = document.getElementById('editCharModal');
        const content = document.getElementById('editCharModalContent');
        modal.classList.remove('hidden');
        setTimeout(() => {
            content.classList.remove('scale-95', 'opacity-0');
            content.classList.add('scale-100', 'opacity-100');
        }, 10);
    } catch (e) {
        Swal.fire({ icon: 'error', title: 'ผิดพลาด', text: 'ไม่สามารถติดต่อเซิร์ฟเวอร์ได้' });
    }
}

/**
 * ปิด Modal
 */
function closeEditModal() {
    const modal = document.getElementById('editCharModal');
    const content = document.getElementById('editCharModalContent');
    content.classList.remove('scale-100', 'opacity-100');
    content.classList.add('scale-95', 'opacity-0');
    setTimeout(() => { modal.classList.add('hidden'); }, 200);
}

/**
 * บันทึกฟอร์มแก้ไขตัวชี้วัด
 */
async function saveCharForm(e) {
    e.preventDefault();
    const btn = document.getElementById('submitCharBtn');
    const origHtml = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> กำลังบันทึก...';

    const formData = new FormData(document.getElementById('editCharForm'));

    try {
        const res = await fetch(`${BASE_URL}/characteristic/update`, {
            method: 'POST',
            body: formData
        });
        const data = await res.json();

        if (data.success) {
            Swal.fire({
                icon: 'success',
                title: 'สำเร็จ',
                text: data.message,
                timer: 1500,
                showConfirmButton: false
            }).then(() => {
                window.location.reload();
            });
        } else {
            Swal.fire({ icon: 'error', title: 'ไม่สำเร็จ', text: data.message || 'เกิดข้อผิดพลาด' });
            btn.disabled = false;
            btn.innerHTML = origHtml;
        }
    } catch (err) {
        Swal.fire({ icon: 'error', title: 'ผิดพลาด', text: 'ไม่สามารถติดต่อเซิร์ฟเวอร์ได้' });
        btn.disabled = false;
        btn.innerHTML = origHtml;
    }
}

/**
 * คืนค่ามาตรฐานกระทรวงศึกษาธิการ
 */
function confirmResetDefaults() {
    Swal.fire({
        title: 'คืนค่ามาตรฐานหลักสูตรแกนกลาง 2551?',
        text: 'ระบบจะคืนค่าคุณลักษณะและตัวชี้วัดทั้ง 8 ข้อตามมาตรฐานกระทรวงศึกษาธิการ (ฉบับปรับปรุง 2560)',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#4f46e5',
        cancelButtonColor: '#6b7280',
        confirmButtonText: 'คืนค่ามาตรฐาน',
        cancelButtonText: 'ยกเลิก'
    }).then(async (result) => {
        if (result.isConfirmed) {
            Swal.fire({ title: 'กำลังประมวลผล...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });
            try {
                const res = await fetch(`${BASE_URL}/characteristic/seed-defaults`, { method: 'POST' });
                const data = await res.json();
                if (data.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'สำเร็จ',
                        text: data.message,
                        timer: 1500,
                        showConfirmButton: false
                    }).then(() => window.location.reload());
                } else {
                    Swal.fire({ icon: 'error', title: 'ผิดพลาด', text: data.message });
                }
            } catch (e) {
                Swal.fire({ icon: 'error', title: 'ผิดพลาด', text: 'ไม่สามารถติดต่อเซิร์ฟเวอร์ได้' });
            }
        }
    });
}
</script>
