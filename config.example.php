<?php
// ป้องกันการเปิดไฟล์นี้ผ่านเบราว์เซอร์โดยตรง
if (realpath(__FILE__) === realpath($_SERVER['SCRIPT_FILENAME'] ?? '')) {
    http_response_code(403);
    exit('Forbidden');
}

// คัดลอกไฟล์นี้เป็น config.php แล้วกรอกค่าจริงของ Server
// (ไฟล์ config.php ถูกกันไว้ใน .gitignore จะไม่ถูกอัปขึ้น GitHub)
return [
    // ===========================================
    // 1. ตั้งค่าการเชื่อมต่อฐานข้อมูล MySQL / MariaDB
    // ===========================================
    'db_host' => getenv('MYSQL_HOST') ?: '127.0.0.1',
    'db_port' => (int) (getenv('MYSQL_PORT') ?: 3306),
    'db_name' => getenv('MYSQL_DATABASE') ?: 'opd_dashboard',
    'db_user' => getenv('MYSQL_USER') ?: 'root',
    'db_pass' => getenv('MYSQL_PASSWORD') !== false ? getenv('MYSQL_PASSWORD') : '',

    // ===========================================
    // 2. รหัสผ่านผู้ดูแลระบบ (สำหรับอัปโหลด Excel/CSV, แก้เงื่อนไข, ลบรายวัน)
    //    *** กรุณาเปลี่ยนก่อนใช้งานจริง ***
    // ===========================================
    'admin_password' => getenv('ADMIN_PASSWORD') ?: 'CHANGE_ME_STRONG_PASSWORD',

    // คีย์ลับสำหรับเซ็น Cookie (เปลี่ยนเป็นข้อความสุ่มยาวๆ อย่างน้อย 32 ตัวอักษร)
    'auth_secret' => getenv('AUTH_SECRET') ?: 'CHANGE_ME_RANDOM_SECRET_AT_LEAST_32_CHARS',

    // อายุการล็อกอินผู้ดูแล (วินาที) ค่าเริ่มต้น 12 ชั่วโมง
    'session_ttl' => 43200,

    // รองรับการใช้งานแบบไม่มี SSL (http://) — ตั้งเป็น false เพื่อไม่บังคับ HTTPS Cookie
    // (หากเว็บใช้ https:// เท่านั้น สามารถเปลี่ยนเป็น true หรือ 'auto' ได้)
    'cookie_secure' => false,

    // ไม่บังคับตรวจ SSL Certificate ของ MySQL (รองรับ MySQL ที่ไม่มี SSL)
    'db_ssl_verify' => false,
];
