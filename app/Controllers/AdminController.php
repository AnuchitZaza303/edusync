<?php
/**
 * EduSync - Controller: AdminController
 * หน้า Admin Panel สำหรับจัดการผู้ใช้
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


class AdminController
{
    private User $userModel;

    public function __construct()
    {
        $this->userModel = new User();
    }

    /**
     * แสดงหน้า Admin Panel (ข้อมูลบุคลากร)
     */
    public function index(): void
    {
        Auth::requirePersonnelOrAdmin();

        $user = Auth::user();
        $users = $this->userModel->findAll();
        $totalUsers = $this->userModel->countAll();
        $totalAdmins = $this->userModel->countByRole(User::ROLE_ADMIN);
        $totalAcademic = $this->userModel->countByRole(User::ROLE_ACADEMIC);
        $totalPersonnel = $this->userModel->countByRole(User::ROLE_PERSONNEL);
        $totalGeneral = $this->userModel->countByRole(User::ROLE_GENERAL);
        $totalRegularUsers = $this->userModel->countByRole(User::ROLE_USER);

        $pageTitle = 'ข้อมูลบุคลากร';
        $content = BASE_PATH . '/views/admin/index.php';
        require BASE_PATH . '/views/layouts/main.php';
    }

    /**
     * ดึงรายการผู้ใช้ทั้งหมด (AJAX)
     */
    public function listUsers(): void
    {
        Auth::requirePersonnelOrAdmin();
        header('Content-Type: application/json; charset=utf-8');

        $users = $this->userModel->findAll();
        $formattedUsers = [];
        foreach ($users as $u) {
            $formattedUsers[] = [
                'id'         => (string) $u['_id'],
                'username'   => $u['username'],
                'first_name' => $u['first_name'],
                'last_name'  => $u['last_name'],
                'email'      => $u['email'],
                'role'       => $u['role'],
                'is_approved'=> $u['is_approved'] ?? true,
                'created_at' => isset($u['created_at']) ? $u['created_at']->toDateTime()->format('d/m/Y H:i') : '-',
            ];
        }

        echo json_encode(['success' => true, 'users' => $formattedUsers]);
    }

    /**
     * ลบผู้ใช้
     */
    public function deleteUser(): void
    {
        Auth::requirePersonnelOrAdmin();
        header('Content-Type: application/json; charset=utf-8');

        $userId = $_POST['user_id'] ?? '';
        if (empty($userId)) {
            echo json_encode(['success' => false, 'message' => 'ไม่พบ ID ผู้ใช้']);
            return;
        }

        // ป้องกันการลบตัวเอง
        if ($userId === $_SESSION['user_id']) {
            echo json_encode(['success' => false, 'message' => 'ไม่สามารถลบบัญชีของตัวเองได้']);
            return;
        }

        // ป้องกันไม่ให้ฝ่ายบริหารงานบุคคลลบบัญชีของ Admin
        $targetUser = $this->userModel->findById($userId);
        if (!Auth::isAdmin() && isset($targetUser['role']) && $targetUser['role'] === User::ROLE_ADMIN) {
            echo json_encode(['success' => false, 'message' => 'เฉพาะผู้ดูแลระบบเท่านั้นที่สามารถจัดการบัญชีผู้ดูแลระบบได้']);
            return;
        }

        try {
            $result = $this->userModel->deleteUser($userId);
            if ($result->getDeletedCount() > 0) {
                echo json_encode(['success' => true, 'message' => 'ลบผู้ใช้สำเร็จ']);
            } else {
                echo json_encode(['success' => false, 'message' => 'ไม่พบผู้ใช้ที่ต้องการลบ']);
            }
        } catch (\Throwable $e) {
            error_log('AdminController::deleteUser error: ' . $e->getMessage());
            echo json_encode(['success' => false, 'message' => 'เกิดข้อผิดพลาดในการลบผู้ใช้']);
        }
    }

    /**
     * อัพเดทสิทธิ์ผู้ใช้
     */
    public function updateRole(): void
    {
        Auth::requirePersonnelOrAdmin();
        header('Content-Type: application/json; charset=utf-8');

        $userId = $_POST['user_id'] ?? '';
        $newRole = $_POST['role'] ?? '';

        if (empty($userId) || empty($newRole)) {
            echo json_encode(['success' => false, 'message' => 'ข้อมูลไม่ครบถ้วน']);
            return;
        }

        if (!in_array($newRole, array_keys(User::getAvailableRoles()))) {
            echo json_encode(['success' => false, 'message' => 'สิทธิ์ไม่ถูกต้อง']);
            return;
        }

        // ป้องกันการเปลี่ยนสิทธิ์ตัวเอง
        if ($userId === $_SESSION['user_id']) {
            echo json_encode(['success' => false, 'message' => 'ไม่สามารถเปลี่ยนสิทธิ์ของตัวเองได้']);
            return;
        }

        // หากไม่ใช่ Admin ป้องกันการตั้งสิทธิ์ Admin หรือแก้ไขบัญชี Admin
        if (!Auth::isAdmin()) {
            if ($newRole === User::ROLE_ADMIN) {
                echo json_encode(['success' => false, 'message' => 'เฉพาะผู้ดูแลระบบเท่านั้นที่สามารถแต่งตั้งผู้ดูแลระบบได้']);
                return;
            }
            $targetUser = $this->userModel->findById($userId);
            if (isset($targetUser['role']) && $targetUser['role'] === User::ROLE_ADMIN) {
                echo json_encode(['success' => false, 'message' => 'เฉพาะผู้ดูแลระบบเท่านั้นที่สามารถเปลี่ยนสิทธิ์ของผู้ดูแลระบบได้']);
                return;
            }
        }

        try {
            $result = $this->userModel->updateRole($userId, $newRole);
            if ($result->getModifiedCount() > 0) {
                $roleName = User::getRoleLabel($newRole);
                echo json_encode(['success' => true, 'message' => "เปลี่ยนสิทธิ์เป็น {$roleName} สำเร็จ"]);
            } else {
                echo json_encode(['success' => false, 'message' => 'ไม่มีการเปลี่ยนแปลง']);
            }
        } catch (\Throwable $e) {
            error_log('AdminController::updateRole error: ' . $e->getMessage());
            echo json_encode(['success' => false, 'message' => 'เกิดข้อผิดพลาดในการเปลี่ยนสิทธิ์ผู้ใช้']);
        }
    }

    /**
     * อนุมัติผู้ใช้
     */
    public function approveUser(): void
    {
        Auth::requirePersonnelOrAdmin();
        header('Content-Type: application/json; charset=utf-8');

        $userId = $_POST['user_id'] ?? '';
        if (empty($userId)) {
            echo json_encode(['success' => false, 'message' => 'ไม่พบ ID ผู้ใช้']);
            return;
        }

        try {
            $result = $this->userModel->approveUser($userId);
            if ($result->getModifiedCount() > 0) {
                echo json_encode(['success' => true, 'message' => 'อนุมัติผู้ใช้สำเร็จ']);
            } else {
                echo json_encode(['success' => false, 'message' => 'ไม่มีการเปลี่ยนแปลง (ผู้ใช้อาจได้รับการอนุมัติไปแล้ว)']);
            }
        } catch (\Throwable $e) {
            error_log('AdminController::approveUser error: ' . $e->getMessage());
            echo json_encode(['success' => false, 'message' => 'เกิดข้อผิดพลาดในการอนุมัติผู้ใช้']);
        }
    }
}
