<?php
if (realpath(__FILE__) === realpath($_SERVER['SCRIPT_FILENAME'] ?? '')) {
    http_response_code(403);
    exit('Forbidden');
}

const ADMIN_COOKIE_NAME = 'opd_dash_admin';
const MAX_BODY_BYTES = 4194304; // 4 MB

function app_config(): array {
    static $cfg = null;
    if ($cfg === null) {
        $path = __DIR__ . '/../config.php';
        if (!is_file($path)) {
            throw new RuntimeException('ไม่พบไฟล์ config.php (กรุณาคัดลอก config.example.php เป็น config.php แล้วตั้งค่าฐานข้อมูล MySQL)');
        }
        $cfg = require $path;
    }
    return $cfg;
}

function send_json(int $status, array $data): void {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function request_method(): string {
    $m = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    if ($m === 'POST' && isset($_GET['_method'])) {
        $ov = strtoupper(trim((string) $_GET['_method']));
        if (in_array($ov, ['PUT', 'DELETE'], true)) {
            return $ov;
        }
    }
    return $m;
}

function read_json_body(): array {
    $raw = file_get_contents('php://input');
    if ($raw === false) {
        send_json(400, ['error' => 'ไม่สามารถอ่านข้อมูลคำขอได้']);
    }
    if (strlen($raw) > MAX_BODY_BYTES) {
        send_json(413, ['error' => 'ข้อมูลมีขนาดใหญ่เกิน 4 MB']);
    }
    $trimmed = trim($raw);
    if ($trimmed === '') {
        return [];
    }
    $decoded = json_decode($trimmed, true);
    if (!is_array($decoded)) {
        send_json(400, ['error' => 'รูปแบบ JSON ไม่ถูกต้อง']);
    }
    return $decoded;
}

function is_https_request(): bool {
    if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
        return true;
    }
    $proto = strtolower(trim(explode(',', (string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''))[0]));
    return $proto === 'https';
}

function b64url_encode(string $bin): string {
    return rtrim(strtr(base64_encode($bin), '+/', '-_'), '=');
}

function b64url_decode(string $str) {
    $pad = strlen($str) % 4;
    if ($pad > 0) {
        $str .= str_repeat('=', 4 - $pad);
    }
    return base64_decode(strtr($str, '-_', '+/'), true);
}

function auth_secret(): string {
    $cfg = app_config();
    $sec = (string) ($cfg['auth_secret'] ?? '');
    if ($sec !== '') {
        return $sec;
    }
    $pw = (string) ($cfg['admin_password'] ?? '');
    return $pw !== '' ? hash('sha256', 'opd-dash-fallback:' . $pw) : '';
}

function verify_admin_password($input): bool {
    $expected = (string) (app_config()['admin_password'] ?? '');
    if ($expected === '' || !is_string($input) || $input === '') {
        return false;
    }
    return hash_equals(hash('sha256', $expected), hash('sha256', $input));
}

function set_admin_cookie(): void {
    $ttl = (int) (app_config()['session_ttl'] ?? 43200);
    $payload = b64url_encode(json_encode([
        'role' => 'admin',
        'exp' => time() + $ttl,
    ]));
    $sig = b64url_encode(hash_hmac('sha256', $payload, auth_secret(), true));
    setcookie(ADMIN_COOKIE_NAME, $payload . '.' . $sig, [
        'expires' => time() + $ttl,
        'path' => '/',
        'secure' => is_https_request(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

function clear_admin_cookie(): void {
    setcookie(ADMIN_COOKIE_NAME, '', [
        'expires' => time() - 3600,
        'path' => '/',
        'secure' => is_https_request(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

function is_admin_request(): bool {
    $secret = auth_secret();
    $token = $_COOKIE[ADMIN_COOKIE_NAME] ?? '';
    if ($secret === '' || !is_string($token) || $token === '') {
        return false;
    }
    $parts = explode('.', $token);
    if (count($parts) !== 2) {
        return false;
    }
    [$payload, $sig] = $parts;
    $expectedSig = b64url_encode(hash_hmac('sha256', $payload, $secret, true));
    if (!hash_equals($expectedSig, $sig)) {
        return false;
    }
    $raw = b64url_decode($payload);
    if ($raw === false) {
        return false;
    }
    $data = json_decode($raw, true);
    if (!is_array($data) || ($data['role'] ?? '') !== 'admin') {
        return false;
    }
    return time() < (int) ($data['exp'] ?? 0);
}

function get_pdo(): PDO {
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }
    if (!extension_loaded('pdo_mysql')) {
        throw new RuntimeException('เซิร์ฟเวอร์ PHP ยังไม่ได้เปิดใช้งาน extension pdo_mysql');
    }
    $cfg = app_config();
    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
        $cfg['db_host'],
        (int) $cfg['db_port'],
        $cfg['db_name']
    );
    $pdo = new PDO($dsn, (string) $cfg['db_user'], (string) $cfg['db_pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    $pdo->exec('
        CREATE TABLE IF NOT EXISTS `dashboard_daily` (
            `service_date` DATE NOT NULL,
            `total_count` INT NOT NULL DEFAULT 0,
            `rows_json` LONGTEXT NOT NULL,
            `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`service_date`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ');
    $pdo->exec('
        CREATE TABLE IF NOT EXISTS `dashboard_config` (
            `config_key` VARCHAR(64) NOT NULL,
            `value_json` LONGTEXT NOT NULL,
            `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`config_key`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ');
    $pdo->exec('
        CREATE TABLE IF NOT EXISTS `dashboard_uploads` (
            `id` INT NOT NULL AUTO_INCREMENT,
            `file_name` VARCHAR(255) NOT NULL,
            `file_size` BIGINT NOT NULL DEFAULT 0,
            `sheet_name` VARCHAR(255) DEFAULT NULL,
            `mode` VARCHAR(32) NOT NULL DEFAULT \'append\',
            `date_from` DATE DEFAULT NULL,
            `date_to` DATE DEFAULT NULL,
            `days_count` INT NOT NULL DEFAULT 0,
            `total_rows` INT NOT NULL DEFAULT 0,
            `used_rows` INT NOT NULL DEFAULT 0,
            `uploaded_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            INDEX `idx_uploads_name` (`file_name`),
            INDEX `idx_uploads_at` (`uploaded_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ');
    return $pdo;
}
