<?php
require_once __DIR__ . '/db.php';

try {
    $pdo = get_pdo();
    $row = $pdo->query('SELECT COUNT(*) AS days FROM dashboard_daily')->fetch();
    send_json(200, [
        'ok' => true,
        'php' => PHP_VERSION,
        'db' => 'connected',
        'days' => (int) ($row['days'] ?? 0),
    ]);
} catch (Throwable $e) {
    send_json(503, [
        'ok' => false,
        'php' => PHP_VERSION,
        'error' => $e->getMessage(),
    ]);
}
