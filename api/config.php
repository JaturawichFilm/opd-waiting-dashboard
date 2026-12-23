<?php
require_once __DIR__ . '/db.php';

const CONFIG_KEY = 'exclusions';

try {
    $method = request_method();
    $pdo = get_pdo();

    if ($method === 'GET') {
        $stmt = $pdo->prepare('SELECT value_json FROM dashboard_config WHERE config_key = :k LIMIT 1');
        $stmt->execute([':k' => CONFIG_KEY]);
        $row = $stmt->fetch();
        $exclusions = null;
        if ($row) {
            $exclusions = json_decode((string) $row['value_json'], true);
        }
        send_json(200, ['exclusions' => $exclusions]);
    }

    if (!is_admin_request()) {
        send_json(401, ['error' => 'กรุณาเข้าสู่ระบบผู้ดูแลก่อนบันทึกเงื่อนไข']);
    }

    if ($method === 'PUT') {
        $body = read_json_body();
        $hosp = [];
        if (isset($body['hosp']) && is_array($body['hosp'])) {
            foreach ($body['hosp'] as $k => $vals) {
                if (is_array($vals)) {
                    $clean = [];
                    foreach ($vals as $v) {
                        $s = trim((string) $v);
                        if ($s !== '') {
                            $clean[] = $s;
                        }
                    }
                    $hosp[(string) $k] = $clean;
                }
            }
        }
        $words = [];
        if (isset($body['words']) && is_array($body['words'])) {
            foreach ($body['words'] as $w) {
                $s = trim((string) $w);
                if ($s !== '') {
                    $words[] = $s;
                }
            }
        }
        $payload = [
            'hosp' => (object) $hosp,
            'words' => $words,
            'updated' => gmdate('c'),
        ];

        $stmt = $pdo->prepare(
            'INSERT INTO dashboard_config (config_key, value_json)
             VALUES (:k, :v)
             ON DUPLICATE KEY UPDATE value_json = VALUES(value_json)'
        );
        $stmt->execute([
            ':k' => CONFIG_KEY,
            ':v' => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ]);
        send_json(200, ['ok' => true, 'exclusions' => $payload]);
    }

    header('Allow: GET, PUT');
    send_json(405, ['error' => 'Method Not Allowed']);
} catch (Throwable $e) {
    send_json(500, ['error' => $e->getMessage()]);
}
