<?php
/**
 * EduSync - Model: CharacteristicIndicator
 * จัดการตัวชี้วัดคุณลักษณะอันพึงประสงค์ 8 ประการ
 * อิงตามหลักสูตรแกนกลางการศึกษาขั้นพื้นฐาน พุทธศักราช 2551 (ฉบับปรับปรุง 2560)
 */

namespace App\Models;

use App\Core\Database;
use MongoDB;
use MongoDB\BSON\ObjectId;
use MongoDB\BSON\UTCDateTime;
use Exception;

class CharacteristicIndicator
{
    private MongoDB\Collection $collection;

    // เกณฑ์การตัดสินระดับคุณภาพคุณลักษณะอันพึงประสงค์
    public const QUALITY_LEVELS = [
        3 => [
            'level'       => 3,
            'label'       => 'ดีเยี่ยม',
            'symbol'      => 'เยี่ยม',
            'description' => 'ผู้เรียนปฏิบัติตนตามคุณลักษณะจนเป็นนิสัยและนำไปปฏิบัติในชีวิตประจำวันเพื่อประโยชน์สุขของตนเองและสังคม เป็นแบบอย่างที่ดี',
            'score_range' => '2.51 - 3.00',
            'color'       => 'emerald',
            'badge'       => 'bg-emerald-50 text-emerald-700 border-emerald-200'
        ],
        2 => [
            'level'       => 2,
            'label'       => 'ดี',
            'symbol'      => 'ดี',
            'description' => 'ผู้เรียนมีคุณลักษณะในการปฏิบัติตามกฎเกณฑ์ เพื่อให้เป็นที่ยอมรับของสังคมและปฏิบัติตามคำแนะนำอย่างสม่ำเสมอ',
            'score_range' => '1.51 - 2.50',
            'color'       => 'blue',
            'badge'       => 'bg-blue-50 text-blue-700 border-blue-200'
        ],
        1 => [
            'level'       => 1,
            'label'       => 'ผ่าน',
            'symbol'      => 'ผ่าน',
            'description' => 'ผู้เรียนรับรู้และปฏิบัติตามกฎเกณฑ์และเงื่อนไขที่โรงเรียนหรือสังคมกำหนด',
            'score_range' => '1.00 - 1.50',
            'color'       => 'amber',
            'badge'       => 'bg-amber-50 text-amber-700 border-amber-200'
        ],
        0 => [
            'level'       => 0,
            'label'       => 'ไม่ผ่าน',
            'symbol'      => 'ไม่ผ่าน',
            'description' => 'ผู้เรียนไม่รับรู้หรือไม่ปฏิบัติตามกฎเกณฑ์และเงื่อนไขที่กำหนด ต้องได้รับการปรับปรุงพัฒนา',
            'score_range' => 'ต่ำกว่า 1.00',
            'color'       => 'rose',
            'badge'       => 'bg-rose-50 text-rose-700 border-rose-200'
        ]
    ];

    public function __construct()
    {
        $db = Database::getInstance();
        $this->collection = $db->getCollection('characteristic_indicators');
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
     * ดึงคุณลักษณะทั้งหมดเรียงตามลำดับข้อ 1-8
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
     * ค้นหาตามหมายเลขคุณลักษณะ (1-8)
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
     * อัปเดตข้อมูลคุณลักษณะหรือตัวชี้วัดย่อย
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
     */
    public function seedDefaults(): int
    {
        $this->collection->deleteMany([]);

        $defaults = [
            [
                'number'      => 1,
                'code'        => 'CHAR-01',
                'key'         => 'char_1',
                'name'        => 'รักชาติ ศาสน์ กษัตริย์',
                'icon'        => 'fa-flag',
                'color'       => 'rose',
                'target'      => 'แสดงออกถึงการเป็นพลเมืองดีของชาติ ธำรงไว้ซึ่งความเป็นไทย ศรัทธายึดมั่นในศาสนา และเคารพเทิดทูนสถาบันพระมหากษัตริย์',
                'indicators'  => [
                    [
                        'code'        => '1.1',
                        'name'        => 'เป็นพลเมืองดีของชาติ',
                        'behavior'    => 'ยืนตรงเคารพธงชาติ ร้องเพลงชาติ และอธิบายความหมายของเพลงชาติได้ถูกต้อง ปฏิบัติตามสิทธิและหน้าที่ของพลเมืองที่ดี ไม่สร้างความเดือดร้อนแก่ผู้อื่น',
                    ],
                    [
                        'code'        => '1.2',
                        'name'        => 'ธำรงไว้ซึ่งความเป็นไทยและศรัทธาในศาสนา',
                        'behavior'    => 'เข้าร่วมกิจกรรมทางศาสนาที่ตนนับถือ ปฏิบัติตนตามหลักธรรมของศาสนา และน้อมนำหลักศาสนามาใช้ในการดำเนินชีวิตประจำวัน',
                    ],
                    [
                        'code'        => '1.3',
                        'name'        => 'เทิดทูนสถาบันพระมหากษัตริย์',
                        'behavior'    => 'เข้าร่วมและมีส่วนร่วมในการจัดกิจกรรมที่เกี่ยวกับสถาบันพระมหากษัตริย์ แสดงความจงรักภักดี และน้อมนำพระบรมราโชวาทมาประพฤติปฏิบัติ',
                    ],
                ],
                'created_at'  => new UTCDateTime(),
                'updated_at'  => new UTCDateTime()
            ],
            [
                'number'      => 2,
                'code'        => 'CHAR-02',
                'key'         => 'char_2',
                'name'        => 'ซื่อสัตย์สุจริต',
                'icon'        => 'fa-scale-balanced',
                'color'       => 'amber',
                'target'      => 'ประพฤติตรงตามความเป็นจริงต่อตนเองและผู้อื่นทั้งกาย วาจา ใจ ไม่คดโกง ละอายและเกรงกลัวต่อการกระทำผิด',
                'indicators'  => [
                    [
                        'code'        => '2.1',
                        'name'        => 'ประพฤติตรงตามความเป็นจริงต่อตนเองทั้งทางกาย วาจา ใจ',
                        'behavior'    => 'ให้ข้อมูลที่ถูกต้องและเป็นจริง ไม่โกหก ไม่ลอกการบ้านหรือผลงานของผู้อื่น ยอมรับผลการกระทำของตนเองทั้งถูกและผิด',
                    ],
                    [
                        'code'        => '2.2',
                        'name'        => 'ประพฤติตรงตามความเป็นจริงต่อผู้อื่นทั้งทางกาย วาจา ใจ',
                        'behavior'    => 'ไม่ถือเอาสิ่งของหรือผลงานของผู้อื่นมาเป็นของตนเอง ปฏิบัติต่อผู้อื่นด้วยความซื่อตรง รักษาคำพูดและมีความละอายต่อการทำชั่ว',
                    ],
                ],
                'created_at'  => new UTCDateTime(),
                'updated_at'  => new UTCDateTime()
            ],
            [
                'number'      => 3,
                'code'        => 'CHAR-03',
                'key'         => 'char_3',
                'name'        => 'มีวินัย',
                'icon'        => 'fa-clock-rotate-left',
                'color'       => 'blue',
                'target'      => 'ปฏิบัติตามข้อตกลง กฎเกณฑ์ ระเบียบ ข้อบังคับของครอบครัว โรงเรียน และสังคม ไม่ละเมิดสิทธิของผู้อื่น',
                'indicators'  => [
                    [
                        'code'        => '3.1',
                        'name'        => 'ปฏิบัติตามข้อตกลง กฎเกณฑ์ ระเบียบ ข้อบังคับของครอบครัว โรงเรียน และสังคม',
                        'behavior'    => 'แต่งกายถูกต้องเรียบร้อยตามระเบียบ มาเรียนและเข้าแถวตรงเวลา ไม่นำสิ่งของผิดระเบียบมาโรงเรียน และเข้าแถวตามลำดับก่อนหลัง',
                    ],
                ],
                'created_at'  => new UTCDateTime(),
                'updated_at'  => new UTCDateTime()
            ],
            [
                'number'      => 4,
                'code'        => 'CHAR-04',
                'key'         => 'char_4',
                'name'        => 'ใฝ่เรียนรู้',
                'icon'        => 'fa-book-open-reader',
                'color'       => 'teal',
                'target'      => 'ตั้งใจ เพียรพยายามในการเรียนรู้ แสวงหาความรู้จากแหล่งเรียนรู้ทั้งภายในและภายนอกโรงเรียนอย่างสม่ำเสมอ',
                'indicators'  => [
                    [
                        'code'        => '4.1',
                        'name'        => 'ตั้งใจ เพียรพยายามในการเรียน และเข้าร่วมกิจกรรมการเรียนรู้',
                        'behavior'    => 'ตั้งใจเรียน เอาใจใส่ ซักถามปัญหา จดบันทึกสาระสำคัญ แลกเปลี่ยนความคิดเห็น และส่งงานครบถ้วนตรงตามเวลา',
                    ],
                    [
                        'code'        => '4.2',
                        'name'        => 'แสวงหาความรู้จากแหล่งเรียนรู้ต่างๆ ทั้งภายในและภายนอกโรงเรียน',
                        'behavior'    => 'ศึกษาค้นคว้าจากห้องสมุด อินเทอร์เน็ต และแหล่งเรียนรู้ในท้องถิ่น เลือกใช้สื่อเทคโนโลยีอย่างเหมาะสม และสรุปองค์ความรู้ได้ด้วยตนเอง',
                    ],
                ],
                'created_at'  => new UTCDateTime(),
                'updated_at'  => new UTCDateTime()
            ],
            [
                'number'      => 5,
                'code'        => 'CHAR-05',
                'key'         => 'char_5',
                'name'        => 'อยู่อย่างพอเพียง',
                'icon'        => 'fa-leaf',
                'color'       => 'emerald',
                'target'      => 'ดำเนินชีวิตอย่างพอประมาณ มีเหตุผล มีภูมิคุ้มกันในตัวที่ดี ใช้ทรัพย์สินอย่างประหยัด คุ้มค่า และปรับตัวเข้ากับสภาพแวดล้อมได้ดี',
                'indicators'  => [
                    [
                        'code'        => '5.1',
                        'name'        => 'ดำเนินชีวิตอย่างพอประมาณ มีเหตุผล รอบคอบ มีคุณธรรม',
                        'behavior'    => 'ใช้จ่ายตามความจำเป็น ไม่ฟุ่มเฟือย ดูแลรักษาของใช้ส่วนตัวและส่วนรวม ใช้น้ำ ไฟฟ้า อย่างประหยัดและเกิดประโยชน์สูงสุด',
                    ],
                    [
                        'code'        => '5.2',
                        'name'        => 'มีภูมิคุ้มกันในตัวที่ดี ปรับตัวเพื่ออยู่ในสังคมได้อย่างมีความสุข',
                        'behavior'    => 'วางแผนการใช้จ่ายเงิน รู้จักอดออม มีเงินเก็บสะสม ปรับตัวต่อการเปลี่ยนแปลง และไม่เอารัดเอาเปรียบผู้อื่น',
                    ],
                ],
                'created_at'  => new UTCDateTime(),
                'updated_at'  => new UTCDateTime()
            ],
            [
                'number'      => 6,
                'code'        => 'CHAR-06',
                'key'         => 'char_6',
                'name'        => 'มุ่งมั่นในการทำงาน',
                'icon'        => 'fa-fire-flame-curved',
                'color'       => 'orange',
                'target'      => 'ตั้งใจและรับผิดชอบในการปฏิบัติหน้าที่ที่ได้รับมอบหมาย มีความเพียรพยายาม อดทน ไม่ย่อท้อต่ออุปสรรคเพื่อให้งานสำเร็จ',
                'indicators'  => [
                    [
                        'code'        => '6.1',
                        'name'        => 'ตั้งใจและรับผิดชอบในการปฏิบัติหน้าที่การงาน',
                        'behavior'    => 'เอาใจใส่ในการทำงานที่ได้รับมอบหมาย ขยัน อดทน ตั้งใจปฏิบัติหน้าที่เวรประจำวันหรืองานกลุ่มอย่างเต็มความสามารถ',
                    ],
                    [
                        'code'        => '6.2',
                        'name'        => 'ทำงานด้วยความเพียรพยายามและอดทนเพื่อให้งานสำเร็จตามเป้าหมาย',
                        'behavior'    => 'ทุ่มเททำงาน อดทนไม่ย่อท้อต่อปัญหาและอุปสรรค พยายามแก้ไขข้อบกพร่อง และสร้างสรรค์ผลงานให้มีคุณภาพ ประณีต สวยงาม',
                    ],
                ],
                'created_at'  => new UTCDateTime(),
                'updated_at'  => new UTCDateTime()
            ],
            [
                'number'      => 7,
                'code'        => 'CHAR-07',
                'key'         => 'char_7',
                'name'        => 'รักความเป็นไทย',
                'icon'        => 'fa-hands-praying',
                'color'       => 'purple',
                'target'      => 'ภาคภูมิใจในขนบธรรมเนียม ประเพณี ศิลปวัฒนธรรมไทย ใช้ภาษาไทยอย่างถูกต้อง และร่วมกันอนุรักษ์สืบทอดภูมิปัญญาไทย',
                'indicators'  => [
                    [
                        'code'        => '7.1',
                        'name'        => 'ภาคภูมิใจในขนบธรรมเนียม ประเพณี ศิลปะ วัฒนธรรมไทยและมีความกตัญญูกตเวที',
                        'behavior'    => 'มีสัมมาคารวะ ไหว้และกล่าวคำทักทายอย่างถูกต้องตามกาลเทศะ มีความกตัญญูต่อผู้มีพระคุณ และร่วมกิจกรรมวันสำคัญทางประเพณีไทย',
                    ],
                    [
                        'code'        => '7.2',
                        'name'        => 'เห็นคุณค่าและใช้ภาษาไทยในการสื่อสารได้อย่างถูกต้องเหมาะสม',
                        'behavior'    => 'พูด อ่าน เขียน ภาษาไทยได้อย่างถูกต้อง ชัดเจน ใช้คำสุภาพ และร่วมกันอนุรักษ์เอกลักษณ์ภาษาประจำชาติ',
                    ],
                    [
                        'code'        => '7.3',
                        'name'        => 'อนุรักษ์และสืบทอดภูมิปัญญาไทย',
                        'behavior'    => 'เห็นคุณค่าของภูมิปัญญาไทย สินค้าไทย ขนมไทย ศิลปวัฒนธรรม และนำภูมิปัญญาท้องถิ่นมาประยุกต์ใช้ในชีวิตประจำวัน',
                    ],
                ],
                'created_at'  => new UTCDateTime(),
                'updated_at'  => new UTCDateTime()
            ],
            [
                'number'      => 8,
                'code'        => 'CHAR-08',
                'key'         => 'char_8',
                'name'        => 'มีจิตสาธารณะ',
                'icon'        => 'fa-hand-holding-heart',
                'color'       => 'indigo',
                'target'      => 'ช่วยเหลือผู้อื่นด้วยความเต็มใจโดยไม่หวังผลตอบแทน เข้าร่วมกิจกรรมบำเพ็ญประโยชน์เพื่อโรงเรียน ชุมชน และสังคมส่วนรวม',
                'indicators'  => [
                    [
                        'code'        => '8.1',
                        'name'        => 'ช่วยเหลือผู้อื่นด้วยความเต็มใจและภาคภูมิใจโดยไม่หวังผลตอบแทน',
                        'behavior'    => 'ช่วยเหลือเพื่อน ครู ผู้ปกครอง และบุคคลอื่นด้วยความเอื้ออาทร มีน้ำใจแบ่งปัน ไม่นิ่งดูดายเมื่อเห็นผู้อื่นเดือดร้อน',
                    ],
                    [
                        'code'        => '8.2',
                        'name'        => 'เข้าร่วมกิจกรรมที่เป็นประโยชน์ต่อโรงเรียน ชุมชน และสังคม',
                        'behavior'    => 'ช่วยดูแลรักษาความสะอาด สิ่งแวดล้อม และสมบัติสาธารณะของห้องเรียนและโรงเรียน คัดแยกขยะ และร่วมกิจกรรมบำเพ็ญสาธารณประโยชน์',
                    ],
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
