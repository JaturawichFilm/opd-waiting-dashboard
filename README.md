# Dashboard ระยะเวลารอพบแพทย์ของผู้ป่วยนัดหมาย (PHP + MySQL)

ระบบเว็บ Dashboard สำหรับติดตามระยะเวลารอพบแพทย์ของผู้ป่วยนัดหมาย พัฒนาด้วย **HTML/JS + PHP (PDO) + MySQL/MariaDB** ไม่ต้องลง Composer หรือ Node.js

## ความต้องการของ Server
- PHP 7.4 ขึ้นไป (เปิด extension `pdo_mysql`)
- MySQL 5.7+ หรือ MariaDB 10.2+ (รองรับ `utf8mb4`)
- Apache / Nginx / IIS (สามารถวางในโฟลเดอร์ย่อย เช่น `/opd_dashboard/` ได้ทันที)

## ขั้นตอนการติดตั้งบน Server

### 1. Clone โปรเจกต์ลงในโฟลเดอร์เว็บ
```bash
git clone https://github.com/JaturawichFilm/opd-waiting-dashboard.git opd_dashboard
cd opd_dashboard
```

### 2. สร้างไฟล์ตั้งค่า `config.php`
คัดลอกไฟล์ตัวอย่างแล้วแก้ค่าเชื่อมต่อ MySQL และรหัสผ่านผู้ดูแล:
```bash
cp config.example.php config.php
```
เปิดไฟล์ `config.php` แล้วกรอกค่า:
- `db_host`, `db_port`, `db_name`, `db_user`, `db_pass`
- `admin_password` (รหัสผ่านสำหรับผู้ดูแลอัปโหลดไฟล์ Excel/CSV)
- `auth_secret` (ข้อความสุ่มยาว ๆ อย่างน้อย 32 ตัวอักษร สำหรับเซ็น Cookie)

> หมายเหตุ: ไฟล์ `config.php` ถูกใส่ไว้ใน `.gitignore` แล้ว ดังนั้นเวลา `git pull` อัปเดตโค้ดในอนาคตจะไม่ทับค่าตั้งค่าบน Server

### 3. สร้างฐานข้อมูล MySQL
- สร้างฐานข้อมูลชื่อ `opd_dashboard` (Collation: `utf8mb4_unicode_ci`)
- Import ไฟล์ `schema.sql` *(หรือปล่อยเป็นฐานข้อมูลเปล่าไว้ ระบบจะสร้าง 4 ตารางให้อัตโนมัติตอนเรียก API ครั้งแรก: `dashboard_daily`, `dashboard_daily_all`, `dashboard_config`, `dashboard_uploads`)*

### 4. ทดสอบการใช้งาน
- เช็คสถานะการเชื่อมต่อ MySQL: `<URL-เว็บ>/api/health.php` (ต้องขึ้น `"ok": true, "db": "connected"`)
- เปิดหน้า Dashboard (ไม่รวมพบแพทย์ก่อนเวลานัด — เดิม): `<URL-เว็บ>/`
- เปิดหน้า Dashboard (รวมพบแพทย์ก่อนเวลานัด / ค่าติดลบ): `<URL-เว็บ>/?mode=all` *(หรือกดปุ่มสลับด้านบนได้เลยโดยไม่ต้องล็อกอิน)*
- กดปุ่ม **เข้าสู่ระบบผู้ดูแล** มุมขวาบนเพื่ออัปโหลดไฟล์ Excel/CSV, แก้เงื่อนไขตัดรหัสคลินิก, ดูประวัติการอัปโหลด หรือสำรอง/นำเข้า JSON

## การอัปเดตโค้ดในอนาคต
```bash
git pull
```
