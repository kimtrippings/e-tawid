<?php
declare(strict_types=1);
$isHttps = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => $isHttps, 'httponly' => true, 'samesite' => 'Lax']);
session_start();
$passenger = $_SESSION['passenger'] ?? null;
$ticketCode = isset($_GET['ticket']) && is_string($_GET['ticket']) ? strtoupper(trim($_GET['ticket'])) : '';
if (!is_array($passenger) || empty($passenger['id']) || !preg_match('/^ETW-TKT-[A-F0-9]{24}$/', $ticketCode)) { http_response_code(404); exit; }
try {
    $db = require __DIR__ . '/config.php';
    $dsn = sprintf('mysql:host=%s;dbname=%s;charset=%s', $db['host'], $db['database'], $db['charset']);
    $pdo = new PDO($dsn, $db['username'], $db['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => false]);
    $query = $pdo->prepare('SELECT bp.verification_token FROM booking_passengers bp JOIN bookings b ON b.id = bp.booking_id WHERE bp.ticket_code = :ticket AND b.user_id = :user_id LIMIT 1');
    $query->execute([':ticket' => $ticketCode, ':user_id' => $passenger['id']]);
    $token = $query->fetchColumn();
    if (!is_string($token) || !preg_match('/^[a-f0-9]{32}$/', $token)) { http_response_code(404); exit; }
    require_once __DIR__ . '/vendor/php-qrcode/qrcode.php';
    $generator = new QRCode($token);
    $method = new ReflectionMethod(QRCode::class, 'qr_encode');
    $method->setAccessible(true);
    $result = $method->invoke($generator, $token, 1);
    $matrix = $result['b']; $size = count($matrix); $quiet = 4; $total = $size + $quiet * 2;
    $path = '';
    foreach ($matrix as $y => $row) foreach ($row as $x => $dark) if ($dark) $path .= 'M' . ($x + $quiet) . ' ' . ($y + $quiet) . 'h1v1h-1z';
    $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $total . ' ' . $total . '" shape-rendering="crispEdges"><rect width="100%" height="100%" fill="#fff"/><path d="' . $path . '" fill="#092f30"/></svg>';
    header('Content-Type: image/svg+xml; charset=UTF-8');
    header('Cache-Control: private, no-store, max-age=0');
    header('X-Content-Type-Options: nosniff');
    echo $svg;
} catch (Throwable $exception) {
    error_log('E-tawid QR generation failed: ' . $exception->getMessage());
    http_response_code(503);
}
