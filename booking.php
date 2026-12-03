<?php
declare(strict_types=1);
$isHttps = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => $isHttps, 'httponly' => true, 'samesite' => 'Lax']);
session_start();
date_default_timezone_set('Asia/Manila');
require_once __DIR__ . '/port-turnover.php';
function e(string $value): string { return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
$routes = [
    'anilao-tingloy' => ['from' => 'Anilao', 'to' => 'Tingloy', 'times' => ['7:00 AM', '9:00 AM', '11:00 AM', '1:00 PM', '3:00 PM', '5:00 PM']],
    'tingloy-anilao' => ['from' => 'Tingloy', 'to' => 'Anilao', 'times' => ['6:00 AM', '8:00 AM', '10:00 AM', '12:00 PM', '1:30 PM', '4:00 PM']],
];
$routeCode = isset($_GET['route']) && is_string($_GET['route']) ? $_GET['route'] : '';
if (!isset($routes[$routeCode])) { http_response_code(400); exit('Choose a valid E-tawid route from the landing page.'); }
$today = (new DateTimeImmutable('today'))->format('Y-m-d');
$_SESSION['booking_csrf'] ??= bin2hex(random_bytes(32));
$csrf = $_SESSION['booking_csrf'];
$passenger = $_SESSION['passenger'] ?? null;
if (!is_array($passenger) || empty($passenger['id'])) $passenger = null;
if (!$passenger) {
    header('Location: index.php?account_required=1&route=' . rawurlencode($routeCode), true, 303);
    exit;
}
$vesselCapacities = ['Vigan' => 148, 'Quezon' => 144];
$vesselsByRoute = array_fill_keys(array_keys($routes), []);
$vesselsBySchedule = array_fill_keys(array_keys($routes), []);
try {
    $db = require __DIR__ . '/config.php';
    $pdo = new PDO(sprintf('mysql:host=%s;dbname=%s;charset=%s', $db['host'], $db['database'], $db['charset']), $db['username'], $db['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => false]);
    $vessels = $pdo->query('SELECT vessel_name, seat_capacity FROM vessels WHERE is_active = 1 ORDER BY vessel_name')->fetchAll(PDO::FETCH_ASSOC);
    if ($vessels) $vesselCapacities = array_column($vessels, 'seat_capacity', 'vessel_name');
    $scheduleRows = $pdo->query('SELECT route_code, departure_time, vessel_name FROM route_schedules ORDER BY STR_TO_DATE(departure_time, "%l:%i %p")')->fetchAll(PDO::FETCH_ASSOC);
    foreach ($routes as $code => $_) $routes[$code]['times'] = [];
    foreach ($scheduleRows as $row) {
        if (!isset($routes[$row['route_code']])) continue;
        $routes[$row['route_code']]['times'][] = $row['departure_time'];
        $vesselsBySchedule[$row['route_code']][$row['departure_time']] = (string) $row['vessel_name'];
        if (!in_array((string) $row['vessel_name'], $vesselsByRoute[$row['route_code']], true)) $vesselsByRoute[$row['route_code']][] = (string) $row['vessel_name'];
    }
    $origin = etawidAnilaoOrigin($pdo);
} catch (Throwable $exception) {
    error_log('E-tawid booking page options failed: ' . $exception->getMessage());
    $origin = 'Anilao';
}
$routes['anilao-tingloy']['from'] = $origin;
$routes['tingloy-anilao']['to'] = $origin;
$returnRouteCode = $routeCode === 'anilao-tingloy' ? 'tingloy-anilao' : 'anilao-tingloy';
$values = [
    'route' => $routeCode, 'trip_type' => 'one_way', 'travel_date' => $today, 'passengers' => '1',
    'return_date' => (new DateTimeImmutable('tomorrow'))->format('Y-m-d'),
    'return_departure' => $routes[$returnRouteCode]['times'][0] ?? '',
    'return_vessel' => $vesselsBySchedule[$returnRouteCode][$routes[$returnRouteCode]['times'][0] ?? ''] ?? ($vesselsByRoute[$returnRouteCode][0] ?? ''),
    'departure' => $routes[$routeCode]['times'][0] ?? '', 'vessel' => $vesselsBySchedule[$routeCode][$routes[$routeCode]['times'][0] ?? ''] ?? ($vesselsByRoute[$routeCode][0] ?? ''),
    'full_name' => $passenger['name'] ?? '', 'phone' => $passenger['phone'] ?? '', 'email' => $passenger['email'] ?? '',
];
$initialRoute = $routeCode;
$formErrors = $_SESSION['booking_form_errors'] ?? [];
$errors = is_array($formErrors) ? $formErrors : [];
$formValues = $_SESSION['booking_form_values'] ?? [];
$travelerNames = $_SESSION['booking_form_names'] ?? [$passenger['name'] ?? ''];
$travelerAges = $_SESSION['booking_form_ages'] ?? [''];
unset($_SESSION['booking_form_errors'], $_SESSION['booking_form_values'], $_SESSION['booking_form_names'], $_SESSION['booking_form_ages']);
if (is_array($formValues) && ($formValues['route'] ?? '') === $routeCode) $values = array_merge($values, $formValues);
$values['route'] = $routeCode;
?>
<?php require __DIR__ . '/views/booking.php';
