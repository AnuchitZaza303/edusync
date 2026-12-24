<?php
/**
 * ตัวจัดการเส้นทางหลัก (Core Router)
 * ทำหน้าที่รับ URL ที่เข้ามาแล้วส่งต่อไปยังไฟล์ routes/web.php เพื่อประมวลผล
 */

namespace App\Core;

class Router
{
    /**
     * คัดกรองและส่งต่อ URL ไปยัง Controller ที่ถูกต้อง
     */
    public static function dispatch(string $url)
    {
        // ทำความสะอาด URL เพื่อความปลอดภัย
        $url = filter_var($url, FILTER_SANITIZE_URL);
        
        // แยกส่วนของ URL ออกเป็น array ด้วยเครื่องหมาย /
        $parts = explode('/', $url);
        
        // กำหนด Page (Controller หลัก) และ Action (ฟังก์ชันย่อย)
        $page = $parts[0] ?? '';
        $action = $parts[1] ?? '';
        
        // นำเข้าไฟล์กำหนดเส้นทาง
        require_once __DIR__ . '/../../routes/web.php';
    }
}
