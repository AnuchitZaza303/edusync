<?php
/**
 * EduSync - Model: User
 * จัดการข้อมูลผู้ใช้ใน MongoDB collection 'users'
 */

namespace App\Models;

use App\Core\Database;
use MongoDB;
use Exception;

class User
{
    public const ROLE_ADMIN = 'admin';
    public const ROLE_ACADEMIC = 'academic';
    public const ROLE_PERSONNEL = 'personnel';
    public const ROLE_GENERAL = 'general';
    public const ROLE_USER = 'user';

    private MongoDB\Collection $collection;

    /**
     * คืนค่าข้อความชื่อสิทธิ์ภาษาไทย
     */
    public static function getRoleLabel(string $role): string
    {
        return match ($role) {
            self::ROLE_ADMIN => 'ผู้ดูแลระบบ',
            self::ROLE_ACADEMIC => 'ฝ่ายวิชาการ',
            self::ROLE_PERSONNEL => 'ฝ่ายบริหารงานบุคคล',
            self::ROLE_GENERAL => 'ฝ่ายบริหารงานทั่วไป',
            default => 'ผู้ใช้ทั่วไป',
        };
    }

    /**
     * คืนค่ารายการสิทธิ์ทั้งหมดที่รองรับ
     */
    public static function getAvailableRoles(): array
    {
        return [
            self::ROLE_ADMIN => 'ผู้ดูแลระบบ',
            self::ROLE_ACADEMIC => 'ฝ่ายวิชาการ',
            self::ROLE_PERSONNEL => 'ฝ่ายบริหารงานบุคคล',
            self::ROLE_GENERAL => 'ฝ่ายบริหารงานทั่วไป',
            self::ROLE_USER => 'ผู้ใช้ทั่วไป',
        ];
    }

    public function __construct()
    {
        $db = Database::getInstance();
        $this->collection = $db->getCollection('users');
    }

    /**
     * สร้างผู้ใช้ใหม่
     */
    public function create(array $data): MongoDB\InsertOneResult
    {
        $document = [
            'username'   => $data['username'],
            'first_name' => $data['first_name'],
            'last_name'  => $data['last_name'],
            'email'      => $data['email'],
            'password'   => password_hash($data['password'], PASSWORD_BCRYPT),
            'role'       => $data['role'] ?? 'user',
            'is_approved'=> false,
            'created_at' => new MongoDB\BSON\UTCDateTime(),
        ];

        return $this->collection->insertOne($document);
    }

    /**
     * ค้นหาผู้ใช้จาก username
     */
    public function findByUsername(string $username): ?array
    {
        $result = $this->collection->findOne(['username' => $username]);
        return $result ? (array) $result : null;
    }

    /**
     * ค้นหาผู้ใช้จาก email
     */
    public function findByEmail(string $email): ?array
    {
        $result = $this->collection->findOne(['email' => $email]);
        return $result ? (array) $result : null;
    }

    /**
     * ค้นหาผู้ใช้จาก ID
     */
    public function findById(string $id): ?array
    {
        $id = trim($id);
        if ($id === '' || !preg_match('/^[a-fA-F0-9]{24}$/', $id)) {
            return null;
        }
        try {
            $result = $this->collection->findOne(['_id' => new MongoDB\BSON\ObjectId($id)]);
            return $result ? (array) $result : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * ค้นหาผู้ใช้จาก Role หลายๆ แบบ
     */
    public function findByRoles(array $roles): array
    {
        $cursor = $this->collection->find(['role' => ['$in' => $roles]], [
            'sort' => ['first_name' => 1],
            'projection' => ['password' => 0]
        ]);

        $users = [];
        foreach ($cursor as $doc) {
            $users[] = (array) $doc;
        }
        return $users;
    }

    /**
     * ค้นหาผู้ใช้จาก Role
     */
    public function findByRole(string $role): array
    {
        return $this->findByRoles([$role]);
    }

    /**
     * ดึงรายการผู้ใช้ทั้งหมด
     */
    public function findAll(): array
    {
        $cursor = $this->collection->find([], [
            'sort' => ['created_at' => -1],
            'projection' => ['password' => 0] // ไม่ส่ง password กลับ
        ]);

        $users = [];
        foreach ($cursor as $doc) {
            $users[] = (array) $doc;
        }
        return $users;
    }

    private function parseObjectId(string $id): MongoDB\BSON\ObjectId
    {
        $id = trim($id);
        if (!preg_match('/^[a-fA-F0-9]{24}$/', $id)) {
            throw new \InvalidArgumentException('รหัสอ้างอิงผู้ใช้ไม่ถูกต้อง');
        }
        return new MongoDB\BSON\ObjectId($id);
    }

    /**
     * อัพเดทสิทธิ์ผู้ใช้
     */
    public function updateRole(string $id, string $role): MongoDB\UpdateResult
    {
        return $this->collection->updateOne(
            ['_id' => $this->parseObjectId($id)],
            ['$set' => ['role' => $role]]
        );
    }

    /**
     * อนุมัติผู้ใช้งาน
     */
    public function approveUser(string $id): MongoDB\UpdateResult
    {
        return $this->collection->updateOne(
            ['_id' => $this->parseObjectId($id)],
            ['$set' => ['is_approved' => true]]
        );
    }

    /**
     * ลบผู้ใช้
     */
    public function deleteUser(string $id): MongoDB\DeleteResult
    {
        return $this->collection->deleteOne(['_id' => $this->parseObjectId($id)]);
    }

    /**
     * นับจำนวนผู้ใช้ทั้งหมด
     */
    public function countAll(): int
    {
        return $this->collection->countDocuments();
    }

    /**
     * นับจำนวนผู้ใช้ตาม role
     */
    public function countByRole(string $role): int
    {
        return $this->collection->countDocuments(['role' => $role]);
    }

    /**
     * ตรวจสอบรหัสผ่าน
     */
    public function verifyPassword(string $password, string $hash): bool
    {
        return password_verify($password, $hash);
    }
}
