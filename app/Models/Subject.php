<?php
/**
 * EduSync - Model: Subject (โครงสร้างรายวิชา)
 * จัดการข้อมูลโครงสร้างหลักสูตรและรายวิชาใน MongoDB collection 'subjects'
 */

namespace App\Models;

use App\Core\Database;
use MongoDB;
use MongoDB\BSON\ObjectId;
use MongoDB\BSON\UTCDateTime;
use Exception;

class Subject
{
    private MongoDB\Collection $collection;

    public const TYPE_BASIC = 'พื้นฐาน';
    public const TYPE_ADDITIONAL = 'เพิ่มเติม';
    public const TYPE_ACTIVITY = 'กิจกรรมพัฒนาผู้เรียน';

    public const LEARNING_AREAS = [
        'ภาษาไทย' => ['color' => 'blue', 'icon' => 'fa-book'],
        'คณิตศาสตร์' => ['color' => 'indigo', 'icon' => 'fa-calculator'],
        'วิทยาศาสตร์และเทคโนโลยี' => ['color' => 'emerald', 'icon' => 'fa-flask'],
        'สังคมศึกษา ศาสนาและวัฒนธรรม' => ['color' => 'amber', 'icon' => 'fa-earth-asia'],
        'สุขศึกษาและพลศึกษา' => ['color' => 'rose', 'icon' => 'fa-heart-pulse'],
        'ศิลปะ' => ['color' => 'purple', 'icon' => 'fa-palette'],
        'การงานอาชีพ' => ['color' => 'orange', 'icon' => 'fa-wrench'],
        'ภาษาต่างประเทศ' => ['color' => 'cyan', 'icon' => 'fa-language'],
        'กิจกรรมพัฒนาผู้เรียน' => ['color' => 'teal', 'icon' => 'fa-users'],
    ];

    public function __construct()
    {
        $db = Database::getInstance();
        $this->collection = $db->getCollection('subjects');
        $this->migrateExistingData();
        $this->seedDefaultsIfEmpty();
    }

    /**
     * คืนค่าเงื่อนไข MongoDB สำหรับภาคเรียน (รองรับวิชาที่ใช้ทั้งเทอม 1 และ 2)
     */
    public static function getSemesterCondition(?string $semester): ?array
    {
        if (empty($semester) || $semester === 'all') {
            return null;
        }

        $commonValues = ['all', '1,2', 'ตลอดปีการศึกษา', 'ทั้งเทอม 1 และ 2'];

        if ($semester === '1') {
            return ['$in' => array_merge(['1'], $commonValues)];
        }

        if ($semester === '2') {
            return ['$in' => array_merge(['2'], $commonValues)];
        }

        return ['$in' => array_merge([(string) $semester], $commonValues)];
    }

    /**
     * อัปเดตข้อมูลเดิมทั้งหมดให้ใช้ได้ทั้งเทอม 1 และ 2 (all) เป็นค่าเริ่มต้น
     */
    public function migrateExistingData(string $defaultYear = '2569', string $defaultSemester = 'all'): int
    {
        try {
            $result = $this->collection->updateMany(
                ['$or' => [
                    ['academic_year' => ['$exists' => false]],
                    ['semester' => ['$exists' => false]],
                    ['semester' => '1'],
                    ['semester' => 'ตลอดปีการศึกษา']
                ]],
                ['$set' => [
                    'academic_year' => $defaultYear,
                    'semester' => $defaultSemester
                ]]
            );
            return $result->getModifiedCount();
        } catch (Exception $e) {
            return 0;
        }
    }

    /**
     * ดึงรายการวิชาทั้งหมด กรองตามระดับชั้น ปีการศึกษา และภาคเรียนได้
     */
    public function findAll(?string $level = null, ?string $academicYear = null, ?string $semester = null): array
    {
        $filter = [];
        if (!empty($level) && $level !== 'all') {
            $filter['level'] = $level;
        }
        if (!empty($academicYear) && $academicYear !== 'all') {
            $filter['academic_year'] = (string) $academicYear;
        }
        $semCond = self::getSemesterCondition($semester);
        if ($semCond !== null) {
            $filter['semester'] = $semCond;
        }

        $cursor = $this->collection->find($filter, [
            'sort' => ['level' => 1, 'order' => 1, 'code' => 1]
        ]);

        $subjects = [];
        foreach ($cursor as $doc) {
            $subjects[] = (array) $doc;
        }
        return $subjects;
    }

    private function parseObjectId(string $id): ObjectId
    {
        $id = trim($id);
        if (!preg_match('/^[a-fA-F0-9]{24}$/', $id)) {
            throw new \InvalidArgumentException('รหัสอ้างอิงรายวิชาไม่ถูกต้อง');
        }
        return new ObjectId($id);
    }

    /**
     * ค้นหารายวิชาจาก ID
     */
    public function findById(string $id): ?array
    {
        try {
            $result = $this->collection->findOne(['_id' => $this->parseObjectId($id)]);
            return $result ? (array) $result : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * ค้นหาตามรหัสวิชา ระดับชั้น ปีการศึกษา และภาคเรียน
     */
    public function findByCodeAndLevel(string $code, string $level, ?string $academicYear = null, ?string $semester = null): ?array
    {
        $filter = [
            'code' => trim($code),
            'level' => trim($level)
        ];
        if (!empty($academicYear) && $academicYear !== 'all') {
            $filter['academic_year'] = trim($academicYear);
        }
        $semCond = self::getSemesterCondition($semester);
        if ($semCond !== null) {
            $filter['semester'] = $semCond;
        }

        $result = $this->collection->findOne($filter);
        return $result ? (array) $result : null;
    }

    /**
     * เพิ่มรายวิชาใหม่
     */
    public function create(array $data): MongoDB\InsertOneResult
    {
        $document = [
            'code'           => trim($data['code'] ?? ''),
            'name'           => trim($data['name'] ?? ''),
            'learning_area'  => trim($data['learning_area'] ?? 'ภาษาไทย'),
            'level'          => trim($data['level'] ?? 'ป.1'),
            'academic_year'  => trim($data['academic_year'] ?? '2569'),
            'semester'       => trim($data['semester'] ?? 'all'),
            'hours_per_year' => (int) ($data['hours_per_year'] ?? 40),
            'type'           => trim($data['type'] ?? self::TYPE_BASIC),
            'credits'        => (float) ($data['credits'] ?? 1.0),
            'ratio_midterm'  => (int) ($data['ratio_midterm'] ?? 70),
            'ratio_final'    => (int) ($data['ratio_final'] ?? 30),
            'order'          => (int) ($data['order'] ?? 1),
            'description'    => trim($data['description'] ?? ''),
            'created_at'     => new UTCDateTime(),
            'updated_at'     => new UTCDateTime()
        ];

        return $this->collection->insertOne($document);
    }

    /**
     * แก้ไขรายวิชา
     */
    public function update(string $id, array $data): MongoDB\UpdateResult
    {
        $updateFields = [
            'code'           => trim($data['code'] ?? ''),
            'name'           => trim($data['name'] ?? ''),
            'learning_area'  => trim($data['learning_area'] ?? 'ภาษาไทย'),
            'level'          => trim($data['level'] ?? 'ป.1'),
            'academic_year'  => trim($data['academic_year'] ?? '2569'),
            'semester'       => trim($data['semester'] ?? 'all'),
            'hours_per_year' => (int) ($data['hours_per_year'] ?? 40),
            'type'           => trim($data['type'] ?? self::TYPE_BASIC),
            'credits'        => (float) ($data['credits'] ?? 1.0),
            'ratio_midterm'  => (int) ($data['ratio_midterm'] ?? 70),
            'ratio_final'    => (int) ($data['ratio_final'] ?? 30),
            'order'          => (int) ($data['order'] ?? 1),
            'description'    => trim($data['description'] ?? ''),
            'updated_at'     => new UTCDateTime()
        ];

        return $this->collection->updateOne(
            ['_id' => $this->parseObjectId($id)],
            ['$set' => $updateFields]
        );
    }

    /**
     * ลบรายวิชา
     */
    public function delete(string $id): MongoDB\DeleteResult
    {
        return $this->collection->deleteOne(['_id' => $this->parseObjectId($id)]);
    }

    /**
     * นับจำนวนวิชาทั้งหมด
     */
    public function countAll(?string $level = null, ?string $academicYear = null, ?string $semester = null): int
    {
        $filter = [];
        if (!empty($level) && $level !== 'all') {
            $filter['level'] = $level;
        }
        if (!empty($academicYear) && $academicYear !== 'all') {
            $filter['academic_year'] = (string) $academicYear;
        }
        $semCond = self::getSemesterCondition($semester);
        if ($semCond !== null) {
            $filter['semester'] = $semCond;
        }
        return $this->collection->countDocuments($filter);
    }

    /**
     * นับจำนวนวิชาตามประเภท
     */
    public function countByType(string $type, ?string $level = null, ?string $academicYear = null, ?string $semester = null): int
    {
        $filter = ['type' => $type];
        if (!empty($level) && $level !== 'all') {
            $filter['level'] = $level;
        }
        if (!empty($academicYear) && $academicYear !== 'all') {
            $filter['academic_year'] = (string) $academicYear;
        }
        $semCond = self::getSemesterCondition($semester);
        if ($semCond !== null) {
            $filter['semester'] = $semCond;
        }
        return $this->collection->countDocuments($filter);
    }

    /**
     * รวมชั่วโมงเรียนและหน่วยกิตทั้งหมด
     */
    public function getSummary(?string $level = null, ?string $academicYear = null, ?string $semester = null): array
    {
        $filter = [];
        if (!empty($level) && $level !== 'all') {
            $filter['level'] = $level;
        }
        if (!empty($academicYear) && $academicYear !== 'all') {
            $filter['academic_year'] = (string) $academicYear;
        }
        $semCond = self::getSemesterCondition($semester);
        if ($semCond !== null) {
            $filter['semester'] = $semCond;
        }

        $cursor = $this->collection->find($filter);
        $totalHours = 0;
        $totalCredits = 0.0;
        $totalSubjects = 0;
        $basicCount = 0;
        $additionalCount = 0;
        $activityCount = 0;

        foreach ($cursor as $item) {
            $totalSubjects++;
            $totalHours += (int) ($item['hours_per_year'] ?? 0);
            $totalCredits += (float) ($item['credits'] ?? 0);

            if (($item['type'] ?? '') === self::TYPE_BASIC) {
                $basicCount++;
            } elseif (($item['type'] ?? '') === self::TYPE_ADDITIONAL) {
                $additionalCount++;
            } elseif (($item['type'] ?? '') === self::TYPE_ACTIVITY) {
                $activityCount++;
            }
        }

        return [
            'total_subjects'    => $totalSubjects,
            'basic_count'       => $basicCount,
            'additional_count'  => $additionalCount,
            'activity_count'    => $activityCount,
            'total_hours'       => $totalHours,
            'total_credits'     => $totalCredits,
        ];
    }

    /**
     * ดึงรายการโครงสร้างหลักสูตรแกนกลางการศึกษาขั้นพื้นฐาน พ.ศ. 2551 (ฉบับปรับปรุง พ.ศ. 2560)
     */
    public static function getCoreCurriculumList(): array
    {
        $list = [];

        // ช่วงชั้นที่ 1: ป.1 - ป.3 (เวลาเรียนพื้นฐาน 840 ชม. + เพิ่มเติม 120 ชม. + กิจกรรม 120 ชม. = 1,080 ชม./ปี)
        for ($grade = 1; $grade <= 3; $grade++) {
            $level = "ป.{$grade}";
            
            // 1. รายวิชาพื้นฐาน (840 ชม./ปี, 21 หน่วยกิต)
            $list[] = [
                'code' => "ท1{$grade}101",
                'name' => 'ภาษาไทย',
                'learning_area' => 'ภาษาไทย',
                'level' => $level,
                'hours_per_year' => 200,
                'type' => self::TYPE_BASIC,
                'credits' => 5.0,
                'ratio_midterm' => 70,
                'ratio_final' => 30,
                'order' => 1,
                'description' => "กลุ่มสาระการเรียนรู้ภาษาไทย ชั้น{$level}"
            ];
            $list[] = [
                'code' => "ค1{$grade}101",
                'name' => 'คณิตศาสตร์',
                'learning_area' => 'คณิตศาสตร์',
                'level' => $level,
                'hours_per_year' => 200,
                'type' => self::TYPE_BASIC,
                'credits' => 5.0,
                'ratio_midterm' => 70,
                'ratio_final' => 30,
                'order' => 2,
                'description' => "กลุ่มสาระการเรียนรู้คณิตศาสตร์ (ฉบับปรับปรุง พ.ศ. 2560) ชั้น{$level}"
            ];
            $list[] = [
                'code' => "ว1{$grade}101",
                'name' => 'วิทยาศาสตร์และเทคโนโลยี',
                'learning_area' => 'วิทยาศาสตร์และเทคโนโลยี',
                'level' => $level,
                'hours_per_year' => 80,
                'type' => self::TYPE_BASIC,
                'credits' => 2.0,
                'ratio_midterm' => 70,
                'ratio_final' => 30,
                'order' => 3,
                'description' => "กลุ่มสาระการเรียนรู้วิทยาศาสตร์และเทคโนโลยี (วิทยาการคำนวณ) ชั้น{$level}"
            ];
            $list[] = [
                'code' => "ส1{$grade}101",
                'name' => 'สังคมศึกษา ศาสนาและวัฒนธรรม',
                'learning_area' => 'สังคมศึกษา ศาสนาและวัฒนธรรม',
                'level' => $level,
                'hours_per_year' => 80,
                'type' => self::TYPE_BASIC,
                'credits' => 2.0,
                'ratio_midterm' => 70,
                'ratio_final' => 30,
                'order' => 4,
                'description' => "สาระศาสนา ศีลธรรม จริยธรรม หน้าที่พลเมือง และภูมิศาสตร์ ชั้น{$level}"
            ];
            $list[] = [
                'code' => "ส1{$grade}102",
                'name' => 'ประวัติศาสตร์',
                'learning_area' => 'สังคมศึกษา ศาสนาและวัฒนธรรม',
                'level' => $level,
                'hours_per_year' => 40,
                'type' => self::TYPE_BASIC,
                'credits' => 1.0,
                'ratio_midterm' => 70,
                'ratio_final' => 30,
                'order' => 5,
                'description' => "สาระประวัติศาสตร์แกนกลาง 40 ชม./ปี ชั้น{$level}"
            ];
            $list[] = [
                'code' => "พ1{$grade}101",
                'name' => 'สุขศึกษาและพลศึกษา',
                'learning_area' => 'สุขศึกษาและพลศึกษา',
                'level' => $level,
                'hours_per_year' => 40,
                'type' => self::TYPE_BASIC,
                'credits' => 1.0,
                'ratio_midterm' => 70,
                'ratio_final' => 30,
                'order' => 6,
                'description' => "กลุ่มสาระการเรียนรู้สุขศึกษาและพลศึกษา ชั้น{$level}"
            ];
            $list[] = [
                'code' => "ศ1{$grade}101",
                'name' => 'ศิลปะ',
                'learning_area' => 'ศิลปะ',
                'level' => $level,
                'hours_per_year' => 40,
                'type' => self::TYPE_BASIC,
                'credits' => 1.0,
                'ratio_midterm' => 70,
                'ratio_final' => 30,
                'order' => 7,
                'description' => "ทัศนศิลป์ ดนตรี และนาฏศิลป์ ชั้น{$level}"
            ];
            $list[] = [
                'code' => "ง1{$grade}101",
                'name' => 'การงานอาชีพ',
                'learning_area' => 'การงานอาชีพ',
                'level' => $level,
                'hours_per_year' => 40,
                'type' => self::TYPE_BASIC,
                'credits' => 1.0,
                'ratio_midterm' => 70,
                'ratio_final' => 30,
                'order' => 8,
                'description' => "กลุ่มสาระการเรียนรู้การงานอาชีพ ชั้น{$level}"
            ];
            $list[] = [
                'code' => "อ1{$grade}101",
                'name' => 'ภาษาอังกฤษ',
                'learning_area' => 'ภาษาต่างประเทศ',
                'level' => $level,
                'hours_per_year' => 120,
                'type' => self::TYPE_BASIC,
                'credits' => 3.0,
                'ratio_midterm' => 70,
                'ratio_final' => 30,
                'order' => 9,
                'description' => "ภาษาต่างประเทศ (ภาษาอังกฤษพื้นฐาน) ชั้น{$level}"
            ];

            // 2. รายวิชาเพิ่มเติม (120 ชม./ปี, 3 หน่วยกิต)
            $list[] = [
                'code' => "ส1{$grade}202",
                'name' => 'ป้องกันการทุจริต',
                'learning_area' => 'สังคมศึกษา ศาสนาและวัฒนธรรม',
                'level' => $level,
                'hours_per_year' => 40,
                'type' => self::TYPE_ADDITIONAL,
                'credits' => 1.0,
                'ratio_midterm' => 70,
                'ratio_final' => 30,
                'order' => 10,
                'description' => "หลักสูตรต้านทุจริตศึกษาตามนโยบาย สพฐ. ชั้น{$level}"
            ];
            $list[] = [
                'code' => "อ1{$grade}201",
                'name' => 'ภาษาอังกฤษเพิ่มเติม',
                'learning_area' => 'ภาษาต่างประเทศ',
                'level' => $level,
                'hours_per_year' => 80,
                'type' => self::TYPE_ADDITIONAL,
                'credits' => 2.0,
                'ratio_midterm' => 70,
                'ratio_final' => 30,
                'order' => 11,
                'description' => "ภาษาอังกฤษเพื่อการสื่อสารเพิ่มเติม ชั้น{$level}"
            ];

            // 3. กิจกรรมพัฒนาผู้เรียน (120 ชม./ปี)
            $list[] = [
                'code' => "ก1{$grade}901",
                'name' => 'กิจกรรมแนะแนว',
                'learning_area' => 'กิจกรรมพัฒนาผู้เรียน',
                'level' => $level,
                'hours_per_year' => 40,
                'type' => self::TYPE_ACTIVITY,
                'credits' => 0.0,
                'ratio_midterm' => 100,
                'ratio_final' => 0,
                'order' => 12,
                'description' => "กิจกรรมแนะแนวเพื่อการพัฒนาตนเอง ชั้น{$level}"
            ];
            $list[] = [
                'code' => "ก1{$grade}902",
                'name' => 'กิจกรรมนักเรียน (ลูกเสือ/เนตรนารี)',
                'learning_area' => 'กิจกรรมพัฒนาผู้เรียน',
                'level' => $level,
                'hours_per_year' => 40,
                'type' => self::TYPE_ACTIVITY,
                'credits' => 0.0,
                'ratio_midterm' => 100,
                'ratio_final' => 0,
                'order' => 13,
                'description' => "ลูกเสือสำรอง / เนตรนารี ชั้น{$level}"
            ];
            $list[] = [
                'code' => "ก1{$grade}903",
                'name' => 'กิจกรรมชุมนุม/ชมรม',
                'learning_area' => 'กิจกรรมพัฒนาผู้เรียน',
                'level' => $level,
                'hours_per_year' => 30,
                'type' => self::TYPE_ACTIVITY,
                'credits' => 0.0,
                'ratio_midterm' => 100,
                'ratio_final' => 0,
                'order' => 14,
                'description' => "กิจกรรมชุมนุมตามความสนใจและความถนัด ชั้น{$level}"
            ];
            $list[] = [
                'code' => "ก1{$grade}904",
                'name' => 'กิจกรรมเพื่อสังคมและสาธารณประโยชน์',
                'learning_area' => 'กิจกรรมพัฒนาผู้เรียน',
                'level' => $level,
                'hours_per_year' => 10,
                'type' => self::TYPE_ACTIVITY,
                'credits' => 0.0,
                'ratio_midterm' => 100,
                'ratio_final' => 0,
                'order' => 15,
                'description' => "กิจกรรมจิตอาสาและบำเพ็ญประโยชน์ ชั้น{$level}"
            ];
        }

        // ช่วงชั้นที่ 2: ป.4 - ป.6 (เวลาเรียนพื้นฐาน 840 ชม. + เพิ่มเติม 120 ชม. + กิจกรรม 120 ชม. = 1,080 ชม./ปี)
        for ($grade = 4; $grade <= 6; $grade++) {
            $level = "ป.{$grade}";

            // 1. รายวิชาพื้นฐาน (840 ชม./ปี, 21 หน่วยกิต)
            $list[] = [
                'code' => "ท1{$grade}101",
                'name' => 'ภาษาไทย',
                'learning_area' => 'ภาษาไทย',
                'level' => $level,
                'hours_per_year' => 160,
                'type' => self::TYPE_BASIC,
                'credits' => 4.0,
                'ratio_midterm' => 70,
                'ratio_final' => 30,
                'order' => 1,
                'description' => "กลุ่มสาระการเรียนรู้ภาษาไทย ชั้น{$level}"
            ];
            $list[] = [
                'code' => "ค1{$grade}101",
                'name' => 'คณิตศาสตร์',
                'learning_area' => 'คณิตศาสตร์',
                'level' => $level,
                'hours_per_year' => 160,
                'type' => self::TYPE_BASIC,
                'credits' => 4.0,
                'ratio_midterm' => 70,
                'ratio_final' => 30,
                'order' => 2,
                'description' => "กลุ่มสาระการเรียนรู้คณิตศาสตร์ (ฉบับปรับปรุง พ.ศ. 2560) ชั้น{$level}"
            ];
            $list[] = [
                'code' => "ว1{$grade}101",
                'name' => 'วิทยาศาสตร์และเทคโนโลยี',
                'learning_area' => 'วิทยาศาสตร์และเทคโนโลยี',
                'level' => $level,
                'hours_per_year' => 120,
                'type' => self::TYPE_BASIC,
                'credits' => 3.0,
                'ratio_midterm' => 70,
                'ratio_final' => 30,
                'order' => 3,
                'description' => "วิทยาศาสตร์และเทคโนโลยี (วิทยาการคำนวณและออกแบบเทคโนโลยี) ชั้น{$level}"
            ];
            $list[] = [
                'code' => "ส1{$grade}101",
                'name' => 'สังคมศึกษา ศาสนาและวัฒนธรรม',
                'learning_area' => 'สังคมศึกษา ศาสนาและวัฒนธรรม',
                'level' => $level,
                'hours_per_year' => 80,
                'type' => self::TYPE_BASIC,
                'credits' => 2.0,
                'ratio_midterm' => 70,
                'ratio_final' => 30,
                'order' => 4,
                'description' => "สาระศาสนา ศีลธรรม จริยธรรม หน้าที่พลเมือง เศรษฐศาสตร์ และภูมิศาสตร์ ชั้น{$level}"
            ];
            $list[] = [
                'code' => "ส1{$grade}102",
                'name' => 'ประวัติศาสตร์',
                'learning_area' => 'สังคมศึกษา ศาสนาและวัฒนธรรม',
                'level' => $level,
                'hours_per_year' => 40,
                'type' => self::TYPE_BASIC,
                'credits' => 1.0,
                'ratio_midterm' => 70,
                'ratio_final' => 30,
                'order' => 5,
                'description' => "สาระประวัติศาสตร์แกนกลาง 40 ชม./ปี ชั้น{$level}"
            ];
            $list[] = [
                'code' => "พ1{$grade}101",
                'name' => 'สุขศึกษาและพลศึกษา',
                'learning_area' => 'สุขศึกษาและพลศึกษา',
                'level' => $level,
                'hours_per_year' => 80,
                'type' => self::TYPE_BASIC,
                'credits' => 2.0,
                'ratio_midterm' => 70,
                'ratio_final' => 30,
                'order' => 6,
                'description' => "กลุ่มสาระการเรียนรู้สุขศึกษาและพลศึกษา ชั้น{$level}"
            ];
            $list[] = [
                'code' => "ศ1{$grade}101",
                'name' => 'ศิลปะ',
                'learning_area' => 'ศิลปะ',
                'level' => $level,
                'hours_per_year' => 80,
                'type' => self::TYPE_BASIC,
                'credits' => 2.0,
                'ratio_midterm' => 70,
                'ratio_final' => 30,
                'order' => 7,
                'description' => "ทัศนศิลป์ ดนตรี และนาฏศิลป์ ชั้น{$level}"
            ];
            $list[] = [
                'code' => "ง1{$grade}101",
                'name' => 'การงานอาชีพ',
                'learning_area' => 'การงานอาชีพ',
                'level' => $level,
                'hours_per_year' => 40,
                'type' => self::TYPE_BASIC,
                'credits' => 1.0,
                'ratio_midterm' => 70,
                'ratio_final' => 30,
                'order' => 8,
                'description' => "กลุ่มสาระการเรียนรู้การงานอาชีพ ชั้น{$level}"
            ];
            $list[] = [
                'code' => "อ1{$grade}101",
                'name' => 'ภาษาอังกฤษ',
                'learning_area' => 'ภาษาต่างประเทศ',
                'level' => $level,
                'hours_per_year' => 80,
                'type' => self::TYPE_BASIC,
                'credits' => 2.0,
                'ratio_midterm' => 70,
                'ratio_final' => 30,
                'order' => 9,
                'description' => "ภาษาต่างประเทศ (ภาษาอังกฤษพื้นฐาน) ชั้น{$level}"
            ];

            // 2. รายวิชาเพิ่มเติม (120 ชม./ปี, 3 หน่วยกิต)
            $list[] = [
                'code' => "ส1{$grade}202",
                'name' => 'ป้องกันการทุจริต',
                'learning_area' => 'สังคมศึกษา ศาสนาและวัฒนธรรม',
                'level' => $level,
                'hours_per_year' => 40,
                'type' => self::TYPE_ADDITIONAL,
                'credits' => 1.0,
                'ratio_midterm' => 70,
                'ratio_final' => 30,
                'order' => 10,
                'description' => "หลักสูตรต้านทุจริตศึกษาตามนโยบาย สพฐ. ชั้น{$level}"
            ];
            $list[] = [
                'code' => "อ1{$grade}201",
                'name' => 'ภาษาอังกฤษเพิ่มเติม',
                'learning_area' => 'ภาษาต่างประเทศ',
                'level' => $level,
                'hours_per_year' => 80,
                'type' => self::TYPE_ADDITIONAL,
                'credits' => 2.0,
                'ratio_midterm' => 70,
                'ratio_final' => 30,
                'order' => 11,
                'description' => "ภาษาอังกฤษเพื่อการสื่อสารเพิ่มเติม ชั้น{$level}"
            ];

            // 3. กิจกรรมพัฒนาผู้เรียน (120 ชม./ปี)
            $list[] = [
                'code' => "ก1{$grade}901",
                'name' => 'กิจกรรมแนะแนว',
                'learning_area' => 'กิจกรรมพัฒนาผู้เรียน',
                'level' => $level,
                'hours_per_year' => 40,
                'type' => self::TYPE_ACTIVITY,
                'credits' => 0.0,
                'ratio_midterm' => 100,
                'ratio_final' => 0,
                'order' => 12,
                'description' => "กิจกรรมแนะแนวเพื่อการพัฒนาตนเองและการศึกษาต่อ ชั้น{$level}"
            ];
            $list[] = [
                'code' => "ก1{$grade}902",
                'name' => 'กิจกรรมนักเรียน (ลูกเสือ/เนตรนารี)',
                'learning_area' => 'กิจกรรมพัฒนาผู้เรียน',
                'level' => $level,
                'hours_per_year' => 40,
                'type' => self::TYPE_ACTIVITY,
                'credits' => 0.0,
                'ratio_midterm' => 100,
                'ratio_final' => 0,
                'order' => 13,
                'description' => "ลูกเสือสามัญ / เนตรนารี ชั้น{$level}"
            ];
            $list[] = [
                'code' => "ก1{$grade}903",
                'name' => 'กิจกรรมชุมนุม/ชมรม',
                'learning_area' => 'กิจกรรมพัฒนาผู้เรียน',
                'level' => $level,
                'hours_per_year' => 30,
                'type' => self::TYPE_ACTIVITY,
                'credits' => 0.0,
                'ratio_midterm' => 100,
                'ratio_final' => 0,
                'order' => 14,
                'description' => "กิจกรรมชุมนุมตามความสนใจและความถนัด ชั้น{$level}"
            ];
            $list[] = [
                'code' => "ก1{$grade}904",
                'name' => 'กิจกรรมเพื่อสังคมและสาธารณประโยชน์',
                'learning_area' => 'กิจกรรมพัฒนาผู้เรียน',
                'level' => $level,
                'hours_per_year' => 10,
                'type' => self::TYPE_ACTIVITY,
                'credits' => 0.0,
                'ratio_midterm' => 100,
                'ratio_final' => 0,
                'order' => 15,
                'description' => "กิจกรรมจิตอาสาและบำเพ็ญประโยชน์ ชั้น{$level}"
            ];
        }

        // ระดับปฐมวัย: อนุบาล 2 และ อนุบาล 3 (หลักสูตรการศึกษาปฐมวัย พ.ศ. 2560: 6 กิจกรรมหลัก)
        $kindergartenLevels = ['อ.2' => 2, 'อ.3' => 3];
        foreach ($kindergartenLevels as $lvl => $kNum) {
            $kindergartenActivities = [
                ['code' => "อบ{$kNum}01", 'name' => 'กิจกรรมเคลื่อนไหวและจังหวะ', 'hours' => 200, 'order' => 1, 'desc' => 'พัฒนากล้ามเนื้อใหญ่ กล้ามเนื้อเล็ก และการรับรู้จังหวะ'],
                ['code' => "อบ{$kNum}02", 'name' => 'กิจกรรมเสริมประสบการณ์', 'hours' => 200, 'order' => 2, 'desc' => 'พัฒนาทักษะการฟัง พูด คิด สังเกต และเรียนรู้สิ่งรอบตัว'],
                ['code' => "อบ{$kNum}03", 'name' => 'กิจกรรมสร้างสรรค์', 'hours' => 200, 'order' => 3, 'desc' => 'งานศิลปะ วาดภาพ ปั้น ฉีก ตัด ปะ และจินตนาการ'],
                ['code' => "อบ{$kNum}04", 'name' => 'กิจกรรมเสรี (การเล่นตามมุม)', 'hours' => 160, 'order' => 4, 'desc' => 'การเล่นอิสระตามมุมประสบการณ์ที่ส่งเสริมทักษะทางสังคม'],
                ['code' => "อบ{$kNum}05", 'name' => 'กิจกรรมกลางแจ้ง', 'hours' => 120, 'order' => 5, 'desc' => 'การเล่นเครื่องเล่นสนาม เกมการละเล่น และพัฒนาการทางกาย'],
                ['code' => "อบ{$kNum}06", 'name' => 'กิจกรรมเกมการศึกษา', 'hours' => 120, 'order' => 6, 'desc' => 'เกมฝึกทักษะการคิด จำแนก เปรียบเทียบ และการแก้ปัญหา'],
            ];

            foreach ($kindergartenActivities as $ka) {
                $list[] = [
                    'code' => $ka['code'],
                    'name' => $ka['name'],
                    'learning_area' => 'กิจกรรมพัฒนาผู้เรียน',
                    'level' => $lvl,
                    'hours_per_year' => $ka['hours'],
                    'type' => self::TYPE_ACTIVITY,
                    'credits' => 0.0,
                    'ratio_midterm' => 100,
                    'ratio_final' => 0,
                    'order' => $ka['order'],
                    'description' => $ka['desc'] . " ระดับ{$lvl}"
                ];
            }
        }

        return $list;
    }

    /**
     * นำเข้าโครงสร้างหลักสูตรแกนกลาง 2551 (ฉบับปรับปรุง 2560) สำหรับปีการศึกษาและภาคเรียนที่กำหนด
     * ค่าเริ่มต้น semester = 'all' หมายถึงโครงสร้างรายวิชานี้ใช้ทั้งเทอม 1 และ 2 (ตลอดปีการศึกษา)
     */
    public function seedCoreCurriculum(string $academicYear = '2569', string $semester = 'all', bool $forceReset = false): int
    {
        $curriculum = self::getCoreCurriculumList();
        $insertedCount = 0;

        if ($forceReset) {
            $filter = ['academic_year' => $academicYear];
            if ($semester !== 'all') {
                $filter['semester'] = $semester;
            }
            $this->collection->deleteMany($filter);
        }

        foreach ($curriculum as $item) {
            $item['academic_year'] = $academicYear;
            $item['semester'] = $semester;
            $existing = $this->findByCodeAndLevel($item['code'], $item['level'], $academicYear, $semester);
            if (!$existing) {
                $this->create($item);
                $insertedCount++;
            }
        }

        return $insertedCount;
    }

    /**
     * คัดลอกโครงสร้างรายวิชาจากปีการศึกษา/ภาคเรียนต้นทาง ไปยังปีการศึกษา/ภาคเรียนปลายทาง
     */
    public function copyCurriculum(string $sourceYear, string $sourceSemester = 'all', string $targetYear = '2570', string $targetSemester = 'all', bool $overwrite = false): int
    {
        $filter = ['academic_year' => $sourceYear];
        if (!empty($sourceSemester) && $sourceSemester !== 'all') {
            $semCond = self::getSemesterCondition($sourceSemester);
            if ($semCond !== null) {
                $filter['semester'] = $semCond;
            }
        }

        $sourceList = $this->collection->find($filter);
        $copiedCount = 0;

        if ($overwrite) {
            $targetFilter = ['academic_year' => $targetYear];
            if (!empty($targetSemester) && $targetSemester !== 'all') {
                $targetFilter['semester'] = $targetSemester;
            }
            $this->collection->deleteMany($targetFilter);
        }

        foreach ($sourceList as $item) {
            $targetSem = ($targetSemester === 'all') ? ($item['semester'] ?? 'all') : $targetSemester;
            $existing = $this->findByCodeAndLevel($item['code'], $item['level'], $targetYear, $targetSem);
            if (!$existing) {
                $doc = (array) $item;
                unset($doc['_id']);
                $doc['academic_year'] = $targetYear;
                $doc['semester'] = $targetSem;
                $doc['created_at'] = new UTCDateTime();
                $doc['updated_at'] = new UTCDateTime();
                $this->collection->insertOne($doc);
                $copiedCount++;
            }
        }

        return $copiedCount;
    }

    /**
     * ข้อมูลเริ่มต้นตามตัวอย่างหลักสูตร (หากในระบบยังไม่มีวิชาใดๆ)
     */
    private function seedDefaultsIfEmpty(): void
    {
        try {
            if ($this->collection->countDocuments() === 0) {
                $this->seedCoreCurriculum('2569', 'all', false);
            }
        } catch (Exception $e) {
            // Ignore during setup
        }
    }
}

