<?php
declare(strict_types=1);
$isHttps = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => $isHttps, 'httponly' => true, 'samesite' => 'Lax']);
session_start();
date_default_timezone_set('Asia/Manila');
require_once __DIR__ . '/port-turnover.php';
require_once __DIR__ . '/booking-expiration.php';
$_SESSION['booking_csrf'] ??= bin2hex(random_bytes(32));
$csrf = $_SESSION['booking_csrf'];
function e(string $value): string { return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function ticketPdo(): PDO {
    $db = require __DIR__ . '/config.php';
    $dsn = sprintf('mysql:host=%s;dbname=%s;charset=%s', $db['host'], $db['database'], $db['charset']);
    return new PDO($dsn, $db['username'], $db['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => false]);
}
$passenger = $_SESSION['passenger'] ?? null;
if (!is_array($passenger) || empty($passenger['id'])) { header('Location: account.php?mode=login', true, 303); exit; }
$code = isset($_GET['code']) && is_string($_GET['code']) ? strtoupper(trim($_GET['code'])) : '';
$ticket = null; $travelers = []; $anilaoOrigin = 'Anilao';
if (preg_match('/^ETW-[A-F0-9]{8}$/', $code)) {
    try {
        $pdo = ticketPdo();
        try {
            expirePastUnboardedBookings($pdo);
        } catch (Throwable $expirationError) {
            error_log('E-tawid ticket page automatic booking expiration failed: ' . $expirationError->getMessage());
        }
        try {
            $anilaoOrigin = etawidAnilaoOrigin($pdo);
        } catch (Throwable $exception) {
            error_log('E-tawid ticket port turnover setting could not be loaded; using Anilao: ' . $exception->getMessage());
        }
        try {
            $statement = $pdo->prepare('SELECT id, booking_code, route_code, trip_type, travel_date, departure_time, vessel_name, return_date, return_departure_time, return_vessel_name, passenger_count, lead_name, status FROM bookings WHERE booking_code = :code AND user_id = :user_id LIMIT 1');
            $statement->execute([':code' => $code, ':user_id' => $passenger['id']]);
            $ticket = $statement->fetch(PDO::FETCH_ASSOC) ?: null;
        } catch (PDOException $schemaException) {
            if ($schemaException->getCode() !== '42S22') throw $schemaException;
            // Older one-way bookings remain viewable if the round-trip migration is pending.
            $statement = $pdo->prepare('SELECT id, booking_code, route_code, travel_date, departure_time, vessel_name, passenger_count, lead_name, status FROM bookings WHERE booking_code = :code AND user_id = :user_id LIMIT 1');
            $statement->execute([':code' => $code, ':user_id' => $passenger['id']]);
            $ticket = $statement->fetch(PDO::FETCH_ASSOC) ?: null;
            if ($ticket) { $ticket['trip_type'] = 'one_way'; $ticket['return_date'] = null; $ticket['return_departure_time'] = null; $ticket['return_vessel_name'] = null; }
        }
        if ($ticket) {
            try {
                $statement = $pdo->prepare('SELECT passenger_name, classification, ticket_code, ticket_status FROM booking_passengers WHERE booking_id = :id ORDER BY id');
                $statement->execute([':id' => $ticket['id']]);
                $travelers = $statement->fetchAll(PDO::FETCH_ASSOC);
            } catch (PDOException $schemaException) {
                if (!in_array($schemaException->getCode(), ['42S02', '42S22'], true)) throw $schemaException;
                error_log('E-tawid passenger ticket table is missing; showing booking details without individual QR passes.');
                $travelers = [];
            }
        } else { http_response_code(404); }
    } catch (Throwable $exception) { error_log('E-tawid ticket lookup failed: ' . $exception->getMessage()); http_response_code(503); }
} else { http_response_code(404); }
$routes = ['anilao-tingloy' => ['from' => $anilaoOrigin, 'to' => 'Tingloy'], 'tingloy-anilao' => ['from' => 'Tingloy', 'to' => $anilaoOrigin]];
$classLabels = [
    'regular' => 'Regular',
    'student' => 'Student',
    'senior_citizen' => 'Senior Citizen',
    'children' => 'Children',
];
$statusLabels = ['pending' => 'Pending port staff confirmation', 'verified' => 'Confirmed', 'on_board' => 'On board', 'cancelled' => 'Cancelled', 'expired' => 'Expired — not boarded before departure'];
if ($ticket) { $ticket['from'] = $routes[$ticket['route_code']]['from']; $ticket['to'] = $routes[$ticket['route_code']]['to']; $ticket['vessel_name'] = $ticket['vessel_name'] ?: 'Not assigned'; }
?>
<?php require __DIR__ . '/views/ticket.php';
