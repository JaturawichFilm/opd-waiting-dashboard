<?php
require_once __DIR__ . '/db.php';

const MAX_DAY_BYTES = 3145728; // 3 MB

function resolve_daily_table(): string {
    $scope = strtolower(trim((string) ($_GET['scope'] ?? '')));
    if ($scope === 'all' || $scope === 'early' || $scope === 'include_early') {
        return 'dashboard_daily_all';
    }
    return 'dashboard_daily';
}

try {
    $method = request_method();
    $pdo = get_pdo();
    $table = resolve_daily_table();

    if ($method === 'GET') {
        $stmt = $pdo->query("SELECT service_date, total_count, rows_json FROM `{$table}` ORDER BY service_date ASC");
        $docs = [];
        while ($r = $stmt->fetch()) {
            $d = substr((string) $r['service_date'], 0, 10);
            $parsed = json_decode((string) $r['rows_json'], true);
            $docs[$d] = [
                'date' => $d,
                'n' => (int) $r['total_count'],
                'rows' => is_array($parsed) ? $parsed : [],
            ];
        }
        send_json(200, ['docs' => (object) $docs, 'scope' => $table === 'dashboard_daily_all' ? 'all' : 'default']);
    }

    if (!is_admin_request()) {
        send_json(401, ['error' => 'กรุณาเข้าสู่ระบบผู้ดูแลก่อนแก้ไขข้อมูล']);
    }

    if ($method === 'PUT') {
        $body = read_json_body();
        $date = is_string($body['date'] ?? null) ? trim($body['date']) : '';
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            send_json(400, ['error' => 'รูปแบบวันที่ไม่ถูกต้อง (ต้องเป็น YYYY-MM-DD)']);
        }
        if (!isset($body['rows']) || !is_array($body['rows'])) {
            send_json(400, ['error' => 'รูปแบบข้อมูลรายวันไม่ถูกต้อง']);
        }
        $n = (int) ($body['n'] ?? 0);
        $rowsJson = json_encode($body['rows'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($rowsJson === false || strlen($rowsJson) > MAX_DAY_BYTES) {
            send_json(413, ['error' => "ข้อมูลวันที่ {$date} ใหญ่เกินกำหนด (เกิน 3 MB)"]);
        }

        $stmt = $pdo->prepare(
            "INSERT INTO `{$table}` (service_date, total_count, rows_json)
             VALUES (:d, :n, :rows)
             ON DUPLICATE KEY UPDATE
               total_count = VALUES(total_count),
               rows_json = VALUES(rows_json)"
        );
        $stmt->execute([':d' => $date, ':n' => $n, ':rows' => $rowsJson]);
        send_json(200, ['ok' => true, 'date' => $date, 'n' => $n, 'scope' => $table === 'dashboard_daily_all' ? 'all' : 'default']);
    }

    if ($method === 'DELETE') {
        $all = $_GET['all'] ?? '';
        if ($all === '1' || $all === 'true') {
            $pdo->exec("DELETE FROM `{$table}`");
            send_json(200, ['ok' => true, 'deletedAll' => true]);
        }
        $date = isset($_GET['date']) ? trim((string) $_GET['date']) : '';
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            send_json(400, ['error' => 'กรุณาระบุวันที่ที่ต้องการลบ (YYYY-MM-DD)']);
        }
        $stmt = $pdo->prepare("DELETE FROM `{$table}` WHERE service_date = :d");
        $stmt->execute([':d' => $date]);
        send_json(200, ['ok' => true, 'date' => $date]);
    }

    header('Allow: GET, PUT, DELETE');
    send_json(405, ['error' => 'Method Not Allowed']);
} catch (Throwable $e) {
    send_json(500, ['error' => $e->getMessage()]);
}
