<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Manila');
header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, max-age=0');
header('X-Content-Type-Options: nosniff');

$route = isset($_GET['route']) && is_string($_GET['route']) ? $_GET['route'] : '';
$date = isset($_GET['date']) && is_string($_GET['date']) ? $_GET['date'] : '';
$departure = isset($_GET['departure']) && is_string($_GET['departure']) ? $_GET['departure'] : '';
$vessel = isset($_GET['vessel']) && is_string($_GET['vessel']) ? $_GET['vessel'] : '';
$requested = filter_var($_GET['passengers'] ?? '1', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 6]]);
$dateObject = DateTimeImmutable::createFromFormat('!Y-m-d', $date);

if (!in_array($route, ['anilao-tingloy', 'tingloy-anilao'], true) || $vessel === '' || !$dateObject || $dateObject->format('Y-m-d') !== $date || $requested === false) {
    http_response_code(400);
    echo json_encode(['error' => 'Choose a valid trip.']);
    exit;
}

$departureTimestamp = strtotime($date . ' ' . $departure);
if ($departureTimestamp === false) {
    http_response_code(400);
    echo json_encode(['error' => 'Choose a valid departure time.']);
    exit;
}
if ($departureTimestamp <= time()) {
    echo json_encode([
        'capacity' => 0,
        'availableSeats' => 0,
        'requested' => $requested,
        'canBook' => false,
        'full' => true,
        'message' => 'This departure has already passed. Choose a later sailing or try tomorrow.',
        'departed' => true,
    ], JSON_THROW_ON_ERROR);
    exit;
}

try {
    $db = require __DIR__ . '/config.php';
    $pdo = new PDO(
        sprintf('mysql:host=%s;dbname=%s;charset=%s', $db['host'], $db['database'], $db['charset']),
        $db['username'],
        $db['password'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => false]
    );
    $disruptionQuery = $pdo->prepare('SELECT reason FROM service_disruptions WHERE travel_date = ? AND is_active = 1 LIMIT 1');
    $disruptionQuery->execute([$date]);
    $disruptionReason = $disruptionQuery->fetchColumn();
    if ($disruptionReason !== false) {
        echo json_encode([
            'capacity' => 0,
            'availableSeats' => 0,
            'requested' => $requested,
            'canBook' => false,
            'full' => false,
            'closed' => true,
            'disruption' => true,
            'message' => 'Bookings for this date are suspended: ' . (string) $disruptionReason,
        ], JSON_THROW_ON_ERROR);
        exit;
    }
    $vesselQuery = $pdo->prepare(
        'SELECT seat_capacity
         FROM vessels
         WHERE vessel_name = :vessel AND is_active = 1
         LIMIT 1'
    );
    $vesselQuery->execute([':vessel' => $vessel]);
    $vesselCapacity = $vesselQuery->fetchColumn();
    if ($vesselCapacity === false) {
        http_response_code(400);
        echo json_encode(['error' => 'Choose an available vessel.']);
        exit;
    }

    $scheduleQuery = $pdo->prepare(
        'SELECT vessel_name
         FROM route_schedules
         WHERE route_code = :route AND departure_time = :departure
         LIMIT 1'
    );
    $scheduleQuery->execute([':route' => $route, ':departure' => $departure]);
    $scheduledVessel = $scheduleQuery->fetchColumn();
    if (!$scheduledVessel) {
        http_response_code(400);
        echo json_encode(['error' => 'Choose a valid trip.']);
        exit;
    }
    if (!hash_equals((string) $scheduledVessel, $vessel)) {
        http_response_code(400);
        echo json_encode(['error' => 'This departure is assigned to a different vessel.']);
        exit;
    }

    $query = $pdo->prepare('SELECT seat_capacity, seats_available FROM trip_inventory WHERE route_code = :route AND travel_date = :travel_date AND departure_time = :departure AND vessel_name = :vessel LIMIT 1');
    $query->execute([':route' => $route, ':travel_date' => $date, ':departure' => $departure, ':vessel' => $vessel]);
    $inventory = $query->fetch(PDO::FETCH_ASSOC);
    $capacity = $inventory ? (int)$inventory['seat_capacity'] : (int) $vesselCapacity;
    $available = $inventory ? max(0, min($capacity, (int)$inventory['seats_available'])) : $capacity;
    $canBook = $available >= $requested;
    $message = $available === 0
        ? 'This vessel is fully booked for this sailing. Please choose another day.'
        : ($canBook ? '' : 'Only ' . $available . ' seat(s) remain. Choose fewer passengers or another day.');

    echo json_encode([
        'capacity' => $capacity,
        'availableSeats' => $available,
        'requested' => $requested,
        'canBook' => $canBook,
        'full' => $available === 0,
        'closed' => false,
        'message' => $message,
    ], JSON_THROW_ON_ERROR);
} catch (Throwable $exception) {
    error_log('E-tawid seat availability lookup failed: ' . $exception->getMessage());
    http_response_code(503);
    echo json_encode(['error' => 'Seat availability is temporarily unavailable.']);
}
