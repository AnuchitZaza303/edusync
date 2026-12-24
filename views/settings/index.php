<?php
/**
 * EduSync - View: Settings
 */
?>
<div class="w-full animate-fade-in">
    <!-- Header -->
    <div class="mb-6 flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl sm:text-3xl font-black text-gray-900 tracking-tight flex items-center gap-3 leading-relaxed py-1">
                <div class="w-10 h-10 sm:w-12 sm:h-12 bg-indigo-50 text-indigo-600 rounded-xl flex items-center justify-center shadow-sm border border-indigo-100">
                    <i class="fas fa-cog"></i>
                </div>
                ตั้งค่าระบบ
            </h1>
            <p class="mt-2 text-sm sm:text-base text-gray-500 font-medium max-w-2xl">
                จัดการการตั้งค่าต่างๆ ของระบบและข้อมูลทั่วไป
            </p>
        </div>
    </div>

    <!-- Alerts -->
    <?php if (isset($_SESSION['error'])): ?>
    <div class="mb-6 bg-red-50/80 backdrop-blur-sm border border-red-200 text-sm text-red-600 rounded-2xl p-4 flex gap-x-3 shadow-sm animate-fade-in" role="alert">
        <i class="fas fa-triangle-exclamation mt-0.5 text-lg"></i>
        <div class="font-bold"><?= htmlspecialchars($_SESSION['error']) ?></div>
    </div>
    <?php unset($_SESSION['error']); endif; ?>

    <?php if (isset($_SESSION['success'])): ?>
    <div class="mb-6 bg-green-50/80 backdrop-blur-sm border border-green-200 text-sm text-green-600 rounded-2xl p-4 flex gap-x-3 shadow-sm animate-fade-in" role="alert">
        <i class="fas fa-circle-check mt-0.5 text-lg"></i>
        <div class="font-bold"><?= htmlspecialchars($_SESSION['success']) ?></div>
    </div>
    <?php unset($_SESSION['success']); endif; ?>

    <div class="flex flex-col md:flex-row gap-6">
        <!-- Sidebar Tabs -->
        <div class="md:w-64 flex-shrink-0">
            <nav class="flex md:flex-col space-x-2 md:space-x-0 md:space-y-2 overflow-x-auto md:overflow-visible pb-2 md:pb-0" aria-label="Tabs">
                <button type="button" class="hs-tab-active:bg-indigo-600 hs-tab-active:text-white hs-tab-active:shadow-md hs-tab-active:border-transparent w-full text-left py-3.5 px-5 inline-flex items-center gap-x-3 bg-white border border-gray-100 text-sm font-bold rounded-2xl text-gray-500 hover:bg-gray-50 hover:text-indigo-600 transition-all duration-200 active" id="tabs-with-underline-item-1" data-hs-tab="#tabs-with-underline-1" aria-controls="tabs-with-underline-1" role="tab">
                    <i class="fas fa-info-circle w-5 text-center"></i> ข้อมูลทั่วไป
                </button>
                <button type="button" class="hs-tab-active:bg-indigo-600 hs-tab-active:text-white hs-tab-active:shadow-md hs-tab-active:border-transparent w-full text-left py-3.5 px-5 inline-flex items-center gap-x-3 bg-white border border-gray-100 text-sm font-bold rounded-2xl text-gray-500 hover:bg-gray-50 hover:text-indigo-600 transition-all duration-200" id="tabs-with-underline-item-2" data-hs-tab="#tabs-with-underline-2" aria-controls="tabs-with-underline-2" role="tab">
                    <i class="fas fa-school w-5 text-center"></i> ข้อมูลพื้นฐานโรงเรียน
                </button>

                <button type="button" class="hs-tab-active:bg-indigo-600 hs-tab-active:text-white hs-tab-active:shadow-md hs-tab-active:border-transparent w-full text-left py-3.5 px-5 inline-flex items-center gap-x-3 bg-white border border-gray-100 text-sm font-bold rounded-2xl text-gray-500 hover:bg-gray-50 hover:text-indigo-600 transition-all duration-200" id="tabs-with-underline-item-4" data-hs-tab="#tabs-with-underline-4" aria-controls="tabs-with-underline-4" role="tab">
                    <i class="fas fa-calendar-alt w-5 text-center"></i> วันหยุดพิเศษ
                </button>
                <button type="button" class="hs-tab-active:bg-indigo-600 hs-tab-active:text-white hs-tab-active:shadow-md hs-tab-active:border-transparent w-full text-left py-3.5 px-5 inline-flex items-center gap-x-3 bg-white border border-gray-100 text-sm font-bold rounded-2xl text-gray-500 hover:bg-gray-50 hover:text-indigo-600 transition-all duration-200" id="tabs-with-underline-item-5" data-hs-tab="#tabs-with-underline-5" aria-controls="tabs-with-underline-5" role="tab">
                    <i class="fas fa-cloud-arrow-down w-5 text-center"></i> อัปเดตระบบ
                </button>
            </nav>
        </div>

        <!-- Content Area -->
        <div class="flex-1 bg-white rounded-[2rem] shadow-sm border border-gray-100 p-6 sm:p-8 relative min-h-[500px]">
            <!-- Tab 1: General Info -->
            <div id="tabs-with-underline-1" role="tabpanel" aria-labelledby="tabs-with-underline-item-1" class="animate-fade-in">
                <div class="mb-8">
                    <h2 class="text-xl font-black text-gray-900 leading-relaxed">ข้อมูลทั่วไป (General Information)</h2>
                    <p class="text-sm text-gray-500">จัดการชื่อเว็บไซต์ โลโก้ และข้อมูลพื้นฐาน</p>
                </div>

                <form action="<?= BASE_URL ?>/settings/update-general" method="POST" enctype="multipart/form-data" class="space-y-6 max-w-3xl">
                    <div class="grid sm:grid-cols-2 gap-6">
                        <!-- App Name -->
                        <div>
                            <label for="app_name" class="block text-sm font-bold mb-2 text-gray-700">ชื่อเว็บไซต์ (Website Name)</label>
                            <input type="text" id="app_name" name="app_name" class="w-full bg-gray-50/50 border border-gray-200 text-gray-700 rounded-xl px-4 py-3 focus:ring-4 focus:ring-indigo-500/10 focus:border-indigo-500 focus:bg-white hover:border-gray-300 outline-none transition-all duration-300 shadow-sm" value="<?= htmlspecialchars($settings['app_name'] ?? 'EduSync') ?>" placeholder="กรอกชื่อเว็บไซต์">
                        </div>

                        <!-- Thai Name -->
                        <div>
                            <label for="app_name_th" class="block text-sm font-bold mb-2 text-gray-700">ชื่อภาษาไทย (Thai Name)</label>
                            <input type="text" id="app_name_th" name="app_name_th" class="w-full bg-gray-50/50 border border-gray-200 text-gray-700 rounded-xl px-4 py-3 focus:ring-4 focus:ring-indigo-500/10 focus:border-indigo-500 focus:bg-white hover:border-gray-300 outline-none transition-all duration-300 shadow-sm" value="<?= htmlspecialchars($settings['app_name_th'] ?? 'ระบบบริหารสถานศึกษา') ?>" placeholder="กรอกชื่อภาษาไทย">
                        </div>
                    </div>

                    <!-- Logo -->
                    <div class="bg-gray-50/50 rounded-2xl p-6 border border-gray-100">
                        <label class="block text-sm font-bold mb-4 text-gray-700">โลโก้เว็บไซต์ (Logo)</label>
                        <div class="flex flex-col sm:flex-row items-start sm:items-center gap-6">
                            <?php if (!empty($settings['app_logo'])): ?>
                                <div class="w-24 h-24 bg-white rounded-2xl flex items-center justify-center shadow-sm border border-gray-200 flex-shrink-0 overflow-hidden group relative">
                                    <img src="<?= BASE_URL . $settings['app_logo'] ?>" alt="Logo" class="max-w-full max-h-full object-contain p-2 transition-transform duration-300 group-hover:scale-110">
                                </div>
                            <?php else: ?>
                                <div class="w-24 h-24 bg-indigo-50 rounded-2xl flex items-center justify-center shadow-sm border border-indigo-100 flex-shrink-0 text-indigo-400">
                                    <i class="fas fa-graduation-cap text-4xl"></i>
                                </div>
                            <?php endif; ?>
                            <div class="flex-1 w-full">
                                <label for="app_logo" class="cursor-pointer flex flex-col items-center justify-center w-full h-24 border-2 border-dashed border-gray-300 hover:border-indigo-500 hover:bg-indigo-50/50 rounded-2xl transition-colors">
                                    <div class="flex flex-col items-center justify-center pt-5 pb-6">
                                        <i class="fas fa-cloud-upload-alt text-gray-400 mb-2 text-xl"></i>
                                        <p class="text-xs text-gray-500 font-medium"><span class="font-bold text-indigo-600">คลิกเพื่ออัปโหลด</span> หรือลากไฟล์มาวาง</p>
                                    </div>
                                    <input type="file" id="app_logo" name="app_logo" class="hidden" accept="image/png, image/jpeg, image/svg+xml" onchange="document.getElementById('file-name').textContent = this.files[0] ? this.files[0].name : 'ยังไม่ได้เลือกไฟล์'">
                                </label>
                                <p id="file-name" class="text-xs text-gray-500 mt-2 font-medium text-center sm:text-left">รองรับไฟล์ PNG, JPG หรือ SVG ขนาดไม่เกิน 2MB</p>
                            </div>
                        </div>
                    </div>

                    <!-- Welcome Text / Description -->
                    <div>
                        <label for="app_description" class="block text-sm font-bold mb-2 text-gray-700">คำอธิบายระบบ (System Description)</label>
                        <textarea id="app_description" name="app_description" rows="3" class="w-full bg-gray-50/50 border border-gray-200 text-gray-700 rounded-xl px-4 py-3 focus:ring-4 focus:ring-indigo-500/10 focus:border-indigo-500 focus:bg-white hover:border-gray-300 outline-none transition-all duration-300 shadow-sm resize-none" placeholder="คำอธิบายระบบสั้นๆ สำหรับหน้าล็อกอินหรือส่วนอื่นๆ"><?= htmlspecialchars($settings['app_description'] ?? 'ระบบบริหารจัดการสถานศึกษาที่ช่วยให้การทำงานของคุณง่ายและเป็นระบบมากขึ้น') ?></textarea>
                    </div>

                    <!-- Copyright / Footer Text -->
                    <div>
                        <label for="footer_text" class="block text-sm font-bold mb-2 text-gray-700">ข้อความส่วนท้าย (Footer Text)</label>
                        <input type="text" id="footer_text" name="footer_text" class="w-full bg-gray-50/50 border border-gray-200 text-gray-700 rounded-xl px-4 py-3 focus:ring-4 focus:ring-indigo-500/10 focus:border-indigo-500 focus:bg-white hover:border-gray-300 outline-none transition-all duration-300 shadow-sm" value="<?= htmlspecialchars($settings['footer_text'] ?? ('© ' . date('Y') . ' EduSync. All rights reserved.')) ?>" placeholder="ตัวอย่าง: © 2026 EduSync">
                    </div>

                    <div class="pt-6 mt-8 border-t border-gray-100 flex justify-end">
                        <button type="submit" class="bg-gradient-to-r from-indigo-600 to-blue-600 hover:from-indigo-700 hover:to-blue-700 text-white px-8 py-3.5 rounded-xl font-bold shadow-lg shadow-indigo-500/30 hover:shadow-indigo-600/40 transform hover:-translate-y-0.5 transition-all duration-300 flex items-center gap-2 text-sm">
                            <i class="fas fa-save"></i> บันทึกข้อมูลทั่วไป
                        </button>
                    </div>
                </form>
            </div>

            <!-- Tab 2: School Info -->
            <div id="tabs-with-underline-2" class="hidden animate-fade-in" role="tabpanel" aria-labelledby="tabs-with-underline-item-2">
                <div class="mb-8">
                    <h2 class="text-xl font-black text-gray-900 leading-relaxed">ข้อมูลพื้นฐานของโรงเรียน (School Information)</h2>
                    <p class="text-sm text-gray-500">จัดการข้อมูลทั่วไปของโรงเรียน เช่น ชื่อโรงเรียน ที่อยู่ ข้อมูลติดต่อ</p>
                </div>

                <form action="<?= BASE_URL ?>/settings/update-school-info" method="POST" enctype="multipart/form-data" class="space-y-6 max-w-3xl">
                    <!-- School Logo Upload -->
                    <div class="bg-white rounded-2xl p-6 border border-gray-100 shadow-sm mb-6 relative overflow-hidden">
                        <div class="absolute top-0 left-0 w-1 h-full bg-purple-500"></div>
                        <h3 class="text-lg font-bold text-gray-800 mb-6 flex items-center gap-2">
                            <div class="w-8 h-8 rounded-lg bg-purple-50 text-purple-600 flex items-center justify-center">
                                <i class="fas fa-image"></i>
                            </div>
                            โลโก้โรงเรียน (School Logo)
                        </h3>
                        <div class="flex flex-col sm:flex-row items-start sm:items-center gap-6">
                            <?php if (!empty($settings['school_logo'])): ?>
                                <div class="w-24 h-24 bg-gray-50 rounded-2xl flex items-center justify-center shadow-sm border border-gray-200 flex-shrink-0 overflow-hidden group relative">
                                    <img src="<?= BASE_URL . $settings['school_logo'] ?>" alt="School Logo" class="max-w-full max-h-full object-contain p-2 transition-transform duration-300 group-hover:scale-110">
                                </div>
                            <?php else: ?>
                                <div class="w-24 h-24 bg-purple-50 rounded-2xl flex items-center justify-center shadow-sm border border-purple-100 flex-shrink-0 text-purple-400">
                                    <i class="fas fa-school text-4xl"></i>
                                </div>
                            <?php endif; ?>
                            <div class="flex-1 w-full">
                                <label for="school_logo" class="cursor-pointer flex flex-col items-center justify-center w-full h-24 border-2 border-dashed border-gray-300 hover:border-purple-500 hover:bg-purple-50/50 rounded-2xl transition-colors">
                                    <div class="flex flex-col items-center justify-center pt-5 pb-6">
                                        <i class="fas fa-cloud-upload-alt text-gray-400 mb-2 text-xl"></i>
                                        <p class="text-xs text-gray-500 font-medium"><span class="font-bold text-purple-600">คลิกเพื่ออัปโหลด</span> หรือลากไฟล์มาวาง</p>
                                    </div>
                                    <input type="file" id="school_logo" name="school_logo" class="hidden" accept="image/png, image/jpeg, image/svg+xml" onchange="document.getElementById('school-file-name').textContent = this.files[0] ? this.files[0].name : 'ยังไม่ได้เลือกไฟล์'">
                                </label>
                                <p id="school-file-name" class="text-xs text-gray-500 mt-2 font-medium text-center sm:text-left">รองรับไฟล์ PNG, JPG หรือ SVG ขนาดไม่เกิน 2MB</p>
                            </div>
                        </div>
                    </div>

                    <!-- School & Address Info -->
                    <div class="bg-white rounded-2xl p-6 border border-gray-100 shadow-sm mb-6 relative overflow-hidden">
                        <div class="absolute top-0 left-0 w-1 h-full bg-indigo-500"></div>
                        <h3 class="text-lg font-bold text-gray-800 mb-6 flex items-center gap-2">
                            <div class="w-8 h-8 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center">
                                <i class="fas fa-map-marker-alt"></i>
                            </div>
                            ข้อมูลที่ตั้งและสังกัด
                        </h3>
                        
                        <div class="grid sm:grid-cols-3 gap-6">
                            <!-- School Name -->
                            <div class="sm:col-span-3">
                                <label for="school_name" class="block text-sm font-bold mb-2 text-gray-700">ชื่อโรงเรียน (School Name)</label>
                                <input type="text" id="school_name" name="school_name" class="w-full bg-gray-50 border border-gray-200 text-gray-700 rounded-xl px-4 py-3 focus:ring-4 focus:ring-indigo-500/10 focus:border-indigo-500 focus:bg-white hover:border-gray-300 outline-none transition-all duration-300 shadow-sm" value="<?= htmlspecialchars($settings['school_name'] ?? '') ?>" placeholder="กรอกชื่อโรงเรียน">
                            </div>

                            <!-- Subdistrict -->
                            <div>
                                <label for="school_subdistrict" class="block text-sm font-bold mb-2 text-gray-700">ตำบล (Sub-district)</label>
                                <input type="text" id="school_subdistrict" name="school_subdistrict" class="w-full bg-gray-50 border border-gray-200 text-gray-700 rounded-xl px-4 py-3 focus:ring-4 focus:ring-indigo-500/10 focus:border-indigo-500 focus:bg-white hover:border-gray-300 outline-none transition-all duration-300 shadow-sm" value="<?= htmlspecialchars($settings['school_subdistrict'] ?? '') ?>" placeholder="กรอกชื่อตำบล">
                            </div>

                            <!-- District -->
                            <div>
                                <label for="school_district" class="block text-sm font-bold mb-2 text-gray-700">อำเภอ (District)</label>
                                <input type="text" id="school_district" name="school_district" class="w-full bg-gray-50 border border-gray-200 text-gray-700 rounded-xl px-4 py-3 focus:ring-4 focus:ring-indigo-500/10 focus:border-indigo-500 focus:bg-white hover:border-gray-300 outline-none transition-all duration-300 shadow-sm" value="<?= htmlspecialchars($settings['school_district'] ?? '') ?>" placeholder="กรอกชื่ออำเภอ">
                            </div>

                            <!-- Province -->
                            <div>
                                <label for="school_province" class="block text-sm font-bold mb-2 text-gray-700">จังหวัด (Province)</label>
                                <input type="text" id="school_province" name="school_province" class="w-full bg-gray-50 border border-gray-200 text-gray-700 rounded-xl px-4 py-3 focus:ring-4 focus:ring-indigo-500/10 focus:border-indigo-500 focus:bg-white hover:border-gray-300 outline-none transition-all duration-300 shadow-sm" value="<?= htmlspecialchars($settings['school_province'] ?? '') ?>" placeholder="กรอกชื่อจังหวัด">
                            </div>

                            <!-- Affiliation -->
                            <div class="sm:col-span-3">
                                <label for="school_affiliation" class="block text-sm font-bold mb-2 text-gray-700">สังกัด (Affiliation)</label>
                                <input type="text" id="school_affiliation" name="school_affiliation" class="w-full bg-gray-50 border border-gray-200 text-gray-700 rounded-xl px-4 py-3 focus:ring-4 focus:ring-indigo-500/10 focus:border-indigo-500 focus:bg-white hover:border-gray-300 outline-none transition-all duration-300 shadow-sm" value="<?= htmlspecialchars($settings['school_affiliation'] ?? '') ?>" placeholder="เช่น สำนักงานเขตพื้นที่การศึกษาประถมศึกษา...">
                            </div>
                        </div>
                    </div>

                    <!-- Signatory Info -->
                    <div class="bg-white rounded-2xl p-6 border border-gray-100 shadow-sm relative overflow-hidden">
                        <div class="absolute top-0 left-0 w-1 h-full bg-blue-500"></div>
                        <h3 class="text-lg font-bold text-gray-800 mb-2 flex items-center gap-2">
                            <div class="w-8 h-8 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center">
                                <i class="fas fa-file-signature"></i>
                            </div>
                            ข้อมูลผู้ลงนาม (Signatory)
                        </h3>
                        <p class="text-sm text-gray-500 mb-6 ml-10">สำหรับใช้ประทับบนเอกสารและรายงานต่างๆ ของระบบ</p>
                        
                        <div class="grid sm:grid-cols-2 gap-6">
                            <!-- Director Name -->
                            <div class="sm:col-span-2">
                                <label for="director_name" class="block text-sm font-bold mb-2 text-gray-700">ชื่อ-นามสกุล (Name)</label>
                                <input type="text" id="director_name" name="director_name" class="w-full bg-gray-50 border border-gray-200 text-gray-700 rounded-xl px-4 py-3 focus:ring-4 focus:ring-blue-500/10 focus:border-blue-500 focus:bg-white hover:border-gray-300 outline-none transition-all duration-300 shadow-sm" value="<?= htmlspecialchars($settings['director_name'] ?? '') ?>" placeholder="เช่น นายสมชาย รักเรียน">
                            </div>

                            <!-- Director Position -->
                            <div class="sm:col-span-2">
                                <label for="director_position" class="block text-sm font-bold mb-2 text-gray-700">ตำแหน่ง (Position)</label>
                                <input type="text" id="director_position" name="director_position" class="w-full bg-gray-50 border border-gray-200 text-gray-700 rounded-xl px-4 py-3 focus:ring-4 focus:ring-blue-500/10 focus:border-blue-500 focus:bg-white hover:border-gray-300 outline-none transition-all duration-300 shadow-sm" value="<?= htmlspecialchars($settings['director_position'] ?? '') ?>" placeholder="เช่น ผู้อำนวยการโรงเรียน...">
                            </div>

                            <!-- Director Acting (Checkbox) & Acting Position -->
                            <div class="sm:col-span-2 mt-2 bg-gray-50 rounded-xl p-5 border border-gray-200">
                                <div class="flex items-center">
                                    <input type="checkbox" id="director_acting" name="director_acting" value="1" class="w-5 h-5 text-blue-600 bg-white border-gray-300 rounded focus:ring-blue-500 focus:ring-2 cursor-pointer transition-colors" <?= (isset($settings['director_acting']) && $settings['director_acting'] == '1') ? 'checked' : '' ?> onchange="document.getElementById('acting_position_container').classList.toggle('hidden', !this.checked)">
                                    <label for="director_acting" class="ml-3 text-sm font-bold text-gray-800 cursor-pointer select-none">
                                        กรณีรักษาการ (Acting) 
                                        <span class="block text-xs text-gray-500 font-normal mt-0.5">ติ๊กหากเป็นผู้รักษาการแทน และระบุตำแหน่งด้านล่าง</span>
                                    </label>
                                </div>
                                
                                <div id="acting_position_container" class="mt-4 pt-4 border-t border-gray-200 <?= (isset($settings['director_acting']) && $settings['director_acting'] == '1') ? '' : 'hidden' ?>">
                                    <label for="director_acting_position" class="block text-sm font-bold mb-2 text-gray-700">ตำแหน่งรักษาการ (Acting Position)</label>
                                    <input type="text" id="director_acting_position" name="director_acting_position" class="w-full bg-white border border-gray-200 text-gray-700 rounded-xl px-4 py-3 focus:ring-4 focus:ring-blue-500/10 focus:border-blue-500 hover:border-gray-300 outline-none transition-all duration-300 shadow-sm" value="<?= htmlspecialchars($settings['director_acting_position'] ?? '') ?>" placeholder="เช่น รักษาการในตำแหน่งผู้อำนวยการโรงเรียนวัดสฎางค์">
                                </div>
                            </div>

                            <!-- Divider for Health Head -->
                            <div class="sm:col-span-2 mt-2 pt-6 border-t border-gray-100">
                                <h4 class="text-md font-bold text-gray-800 mb-4 flex items-center gap-2">
                                    <i class="fas fa-heartbeat text-red-400"></i>
                                    หัวหน้างานอนามัย (Head of Health Department)
                                </h4>
                            </div>

                            <!-- Health Head Name -->
                            <div class="sm:col-span-2">
                                <label for="health_head_name" class="block text-sm font-bold mb-2 text-gray-700">ชื่อ-นามสกุล (Name)</label>
                                <input type="text" id="health_head_name" name="health_head_name" class="w-full bg-gray-50 border border-gray-200 text-gray-700 rounded-xl px-4 py-3 focus:ring-4 focus:ring-blue-500/10 focus:border-blue-500 focus:bg-white hover:border-gray-300 outline-none transition-all duration-300 shadow-sm" value="<?= htmlspecialchars($settings['health_head_name'] ?? '') ?>" placeholder="เช่น นางสาวใจดี สุขภาพดี">
                            </div>

                            <!-- Health Head Position -->
                            <div class="sm:col-span-2">
                                <label for="health_head_position" class="block text-sm font-bold mb-2 text-gray-700">ตำแหน่ง (Position)</label>
                                <input type="text" id="health_head_position" name="health_head_position" class="w-full bg-gray-50 border border-gray-200 text-gray-700 rounded-xl px-4 py-3 focus:ring-4 focus:ring-blue-500/10 focus:border-blue-500 focus:bg-white hover:border-gray-300 outline-none transition-all duration-300 shadow-sm" value="<?= htmlspecialchars($settings['health_head_position'] ?? '') ?>" placeholder="เช่น ครูผู้รับผิดชอบงานอนามัยโรงเรียน">
                            </div>
                            <!-- Divider for Academic Head -->
                            <div class="sm:col-span-2 mt-2 pt-6 border-t border-gray-100">
                                <h4 class="text-md font-bold text-gray-800 mb-4 flex items-center gap-2">
                                    <i class="fas fa-book-reader text-purple-400"></i>
                                    หัวหน้างานวิชาการ (Head of Academic Affairs)
                                </h4>
                            </div>

                            <!-- Academic Head Name -->
                            <div class="sm:col-span-2">
                                <label for="academic_head_name" class="block text-sm font-bold mb-2 text-gray-700">ชื่อ-นามสกุล (Name)</label>
                                <input type="text" id="academic_head_name" name="academic_head_name" class="w-full bg-gray-50 border border-gray-200 text-gray-700 rounded-xl px-4 py-3 focus:ring-4 focus:ring-blue-500/10 focus:border-blue-500 focus:bg-white hover:border-gray-300 outline-none transition-all duration-300 shadow-sm" value="<?= htmlspecialchars($settings['academic_head_name'] ?? '') ?>" placeholder="เช่น นางสาวรักเรียน เรียนดี">
                            </div>

                            <!-- Academic Head Position -->
                            <div class="sm:col-span-2">
                                <label for="academic_head_position" class="block text-sm font-bold mb-2 text-gray-700">ตำแหน่ง (Position)</label>
                                <input type="text" id="academic_head_position" name="academic_head_position" class="w-full bg-gray-50 border border-gray-200 text-gray-700 rounded-xl px-4 py-3 focus:ring-4 focus:ring-blue-500/10 focus:border-blue-500 focus:bg-white hover:border-gray-300 outline-none transition-all duration-300 shadow-sm" value="<?= htmlspecialchars($settings['academic_head_position'] ?? '') ?>" placeholder="เช่น ครูผู้รับผิดชอบงานวิชาการโรงเรียน">
                            </div>
                            
                            <!-- Divider for Approval Information -->
                            <div class="sm:col-span-2 mt-2 pt-6 border-t border-gray-100">
                                <h4 class="text-md font-bold text-gray-800 mb-4 flex items-center gap-2">
                                    <i class="fas fa-calendar-check text-green-500"></i>
                                    ข้อมูลการอนุมัติ (Approval Information)
                                </h4>
                            </div>

                            <!-- Approved Date -->
                            <div class="sm:col-span-2">
                                <label for="approved_date" class="block text-sm font-bold mb-2 text-gray-700">วันที่อนุมัติผลการเรียน (Approved Date)</label>
                                <input type="date" id="approved_date" name="approved_date" class="w-full bg-gray-50 border border-gray-200 text-gray-700 rounded-xl px-4 py-3 focus:ring-4 focus:ring-blue-500/10 focus:border-blue-500 focus:bg-white hover:border-gray-300 outline-none transition-all duration-300 shadow-sm" value="<?= htmlspecialchars($settings['approved_date'] ?? '') ?>">
                            </div>
                        </div>
                    </div>

                    <div class="pt-6 mt-8 border-t border-gray-100 flex justify-end">
                        <button type="submit" class="bg-gradient-to-r from-indigo-600 to-blue-600 hover:from-indigo-700 hover:to-blue-700 text-white px-8 py-3.5 rounded-xl font-bold shadow-lg shadow-indigo-500/30 hover:shadow-indigo-600/40 transform hover:-translate-y-0.5 transition-all duration-300 flex items-center gap-2 text-sm">
                            <i class="fas fa-save"></i> บันทึกข้อมูลพื้นฐานโรงเรียน
                        </button>
                    </div>
                </form>
            </div>
            <!-- Tab 4: Holidays -->
            <div id="tabs-with-underline-4" class="hidden animate-fade-in" role="tabpanel" aria-labelledby="tabs-with-underline-item-4">
                <div class="max-w-4xl">
                    <div class="mb-8">
                        <h2 class="text-xl font-black text-gray-900 leading-relaxed">วันหยุดพิเศษ (Custom Holidays)</h2>
                        <p class="text-sm text-gray-500">เพิ่มวันหยุดพิเศษที่ไม่มีในปฏิทินของทางราชการ (เช่น วันสถาปนาโรงเรียน) เพื่อให้ระบบเช็คชื่อล็อกตารางในวันนั้นอัตโนมัติ</p>
                    </div>

                    <form action="<?= BASE_URL ?>/settings/add-holiday" method="POST" class="bg-gray-50/80 border border-gray-100 rounded-[1.5rem] p-6 mb-8 flex flex-col sm:flex-row gap-5 items-end shadow-sm">
                        <div class="flex-1 w-full">
                            <label for="holiday_date" class="block text-sm font-bold mb-2 text-gray-700">วันที่ (Date)</label>
                            <input type="date" id="holiday_date" name="holiday_date" required class="w-full bg-white border border-gray-200 text-gray-700 rounded-xl px-4 py-3 focus:ring-4 focus:ring-indigo-500/10 focus:border-indigo-500 hover:border-gray-300 outline-none transition-all duration-300 shadow-sm">
                        </div>
                        <div class="flex-1 w-full">
                            <label for="holiday_name" class="block text-sm font-bold mb-2 text-gray-700">ชื่อวันหยุด / กิจกรรม (Holiday Name)</label>
                            <input type="text" id="holiday_name" name="holiday_name" required placeholder="เช่น วันสถาปนาโรงเรียน" class="w-full bg-white border border-gray-200 text-gray-700 rounded-xl px-4 py-3 focus:ring-4 focus:ring-indigo-500/10 focus:border-indigo-500 hover:border-gray-300 outline-none transition-all duration-300 shadow-sm">
                        </div>
                        <div class="w-full sm:w-auto">
                            <button type="submit" class="w-full sm:w-auto bg-indigo-600 hover:bg-indigo-700 text-white px-6 py-3 rounded-xl font-bold shadow-md shadow-indigo-500/20 transform hover:-translate-y-0.5 transition-all duration-300 flex items-center justify-center gap-2 text-sm">
                                <i class="fas fa-plus"></i> เพิ่มวันหยุด
                            </button>
                        </div>
                    </form>

                    <div class="flex items-center gap-4 mb-6 mt-8">
                        <div class="h-px bg-gray-200 flex-1"></div>
                        <h3 class="text-sm font-bold text-gray-500 uppercase tracking-wider">รายการวันหยุด (Holiday List)</h3>
                        <div class="h-px bg-gray-200 flex-1"></div>
                    </div>

                    <div class="bg-white border border-gray-200 rounded-2xl overflow-hidden shadow-sm">
                        <table class="min-w-full divide-y divide-gray-100">
                            <thead class="bg-gray-50/80">
                                <tr>
                                    <th scope="col" class="px-6 py-4 text-start text-[11px] font-black text-gray-500 uppercase tracking-widest w-32">วันที่</th>
                                    <th scope="col" class="px-6 py-4 text-start text-[11px] font-black text-gray-500 uppercase tracking-widest">ชื่อวันหยุด / กิจกรรม</th>
                                    <th scope="col" class="px-6 py-4 text-end text-[11px] font-black text-gray-500 uppercase tracking-widest w-28">จัดการ</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                <?php if (empty($customHolidays)): ?>
                                <tr>
                                    <td colspan="3" class="px-6 py-12 text-center">
                                        <div class="w-12 h-12 bg-gray-50 rounded-full flex items-center justify-center mx-auto mb-3">
                                            <i class="fas fa-calendar-times text-gray-300 text-xl"></i>
                                        </div>
                                        <p class="text-sm text-gray-500 font-medium">ไม่มีรายการวันหยุดพิเศษที่เพิ่มเอง</p>
                                    </td>
                                </tr>
                                <?php else: ?>
                                    <?php 
                                    ksort($customHolidays);
                                    foreach ($customHolidays as $date => $name): 
                                        $timestamp = strtotime($date);
                                        $thaiDate = date('d/m/Y', $timestamp);
                                    ?>
                                    <tr class="hover:bg-gray-50/50 transition-colors group">
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-bold text-gray-900"><?= htmlspecialchars($date) ?></td>
                                        <td class="px-6 py-4 text-sm font-medium text-gray-600"><?= htmlspecialchars($name) ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap text-end text-sm">
                                            <form action="<?= BASE_URL ?>/settings/remove-holiday" method="POST" onsubmit="return confirm('ยืนยันการลบวันหยุดนี้?');">
                                                <input type="hidden" name="holiday_date" value="<?= htmlspecialchars($date) ?>">
                                                <button type="submit" class="inline-flex items-center justify-center w-8 h-8 text-red-400 hover:text-red-600 bg-transparent hover:bg-red-50 rounded-lg transition-colors opacity-0 group-hover:opacity-100 focus:opacity-100" title="ลบวันหยุด">
                                                    <i class="fas fa-trash-alt"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <div class="mt-6 bg-blue-50/50 border border-blue-100 rounded-2xl p-5 flex gap-4 text-sm shadow-sm">
                        <div class="w-8 h-8 rounded-full bg-blue-100 text-blue-600 flex items-center justify-center flex-shrink-0 mt-0.5">
                            <i class="fas fa-robot text-sm"></i>
                        </div>
                        <div>
                            <p class="font-bold text-blue-900">ระบบอัตโนมัติ (Automated System)</p>
                            <p class="mt-1 text-blue-700/80 leading-relaxed">ระบบมีการคำนวณวันหยุดราชการไทยทั่วไป (เช่น ปีใหม่ สงกรานต์ วันพ่อ) ไว้ให้อัตโนมัติแล้ว ไม่จำเป็นต้องเพิ่มลงในหน้านี้ซ้ำอีก ตารางจะล็อกวันหยุดให้อัตโนมัติในทุกๆ หน้าจอ</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tab 5: System Update -->
            <?php require __DIR__ . '/_tab_system_update.php'; ?>
        </div>
    </div>
</div>

<style>
/* Make the active tab visually distinct */
nav[aria-label="Tabs"] button.active {
    background: linear-gradient(to right, #4f46e5, #3b82f6) !important;
    color: white !important;
    box-shadow: 0 4px 14px 0 rgba(79, 70, 229, 0.39) !important;
    border-color: transparent !important;
    transform: translateY(-1px);
}
nav[aria-label="Tabs"] button.active i {
    color: white !important;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const tabButtons = document.querySelectorAll('nav[aria-label="Tabs"] button[role="tab"]');
    
    // Helper function to activate a tab
    const activateTab = (button) => {
        // 1. Remove active class from all buttons
        tabButtons.forEach(btn => btn.classList.remove('active'));
        
        // 2. Hide all tab panels
        document.querySelectorAll('[role="tabpanel"]').forEach(panel => panel.classList.add('hidden'));

        // 3. Add active class to clicked button
        button.classList.add('active');
        
        // 4. Show the target panel
        const targetSelector = button.getAttribute('data-hs-tab');
        if (targetSelector) {
            const targetPanel = document.querySelector(targetSelector);
            if (targetPanel) {
                targetPanel.classList.remove('hidden');
            }
        }
    };

    // Check URL parameters for active tab
    const urlParams = new URLSearchParams(window.location.search);
    const activeTab = urlParams.get('tab');
    
    if (activeTab) {
        let targetButton;
        if (activeTab === 'general') targetButton = document.getElementById('tabs-with-underline-item-1');
        else if (activeTab === 'school') targetButton = document.getElementById('tabs-with-underline-item-2');
        else if (activeTab === 'holidays') targetButton = document.getElementById('tabs-with-underline-item-4');
        else if (activeTab === 'updates') targetButton = document.getElementById('tabs-with-underline-item-5');
        
        if (targetButton) activateTab(targetButton);
    }
    
    tabButtons.forEach(button => {
        button.addEventListener('click', (e) => {
            e.preventDefault();
            activateTab(button);
        });
    });
});
</script>
