<?php
require_once __DIR__ . '/db.php';

try {
    $method = request_method();
    $configured = ((string) (app_config()['admin_password'] ?? '')) !== '';

    if ($method === 'GET') {
        send_json(200, [
            'authenticated' => is_admin_request(),
            'configured' => $configured,
        ]);
    }

    if ($method === 'POST') {
        if (!$configured) {
            send_json(503, ['error' => 'ยังไม่ได้ตั้งค่ารหัสผ่านผู้ดูแล (admin_password) ในไฟล์ config.php']);
        }
        $body = read_json_body();
        if (!verify_admin_password($body['password'] ?? null)) {
            send_json(401, ['error' => 'รหัสผ่านผู้ดูแลไม่ถูกต้อง']);
        }
        $token = set_admin_cookie();
        send_json(200, ['ok' => true, 'authenticated' => true, 'token' => $token]);
    }

    if ($method === 'DELETE') {
        clear_admin_cookie();
        send_json(200, ['ok' => true, 'authenticated' => false]);
    }

    header('Allow: GET, POST, DELETE');
    send_json(405, ['error' => 'Method Not Allowed']);
} catch (Throwable $e) {
    send_json(500, ['error' => $e->getMessage()]);
}
