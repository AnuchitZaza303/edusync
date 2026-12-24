<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title ?? 'รายงานน้ำหนัก-ส่วนสูง') ?></title>
    <!-- TailwindCSS for styling -->
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        body {
            font-family: 'Sarabun', sans-serif;
            background-color: white;
            color: black;
            font-size: 14pt;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        
        th, td {
            border: 1px solid #000;
            padding: 6px 8px;
            text-align: center;
        }
        
        th {
            background-color: #f3f4f6 !important;
            -webkit-print-color-adjust: exact;
            font-weight: bold;
        }

        .text-left { text-align: left; }
        
        @page {
            size: A4 portrait;
            margin: 1.5cm;
        }
        
        @media print {
            body {
                background: none;
            }
            .no-print {
                display: none !important;
            }
            th {
                background-color: #f3f4f6 !important;
                -webkit-print-color-adjust: exact;
            }
        }
    </style>
</head>
<body>

    <!-- Print Controls -->
    <div class="no-print p-4 bg-gray-100 flex justify-end gap-4 border-b border-gray-300">
        <button onclick="window.close()" class="px-4 py-2 bg-gray-500 text-white rounded shadow hover:bg-gray-600 transition">ปิดหน้าต่าง</button>
        <button onclick="window.print()" class="px-4 py-2 bg-blue-600 text-white rounded shadow hover:bg-blue-700 transition">พิมพ์รายงาน</button>
    </div>

    <!-- Content -->
    <div class="max-w-[21cm] mx-auto p-4 sm:p-0 pt-8">
        
        <!-- Header -->
        <?php
            $monthNames = ['', 'มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน', 'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม'];
            $monthIndex = (int)date('n', strtotime($yearMonth . '-01'));
            $yearStr = (int)date('Y', strtotime($yearMonth . '-01')) + 543;
            $monthName = $monthNames[$monthIndex] . ' ' . $yearStr;
            $total_students = count($studentsInRoom ?? []);
        ?>
        <div class="text-center mb-6">
            <h1 class="text-2xl font-bold mb-2">รายงานน้ำหนัก - ส่วนสูง และประเมินเกณฑ์การเจริญเติบโต</h1>
            <p class="text-lg">
                ชั้น <?= htmlspecialchars($classroom['level'] ?? '') ?>/<?= htmlspecialchars($classroom['room'] ?? '') ?> 
                ประจำเดือน <?= htmlspecialchars($monthName) ?>
            </p>
            <p class="text-md mt-1">จำนวนนักเรียนทั้งหมด <?= htmlspecialchars($total_students) ?> คน</p>
        </div>

        <!-- Table -->
        <table>
            <thead>
                <tr>
                    <th rowspan="2" class="w-12">เลขที่</th>
                    <th rowspan="2" class="w-16">รหัส</th>
                    <th rowspan="2" class="text-left">ชื่อ - นามสกุล</th>
                    <th rowspan="2" class="w-16">เพศ</th>
                    <th colspan="2">อายุ</th>
                    <th rowspan="2" class="w-16">น้ำหนัก<br>(กก.)</th>
                    <th rowspan="2" class="w-16">ส่วนสูง<br>(ซม.)</th>
                    <th colspan="3">การแปลผลภาวะการเจริญเติบโต</th>
                    <th rowspan="2" class="w-24">หมายเหตุ</th>
                </tr>
                <tr>
                    <th class="w-12">ปี</th>
                    <th class="w-12">เดือน</th>
                    <th class="w-24">น้ำหนักตามเกณฑ์อายุ</th>
                    <th class="w-24">ส่วนสูงตามเกณฑ์อายุ</th>
                    <th class="w-24">น้ำหนักตามเกณฑ์ส่วนสูง</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($studentsInRoom)): ?>
                <tr>
                    <td colspan="12" class="py-8">ไม่พบข้อมูลนักเรียน</td>
                </tr>
                <?php else: ?>
                    <?php $index = 1; foreach ($studentsInRoom as $student): ?>
                    <tr>
                        <td><?= $index++ ?></td>
                        <td><?= htmlspecialchars($student['student_number'] ?? '') ?></td>
                        <td class="text-left"><?= htmlspecialchars($student['full_name'] ?? '') ?></td>
                        <td><?= htmlspecialchars($student['gender'] ?? '') ?></td>
                        <td><?= htmlspecialchars($student['age_years'] ?? '') ?></td>
                        <td><?= htmlspecialchars($student['age_months'] ?? '') ?></td>
                        <td><?= htmlspecialchars($student['weight'] ?? '-') ?></td>
                        <td><?= htmlspecialchars($student['height'] ?? '-') ?></td>
                        <td><?= htmlspecialchars($student['weight_criteria'] ?? '-') ?></td>
                        <td><?= htmlspecialchars($student['height_criteria'] ?? '-') ?></td>
                        <td><?= htmlspecialchars($student['wfh_criteria'] ?? '-') ?></td>
                        <td><?= htmlspecialchars($student['remarks'] ?? '-') ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>

        <!-- Signatures -->
        <div class="mt-16 flex justify-between px-8">
            <div class="text-center">
                <div class="mb-4">ลงชื่อ........................................................</div>
                <div>(........................................................)</div>
                <div class="mt-2">ครูประจำชั้น</div>
            </div>
            <div class="text-center">
                <div class="mb-4">ลงชื่อ........................................................</div>
                <div>(........................................................)</div>
                <div class="mt-2">ครูประจำชั้น</div>
            </div>
        </div>
        
    </div>

    <!-- Auto Print -->
    <script>
        window.addEventListener('load', function() {
            // Uncomment next line to trigger print automatically
            // setTimeout(() => window.print(), 500);
        });
    </script>
</body>
</html>
