# EduSync — ระบบบริหารจัดการสถานศึกษาและงานธุรการชั้นเรียน

<p align="center">
  <strong>ระบบเว็บแอปพลิเคชันบริหารจัดการสถานศึกษา งานวิชาการ งานธุรการชั้นเรียน และแบบบันทึกผลการพัฒนาคุณภาพผู้เรียน (ปพ.5) แบบครบวงจร</strong>
</p>

<p align="center">
  <img src="https://img.shields.io/badge/PHP-8.2%2B-777BB4?style=for-the-badge&logo=php&logoColor=white" alt="PHP 8.2+">
  <img src="https://img.shields.io/badge/MongoDB-NoSQL-47A248?style=for-the-badge&logo=mongodb&logoColor=white" alt="MongoDB">
  <img src="https://img.shields.io/badge/Tailwind_CSS-3.x-38B2AC?style=for-the-badge&logo=tailwind-css&logoColor=white" alt="Tailwind CSS">
  <img src="https://img.shields.io/badge/mPDF-8.3-E34F26?style=for-the-badge" alt="mPDF 8.3">
  <img src="https://img.shields.io/badge/PhpSpreadsheet-5.x-217346?style=for-the-badge" alt="PhpSpreadsheet">
  <img src="https://img.shields.io/badge/Architecture-Custom_MVC-2563EB?style=for-the-badge" alt="Custom MVC">
</p>

---

## สารบัญ

1. [ภาพรวมระบบ (Overview)](#1-ภาพรวมระบบ-overview)
2. [สถาปัตยกรรมระบบ (System Architecture)](#2-สถาปัตยกรรมระบบ-system-architecture)
3. [ฟีเจอร์และความสามารถหลัก (Features)](#3-ฟีเจอร์และความสามารถหลัก-features)
4. [โครงสร้างสิทธิ์ผู้ใช้งาน (Roles & Permissions)](#4-โครงสร้างสิทธิ์ผู้ใช้งาน-roles--permissions)
5. [เทคโนโลยีที่ใช้ (Tech Stack)](#5-เทคโนโลยีที่ใช้-tech-stack)
6. [โครงสร้างโปรเจกต์ (Project Structure)](#6-โครงสร้างโปรเจกต์-project-structure)
7. [โครงสร้างฐานข้อมูล MongoDB (Database Collections)](#7-โครงสร้างฐานข้อมูล-mongodb-database-collections)
8. [ข้อกำหนดของระบบ (Requirements)](#8-ข้อกำหนดของระบบ-requirements)
9. [ขั้นตอนการติดตั้งและเริ่มใช้งาน (Installation)](#9-ขั้นตอนการติดตั้งและเริ่มใช้งาน-installation)
10. [การตั้งค่า Web Server (Nginx & Apache)](#10-การตั้งค่า-web-server-nginx--apache)
11. [เส้นทาง URL หลักของระบบ (Route Reference)](#11-เส้นทาง-url-หลักของระบบ-route-reference)
12. [มาตรการความปลอดภัย (Security Controls)](#12-มาตรการความปลอดภัย-security-controls)
13. [การแก้ไขปัญหาที่พบบ่อย (Troubleshooting)](#13-การแก้ไขปัญหาที่พบบ่อย-troubleshooting)

---

## 1. ภาพรวมระบบ (Overview)

**EduSync** คือระบบบริหารจัดการสถานศึกษาที่พัฒนาด้วย **PHP 8.2+ (PSR-4 Custom MVC)** และ **MongoDB** ออกแบบมาเพื่อตอบโจทย์การทำงานจริงของโรงเรียนไทย ครอบคลุมตั้งแต่ระดับผู้บริหาร ฝ่ายวิชาการ ฝ่ายบริหารงานบุคคล ไปจนถึงครูประจำชั้น โดยมีจุดเด่นสำคัญคือ:

- **รวมงานธุรการชั้นเรียนครบ 8 โมดูลในหน้าเดียว** (กิจกรรมรวมรายวัน, เช็คชื่อ, ดื่มนม, อาหารกลางวัน, แปรงฟัน, น้ำหนัก-ส่วนสูงตามเกณฑ์กรมอนามัย 2564, ออมเงิน และส่งออก PDF รายเดือน/รายภาคเรียน)
- **รองรับการดูข้อมูลย้อนหลังข้ามภาคเรียน/ปีการศึกษาแบบอ่านอย่างเดียว (Read-Only Historical View)** เมื่อเปลี่ยนภาคเรียนปัจจุบัน ครูและผู้ดูแลยังสามารถเลือกดูและพิมพ์/ส่งออกรายงานของภาคเรียนก่อนหน้าได้ครบถ้วนโดยไม่สามารถแก้ไขข้อมูลเก่าได้
- **ระบบ ปพ.5 (แบบบันทึกผลการพัฒนาคุณภาพผู้เรียน)** ครบตั้งแต่หน้าปก บันทึกเวลาเรียน บันทึกคะแนนรายวิชา/ตัวชี้วัด ประเมินคุณลักษณะอันพึงประสงค์ 8 ประการ ประเมินการอ่าน คิดวิเคราะห์ และเขียน พร้อมส่งออกเป็น **PDF (ฟอนต์ THSarabun)** และ **Excel (.xlsx)**
- **ปฏิทินวันหยุดไทยอัตโนมัติ (2024–2030)** ทั้งวันหยุดประจำปี วันหยุดทางศาสนา (วันมาฆบูชา วิสาขบูชา อาสาฬหบูชา เข้าพรรษา) วันหยุดชดเชย และวันหยุดพิเศษที่โรงเรียนกำหนดเอง

---

## 2. สถาปัตยกรรมระบบ (System Architecture)

```mermaid
flowchart TD
    Client["Web Browser (Tailwind CSS + Chart.js + SweetAlert2)"]
    WebServer["Nginx / Apache (URL Rewrite -> index.php)"]
    Entry["index.php (Env, Security Headers, Session, Composer Autoload)"]
    Router["App\\Core\\Router -> routes/web.php"]
    Auth["App\\Middleware\\Auth (Session, Timeout, RBAC)"]
    Helper["App\\Helpers (ClassroomAdminTermHelper, ThaiHolidayHelper)"]
    Controllers["App\\Controllers (Academic, Personnel, ClassroomAdmin, PP5, Settings)"]
    Models["App\\Models (21 MongoDB Models)"]
    DB[("MongoDB Database")]
    Export["mPDF (THSarabun PDF) & PhpSpreadsheet (XLSX)"]

    Client --> WebServer --> Entry --> Router --> Controllers
    Controllers --> Auth
    Controllers --> Helper
    Controllers --> Models --> DB
    Controllers --> Export --> Client
```

- **Front Controller Pattern:** ทุก HTTP Request วิ่งผ่าน `index.php` เพื่อโหลด `.env`, ตั้งค่า Security Headers, บริหาร Session (`HttpOnly`, `SameSite=Lax`), ตรวจจับ `BASE_URL` อัตโนมัติ (รองรับทั้ง Root Domain และ Subdirectory) และส่งต่อให้ `App\Core\Router`
- **Singleton Database Connection:** `App\Core\Database` จัดการการเชื่อมต่อ MongoDB แบบ Singleton พร้อมการจัดการ Error อย่างปลอดภัย
- **View & Partial Architecture:** ใช้ Layout กลาง `views/layouts/main.php` ร่วมกับ Modular Partials สำหรับระบบ `classroom_admin` และ `pp5`

---

## 3. ฟีเจอร์และความสามารถหลัก (Features)

### 3.1 หน้าหลักและแดชบอร์ด (Home & Dashboard)
- สรุปจำนวนนักเรียนทั้งหมด แยกชาย/หญิง และแยกตามระดับชั้น/ห้องเรียน
- กราฟสถิติรายวันแบบ Interactive ด้วย Chart.js แสดงยอดการมาเรียน การดื่มนม อาหารกลางวัน และการแปรงฟันในเดือนปัจจุบัน

### 3.2 ฝ่ายวิชาการ (Academic Affairs)
- **จัดการปีการศึกษา (`/academic-year`):** เพิ่ม/แก้ไข/ลบปีการศึกษาและภาคเรียน กำหนดวันเปิด–ปิดภาคเรียน และสลับภาคเรียนปัจจุบัน (`is_current`)
- **จัดการผู้ใช้งาน (`/admin/users`):** อนุมัติบัญชีสมัครใหม่ กำหนดสิทธิ์ (Role) และลบผู้ใช้งาน
- **จัดการนักเรียน (`/student`):** เพิ่ม/แก้ไข/ลบข้อมูลนักเรียน, **นำเข้าข้อมูลจากไฟล์ CSV**, ระบบ**เลื่อนชั้นอัตโนมัติ (Promote)** และล้างข้อมูลเมื่อเริ่มต้นใหม่
- **จัดการชั้นเรียน (`/classroom`):** สร้างห้องเรียน (ระดับชั้น/ห้อง), มอบหมายครูประจำชั้นได้สูงสุด 2 ท่านต่อห้อง (`teacher_id`, `teacher_id_2`) และจัดการรายชื่อนักเรียนในห้อง
- **โครงสร้างรายวิชา (`/subject`):** จัดการรายวิชาตามระดับชั้นและปีการศึกษา, ระบบ **Seed หลักสูตรมาตรฐาน** (`StandardCurriculumData`) และคัดลอกโครงสร้างรายวิชาข้ามปีการศึกษา
- **ตัวชี้วัดรายวิชา (`/curriculum-indicator`):** จัดการตัวชี้วัดรายวิชาแต่ละระดับชั้น พร้อมข้อมูลเริ่มต้นและ AJAX ดึงตัวชี้วัดตามรายวิชา
- **กิจกรรมชุมนุม/ชมรม (`/club`):** สร้าง/แก้ไขชุมนุม และเพิ่ม/ลบสมาชิกนักเรียนในชุมนุม
- **ตัวชี้วัดคุณลักษณะอันพึงประสงค์ (`/characteristic`):** จัดการเกณฑ์และตัวชี้วัดคุณลักษณะอันพึงประสงค์ 8 ประการ พร้อม Seed ค่ามาตรฐาน
- **ตัวชี้วัดการอ่าน คิดวิเคราะห์ และเขียน (`/reading-analysis`):** จัดการเกณฑ์ประเมินการอ่าน คิดวิเคราะห์ และเขียน พร้อม Seed ค่ามาตรฐาน

### 3.3 ฝ่ายบริหารงานบุคคล (Personnel Management)
- จัดการข้อมูลบุคลากร สิทธิ์การใช้งาน และการอนุมัติผู้ใช้งานเข้าสู่ระบบ (`/admin`)

### 3.4 งานธุรการชั้นเรียน (`/classroom_admin`) — ครบ 8 โมดูลในหน้าเดียว
เข้าถึงผ่านแถบ Tab Switcher พร้อม **ตัวเลือกภาคเรียน/ปีการศึกษา** ที่คงค่าระหว่างการสลับแท็บ:

| # | แท็บ / โมดูล | URL Tab | รายละเอียดการทำงาน |
|---|---|---|---|
| 1 | **บันทึกกิจกรรมรวม (รายวัน)** | `?tab=daily_record` | บันทึกครบทั้ง มาเรียน, ดื่มนม, อาหารกลางวัน, แปรงฟัน และออมเงิน ในหน้าเดียวต่อวัน พร้อมปุ่มเช็คทุกคน |
| 2 | **เช็คชื่อเข้าเรียน** | `?tab=attendance` | ตาราง Grid รายเดือนรองรับคลิกเลือกและคีย์บอร์ด (ลูกศร + ปุ่มลัด `/`, `ล`, `ป`, `ข`, `ส`), เช็คมาครบรายวัน, สรุปยอดอัตโนมัติ และพิมพ์รายงาน |
| 3 | **บันทึกการดื่มนม** | `?tab=milk` | ตารางรายเดือน (`/`, `x`, `-`), เช็คดื่มนมครบรายวัน และพิมพ์รายงาน |
| 4 | **บันทึกอาหารกลางวัน** | `?tab=lunch` | ตารางรายเดือน (`/`, `x`, `-`) และเช็ครับประทานครบรายวัน |
| 5 | **บันทึกการแปรงฟัน** | `?tab=toothbrush` | ตารางรายเดือน (`/`, `x`, `-`), เช็คแปรงฟันครบรายวัน และพิมพ์รายงาน |
| 6 | **บันทึกน้ำหนักและส่วนสูง** | `?tab=growth` | คำนวณอายุ (ปี/เดือน) อัตโนมัติจากวันเกิด และ**แปลผลภาวะการเจริญเติบโต 3 ดัชนีอัตโนมัติ** (น้ำหนักเทียบอายุ WFA, ส่วนสูงเทียบอายุ HFA, น้ำหนักเทียบส่วนสูง WFH) ตามเกณฑ์กรมอนามัย พ.ศ. 2564 พร้อม Modal ดูเกณฑ์และพิมพ์รายงาน |
| 7 | **บันทึกการออมเงิน** | `?tab=savings` | ตารางบันทึกจำนวนเงินออมรายวัน (บาท), หมายเหตุรายบุคคล, สรุปยอดรวมรายคน/รายวัน/ยอดรวมทั้งห้องอัตโนมัติ |
| 8 | **รายงาน PDF** | `?tab=report` | สร้างและแสดงตัวอย่าง PDF ใน Modal รองรับทั้ง **สรุปรายเดือน** และ **สรุปรายภาคเรียน** ครบทั้ง 6 ประเภทกิจกรรม (มาเรียน, ดื่มนม, อาหารกลางวัน, แปรงฟัน, ออมเงิน, น้ำหนัก-ส่วนสูง) ปรับขนาดตัวอักษรและระยะห่างอัตโนมัติตามจำนวนนักเรียน พร้อมช่องลงนามครูประจำชั้น หัวหน้างานอนามัย และผู้อำนวยการ |

#### ความสามารถพิเศษ: โหมดดูข้อมูลย้อนหลังแบบอ่านอย่างเดียว (Read-Only Past Semester)
- เมื่อสลับภาคเรียนปัจจุบัน ข้อมูลธุรการชั้นเรียนของภาคเรียนก่อนหน้ายังคงสามารถเรียกดูได้ 2 วิธี:
  1. **เลือกจาก Dropdown "ภาคเรียน"** บนหัวหน้าจอธุรการชั้นเรียน (ตั้งค่าเดือน/วันที่เริ่มต้นให้อยู่ในช่วงภาคเรียนนั้นโดยอัตโนมัติ)
  2. **เลื่อนเลือกเดือนหรือวันที่ย้อนหลัง** ในหน้าปัจจุบัน ระบบจะตรวจสอบช่วงวันเปิด–ปิดภาคเรียนและดึงข้อมูลของภาคเรียนเก่ามาแสดงให้อัตโนมัติ
- ในโหมดย้อนหลัง ระบบจะแสดงแถบแจ้งเตือนสีเหลืองอำพัน ปิดการแก้ไขทุกช่อง ซ่อนปุ่มบันทึก/เช็คครบรายวัน และบล็อกคำขอ POST บันทึกฝั่งเซิร์ฟเวอร์อย่างเด็ดขาด แต่ยังคง **พิมพ์รายงานและส่งออก PDF ย้อนหลังได้ตามปกติ**
- รองรับการแสดงรายชื่อนักเรียนย้อนหลังแม้มีการย้ายออกหรือเลื่อนชั้นในปีการศึกษาถัดไปแล้ว

### 3.5 ระบบ ปพ.5 (`/pp5`)
สำหรับครูประจำชั้นที่ได้รับมอบหมายและผู้ดูแลระบบ ประกอบด้วย 6 แท็บ:
1. **หน้าปก (`?tab=cover`):** ข้อมูลหน้าปก ปพ.5 ตามห้องเรียนและปีการศึกษา
2. **บันทึกเวลาเรียน (`?tab=attendance`):** เชื่อมโยงเวลาเรียนและสรุปสถิติการมาเรียนรายภาคเรียน/ตลอดปีการศึกษา
3. **บันทึกคะแนนรายวิชา (`?tab=scores`):** บันทึกคะแนนเก็บ คะแนนสอบ ตัวชี้วัด และผลการเรียนรายวิชา
4. **คุณลักษณะอันพึงประสงค์ (`?tab=characteristic`):** ประเมินคุณลักษณะ 8 ประการรายบุคคลและแบบกลุ่ม (Batch Save)
5. **การอ่าน คิดวิเคราะห์ และเขียน (`?tab=reading`):** ประเมินตามตัวชี้วัดและสรุปผลการประเมิน
6. **พิมพ์รายงาน (`?tab=report`):** ส่งออกเอกสาร ปพ.5 ในรูปแบบ **PDF** และ **Excel (.xlsx)** รวมถึงหน้าปกและสรุปผล

### 3.6 ตั้งค่าระบบ (`/settings`) — เฉพาะผู้ดูแลระบบ
- ตั้งค่าชื่อแอปพลิเคชัน คำอธิบาย โลโก้ และข้อความ Footer
- ตั้งค่าข้อมูลโรงเรียน (ชื่อโรงเรียน ตำบล อำเภอ จังหวัด สังกัด โลโก้โรงเรียน ชื่อและตำแหน่งผู้อำนวยการ/รักษาการ หัวหน้างานอนามัย หัวหน้าฝ่ายวิชาการ และวันที่อนุมัติ)
- จัดการ **วันหยุดพิเศษของโรงเรียน (Custom Holidays)** ซึ่งเชื่อมโยงเข้าตารางธุรการชั้นเรียนและรายงาน PDF อัตโนมัติ
- **ระบบตรวจสอบและอัปเดตระบบอัตโนมัติจาก GitHub (`/settings?tab=updates`):**
  - แยก 2 หน้าย่อยชัดเจน (**ตรวจสอบ & อัปเดตระบบ** และ **ตั้งค่า GitHub**)
  - แจ้งเตือนเฉพาะ Admin ที่มุมขวาบนทุกหน้าเมื่อมี Commit ใหม่บน GitHub (พร้อมปุ่ม "อัปเดตเลย" / "รอก่อน" 4 ชม. และแถบสถานะบน Footer)
  - วิเคราะห์ Commit และไฟล์ที่เปลี่ยนเป็น **สรุปภาษาไทยแยกตามโมดูลของ EduSync** ก่อนยืนยันอัปเดต
  - **1-Click Update** พร้อมแถบความคืบหน้าเรียลไทม์ 7 ขั้นตอน, สำรองไฟล์เดิมอัตโนมัติ (Selective Snapshot ZIP), **Protected Path Shield** ป้องกัน `.env`, `.htaccess`, `assets/uploads/`, `vendor/`, `backups/`, `data/`, ล้าง OPcache, ซิงค์ MongoDB Indexes และอัปเดตเลขเวอร์ชันอัตโนมัติ
  - **1-Click Rollback** ย้อนกลับไปยัง Snapshot ก่อนหน้าได้ทันทีพร้อมประวัติการอัปเดต/ย้อนกลับ
  - รองรับทั้ง Public และ Private Repository โดยเข้ารหัส GitHub PAT ด้วย **AES-256-GCM** ก่อนบันทึก

---

## 4. โครงสร้างสิทธิ์ผู้ใช้งาน (Roles & Permissions)

ผู้ใช้ที่สมัครใหม่จะต้องได้รับการอนุมัติ (`is_approved = true`) ก่อนจึงจะใช้งานระบบได้ (หากยังไม่ได้รับอนุมัติจะถูกส่งไปที่ `/waiting`) และมี Session Timeout อัตโนมัติที่ **30 นาที**

| บทบาท (Role) | ชื่อแสดงผล | ฝ่ายวิชาการ | ฝ่ายบริหารงานบุคคล | ธุรการชั้นเรียน | ปพ.5 | ตั้งค่าระบบ |
|---|---|:---:|:---:|:---:|:---:|:---:|
| `admin` | ผู้ดูแลระบบ | ทุกเมนู | ทุกเมนู | ทุกห้องเรียน | ทุกห้องเรียน | ได้ |
| `academic` | ฝ่ายวิชาการ | ทุกเมนู | — | เฉพาะห้องที่ได้รับมอบหมาย | เฉพาะห้องที่ได้รับมอบหมาย | — |
| `personnel` | ฝ่ายบริหารงานบุคคล | — | จัดการบุคลากร | เฉพาะห้องที่ได้รับมอบหมาย | เฉพาะห้องที่ได้รับมอบหมาย | — |
| `general` | ฝ่ายบริหารงานทั่วไป | — | — | เฉพาะห้องที่ได้รับมอบหมาย | เฉพาะห้องที่ได้รับมอบหมาย | — |
| `user` | ผู้ใช้ทั่วไป / ครู | — | — | เฉพาะห้องที่ได้รับมอบหมาย | เฉพาะห้องที่ได้รับมอบหมาย | — |

---

## 5. เทคโนโลยีที่ใช้ (Tech Stack)

| ด้าน | เทคโนโลยี / ไลบรารี | รายละเอียด |
|---|---|---|
| **Backend** | PHP 8.2+ | Custom MVC, PSR-4 Autoloading (`App\` -> `app/`) |
| **Database** | MongoDB + `mongodb/mongodb ^2.0` | เก็บข้อมูลแบบ Document-oriented (21 Collections) |
| **PDF Generation** | `mpdf/mpdf ^8.3` | สร้างเอกสาร PDF ภาษาไทยด้วยฟอนต์ THSarabun / THSarabunNew / THSarabunIT๙ |
| **Excel Export** | `phpoffice/phpspreadsheet ^5.10` | ส่งออกเอกสารและตาราง ปพ.5 เป็นไฟล์ `.xlsx` |
| **Frontend UI** | Tailwind CSS v3 (CDN), Preline-inspired UI | Responsive Layout, Sidebar Accordion, Modern Cards |
| **Icons & Alerts** | FontAwesome 6.5, SweetAlert2 v11 | ไอคอนและกล่องแจ้งเตือน/ยืนยันการทำงาน |
| **Data Visualization** | Chart.js | กราฟสถิติกิจกรรมรายวันบนหน้าแรก |
| **Typography** | Inter, Sarabun (Google Fonts) + Local THSarabun `.ttf` | รองรับภาษาไทยสมบูรณ์ทั้งบนเว็บและเอกสารพิมพ์ |

---

## 6. โครงสร้างโปรเจกต์ (Project Structure)

```text
EduSync/
├── index.php                           # Front Controller (Env, Headers, Session, Router Dispatch)
├── composer.json                       # Composer Dependencies & PSR-4 Autoload
├── composer.lock                       # Dependency Lockfile
├── .env.example                        # ตัวอย่างไฟล์ตั้งค่าสภาพแวดล้อม
├── .htaccess                           # URL Rewrite สำหรับ Apache
├── nginx.conf.example                  # ตัวอย่างการตั้งค่า Nginx (Root & Subpath)
├── routes/
│   └── web.php                         # กำหนดเส้นทาง URL ทั้งหมดของระบบ
├── seeds/
│   ├── admin_seed.php                  # สคริปต์สร้างบัญชี Admin เริ่มต้น
│   └── create_indexes.php              # สคริปต์สร้าง MongoDB Indexes
├── app/
│   ├── Core/
│   │   ├── Database.php                # MongoDB Singleton Connection
│   │   └── Router.php                  # URL Sanitizer & Dispatcher
│   ├── Middleware/
│   │   └── Auth.php                    # Authentication, Session Timeout & RBAC
│   ├── Helpers/
│   │   ├── ClassroomAdminTermHelper.php # จัดการภาคเรียน, Read-Only, IDOR, Validation, CSRF
│   │   └── ThaiHolidayHelper.php       # คำนวณวันหยุดไทย (2024–2030) และวันหยุดชดเชย
│   ├── Data/
│   │   └── StandardCurriculumData.php  # ข้อมูลหลักสูตรมาตรฐานสำหรับ Seed
│   ├── Controllers/
│   │   ├── ClassroomAdmin/             # Controllers งานธุรการชั้นเรียนทั้ง 8 โมดูล
│   │   │   ├── ClassroomAdminController.php
│   │   │   ├── DailyRecordController.php
│   │   │   ├── AttendanceController.php
│   │   │   ├── MilkController.php
│   │   │   ├── LunchController.php
│   │   │   ├── ToothbrushController.php
│   │   │   ├── GrowthController.php
│   │   │   ├── SavingsController.php
│   │   │   └── ReportController.php
│   │   ├── AcademicYearController.php
│   │   ├── AdminController.php
│   │   ├── AuthController.php
│   │   ├── CharacteristicController.php
│   │   ├── ClassroomController.php
│   │   ├── ClubController.php
│   │   ├── CurriculumIndicatorController.php
│   │   ├── DashboardController.php
│   │   ├── HomeController.php
│   │   ├── Pp5Controller.php
│   │   ├── ReadingAnalysisController.php
│   │   ├── SettingsController.php
│   │   ├── StudentController.php
│   │   └── SubjectController.php
│   └── Models/                         # MongoDB Models ทั้ง 21 โมเดล
├── views/
│   ├── layouts/main.php                # Master Layout (Header, Sidebar, Footer)
│   ├── classroom_admin/                # หน้าหลัก + 8 Partials + ไฟล์พิมพ์/PDF Templates
│   ├── pp5/                            # หน้าหลัก + Partials + Print/Excel Templates
│   ├── academic_year/                  # หน้าจัดการปีการศึกษา
│   ├── admin/                          # หน้าจัดการผู้ใช้งาน/บุคลากร
│   ├── auth/                           # หน้าเข้าสู่ระบบและสมัครสมาชิก
│   ├── characteristic/                 # หน้าตัวชี้วัดคุณลักษณะฯ
│   ├── classroom/                      # หน้าจัดการชั้นเรียนและนักเรียนในห้อง
│   ├── club/                           # หน้าจัดการชุมนุมและสมาชิก
│   ├── curriculum_indicator/           # หน้าตัวชี้วัดรายวิชา
│   ├── dashboard/ & home/              # หน้าหลัก แดชบอร์ด และหน้ารออนุมัติ
│   ├── reading_analysis/               # หน้าตัวชี้วัดการอ่าน คิดวิเคราะห์ เขียน
│   ├── settings/                       # หน้าตั้งค่าระบบและวันหยุดพิเศษ
│   ├── student/                        # หน้าจัดการนักเรียน
│   ├── subject/                        # หน้าโครงสร้างรายวิชา
│   └── error/404.php                   # หน้า 404 Not Found
├── assets/
│   ├── css/style.css                   # Custom Styles
│   ├── js/app.js                       # Client-side Helpers
│   ├── fonts/                          # ฟอนต์ THSarabun สำหรับ mPDF
│   └── uploads/                        # โลโก้โรงเรียนและไฟล์อัปโหลด
└── tmp/
    └── .gitkeep                        # โฟลเดอร์ชั่วคราวสำหรับ mPDF (ต้องเขียนได้)
```

---

## 7. โครงสร้างฐานข้อมูล MongoDB (Database Collections)

ระบบใช้งาน MongoDB ทั้งหมด **21 Collections**:

| กลุ่มข้อมูล | ชื่อ Collection | Model | คำอธิบาย |
|---|---|---|---|
| **ผู้ใช้และระบบ** | `users` | `User` | บัญชีผู้ใช้ รหัสผ่าน (bcrypt) บทบาท และสถานะการอนุมัติ |
| | `settings` | `SystemSetting` | การตั้งค่าระบบ ข้อมูลโรงเรียน โลโก้ และรายชื่อผู้ลงนาม |
| | `academic_years` | `AcademicYear` | ปีการศึกษา ภาคเรียน วันเปิด–ปิดภาคเรียน และสถานะ `is_current` |
| | `custom_holidays` | `CustomHoliday` | วันหยุดพิเศษที่โรงเรียนกำหนดเพิ่มเติม |
| **นักเรียนและชั้นเรียน** | `students` | `Student` | ทะเบียนนักเรียน รหัสประจำตัว วันเกิด เพศ ระดับชั้น ห้อง สถานะ |
| | `classrooms` | `Classroom` | ห้องเรียนและครูประจำชั้น (`teacher_id`, `teacher_id_2`) |
| **งานธุรการชั้นเรียน** | `attendance` | `Attendance` | บันทึกการมาเรียนรายเดือน (ผูกกับ `classroom_id`, `academic_year`, `semester`, `year_month`) |
| | `milk` | `Milk` | บันทึกการดื่มนมรายเดือน |
| | `lunch` | `Lunch` | บันทึกอาหารกลางวันรายเดือน |
| | `toothbrush` | `Toothbrush` | บันทึกการแปรงฟันรายเดือน |
| | `growth_records` | `Growth` | บันทึกน้ำหนัก ส่วนสูง อายุ และผลการประเมินเกณฑ์กรมอนามัยรายเดือน |
| | `savings` | `Savings` | บันทึกการออมเงินรายวันและหมายเหตุรายเดือน |
| **งานวิชาการและ ปพ.5** | `subjects` | `Subject` | โครงสร้างรายวิชาตามปีการศึกษาและระดับชั้น |
| | `curriculum_indicators` | `CurriculumIndicator` | ตัวชี้วัดรายวิชา |
| | `subject_scores` | `SubjectScore` | คะแนนรายวิชาและคะแนนตัวชี้วัดของนักเรียน |
| | `characteristic_indicators` | `CharacteristicIndicator` | เกณฑ์และตัวชี้วัดคุณลักษณะอันพึงประสงค์ 8 ประการ |
| | `pp5_assessments` | `Pp5Assessment` | ผลการประเมินคุณลักษณะอันพึงประสงค์ใน ปพ.5 |
| | `reading_analysis_indicators` | `ReadingAnalysisIndicator` | เกณฑ์และตัวชี้วัดการอ่าน คิดวิเคราะห์ และเขียน |
| | `pp5_reading_assessments` | `Pp5ReadingAssessment` | ผลการประเมินการอ่าน คิดวิเคราะห์ และเขียนใน ปพ.5 |
| | `clubs` | `Club` | ข้อมูลกิจกรรมชุมนุม/ชมรม |
| | `club_members` | `ClubMember` | รายชื่อสมาชิกนักเรียนในแต่ละชุมนุม |

> **แนะนำ:** หลังติดตั้งให้รัน `php seeds/create_indexes.php` เพื่อสร้าง Index สำหรับ `users`, `students`, `classrooms`, `academic_years` และ Collection รายเดือนทั้งหมด จะช่วยให้การค้นหาและออกรายงานเร็วขึ้นอย่างมาก

---

## 8. ข้อกำหนดของระบบ (Requirements)

- **PHP:** `>= 8.2`
- **PHP Extensions ที่จำเป็น:**
  - `mongodb` (สำหรับเชื่อมต่อ MongoDB)
  - `mbstring` (รองรับ UTF-8 / ภาษาไทย และ mPDF)
  - `gd` (สำหรับรูปภาพ โลโก้ ใน mPDF และ PhpSpreadsheet)
  - `zip`, `xml`, `dom`, `fileinfo` (สำหรับ PhpSpreadsheet และ mPDF)
  - `calendar` (สำหรับฟังก์ชัน `cal_days_in_month`)
- **Database:** MongoDB `>= 5.0` (รองรับทั้ง Local MongoDB และ MongoDB Atlas)
- **Dependency Manager:** Composer `>= 2.0`
- **Web Server:** Nginx + PHP-FPM หรือ Apache (`mod_rewrite` เปิดใช้งาน)

---

## 9. ขั้นตอนการติดตั้งและเริ่มใช้งาน (Installation)

### ขั้นตอนที่ 1: โคลนโปรเจกต์
```bash
git clone https://github.com/AnuchitZaza303/edusync.git
cd edusync
```

### ขั้นตอนที่ 2: ติดตั้ง Dependencies ผ่าน Composer
```bash
composer install --no-dev --optimize-autoloader
```
*(สำหรับเครื่องพัฒนาสามารถรัน `composer install` ปกติได้)*

### ขั้นตอนที่ 3: ตั้งค่าไฟล์สภาพแวดล้อม (`.env`)
คัดลอกจากไฟล์ตัวอย่างและแก้ไขค่าให้ตรงกับสภาพแวดล้อมของคุณ:
```bash
cp .env.example .env
```

ตัวอย่างเนื้อหา `.env`:
```env
APP_ENV=production
BASE_URL=
MONGODB_URI=mongodb://127.0.0.1:27017
MONGODB_DB=edusync
```

| ตัวแปร | คำอธิบาย | ตัวอย่างค่า |
|---|---|---|
| `APP_ENV` | โหมดการทำงาน (`production` ปิดการแสดง Error บนหน้าจอและบันทึกลง `php_errors.log`, `development` แสดง Error เพื่อ Debug) | `production` หรือ `development` |
| `BASE_URL` | Prefix ของ URL หากติดตั้งบน Root Domain ให้เว้นว่าง หากอยู่ภายใต้ Subdirectory ให้ใส่ path นำหน้า | `` หรือ `/EduSync` |
| `MONGODB_URI` | Connection String ของ MongoDB (Local หรือ Atlas SRV) | `mongodb://127.0.0.1:27017` หรือ `mongodb+srv://...` |
| `MONGODB_DB` | ชื่อฐานข้อมูลใน MongoDB | `edusync` |

### ขั้นตอนที่ 4: กำหนดสิทธิ์การเขียนโฟลเดอร์ชั่วคราวและไฟล์อัปโหลด
```bash
mkdir -p tmp/mpdf assets/uploads
chmod -R 775 tmp assets/uploads
```

### ขั้นตอนที่ 5: สร้าง MongoDB Indexes
```bash
php seeds/create_indexes.php
```

### ขั้นตอนที่ 6: สร้างบัญชีผู้ดูแลระบบเริ่มต้น
สามารถสมัครสมาชิกผ่านหน้า `/register` แล้วอัปเดตสิทธิ์ใน MongoDB ให้เป็น `admin` และ `is_approved: true`:
```javascript
// รันใน mongosh
use edusync
db.users.updateOne(
  { username: "admin" },
  { $set: { role: "admin", is_approved: true } }
)
```

### ขั้นตอนที่ 7: ตั้งค่าเริ่มต้นหลังเข้าสู่ระบบ
1. เข้าเมนู **ตั้งค่าระบบ (`/settings`)** เพื่อกรอกชื่อโรงเรียน โลโก้ และรายชื่อผู้ลงนามเอกสาร
2. เข้าเมนู **ฝ่ายวิชาการ > จัดการปีการศึกษา (`/academic-year`)** เพื่อเพิ่มปีการศึกษา/ภาคเรียน ระบุวันเปิด–ปิดภาคเรียน และกด **"เลือกใช้"**
3. นำเข้าข้อมูลนักเรียนที่ **จัดการนักเรียน (`/student`)** และสร้างห้องเรียนพร้อมมอบหมายครูประจำชั้นที่ **จัดการชั้นเรียน (`/classroom`)**

---

## 10. การตั้งค่า Web Server (Nginx & Apache)

### กรณีใช้ Nginx + PHP-FPM
ดูตัวอย่างเต็มได้ที่ไฟล์ [`nginx.conf.example`](nginx.conf.example) ซึ่งรองรับทั้ง 2 รูปแบบ:
1. **Standalone / Virtual Host (Root Domain):** ชี้ `root` ไปที่โฟลเดอร์โปรเจกต์ และใช้ `try_files $uri $uri/ /index.php?url=$uri&$query_string;`
2. **Subdirectory (เช่น `/EduSync/`):** ใช้ `alias` ร่วมกับ named location `@edusync_rewrite`

> **สำคัญด้านความปลอดภัย:** ต้องคง rule ปิดกั้นการเข้าถึง `.env`, `.git`, `.htaccess`, `composer.json`, `composer.lock`, และ `php_errors.log` ตามที่มีใน `nginx.conf.example`

### กรณีใช้ Apache / XAMPP
ไฟล์ [`.htaccess`](.htaccess) ถูกตั้งค่าไว้แล้ว เพียงตรวจสอบให้แน่ใจว่า:
- เปิดใช้งาน `mod_rewrite`
- ตั้งค่า `AllowOverride All` ใน `<Directory>` ของ VirtualHost
- แนะนำเพิ่มกฎปิดการเข้าถึง `.env` และ `php_errors.log` ใน Apache config ของเซิร์ฟเวอร์จริง

---

## 11. เส้นทาง URL หลักของระบบ (Route Reference)

| เส้นทาง (Route) | หน้าที่ | สิทธิ์ขั้นต่ำ |
|---|---|---|
| `/` | หน้าแรกและกราฟสรุปข้อมูลรายวัน | ทุกคน (ข้อมูลสถิติแสดงเมื่อ Login) |
| `/login`, `/register`, `/logout` | เข้าสู่ระบบ สมัครสมาชิก ออกจากระบบ | สาธารณะ |
| `/waiting` | หน้ารอการอนุมัติบัญชี | Login แล้ว (ยังไม่อนุมัติ) |
| `/dashboard` | แดชบอร์ดผู้ใช้งาน | อนุมัติแล้ว |
| `/academic-year` | จัดการปีการศึกษาและภาคเรียน | `academic` / `admin` |
| `/admin`, `/admin/users` | จัดการผู้ใช้งานและบุคลากร | `personnel` / `academic` / `admin` |
| `/student` | จัดการนักเรียน นำเข้า CSV เลื่อนชั้น | `academic` / `admin` |
| `/classroom` | จัดการชั้นเรียนและครูประจำชั้น | `academic` / `admin` |
| `/subject` | โครงสร้างรายวิชาและ Seed หลักสูตร | `academic` / `admin` |
| `/curriculum-indicator` | ตัวชี้วัดรายวิชา | `academic` / `admin` |
| `/club` | กิจกรรมชุมนุม/ชมรมและสมาชิก | `academic` / `admin` |
| `/characteristic` | ตัวชี้วัดคุณลักษณะอันพึงประสงค์ | `academic` / `admin` |
| `/reading-analysis` | ตัวชี้วัดการอ่าน คิดวิเคราะห์ และเขียน | `academic` / `admin` |
| `/classroom_admin?tab={tab}` | ระบบธุรการชั้นเรียนทั้ง 8 แท็บ (รองรับ `&term_id=...`) | ครูประจำชั้น / `admin` |
| `/daily_record/{load\|save}` | AJAX โหลด/บันทึกกิจกรรมรวมรายวัน | ครูประจำชั้นของห้อง / `admin` |
| `/attendance/{load\|save\|print}` | AJAX โหลด/บันทึก/พิมพ์เช็คชื่อเข้าเรียน | ครูประจำชั้นของห้อง / `admin` |
| `/milk/{load\|save\|print}` | AJAX โหลด/บันทึก/พิมพ์การดื่มนม | ครูประจำชั้นของห้อง / `admin` |
| `/lunch/{load\|save}` | AJAX โหลด/บันทึกอาหารกลางวัน | ครูประจำชั้นของห้อง / `admin` |
| `/toothbrush/{load\|save\|print}` | AJAX โหลด/บันทึก/พิมพ์การแปรงฟัน | ครูประจำชั้นของห้อง / `admin` |
| `/growth/{load\|save\|print}` | AJAX โหลด/บันทึก/พิมพ์น้ำหนัก-ส่วนสูง | ครูประจำชั้นของห้อง / `admin` |
| `/savings/{load\|save}` | AJAX โหลด/บันทึกการออมเงิน | ครูประจำชั้นของห้อง / `admin` |
| `/report/export` | สร้างและส่งออกรายงาน PDF รายเดือน/รายภาคเรียน | ครูประจำชั้นของห้อง / `admin` |
| `/pp5?tab={tab}` | ระบบ ปพ.5 (6 แท็บ + พิมพ์ PDF/Excel) | ครูประจำชั้น / `admin` |
| `/settings` | ตั้งค่าระบบ ข้อมูลโรงเรียน วันหยุดพิเศษ และอัปเดตระบบจาก GitHub (`?tab=updates`) | `admin` |
| `/settings/update-*` | API ระบบอัปเดต (`update-status`, `update-notify`, `update-check`, `update-progress`, `update-save-config`, `update-apply`, `update-rollback`, `update-delete-snapshot`) | `admin` |

---

## 12. มาตรการความปลอดภัย (Security Controls)

- **Password Hashing:** เข้ารหัสรหัสผ่านด้วย `password_hash(..., PASSWORD_BCRYPT)` และตรวจสอบด้วย `password_verify()` พร้อมตัดฟิลด์ `password` ออกจากการ Query แสดงผล
- **Session Hardening:** ตั้งค่า Cookie ด้วย `HttpOnly`, `SameSite=Lax`, `Secure` (อัตโนมัติเมื่อใช้ HTTPS) และ Session Idle Timeout 30 นาที
- **Security Headers:** ส่ง `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `X-XSS-Protection: 1; mode=block`, `Referrer-Policy: strict-origin-when-cross-origin` ทุก Response
- **Authorization & Anti-IDOR:** ตรวจสอบสิทธิ์ความเป็นเจ้าของห้องเรียน (`ClassroomAdminTermHelper::canAccessClassroom`) ทุกจุดทั้งการอ่าน (`load`), แก้ไข (`save`), พิมพ์ (`print`) และออกรายงาน PDF (`exportPdf`)
- **Read-Only Historical Term Enforcement:** บังคับห้ามแก้ไขข้อมูลภาคเรียนย้อนหลังทั้งฝั่ง UI และฝั่ง Backend (`validateWriteAccess`) เพื่อป้องกันการปลอมแปลงคำขอ POST แก้ไขข้อมูลเก่า
- **CSRF Protection:** ตรวจสอบ CSRF Token (`random_bytes(32)` + `hash_equals`) ในทุกคำขอ POST ของระบบธุรการชั้นเรียนและการออกรายงาน PDF
- **XSS Prevention & Input Sanitization:**
  - Escape ข้อมูลฝั่ง PHP (`htmlspecialchars`) และฝั่ง JavaScript (`window.escapeHtml`) ก่อนแสดงผลใน DOM และเอกสารพิมพ์
  - ตรวจสอบรูปแบบวันที่/เดือน (`YYYY-MM-DD`, `YYYY-MM` + `checkdate`), ObjectId 24 หลัก, และ Whitelist ค่าสถานะก่อนบันทึกลง MongoDB
- **Safe Error Handling:** ในโหมด `production` ปิดการแสดง Error/Stack Trace บนหน้าจอ และบันทึกลง `php_errors.log` แทน

---

## 13. การแก้ไขปัญหาที่พบบ่อย (Troubleshooting)

| อาการที่พบ | สาเหตุที่เป็นไปได้ | วิธีแก้ไข |
|---|---|---|
| แสดงหน้า **"ไม่พบการตั้งค่าฐานข้อมูล"** | ยังไม่มีไฟล์ `.env` หรือไม่ได้ระบุ `MONGODB_URI` / `MONGODB_DB` | คัดลอก `.env.example` เป็น `.env` แล้วกรอกค่าให้ครบ |
| สร้าง PDF ไม่ได้ หรือแจ้ง Error เกี่ยวกับ Temp Directory | โฟลเดอร์ `tmp/` ไม่มีสิทธิ์เขียน (Permission Denied) | รัน `mkdir -p tmp/mpdf && chmod -R 775 tmp` |
| ฟอนต์ภาษาไทยใน PDF เป็นสี่เหลี่ยม | ไฟล์ฟอนต์ใน `assets/fonts/` หายไป หรือแคช mPDF เสียหาย | ตรวจสอบไฟล์ `THSarabun*.ttf` ใน `assets/fonts/` และลบแคชใน `tmp/mpdf/` |
| เข้าลิงก์แล้วขึ้น 404 Not Found | ยังไม่ได้เปิด `mod_rewrite` (Apache) หรือไม่ได้ตั้ง `try_files` (Nginx) | ตั้งค่า Rewrite ตาม [หัวข้อที่ 10](#10-การตั้งค่า-web-server-nginx--apache) |
| เปลี่ยนภาคเรียนแล้วอยากดูข้อมูลเทอมเก่า | ระบบตั้งค่าเริ่มต้นเป็นภาคเรียนปัจจุบัน | เลือกภาคเรียนก่อนหน้าจาก Dropdown **"ภาคเรียน"** ด้านบนของหน้าธุรการชั้นเรียน หรือเลือกเดือนย้อนหลัง (แสดงแบบอ่านอย่างเดียวและพิมพ์ PDF ได้) |
| รัน `composer install` แล้วแจ้งขาด `ext-mongodb` | ยังไม่ได้ติดตั้ง PHP MongoDB Extension | ติดตั้ง `pecl install mongodb` และเปิด `extension=mongodb.so` ใน `php.ini` |

---

<p align="center">
  พัฒนาด้วย ❤️ เพื่อยกระดับการบริหารจัดการสถานศึกษาไทย — <strong>EduSync</strong>
</p>
