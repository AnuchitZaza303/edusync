<?php
/**
 * EduSync - Partial: PP5 Cover Page (หน้าปก ปพ.5)
 * แสดงข้อมูลโรงเรียน รายวิชา สรุปผลการประเมิน และลายเซ็นผู้อนุมัติ
 * ฉบับทางการตามรูปแบบ ปพ.5 ของกระทรวงศึกษาธิการ
 */
?>

        <div class="bg-white p-8 sm:p-12 rounded-3xl border border-gray-200/80 shadow-[0_10px_40px_rgb(0,0,0,0.06)] max-w-4xl mx-auto print:shadow-none print:border-none print:p-0 print:m-0 print:max-w-none print:w-full font-['Sarabun',sans-serif] text-black">
            
            <!-- มุมขวาบน: ปพ.5 -->
            <div class="flex justify-end items-start mb-2">
                <span class="text-base font-bold tracking-wider text-black">ปพ.5</span>
            </div>

            <!-- โลโก้โรงเรียน (ตรงกลาง) -->
            <div class="flex justify-center mb-3">
                <?php if (!empty($settings['school_logo'])): ?>
                    <img src="<?= BASE_URL . $settings['school_logo'] ?>" alt="ตราโรงเรียน" class="h-24 w-24 object-contain">
                <?php else: ?>
                    <div class="w-20 h-20 rounded-full border-2 border-primary flex items-center justify-center text-primary text-2xl font-bold">
                        <i class="fas fa-school"></i>
                    </div>
                <?php endif; ?>
            </div>

            <!-- หัวเรื่องหน้าปก -->
            <div class="text-center space-y-1">
                <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-black">สมุดบันทึกการพัฒนาคุณภาพผู้เรียน</h1>
                
                <div class="text-sm font-medium text-black mt-3 space-y-1.5 leading-relaxed">
                    <p><span class="font-bold">โรงเรียน</span> &nbsp;<?= htmlspecialchars($settings['school_name'] ?? '') ?></p>
                    
                    <p class="flex flex-wrap items-center justify-center gap-x-8">
                        <span><b class="font-bold">ตำบล</b> &nbsp;<?= htmlspecialchars($settings['school_subdistrict'] ?? '') ?></span>
                        <span><b class="font-bold">อำเภอ</b> &nbsp;<?= htmlspecialchars($settings['school_district'] ?? '') ?></span>
                        <span><b class="font-bold">จังหวัด</b> &nbsp;<?= htmlspecialchars($settings['school_province'] ?? '') ?></span>
                    </p>
                    
                    <p><span class="font-bold">สังกัด</span> &nbsp;<?= htmlspecialchars($settings['school_affiliation'] ?? '') ?></p>
                    
                    <p class="flex flex-wrap items-center justify-center gap-x-12 pt-1">
                        <span><b class="font-bold">ชั้น</b> &nbsp;<?= htmlspecialchars($fullLevelName) ?><?= !empty($room) && $room != '1' ? ' ห้อง ' . htmlspecialchars($room) : '' ?></span>
                        <span><b class="font-bold">ปีการศึกษา</b> &nbsp;<?= htmlspecialchars($selectedYear) ?></span>
                    </p>
                    
                    <p><span class="font-bold">ครูประจำชั้น</span> &nbsp;<?= htmlspecialchars($homeroomTeacherName) ?><?= !empty($homeroomTeacherName2) ? ' และ ' . htmlspecialchars($homeroomTeacherName2) : '' ?></p>
                    <p><span class="font-bold">ผู้อำนวยการโรงเรียน</span> &nbsp;<?= htmlspecialchars($directorName) ?></p>
                </div>
            </div>

            <!-- ตารางสรุป 2 ฝั่ง (ฝั่งซ้าย: โครงสร้างรายวิชา และฝั่งขวา: ผลการประเมินและการอนุมัติ) -->
            <div class="mt-6 border border-black overflow-x-auto">
                <table class="w-full border-collapse text-[11px] text-black">
                    <tr>
                        <!-- ตารางฝั่งซ้าย: รหัสวิชา / รายวิชา / ระดับผลการเรียน (กว้าง 57%) -->
                        <td class="w-[57%] align-top p-0 border-r border-black">
                            <table class="w-full border-collapse text-[11px]">
                                <thead>
                                    <tr class="font-bold text-center">
                                        <th class="border-b border-r border-black p-1 w-14" rowspan="2">รหัสวิชา</th>
                                        <th class="border-b border-r border-black p-1 text-left px-2" rowspan="2">รายวิชา</th>
                                        <th class="border-b border-black p-0.5" colspan="8">จำนวนคนที่ได้ระดับผลการเรียน</th>
                                    </tr>
                                    <tr class="font-bold text-[10px] text-center">
                                        <th class="border-b border-r border-black p-0.5 w-6">4</th>
                                        <th class="border-b border-r border-black p-0.5 w-6">3.5</th>
                                        <th class="border-b border-r border-black p-0.5 w-6">3</th>
                                        <th class="border-b border-r border-black p-0.5 w-6">2.5</th>
                                        <th class="border-b border-r border-black p-0.5 w-6">2</th>
                                        <th class="border-b border-r border-black p-0.5 w-6">1.5</th>
                                        <th class="border-b border-r border-black p-0.5 w-6">1</th>
                                        <th class="border-b border-black p-0.5 w-6">0</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $subjectRows = $academicSubjects;
                                    $totalLeftRows = max(11, count($subjectRows));
                                    for ($r = 0; $r < $totalLeftRows; $r++): 
                                        $sub = $subjectRows[$r] ?? null;
                                        $code = $sub['code'] ?? '';
                                        $name = $sub['name'] ?? '';
                                        $isLast = ($r === $totalLeftRows - 1);
                                    ?>
                                        <tr class="h-6">
                                            <td class="<?= !$isLast ? 'border-b' : '' ?> border-r border-black p-1 text-center font-mono text-[10px]"><?= htmlspecialchars($code) ?></td>
                                            <td class="<?= !$isLast ? 'border-b' : '' ?> border-r border-black p-1 text-left px-2 whitespace-nowrap"><?= htmlspecialchars($name) ?></td>
                                            <td class="<?= !$isLast ? 'border-b' : '' ?> border-r border-black p-0.5 text-center"></td>
                                            <td class="<?= !$isLast ? 'border-b' : '' ?> border-r border-black p-0.5 text-center"></td>
                                            <td class="<?= !$isLast ? 'border-b' : '' ?> border-r border-black p-0.5 text-center"></td>
                                            <td class="<?= !$isLast ? 'border-b' : '' ?> border-r border-black p-0.5 text-center"></td>
                                            <td class="<?= !$isLast ? 'border-b' : '' ?> border-r border-black p-0.5 text-center"></td>
                                            <td class="<?= !$isLast ? 'border-b' : '' ?> border-r border-black p-0.5 text-center"></td>
                                            <td class="<?= !$isLast ? 'border-b' : '' ?> border-r border-black p-0.5 text-center"></td>
                                            <td class="<?= !$isLast ? 'border-b' : '' ?> border-black p-0.5 text-center"></td>
                                        </tr>
                                    <?php endfor; ?>
                                </tbody>
                            </table>
                        </td>

                        <!-- ตารางฝั่งขวา: ผลการประเมิน และการอนุมัติผลการเรียน (กว้าง 43%) -->
                        <td class="w-[43%] align-top p-0">
                            <table class="w-full border-collapse text-[11px]">
                                <thead>
                                    <!-- ส่วนที่ 1: ผลการประเมินคุณลักษณะ และ การอ่านคิดวิเคราะห์ -->
                                    <tr class="font-bold text-center">
                                        <th class="border-b border-r border-black p-1 text-left px-2" colspan="2">ผลการประเมิน</th>
                                        <th class="border-b border-r border-black p-1 w-9 text-center">ดีเยี่ยม</th>
                                        <th class="border-b border-r border-black p-1 w-9 text-center">ดี</th>
                                        <th class="border-b border-r border-black p-1 w-9 text-center">ผ่าน</th>
                                        <th class="border-b border-black p-1 w-9 text-center">ไม่ผ่าน</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr class="h-6">
                                        <td class="border-b border-r border-black p-1 text-left px-2" colspan="2">คุณลักษณะอันพึงประสงค์</td>
                                        <td class="border-b border-r border-black p-1 text-center font-bold"><?= $summary['counts']['level_3'] ?? 0 ?></td>
                                        <td class="border-b border-r border-black p-1 text-center font-bold"><?= $summary['counts']['level_2'] ?? 0 ?></td>
                                        <td class="border-b border-r border-black p-1 text-center font-bold"><?= $summary['counts']['level_1'] ?? 0 ?></td>
                                        <td class="border-b border-black p-1 text-center font-bold"><?= $summary['counts']['level_0'] ?? 0 ?></td>
                                    </tr>
                                    <tr class="h-6">
                                        <td class="border-b border-r border-black p-1 text-left px-2" colspan="2">การอ่าน คิดวิเคราะห์ และเขียน</td>
                                        <td class="border-b border-r border-black p-1 text-center font-bold"><?= $readingSummary['counts']['level_3'] ?? 0 ?></td>
                                        <td class="border-b border-r border-black p-1 text-center font-bold"><?= $readingSummary['counts']['level_2'] ?? 0 ?></td>
                                        <td class="border-b border-r border-black p-1 text-center font-bold"><?= $readingSummary['counts']['level_1'] ?? 0 ?></td>
                                        <td class="border-b border-black p-1 text-center font-bold"><?= $readingSummary['counts']['level_0'] ?? 0 ?></td>
                                    </tr>

                                    <!-- ส่วนที่ 2: กิจกรรมพัฒนาผู้เรียน -->
                                    <tr class="font-bold text-center">
                                        <th class="border-b border-r border-black p-1 text-center" colspan="4">ผลการประเมิน</th>
                                        <th class="border-b border-r border-black p-1 w-9 text-center">ผ่าน</th>
                                        <th class="border-b border-black p-1 w-9 text-center">ไม่ผ่าน</th>
                                    </tr>
                                    <tr class="h-6">
                                        <td class="border-b border-r border-black p-1 text-left px-2" colspan="4">กิจกรรมพัฒนาผู้เรียน</td>
                                        <td class="border-b border-r border-black p-1 text-center font-bold"><?= $totalStudents ?></td>
                                        <td class="border-b border-black p-1 text-center font-bold">0</td>
                                    </tr>

                                    <!-- ส่วนที่ 3: การอนุมัติผลการเรียน -->
                                    <tr class="font-bold text-center">
                                        <th class="border-b border-r border-black p-1 text-center" colspan="3">การอนุมัติผลการเรียน</th>
                                        <th class="border-b border-r border-black p-1 w-11 text-center">ชาย</th>
                                        <th class="border-b border-r border-black p-1 w-11 text-center">หญิง</th>
                                        <th class="border-b border-black p-1 w-11 text-center">รวม</th>
                                    </tr>
                                    <tr class="h-6">
                                        <td class="border-b border-r border-black p-1 text-left px-2" colspan="3">จำนวนนักเรียนในบัญชี</td>
                                        <td class="border-b border-r border-black p-1 text-center font-bold"><?= $maleCount ?></td>
                                        <td class="border-b border-r border-black p-1 text-center font-bold"><?= $femaleCount ?></td>
                                        <td class="border-b border-black p-1 text-center font-bold"><?= $totalStudents ?></td>
                                    </tr>
                                    <tr class="h-6">
                                        <td class="border-b border-r border-black p-1 text-left px-2" colspan="3">จำนวนนักเรียนที่เข้าระหว่างปี</td>
                                        <td class="border-b border-r border-black p-1 text-center font-bold"></td>
                                        <td class="border-b border-r border-black p-1 text-center font-bold"></td>
                                        <td class="border-b border-black p-1 text-center font-bold"></td>
                                    </tr>
                                    <tr class="h-6">
                                        <td class="border-b border-r border-black p-1 text-left px-2" colspan="3">จำนวนนักเรียนที่ออกระหว่างปี</td>
                                        <td class="border-b border-r border-black p-1 text-center font-bold"></td>
                                        <td class="border-b border-r border-black p-1 text-center font-bold"></td>
                                        <td class="border-b border-black p-1 text-center font-bold"></td>
                                    </tr>
                                    <tr class="h-6">
                                        <td class="border-b border-r border-black p-1 text-left px-2" colspan="3">จำนวนนักเรียนที่ตัดสินให้ซ้ำชั้น</td>
                                        <td class="border-b border-r border-black p-1 text-center font-bold"></td>
                                        <td class="border-b border-r border-black p-1 text-center font-bold"></td>
                                        <td class="border-b border-black p-1 text-center font-bold"></td>
                                    </tr>
                                    <tr class="h-7">
                                        <td class="border-r border-black p-1 text-left px-2 leading-tight" colspan="3">
                                            จำนวนนักเรียนที่ตัดสิน<br>ให้เลื่อนชั้นปลายปี
                                        </td>
                                        <td class="border-r border-black p-1 text-center font-bold"><?= $maleCount ?></td>
                                        <td class="border-r border-black p-1 text-center font-bold"><?= $femaleCount ?></td>
                                        <td class="border-black p-1 text-center font-bold"><?= $totalStudents ?></td>
                                    </tr>
                                </tbody>
                            </table>
                        </td>
                    </tr>
                </table>
            </div>

            <!-- ส่วนลงนามท้ายหน้าปก (รองรับครูประจำชั้น 1-2 คน) -->
            <div class="mt-8 space-y-6 text-xs text-black">
                <!-- แถวบน: หัวหน้างานวิชาการ และ ครูประจำชั้น -->
                <?php if (!empty($homeroomTeacherName2)): ?>
                    <!-- กรณีมีครูประจำชั้น 2 คน: แสดง 3 ช่องลายเซ็น -->
                    <div class="grid grid-cols-3 gap-6 text-center pt-2">
                        <div class="space-y-1">
                            <p>ลงชื่อ.......................................... หัวหน้างานวิชาการ</p>
                            <p class="mt-1 font-medium">(<?= htmlspecialchars($academicHeadName) ?>)</p>
                        </div>
                        <div class="space-y-1">
                            <p>ลงชื่อ.......................................... ครูประจำชั้น</p>
                            <p class="mt-1 font-medium">(<?= htmlspecialchars($homeroomTeacherName) ?>)</p>
                        </div>
                        <div class="space-y-1">
                            <p>ลงชื่อ.......................................... ครูประจำชั้น</p>
                            <p class="mt-1 font-medium">(<?= htmlspecialchars($homeroomTeacherName2) ?>)</p>
                        </div>
                    </div>
                <?php else: ?>
                    <!-- กรณีมีครูประจำชั้น 1 คน: แสดง 2 ช่องลายเซ็น -->
                    <div class="grid grid-cols-2 gap-8 text-center pt-2">
                        <div class="space-y-1">
                            <p>ลงชื่อ...................................................... หัวหน้างานวิชาการ</p>
                            <p class="mt-1 font-medium">(<?= htmlspecialchars($academicHeadName) ?>)</p>
                        </div>
                        <div class="space-y-1">
                            <p>ลงชื่อ...................................................... ครูประจำชั้น</p>
                            <p class="mt-1 font-medium">(<?= htmlspecialchars($homeroomTeacherName) ?>)</p>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- แถวล่าง: ผู้อนุมัติการศึกษา -->
                <div class="text-center pt-3 space-y-1">
                    <p>อนุมัติผลการเรียน เมื่อวันที่ 31 มีนาคม <?= htmlspecialchars($selectedYear) ?></p>
                    <p class="pt-2">ลงชื่อ...................................................... ผู้อนุมัติ</p>
                    <p class="mt-1 font-bold">(<?= htmlspecialchars($directorName) ?>)</p>
                    <p><?= htmlspecialchars($directorPosition) ?></p>
                    <?php if (!empty($directorActingPosition)): ?>
                        <p><?= htmlspecialchars($directorActingPosition) ?></p>
                    <?php endif; ?>
                </div>
            </div>

        </div>
