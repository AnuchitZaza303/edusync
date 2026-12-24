<?php
/**
 * EduSync - Controller: AuthController
 * จัดการ Login, Register, Logout และ Captcha
 */

namespace App\Controllers;

use App\Models\Classroom;
use App\Models\Student;
use App\Models\Attendance;
use App\Models\Milk;
use App\Models\Lunch;
use App\Models\Toothbrush;
use App\Models\Growth;
use App\Models\AcademicYear;
use App\Models\SystemSetting;
use App\Models\CustomHoliday;
use App\Models\User;
use App\Helpers\ThaiHolidayHelper;
use App\Middleware\Auth;


class AuthController
{
    private User $userModel;

    public function __construct()
    {
        $this->userModel = new User();
    }

    /**
     * แสดงหน้า Login
     */
    public function showLogin(): void
    {
        // ถ้า login แล้ว redirect ไปหน้าที่เหมาะสม
        if (Auth::isLoggedIn()) {
            $this->redirectByRole();
            return;
        }

        $pageTitle = 'เข้าสู่ระบบ';
        $content = BASE_PATH . '/views/auth/login.php';
        require BASE_PATH . '/views/layouts/main.php';
    }

    /**
     * แสดงหน้า Register
     */
    public function showRegister(): void
    {
        if (Auth::isLoggedIn()) {
            $this->redirectByRole();
            return;
        }

        $pageTitle = 'สมัครสมาชิก';
        $content = BASE_PATH . '/views/auth/register.php';
        require BASE_PATH . '/views/layouts/main.php';
    }

    /**
     * ดำเนินการ Login
     */
    public function login(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $recaptchaToken = trim($_POST['recaptcha_token'] ?? '');

        // Validate reCAPTCHA
        $recaptchaResult = $this->verifyRecaptchaV3($recaptchaToken);
        if ($recaptchaResult !== true) {
            echo json_encode(['success' => false, 'message' => 'ตรวจสอบความปลอดภัยไม่ผ่าน: ' . $recaptchaResult]);
            return;
        }

        // Validate inputs
        if (empty($username) || empty($password)) {
            echo json_encode(['success' => false, 'message' => 'กรุณากรอกชื่อผู้ใช้งานและรหัสผ่าน']);
            return;
        }

        // Find user
        $user = $this->userModel->findByUsername($username);
        if (!$user) {
            echo json_encode(['success' => false, 'message' => 'ชื่อผู้ใช้งานหรือรหัสผ่านไม่ถูกต้อง']);
            return;
        }

        // Verify password
        if (!$this->userModel->verifyPassword($password, $user['password'])) {
            echo json_encode(['success' => false, 'message' => 'ชื่อผู้ใช้งานหรือรหัสผ่านไม่ถูกต้อง']);
            return;
        }

        // Set session (ป้องกัน Session Fixation)
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
        $_SESSION['user_id']    = (string) $user['_id'];
        $_SESSION['username']   = $user['username'];
        $_SESSION['first_name'] = $user['first_name'];
        $_SESSION['last_name']  = $user['last_name'];
        $_SESSION['email']      = $user['email'];
        $_SESSION['user_role']  = $user['role'];
        $_SESSION['is_approved'] = $user['is_approved'] ?? true;

        // Determine redirect
        // ทุกคนที่ล็อกอินสำเร็จ จะถูกส่งไปหน้า Welcome Page (หน้าแรก /)
        $redirect = BASE_URL . '/';

        echo json_encode([
            'success'  => true,
            'message'  => 'เข้าสู่ระบบสำเร็จ!',
            'redirect' => $redirect
        ]);
    }

    /**
     * ดำเนินการ Register
     */
    public function register(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        $username        = trim($_POST['username'] ?? '');
        $firstName       = trim($_POST['first_name'] ?? '');
        $lastName        = trim($_POST['last_name'] ?? '');
        $email           = trim($_POST['email'] ?? '');
        $password        = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        $recaptchaToken  = trim($_POST['recaptcha_token'] ?? '');

        // Validate reCAPTCHA
        $recaptchaResult = $this->verifyRecaptchaV3($recaptchaToken);
        if ($recaptchaResult !== true) {
            echo json_encode(['success' => false, 'message' => 'ตรวจสอบความปลอดภัยไม่ผ่าน: ' . $recaptchaResult]);
            return;
        }

        // Validate required fields
        if (empty($username) || empty($firstName) || empty($lastName) || empty($email) || empty($password)) {
            echo json_encode(['success' => false, 'message' => 'กรุณากรอกข้อมูลให้ครบทุกช่อง']);
            return;
        }

        // Validate username (อักขระอังกฤษ, ตัวเลข, _ เท่านั้น, 3-30 ตัว)
        if (!preg_match('/^[a-zA-Z0-9_]{3,30}$/', $username)) {
            echo json_encode(['success' => false, 'message' => 'ชื่อผู้ใช้งานต้องเป็นภาษาอังกฤษ ตัวเลข หรือ _ (3-30 ตัวอักษร)']);
            return;
        }

        // Validate email
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            echo json_encode(['success' => false, 'message' => 'รูปแบบอีเมลไม่ถูกต้อง']);
            return;
        }

        // Validate password length
        if (strlen($password) < 6) {
            echo json_encode(['success' => false, 'message' => 'รหัสผ่านต้องมีอย่างน้อย 6 ตัวอักษร']);
            return;
        }

        // Validate password match
        if ($password !== $confirmPassword) {
            echo json_encode(['success' => false, 'message' => 'รหัสผ่านและยืนยันรหัสผ่านไม่ตรงกัน']);
            return;
        }

        // Check duplicate username
        if ($this->userModel->findByUsername($username)) {
            echo json_encode(['success' => false, 'message' => 'ชื่อผู้ใช้งานนี้ถูกใช้งานแล้ว']);
            return;
        }

        // Check duplicate email
        if ($this->userModel->findByEmail($email)) {
            echo json_encode(['success' => false, 'message' => 'อีเมลนี้ถูกใช้งานแล้ว']);
            return;
        }

        // Create user
        try {
            $this->userModel->create([
                'username'   => $username,
                'first_name' => $firstName,
                'last_name'  => $lastName,
                'email'      => $email,
                'password'   => $password,
                'role'       => 'user',
            ]);

            echo json_encode([
                'success'  => true,
                'message'  => 'สมัครสมาชิกสำเร็จ! บัญชีของคุณกำลังรอการอนุมัติจากผู้ดูแลระบบ',
                'redirect' => BASE_URL . '/login'
            ]);
        } catch (\Throwable $e) {
            error_log('AuthController::register error: ' . $e->getMessage());
            echo json_encode(['success' => false, 'message' => 'เกิดข้อผิดพลาดในการสมัครสมาชิก กรุณาลองใหม่อีกครั้ง']);
        }
    }

    /**
     * Logout
     */
    public function logout(): void
    {
        session_destroy();
        header('Location: ' . BASE_URL . '/login');
        exit;
    }

    /**
     * ตรวจสอบ Google reCAPTCHA v3
     */
    private function verifyRecaptchaV3(string $token)
    {
        if (empty($token)) {
            return "Token is empty";
        }
        $secretKey = trim((string)(getenv('RECAPTCHA_SECRET_KEY') ?: ''));
        if ($secretKey === '') {
            $secretKey = '6LcoSoMtAAAAAFYGvFwSjmHQeOj1g0YfWaRLUJSA';
        }
        $url = 'https://www.google.com/recaptcha/api/siteverify';
        
        $data = [
            'secret' => $secretKey,
            'response' => $token
        ];
        
        $options = [
            'http' => [
                'header'  => "Content-type: application/x-www-form-urlencoded\r\n",
                'method'  => 'POST',
                'content' => http_build_query($data),
                'timeout' => 10,
            ]
        ];
        
        $context  = stream_context_create($options);
        $response = @file_get_contents($url, false, $context);
        
        if ($response === false) {
            error_log("reCAPTCHA verification failed: unable to connect to Google");
            return "Connection to Google failed";
        }
        
        $responseData = json_decode($response);
        
        if (!isset($responseData->success) || !$responseData->success) {
            return "Google rejected token";
        }
        if (!isset($responseData->score) || $responseData->score < 0.5) {
            return "Score too low";
        }
        
        return true;
    }

    /**
     * Redirect ตาม role ของผู้ใช้
     */
    private function redirectByRole(): void
    {
        // Redirect ทุกคนไปที่หน้า Welcome Page (หน้าแรกสุด /) 
        // ตามความต้องการที่ว่า "ทุก user ไม่ว่าจะ role ไหน หลังจากที่ login หรือ register เข้ามาจะต้องเห็น"
        header('Location: ' . BASE_URL . '/');
        exit;
    }
}
