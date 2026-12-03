<?php
declare(strict_types=1);

$isHttps = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => $isHttps, 'httponly' => true, 'samesite' => 'Lax']);
session_start();
date_default_timezone_set('Asia/Manila');
require_once __DIR__ . '/port-turnover.php';
require_once __DIR__ . '/booking-expiration.php';

$routes = [
        'anilao-tingloy' => ['from' => 'Anilao', 'to' => 'Tingloy', 'times' => ['7:00 AM', '9:00 AM', '11:00 AM', '1:00 PM', '3:00 PM', '5:00 PM']],
    'tingloy-anilao' => ['from' => 'Tingloy', 'to' => 'Anilao', 'times' => ['6:00 AM', '8:00 AM', '10:00 AM', '12:00 PM', '1:30 PM', '4:00 PM']],
];
$vesselsByRoute = [
    'anilao-tingloy' => ['Vigan', 'Quezon'],
    'tingloy-anilao' => ['Vigan', 'Quezon'],
];
$vesselCapacities = ['Vigan' => 148, 'Quezon' => 144];
$anilaoOrigin = 'Anilao';
$today = (new DateTimeImmutable('today'))->format('Y-m-d');
$_SESSION['booking_csrf'] ??= bin2hex(random_bytes(32));
$csrf = $_SESSION['booking_csrf'];
$errors = [];
$saved = $_SESSION['booking_flash'] ?? null;
unset($_SESSION['booking_flash']);
$passenger = $_SESSION['passenger'] ?? null;
if (!is_array($passenger) || empty($passenger['id'])) $passenger = null;
$requestedBookingRoute = isset($_GET['route']) && is_string($_GET['route']) && isset($routes[$_GET['route']]) ? $_GET['route'] : 'anilao-tingloy';
$landingAuthError = $_SESSION['landing_auth_error'] ?? '';
$landingAuthEmail = $_SESSION['landing_auth_email'] ?? '';
unset($_SESSION['landing_auth_error'], $_SESSION['landing_auth_email']);
$landingReturnCandidate = isset($_GET['return_to']) && is_string($_GET['return_to']) ? $_GET['return_to'] : '';
$landingReturnTo = preg_match('/^(?:booking\.php\?route=(?:anilao-tingloy|tingloy-anilao)|manage-bookings\.php)$/', $landingReturnCandidate) ? $landingReturnCandidate : ((isset($_GET['account_required']) && $_GET['account_required'] === '1') ? 'booking.php?route=' . $requestedBookingRoute : 'index.php');
$landingAuthOpen = !$passenger && (isset($_GET['account_required']) && $_GET['account_required'] === '1' || isset($_GET['show_login']) && $_GET['show_login'] === '1' || $landingAuthError !== '');
$travelerNames = [$passenger['name'] ?? ''];
$travelerClasses = [];
$travelerAges = [''];
$values = [
    'route' => 'anilao-tingloy', 'trip_type' => 'one_way', 'travel_date' => $today, 'passengers' => '1',
    'return_date' => (new DateTimeImmutable('tomorrow'))->format('Y-m-d'), 'return_departure' => $routes['tingloy-anilao']['times'][0], 'return_vessel' => $vesselsByRoute['tingloy-anilao'][0],
    'departure' => $routes['anilao-tingloy']['times'][0],
    'vessel' => $vesselsByRoute['anilao-tingloy'][0],
    'full_name' => $passenger['name'] ?? '', 'phone' => $passenger['phone'] ?? '', 'email' => $passenger['email'] ?? '',
];

function e(string $value): string { return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function bookingPdo(): PDO {
    $db = require __DIR__ . '/config.php';
    $dsn = sprintf('mysql:host=%s;dbname=%s;charset=%s', $db['host'], $db['database'], $db['charset']);
    return new PDO($dsn, $db['username'], $db['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => false]);
}

try {
    expirePastUnboardedBookings(bookingPdo());
} catch (Throwable $exception) {
    error_log('E-tawid landing page automatic booking expiration failed: ' . $exception->getMessage());
}

try {
    $vesselStatement = bookingPdo()->query(
        'SELECT vessel_name, seat_capacity
         FROM vessels
         WHERE is_active = 1
         ORDER BY vessel_name'
    );
    $configuredVessels = [];
    foreach ($vesselStatement->fetchAll(PDO::FETCH_ASSOC) as $vesselRow) {
        $configuredVessels[$vesselRow['vessel_name']] = (int) $vesselRow['seat_capacity'];
    }
    $vesselCapacities = $configuredVessels;
    $vesselsByRoute = array_fill_keys(array_keys($routes), array_keys($vesselCapacities));
    $values['vessel'] = $vesselsByRoute['anilao-tingloy'][0] ?? '';
    $values['return_vessel'] = $vesselsByRoute['tingloy-anilao'][0] ?? '';
} catch (Throwable $exception) {
    error_log('E-tawid vessel loading failed; using legacy vessel defaults: ' . $exception->getMessage());
}

try {
    $scheduleStatement = bookingPdo()->query(
        'SELECT route_code, departure_time
         FROM route_schedules
         ORDER BY STR_TO_DATE(departure_time, "%l:%i %p")'
    );
    $configuredSchedules = array_fill_keys(array_keys($routes), []);

    foreach ($scheduleStatement->fetchAll(PDO::FETCH_ASSOC) as $schedule) {
        if (isset($routes[$schedule['route_code']])) {
            $configuredSchedules[$schedule['route_code']][] = $schedule['departure_time'];
        }
    }

    foreach ($configuredSchedules as $routeCode => $times) {
        $routes[$routeCode]['times'] = $times;
    }
} catch (Throwable $exception) {
    error_log('E-tawid schedule loading failed: ' . $exception->getMessage());
}

try {
    $anilaoOrigin = etawidAnilaoOrigin(bookingPdo());
} catch (Throwable $exception) {
    error_log('E-tawid port turnover setting could not be loaded; using Anilao: ' . $exception->getMessage());
}
$routes['anilao-tingloy']['from'] = $anilaoOrigin;
$routes['tingloy-anilao']['to'] = $anilaoOrigin;

$landingDisruptions = [];
try {
    $announcementPdo = bookingPdo();
    $announcementQuery = $announcementPdo->query(
        'SELECT id, travel_date, reason, updated_at
         FROM service_disruptions
         WHERE is_active = 1 AND travel_date >= CURDATE()
         ORDER BY travel_date ASC, id ASC
         LIMIT 5'
    );
    $landingDisruptions = $announcementQuery->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $exception) {
    error_log('E-tawid landing sailing announcements could not be loaded: ' . $exception->getMessage());
}

function reserveTripSeats(PDO $pdo, string $route, string $date, string $departure, string $vessel, int $seats, array $capacities): void {
    $schedule = $pdo->prepare('SELECT vessel_name FROM route_schedules WHERE route_code = ? AND departure_time = ? LIMIT 1 FOR UPDATE');
    $schedule->execute([$route, $departure]);
    $assignedVessel = $schedule->fetchColumn();
    if (!$assignedVessel || !hash_equals((string) $assignedVessel, $vessel)) {
        throw new DomainException('This departure is assigned to a different vessel. Refresh the booking page and try again.');
    }
    $capacity = $capacities[$vessel] ?? 0;
    $insert = $pdo->prepare('INSERT INTO trip_inventory (route_code, travel_date, departure_time, vessel_name, seat_capacity, seats_available) VALUES (:route, :travel_date, :departure, :vessel, :capacity, :available) ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id)');
    $insert->execute([':route' => $route, ':travel_date' => $date, ':departure' => $departure, ':vessel' => $vessel, ':capacity' => $capacity, ':available' => $capacity]);
    $query = $pdo->prepare('SELECT id, seats_available FROM trip_inventory WHERE route_code = :route AND travel_date = :travel_date AND departure_time = :departure AND vessel_name = :vessel FOR UPDATE');
    $query->execute([':route' => $route, ':travel_date' => $date, ':departure' => $departure, ':vessel' => $vessel]);
    $inventory = $query->fetch(PDO::FETCH_ASSOC);
    $remaining = max(0, (int)($inventory['seats_available'] ?? 0));
    if (!$inventory || $remaining < $seats) throw new DomainException($remaining === 0 ? 'This vessel is fully booked for that trip. Please try another date.' : 'Only ' . $remaining . ' seat(s) remain on this trip. Choose fewer passengers or another date.');
    $reserve = $pdo->prepare('UPDATE trip_inventory SET seats_available = seats_available - :seat_count WHERE id = :id AND seats_available >= :min_count');
    $reserve->execute([':seat_count' => $seats, ':id' => $inventory['id'], ':min_count' => $seats]);
    if ($reserve->rowCount() !== 1) throw new DomainException('Seats changed while you were booking. Refresh availability and try again.');
}
function releaseTripSeats(PDO $pdo, string $route, string $date, string $departure, string $vessel, int $seats): void {
    $query = $pdo->prepare('SELECT id FROM trip_inventory WHERE route_code = :route AND travel_date = :travel_date AND departure_time = :departure AND vessel_name = :vessel FOR UPDATE');
    $query->execute([':route' => $route, ':travel_date' => $date, ':departure' => $departure, ':vessel' => $vessel]);
    $inventoryId = $query->fetchColumn();
    if (!$inventoryId) throw new RuntimeException('Trip inventory row is missing; apply the seat inventory migration.');
    $restore = $pdo->prepare('UPDATE trip_inventory SET seats_available = LEAST(seat_capacity, seats_available + :count) WHERE id = :id');
    $restore->execute([':count' => $seats, ':id' => $inventoryId]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$passenger) $errors[] = 'Sign in or create a passenger account before booking.';
    foreach ($values as $key => $default) {
        if (isset($_POST[$key]) && is_string($_POST[$key])) $values[$key] = trim($_POST[$key]);
    }
    $submittedCsrf = $_POST['csrf_token'] ?? '';
    if (!is_string($submittedCsrf) || !hash_equals($csrf, $submittedCsrf)) $errors[] = 'Your session expired. Refresh this page and try again.';

    $rawNames = $_POST['traveler_names'] ?? [];
    $rawAges = $_POST['traveler_ages'] ?? [];
    $travelerNames = is_array($rawNames) ? array_map(static fn($v) => is_string($v) ? trim($v) : '', $rawNames) : [];
    $travelerAges = is_array($rawAges) ? array_map(static fn($v) => is_string($v) ? trim($v) : '', $rawAges) : [];
    if (!isset($routes[$values['route']])) $errors[] = 'Choose one of the available routes.';
    if (!in_array($values['trip_type'], ['one_way', 'round_trip'], true)) $errors[] = 'Choose one-way or round-trip travel.';
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $values['travel_date'])) {
        $errors[] = 'Choose a valid travel date.';
    } else {
        $travelDate = DateTimeImmutable::createFromFormat('!Y-m-d', $values['travel_date']);
        if (!$travelDate || $travelDate->format('Y-m-d') !== $values['travel_date'] || $values['travel_date'] < $today) $errors[] = 'Travel date must be today or a future date.';
    }
    $passengers = filter_var($values['passengers'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 6]]);
    if ($passengers === false) $errors[] = 'Choose between 1 and 6 passengers.';
    if (isset($routes[$values['route']]) && !in_array($values['departure'], $routes[$values['route']]['times'], true)) $errors[] = 'Choose an available departure time.';
    if (isset($vesselsByRoute[$values['route']]) && !in_array($values['vessel'], $vesselsByRoute[$values['route']], true)) $errors[] = 'Choose an available vessel.';
    if (isset($routes[$values['route']]) && in_array($values['departure'], $routes[$values['route']]['times'], true)) {
        $outboundTimestamp = strtotime($values['travel_date'] . ' ' . $values['departure']);
        if ($outboundTimestamp === false || $outboundTimestamp <= time()) $errors[] = 'That sailing has already departed. Choose a later departure or try tomorrow.';
    }
    $returnRouteCode = $values['route'] === 'anilao-tingloy' ? 'tingloy-anilao' : 'anilao-tingloy';
    if ($values['trip_type'] === 'round_trip') {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $values['return_date'])) {
            $errors[] = 'Choose a valid return date.';
        } else {
            $returnDateObject = DateTimeImmutable::createFromFormat('!Y-m-d', $values['return_date']);
            if (!$returnDateObject || $returnDateObject->format('Y-m-d') !== $values['return_date'] || $values['return_date'] < $values['travel_date']) $errors[] = 'Return date must be on or after your outbound travel date.';
            elseif ($values['return_date'] === $values['travel_date'] && strtotime($values['return_date'] . ' ' . $values['return_departure']) <= strtotime($values['travel_date'] . ' ' . $values['departure'])) $errors[] = 'For a same-day round trip, choose a return departure after the outbound departure.';
            elseif (strtotime($values['return_date'] . ' ' . $values['return_departure']) <= time()) $errors[] = 'That return sailing has already departed. Choose a later return time or another date.';
        }
        if (!in_array($values['return_departure'], $routes[$returnRouteCode]['times'], true)) $errors[] = 'Choose an available return departure.';
        if (!in_array($values['return_vessel'], $vesselsByRoute[$returnRouteCode], true)) $errors[] = 'Choose an available return vessel.';
    }
    if ($values['full_name'] === '' || mb_strlen($values['full_name']) > 100) $errors[] = 'Enter the lead passenger’s name (up to 100 characters).';
    if ($passengers !== false) {
        if (count($travelerNames) !== $passengers) {
            $errors[] = 'Enter a name for every passenger.';
        } elseif (count($travelerAges) !== $passengers) {
            $errors[] = 'The age field did not load correctly. Refresh the booking page and enter an age for every passenger.';
        }
        else {
            $travelerNames[0] = $values['full_name'];
            foreach ($travelerNames as $i => $name) {
                if ($name === '' || mb_strlen($name) > 100) $errors[] = 'Enter a name of up to 100 characters for passenger ' . ($i + 1) . '.';
                $age = filter_var($travelerAges[$i], FILTER_VALIDATE_INT, ['options' => ['min_range' => 2, 'max_range' => 120]]);
                if ($age === false) {
                    $errors[] = 'Enter an age from 2 to 120 for passenger ' . ($i + 1) . '.';
                    $travelerClasses[$i] = '';
                }
                else {
                    $travelerAges[$i] = (string) $age;
                    $travelerClasses[$i] = $age <= 7
                        ? 'children'
                        : ($age <= 21 ? 'student' : ($age <= 59 ? 'regular' : 'senior_citizen'));
                }
            }
        }
    }
    if (!preg_match('/^[+0-9() .-]{7,30}$/', $values['phone']) || strlen(preg_replace('/\D+/', '', $values['phone'])) < 7) $errors[] = 'Enter a valid mobile number.';
    if ($values['email'] !== '' && (strlen($values['email']) > 254 || filter_var($values['email'], FILTER_VALIDATE_EMAIL) === false)) $errors[] = 'Enter a valid email address or leave it blank.';
    if (!$errors && $passenger) {
        try {
            $pdo = bookingPdo();
            $bookingCode = 'ETW-' . strtoupper(bin2hex(random_bytes(4)));
            $pdo->beginTransaction();
            $guard = $pdo->query('SELECT id FROM service_disruption_guard WHERE id = 1 FOR UPDATE')->fetchColumn();
            if ($guard === false) {
                throw new RuntimeException('Service disruption controls are unavailable. Ask an administrator to apply db/service-disruptions.sql.');
            }
            $disruptedDates = [$values['travel_date']];
            if ($values['trip_type'] === 'round_trip') {
                $disruptedDates[] = $values['return_date'];
            }
            $checkDisruption = $pdo->prepare('SELECT reason FROM service_disruptions WHERE travel_date = ? AND is_active = 1 LIMIT 1');
            foreach (array_unique($disruptedDates) as $disruptedDate) {
                $checkDisruption->execute([$disruptedDate]);
                $disruptionReason = $checkDisruption->fetchColumn();
                if ($disruptionReason !== false) {
                    throw new DomainException('Sailings on ' . $disruptedDate . ' are postponed. Reason: ' . $disruptionReason . ' Please choose another date.');
                }
            }
            reserveTripSeats($pdo, $values['route'], $values['travel_date'], $values['departure'], $values['vessel'], (int)$passengers, $vesselCapacities);
            if ($values['trip_type'] === 'round_trip') {
                reserveTripSeats($pdo, $returnRouteCode, $values['return_date'], $values['return_departure'], $values['return_vessel'], (int)$passengers, $vesselCapacities);
            }
            $statement = $pdo->prepare('INSERT INTO bookings (user_id, booking_code, route_code, trip_type, travel_date, departure_time, vessel_name, return_date, return_departure_time, return_vessel_name, passenger_count, lead_name, phone, email) VALUES (:user_id, :code, :route, :trip_type, :travel_date, :departure, :vessel, :return_date, :return_departure, :return_vessel, :passengers, :name, :phone, :email)');
            $statement->execute([
                ':user_id' => $passenger['id'], ':code' => $bookingCode, ':route' => $values['route'], ':trip_type' => $values['trip_type'], ':travel_date' => $values['travel_date'],
                ':departure' => $values['departure'], ':vessel' => $values['vessel'], ':return_date' => $values['trip_type'] === 'round_trip' ? $values['return_date'] : null, ':return_departure' => $values['trip_type'] === 'round_trip' ? $values['return_departure'] : null, ':return_vessel' => $values['trip_type'] === 'round_trip' ? $values['return_vessel'] : null, ':passengers' => $passengers, ':name' => $values['full_name'],
                ':phone' => $values['phone'], ':email' => $values['email'] !== '' ? $values['email'] : null,
            ]);
            $bookingId = (int)$pdo->lastInsertId();
            $passengerStatement = $pdo->prepare('INSERT INTO booking_passengers (booking_id, passenger_name, classification, age, ticket_code, verification_token) VALUES (:booking_id, :name, :classification, :age, :ticket_code, :token)');
            foreach ($travelerNames as $i => $travelerName) {
                $passengerStatement->execute([':booking_id' => $bookingId, ':name' => $travelerName, ':classification' => $travelerClasses[$i], ':age' => (int) $travelerAges[$i], ':ticket_code' => 'ETW-TKT-' . strtoupper(bin2hex(random_bytes(12))), ':token' => bin2hex(random_bytes(16))]);
            }
            $pdo->commit();
            $_SESSION['booking_flash'] = ['code' => $bookingCode, 'name' => $values['full_name'], 'route' => $routes[$values['route']]['from'] . ' → ' . $routes[$values['route']]['to'], 'date' => $values['travel_date'], 'departure' => $values['departure'], 'vessel' => $values['vessel'], 'passengers' => (string)$passengers, 'trip_type' => $values['trip_type'], 'return_date' => $values['trip_type'] === 'round_trip' ? $values['return_date'] : null, 'return_departure' => $values['return_departure'], 'return_vessel' => $values['return_vessel']];
            $_SESSION['booking_csrf'] = bin2hex(random_bytes(32));
            header('Location: index.php?booked=1', true, 303);
            exit;
        } catch (Throwable $exception) {
            if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
            error_log('E-tawid booking save failed: ' . $exception->getMessage());
            $errors[] = $exception instanceof DomainException ? $exception->getMessage() : 'We couldn’t save your booking just now. Please check that the E-tawid database is set up, then try again.';
        }
    }
}


if ($_SERVER['REQUEST_METHOD'] === 'POST' && $errors) {
    $_SESSION['booking_form_errors'] = $errors;
    $_SESSION['booking_form_values'] = $values;
    $_SESSION['booking_form_names'] = $travelerNames;
    $_SESSION['booking_form_ages'] = $travelerAges;
    $selectedRoute = isset($routes[$values['route']]) ? $values['route'] : 'anilao-tingloy';
    header('Location: booking.php?route=' . rawurlencode($selectedRoute), true, 303);
    exit;
}

$initialRoute = isset($routes[$values['route']]) ? $values['route'] : 'anilao-tingloy';
$videoPath = is_file(__DIR__ . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'tuts.mp4')
    ? 'assets/tuts.mp4'
    : 'tuts.mp4';
$videoExists = is_file(__DIR__ . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $videoPath));
$bookingPanelOpen = (bool) ($saved || $errors);
?>
<?php require __DIR__ . '/views/index.html';
