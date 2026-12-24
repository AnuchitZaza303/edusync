<?php
/**
 * EduSync - Model: Club
 * จัดการข้อมูลกิจกรรมชุมนุม/ชมรม (Clubs & Student Activities)
 * Collection: 'clubs'
 */

namespace App\Models;

use App\Core\Database;
use MongoDB;
use MongoDB\BSON\ObjectId;
use MongoDB\BSON\UTCDateTime;
use Exception;

class Club
{
    private MongoDB\Collection $collection;

    // หมวดหมู่ชุมนุมมาตรฐาน
    public const CATEGORIES = [
        'วิทยาศาสตร์และเทคโนโลยี' => ['icon' => 'fa-microchip', 'color' => 'blue', 'badge_bg' => 'bg-blue-50 text-blue-700 border-blue-200'],
        'กีฬาและนันทนาการ'       => ['icon' => 'fa-futbol', 'color' => 'emerald', 'badge_bg' => 'bg-emerald-50 text-emerald-700 border-emerald-200'],
        'ศิลปะและดนตรี'          => ['icon' => 'fa-palette', 'color' => 'purple', 'badge_bg' => 'bg-purple-50 text-purple-700 border-purple-200'],
        'ภาษาและการสื่อสาร'      => ['icon' => 'fa-comments', 'color' => 'amber', 'badge_bg' => 'bg-amber-50 text-amber-700 border-amber-200'],
        'สังคมและจิตอาสา'        => ['icon' => 'fa-hands-holding-child', 'color' => 'rose', 'badge_bg' => 'bg-rose-50 text-rose-700 border-rose-200'],
        'ทักษะชีวิตและอาชีพ'      => ['icon' => 'fa-screwdriver-wrench', 'color' => 'indigo', 'badge_bg' => 'bg-indigo-50 text-indigo-700 border-indigo-200'],
        'วิชาการและพัฒนาตนเอง'  => ['icon' => 'fa-book-open-reader', 'color' => 'teal', 'badge_bg' => 'bg-teal-50 text-teal-700 border-teal-200'],
    ];

    public function __construct()
    {
        $db = Database::getInstance();
        $this->collection = $db->getCollection('clubs');
        $this->ensureIndexes();
    }

    private function ensureIndexes(): void
    {
        try {
            $this->collection->createIndex(['academic_year' => 1, 'semester' => 1]);
            $this->collection->createIndex(['code' => 1, 'academic_year' => 1]);
        } catch (Exception $e) {
            // Ignore if index already exists
        }
    }

    private function formatClubDoc(array $c): array
    {
        if (isset($c['target_levels'])) {
            if ($c['target_levels'] instanceof \MongoDB\Model\BSONArray || is_iterable($c['target_levels'])) {
                $c['target_levels'] = iterator_to_array($c['target_levels']);
            } elseif (is_string($c['target_levels'])) {
                $c['target_levels'] = array_filter(array_map('trim', explode(',', $c['target_levels'])));
            }
        } else {
            $c['target_levels'] = ['all'];
        }
        return $c;
    }

    /**
     * ดึงรายการชุมนุมทั้งหมด กรองตามปีการศึกษา ภาคเรียน หมวดหมู่ หรือระดับชั้น
     */
    public function findAll(?string $academicYear = null, ?string $semester = null, ?string $category = null, ?string $level = null, ?string $search = null): array
    {
        $filter = [];
        if (!empty($academicYear) && $academicYear !== 'all') {
            $filter['academic_year'] = (string) $academicYear;
        }

        if (!empty($semester) && $semester !== 'all') {
            $filter['$or'] = [
                ['semester' => (string) $semester],
                ['semester' => 'all'],
                ['semester' => 'ตลอดปีการศึกษา']
            ];
        }

        if (!empty($category) && $category !== 'all') {
            $filter['category'] = $category;
        }

        if (!empty($level) && $level !== 'all') {
            $filter['$or'] = [
                ['target_levels' => $level],
                ['target_levels' => 'all'],
                ['target_levels' => ['$size' => 0]],
                ['target_levels' => ['$exists' => false]]
            ];
        }

        if (!empty($search)) {
            $searchRegex = new MongoDB\BSON\Regex(preg_quote($search), 'i');
            $filter['$or'] = [
                ['name' => $searchRegex],
                ['code' => $searchRegex],
                ['teacher_name' => $searchRegex],
                ['location' => $searchRegex]
            ];
        }

        $cursor = $this->collection->find($filter, [
            'sort' => ['created_at' => -1, 'name' => 1]
        ]);

        $clubs = [];
        $memberModel = new ClubMember();

        foreach ($cursor as $doc) {
            $c = $this->formatClubDoc((array) $doc);
            $cid = (string) $c['_id'];
            // คำนวณจำนวนสมาชิกที่สังกัดอยู่จริง
            $realCount = $memberModel->countByClubId($cid);
            $c['enrolled_count'] = $realCount;
            $clubs[] = $c;
        }

        return $clubs;
    }

    private function parseObjectId(string $id): ObjectId
    {
        $id = trim($id);
        if (!preg_match('/^[a-fA-F0-9]{24}$/', $id)) {
            throw new \InvalidArgumentException('รหัสอ้างอิงชุมนุมไม่ถูกต้อง');
        }
        return new ObjectId($id);
    }

    /**
     * ค้นหาชุมนุมจาก ID
     */
    public function findById(string $id): ?array
    {
        try {
            $result = $this->collection->findOne(['_id' => $this->parseObjectId($id)]);
            if ($result) {
                $c = $this->formatClubDoc((array) $result);
                $memberModel = new ClubMember();
                $c['enrolled_count'] = $memberModel->countByClubId((string) $c['_id']);
                return $c;
            }
            return null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * ค้นหาตามรหัสชุมนุม
     */
    public function findByCode(string $code, ?string $academicYear = null): ?array
    {
        $filter = ['code' => trim($code)];
        if (!empty($academicYear) && $academicYear !== 'all') {
            $filter['academic_year'] = trim($academicYear);
        }
        $result = $this->collection->findOne($filter);
        return $result ? $this->formatClubDoc((array) $result) : null;
    }

    /**
     * สร้างชุมนุมใหม่
     */
    public function create(array $data): MongoDB\InsertOneResult
    {
        $targetLevels = $data['target_levels'] ?? ['all'];
        if (is_string($targetLevels)) {
            $targetLevels = array_filter(array_map('trim', explode(',', $targetLevels)));
        }
        if (empty($targetLevels)) {
            $targetLevels = ['all'];
        }

        $code = trim($data['code'] ?? '');
        if (empty($code)) {
            $code = 'ACT-' . strtoupper(substr(uniqid(), -4));
        }

        $document = [
            'name'             => trim($data['name'] ?? ''),
            'code'             => $code,
            'category'         => trim($data['category'] ?? 'ทักษะชีวิตและอาชีพ'),
            'teacher_name'     => trim($data['teacher_name'] ?? 'ไม่ระบุผู้สอน'),
            'teacher_id'       => trim($data['teacher_id'] ?? ''),
            'co_teacher_name'  => trim($data['co_teacher_name'] ?? ''),
            'target_levels'    => array_values($targetLevels),
            'capacity'         => (int) ($data['capacity'] ?? 30),
            'enrolled_count'   => 0,
            'location'         => trim($data['location'] ?? 'ห้องเรียน'),
            'meeting_day_time' => trim($data['meeting_day_time'] ?? 'วันพุธ คาบที่ 7 (14:30 - 15:30)'),
            'academic_year'    => trim($data['academic_year'] ?? '2569'),
            'semester'         => trim($data['semester'] ?? 'all'),
            'description'      => trim($data['description'] ?? ''),
            'status'           => trim($data['status'] ?? 'active'),
            'created_at'       => new UTCDateTime(),
            'updated_at'       => new UTCDateTime()
        ];

        return $this->collection->insertOne($document);
    }

    /**
     * แก้ไขข้อมูลชุมนุม
     */
    public function update(string $id, array $data): MongoDB\UpdateResult
    {
        $targetLevels = $data['target_levels'] ?? null;
        if (is_string($targetLevels)) {
            $targetLevels = array_filter(array_map('trim', explode(',', $targetLevels)));
        }

        $updateFields = [
            'name'             => trim($data['name'] ?? ''),
            'category'         => trim($data['category'] ?? 'ทักษะชีวิตและอาชีพ'),
            'teacher_name'     => trim($data['teacher_name'] ?? ''),
            'teacher_id'       => trim($data['teacher_id'] ?? ''),
            'co_teacher_name'  => trim($data['co_teacher_name'] ?? ''),
            'capacity'         => (int) ($data['capacity'] ?? 30),
            'location'         => trim($data['location'] ?? ''),
            'meeting_day_time' => trim($data['meeting_day_time'] ?? ''),
            'academic_year'    => trim($data['academic_year'] ?? '2569'),
            'semester'         => trim($data['semester'] ?? 'all'),
            'description'      => trim($data['description'] ?? ''),
            'status'           => trim($data['status'] ?? 'active'),
            'updated_at'       => new UTCDateTime()
        ];

        if (!empty($data['code'])) {
            $updateFields['code'] = trim($data['code']);
        }
        if ($targetLevels !== null) {
            $updateFields['target_levels'] = array_values($targetLevels);
        }

        return $this->collection->updateOne(
            ['_id' => $this->parseObjectId($id)],
            ['$set' => $updateFields]
        );
    }

    /**
     * ลบชุมนุม และสมาชิกลูกทั้งหมด
     */
    public function delete(string $id): MongoDB\DeleteResult
    {
        $oid = $this->parseObjectId($id);

        // ลบสมาชิกของชุมนุมนี้
        $memberModel = new ClubMember();
        $memberModel->deleteByClubId($id);

        return $this->collection->deleteOne(['_id' => $oid]);
    }

    /**
     * อัปเดตยอดสมาชิกของชุมนุม
     */
    public function updateEnrolledCount(string $id): int
    {
        $oid = $this->parseObjectId($id);
        $memberModel = new ClubMember();
        $count = $memberModel->countByClubId($id);
        $this->collection->updateOne(
            ['_id' => $oid],
            ['$set' => ['enrolled_count' => $count, 'updated_at' => new UTCDateTime()]]
        );
        return $count;
    }

    /**
     * สรุปสถิติภาพรวมชุมนุม
     */
    public function getSummary(?string $academicYear = null, ?string $semester = null): array
    {
        $clubs = $this->findAll($academicYear, $semester);
        $totalClubs = count($clubs);
        $totalCapacity = 0;
        $totalEnrolled = 0;
        $fullCount = 0;

        foreach ($clubs as $c) {
            $cap = (int) ($c['capacity'] ?? 0);
            $enr = (int) ($c['enrolled_count'] ?? 0);
            $totalCapacity += $cap;
            $totalEnrolled += $enr;
            if ($cap > 0 && $enr >= $cap) {
                $fullCount++;
            }
        }

        // นับจำนวนนักเรียนทั้งหมดในระบบ เพื่อดูว่ามีกี่คนที่ยังไม่ได้สังกัดชุมนุม
        $totalStudentsInSchool = Database::getInstance()->getCollection('students')->countDocuments([
            '$or' => [
                ['status' => 'กำลังศึกษา'],
                ['status' => ['$exists' => false]],
                ['status' => null]
            ]
        ]);

        $availableSeats = max(0, $totalCapacity - $totalEnrolled);
        $unenrolledStudents = max(0, $totalStudentsInSchool - $totalEnrolled);

        return [
            'total_clubs'          => $totalClubs,
            'total_capacity'       => $totalCapacity,
            'total_enrolled'       => $totalEnrolled,
            'available_seats'      => $availableSeats,
            'full_clubs_count'     => $fullCount,
            'total_students'       => $totalStudentsInSchool,
            'unenrolled_students'  => $unenrolledStudents
        ];
    }

    /**
     * สร้างข้อมูลเริ่มต้นสำหรับชุมนุมตัวอย่าง
     */
    public function seedDefaultClubs(string $academicYear = '2569', string $semester = 'all'): int
    {
        $demos = [
            [
                'name'             => 'ชุมนุมหุ่นยนต์และปัญญาประดิษฐ์ (AI & Robotics)',
                'code'             => 'ACT-01',
                'category'         => 'วิทยาศาสตร์และเทคโนโลยี',
                'teacher_name'     => '',
                'co_teacher_name'  => '',
                'target_levels'    => ['ป.4', 'ป.5', 'ป.6'],
                'capacity'         => 25,
                'location'         => 'ห้องปฏิบัติการคอมพิวเตอร์ 1',
                'meeting_day_time' => 'วันพุธ คาบที่ 7 (14:30 - 15:30)',
                'academic_year'    => $academicYear,
                'semester'         => $semester,
                'description'      => 'ฝึกทักษะการเขียนโปรแกรมควบคุมบอร์ดไมโครคอนโทรลเลอร์ การคิดเชิงตรรกะ และการประยุกต์ใช้ AI ขั้นพื้นฐาน',
            ],
            [
                'name'             => 'ชุมนุมดนตรีสากลและดุริยางค์ (Music Band)',
                'code'             => 'ACT-02',
                'category'         => 'ศิลปะและดนตรี',
                'teacher_name'     => '',
                'co_teacher_name'  => '',
                'target_levels'    => ['ป.3', 'ป.4', 'ป.5', 'ป.6'],
                'capacity'         => 30,
                'location'         => 'ห้องดนตรีสากล ชั้น 2',
                'meeting_day_time' => 'วันพุธ คาบที่ 7 (14:30 - 15:30)',
                'academic_year'    => $academicYear,
                'semester'         => $semester,
                'description'      => 'เรียนรู้ทักษะการเล่นเครื่องดนตรีสากล กีตาร์ คีย์บอร์ด กลอง และการเล่นรวมวงดุริยางค์ของโรงเรียน',
            ],
            [
                'name'             => 'ชุมนุมกีฬาฟุตซอลและทักษะการเคลื่อนไหว',
                'code'             => 'ACT-03',
                'category'         => 'กีฬาและนันทนาการ',
                'teacher_name'     => '',
                'co_teacher_name'  => '',
                'target_levels'    => ['ป.1', 'ป.2', 'ป.3', 'ป.4', 'ป.5', 'ป.6'],
                'capacity'         => 25,
                'location'         => 'สนามฟุตซอลและอาคารอเนกประสงค์',
                'meeting_day_time' => 'วันพุธ คาบที่ 7 (14:30 - 15:30)',
                'academic_year'    => $academicYear,
                'semester'         => $semester,
                'description'      => 'พัฒนาทักษะการเล่นฟุตซอล กฎกติกา การทำงานเป็นทีม และการมีน้ำใจนักกีฬา',
            ],
            [
                'name'             => 'ชุมนุมภาษาอังกฤษเพื่อการสื่อสาร (English Fun Club)',
                'code'             => 'ACT-04',
                'category'         => 'ภาษาและการสื่อสาร',
                'teacher_name'     => '',
                'co_teacher_name'  => '',
                'target_levels'    => ['ป.1', 'ป.2', 'ป.3', 'ป.4', 'ป.5', 'ป.6'],
                'capacity'         => 25,
                'location'         => 'ห้องศูนย์ภาษา (Language Lab)',
                'meeting_day_time' => 'วันพุธ คาบที่ 7 (14:30 - 15:30)',
                'academic_year'    => $academicYear,
                'semester'         => $semester,
                'description'      => 'ฝึกทักษะการฟังและพูดภาษาอังกฤษผ่านบทบาทสมมติ เกม เพลง และนิทานแสนสนุก',
            ],
            [
                'name'             => 'ชุมนุมศิลปะสร้างสรรค์และงานประดิษฐ์ (Craft & Art)',
                'code'             => 'ACT-05',
                'category'         => 'ศิลปะและดนตรี',
                'teacher_name'     => '',
                'co_teacher_name'  => '',
                'target_levels'    => ['ป.1', 'ป.2', 'ป.3'],
                'capacity'         => 20,
                'location'         => 'ห้องศิลปะ อาคาร 1',
                'meeting_day_time' => 'วันพุธ คาบที่ 7 (14:30 - 15:30)',
                'academic_year'    => $academicYear,
                'semester'         => $semester,
                'description'      => 'การวาดภาพระบายสี การปั้น งานประดิษฐ์จากวัสดุธรรมชาติและวัสดุเหลือใช้เพื่อส่งเสริมจินตนาการ',
            ],
            [
                'name'             => 'ชุมนุมยุวเกษตรกรและรักสิ่งแวดล้อม (Eco Garden)',
                'code'             => 'ACT-06',
                'category'         => 'สังคมและจิตอาสา',
                'teacher_name'     => '',
                'co_teacher_name'  => '',
                'target_levels'    => ['ป.4', 'ป.5', 'ป.6'],
                'capacity'         => 25,
                'location'         => 'แปลงเกษตรสาธิตและโรงเรือนผักไฮโดรโปนิกส์',
                'meeting_day_time' => 'วันพุธ คาบที่ 7 (14:30 - 15:30)',
                'academic_year'    => $academicYear,
                'semester'         => $semester,
                'description'      => 'เรียนรู้การปลูกผักสวนครัว การทำปุ๋ยหมักชีวภาพ และการอนุรักษ์สิ่งแวดล้อมตามหลักปรัชญาเศรษฐกิจพอเพียง',
            ],
        ];

        $inserted = 0;
        foreach ($demos as $d) {
            $existing = $this->findByCode($d['code'], $academicYear);
            if (!$existing) {
                $this->create($d);
                $inserted++;
            }
        }

        return $inserted;
    }
}
