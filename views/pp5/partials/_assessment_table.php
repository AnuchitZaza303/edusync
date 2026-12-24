<?php
/**
 * EduSync - Partial: PP5 Assessment Table
 * ตารางประเมินคะแนน (ใช้ร่วมกันทั้งคุณลักษณะ 8 ข้อ และ การอ่านฯ 5 ข้อ)
 * รวม Empty State, ตารางนักเรียน, และปุ่มบันทึกด้านล่าง
 */
?>

        <!-- Empty State (No Students) -->
        <?php if (empty($students)): ?>
            <div class="bg-white rounded-3xl p-12 text-center border border-gray-100 shadow-[0_4px_20px_rgb(0,0,0,0.03)] space-y-4">
                <div class="w-20 h-20 bg-indigo-50 rounded-full flex items-center justify-center mx-auto text-primary text-3xl">
                    <i class="fas fa-users-slash"></i>
                </div>
                <div class="max-w-md mx-auto">
                    <h3 class="text-xl font-black text-gray-900">ไม่พบรายชื่อนักเรียนในห้องเรียนนี้</h3>
                    <p class="text-sm text-gray-500 mt-1">
                        ยังไม่มีข้อมูลนักเรียนสังกัดชั้น <?= htmlspecialchars($level) ?>/<?= htmlspecialchars($room) ?> กรุณาตรวจสอบการนำเข้านักเรียนในเมนูฝ่ายวิชาการ
                    </p>
                </div>
            </div>
        <?php else: ?>

            <!-- Evaluation Table Card (ซ่อนตอนพิมพ์) -->
            <div class="print:hidden bg-white rounded-3xl border border-gray-100 shadow-[0_4px_20px_rgb(0,0,0,0.03)] overflow-hidden">
                <!-- Table Header Legend -->
                <div class="p-4 bg-gray-50/80 border-b border-gray-100 flex flex-wrap items-center justify-between gap-3 text-xs">
                    <div class="flex items-center gap-2">
                        <span class="font-bold text-gray-700">รายชื่อนักเรียนและคะแนนประเมิน (0 - 3):</span>
                        <span class="text-gray-400 font-medium">3 = ดีเยี่ยม • 2 = ดี • 1 = ผ่าน • 0 = ไม่ผ่าน • รอ = รอการประเมิน</span>
                    </div>
                    <div class="text-[11px] text-gray-500">
                        <i class="fas fa-info-circle text-primary mr-1"></i>ระบบจะคำนวณคะแนนเฉลี่ยและสรุประดับคุณภาพแบบเรียลไทม์
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs" id="pp5Table">
                        <thead>
                            <tr class="bg-slate-900 text-white font-bold text-center">
                                <th class="py-3 px-3 w-12 text-center" rowspan="2">ที่</th>
                                <th class="py-3 px-3 w-20 text-center" rowspan="2">รหัส</th>
                                <th class="py-3 px-4 text-left min-w-[180px]" rowspan="2">ชื่อ - นามสกุล</th>
                                
                                <?php if ($isReading): ?>
                                    <th class="py-2 px-2 border-b border-white/20 bg-indigo-950" colspan="5">
                                        การอ่าน คิดวิเคราะห์ และเขียน 5 ตัวชี้วัด (คะแนน 0 - 3)
                                    </th>
                                <?php else: ?>
                                    <th class="py-2 px-2 border-b border-white/20 bg-indigo-950" colspan="8">
                                        คุณลักษณะอันพึงประสงค์ 8 ประการ (คะแนน 0 - 3)
                                    </th>
                                <?php endif; ?>

                                <th class="py-3 px-3 w-16 text-center" rowspan="2">คะแนนเฉลี่ย</th>
                                <th class="py-3 px-3 w-24 text-center" rowspan="2">ระดับคุณภาพ</th>
                                <th class="py-3 px-3 w-20 text-center" rowspan="2">ผลสรุป</th>
                                <th class="py-3 px-3 w-16 text-right" rowspan="2">บันทึก</th>
                            </tr>
                            
                            <?php if ($isReading): ?>
                                <tr class="bg-indigo-900/90 text-indigo-100 font-bold text-[11px] text-center border-b border-white/10">
                                    <th class="py-2 px-1 w-14" title="ข้อ 1: สามารถอ่านเพื่อการศึกษาค้นคว้า เพิ่มพูนความรู้ ประสบการณ์ และการประยุกต์ใช้ในชีวิตประจำวัน">1.การอ่าน</th>
                                    <th class="py-2 px-1 w-14" title="ข้อ 2: สามารถจับประเด็นสำคัญและลำดับความคิดของเรื่องที่อ่าน">2.สรุปใจความ</th>
                                    <th class="py-2 px-1 w-14" title="ข้อ 3: สามารถแยกแยะข้อเท็จจริงและข้อคิดเห็น วิเคราะห์เจตนาของผู้เขียน">3.วิเคราะห์</th>
                                    <th class="py-2 px-1 w-14" title="ข้อ 4: สามารถประเมินความน่าเชื่อถือ แสดงความคิดเห็น โต้แย้งหรือเห็นพ้องอย่างมีเหตุผล">4.ประเมินค่า</th>
                                    <th class="py-2 px-1 w-14" title="ข้อ 5: สามารถเขียนสื่อความ เรียบเรียงความคิด และนำเสนอข้อมูลได้อย่างถูกต้อง ชัดเจน มีเหตุผล">5.การเขียน</th>
                                </tr>
                            <?php else: ?>
                                <tr class="bg-indigo-900/90 text-indigo-100 font-bold text-[11px] text-center border-b border-white/10">
                                    <th class="py-2 px-1 w-12" title="ข้อ 1: รักชาติ ศาสน์ กษัตริย์">1.รักชาติ</th>
                                    <th class="py-2 px-1 w-12" title="ข้อ 2: ซื่อสัตย์สุจริต">2.ซื่อสัตย์</th>
                                    <th class="py-2 px-1 w-12" title="ข้อ 3: มีวินัย">3.มีวินัย</th>
                                    <th class="py-2 px-1 w-12" title="ข้อ 4: ใฝ่เรียนรู้">4.ใฝ่เรียน</th>
                                    <th class="py-2 px-1 w-12" title="ข้อ 5: อยู่อย่างพอเพียง">5.พอเพียง</th>
                                    <th class="py-2 px-1 w-12" title="ข้อ 6: มุ่งมั่นในการทำงาน">6.มุ่งมั่น</th>
                                    <th class="py-2 px-1 w-12" title="ข้อ 7: รักความเป็นไทย">7.รักไทย</th>
                                    <th class="py-2 px-1 w-12" title="ข้อ 8: มีจิตสาธารณะ">8.จิตสาธารณะ</th>
                                </tr>
                            <?php endif; ?>
                        </thead>
                        <tbody class="divide-y divide-gray-100 font-medium text-gray-800">
                            <?php 
                            $sIdx = 1;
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
                                        $scores[$k] = isset($savedScores[$k]) ? (int) $savedScores[$k] : -1;
                                    }
                                    // ตรวจสอบว่ามีค่าที่ประเมินแล้วหรือยัง
                                    $validScores = array_filter($scores, fn($v) => $v >= 0);
                                    $isPending = empty($validScores);
                                    $avg = $isPending ? -1 : round(array_sum($validScores) / count($validScores), 2);
                                    $quality = $isPending 
                                        ? ['level' => -1, 'label' => 'รอการประเมิน', 'symbol' => '-', 'evaluation_result' => 'รอการประเมิน', 'badge' => 'bg-gray-100 text-gray-500 border-gray-300', 'color' => 'gray']
                                        : \App\Models\ReadingAnalysisIndicator::evaluateQuality($avg);
                                } else {
                                    $evalData = $existingAssessments[$sid] ?? null;
                                    $savedScores = $evalData['scores'] ?? [];

                                    $scores = [];
                                    for ($i = 1; $i <= 8; $i++) {
                                        $k = "char_{$i}";
                                        $scores[$k] = isset($savedScores[$k]) ? (int) $savedScores[$k] : -1;
                                    }
                                    // ตรวจสอบว่ามีค่าที่ประเมินแล้วหรือยัง
                                    $validScores = array_filter($scores, fn($v) => $v >= 0);
                                    $isPending = empty($validScores);
                                    $avg = $isPending ? -1 : round(array_sum($validScores) / count($validScores), 2);
                                    $quality = $isPending 
                                        ? ['level' => -1, 'label' => 'รอการประเมิน', 'symbol' => '-', 'evaluation_result' => 'รอการประเมิน', 'badge' => 'bg-gray-100 text-gray-500 border-gray-300', 'color' => 'gray']
                                        : \App\Models\CharacteristicIndicator::evaluateQuality($avg);
                                }
                            ?>
                                <tr class="hover:bg-indigo-50/20 transition-colors student-row" 
                                    id="row_<?= $sid ?>"
                                    data-student-id="<?= $sid ?>"
                                    data-student-code="<?= htmlspecialchars($code) ?>"
                                    data-student-name="<?= htmlspecialchars($fullName) ?>">
                                    
                                    <td class="py-3 px-3 text-center font-bold text-gray-400">
                                        <?= $sIdx++ ?>
                                    </td>
                                    <td class="py-3 px-3 text-center font-mono font-bold text-gray-600">
                                        <?= htmlspecialchars($code) ?>
                                    </td>
                                    <td class="py-3 px-4 font-bold text-gray-900 whitespace-nowrap">
                                        <?= htmlspecialchars($fullName) ?>
                                    </td>

                                    <!-- Score Select Inputs -->
                                    <?php if ($isReading): ?>
                                        <?php for ($i = 1; $i <= 5; $i++): 
                                            $k = "rw_{$i}";
                                            $val = $scores[$k];
                                        ?>
                                            <td class="py-2 px-1 text-center">
                                                <select name="scores[<?= $k ?>]" 
                                                        onchange="onScoreChange('<?= $sid ?>')" 
                                                        class="score-select score-input-<?= $i ?> py-1 px-1 rounded-lg text-center font-black text-xs border border-gray-200 outline-none focus:ring-2 focus:ring-primary/20 transition-all cursor-pointer <?= $val == -1 ? 'bg-gray-100 text-gray-500 border-gray-300' : ($val == 3 ? 'bg-emerald-50 text-emerald-700 border-emerald-300' : ($val == 2 ? 'bg-blue-50 text-blue-700 border-blue-300' : ($val == 1 ? 'bg-amber-50 text-amber-700 border-amber-300' : 'bg-rose-50 text-rose-700 border-rose-300'))) ?>">
                                                    <option value="-1" <?= $val == -1 ? 'selected' : '' ?>>รอ</option>
                                                    <option value="3" <?= $val == 3 ? 'selected' : '' ?>>3</option>
                                                    <option value="2" <?= $val == 2 ? 'selected' : '' ?>>2</option>
                                                    <option value="1" <?= $val == 1 ? 'selected' : '' ?>>1</option>
                                                    <option value="0" <?= $val == 0 && $val !== -1 ? 'selected' : '' ?>>0</option>
                                                </select>
                                            </td>
                                        <?php endfor; ?>
                                    <?php else: ?>
                                        <?php for ($i = 1; $i <= 8; $i++): 
                                            $k = "char_{$i}";
                                            $val = $scores[$k];
                                        ?>
                                            <td class="py-2 px-1 text-center">
                                                <select name="scores[<?= $k ?>]" 
                                                        onchange="onScoreChange('<?= $sid ?>')" 
                                                        class="score-select score-input-<?= $i ?> py-1 px-1 rounded-lg text-center font-black text-xs border border-gray-200 outline-none focus:ring-2 focus:ring-primary/20 transition-all cursor-pointer <?= $val == -1 ? 'bg-gray-100 text-gray-500 border-gray-300' : ($val == 3 ? 'bg-emerald-50 text-emerald-700 border-emerald-300' : ($val == 2 ? 'bg-blue-50 text-blue-700 border-blue-300' : ($val == 1 ? 'bg-amber-50 text-amber-700 border-amber-300' : 'bg-rose-50 text-rose-700 border-rose-300'))) ?>">
                                                    <option value="-1" <?= $val == -1 ? 'selected' : '' ?>>รอ</option>
                                                    <option value="3" <?= $val == 3 ? 'selected' : '' ?>>3</option>
                                                    <option value="2" <?= $val == 2 ? 'selected' : '' ?>>2</option>
                                                    <option value="1" <?= $val == 1 ? 'selected' : '' ?>>1</option>
                                                    <option value="0" <?= $val == 0 && $val !== -1 ? 'selected' : '' ?>>0</option>
                                                </select>
                                            </td>
                                        <?php endfor; ?>
                                    <?php endif; ?>

                                    <!-- Average -->
                                    <td class="py-3 px-3 text-center font-mono font-black text-gray-800 text-xs avg-cell">
                                        <?= $avg < 0 ? '-' : number_format($avg, 2) ?>
                                    </td>

                                    <!-- Quality Level Badge -->
                                    <td class="py-3 px-3 text-center whitespace-nowrap quality-cell">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold border <?= $quality['badge'] ?>">
                                            <?= $quality['label'] ?><?= $quality['level'] >= 0 ? ' (' . $quality['level'] . ')' : '' ?>
                                        </span>
                                    </td>

                                    <!-- Result (ผ่าน / มผ) -->
                                    <td class="py-3 px-3 text-center whitespace-nowrap result-cell font-bold <?= $quality['evaluation_result'] === 'ผ่าน' ? 'text-emerald-600' : ($quality['evaluation_result'] === 'รอการประเมิน' ? 'text-gray-400' : 'text-rose-600') ?>">
                                        <?= $quality['evaluation_result'] ?>
                                    </td>

                                    <!-- Single Save Button -->
                                    <td class="py-3 px-3 text-right whitespace-nowrap">
                                        <button type="button" onclick="saveSingleStudent('<?= $sid ?>')" class="w-8 h-8 rounded-xl bg-gray-50 hover:bg-primary hover:text-white text-gray-500 border border-gray-200 inline-flex items-center justify-center transition-all shadow-sm" title="บันทึกรายคน">
                                            <i class="fas fa-save text-xs"></i>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Bottom Save Action Bar -->
                <div class="p-5 bg-gray-50/80 border-t border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div class="text-xs text-gray-500 font-medium">
                        <i class="fas fa-shield-halved text-primary mr-1"></i>เกณฑ์ตัดสิน: คะแนนเฉลี่ย 2.51-3.00 = ดีเยี่ยม • 1.51-2.50 = ดี • 1.00-1.50 = ผ่าน • ต่ำกว่า 1.00 = ไม่ผ่าน
                    </div>
                    <div class="flex items-center gap-3 self-end sm:self-center">
                        <button type="button" onclick="saveAllStudentsBatch()" id="saveAllBottomBtn" class="py-2.5 px-6 rounded-xl bg-gradient-to-r from-primary to-indigo-600 text-white font-bold text-xs shadow-md shadow-primary/20 hover:shadow-lg transition-all flex items-center gap-1.5">
                            <i class="fas fa-save"></i> บันทึกผลการประเมิน ปพ.5 ทั้งหมด
                        </button>
                    </div>
                </div>
            </div>

        <?php endif; ?>
