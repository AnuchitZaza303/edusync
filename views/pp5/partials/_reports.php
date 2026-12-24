<?php
/**
 * 8 แบบรายงาน ปพ.5
 */

$reports = [
    [
        'id' => 'cover',
        'title' => 'หน้าปก ปพ.5',
        'desc' => 'ปกสมุดบันทึกผลการเรียน ข้อมูลโรงเรียนและนักเรียน',
        'icon' => 'fa-book-open',
        'color' => 'indigo'
    ],
    [
        'id' => 'attendance',
        'title' => 'แบบบันทึกเวลาเรียน',
        'desc' => 'รายงานการมาเรียน ขาด ลา มาสาย ของนักเรียนทั้งหมด',
        'icon' => 'fa-clock',
        'color' => 'blue'
    ],
    [
        'id' => 'scores',
        'title' => 'แบบบันทึกผลการเรียนรายวิชา',
        'desc' => 'คะแนนระหว่างเรียน ปลายภาค และระดับผลการเรียน',
        'icon' => 'fa-graduation-cap',
        'color' => 'emerald'
    ],
    [
        'id' => 'reading',
        'title' => 'แบบประเมินการอ่าน คิดวิเคราะห์ฯ',
        'desc' => 'ผลการประเมินการอ่าน คิดวิเคราะห์ และเขียนสื่อความ',
        'icon' => 'fa-book-reader',
        'color' => 'amber'
    ],
    [
        'id' => 'characteristic',
        'title' => 'แบบประเมินคุณลักษณะฯ',
        'desc' => 'ผลการประเมินคุณลักษณะอันพึงประสงค์ 8 ประการ',
        'icon' => 'fa-star',
        'color' => 'rose'
    ],
    [
        'id' => 'competency',
        'title' => 'แบบประเมินสมรรถนะสำคัญ',
        'desc' => 'ผลการประเมินสมรรถนะสำคัญของผู้เรียน 5 ด้าน',
        'icon' => 'fa-brain',
        'color' => 'purple'
    ],
    [
        'id' => 'activity',
        'title' => 'แบบบันทึกกิจกรรมพัฒนาผู้เรียน',
        'desc' => 'ผลการเข้าร่วมกิจกรรม แนะแนว ลูกเสือ ชมรม เพื่อสังคม',
        'icon' => 'fa-users',
        'color' => 'cyan'
    ],
    [
        'id' => 'summary',
        'title' => 'แบบสรุปผลการเรียน',
        'desc' => 'สรุปผลการเรียนทุกรายวิชาและการประเมินทุกด้าน',
        'icon' => 'fa-clipboard-list',
        'color' => 'slate'
    ]
];
?>

<div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 sm:p-8">
    <div class="mb-8">
        <h2 class="text-xl font-bold text-gray-900 flex items-center gap-2">
            <i class="fas fa-print text-emerald-500"></i>
            พิมพ์รายงาน ปพ.5 (8 แบบฟอร์ม)
        </h2>
        <p class="text-sm text-gray-500 mt-1">
            เลือกแบบฟอร์มที่ต้องการพิมพ์ ระบบจะสร้างเป็นไฟล์ PDF ให้พร้อมสำหรับสั่งพิมพ์
        </p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-6">
        <?php foreach ($reports as $idx => $report): ?>
            <?php
            $color = $report['color'];
            $tag = 'div';
            ?>
            <<?= $tag ?>
               class="group relative flex flex-col bg-white border border-gray-200 rounded-2xl p-5 hover:border-<?= $color ?>-300 hover:shadow-lg hover:shadow-<?= $color ?>-500/10 transition-all duration-300">
                
                <div class="absolute top-4 right-4 text-gray-300 group-hover:text-<?= $color ?>-500 transition-colors">
                    <i class="fas fa-external-link-alt text-sm"></i>
                </div>

                <div class="w-12 h-12 rounded-xl bg-<?= $color ?>-50 text-<?= $color ?>-600 flex items-center justify-center text-xl mb-4 group-hover:scale-110 group-hover:bg-<?= $color ?>-500 group-hover:text-white transition-all duration-300">
                    <i class="fas <?= $report['icon'] ?>"></i>
                </div>

                <h3 class="font-bold text-gray-900 mb-1 group-hover:text-<?= $color ?>-600 transition-colors">
                    <?= htmlspecialchars($report['title']) ?>
                </h3>
                <p class="text-xs text-gray-500 leading-relaxed flex-grow">
                    <?= htmlspecialchars($report['desc']) ?>
                </p>

                <div class="mt-4 pt-4 border-t border-gray-100 flex items-center justify-between text-xs font-semibold text-gray-400">
                    <span>แบบพิมพ์ที่ <?= $idx + 1 ?></span>
                    <div class="flex items-center gap-2">
                        <a href="<?= BASE_URL ?>/pp5/print/<?= $report['id'] ?>?format=pdf&classroom_id=<?= urlencode($selectedClassroomId) ?>&year=<?= urlencode($selectedYear) ?>&semester=<?= urlencode($selectedSemester) ?>" target="_blank" class="px-2 py-1 bg-red-100 text-red-600 rounded hover:bg-red-200 transition-colors z-10">
                            <i class="fas fa-file-pdf"></i> PDF
                        </a>
                        <a href="<?= BASE_URL ?>/pp5/print/<?= $report['id'] ?>?format=excel&classroom_id=<?= urlencode($selectedClassroomId) ?>&year=<?= urlencode($selectedYear) ?>&semester=<?= urlencode($selectedSemester) ?>" target="_blank" class="px-2 py-1 bg-green-100 text-green-600 rounded hover:bg-green-200 transition-colors z-10">
                            <i class="fas fa-file-excel"></i> Excel
                        </a>
                    </div>
                </div>
            </<?= $tag ?>>
        <?php endforeach; ?>
    </div>
</div>
