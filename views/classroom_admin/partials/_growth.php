<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 flex items-center gap-2">
                <i class="fas fa-weight-scale text-primary"></i>
                บันทึกน้ำหนักและส่วนสูง
            </h1>
            <p class="text-sm text-gray-500 mt-1">บันทึกข้อมูลน้ำหนัก ส่วนสูง และประเมินเกณฑ์การเจริญเติบโตของนักเรียนตามเกณฑ์มาตรฐานกรมอนามัย</p>
        </div>
        
        <div class="flex items-center gap-3">
            <!-- เลือกเดือน -->
            <div class="bg-white border border-gray-200 rounded-xl px-3 py-2 flex items-center shadow-sm">
                <i class="fas fa-calendar-alt text-gray-400 mr-2"></i>
                <input type="month" id="month-picker" class="border-none bg-transparent text-sm font-bold text-gray-700 focus:ring-0 p-0 cursor-pointer" value="<?= htmlspecialchars($defaultMonth ?? date('Y-m')) ?>">
            </div>

            <!-- เลือกห้องเรียน -->
            <?php if (empty($classrooms)): ?>
            <div class="bg-gray-50 border border-gray-200 rounded-xl px-3 py-2 flex items-center shadow-sm min-w-[150px]">
                <i class="fas fa-door-open text-gray-400 mr-2"></i>
                <span class="text-sm font-bold text-gray-500">ไม่มีห้องประจำชั้น</span>
            </div>
            <input type="hidden" id="classroom-select" value="">
            <?php elseif (count($classrooms) === 1): ?>
            <div class="bg-white border border-gray-200 rounded-xl px-3 py-2 flex items-center shadow-sm min-w-[150px]">
                <i class="fas fa-door-open text-primary mr-2"></i>
                <div class="border-none bg-transparent text-sm font-bold text-gray-700 p-0 w-full">
                    <?= htmlspecialchars($classrooms[0]['level'] . '/' . $classrooms[0]['room']) ?>
                </div>
                <input type="hidden" id="classroom-select" value="<?= (string)$classrooms[0]['_id'] ?>">
            </div>
            <?php else: ?>
            <div class="bg-white border border-gray-200 rounded-xl px-3 py-2 flex items-center shadow-sm min-w-[150px]">
                <i class="fas fa-door-open text-primary mr-2"></i>
                <select id="classroom-select" class="border-none bg-transparent text-sm font-bold text-gray-700 focus:ring-0 p-0 w-full cursor-pointer">
                    <option value="" disabled selected>-- เลือกห้องเรียน --</option>
                    <?php foreach ($classrooms as $c): ?>
                        <option value="<?= $c['_id'] ?>"><?= $c['level'] ?>/<?= $c['room'] ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Main Content -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
        <!-- Top Toolbar -->
        <div class="p-4 border-b border-gray-100 flex flex-wrap justify-between items-center gap-3 bg-gray-50/50">
            <div class="flex items-center gap-4">
                <div class="text-sm font-bold text-gray-700">
                    <i class="fas fa-users text-gray-400 mr-1"></i> นักเรียนทั้งหมด <span id="total-students" class="text-primary">0</span> คน
                </div>
                <button type="button" id="btn-view-criteria" class="text-xs font-semibold text-primary bg-primary/10 hover:bg-primary/20 px-3 py-1.5 rounded-lg transition-colors flex items-center gap-1.5">
                    <i class="fas fa-circle-info"></i>
                    ดูเกณฑ์การแปลผล
                </button>
            </div>
            <?php if (!empty($classrooms)): ?>
            <div class="flex gap-2">
                <button type="button" onclick="printGrowth()" class="text-sm font-bold py-2 px-4 rounded-xl transition-colors bg-white border border-gray-200 text-gray-700 hover:bg-gray-50 hover:shadow-sm flex items-center gap-2" id="btn-print">
                    <i class="fas fa-print"></i>
                    พิมพ์
                </button>
                <button id="btn-save" class="bg-primary hover:bg-primary-dark text-white text-sm font-bold py-2 px-4 rounded-xl transition-colors shadow-sm shadow-primary/20 flex items-center gap-2 <?= !empty($isReadOnlyTerm) ? 'hidden' : '' ?>">
                    <i class="fas fa-save"></i>
                    บันทึกข้อมูล
                </button>
            </div>
            <?php endif; ?>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm whitespace-nowrap">
                <thead>
                    <tr class="bg-gray-50/80 text-gray-500 border-b border-gray-100">
                        <th class="py-3 px-4 font-bold w-16 text-center">เลขที่</th>
                        <th class="py-3 px-4 font-bold min-w-[200px]">ชื่อ - นามสกุล</th>
                        <th class="py-3 px-4 font-bold text-center w-20">เพศ</th>
                        <th class="py-3 px-4 font-bold text-center w-24">อายุ (ปี)</th>
                        <th class="py-3 px-4 font-bold text-center w-24">อายุ (เดือน)</th>
                        <th class="py-3 px-4 font-bold text-center w-24">น้ำหนัก (ก.ก.)</th>
                        <th class="py-3 px-4 font-bold text-center w-24">ส่วนสูง (ซ.ม.)</th>
                        <th class="py-3 px-4 font-bold text-center min-w-[150px]">น้ำหนักเทียบอายุ</th>
                        <th class="py-3 px-4 font-bold text-center min-w-[140px]">ส่วนสูงเทียบอายุ</th>
                        <th class="py-3 px-4 font-bold text-center min-w-[140px]">น้ำหนักเทียบส่วนสูง</th>
                        <th class="py-3 px-4 font-bold w-40">หมายเหตุ</th>
                    </tr>
                </thead>
                <tbody id="students-table-body" class="divide-y divide-gray-50 text-gray-700">
                    <!-- Data will be loaded here via JS -->
                    <tr>
                        <td colspan="11" class="py-12 text-center text-gray-400">
                            <i class="fas fa-spinner fa-spin text-2xl mb-2"></i>
                            <p>กำลังโหลดข้อมูล...</p>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const classroomSelect = document.getElementById('classroom-select');
    const monthPicker = document.getElementById('month-picker');
    const tableBody = document.getElementById('students-table-body');
    const totalStudentsSpan = document.getElementById('total-students');
    const btnSave = document.getElementById('btn-save');
    const btnViewCriteria = document.getElementById('btn-view-criteria');

    let currentStudents = [];
    let isReadOnly = <?= !empty($isReadOnlyTerm) ? 'true' : 'false' ?>;
    const selectedTermId = <?= json_encode($selectedTermId ?? '') ?>;
    let activeTermId = selectedTermId;

    function applyReadOnlyUI() {
        if (btnSave) {
            btnSave.classList.toggle('hidden', isReadOnly);
        }
    }

    // Criteria options ตามเกณฑ์สำนักโภชนาการ กรมอนามัย (2563/2564)
    const wfaOptions = [
        { value: '', label: '-' },
        { value: 'น้ำหนักมาก', label: 'น้ำหนักมาก' },
        { value: 'น้ำหนักค่อนข้างมาก', label: 'น้ำหนักค่อนข้างมาก' },
        { value: 'น้ำหนักตามเกณฑ์', label: 'น้ำหนักตามเกณฑ์' },
        { value: 'น้ำหนักค่อนข้างน้อย', label: 'น้ำหนักค่อนข้างน้อย' },
        { value: 'น้ำหนักน้อย', label: 'น้ำหนักน้อย' }
    ];

    const hfaOptions = [
        { value: '', label: '-' },
        { value: 'สูง', label: 'สูง' },
        { value: 'ค่อนข้างสูง', label: 'ค่อนข้างสูง' },
        { value: 'สูงตามเกณฑ์', label: 'สูงตามเกณฑ์' },
        { value: 'ค่อนข้างเตี้ย', label: 'ค่อนข้างเตี้ย' },
        { value: 'เตี้ย', label: 'เตี้ย' }
    ];

    const wfhOptions = [
        { value: '', label: '-' },
        { value: 'อ้วน', label: 'อ้วน' },
        { value: 'เริ่มอ้วน', label: 'เริ่มอ้วน' },
        { value: 'ท้วม', label: 'ท้วม' },
        { value: 'สมส่วน', label: 'สมส่วน' },
        { value: 'ค่อนข้างผอม', label: 'ค่อนข้างผอม' },
        { value: 'ผอม', label: 'ผอม' }
    ];

    // ข้อมูลเกณฑ์อ้างอิงการเจริญเติบโตของเด็กไทย สำนักโภชนาการ กรมอนามัย กระทรวงสาธารณสุข (กุมภาพันธ์ 2564)
    const THAI_GROWTH_DATA = {
        wfa: {
            M: {
                3: { sd_m2: 11.3, sd_m1_5: 12.0, sd_p1_5: 17.2, sd_p2: 18.3 },
                4: { sd_m2: 12.9, sd_m1_5: 13.7, sd_p1_5: 19.8, sd_p2: 21.2 },
                5: { sd_m2: 14.6, sd_m1_5: 15.5, sd_p1_5: 22.7, sd_p2: 24.4 },
                6: { sd_m2: 15.6, sd_m1_5: 16.8, sd_p1_5: 25.8, sd_p2: 28.2 },
                7: { sd_m2: 16.9, sd_m1_5: 18.0, sd_p1_5: 28.1, sd_p2: 30.5 },
                8: { sd_m2: 18.6, sd_m1_5: 20.0, sd_p1_5: 31.6, sd_p2: 34.6 },
                9: { sd_m2: 20.6, sd_m1_5: 22.3, sd_p1_5: 35.9, sd_p2: 39.8 },
                10: { sd_m2: 22.9, sd_m1_5: 24.9, sd_p1_5: 40.8, sd_p2: 45.8 },
                11: { sd_m2: 25.4, sd_m1_5: 27.9, sd_p1_5: 46.2, sd_p2: 52.3 },
                12: { sd_m2: 28.3, sd_m1_5: 31.2, sd_p1_5: 52.2, sd_p2: 59.3 },
                13: { sd_m2: 31.5, sd_m1_5: 34.8, sd_p1_5: 58.3, sd_p2: 66.2 },
                14: { sd_m2: 35.1, sd_m1_5: 38.6, sd_p1_5: 64.2, sd_p2: 72.3 },
                15: { sd_m2: 39.0, sd_m1_5: 42.5, sd_p1_5: 70.7, sd_p2: 76.7 },
                16: { sd_m2: 41.5, sd_m1_5: 45.0, sd_p1_5: 72.8, sd_p2: 78.7 },
                17: { sd_m2: 43.2, sd_m1_5: 46.7, sd_p1_5: 74.3, sd_p2: 80.1 },
                18: { sd_m2: 44.3, sd_m1_5: 47.8, sd_p1_5: 75.3, sd_p2: 81.1 },
                19: { sd_m2: 45.1, sd_m1_5: 48.8, sd_p1_5: 76.2, sd_p2: 82.0 }
            },
            F: {
                3: { sd_m2: 10.8, sd_m1_5: 11.5, sd_p1_5: 16.9, sd_p2: 18.1 },
                4: { sd_m2: 12.3, sd_m1_5: 13.1, sd_p1_5: 19.5, sd_p2: 21.0 },
                5: { sd_m2: 14.0, sd_m1_5: 15.0, sd_p1_5: 22.3, sd_p2: 24.2 },
                6: { sd_m2: 15.0, sd_m1_5: 16.3, sd_p1_5: 25.5, sd_p2: 28.5 },
                7: { sd_m2: 16.5, sd_m1_5: 17.5, sd_p1_5: 28.2, sd_p2: 30.9 },
                8: { sd_m2: 18.2, sd_m1_5: 19.4, sd_p1_5: 32.1, sd_p2: 35.8 },
                9: { sd_m2: 20.2, sd_m1_5: 21.7, sd_p1_5: 36.8, sd_p2: 41.5 },
                10: { sd_m2: 22.6, sd_m1_5: 24.4, sd_p1_5: 42.1, sd_p2: 47.9 },
                11: { sd_m2: 25.4, sd_m1_5: 27.5, sd_p1_5: 47.8, sd_p2: 54.4 },
                12: { sd_m2: 28.5, sd_m1_5: 31.0, sd_p1_5: 53.4, sd_p2: 60.3 },
                13: { sd_m2: 31.8, sd_m1_5: 34.6, sd_p1_5: 57.9, sd_p2: 64.6 },
                14: { sd_m2: 34.7, sd_m1_5: 37.6, sd_p1_5: 60.8, sd_p2: 66.8 },
                15: { sd_m2: 37.0, sd_m1_5: 39.8, sd_p1_5: 62.3, sd_p2: 67.2 },
                16: { sd_m2: 37.9, sd_m1_5: 40.6, sd_p1_5: 62.9, sd_p2: 67.8 },
                17: { sd_m2: 38.1, sd_m1_5: 40.9, sd_p1_5: 63.1, sd_p2: 67.9 },
                18: { sd_m2: 38.2, sd_m1_5: 41.0, sd_p1_5: 63.2, sd_p2: 68.0 },
                19: { sd_m2: 38.3, sd_m1_5: 41.1, sd_p1_5: 63.3, sd_p2: 68.1 }
            }
        },
        hfa: {
            M: {
                3: { sd_m2: 88.7, sd_m1_5: 91.0, sd_p1_5: 101.5, sd_p2: 103.5 },
                4: { sd_m2: 94.9, sd_m1_5: 97.5, sd_p1_5: 109.0, sd_p2: 111.3 },
                5: { sd_m2: 100.7, sd_m1_5: 103.5, sd_p1_5: 116.0, sd_p2: 118.5 },
                6: { sd_m2: 105.8, sd_m1_5: 108.0, sd_p1_5: 122.0, sd_p2: 124.4 },
                7: { sd_m2: 111.1, sd_m1_5: 113.4, sd_p1_5: 127.9, sd_p2: 130.5 },
                8: { sd_m2: 116.3, sd_m1_5: 118.8, sd_p1_5: 133.7, sd_p2: 136.5 },
                9: { sd_m2: 121.3, sd_m1_5: 124.0, sd_p1_5: 139.4, sd_p2: 142.4 },
                10: { sd_m2: 126.1, sd_m1_5: 129.0, sd_p1_5: 145.0, sd_p2: 148.2 },
                11: { sd_m2: 131.0, sd_m1_5: 134.1, sd_p1_5: 150.8, sd_p2: 154.2 },
                12: { sd_m2: 136.3, sd_m1_5: 139.6, sd_p1_5: 157.0, sd_p2: 160.7 },
                13: { sd_m2: 142.3, sd_m1_5: 145.8, sd_p1_5: 164.2, sd_p2: 168.0 },
                14: { sd_m2: 148.6, sd_m1_5: 152.3, sd_p1_5: 171.4, sd_p2: 175.1 },
                15: { sd_m2: 154.3, sd_m1_5: 157.7, sd_p1_5: 177.0, sd_p2: 180.0 },
                16: { sd_m2: 156.8, sd_m1_5: 160.0, sd_p1_5: 178.4, sd_p2: 181.2 },
                17: { sd_m2: 158.0, sd_m1_5: 161.1, sd_p1_5: 179.0, sd_p2: 181.8 },
                18: { sd_m2: 158.4, sd_m1_5: 161.5, sd_p1_5: 179.2, sd_p2: 182.0 },
                19: { sd_m2: 158.9, sd_m1_5: 161.9, sd_p1_5: 179.5, sd_p2: 182.3 }
            },
            F: {
                3: { sd_m2: 87.4, sd_m1_5: 89.8, sd_p1_5: 100.5, sd_p2: 102.7 },
                4: { sd_m2: 94.1, sd_m1_5: 96.7, sd_p1_5: 108.5, sd_p2: 110.7 },
                5: { sd_m2: 99.9, sd_m1_5: 102.5, sd_p1_5: 115.5, sd_p2: 117.9 },
                6: { sd_m2: 105.0, sd_m1_5: 107.5, sd_p1_5: 122.0, sd_p2: 124.5 },
                7: { sd_m2: 110.1, sd_m1_5: 112.9, sd_p1_5: 127.4, sd_p2: 130.0 },
                8: { sd_m2: 115.5, sd_m1_5: 118.4, sd_p1_5: 133.4, sd_p2: 136.2 },
                9: { sd_m2: 120.9, sd_m1_5: 123.9, sd_p1_5: 139.7, sd_p2: 142.8 },
                10: { sd_m2: 126.5, sd_m1_5: 129.6, sd_p1_5: 146.4, sd_p2: 149.7 },
                11: { sd_m2: 132.5, sd_m1_5: 135.6, sd_p1_5: 153.2, sd_p2: 156.6 },
                12: { sd_m2: 138.4, sd_m1_5: 141.4, sd_p1_5: 159.2, sd_p2: 162.6 },
                13: { sd_m2: 143.1, sd_m1_5: 145.9, sd_p1_5: 163.4, sd_p2: 166.7 },
                14: { sd_m2: 145.8, sd_m1_5: 148.5, sd_p1_5: 165.4, sd_p2: 168.4 },
                15: { sd_m2: 147.1, sd_m1_5: 149.7, sd_p1_5: 166.2, sd_p2: 169.1 },
                16: { sd_m2: 147.5, sd_m1_5: 150.1, sd_p1_5: 166.5, sd_p2: 169.4 },
                17: { sd_m2: 147.6, sd_m1_5: 150.2, sd_p1_5: 166.5, sd_p2: 169.4 },
                18: { sd_m2: 147.6, sd_m1_5: 150.2, sd_p1_5: 166.6, sd_p2: 169.5 },
                19: { sd_m2: 147.7, sd_m1_5: 150.2, sd_p1_5: 166.6, sd_p2: 169.5 }
            }
        },
        wfh: {
            M: {
                90: { sd_m2: 11.0, sd_m1_5: 11.5, sd_p1_5: 14.8, sd_p2: 15.6, sd_p3: 17.5 },
                95: { sd_m2: 12.0, sd_m1_5: 12.6, sd_p1_5: 16.3, sd_p2: 17.2, sd_p3: 19.3 },
                100: { sd_m2: 13.1, sd_m1_5: 13.8, sd_p1_5: 17.9, sd_p2: 18.9, sd_p3: 21.2 },
                105: { sd_m2: 14.3, sd_m1_5: 15.1, sd_p1_5: 19.7, sd_p2: 20.8, sd_p3: 23.5 },
                110: { sd_m2: 15.6, sd_m1_5: 16.5, sd_p1_5: 21.6, sd_p2: 22.9, sd_p3: 26.0 },
                115: { sd_m2: 17.0, sd_m1_5: 18.1, sd_p1_5: 23.9, sd_p2: 25.5, sd_p3: 29.2 },
                120: { sd_m2: 18.5, sd_m1_5: 19.4, sd_p1_5: 25.8, sd_p2: 27.2, sd_p3: 30.1 },
                125: { sd_m2: 19.9, sd_m1_5: 20.8, sd_p1_5: 28.3, sd_p2: 30.0, sd_p3: 33.6 },
                130: { sd_m2: 21.5, sd_m1_5: 22.6, sd_p1_5: 31.5, sd_p2: 33.4, sd_p3: 38.4 },
                135: { sd_m2: 23.8, sd_m1_5: 25.1, sd_p1_5: 35.8, sd_p2: 38.3, sd_p3: 44.6 },
                140: { sd_m2: 26.5, sd_m1_5: 28.0, sd_p1_5: 40.8, sd_p2: 44.1, sd_p3: 52.3 },
                145: { sd_m2: 29.8, sd_m1_5: 31.6, sd_p1_5: 46.8, sd_p2: 51.1, sd_p3: 61.8 },
                150: { sd_m2: 33.8, sd_m1_5: 36.0, sd_p1_5: 53.9, sd_p2: 59.3, sd_p3: 73.1 },
                155: { sd_m2: 38.4, sd_m1_5: 41.0, sd_p1_5: 62.3, sd_p2: 68.9, sd_p3: 86.4 },
                160: { sd_m2: 42.4, sd_m1_5: 45.4, sd_p1_5: 69.7, sd_p2: 77.2, sd_p3: 97.4 },
                165: { sd_m2: 46.4, sd_m1_5: 49.6, sd_p1_5: 77.2, sd_p2: 85.8, sd_p3: 108.7 },
                170: { sd_m2: 47.4, sd_m1_5: 50.8, sd_p1_5: 79.7, sd_p2: 88.8, sd_p3: 112.8 },
                175: { sd_m2: 48.0, sd_m1_5: 51.5, sd_p1_5: 81.1, sd_p2: 90.6, sd_p3: 115.3 },
                180: { sd_m2: 49.6, sd_m1_5: 53.2, sd_p1_5: 82.4, sd_p2: 92.2, sd_p3: 117.5 },
                185: { sd_m2: 52.7, sd_m1_5: 56.7, sd_p1_5: 86.9, sd_p2: 97.4, sd_p3: 124.0 }
            },
            F: {
                90: { sd_m2: 10.6, sd_m1_5: 11.2, sd_p1_5: 14.4, sd_p2: 15.2, sd_p3: 17.1 },
                95: { sd_m2: 11.5, sd_m1_5: 12.2, sd_p1_5: 15.8, sd_p2: 16.7, sd_p3: 18.8 },
                100: { sd_m2: 12.6, sd_m1_5: 13.3, sd_p1_5: 17.5, sd_p2: 18.5, sd_p3: 20.8 },
                105: { sd_m2: 13.8, sd_m1_5: 14.6, sd_p1_5: 19.3, sd_p2: 20.4, sd_p3: 23.1 },
                110: { sd_m2: 15.1, sd_m1_5: 16.0, sd_p1_5: 21.2, sd_p2: 22.5, sd_p3: 25.6 },
                115: { sd_m2: 16.5, sd_m1_5: 17.6, sd_p1_5: 23.5, sd_p2: 25.0, sd_p3: 28.7 },
                120: { sd_m2: 18.8, sd_m1_5: 19.7, sd_p1_5: 26.6, sd_p2: 28.0, sd_p3: 31.2 },
                125: { sd_m2: 20.1, sd_m1_5: 21.1, sd_p1_5: 29.4, sd_p2: 31.2, sd_p3: 35.1 },
                130: { sd_m2: 21.6, sd_m1_5: 22.8, sd_p1_5: 32.4, sd_p2: 34.5, sd_p3: 39.5 },
                135: { sd_m2: 23.2, sd_m1_5: 24.5, sd_p1_5: 35.9, sd_p2: 38.4, sd_p3: 44.7 },
                140: { sd_m2: 25.6, sd_m1_5: 27.1, sd_p1_5: 40.5, sd_p2: 43.6, sd_p3: 51.5 },
                145: { sd_m2: 28.8, sd_m1_5: 30.6, sd_p1_5: 46.1, sd_p2: 50.0, sd_p3: 60.1 },
                150: { sd_m2: 32.7, sd_m1_5: 34.9, sd_p1_5: 52.7, sd_p2: 57.5, sd_p3: 70.3 },
                155: { sd_m2: 36.5, sd_m1_5: 39.0, sd_p1_5: 57.8, sd_p2: 63.6, sd_p3: 78.5 },
                160: { sd_m2: 39.3, sd_m1_5: 42.4, sd_p1_5: 62.3, sd_p2: 68.7, sd_p3: 85.3 },
                165: { sd_m2: 41.7, sd_m1_5: 44.7, sd_p1_5: 67.3, sd_p2: 74.4, sd_p3: 92.7 },
                170: { sd_m2: 44.0, sd_m1_5: 47.2, sd_p1_5: 72.5, sd_p2: 80.2, sd_p3: 100.2 },
                175: { sd_m2: 46.0, sd_m1_5: 49.5, sd_p1_5: 77.5, sd_p2: 85.8, sd_p3: 107.0 },
                180: { sd_m2: 48.0, sd_m1_5: 51.5, sd_p1_5: 82.0, sd_p2: 91.0, sd_p3: 114.0 }
            }
        }
    };

    function interpolate(table, key) {
        const keys = Object.keys(table).map(Number).sort((a, b) => a - b);
        if (key <= keys[0]) return table[keys[0]];
        if (key >= keys[keys.length - 1]) return table[keys[keys.length - 1]];
        
        let prevK = keys[0];
        let nextK = keys[keys.length - 1];
        for (let i = 0; i < keys.length; i++) {
            if (keys[i] <= key) prevK = keys[i];
            if (keys[i] >= key) { nextK = keys[i]; break; }
        }
        if (prevK === nextK) return table[prevK];
        
        const ratio = (key - prevK) / (nextK - prevK);
        const result = {};
        for (let prop in table[prevK]) {
            result[prop] = table[prevK][prop] + ratio * (table[nextK][prop] - table[prevK][prop]);
        }
        return result;
    }

    function createSelectHtml(name, value, id, options) {
        const disabledAttr = isReadOnly ? 'disabled' : '';
        const roClass = isReadOnly ? 'bg-gray-50 text-gray-700 cursor-not-allowed' : 'bg-white hover:bg-gray-50 cursor-pointer';
        let html = `<select class="border border-gray-200 rounded-lg text-xs px-2 py-1.5 w-full ${roClass} focus:ring-primary focus:border-primary text-center font-medium transition-colors" data-id="${id}" data-field="${name}" ${disabledAttr}>`;
        options.forEach(opt => {
            const selected = (value === opt.value) ? 'selected' : '';
            html += `<option value="${opt.value}" ${selected}>${opt.label}</option>`;
        });
        html += `</select>`;
        return html;
    }

    function calculateGrowth(studentId) {
        const student = currentStudents.find(s => s.id === studentId);
        if (!student) return;
        
        let weight = parseFloat(student.weight);
        let height = parseFloat(student.height);
        let ageY = parseInt(student.age_years);
        let ageM = parseInt(student.age_months);
        let genderRaw = student.gender || '';
        let g = (genderRaw.includes('หญิง') || genderRaw === 'F' || genderRaw === 'female') ? 'F' : 'M';
        
        let ageInYears = 0;
        if (!isNaN(ageY)) {
            ageInYears = ageY + ((!isNaN(ageM) ? ageM : 0) / 12);
        }
        
        // 1. น้ำหนักตามเกณฑ์อายุ (WFA)
        if (!isNaN(weight) && weight > 0 && ageInYears >= 3) {
            let std = interpolate(THAI_GROWTH_DATA.wfa[g], ageInYears);
            if (weight > std.sd_p2) student.weight_criteria = 'น้ำหนักมาก';
            else if (weight > std.sd_p1_5) student.weight_criteria = 'น้ำหนักค่อนข้างมาก';
            else if (weight >= std.sd_m1_5) student.weight_criteria = 'น้ำหนักตามเกณฑ์';
            else if (weight >= std.sd_m2) student.weight_criteria = 'น้ำหนักค่อนข้างน้อย';
            else student.weight_criteria = 'น้ำหนักน้อย';
        } else if (isNaN(weight) || weight <= 0) {
            student.weight_criteria = '';
        }
        
        // 2. ส่วนสูงตามเกณฑ์อายุ (HFA)
        if (!isNaN(height) && height > 0 && ageInYears >= 3) {
            let std = interpolate(THAI_GROWTH_DATA.hfa[g], ageInYears);
            if (height > std.sd_p2) student.height_criteria = 'สูง';
            else if (height > std.sd_p1_5) student.height_criteria = 'ค่อนข้างสูง';
            else if (height >= std.sd_m1_5) student.height_criteria = 'สูงตามเกณฑ์';
            else if (height >= std.sd_m2) student.height_criteria = 'ค่อนข้างเตี้ย';
            else student.height_criteria = 'เตี้ย';
        } else if (isNaN(height) || height <= 0) {
            student.height_criteria = '';
        }
        
        // 3. น้ำหนักตามเกณฑ์ส่วนสูง (WFH)
        if (!isNaN(weight) && weight > 0 && !isNaN(height) && height >= 80) {
            let std = interpolate(THAI_GROWTH_DATA.wfh[g], height);
            if (weight > std.sd_p3) student.wfh_criteria = 'อ้วน';
            else if (weight > std.sd_p2) student.wfh_criteria = 'เริ่มอ้วน';
            else if (weight > std.sd_p1_5) student.wfh_criteria = 'ท้วม';
            else if (weight >= std.sd_m1_5) student.wfh_criteria = 'สมส่วน';
            else if (weight >= std.sd_m2) student.wfh_criteria = 'ค่อนข้างผอม';
            else student.wfh_criteria = 'ผอม';
        } else if (isNaN(weight) || weight <= 0 || isNaN(height) || height <= 0) {
            student.wfh_criteria = '';
        }
        
        // Update DOM selects
        const wfaSelect = document.querySelector(`select[data-id="${studentId}"][data-field="weight_criteria"]`);
        if (wfaSelect) wfaSelect.value = student.weight_criteria;
        
        const hfaSelect = document.querySelector(`select[data-id="${studentId}"][data-field="height_criteria"]`);
        if (hfaSelect) hfaSelect.value = student.height_criteria;
        
        const wfhSelect = document.querySelector(`select[data-id="${studentId}"][data-field="wfh_criteria"]`);
        if (wfhSelect) wfhSelect.value = student.wfh_criteria;
    }

    function loadData() {
        if (!classroomSelect || !monthPicker) return;
        
        const classroomId = classroomSelect.value;
        const month = monthPicker.value;
        
        if (!classroomId) {
            tableBody.innerHTML = `
                <tr>
                    <td colspan="11" class="py-12 text-center text-gray-500">
                        <i class="fas fa-ban text-2xl mb-2 text-gray-300"></i>
                        <p>ไม่มีข้อมูล เนื่องจากคุณไม่ได้เป็นครูประจำชั้น</p>
                    </td>
                </tr>
            `;
            return;
        }

        tableBody.innerHTML = `
            <tr>
                <td colspan="11" class="py-12 text-center text-gray-400">
                    <i class="fas fa-spinner fa-spin text-2xl mb-2"></i>
                    <p>กำลังโหลดข้อมูล...</p>
                </td>
            </tr>
        `;

        const termParam = selectedTermId ? `&term_id=${encodeURIComponent(selectedTermId)}` : '';
        fetch(`<?= BASE_URL ?>/growth/load?classroom_id=${classroomId}&month=${month}${termParam}`)
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    currentStudents = data.students;
                    isReadOnly = !!data.is_readonly;
                    activeTermId = data.term_id || selectedTermId;
                    applyReadOnlyUI();
                    if (typeof window.updateTermReadOnlyBanner === 'function') {
                        window.updateTermReadOnlyBanner(data);
                    }
                    totalStudentsSpan.textContent = currentStudents.length;
                    renderTable();
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'เกิดข้อผิดพลาด',
                        text: data.message || 'ไม่สามารถโหลดข้อมูลได้',
                        confirmButtonColor: '#3085d6'
                    });
                }
            })
            .catch(err => {
                console.error(err);
                Swal.fire({
                    icon: 'error',
                    title: 'เกิดข้อผิดพลาด',
                    text: 'ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้',
                    confirmButtonColor: '#3085d6'
                });
            });
    }

    function renderTable() {
        if (currentStudents.length === 0) {
            tableBody.innerHTML = `
                <tr>
                    <td colspan="11" class="py-8 text-center text-gray-500">
                        ไม่มีข้อมูลนักเรียนในห้องนี้
                    </td>
                </tr>
            `;
            return;
        }

        let html = '';
        const inputRoClass = isReadOnly ? 'bg-gray-50 text-gray-700 cursor-not-allowed' : '';
        const disabledAttr = isReadOnly ? 'disabled' : '';
        currentStudents.forEach((student, index) => {
            html += `
                <tr class="hover:bg-gray-50/50 transition-colors">
                    <td class="py-2 px-4 text-center font-medium">${index + 1}</td>
                    <td class="py-2 px-4 font-bold text-gray-900">${escapeHtml(student.full_name)}</td>
                    <td class="py-2 px-4 text-center">${escapeHtml(student.gender)}</td>
                    <td class="py-2 px-4 text-center text-gray-600 font-medium">${escapeHtml(student.age_years)}</td>
                    <td class="py-2 px-4 text-center text-gray-600 font-medium">${escapeHtml(student.age_months)}</td>
                    <td class="py-2 px-4">
                        <input type="number" step="0.1" class="border border-gray-200 rounded-lg text-sm px-2 py-1.5 w-full text-center font-bold text-gray-800 focus:ring-primary focus:border-primary ${inputRoClass}" 
                            data-id="${escapeHtml(student.id)}" data-field="weight" value="${escapeHtml(student.weight)}" placeholder="0.0" ${disabledAttr}>
                    </td>
                    <td class="py-2 px-4">
                        <input type="number" step="0.1" class="border border-gray-200 rounded-lg text-sm px-2 py-1.5 w-full text-center font-bold text-gray-800 focus:ring-primary focus:border-primary ${inputRoClass}" 
                            data-id="${escapeHtml(student.id)}" data-field="height" value="${escapeHtml(student.height)}" placeholder="0.0" ${disabledAttr}>
                    </td>
                    <td class="py-2 px-3">
                        ${createSelectHtml('weight_criteria', student.weight_criteria, escapeHtml(student.id), wfaOptions)}
                    </td>
                    <td class="py-2 px-3">
                        ${createSelectHtml('height_criteria', student.height_criteria, escapeHtml(student.id), hfaOptions)}
                    </td>
                    <td class="py-2 px-3">
                        ${createSelectHtml('wfh_criteria', student.wfh_criteria, escapeHtml(student.id), wfhOptions)}
                    </td>
                    <td class="py-2 px-4">
                        <input type="text" class="border border-gray-200 rounded-lg text-sm px-2 py-1.5 w-full focus:ring-primary focus:border-primary ${inputRoClass}" 
                            data-id="${escapeHtml(student.id)}" data-field="remarks" value="${escapeHtml(student.remarks || '')}" placeholder="-" ${disabledAttr}>
                    </td>
                </tr>
            `;
        });

        tableBody.innerHTML = html;
        
        // Add event listeners to update currentStudents array on input change
        const inputs = tableBody.querySelectorAll('input');
        inputs.forEach(input => {
            input.addEventListener('input', function() {
                const id = this.getAttribute('data-id');
                const field = this.getAttribute('data-field');
                const val = this.value;
                
                const student = currentStudents.find(s => s.id === id);
                if (student) {
                    student[field] = val;
                    if (field === 'weight' || field === 'height') {
                        calculateGrowth(id);
                    }
                }
            });
        });

        // Add event listener for manual select changes
        const selects = tableBody.querySelectorAll('select');
        selects.forEach(select => {
            select.addEventListener('change', function() {
                const id = this.getAttribute('data-id');
                const field = this.getAttribute('data-field');
                const val = this.value;
                const student = currentStudents.find(s => s.id === id);
                if (student) {
                    student[field] = val;
                }
            });
        });
    }

    function saveRecords() {
        if (isReadOnly) {
            Swal.fire('โหมดอ่านอย่างเดียว', 'ไม่สามารถแก้ไขหรือบันทึกข้อมูลของภาคเรียนย้อนหลังได้', 'info');
            return;
        }
        if (!classroomSelect || !monthPicker) return;
        
        const classroomId = classroomSelect.value;
        const month = monthPicker.value;
        
        if (!classroomId) return;

        const recordsToSave = currentStudents.map(s => ({
            student_id: s.id,
            age_years: s.age_years,
            age_months: s.age_months,
            weight: s.weight,
            height: s.height,
            weight_criteria: s.weight_criteria,
            height_criteria: s.height_criteria,
            wfh_criteria: s.wfh_criteria,
            remarks: s.remarks
        }));

        Swal.fire({
            title: 'กำลังบันทึกข้อมูล...',
            allowOutsideClick: false,
            didOpen: () => {
                Swal.showLoading();
            }
        });

        const formData = new FormData();
        formData.append('csrf_token', window.CLASSROOM_ADMIN_CSRF || '');
        formData.append('classroom_id', classroomId);
        formData.append('month', month);
        if (activeTermId) formData.append('term_id', activeTermId);
        formData.append('records', JSON.stringify(recordsToSave));

        fetch('<?= BASE_URL ?>/growth/save', {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                Swal.fire({
                    icon: 'success',
                    title: 'บันทึกสำเร็จ',
                    text: 'บันทึกข้อมูลน้ำหนักและส่วนสูงเรียบร้อยแล้ว',
                    timer: 1500,
                    showConfirmButton: false
                });
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'เกิดข้อผิดพลาด',
                    text: data.message || 'ไม่สามารถบันทึกข้อมูลได้',
                    confirmButtonColor: '#3085d6'
                });
            }
        })
        .catch(err => {
            console.error(err);
            Swal.fire({
                icon: 'error',
                title: 'เกิดข้อผิดพลาด',
                text: 'ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้',
                confirmButtonColor: '#3085d6'
            });
        });
    }

    // Modal เกณฑ์การแปลผลภาวะการเจริญเติบโต
    if (btnViewCriteria) {
        btnViewCriteria.addEventListener('click', function() {
            Swal.fire({
                title: '<span class="text-base sm:text-lg font-bold text-gray-800">เกณฑ์การแปลผลภาวะการเจริญเติบโต (สำนักโภชนาการ กรมอนามัย 2564)</span>',
                html: `
                    <div class="text-left text-xs overflow-x-auto mt-2 max-h-[70vh] p-1">
                        <div class="mb-3 p-2.5 bg-blue-50/80 border border-blue-200 rounded-lg text-blue-900 leading-relaxed">
                            <span class="font-bold"><i class="fas fa-info-circle mr-1"></i> หลักการประเมินเด็กอายุ 6 - 19 ปี (สูงดีสมส่วน):</span>
                            ใช้ดัชนี 2 ตัวหลักร่วมกัน คือ <strong>ส่วนสูงตามเกณฑ์อายุ</strong> (สูงตามเกณฑ์ขึ้นไป) และ <strong>น้ำหนักตามเกณฑ์ส่วนสูง</strong> (สมส่วน)
                        </div>
                        <table class="w-full border-collapse border border-gray-200 text-left text-[11px]">
                            <thead>
                                <tr class="bg-indigo-900 text-white font-bold text-center">
                                    <th class="border border-gray-300 p-2 w-1/4">ดัชนีบ่งชี้</th>
                                    <th class="border border-gray-300 p-2 w-1/4">จุดตัด</th>
                                    <th class="border border-gray-300 p-2 w-1/5">ภาวะการเจริญเติบโต</th>
                                    <th class="border border-gray-300 p-2">การแปลผล / ข้อบ่งชี้</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr class="bg-sky-50/50">
                                    <td rowspan="5" class="border border-gray-300 p-2 font-bold text-sky-800 text-center align-middle">น้ำหนักตามเกณฑ์อายุ<br><span class="text-[10px] text-gray-500 font-normal">(Weight for Age)</span></td>
                                    <td class="border border-gray-300 p-1.5 text-center">> +2 SD</td>
                                    <td class="border border-gray-300 p-1.5 font-semibold text-center text-amber-800">น้ำหนักมาก</td>
                                    <td class="border border-gray-300 p-1.5 text-gray-600">ยังบอกไม่ได้ว่าเด็กอ้วนหรือไม่ ต้องประเมินโดยใช้กราฟน้ำหนักตามเกณฑ์ส่วนสูง</td>
                                </tr>
                                <tr class="bg-sky-50/50">
                                    <td class="border border-gray-300 p-1.5 text-center">> +1.5 SD ถึง +2 SD</td>
                                    <td class="border border-gray-300 p-1.5 font-semibold text-center text-amber-700">น้ำหนักค่อนข้างมาก</td>
                                    <td class="border border-gray-300 p-1.5 text-gray-600">น้ำหนักอาจอยู่ในเกณฑ์เสี่ยงต่อน้ำหนักมาก ต้องประเมินโดยใช้กราฟน้ำหนักตามเกณฑ์ส่วนสูง</td>
                                </tr>
                                <tr class="bg-sky-50/50">
                                    <td class="border border-gray-300 p-1.5 text-center">+1.5 SD ถึง -1.5 SD</td>
                                    <td class="border border-gray-300 p-1.5 font-semibold text-center text-emerald-700">น้ำหนักตามเกณฑ์</td>
                                    <td class="border border-gray-300 p-1.5 text-gray-600">น้ำหนักเหมาะสมกับอายุ</td>
                                </tr>
                                <tr class="bg-sky-50/50">
                                    <td class="border border-gray-300 p-1.5 text-center">< -1.5 SD ถึง -2 SD</td>
                                    <td class="border border-gray-300 p-1.5 font-semibold text-center text-amber-700">น้ำหนักค่อนข้างน้อย</td>
                                    <td class="border border-gray-300 p-1.5 text-gray-600">น้ำหนักอาจอยู่ในเกณฑ์เสี่ยงต่อการขาดอาหาร</td>
                                </tr>
                                <tr class="bg-sky-50/50">
                                    <td class="border border-gray-300 p-1.5 text-center">< -2 SD</td>
                                    <td class="border border-gray-300 p-1.5 font-semibold text-center text-rose-700">น้ำหนักน้อย</td>
                                    <td class="border border-gray-300 p-1.5 text-gray-600">น้ำหนักอยู่ในเกณฑ์ขาดอาหาร</td>
                                </tr>

                                <tr class="bg-emerald-50/50">
                                    <td rowspan="5" class="border border-gray-300 p-2 font-bold text-emerald-800 text-center align-middle">ส่วนสูงตามเกณฑ์อายุ<br><span class="text-[10px] text-gray-500 font-normal">(Height for Age)</span></td>
                                    <td class="border border-gray-300 p-1.5 text-center">> +2 SD</td>
                                    <td class="border border-gray-300 p-1.5 font-semibold text-center text-emerald-800">สูง</td>
                                    <td class="border border-gray-300 p-1.5 text-gray-600">ส่วนสูงอยู่ในเกณฑ์ดีมาก ๆ มีการเจริญเติบโตมากกว่าเด็กทั่วไปในอายุเดียวกัน ควรส่งเสริม</td>
                                </tr>
                                <tr class="bg-emerald-50/50">
                                    <td class="border border-gray-300 p-1.5 text-center">> +1.5 SD ถึง +2 SD</td>
                                    <td class="border border-gray-300 p-1.5 font-semibold text-center text-emerald-700">ค่อนข้างสูง</td>
                                    <td class="border border-gray-300 p-1.5 text-gray-600">ส่วนสูงอยู่ในเกณฑ์ดีมาก มีการเจริญเติบโตมากกว่าเด็กทั่วไป ควรส่งเสริมให้เติบโตในระดับนี้</td>
                                </tr>
                                <tr class="bg-emerald-50/50">
                                    <td class="border border-gray-300 p-1.5 text-center">+1.5 SD ถึง -1.5 SD</td>
                                    <td class="border border-gray-300 p-1.5 font-semibold text-center text-emerald-700">สูงตามเกณฑ์</td>
                                    <td class="border border-gray-300 p-1.5 text-gray-600">ส่วนสูงเหมาะสมตามอายุ ควรส่งเสริมให้เจริญเติบโตในระดับนี้ต่อไป</td>
                                </tr>
                                <tr class="bg-emerald-50/50">
                                    <td class="border border-gray-300 p-1.5 text-center">< -1.5 SD ถึง -2 SD</td>
                                    <td class="border border-gray-300 p-1.5 font-semibold text-center text-amber-700">ค่อนข้างเตี้ย</td>
                                    <td class="border border-gray-300 p-1.5 text-gray-600">ส่วนสูงอยู่ในเกณฑ์เสี่ยงต่อการขาดอาหารเรื้อรัง เป็นการเตือนให้ระวัง</td>
                                </tr>
                                <tr class="bg-emerald-50/50">
                                    <td class="border border-gray-300 p-1.5 text-center">< -2 SD</td>
                                    <td class="border border-gray-300 p-1.5 font-semibold text-center text-rose-700">เตี้ย</td>
                                    <td class="border border-gray-300 p-1.5 text-gray-600">ส่วนสูงอยู่ในเกณฑ์ขาดอาหารเรื้อรัง ได้รับสารอาหารไม่เพียงพอเป็นเวลานาน</td>
                                </tr>

                                <tr class="bg-amber-50/50">
                                    <td rowspan="6" class="border border-gray-300 p-2 font-bold text-amber-800 text-center align-middle">น้ำหนักตามเกณฑ์ส่วนสูง<br><span class="text-[10px] text-gray-500 font-normal">(Weight for Height)</span></td>
                                    <td class="border border-gray-300 p-1.5 text-center">> +3 SD</td>
                                    <td class="border border-gray-300 p-1.5 font-semibold text-center text-rose-700">อ้วน</td>
                                    <td class="border border-gray-300 p-1.5 text-gray-600">ภาวะอ้วนชัดเจน (อ้วนระดับ 2) มีโอกาสเกิดโรคแทรกซ้อนสูง หากไม่ควบคุมน้ำหนัก</td>
                                </tr>
                                <tr class="bg-amber-50/50">
                                    <td class="border border-gray-300 p-1.5 text-center">> +2 SD ถึง +3 SD</td>
                                    <td class="border border-gray-300 p-1.5 font-semibold text-center text-amber-700">เริ่มอ้วน</td>
                                    <td class="border border-gray-300 p-1.5 text-gray-600">น้ำหนักมาก่อนเกิดภาวะอ้วนชัดเจน (อ้วนระดับ 1) มีโอกาสเกิดโรคแทรกซ้อนในอนาคต</td>
                                </tr>
                                <tr class="bg-amber-50/50">
                                    <td class="border border-gray-300 p-1.5 text-center">> +1.5 SD ถึง +2 SD</td>
                                    <td class="border border-gray-300 p-1.5 font-semibold text-center text-amber-600">ท้วม</td>
                                    <td class="border border-gray-300 p-1.5 text-gray-600">น้ำหนักอยู่ในเกณฑ์เสี่ยงต่อภาวะเริ่มอ้วน เป็นการเตือนให้ระวังการควบคุมอาหาร</td>
                                </tr>
                                <tr class="bg-amber-50/50">
                                    <td class="border border-gray-300 p-1.5 text-center">+1.5 SD ถึง -1.5 SD</td>
                                    <td class="border border-gray-300 p-1.5 font-semibold text-center text-emerald-700">สมส่วน</td>
                                    <td class="border border-gray-300 p-1.5 text-gray-600">น้ำหนักอยู่ในเกณฑ์เหมาะสมกับส่วนสูง ควรส่งเสริมให้เจริญเติบโตอยู่ในระดับนี้</td>
                                </tr>
                                <tr class="bg-amber-50/50">
                                    <td class="border border-gray-300 p-1.5 text-center">< -1.5 SD ถึง -2 SD</td>
                                    <td class="border border-gray-300 p-1.5 font-semibold text-center text-amber-700">ค่อนข้างผอม</td>
                                    <td class="border border-gray-300 p-1.5 text-gray-600">น้ำหนักอยู่ในเกณฑ์เสี่ยงต่อภาวะผอม เป็นการเตือนให้ดูแลก่อนน้ำหนักลดลงในระดับผอม</td>
                                </tr>
                                <tr class="bg-amber-50/50">
                                    <td class="border border-gray-300 p-1.5 text-center">< -2 SD</td>
                                    <td class="border border-gray-300 p-1.5 font-semibold text-center text-rose-700">ผอม</td>
                                    <td class="border border-gray-300 p-1.5 text-gray-600">น้ำหนักอยู่ในเกณฑ์ขาดอาหารฉับพลัน ได้รับสารอาหารไม่เพียงพอ</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                `,
                width: '780px',
                confirmButtonText: 'ปิดหน้าต่าง',
                confirmButtonColor: '#3085d6'
            });
        });
    }

    if (classroomSelect) {
        classroomSelect.addEventListener('change', loadData);
    }
    if (monthPicker) {
        monthPicker.addEventListener('change', loadData);
    }
    if (btnSave) {
        btnSave.addEventListener('click', saveRecords);
    }

    // Load initial data
    if (classroomSelect) {
        if (classroomSelect.tagName === 'SELECT' && !classroomSelect.value) {
            Swal.fire({
                title: 'กรุณาเลือกห้องเรียน',
                text: 'คุณเป็นครูประจำชั้นมากกว่า 1 ห้อง กรุณาเลือกห้องเรียนที่ต้องการบันทึกข้อมูลก่อนครับ',
                icon: 'info',
                confirmButtonText: 'ตกลง',
                customClass: {
                    confirmButton: 'bg-primary hover:bg-primary-dark text-white font-bold py-2.5 px-6 rounded-xl shadow-sm transition-colors'
                }
            }).then(() => {
                classroomSelect.focus();
            });
        } else if (classroomSelect.value) {
            loadData();
        }
    }
});

function printGrowth() {
    const classroomId = document.getElementById('classroom-select').value;
    const monthVal = document.getElementById('month-picker').value;
    
    if (!classroomId || !monthVal) {
        Swal.fire('แจ้งเตือน', 'กรุณาเลือกห้องเรียนและเดือนก่อนพิมพ์', 'warning');
        return;
    }

    const tid = (window.CLASSROOM_ADMIN_TERM && window.CLASSROOM_ADMIN_TERM.activeTermId) ? window.CLASSROOM_ADMIN_TERM.activeTermId : '';
    const termParam = tid ? `&term_id=${encodeURIComponent(tid)}` : '';
    window.open(`<?= BASE_URL ?>/growth/print?classroom_id=${classroomId}&month=${monthVal}${termParam}`, '_blank');
}
</script>
