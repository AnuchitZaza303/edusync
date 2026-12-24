/**
 * EduSync - Main JavaScript
 * SweetAlert2 integration, AJAX form handlers, Captcha, Admin actions
 */

const BASE_URL = '/EduSync';

// ===== Toggle Password Visibility =====
function togglePassword(inputId, btn) {
    const input = document.getElementById(inputId);
    const icon = btn.querySelector('i');
    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.replace('fa-eye', 'fa-eye-slash');
    } else {
        input.type = 'password';
        icon.classList.replace('fa-eye-slash', 'fa-eye');
    }
}


// ===== Password Strength Checker =====
function checkPasswordStrength(password) {
    let strength = 0;
    if (password.length >= 6) strength++;
    if (password.length >= 10) strength++;
    if (/[A-Z]/.test(password) && /[a-z]/.test(password)) strength++;
    if (/[0-9]/.test(password) && /[^A-Za-z0-9]/.test(password)) strength++;

    const bars = ['strengthBar1', 'strengthBar2', 'strengthBar3', 'strengthBar4'];
    const colors = ['bg-red-500', 'bg-yellow-500', 'bg-blue-500', 'bg-green-500'];
    const texts = ['อ่อนแอ', 'พอใช้', 'ดี', 'แข็งแกร่ง'];

    bars.forEach((barId, i) => {
        const bar = document.getElementById(barId);
        bar.className = `h-1.5 flex-1 rounded-full transition-all duration-300 shadow-inner`;
        if (i < strength) {
            bar.classList.add(colors[Math.min(strength - 1, 3)]);
        } else {
            bar.classList.add('bg-gray-200');
        }
    });

    const textEl = document.getElementById('strengthText');
    if (password.length > 0) {
        textEl.textContent = `ระดับความปลอดภัย: ${texts[Math.max(strength - 1, 0)]}`;
        textEl.className = `text-[11px] font-bold uppercase tracking-wide mt-1 ${strength <= 1 ? 'text-red-500' : strength === 2 ? 'text-yellow-600' : strength === 3 ? 'text-blue-500' : 'text-green-500'}`;
    } else {
        textEl.textContent = '';
    }
}

// ===== AJAX Form Submit Helper =====
async function submitForm(formId, btnId) {
    const form = document.getElementById(formId);
    const btn = document.getElementById(btnId);
    const originalHtml = btn.innerHTML;

    // Disable button & show spinner
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner"></span><span>กำลังดำเนินการ...</span>';

    try {
        const formData = new FormData(form);
        const res = await fetch(form.action, {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });

        const data = await res.json();

        if (data.success) {
            await Swal.fire({
                icon: 'success',
                title: 'สำเร็จ!',
                text: data.message,
                timer: 2000,
                timerProgressBar: true,
                showConfirmButton: false,
            });

            if (data.redirect) {
                window.location.href = data.redirect;
            }
        } else {
            Swal.fire({
                icon: 'error',
                title: 'ผิดพลาด!',
                text: data.message,
                confirmButtonText: 'ตกลง',
            });
        }
    } catch (err) {
        Swal.fire({
            icon: 'error',
            title: 'เกิดข้อผิดพลาด!',
            text: 'ไม่สามารถเชื่อมต่อกับเซิร์ฟเวอร์ได้ กรุณาลองใหม่',
            confirmButtonText: 'ตกลง',
        });
        console.error('Form submit error:', err);
    } finally {
        btn.disabled = false;
        btn.innerHTML = originalHtml;
    }
}

// ===== Admin: Select and Change User Role (Bespoke UI Cards) =====
async function selectAndChangeRole(userId, username, currentRole) {
    let activeRole = currentRole || 'user';

    const modalHtml = `
        <div style="text-align: center; margin-bottom: 20px;">
            <div style="width: 52px; height: 52px; border-radius: 16px; background: linear-gradient(135deg, #2563eb, #4f46e5); color: #ffffff; display: inline-flex; align-items: center; justify-content: center; font-size: 22px; margin-bottom: 12px; box-shadow: 0 8px 20px -4px rgba(37, 99, 235, 0.35);">
                <i class="fas fa-user-shield"></i>
            </div>
            <h3 style="font-size: 20px; font-weight: 800; color: #0f172a; margin: 0 0 6px 0; letter-spacing: -0.02em;">กำหนดสิทธิ์การใช้งาน</h3>
            <p style="font-size: 13px; color: #64748b; margin: 0;">
                เลือกสิทธิ์และระดับการเข้าถึงระบบสำหรับ 
                <span style="font-weight: 700; color: #1e293b; background: #f1f5f9; padding: 2px 8px; border-radius: 6px; border: 1px solid #e2e8f0; font-family: monospace;">@${username}</span>
            </p>
        </div>

        <div class="role-modal-container">
            <!-- Card 1: Admin -->
            <div class="role-card-item ${activeRole === 'admin' ? 'selected-admin' : ''}" data-role="admin">
                <input type="radio" name="modal_role" value="admin" style="display:none;" ${activeRole === 'admin' ? 'checked' : ''}>
                <div class="role-card-icon" style="background:#f3e8ff; color:#9333ea; border:1px solid #e9d5ff;">
                    <i class="fas fa-shield-halved"></i>
                </div>
                <div class="role-card-body">
                    <div class="role-card-header">
                        <span class="role-card-title">ผู้ดูแลระบบ</span>
                        <span style="font-size: 11px; font-weight: 600; color: #64748b;">(Admin)</span>
                        <span class="role-card-tag" style="background:#f3e8ff; color:#7e22ce; border:1px solid #e9d5ff;">สิทธิ์สูงสุด</span>
                    </div>
                    <p class="role-card-desc">เข้าถึงได้ทุกส่วนของระบบ จัดการบัญชีบุคลากร และตั้งค่าระบบหลักทั้งหมด</p>
                </div>
                <div class="role-card-radio"></div>
            </div>

            <!-- Card 2: Academic -->
            <div class="role-card-item ${activeRole === 'academic' ? 'selected-academic' : ''}" data-role="academic">
                <input type="radio" name="modal_role" value="academic" style="display:none;" ${activeRole === 'academic' ? 'checked' : ''}>
                <div class="role-card-icon" style="background:#dbeafe; color:#2563eb; border:1px solid #bfdbfe;">
                    <i class="fas fa-graduation-cap"></i>
                </div>
                <div class="role-card-body">
                    <div class="role-card-header">
                        <span class="role-card-title">ฝ่ายวิชาการ</span>
                        <span style="font-size: 11px; font-weight: 600; color: #64748b;">(Academic)</span>
                        <span class="role-card-tag" style="background:#dbeafe; color:#1d4ed8; border:1px solid #bfdbfe;">วิชาการ & ทะเบียน</span>
                    </div>
                    <p class="role-card-desc">จัดการปีการศึกษา ข้อมูลนักเรียน จัดการชั้นเรียน และงานทะเบียนวิชาการ</p>
                </div>
                <div class="role-card-radio"></div>
            </div>

            <!-- Card 3: Personnel -->
            <div class="role-card-item ${activeRole === 'personnel' ? 'selected-personnel' : ''}" data-role="personnel">
                <input type="radio" name="modal_role" value="personnel" style="display:none;" ${activeRole === 'personnel' ? 'checked' : ''}>
                <div class="role-card-icon" style="background:#ecfdf5; color:#059669; border:1px solid #a7f3d0;">
                    <i class="fas fa-user-tie"></i>
                </div>
                <div class="role-card-body">
                    <div class="role-card-header">
                        <span class="role-card-title">ฝ่ายบริหารงานบุคคล</span>
                        <span style="font-size: 11px; font-weight: 600; color: #64748b;">(Personnel)</span>
                        <span class="role-card-tag" style="background:#ecfdf5; color:#047857; border:1px solid #a7f3d0;">บุคลากร & อัตรากำลัง</span>
                    </div>
                    <p class="role-card-desc">จัดการข้อมูลบุคลากร ครู ประวัติการทำงาน การประเมิน และงานอัตรากำลัง</p>
                </div>
                <div class="role-card-radio"></div>
            </div>

            <!-- Card 4: General Affairs -->
            <div class="role-card-item ${activeRole === 'general' ? 'selected-general' : ''}" data-role="general">
                <input type="radio" name="modal_role" value="general" style="display:none;" ${activeRole === 'general' ? 'checked' : ''}>
                <div class="role-card-icon" style="background:#fffbeb; color:#d97706; border:1px solid #fde68a;">
                    <i class="fas fa-building-columns"></i>
                </div>
                <div class="role-card-body">
                    <div class="role-card-header">
                        <span class="role-card-title">ฝ่ายบริหารงานทั่วไป</span>
                        <span style="font-size: 11px; font-weight: 600; color: #64748b;">(General)</span>
                        <span class="role-card-tag" style="background:#fffbeb; color:#b45309; border:1px solid #fde68a;">บริหารทั่วไป & อาคาร</span>
                    </div>
                    <p class="role-card-desc">ดูแลงานสารบรรณ อาคารสถานที่ พัสดุ ทรัพย์สิน และงานธุรการทั่วไป</p>
                </div>
                <div class="role-card-radio"></div>
            </div>

            <!-- Card 5: User -->
            <div class="role-card-item ${activeRole === 'user' ? 'selected-user' : ''}" data-role="user">
                <input type="radio" name="modal_role" value="user" style="display:none;" ${activeRole === 'user' ? 'checked' : ''}>
                <div class="role-card-icon" style="background:#ffedd5; color:#ea580c; border:1px solid #fed7aa;">
                    <i class="fas fa-chalkboard-user"></i>
                </div>
                <div class="role-card-body">
                    <div class="role-card-header">
                        <span class="role-card-title">ผู้ใช้ทั่วไป</span>
                        <span style="font-size: 11px; font-weight: 600; color: #64748b;">(User)</span>
                        <span class="role-card-tag" style="background:#ffedd5; color:#c2410c; border:1px solid #fed7aa;">ธุรการชั้นเรียน</span>
                    </div>
                    <p class="role-card-desc">บันทึกข้อมูลประจำวัน เช็กชื่อ ดื่มนม อาหารกลางวัน แปรงฟัน และพัฒนาการ</p>
                </div>
                <div class="role-card-radio"></div>
            </div>
        </div>
    `;

    const result = await Swal.fire({
        html: modalHtml,
        showCancelButton: true,
        confirmButtonText: '<i class="fas fa-check" style="margin-right: 4px;"></i> บันทึกสิทธิ์',
        cancelButtonText: 'ยกเลิก',
        customClass: {
            popup: 'role-modal-popup',
            actions: 'role-modal-actions',
            confirmButton: 'role-modal-confirm-btn',
            cancelButton: 'role-modal-cancel-btn',
        },
        buttonsStyling: false,
        didOpen: (popup) => {
            const cards = popup.querySelectorAll('.role-card-item');
            cards.forEach(card => {
                card.addEventListener('click', () => {
                    const role = card.getAttribute('data-role');
                    activeRole = role;

                    cards.forEach(c => {
                        c.classList.remove('selected-admin', 'selected-academic', 'selected-personnel', 'selected-general', 'selected-user');
                        const radio = c.querySelector('input[type="radio"]');
                        if (radio) radio.checked = false;
                    });

                    card.classList.add(`selected-${role}`);
                    const currentRadio = card.querySelector('input[type="radio"]');
                    if (currentRadio) currentRadio.checked = true;
                });
            });
        },
        preConfirm: async () => {
            if (!activeRole) {
                Swal.showValidationMessage('กรุณาเลือกสิทธิ์ที่ต้องการ');
                return false;
            }

            if (activeRole === currentRole) {
                Swal.showValidationMessage(`ผู้ใช้ @${username} มีสิทธิ์นี้อยู่แล้ว`);
                return false;
            }

            try {
                const formData = new FormData();
                formData.append('user_id', userId);
                formData.append('role', activeRole);

                const res = await fetch(`${BASE_URL}/admin/update-role`, {
                    method: 'POST',
                    body: formData,
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                });

                const data = await res.json();
                if (!data.success) {
                    Swal.showValidationMessage(data.message || 'เกิดข้อผิดพลาดในการเปลี่ยนสิทธิ์');
                    return false;
                }
                return data;
            } catch (err) {
                Swal.showValidationMessage('ไม่สามารถเชื่อมต่อกับเซิร์ฟเวอร์ได้');
                return false;
            }
        }
    });

    if (result.isConfirmed && result.value) {
        await Swal.fire({
            icon: 'success',
            title: 'บันทึกสิทธิ์สำเร็จ!',
            text: result.value.message,
            timer: 1600,
            timerProgressBar: true,
            showConfirmButton: false,
            customClass: {
                popup: 'role-modal-popup'
            }
        });
        window.location.reload();
    }
}

// ===== Admin: Change User Role =====
async function changeRole(userId, newRole, username) {
    const roleLabels = {
        'admin': 'ผู้ดูแลระบบ',
        'academic': 'ฝ่ายวิชาการ',
        'personnel': 'ฝ่ายบริหารงานบุคคล',
        'general': 'ฝ่ายบริหารงานทั่วไป',
        'user': 'ผู้ใช้ทั่วไป'
    };
    const roleName = roleLabels[newRole] || 'ผู้ใช้ทั่วไป';

    const result = await Swal.fire({
        icon: 'question',
        title: 'ยืนยันเปลี่ยนสิทธิ์?',
        html: `ต้องการเปลี่ยนสิทธิ์ของ <strong>@${username}</strong> เป็น <strong>${roleName}</strong> หรือไม่?`,
        showCancelButton: true,
        confirmButtonText: 'ยืนยัน',
        cancelButtonText: 'ยกเลิก',
        confirmButtonColor: '#2563eb',
        cancelButtonColor: '#64748b',
    });

    if (!result.isConfirmed) return;

    try {
        const formData = new FormData();
        formData.append('user_id', userId);
        formData.append('role', newRole);

        const res = await fetch(`${BASE_URL}/admin/update-role`, {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });

        const data = await res.json();

        if (data.success) {
            await Swal.fire({
                icon: 'success',
                title: 'สำเร็จ!',
                text: data.message,
                timer: 1500,
                timerProgressBar: true,
                showConfirmButton: false,
            });
            window.location.reload();
        } else {
            Swal.fire({
                icon: 'error',
                title: 'ผิดพลาด!',
                text: data.message,
                confirmButtonText: 'ตกลง',
            });
        }
    } catch (err) {
        Swal.fire({
            icon: 'error',
            title: 'เกิดข้อผิดพลาด!',
            text: 'ไม่สามารถเชื่อมต่อกับเซิร์ฟเวอร์ได้',
            confirmButtonText: 'ตกลง',
        });
    }
}

// ===== Admin: Approve User =====
async function approveUser(userId, username) {
    const result = await Swal.fire({
        icon: 'question',
        title: 'อนุมัติผู้ใช้งาน?',
        html: `ต้องการอนุมัติการสมัครสมาชิกของ <strong>@${username}</strong> หรือไม่?`,
        showCancelButton: true,
        confirmButtonText: 'อนุมัติ',
        cancelButtonText: 'ยกเลิก',
        confirmButtonColor: '#10b981',
    });

    if (!result.isConfirmed) return;

    try {
        const formData = new FormData();
        formData.append('user_id', userId);

        const res = await fetch(`${BASE_URL}/admin/approve-user`, {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });

        const data = await res.json();

        if (data.success) {
            await Swal.fire({
                icon: 'success',
                title: 'สำเร็จ!',
                text: data.message,
                timer: 1500,
                timerProgressBar: true,
                showConfirmButton: false,
            });
            window.location.reload();
        } else {
            Swal.fire({
                icon: 'error',
                title: 'ผิดพลาด!',
                text: data.message,
                confirmButtonText: 'ตกลง',
            });
        }
    } catch (err) {
        Swal.fire({
            icon: 'error',
            title: 'เกิดข้อผิดพลาด!',
            text: 'ไม่สามารถเชื่อมต่อกับเซิร์ฟเวอร์ได้',
            confirmButtonText: 'ตกลง',
        });
    }
}

// ===== Admin: Delete User =====
async function deleteUser(userId, username) {
    const result = await Swal.fire({
        icon: 'warning',
        title: 'ลบผู้ใช้?',
        html: `ต้องการลบบัญชี <strong>@${username}</strong> หรือไม่?<br><small class="text-slate-500">การดำเนินการนี้ไม่สามารถย้อนกลับได้</small>`,
        showCancelButton: true,
        confirmButtonText: 'ลบเลย',
        cancelButtonText: 'ยกเลิก',
        confirmButtonColor: '#ef4444',
    });

    if (!result.isConfirmed) return;

    try {
        const formData = new FormData();
        formData.append('user_id', userId);

        const res = await fetch(`${BASE_URL}/admin/delete-user`, {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });

        const data = await res.json();

        if (data.success) {
            // Animate row removal
            const row = document.querySelector(`tr[data-user-id="${userId}"]`);
            if (row) {
                row.style.transition = 'all 0.4s ease';
                row.style.opacity = '0';
                row.style.transform = 'translateX(20px)';
                setTimeout(() => row.remove(), 400);
            }

            Swal.fire({
                icon: 'success',
                title: 'ลบสำเร็จ!',
                text: data.message,
                timer: 1500,
                timerProgressBar: true,
                showConfirmButton: false,
            });

            // Reload after delay to update stats
            setTimeout(() => window.location.reload(), 1800);
        } else {
            Swal.fire({
                icon: 'error',
                title: 'ผิดพลาด!',
                text: data.message,
                confirmButtonText: 'ตกลง',
            });
        }
    } catch (err) {
        Swal.fire({
            icon: 'error',
            title: 'เกิดข้อผิดพลาด!',
            text: 'ไม่สามารถเชื่อมต่อกับเซิร์ฟเวอร์ได้',
            confirmButtonText: 'ตกลง',
        });
    }
}

// ===== Admin: Refresh Users Table =====
function refreshUsers() {
    window.location.reload();
}

// ===== DOM Ready =====
document.addEventListener('DOMContentLoaded', function () {

    // Login Form
    const loginForm = document.getElementById('loginForm');
    if (loginForm) {
        loginForm.addEventListener('submit', function (e) {
            e.preventDefault();
            grecaptcha.ready(function() {
                grecaptcha.execute('6LcoSoMtAAAAAFKOk9kN3HJC-89__UN1vDeWFPxg', {action: 'login'}).then(function(token) {
                    document.getElementById('recaptcha_token').value = token;
                    submitForm('loginForm', 'loginBtn');
                });
            });
        });
    }

    // Register Form
    const registerForm = document.getElementById('registerForm');
    if (registerForm) {
        registerForm.addEventListener('submit', function (e) {
            e.preventDefault();

            // Client-side validation
            const password = document.getElementById('reg_password').value;
            const confirmPassword = document.getElementById('reg_confirm_password').value;

            if (password.length < 6) {
                Swal.fire({
                    icon: 'warning',
                    title: 'รหัสผ่านสั้นเกินไป',
                    text: 'รหัสผ่านต้องมีอย่างน้อย 6 ตัวอักษร',
                    confirmButtonText: 'ตกลง',
                });
                return;
            }

            if (password !== confirmPassword) {
                Swal.fire({
                    icon: 'warning',
                    title: 'รหัสผ่านไม่ตรงกัน',
                    text: 'กรุณากรอกรหัสผ่านและยืนยันรหัสผ่านให้ตรงกัน',
                    confirmButtonText: 'ตกลง',
                });
                return;
            }

            grecaptcha.ready(function() {
                grecaptcha.execute('6LcoSoMtAAAAAFKOk9kN3HJC-89__UN1vDeWFPxg', {action: 'register'}).then(function(token) {
                    document.getElementById('recaptcha_token_reg').value = token;
                    submitForm('registerForm', 'registerBtn');
                });
            });
        });

        // Password strength indicator
        const passwordInput = document.getElementById('reg_password');
        const strengthContainer = document.getElementById('passwordStrength');

        if (passwordInput && strengthContainer) {
            passwordInput.addEventListener('input', function () {
                if (this.value.length > 0) {
                    strengthContainer.classList.remove('hidden');
                } else {
                    strengthContainer.classList.add('hidden');
                }
                checkPasswordStrength(this.value);
            });
        }
    }
});
