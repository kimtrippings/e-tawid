<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Manila');

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$db = require __DIR__ . '/config.php';
$pdo = new PDO(
    "mysql:host={$db['host']};dbname={$db['database']};charset={$db['charset']}",
    $db['username'],
    $db['password'],
    [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]
);
require_once __DIR__ . '/booking-expiration.php';
$expiredCount = expirePastUnboardedBookings($pdo);
echo 'Expiration run complete. Expired ' . $expiredCount . ' booking(s).' . PHP_EOL;
