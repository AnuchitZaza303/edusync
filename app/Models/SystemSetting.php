<?php
/**
 * EduSync - Model: SystemSetting
 * จัดการข้อมูลการตั้งค่าระบบใน MongoDB collection 'settings'
 */

namespace App\Models;

use App\Core\Database;
use MongoDB;
use Exception;

class SystemSetting
{
    private static ?MongoDB\Collection $collection = null;
    private static array $cachedSettings = [];
    private static bool $isLoaded = false;

    private static function getCollection(): MongoDB\Collection
    {
        if (self::$collection === null) {
            $db = Database::getInstance();
            self::$collection = $db->getCollection('settings');
        }
        return self::$collection;
    }

    /**
     * ดึงการตั้งค่าทั้งหมด (และแคชไว้ใน request นี้)
     */
    public static function getAll(): array
    {
        if (!self::$isLoaded) {
            $collection = self::getCollection();
            $document = $collection->findOne(['_id' => 'general']);
            
            if ($document) {
                // แปลง BSONDocument เป็น array
                self::$cachedSettings = (array) $document->getArrayCopy();
            } else {
                // ถ้ายังไม่มีข้อมูลเลย ให้ใช้ค่าตั้งต้น
                self::$cachedSettings = [
                    'app_name' => 'EduSync',
                    'app_name_th' => 'ระบบบริหารสถานศึกษา',
                    'app_description' => 'ระบบบริหารจัดการสถานศึกษาที่ช่วยให้การทำงานของคุณง่ายและเป็นระบบมากขึ้น',
                    'footer_text' => '© ' . date('Y') . ' EduSync. All rights reserved.',
                    'app_logo' => '',
                    'school_name' => '',
                    'school_subdistrict' => '',
                    'school_district' => '',
                    'school_province' => '',
                    'school_affiliation' => '',
                    'school_logo' => '',
                    'director_name' => '',
                    'director_position' => '',
                    'director_acting' => '0',
                    'director_acting_position' => '',
                    'health_head_name' => '',
                    'health_head_position' => '',
                    'academic_head_name' => '',
                    'academic_head_position' => '',
                    'approved_date' => ''
                ];
            }
            self::$isLoaded = true;
        }

        return self::$cachedSettings;
    }

    /**
     * ดึงการตั้งค่าเฉพาะ key ที่ต้องการ ถ้าไม่มีให้คืนค่า default
     */
    public static function get(string $key, $default = '')
    {
        $settings = self::getAll();
        return $settings[$key] ?? $default;
    }

    /**
     * อัปเดตการตั้งค่าทีละคีย์ (เช่น ระบบอัปเดต, เวอร์ชัน)
     */
    public static function updateSetting(string $key, $value): bool
    {
        $collection = self::getCollection();
        $result = $collection->updateOne(
            ['_id' => 'general'],
            [
                '$set' => [
                    $key         => $value,
                    'updated_at' => new MongoDB\BSON\UTCDateTime(),
                ]
            ],
            ['upsert' => true]
        );
        self::$isLoaded = false;
        return $result->isAcknowledged();
    }

    /**
     * อัปเดตการตั้งค่าระบบ
     */
    public static function updateGeneral(array $data): bool
    {
        $collection = self::getCollection();
        
        $updateData = [
            'app_name' => $data['app_name'] ?? 'EduSync',
            'app_name_th' => $data['app_name_th'] ?? 'ระบบบริหารสถานศึกษา',
            'app_description' => $data['app_description'] ?? '',
            'footer_text' => $data['footer_text'] ?? '',
            'updated_at' => new MongoDB\BSON\UTCDateTime()
        ];

        // ถ้ามีการส่งรูปโลโก้มา ให้อัปเดตด้วย
        if (isset($data['app_logo']) && !empty($data['app_logo'])) {
            $updateData['app_logo'] = $data['app_logo'];
        }

        $result = $collection->updateOne(
            ['_id' => 'general'],
            ['$set' => $updateData],
            ['upsert' => true]
        );

        // Clear cache
        self::$isLoaded = false;
        
        return $result->isAcknowledged();
    }

    /**
     * อัปเดตข้อมูลพื้นฐานของโรงเรียน
     */
    public static function updateSchoolInfo(array $data): bool
    {
        $collection = self::getCollection();
        
        $updateData = [
            'school_name' => $data['school_name'] ?? '',
            'school_subdistrict' => $data['school_subdistrict'] ?? '',
            'school_district' => $data['school_district'] ?? '',
            'school_province' => $data['school_province'] ?? '',
            'school_affiliation' => $data['school_affiliation'] ?? '',
            'director_name' => $data['director_name'] ?? '',
            'director_position' => $data['director_position'] ?? '',
            'director_acting' => $data['director_acting'] ?? '0',
            'director_acting_position' => $data['director_acting_position'] ?? '',
            'health_head_name' => $data['health_head_name'] ?? '',
            'health_head_position' => $data['health_head_position'] ?? '',
            'academic_head_name' => $data['academic_head_name'] ?? '',
            'academic_head_position' => $data['academic_head_position'] ?? '',
            'approved_date' => $data['approved_date'] ?? '',
            'updated_at' => new MongoDB\BSON\UTCDateTime()
        ];

        // ถ้ามีการส่งรูปโลโก้มา ให้อัปเดตด้วย
        if (isset($data['school_logo']) && !empty($data['school_logo'])) {
            $updateData['school_logo'] = $data['school_logo'];
        }

        $result = $collection->updateOne(
            ['_id' => 'general'],
            ['$set' => $updateData],
            ['upsert' => true]
        );

        // Clear cache
        self::$isLoaded = false;
        
        return $result->isAcknowledged();
    }
}
