<?php
declare(strict_types=1);
$isHttps = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => $isHttps, 'httponly' => true, 'samesite' => 'Lax']);
session_start();
date_default_timezone_set('Asia/Manila');
require_once __DIR__ . '/port-turnover.php';
require_once __DIR__ . '/booking-expiration.php';
function e(string $value): string { return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function bookingPdo(): PDO {
    $db = require __DIR__ . '/config.php';
    $dsn = sprintf('mysql:host=%s;dbname=%s;charset=%s', $db['host'], $db['database'], $db['charset']);
    return new PDO($dsn, $db['username'], $db['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => false]);
}
$passenger = $_SESSION['passenger'] ?? null;
if (!is_array($passenger) || empty($passenger['id'])) {
    header('Location: account.php?mode=login&return_to=manage-bookings.php', true, 303);
    exit;
}
$_SESSION['booking_csrf'] ??= bin2hex(random_bytes(32));
$csrf = $_SESSION['booking_csrf'];
$routes = [
    'anilao-tingloy' => ['from' => 'Anilao', 'to' => 'Tingloy'],
    'tingloy-anilao' => ['from' => 'Tingloy', 'to' => 'Anilao'],
];
try { $anilaoOrigin = etawidAnilaoOrigin(bookingPdo()); } catch (Throwable $exception) { $anilaoOrigin = 'Anilao'; }
$routes['anilao-tingloy']['from'] = $anilaoOrigin;
$routes['tingloy-anilao']['to'] = $anilaoOrigin;
$bookingLoadError = '';
$myBookings = [];
try {
    $pdo = bookingPdo();
    try {
        expirePastUnboardedBookings($pdo);
    } catch (Throwable $expirationError) {
        error_log('E-tawid passenger booking expiration failed: ' . $expirationError->getMessage());
    }
    $statement = $pdo->prepare('SELECT id, booking_code, route_code, trip_type, travel_date, departure_time, vessel_name, return_date, return_departure_time, return_vessel_name, passenger_count, status, created_at FROM bookings WHERE user_id = :user_id ORDER BY created_at DESC, id DESC');
    $statement->execute([':user_id' => $passenger['id']]);
    $myBookings = $statement->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $exception) {
    error_log('E-tawid passenger booking history failed: ' . $exception->getMessage());
    $bookingLoadError = 'Your booking history is temporarily unavailable.';
}
?>
<?php require __DIR__ . '/views/manage-bookings.php';
