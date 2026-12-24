<?php
/**
 * EduSync - Partial: PP5 Print Template
 * เทมเพลตสำหรับพิมพ์เอกสาร ปพ.5 ฉบับทางการ
 * ซ่อนบนหน้าจอ แสดงเฉพาะตอนพิมพ์ (print:block)
 */
?>

        <!-- ============================================== -->
        <!-- PRINTABLE TEMPLATE: CHECKLIST (ซ่อนบนจอ แสดงตอนพิมพ์) -->
        <!-- ============================================== -->
        <div class="hidden print:block text-black p-8 font-['Sarabun'] space-y-4">
            <div class="text-center space-y-1">
                <h2 class="text-xl font-bold">แบบบันทึกผลการพัฒนาคุณภาพผู้เรียน (ปพ.5)</h2>
                <h3 class="text-base font-bold">
                    <?= $isReading ? 'การประเมินความสามารถในการอ่าน คิดวิเคราะห์ และเขียน' : 'การประเมินคุณลักษณะอันพึงประสงค์ 8 ประการ' ?>
                </h3>
                <p class="text-xs">ตามหลักสูตรแกนกลางการศึกษาขั้นพื้นฐาน พุทธศักราช 2551 (ฉบับปรับปรุง 2560)</p>
                <p class="text-xs">
                    โรงเรียน<?= htmlspecialchars($settings['school_name'] ?? '') ?> • ชั้น<?= htmlspecialchars($fullLevelName) ?><?= !empty($room) && $room != '1' ? '/' . htmlspecialchars($room) : '' ?> • 
                    ปีการศึกษา <?= htmlspecialchars($selectedYear) ?> 
                    (<?= $selectedSemester === 'all' ? 'ตลอดปีการศึกษา' : 'ภาคเรียนที่ ' . htmlspecialchars($selectedSemester) ?>)
                </p>
            </div>

            <div class="border border-black p-2.5 text-xs leading-relaxed grid grid-cols-2 gap-2 mt-2">
                <div><b>ครูประจำชั้น:</b> <?= htmlspecialchars($homeroomTeacherName) ?><?= !empty($homeroomTeacherName2) ? ' และ ' . htmlspecialchars($homeroomTeacherName2) : '' ?></div>
                <div><b>จำนวนนักเรียนทั้งหมด:</b> <?= $totalStudents ?> คน (ประเมินแล้ว <?= $assessedCount ?> คน)</div>
                <div class="col-span-2">
                    <b>เกณฑ์ระดับคุณภาพ:</b> 3 = ดีเยี่ยม (2.51-3.00), 2 = ดี (1.51-2.50), 1 = ผ่าน (1.00-1.50), 0 = ไม่ผ่าน (ต่ำกว่า 1.00)
                </div>
            </div>

            <!-- Official Checklist Table -->
            <table class="w-full border-collapse border border-black text-[11px] mt-3">
                <thead>
                    <tr class="bg-gray-100 text-center font-bold">
                        <th class="border border-black p-1 w-8" rowspan="2">ที่</th>
                        <th class="border border-black p-1 w-16" rowspan="2">รหัส</th>
                        <th class="border border-black p-1 text-left px-2" rowspan="2">ชื่อ - สกุล</th>
                        
                        <?php if ($isReading): ?>
                            <th class="border border-black p-1" colspan="5">คะแนนการอ่าน คิดวิเคราะห์ และเขียน (0 - 3)</th>
                        <?php else: ?>
                            <th class="border border-black p-1" colspan="8">คะแนนคุณลักษณะอันพึงประสงค์ (0 - 3)</th>
                        <?php endif; ?>

                        <th class="border border-black p-1 w-12" rowspan="2">เฉลี่ย</th>
                        <th class="border border-black p-1 w-16" rowspan="2">ระดับคุณภาพ</th>
                        <th class="border border-black p-1 w-12" rowspan="2">ผลสรุป</th>
                    </tr>
                    
                    <?php if ($isReading): ?>
                        <tr class="bg-gray-50 text-[10px] text-center font-bold">
                            <th class="border border-black p-0.5 w-10" title="การอ่านสารสนเทศ">1</th>
                            <th class="border border-black p-0.5 w-10" title="สรุปใจความสำคัญ">2</th>
                            <th class="border border-black p-0.5 w-10" title="วิเคราะห์เหตุผล">3</th>
                            <th class="border border-black p-0.5 w-10" title="ประเมินค่า">4</th>
                            <th class="border border-black p-0.5 w-10" title="การเขียนสื่อความ">5</th>
                        </tr>
                    <?php else: ?>
                        <tr class="bg-gray-50 text-[10px] text-center font-bold">
                            <th class="border border-black p-0.5 w-7" title="รักชาติ ศาสน์ กษัตริย์">1</th>
                            <th class="border border-black p-0.5 w-7" title="ซื่อสัตย์สุจริต">2</th>
                            <th class="border border-black p-0.5 w-7" title="มีวินัย">3</th>
                            <th class="border border-black p-0.5 w-7" title="ใฝ่เรียนรู้">4</th>
                            <th class="border border-black p-0.5 w-7" title="อยู่อย่างพอเพียง">5</th>
                            <th class="border border-black p-0.5 w-7" title="มุ่งมั่นในการทำงาน">6</th>
                            <th class="border border-black p-0.5 w-7" title="รักความเป็นไทย">7</th>
                            <th class="border border-black p-0.5 w-7" title="มีจิตสาธารณะ">8</th>
                        </tr>
                    <?php endif; ?>
                </thead>
                <tbody>
                    <?php 
                    $prIdx = 1;
                    foreach ($students as $st): 
                        $sid = (string) ($st['_id'] ?? '');
                        $code = (string) ($st['student_id'] ?? '');
                        $prefix = $st['prefix'] ?? '';
                        $first = $st['first_name'] ?? '';
                        $last = $st['last_name'] ?? '';
                        $fullName = trim("{$prefix} {$first} {$last}");

                        if ($isReading) {
                            $evalData = $existingReadingAssessments[$sid] ?? null;
                            $savedScores = $evalData['scores'] ?? [];

                            $scores = [];
                            for ($i = 1; $i <= 5; $i++) {
                                $k = "rw_{$i}";
                                $scores[$k] = isset($savedScores[$k]) ? (int) $savedScores[$k] : 3;
                            }
                            $avg = round(array_sum($scores) / 5, 2);
                            $quality = \App\Models\ReadingAnalysisIndicator::evaluateQuality($avg);
                        } else {
                            $evalData = $existingAssessments[$sid] ?? null;
                            $savedScores = $evalData['scores'] ?? [];

                            $scores = [];
                            for ($i = 1; $i <= 8; $i++) {
                                $k = "char_{$i}";
                                $scores[$k] = isset($savedScores[$k]) ? (int) $savedScores[$k] : 3;
                            }
                            $avg = round(array_sum($scores) / 8, 2);
                            $quality = \App\Models\CharacteristicIndicator::evaluateQuality($avg);
                        }
                    ?>
                        <tr>
                            <td class="border border-black p-1 text-center"><?= $prIdx++ ?></td>
                            <td class="border border-black p-1 text-center font-mono"><?= htmlspecialchars($code) ?></td>
                            <td class="border border-black p-1 px-2"><?= htmlspecialchars($fullName) ?></td>
                            
                            <?php if ($isReading): ?>
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <td class="border border-black p-1 text-center font-bold"><?= $scores["rw_{$i}"] ?></td>
                                <?php endfor; ?>
                            <?php else: ?>
                                <?php for ($i = 1; $i <= 8; $i++): ?>
                                    <td class="border border-black p-1 text-center font-bold"><?= $scores["char_{$i}"] ?></td>
                                <?php endfor; ?>
                            <?php endif; ?>

                            <td class="border border-black p-1 text-center font-mono"><?= number_format($avg, 2) ?></td>
                            <td class="border border-black p-1 text-center"><?= $quality['label'] ?></td>
                            <td class="border border-black p-1 text-center font-bold"><?= $quality['evaluation_result'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <!-- Summary Box -->
            <div class="border border-black p-2 text-xs mt-3">
                <b>สรุปผลการประเมินทั้งห้องเรียน:</b>
                ดีเยี่ยม: <b><?= $activeSummary['counts']['level_3'] ?? 0 ?></b> คน (<?= $activeSummary['percentages']['level_3'] ?? 0 ?>%) • 
                ดี: <b><?= $activeSummary['counts']['level_2'] ?? 0 ?></b> คน (<?= $activeSummary['percentages']['level_2'] ?? 0 ?>%) • 
                ผ่าน: <b><?= $activeSummary['counts']['level_1'] ?? 0 ?></b> คน (<?= $activeSummary['percentages']['level_1'] ?? 0 ?>%) • 
                ไม่ผ่าน: <b><?= $activeSummary['counts']['level_0'] ?? 0 ?></b> คน • 
                คิดเป็นร้อยละผู้ผ่านเกณฑ์: <b><?= $activeSummary['percentages']['pass'] ?? 0 ?>%</b>
            </div>

            <!-- Signatures -->
            <div class="grid grid-cols-<?= !empty($homeroomTeacherName2) ? '4' : '3' ?> gap-4 pt-6 text-xs text-center">
                <div class="space-y-6">
                    <p>ลงชื่อ........................................................<br>(<?= htmlspecialchars($homeroomTeacherName) ?>)<br>ครูประจำชั้น</p>
                </div>
                <?php if (!empty($homeroomTeacherName2)): ?>
                <div class="space-y-6">
                    <p>ลงชื่อ........................................................<br>(<?= htmlspecialchars($homeroomTeacherName2) ?>)<br>ครูประจำชั้น</p>
                </div>
                <?php endif; ?>
                <div class="space-y-6">
                    <p>ลงชื่อ........................................................<br>(<?= htmlspecialchars($academicHeadName) ?>)<br>หัวหน้าฝ่ายวิชาการ</p>
                </div>
                <div class="space-y-6">
                    <p>ลงชื่อ........................................................<br>(<?= htmlspecialchars($directorName) ?>)<br>ผู้อำนวยการสถานศึกษา</p>
                </div>
            </div>
        </div>
