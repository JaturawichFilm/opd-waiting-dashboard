<?php
require_once __DIR__ . '/db.php';

try {
    $method = request_method();
    if (!is_admin_request()) {
        send_json(401, ['error' => 'กรุณาเข้าสู่ระบบผู้ดูแลเพื่อดูหรือจัดการประวัติการอัปโหลด']);
    }

    $pdo = get_pdo();

    if ($method === 'GET') {
        $stmt = $pdo->query(
            'SELECT id, file_name, file_size, sheet_name, mode, date_from, date_to, days_count, total_rows, used_rows, uploaded_at
             FROM dashboard_uploads
             ORDER BY uploaded_at DESC, id DESC
             LIMIT 200'
        );
        $rows = [];
        while ($r = $stmt->fetch()) {
            $rows[] = [
                'id' => (int) $r['id'],
                'file_name' => (string) $r['file_name'],
                'file_size' => (int) $r['file_size'],
                'sheet_name' => $r['sheet_name'] !== null ? (string) $r['sheet_name'] : '',
                'mode' => (string) $r['mode'],
                'date_from' => $r['date_from'] !== null ? substr((string) $r['date_from'], 0, 10) : '',
                'date_to' => $r['date_to'] !== null ? substr((string) $r['date_to'], 0, 10) : '',
                'days_count' => (int) $r['days_count'],
                'total_rows' => (int) $r['total_rows'],
                'used_rows' => (int) $r['used_rows'],
                'uploaded_at' => (string) $r['uploaded_at'],
            ];
        }
        send_json(200, ['uploads' => $rows]);
    }

    if ($method === 'POST') {
        $body = read_json_body();
        $fileName = trim((string) ($body['file_name'] ?? ''));
        if ($fileName === '') {
            send_json(400, ['error' => 'กรุณาระบุชื่อไฟล์']);
        }
        if (strlen($fileName) > 255) {
            $fileName = substr($fileName, 0, 255);
        }
        $sheetName = isset($body['sheet_name']) && trim((string) $body['sheet_name']) !== ''
            ? substr(trim((string) $body['sheet_name']), 0, 255)
            : null;
        $mode = substr(trim((string) ($body['mode'] ?? 'append')), 0, 32);
        $dateFrom = is_string($body['date_from'] ?? null) && preg_match('/^\d{4}-\d{2}-\d{2}$/', trim($body['date_from']))
            ? trim($body['date_from'])
            : null;
        $dateTo = is_string($body['date_to'] ?? null) && preg_match('/^\d{4}-\d{2}-\d{2}$/', trim($body['date_to']))
            ? trim($body['date_to'])
            : null;

        $stmt = $pdo->prepare(
            'INSERT INTO dashboard_uploads
               (file_name, file_size, sheet_name, mode, date_from, date_to, days_count, total_rows, used_rows)
             VALUES
               (:fn, :fs, :sn, :md, :df, :dt, :dc, :tr, :ur)'
        );
        $stmt->execute([
            ':fn' => $fileName,
            ':fs' => max(0, (int) ($body['file_size'] ?? 0)),
            ':sn' => $sheetName,
            ':md' => $mode !== '' ? $mode : 'append',
            ':df' => $dateFrom,
            ':dt' => $dateTo,
            ':dc' => max(0, (int) ($body['days_count'] ?? 0)),
            ':tr' => max(0, (int) ($body['total_rows'] ?? 0)),
            ':ur' => max(0, (int) ($body['used_rows'] ?? 0)),
        ]);
        send_json(200, ['ok' => true, 'id' => (int) $pdo->lastInsertId()]);
    }

    if ($method === 'DELETE') {
        $id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
        if ($id <= 0) {
            send_json(400, ['error' => 'กรุณาระบุรหัสรายการประวัติที่ต้องการลบ']);
        }
        $stmt = $pdo->prepare('DELETE FROM dashboard_uploads WHERE id = :id');
        $stmt->execute([':id' => $id]);
        send_json(200, ['ok' => true, 'id' => $id]);
    }

    header('Allow: GET, POST, DELETE');
    send_json(405, ['error' => 'Method Not Allowed']);
} catch (Throwable $e) {
    send_json(500, ['error' => $e->getMessage()]);
}
