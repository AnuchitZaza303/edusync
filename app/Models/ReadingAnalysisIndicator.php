<?php
/**
 * EduSync - Model: ReadingAnalysisIndicator
 * จัดการตัวชี้วัดการอ่าน คิดวิเคราะห์ และเขียน
 * อิงตามหลักสูตรแกนกลางการศึกษาขั้นพื้นฐาน พุทธศักราช 2551 (ฉบับปรับปรุง 2560)
 */

namespace App\Models;

use App\Core\Database;
use MongoDB;
use MongoDB\BSON\ObjectId;
use MongoDB\BSON\UTCDateTime;
use Exception;

class ReadingAnalysisIndicator
{
    private MongoDB\Collection $collection;

    // เกณฑ์การตัดสินระดับคุณภาพการอ่าน คิดวิเคราะห์ และเขียน
    public const QUALITY_LEVELS = [
        3 => [
            'level'       => 3,
            'label'       => 'ดีเยี่ยม',
            'symbol'      => 'เยี่ยม',
            'description' => 'มีความสามารถในการอ่าน คิดวิเคราะห์ และเขียน ได้อย่างคล่องแคล่ว มีประสิทธิภาพสูง สื่อความหมายได้ชัดเจนและสร้างสรรค์',
            'score_range' => '2.51 - 3.00',
            'color'       => 'emerald',
            'badge'       => 'bg-emerald-50 text-emerald-700 border-emerald-200'
        ],
        2 => [
            'level'       => 2,
            'label'       => 'ดี',
            'symbol'      => 'ดี',
            'description' => 'มีความสามารถในการอ่าน คิดวิเคราะห์ และเขียน ได้ตามเกณฑ์มาตรฐานอย่างสม่ำเสมอ ถูกต้อง ชัดเจน',
            'score_range' => '1.51 - 2.50',
            'color'       => 'blue',
            'badge'       => 'bg-blue-50 text-blue-700 border-blue-200'
        ],
        1 => [
            'level'       => 1,
            'label'       => 'ผ่าน',
            'symbol'      => 'ผ่าน',
            'description' => 'มีความสามารถในการอ่าน คิดวิเคราะห์ และเขียน ได้ตามเกณฑ์ที่กำหนดในระดับพื้นฐาน',
            'score_range' => '1.00 - 1.50',
            'color'       => 'amber',
            'badge'       => 'bg-amber-50 text-amber-700 border-amber-200'
        ],
        0 => [
            'level'       => 0,
            'label'       => 'ไม่ผ่าน',
            'symbol'      => 'ไม่ผ่าน',
            'description' => 'ไม่สามารถอ่าน คิดวิเคราะห์ หรือเขียนได้ตามเกณฑ์ ต้องได้รับการปรับปรุงแก้ไขและพัฒนาเป็นพิเศษ',
            'score_range' => 'ต่ำกว่า 1.00',
            'color'       => 'rose',
            'badge'       => 'bg-rose-50 text-rose-700 border-rose-200'
        ]
    ];

    public function __construct()
    {
        $db = Database::getInstance();
        $this->collection = $db->getCollection('reading_analysis_indicators');
        $this->ensureIndexes();
        $this->seedDefaultsIfEmpty();
    }

    private function ensureIndexes(): void
    {
        try {
            $this->collection->createIndex(['number' => 1], ['unique' => true]);
            $this->collection->createIndex(['code' => 1]);
        } catch (Exception $e) {
            // Ignore if index exists
        }
    }

    /**
     * ดึงตัวชี้วัดทั้งหมดเรียงตามลำดับข้อ 1-5
     */
    public function getAll(): array
    {
        $cursor = $this->collection->find([], [
            'sort' => ['number' => 1]
        ]);

        $items = [];
        foreach ($cursor as $doc) {
            $item = (array) $doc;
            if (isset($item['indicators']) && is_iterable($item['indicators'])) {
                $item['indicators'] = iterator_to_array($item['indicators']);
            }
            $items[] = $item;
        }

        if (empty($items)) {
            $this->seedDefaults();
            return $this->getAll();
        }

        return $items;
    }

    /**
     * ค้นหาตาม ID
     */
    public function getById(string $id): ?array
    {
        try {
            $doc = $this->collection->findOne(['_id' => new ObjectId($id)]);
            if ($doc) {
                $item = (array) $doc;
                if (isset($item['indicators']) && is_iterable($item['indicators'])) {
                    $item['indicators'] = iterator_to_array($item['indicators']);
                }
                return $item;
            }
            return null;
        } catch (Exception $e) {
            return null;
        }
    }

    /**
     * ค้นหาตามหมายเลขข้อ (1-5)
     */
    public function getByNumber(int $number): ?array
    {
        $doc = $this->collection->findOne(['number' => $number]);
        if ($doc) {
            $item = (array) $doc;
            if (isset($item['indicators']) && is_iterable($item['indicators'])) {
                $item['indicators'] = iterator_to_array($item['indicators']);
            }
            return $item;
        }
        return null;
    }

    /**
     * อัปเดตข้อมูลตัวชี้วัดหรือพฤติกรรมบ่งชี้
     */
    public function update(string $id, array $data): bool
    {
        try {
            $data['updated_at'] = new UTCDateTime();
            $res = $this->collection->updateOne(
                ['_id' => new ObjectId($id)],
                ['$set' => $data]
            );
            return $res->getModifiedCount() > 0 || $res->getMatchedCount() > 0;
        } catch (Exception $e) {
            return false;
        }
    }

    /**
     * คำนวณระดับคุณภาพจากคะแนนเฉลี่ย (0.00 - 3.00)
     */
    public static function evaluateQuality(float $avgScore): array
    {
        if ($avgScore >= 2.51) {
            $lvl = 3;
            $result = 'ผ่าน';
        } elseif ($avgScore >= 1.51) {
            $lvl = 2;
            $result = 'ผ่าน';
        } elseif ($avgScore >= 1.00) {
            $lvl = 1;
            $result = 'ผ่าน';
        } else {
            $lvl = 0;
            $result = 'ไม่ผ่าน';
        }

        $meta = self::QUALITY_LEVELS[$lvl];
        return [
            'level'             => $lvl,
            'label'             => $meta['label'],
            'symbol'            => $meta['symbol'],
            'evaluation_result' => $result,
            'badge'             => $meta['badge'],
            'color'             => $meta['color']
        ];
    }

    /**
     * สร้างข้อมูลมาตรฐานตามหลักสูตรแกนกลางการศึกษาขั้นพื้นฐาน 2551 (ฉบับปรับปรุง 2560)
     * ตัวชี้วัดการอ่าน คิดวิเคราะห์ และเขียน ระดับประถมศึกษา 5 ตัวชี้วัด
     */
    public function seedDefaults(): int
    {
        $this->collection->deleteMany([]);

        $defaults = [
            [
                'number'      => 1,
                'code'        => 'RW-01',
                'key'         => 'rw_1',
                'category'    => 'การอ่าน',
                'name'        => 'การอ่านข้อเขียนและสื่อสารสนเทศอย่างถูกต้องคล่องแคล่ว',
                'icon'        => 'fa-book-open',
                'color'       => 'blue',
                'target'      => 'สามารถอ่านข้อเขียน เชิงคำสั่ง ข้อแนะนำ เรื่องสั้น บทความ หรือสารสนเทศจากสื่อต่างๆ ได้อย่างถูกต้อง คล่องแคล่ว และเข้าใจความหมาย',
                'indicators'  => [
                    [
                        'code'     => '1.1',
                        'name'     => 'อ่านออกเสียงและอ่านในใจได้อย่างถูกต้อง คล่องแคล่ว',
                        'behavior' => 'อ่านออกเสียงคำ ข้อความ ประโยค ได้ถูกต้องตามอักขรวิธี มีจังหวะวรรคตอนเหมาะสม และอ่านในใจได้รวดเร็วเข้าใจความหมาย',
                    ],
                    [
                        'code'     => '1.2',
                        'name'     => 'เข้าใจความหมายของคำและโครงสร้างประโยค',
                        'behavior' => 'บอกความหมายของคำศัพท์ สำนวน และระบุโครงสร้างประโยคที่พบในเรื่องที่อ่านได้อย่างถูกต้องเหมาะสมตามบริบท',
                    ]
                ],
                'created_at'  => new UTCDateTime(),
                'updated_at'  => new UTCDateTime()
            ],
            [
                'number'      => 2,
                'code'        => 'RW-02',
                'key'         => 'rw_2',
                'category'    => 'การอ่าน',
                'name'        => 'การจับใจความสำคัญและระบุรายละเอียดจากเรื่องที่อ่าน',
                'icon'        => 'fa-magnifying-glass',
                'color'       => 'indigo',
                'target'      => 'สามารถจับใจความสำคัญ แยกแยะรายละเอียด ลำดับเหตุการณ์ และระบุข้อคิดสำคัญจากเรื่องราวที่อ่านได้ครบถ้วน',
                'indicators'  => [
                    [
                        'code'     => '2.1',
                        'name'     => 'บอกสาระสำคัญและลำดับเหตุการณ์',
                        'behavior' => 'สรุปใจความสำคัญ ตอบคำถามจากเรื่องที่อ่าน ระบุได้ว่าใคร ทำอะไร ที่ไหน เมื่อใด อย่างไร และลำดับเหตุการณ์ก่อนหลังได้ถูกต้อง',
                    ],
                    [
                        'code'     => '2.2',
                        'name'     => 'ระบุข้อคิดและประโยชน์จากเรื่องที่อ่าน',
                        'behavior' => 'ค้นหาข้อคิด คติสอนใจ หรือความรู้สำคัญจากเรื่องที่อ่าน และบอกแนวทางการนำไปประยุกต์ใช้ได้',
                    ]
                ],
                'created_at'  => new UTCDateTime(),
                'updated_at'  => new UTCDateTime()
            ],
            [
                'number'      => 3,
                'code'        => 'RW-03',
                'key'         => 'rw_3',
                'category'    => 'การคิดวิเคราะห์',
                'name'        => 'การแยกแยะข้อเท็จจริง ข้อคิดเห็น และเชื่อมโยงความสัมพันธ์',
                'icon'        => 'fa-brain',
                'color'       => 'teal',
                'target'      => 'สามารถวิเคราะห์ความสมเหตุสมผล แยกแยะระหว่างข้อเท็จจริงกับข้อคิดเห็น และระบุเหตุและผลของเหตุการณ์ได้อย่างถูกต้อง',
                'indicators'  => [
                    [
                        'code'     => '3.1',
                        'name'     => 'แยกแยะข้อเท็จจริงและข้อคิดเห็น',
                        'behavior' => 'จำแนกได้ว่าข้อความใดเป็นข้อเท็จจริงที่พิสูจน์ได้ และข้อความใดเป็นความรู้สึก ทัศนะ หรือข้อคิดเห็นของผู้เขียน',
                    ],
                    [
                        'code'     => '3.2',
                        'name'     => 'เชื่อมโยงสาเหตุและผลลัพธ์ของเรื่องราว',
                        'behavior' => 'ระบุเหตุการณ์ที่เป็นสาเหตุและผลกระทบที่ตามมาได้อย่างมีตรรกะและเหตุผลน่าเชื่อถือ',
                    ]
                ],
                'created_at'  => new UTCDateTime(),
                'updated_at'  => new UTCDateTime()
            ],
            [
                'number'      => 4,
                'code'        => 'RW-04',
                'key'         => 'rw_4',
                'category'    => 'การคิดวิเคราะห์',
                'name'        => 'การแสดงความคิดเห็น คาดคะเนเหตุการณ์ และประเมินค่าสิ่งที่อ่าน',
                'icon'        => 'fa-lightbulb',
                'color'       => 'amber',
                'target'      => 'สามารถแสดงความคิดเห็นอย่างมีวิจารณญาณ คาดคะเนสถานการณ์ล่วงหน้า และประเมินคุณค่าเพื่อนำไปปรับใช้ในชีวิตจริง',
                'indicators'  => [
                    [
                        'code'     => '4.1',
                        'name'     => 'แสดงความคิดเห็นและคาดการณ์เหตุการณ์',
                        'behavior' => 'แสดงทรรศนะเชิงวิพากษ์ต่อเนื้อเรื่องอย่างสร้างสรรค์ และคาดคะเนผลลัพธ์หรือเหตุการณ์ที่อาจเกิดขึ้นต่อไปได้อย่างสมเหตุสมผล',
                    ],
                    [
                        'code'     => '4.2',
                        'name'     => 'ประเมินค่าและนำข้อคิดไปปรับใช้',
                        'behavior' => 'ประเมินความถูกต้อง น่าเชื่อถือ และคุณค่าของเรื่องที่อ่าน พร้อมเสนอแนะแนวทางแก้ปัญหาหรือการปฏิบัติตนในชีวิตจริง',
                    ]
                ],
                'created_at'  => new UTCDateTime(),
                'updated_at'  => new UTCDateTime()
            ],
            [
                'number'      => 5,
                'code'        => 'RW-05',
                'key'         => 'rw_5',
                'category'    => 'การเขียน',
                'name'        => 'การเขียนสื่อความ ถ่ายทอดความรู้ความคิดอย่างสร้างสรรค์',
                'icon'        => 'fa-pen-fancy',
                'color'       => 'purple',
                'target'      => 'สามารถเขียนสื่อสาร ถ่ายทอดความรู้ ความรู้สึก ประสบการณ์ และสรุปประเด็นด้วยภาษาที่ถูกต้อง สละสลวย ชัดเจน และสร้างสรรค์',
                'indicators'  => [
                    [
                        'code'     => '5.1',
                        'name'     => 'เขียนสื่อความหมายและสรุปใจความสำคัญ',
                        'behavior' => 'เขียนบันทึกความรู้ สรุปสาระสำคัญ ย่อความ หรือเขียนเล่าเรื่องราวได้อย่างต่อเนื่อง มีใจความกระชับ ตรงประเด็น',
                    ],
                    [
                        'code'     => '5.2',
                        'name'     => 'ใช้ภาษาถูกต้อง สละสลวย และมีมารยาทในการเขียน',
                        'behavior' => 'สะกดคำถูกต้อง วางรูปวรรณยุกต์ถูกต้อง ใช้เครื่องหมายวรรคตอนเหมาะสม ใช้ถ้อยคำสุภาพ และมีความประณีตสวยงามในการเขียน',
                    ]
                ],
                'created_at'  => new UTCDateTime(),
                'updated_at'  => new UTCDateTime()
            ],
        ];

        $inserted = 0;
        foreach ($defaults as $d) {
            $this->collection->insertOne($d);
            $inserted++;
        }

        return $inserted;
    }

    private function seedDefaultsIfEmpty(): void
    {
        try {
            if ($this->collection->countDocuments() === 0) {
                $this->seedDefaults();
            }
        } catch (Exception $e) {
            // Ignore during setup
        }
    }
}
