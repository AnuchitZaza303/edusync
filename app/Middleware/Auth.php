<?php
/**
 * EduSync - Middleware: Auth
 * ตรวจสอบ session และสิทธิ์ผู้ใช้
 */

namespace App\Middleware;

class Auth
{
    /**
     * ตรวจสอบว่า login อยู่หรือไม่ พร้อมอัปเดตเวลาล่าสุด
     */
    public static function isLoggedIn(): bool
    {
        self::checkSessionTimeout();
        return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
    }

    /**
     * ตรวจสอบเวลาหมดอายุของ session (30 นาที)
     */
    private static function checkSessionTimeout(): void
    {
        $timeout_duration = 1800; // 30 นาที

        if (isset($_SESSION['user_id'])) {
            if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > $timeout_duration) {
                // หมดเวลา
                session_unset();
                session_destroy();
                session_start();
                $_SESSION['error_message'] = 'เซสชั่นของคุณหมดอายุเนื่องจากไม่ได้ใช้งานเป็นเวลานาน กรุณาเข้าสู่ระบบใหม่';
            } else {
                // ยังไม่หมดเวลา อัปเดตเวลาล่าสุด
                $_SESSION['last_activity'] = time();
            }
        }
    }

    /**
     * ตรวจสอบว่าเป็น admin หรือไม่
     */
    public static function isAdmin(): bool
    {
        return self::isLoggedIn() && isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
    }

    /**
     * ตรวจสอบว่าเป็นฝ่ายวิชาการหรือไม่
     */
    public static function isAcademic(): bool
    {
        return self::isLoggedIn() && isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'academic';
    }

    /**
     * ตรวจสอบว่าเป็นฝ่ายวิชาการหรือแอดมินหรือไม่
     */
    public static function isAcademicOrAdmin(): bool
    {
        return self::isLoggedIn() && isset($_SESSION['user_role']) && in_array($_SESSION['user_role'], ['admin', 'academic']);
    }

    /**
     * ตรวจสอบว่าเป็นฝ่ายบริหารงานบุคคลหรือไม่
     */
    public static function isPersonnel(): bool
    {
        return self::isLoggedIn() && isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'personnel';
    }

    /**
     * ตรวจสอบว่าเป็นฝ่ายบริหารงานบุคคลหรือแอดมินหรือไม่
     */
    public static function isPersonnelOrAdmin(): bool
    {
        return self::isLoggedIn() && isset($_SESSION['user_role']) && in_array($_SESSION['user_role'], ['admin', 'personnel']);
    }

    /**
     * ตรวจสอบว่าเป็นฝ่ายบริหารงานทั่วไปหรือไม่
     */
    public static function isGeneral(): bool
    {
        return self::isLoggedIn() && isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'general';
    }

    /**
     * ตรวจสอบว่าเป็นฝ่ายบริหารงานทั่วไปหรือแอดมินหรือไม่
     */
    public static function isGeneralOrAdmin(): bool
    {
        return self::isLoggedIn() && isset($_SESSION['user_role']) && in_array($_SESSION['user_role'], ['admin', 'general']);
    }

    /**
     * บังคับให้ login ก่อนเข้าถึง
     */
    public static function requireLogin(): void
    {
        if (!self::isLoggedIn()) {
            if (self::isAjax()) {
                http_response_code(401);
                echo json_encode(['success' => false, 'message' => 'กรุณาเข้าสู่ระบบก่อน']);
                exit;
            }
            header('Location: ' . BASE_URL . '/login');
            exit;
        }
    }

    /**
     * ตรวจสอบว่าได้รับการอนุมัติหรือไม่
     */
    public static function isApproved(): bool
    {
        return self::isLoggedIn() && isset($_SESSION['is_approved']) && $_SESSION['is_approved'] === true;
    }

    /**
     * บังคับให้ต้องได้รับการอนุมัติก่อน
     */
    public static function requireApproved(): void
    {
        self::requireLogin();
        if (!self::isApproved()) {
            if (self::isAjax()) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'บัญชีของคุณกำลังรอการอนุมัติ']);
                exit;
            }
            header('Location: ' . BASE_URL . '/waiting');
            exit;
        }
    }

    /**
     * บังคับให้เป็น admin ก่อนเข้าถึง
     */
    public static function requireAdmin(): void
    {
        self::requireApproved();
        if (!self::isAdmin()) {
            if (self::isAjax()) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'คุณไม่มีสิทธิ์เข้าถึงส่วนนี้ (เฉพาะผู้ดูแลระบบ)']);
                exit;
            }
            header('Location: ' . BASE_URL . '/dashboard');
            exit;
        }
    }

    /**
     * บังคับให้เป็นฝ่ายวิชาการก่อนเข้าถึง
     */
    public static function requireAcademic(): void
    {
        self::requireApproved();
        if (!self::isAcademic()) {
            if (self::isAjax()) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'คุณไม่มีสิทธิ์เข้าถึงส่วนนี้ (เฉพาะฝ่ายวิชาการ)']);
                exit;
            }
            header('Location: ' . BASE_URL . '/dashboard');
            exit;
        }
    }

    /**
     * บังคับให้เป็นฝ่ายวิชาการหรือผู้ดูแลระบบก่อนเข้าถึง
     */
    public static function requireAcademicOrAdmin(): void
    {
        self::requireApproved();
        if (!self::isAcademicOrAdmin()) {
            if (self::isAjax()) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'คุณไม่มีสิทธิ์เข้าถึงส่วนนี้ (เฉพาะฝ่ายวิชาการหรือผู้ดูแลระบบ)']);
                exit;
            }
            header('Location: ' . BASE_URL . '/dashboard');
            exit;
        }
    }

    /**
     * บังคับให้เป็นฝ่ายบริหารงานบุคคลก่อนเข้าถึง
     */
    public static function requirePersonnel(): void
    {
        self::requireApproved();
        if (!self::isPersonnel()) {
            if (self::isAjax()) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'คุณไม่มีสิทธิ์เข้าถึงส่วนนี้ (เฉพาะฝ่ายบริหารงานบุคคล)']);
                exit;
            }
            header('Location: ' . BASE_URL . '/dashboard');
            exit;
        }
    }

    /**
     * บังคับให้เป็นฝ่ายบริหารงานบุคคลหรือผู้ดูแลระบบก่อนเข้าถึง
     */
    public static function requirePersonnelOrAdmin(): void
    {
        self::requireApproved();
        if (!self::isPersonnelOrAdmin()) {
            if (self::isAjax()) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'คุณไม่มีสิทธิ์เข้าถึงส่วนนี้ (เฉพาะฝ่ายบริหารงานบุคคลหรือผู้ดูแลระบบ)']);
                exit;
            }
            header('Location: ' . BASE_URL . '/dashboard');
            exit;
        }
    }

    /**
     * บังคับให้เป็นฝ่ายบริหารงานทั่วไปก่อนเข้าถึง
     */
    public static function requireGeneral(): void
    {
        self::requireApproved();
        if (!self::isGeneral()) {
            if (self::isAjax()) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'คุณไม่มีสิทธิ์เข้าถึงส่วนนี้ (เฉพาะฝ่ายบริหารงานทั่วไป)']);
                exit;
            }
            header('Location: ' . BASE_URL . '/dashboard');
            exit;
        }
    }

    /**
     * บังคับให้เป็นฝ่ายบริหารงานทั่วไปหรือผู้ดูแลระบบก่อนเข้าถึง
     */
    public static function requireGeneralOrAdmin(): void
    {
        self::requireApproved();
        if (!self::isGeneralOrAdmin()) {
            if (self::isAjax()) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'คุณไม่มีสิทธิ์เข้าถึงส่วนนี้ (เฉพาะฝ่ายบริหารงานทั่วไปหรือผู้ดูแลระบบ)']);
                exit;
            }
            header('Location: ' . BASE_URL . '/dashboard');
            exit;
        }
    }

    /**
     * ตรวจสอบว่าเป็นครูประจำชั้นหรือไม่ (ได้รับมอบหมายให้ดูแลห้องเรียน)
     */
    public static function isHomeroomTeacher(?string $userId = null): bool
    {
        if (!self::isLoggedIn()) return false;
        
        $uid = $userId ?: ($_SESSION['user_id'] ?? '');
        if (empty($uid)) return false;

        $classroomModel = new \App\Models\Classroom();
        $classes = $classroomModel->findByTeacher($uid);
        return !empty($classes);
    }

    /**
     * ตรวจสอบว่าเป็นครูประจำชั้น หรือ ผู้ดูแลระบบ หรือไม่
     */
    public static function isHomeroomTeacherOrAdmin(?string $userId = null): bool
    {
        if (!self::isLoggedIn()) return false;
        if (self::isAdmin()) return true;
        return self::isHomeroomTeacher($userId);
    }

    /**
     * บังคับให้เป็นครูประจำชั้นหรือแอดมินก่อนเข้าถึง
     */
    public static function requireHomeroomTeacher(): void
    {
        self::requireApproved();
        if (!self::isHomeroomTeacherOrAdmin()) {
            if (self::isAjax()) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'คุณไม่มีสิทธิ์เข้าถึงส่วนนี้ (เฉพาะครูประจำชั้นที่ได้รับมอบหมายเท่านั้น)']);
                exit;
            }
            header('Location: ' . BASE_URL . '/dashboard');
            exit;
        }
    }

    /**
     * ดึงข้อมูลผู้ใช้จาก session
     */
    public static function user(): array
    {
        return [
            'id'         => $_SESSION['user_id'] ?? '',
            'username'   => $_SESSION['username'] ?? '',
            'first_name' => $_SESSION['first_name'] ?? '',
            'last_name'  => $_SESSION['last_name'] ?? '',
            'email'      => $_SESSION['email'] ?? '',
            'role'       => $_SESSION['user_role'] ?? 'user',
            'is_approved'=> $_SESSION['is_approved'] ?? true,
        ];
    }

    /**
     * ตรวจสอบว่าเป็น AJAX request หรือไม่
     */
    private static function isAjax(): bool
    {
        return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) &&
            strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    }
}
