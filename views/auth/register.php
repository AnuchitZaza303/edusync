<?php
$sysSettings = \App\Models\SystemSetting::getAll();
$appLogo = $sysSettings['app_logo'] ?? '';
$appName = htmlspecialchars($sysSettings['app_name'] ?? 'EduSync');
$appNameTh = htmlspecialchars($sysSettings['app_name_th'] ?? 'ระบบบริหารจัดการธุรการชั้นเรียน');
?>
<div class="flex items-center justify-center py-4 px-4 sm:px-6 lg:px-8 relative z-10 overflow-hidden min-h-[70vh]">
    <!-- Ambient Background Decorations -->
    <div class="absolute top-[-10%] right-[-10%] w-[40%] h-[40%] rounded-full bg-accent/5 blur-3xl -z-10"></div>
    <div class="absolute bottom-[-10%] left-[-10%] w-[40%] h-[40%] rounded-full bg-primary/5 blur-3xl -z-10"></div>

    <div class="w-full max-w-3xl bg-white/95 backdrop-blur-xl border border-gray-100 rounded-2xl shadow-xl animate-fade-in relative">
        <div class="p-4 sm:p-6">
            <div class="text-center mb-5">
                <!-- System Logo -->
                <div class="inline-flex items-center justify-center mb-3">
                    <?php if ($appLogo): ?>
                        <div class="w-24 h-24 flex items-center justify-center transform hover:scale-105 transition-all">
                            <img src="<?= BASE_URL . $appLogo ?>" alt="<?= $appName ?>" class="max-w-full max-h-full object-contain drop-shadow-lg">
                        </div>
                    <?php else: ?>
                        <div class="w-16 h-16 bg-gradient-to-tr from-primary to-accent rounded-2xl flex items-center justify-center shadow-lg shadow-primary/30 transform hover:scale-105 transition-all">
                            <i class="fas fa-graduation-cap text-3xl sm:text-4xl text-white"></i>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- System Title -->
                <div class="flex flex-col items-center justify-center mb-2">
                    <span class="text-2xl font-black bg-gradient-to-r from-primary to-accent bg-clip-text text-transparent leading-tight"><?= $appName ?></span>
                    <?php if (!empty($appNameTh)): ?>
                        <span class="text-xs font-bold text-gray-500 mt-0.5"><?= $appNameTh ?></span>
                    <?php endif; ?>
                </div>

                <h1 class="block text-lg font-black text-gray-800 tracking-tight mt-3">สมัครสมาชิก (Sign up)</h1>
                <p class="mt-1 text-sm font-medium text-gray-500">
                    มีบัญชีผู้ใช้งานอยู่แล้ว?
                    <a class="text-primary decoration-2 hover:underline font-bold focus:outline-none focus:underline transition-all" href="<?= BASE_URL ?>/login">
                        เข้าสู่ระบบที่นี่
                    </a>
                </p>
            </div>

            <div class="mt-4">
                <!-- Form -->
                <form id="registerForm" method="POST" action="<?= BASE_URL ?>/register" novalidate>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        
                        <!-- Username -->
                        <div>
                            <label for="reg_username" class="block text-xs font-bold text-gray-600 uppercase tracking-wide mb-2"><i class="fas fa-at text-primary mr-1"></i> ชื่อผู้ใช้งาน (Username)</label>
                            <div class="relative">
                                <input type="text" id="reg_username" name="username" class="py-2.5 px-3 block w-full border-gray-200 rounded-xl text-sm focus:border-primary focus:ring-primary border shadow-sm transition-all focus:bg-white bg-gray-50 hover:bg-white" required placeholder="ภาษาอังกฤษ ตัวเลข หรือ _ (3-30 ตัว)" aria-describedby="username-error">
                            </div>
                        </div>

                        <!-- Email -->
                        <div>
                            <label for="reg_email" class="block text-xs font-bold text-gray-600 uppercase tracking-wide mb-2"><i class="fas fa-envelope text-primary mr-1"></i> อีเมล (Email Address)</label>
                            <div class="relative">
                                <input type="email" id="reg_email" name="email" class="py-2.5 px-3 block w-full border-gray-200 rounded-xl text-sm focus:border-primary focus:ring-primary border shadow-sm transition-all focus:bg-white bg-gray-50 hover:bg-white" required placeholder="example@email.com">
                            </div>
                        </div>

                        <!-- First Name -->
                        <div>
                            <label for="reg_first_name" class="block text-xs font-bold text-gray-600 uppercase tracking-wide mb-2"><i class="fas fa-id-card text-primary mr-1"></i> ชื่อ (First Name)</label>
                            <input type="text" id="reg_first_name" name="first_name" class="py-2.5 px-3 block w-full border-gray-200 rounded-xl text-sm focus:border-primary focus:ring-primary border shadow-sm transition-all focus:bg-white bg-gray-50 hover:bg-white" required placeholder="กรอกชื่อ">
                        </div>

                        <!-- Last Name -->
                        <div>
                            <label for="reg_last_name" class="block text-xs font-bold text-gray-600 uppercase tracking-wide mb-2"><i class="fas fa-id-card-clip text-primary mr-1"></i> นามสกุล (Last Name)</label>
                            <input type="text" id="reg_last_name" name="last_name" class="py-2.5 px-3 block w-full border-gray-200 rounded-xl text-sm focus:border-primary focus:ring-primary border shadow-sm transition-all focus:bg-white bg-gray-50 hover:bg-white" required placeholder="กรอกนามสกุล">
                        </div>

                        <!-- Password -->
                        <div>
                            <label for="reg_password" class="block text-xs font-bold text-gray-600 uppercase tracking-wide mb-2"><i class="fas fa-lock text-primary mr-1"></i> รหัสผ่าน (Password)</label>
                            <div class="relative">
                                <input type="password" id="reg_password" name="password" required minlength="6" class="py-2.5 px-3 block w-full border-gray-200 rounded-xl text-sm focus:border-primary focus:ring-primary border shadow-sm transition-all focus:bg-white bg-gray-50 hover:bg-white" placeholder="อย่างน้อย 6 ตัวอักษร">
                                <button type="button" onclick="togglePassword('reg_password', this)" class="absolute inset-y-0 end-0 flex items-center px-4 text-gray-400 hover:text-primary transition focus:outline-none">
                                    <i class="fas fa-eye text-sm"></i>
                                </button>
                            </div>
                        </div>

                        <!-- Confirm Password -->
                        <div>
                            <label for="reg_confirm_password" class="block text-xs font-bold text-gray-600 uppercase tracking-wide mb-2"><i class="fas fa-lock text-primary mr-1"></i> ยืนยันรหัสผ่าน (Confirm)</label>
                            <div class="relative">
                                <input type="password" id="reg_confirm_password" name="confirm_password" required class="py-2.5 px-3 block w-full border-gray-200 rounded-xl text-sm focus:border-primary focus:ring-primary border shadow-sm transition-all focus:bg-white bg-gray-50 hover:bg-white" placeholder="กรอกอีกครั้ง">
                                <button type="button" onclick="togglePassword('reg_confirm_password', this)" class="absolute inset-y-0 end-0 flex items-center px-4 text-gray-400 hover:text-primary transition focus:outline-none">
                                    <i class="fas fa-eye text-sm"></i>
                                </button>
                            </div>
                        </div>
                        
                        <!-- Password Strength Indicator -->
                        <div id="passwordStrength" class="hidden md:col-span-2 mt-1 max-w-lg mx-auto w-full">
                            <div class="flex gap-1.5 mb-2">
                                <div class="h-1.5 flex-1 rounded-full bg-gray-200 transition-all duration-300 shadow-inner" id="strengthBar1"></div>
                                <div class="h-1.5 flex-1 rounded-full bg-gray-200 transition-all duration-300 shadow-inner" id="strengthBar2"></div>
                                <div class="h-1.5 flex-1 rounded-full bg-gray-200 transition-all duration-300 shadow-inner" id="strengthBar3"></div>
                                <div class="h-1.5 flex-1 rounded-full bg-gray-200 transition-all duration-300 shadow-inner" id="strengthBar4"></div>
                            </div>
                            <p id="strengthText" class="text-[11px] font-bold text-gray-500 uppercase tracking-wide text-center"></p>
                        </div>

                        <div class="md:col-span-1 mt-1">
                            <!-- reCAPTCHA v3 Token -->
                            <input type="hidden" name="recaptcha_token" id="recaptcha_token_reg" value="">
                        
                            <!-- Google reCAPTCHA v3 Script -->
                            <script src="https://www.google.com/recaptcha/api.js?render=6LcoSoMtAAAAAFKOk9kN3HJC-89__UN1vDeWFPxg"></script>
                        </div>

                        <!-- Submit button -->
                        <div class="md:col-span-1 flex items-end mt-1">
                            <button type="submit" id="registerBtn" class="w-full py-2.5 px-4 inline-flex justify-center items-center gap-x-2 text-sm font-bold rounded-xl border border-transparent bg-primary text-white hover:bg-primary-dark focus:outline-none focus:ring-2 focus:ring-primary focus:ring-offset-2 disabled:opacity-50 disabled:pointer-events-none shadow-md shadow-primary/30 transform active:scale-[0.98] transition-all h-[42px]">
                                <i class="fas fa-user-plus text-lg"></i> สมัครสมาชิก
                            </button>
                        </div>
                    </div>
                </form>
                <!-- End Form -->
            </div>
        </div>
    </div>
</div>
