<?php
session_start();
date_default_timezone_set('Asia/Manila');

$db = require __DIR__ . '/config.php';
require_once __DIR__ . '/port-turnover.php';
require_once __DIR__ . '/booking-email.php';
require_once __DIR__ . '/booking-expiration.php';

$pdo = new PDO(
    "mysql:host={$db['host']};dbname={$db['database']};charset={$db['charset']}",
    $db['username'],
    $db['password'],
    [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]
);
try {
    expirePastUnboardedBookings($pdo);
} catch (Throwable $exception) {
    error_log('E-tawid port staff automatic booking expiration failed: ' . $exception->getMessage());
}
$anilaoOrigin = 'Anilao';
try {
    $anilaoOrigin = etawidAnilaoOrigin($pdo);
} catch (Throwable $exception) {
    error_log('E-tawid port staff turnover setting could not be loaded; using Anilao: ' . $exception->getMessage());
}

$_SESSION['staff_csrf'] ??= bin2hex(random_bytes(32));
$csrf = $_SESSION['staff_csrf'];
$error = '';
$verificationError = '';
$verificationNotice = $_SESSION['verification_notice'] ?? null;
unset($_SESSION['verification_notice']);

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function h(mixed $value): string
{
    return e($value);
}

function vesselOf(array $booking): string
{
    foreach (['vessel', 'vessel_name', 'vessel_code'] as $key) {
        if (!empty($booking[$key])) {
            return (string) $booking[$key];
        }
    }

    return '';
}

function sailingSeatStats(PDO $pdo, string $route, string $date): array
{
    $stmt = $pdo->prepare(
        "SELECT departure_time, vessel_name, COUNT(*) AS booking_count,
                SUM(passenger_count) AS seats_booked
         FROM (
             SELECT route_code, travel_date, departure_time, vessel_name, passenger_count
             FROM bookings
             WHERE status NOT IN ('cancelled', 'expired')
             UNION ALL
             SELECT
                 CASE route_code
                     WHEN 'anilao-tingloy' THEN 'tingloy-anilao'
                     ELSE 'anilao-tingloy'
                 END AS route_code,
                 return_date AS travel_date,
                 return_departure_time AS departure_time,
                 return_vessel_name AS vessel_name,
                 passenger_count
             FROM bookings
             WHERE status NOT IN ('cancelled', 'expired') AND trip_type = 'round_trip'
         ) AS trip_legs
         WHERE route_code = ? AND travel_date = ?
         GROUP BY departure_time, vessel_name"
    );
    $stmt->execute([$route, $date]);

    $stats = [];
    foreach ($stmt->fetchAll() as $row) {
        $stats[$row['departure_time'] . '|' . strtolower($row['vessel_name'])] = [
            'booking_count' => (int) $row['booking_count'],
            'seats_booked' => (int) $row['seats_booked'],
        ];
    }

    return $stats;
}

$isStaffSignedIn = !empty($_SESSION['port_staff']);
$staffPage = basename((string) ($_SERVER['SCRIPT_NAME'] ?? 'port-staff.php'));
$allowedStaffPages = [
    'port-staff.php',
    'port-staff-bookings.php',
    'port-staff-schedules.php',
    'port-staff-capacity.php',
];
if (!in_array($staffPage, $allowedStaffPages, true)) {
    $staffPage = 'port-staff.php';
}

if (
    isset($_POST['login'])
    && hash_equals($csrf, $_POST['csrf'] ?? '')
) {
    $stmt = $pdo->prepare(
        'SELECT id, full_name, email, password_hash
         FROM users
         WHERE email = ? AND role = ?'
    );

    $stmt->execute([
        strtolower(trim((string) ($_POST['email'] ?? ''))),
        'port_staff',
    ]);

    $user = $stmt->fetch();

    if (
        $user
        && password_verify((string) ($_POST['password'] ?? ''), $user['password_hash'])
    ) {
        session_regenerate_id(true);

        $_SESSION['port_staff'] = [
            'id' => $user['id'],
            'name' => $user['full_name'],
        ];

        $_SESSION['staff_csrf'] = bin2hex(random_bytes(32));

        header('Location: ' . $staffPage);
        exit;
    }

    $error = 'Check your staff email and password.';
}

if (
    isset($_POST['logout'])
    && $isStaffSignedIn
    && hash_equals($csrf, $_POST['csrf'] ?? '')
) {
    unset($_SESSION['port_staff']);

    header('Location: ' . $staffPage);
    exit;
}

if (isset($_GET['booking_detail'])) {
    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: no-store, max-age=0');
    header('X-Content-Type-Options: nosniff');

    if (!$isStaffSignedIn) {
        http_response_code(401);
        echo json_encode(['error' => 'Staff sign-in required.']);
        exit;
    }

    $bookingId = filter_var($_GET['booking_detail'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($bookingId === false) {
        http_response_code(400);
        echo json_encode(['error' => 'Choose a valid booking.']);
        exit;
    }

    try {
        $detailQuery = $pdo->prepare(
            'SELECT id, booking_code, route_code, trip_type, travel_date, departure_time,
                    vessel_name, return_date, return_departure_time, return_vessel_name,
                    passenger_count, lead_name, phone, email, status, created_at
             FROM bookings WHERE id = ? LIMIT 1'
        );
        $detailQuery->execute([$bookingId]);
        $bookingDetail = $detailQuery->fetch();
        if (!$bookingDetail) {
            http_response_code(404);
            echo json_encode(['error' => 'Booking not found.']);
            exit;
        }
$passengerQuery = $pdo->prepare(
            'SELECT passenger_name, classification, age, ticket_status
             FROM booking_passengers WHERE booking_id = ? ORDER BY id'
        );
        $passengerQuery->execute([$bookingId]);
        $bookingPassengers = $passengerQuery->fetchAll();
        $manifestComplete = count($bookingPassengers) === (int) $bookingDetail['passenger_count'];
        foreach ($bookingPassengers as $index => $bookingPassenger) {
            $passengerAge = filter_var($bookingPassenger['age'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 2, 'max_range' => 120]]);
            if (
                trim((string) $bookingPassenger['passenger_name']) === ''
                || $passengerAge === false
                || trim((string) $bookingPassenger['classification']) === ''
            ) {
                $manifestComplete = false;
            }
            if ($index === 0 && strcasecmp(trim((string) $bookingPassenger['passenger_name']), trim((string) $bookingDetail['lead_name'])) !== 0) {
                $manifestComplete = false;
            }
        }

        $routeNames = [
            'anilao-tingloy' => $anilaoOrigin . ' → Tingloy',
            'tingloy-anilao' => 'Tingloy → ' . $anilaoOrigin,
        ];
        $legsToCheck = [[
            'label' => 'Outbound crossing',
            'route_code' => $bookingDetail['route_code'],
            'travel_date' => $bookingDetail['travel_date'],
            'departure_time' => $bookingDetail['departure_time'],
            'vessel_name' => $bookingDetail['vessel_name'],
        ]];
        if (($bookingDetail['trip_type'] ?? '') === 'round_trip') {
            $returnRouteCode = $bookingDetail['route_code'] === 'anilao-tingloy' ? 'tingloy-anilao' : 'anilao-tingloy';
            $legsToCheck[] = [
                'label' => 'Return crossing',
                'route_code' => $returnRouteCode,
                'travel_date' => $bookingDetail['return_date'],
                'departure_time' => $bookingDetail['return_departure_time'],
                'vessel_name' => $bookingDetail['return_vessel_name'],
            ];
        }

        $legs = [];
        foreach ($legsToCheck as $leg) {
            $legRoute = (string) ($leg['route_code'] ?? '');
            $legDate = (string) ($leg['travel_date'] ?? '');
            $legDeparture = (string) ($leg['departure_time'] ?? '');
            $legVessel = (string) ($leg['vessel_name'] ?? '');
            $legValid = in_array($legRoute, ['anilao-tingloy', 'tingloy-anilao'], true)
                && preg_match('/^\d{4}-\d{2}-\d{2}$/', $legDate)
                && $legDeparture !== ''
                && $legVessel !== '';
            $scheduleExists = false;
            $vesselActive = false;
            $inventory = false;
            $seatsBooked = 0;
            if ($legValid) {
                $scheduleCheck = $pdo->prepare('SELECT COUNT(*) FROM route_schedules WHERE route_code = ? AND departure_time = ?');
                $scheduleCheck->execute([$legRoute, $legDeparture]);
                $scheduleExists = (int) $scheduleCheck->fetchColumn() > 0;
                $vesselCheck = $pdo->prepare('SELECT COUNT(*) FROM vessels WHERE vessel_name = ? AND is_active = 1');
                $vesselCheck->execute([$legVessel]);
                $vesselActive = (int) $vesselCheck->fetchColumn() > 0;
                $inventoryCheck = $pdo->prepare(
                    'SELECT seat_capacity, seats_available FROM trip_inventory
                     WHERE route_code = ? AND travel_date = ? AND departure_time = ? AND vessel_name = ? LIMIT 1'
                );
                $inventoryCheck->execute([$legRoute, $legDate, $legDeparture, $legVessel]);
                $inventory = $inventoryCheck->fetch();
                $sailingStats = sailingSeatStats($pdo, $legRoute, $legDate);
                $sailingKey = $legDeparture . '|' . strtolower($legVessel);
                $seatsBooked = (int) ($sailingStats[$sailingKey]['seats_booked'] ?? 0);
            }
            $capacity = $inventory ? (int) $inventory['seat_capacity'] : 0;
            $seatsAvailable = $inventory ? (int) $inventory['seats_available'] : 0;
            $reservationConsistent = $inventory && $capacity > 0 && $seatsBooked <= $capacity && $seatsAvailable >= 0 && ($seatsBooked + $seatsAvailable) === $capacity;
            $departureTimestamp = $legValid ? strtotime($legDate . ' ' . $legDeparture) : false;
            $hasNotDeparted = $departureTimestamp !== false && $departureTimestamp > time();

            $legs[] = [
                'label' => $leg['label'],
                'route' => $routeNames[$legRoute] ?? 'Route unavailable',
                'date' => $legDate,
                'departure' => $legDeparture,
                'vessel' => $legVessel,
                'checks' => [
                    ['ok' => $scheduleExists, 'label' => $scheduleExists ? 'Departure matches the published schedule.' : 'This departure is not in the current schedule.'],
                    ['ok' => $hasNotDeparted, 'label' => $hasNotDeparted ? 'Departure has not passed.' : 'This departure time has already passed.'],
                    ['ok' => $vesselActive, 'label' => $vesselActive ? 'Assigned vessel is active.' : 'Assigned vessel is missing or inactive.'],
                    ['ok' => (bool) $reservationConsistent, 'label' => $reservationConsistent ? $seatsAvailable . ' seat(s) remain after reservations.' : 'Seat inventory is missing or does not match this sailing.'],
                ],
            ];
        }
        echo json_encode([
            'booking' => $bookingDetail,
            'passengers' => $bookingPassengers,
            'manifest' => [
                'ok' => $manifestComplete,
                'label' => $manifestComplete
                    ? count($bookingPassengers) . ' passenger record(s) match the booking.'
                    : 'Passenger count, lead name, or age details need attention.',
            ],
            'legs' => $legs,
        ], JSON_THROW_ON_ERROR);
    } catch (Throwable $exception) {
        error_log('E-tawid booking review details failed: ' . $exception->getMessage());
        http_response_code(503);
        echo json_encode(['error' => 'Booking details are temporarily unavailable.']);
    }
    exit;
}

if (($_GET['live_bookings'] ?? '') === '1') {
    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: no-store, max-age=0');
    header('X-Content-Type-Options: nosniff');

    if (!$isStaffSignedIn) {
        http_response_code(401);
        echo json_encode(['error' => 'Staff sign-in required.']);
        exit;
    }

    try {
        $liveToday = date('Y-m-d');
        $liveNow = date('Y-m-d H:i:s');
        $liveRowsQuery = $pdo->prepare(
            'SELECT *
             FROM bookings
             ORDER BY
                CASE WHEN STR_TO_DATE(CONCAT(travel_date, " ", departure_time), "%Y-%m-%d %l:%i %p") >= ? THEN 0 ELSE 1 END,
                CASE WHEN STR_TO_DATE(CONCAT(travel_date, " ", departure_time), "%Y-%m-%d %l:%i %p") >= ? THEN STR_TO_DATE(CONCAT(travel_date, " ", departure_time), "%Y-%m-%d %l:%i %p") END ASC,
                CASE WHEN STR_TO_DATE(CONCAT(travel_date, " ", departure_time), "%Y-%m-%d %l:%i %p") < ? THEN STR_TO_DATE(CONCAT(travel_date, " ", departure_time), "%Y-%m-%d %l:%i %p") END DESC,
                created_at DESC
             LIMIT 500'
        );
        $liveRowsQuery->execute([$liveNow, $liveNow, $liveNow]);
        $liveRows = $liveRowsQuery->fetchAll();

        $liveStats = [
            'pending' => 0,
            'verified' => 0,
            'on_board' => 0,
            'today' => 0,
        ];

        foreach ($liveRows as $liveRow) {
            $liveStatus = $liveRow['status'] ?? '';
            if (isset($liveStats[$liveStatus])) {
                $liveStats[$liveStatus]++;
            }
            if (
                ($liveRow['travel_date'] ?? '') === $liveToday
                && $liveStatus !== 'cancelled'
            ) {
                $liveStats['today']++;
            }
        }

        $liveStatusCounts = [];
        if ($staffPage === 'port-staff-bookings.php') {
            $statusCountQuery = $pdo->query('SELECT status, COUNT(*) AS total FROM bookings GROUP BY status');
            foreach ($statusCountQuery->fetchAll() as $statusCountRow) {
                $liveStatusCounts[(string) $statusCountRow['status']] = (int) $statusCountRow['total'];
            }
        }

        $inventoryQuery = $pdo->prepare(
            'SELECT departure_time, vessel_name, seat_capacity, seats_available
             FROM trip_inventory
             WHERE route_code = ? AND travel_date = ?'
        );
        $liveRoute = $_GET['route'] ?? '';
        $liveDate = $_GET['date'] ?? '';
        if (
            !in_array($liveRoute, ['anilao-tingloy', 'tingloy-anilao'], true)
            || !is_string($liveDate)
            || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $liveDate)
        ) {
            http_response_code(400);
            echo json_encode(['error' => 'Choose a valid route and date.']);
            exit;
        }
        $inventoryQuery->execute([$liveRoute, $liveDate]);

        $responseInventory = $inventoryQuery->fetchAll();
        $responseSailingStats = sailingSeatStats($pdo, $liveRoute, $liveDate);
        if ($staffPage === 'port-staff-capacity.php') {
            $capacityInventoryLiveQuery = $pdo->prepare(
                'SELECT route_code, departure_time, vessel_name, seat_capacity, seats_available
                 FROM trip_inventory
                 WHERE travel_date = ? AND route_code IN (?, ?)'
            );
            $capacityInventoryLiveQuery->execute([$liveDate, 'anilao-tingloy', 'tingloy-anilao']);
            $responseInventory = $capacityInventoryLiveQuery->fetchAll();
            $responseSailingStats = [
                'anilao-tingloy' => sailingSeatStats($pdo, 'anilao-tingloy', $liveDate),
                'tingloy-anilao' => sailingSeatStats($pdo, 'tingloy-anilao', $liveDate),
            ];
        }

        $liveScheduleInventory = [];
        if ($staffPage === 'port-staff-schedules.php') {
            $scheduleInventoryLiveQuery = $pdo->prepare(
                'SELECT route_code, departure_time, vessel_name, seat_capacity, seats_available
                 FROM trip_inventory
                 WHERE travel_date = ? AND route_code IN (?, ?)'
            );
            $scheduleInventoryLiveQuery->execute([$liveDate, 'anilao-tingloy', 'tingloy-anilao']);
            $liveScheduleInventory = $scheduleInventoryLiveQuery->fetchAll();
        }

        echo json_encode(
            [
                'bookings' => $liveRows,
                'stats' => $liveStats + ['total' => (int) $pdo->query('SELECT COUNT(*) FROM bookings')->fetchColumn()],
                'statusCounts' => $liveStatusCounts,
                'inventory' => $responseInventory,
                'sailingStats' => $responseSailingStats,
                'scheduleInventory' => $liveScheduleInventory,
                'csrf' => $csrf,
            ],
            JSON_THROW_ON_ERROR
        );
    } catch (Throwable $exception) {
        error_log('E-tawid live staff booking update failed: ' . $exception->getMessage());
        http_response_code(503);
        echo json_encode(['error' => 'Live booking updates are temporarily unavailable.']);
    }
    exit;
}

if (
    isset($_POST['verify'])
    && $isStaffSignedIn
    && hash_equals($csrf, $_POST['csrf'] ?? '')
) {
    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare(
            "UPDATE bookings
             SET status = 'verified'
             WHERE id = ? AND status = 'pending'"
        );
        $stmt->execute([(int) ($_POST['booking_id'] ?? 0)]);

        if ($stmt->rowCount() === 0) {
            $pdo->rollBack();
            $verificationError = 'This booking is no longer pending verification.';
        } else {
            $passengerUpdate = $pdo->prepare(
                "UPDATE booking_passengers
                 SET ticket_status = 'verified'
                 WHERE booking_id = ? AND ticket_status = 'pending'"
            );
            $passengerUpdate->execute([(int) ($_POST['booking_id'] ?? 0)]);
            $bookingQuery = $pdo->prepare(
                'SELECT b.lead_name, COALESCE(NULLIF(u.email, \'\'), NULLIF(b.email, \'\')) AS email
                 FROM bookings b
                 LEFT JOIN users u ON u.id = b.user_id
                 WHERE b.id = ?'
            );
            $bookingQuery->execute([(int) ($_POST['booking_id'] ?? 0)]);
            $bookingContact = $bookingQuery->fetch();
            $pdo->commit();

            try {
                if (!$bookingContact) {
                    $verificationNotice = [
                        'type' => 'warning',
                        'text' => 'Booking verified, but its contact details could not be loaded, so no email was sent.',
                    ];
                } else {
                    $emailResult = sendBookingAcceptedEmail(
                        (string) ($bookingContact['email'] ?? ''),
                        (string) $bookingContact['lead_name']
                    );
                    $verificationNotice = [
                        'type' => $emailResult['sent'] ? 'success' : 'warning',
                        'text' => 'Booking verified. ' . $emailResult['message'],
                    ];
                }
            } catch (Throwable $exception) {
                error_log('E-tawid booking verification email failed: ' . $exception->getMessage());
                $verificationNotice = [
                    'type' => 'warning',
                    'text' => 'Booking verified, but the email notification could not be sent.',
                ];
            }
            $_SESSION['verification_notice'] = $verificationNotice;

            $redirectParams = ['verified' => '1'];
            foreach (['date', 'route', 'q', 'status', 'booking_route'] as $filterKey) {
                $filterValue = $_POST[$filterKey] ?? '';
                if (is_string($filterValue) && ($filterValue !== '' || ($filterKey === 'status' && array_key_exists($filterKey, $_POST)))) {
                    $redirectParams[$filterKey] = $filterValue;
                }
            }

            header('Location: ' . $staffPage . '?' . http_build_query($redirectParams) . '#bookings');
            exit;
        }
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('E-tawid booking verification failed: ' . $exception->getMessage());
        $verificationError = 'The booking could not be verified. Please try again.';
    }
}

$today = date('Y-m-d');
$date = $_GET['date'] ?? $today;
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    $date = $today;
}

$route = $_GET['route'] ?? 'anilao-tingloy';
if (!in_array($route, ['anilao-tingloy', 'tingloy-anilao'], true)) {
    $route = 'anilao-tingloy';
}
$capacityRouteFilter = (string) ($_GET['capacity_route'] ?? 'all');
if (!in_array($capacityRouteFilter, ['all', 'anilao-tingloy', 'tingloy-anilao'], true)) {
    $capacityRouteFilter = 'all';
}
$capacityVesselFilter = trim((string) ($_GET['capacity_vessel'] ?? 'all'));
$scheduleRouteFilter = (string) ($_GET['schedule_route'] ?? ($staffPage === 'port-staff-schedules.php' ? 'anilao-tingloy' : $route));
if (!in_array($scheduleRouteFilter, ['anilao-tingloy', 'tingloy-anilao'], true)) {
    $scheduleRouteFilter = $staffPage === 'port-staff-schedules.php' ? 'anilao-tingloy' : $route;
}

$routeLabel = $route === 'anilao-tingloy'
    ? $anilaoOrigin . ' → Tingloy'
    : 'Tingloy → ' . $anilaoOrigin;

$scheduleQuery = $pdo->query(
    'SELECT route_code, departure_time, vessel_name
     FROM route_schedules
     ORDER BY STR_TO_DATE(departure_time, "%l:%i %p")'
);
$times = [
    'anilao-tingloy' => [],
    'tingloy-anilao' => [],
];
$scheduleVesselByRouteTime = [
    'anilao-tingloy' => [],
    'tingloy-anilao' => [],
];
foreach ($scheduleQuery->fetchAll() as $schedule) {
    $times[$schedule['route_code']][] = $schedule['departure_time'];
    $scheduleVesselByRouteTime[$schedule['route_code']][$schedule['departure_time']] = (string) $schedule['vessel_name'];
}

$scheduleStatus = $_GET['schedule_status'] ?? 'all';
if (!in_array($scheduleStatus, ['all', 'scheduled', 'departing_soon', 'departed'], true)) {
    $scheduleStatus = 'all';
}
$calendarMonth = isset($_GET['month']) && is_string($_GET['month']) ? $_GET['month'] : substr($date, 0, 7);
if (
    preg_match('/^\d{4}-(0[1-9]|1[0-2])$/D', $calendarMonth) !== 1
    || !checkdate((int) substr($calendarMonth, 5, 2), 1, (int) substr($calendarMonth, 0, 4))
) {
    $calendarMonth = substr($date, 0, 7);
}
$calendarStart = new DateTimeImmutable($calendarMonth . '-01');
$calendarDaysInMonth = (int) $calendarStart->format('t');
$calendarStartOffset = (int) $calendarStart->format('w');
$calendarPreviousMonth = $calendarStart->modify('-1 month')->format('Y-m');
$calendarNextMonth = $calendarStart->modify('+1 month')->format('Y-m');
$calendarBookingCounts = [];
if ($isStaffSignedIn) {
    try {
        $monthEnd = $calendarStart->modify('+1 month')->format('Y-m-d');
        $calendarBookingsQuery = $pdo->prepare(
            "SELECT trip_date, trip_route, COUNT(*) AS booking_count
             FROM (
                 SELECT travel_date AS trip_date, route_code AS trip_route
                 FROM bookings
                 WHERE status NOT IN ('cancelled', 'expired')
                   AND travel_date >= ? AND travel_date < ?
                 UNION ALL
                 SELECT return_date AS trip_date,
                        CASE route_code WHEN 'anilao-tingloy' THEN 'tingloy-anilao' ELSE 'anilao-tingloy' END AS trip_route
                 FROM bookings
                 WHERE status NOT IN ('cancelled', 'expired') AND trip_type = 'round_trip'
                   AND return_date >= ? AND return_date < ?
             ) AS trip_legs
             GROUP BY trip_date, trip_route"
        );
        $calendarBookingsQuery->execute([
            $calendarStart->format('Y-m-d'), $monthEnd,
            $calendarStart->format('Y-m-d'), $monthEnd,
        ]);
        foreach ($calendarBookingsQuery->fetchAll() as $calendarBooking) {
            $calendarBookingCounts[$calendarBooking['trip_date']][$calendarBooking['trip_route']] = (int) $calendarBooking['booking_count'];
        }
    } catch (Throwable $exception) {
        error_log('E-tawid schedule calendar bookings could not be loaded: ' . $exception->getMessage());
    }
}

$vessels = [];
$vesselImages = [];
if ($isStaffSignedIn) {
    $vesselQuery = $pdo->query(
        'SELECT vessel_name, seat_capacity, image_path
         FROM vessels
         WHERE is_active = 1
         ORDER BY vessel_name'
    );
    foreach ($vesselQuery->fetchAll() as $vesselRow) {
        $vessels[$vesselRow['vessel_name']] = (int) $vesselRow['seat_capacity'];
        $vesselImages[$vesselRow['vessel_name']] = is_string($vesselRow['image_path']) ? $vesselRow['image_path'] : '';
    }
}
$capacityRoutes = $staffPage !== 'port-staff-capacity.php'
    ? [$route]
    : ($capacityRouteFilter === 'all' ? ['anilao-tingloy', 'tingloy-anilao'] : [$capacityRouteFilter]);
$capacityRouteOrigins = [
    'anilao-tingloy' => [$anilaoOrigin, 'Tingloy'],
    'tingloy-anilao' => ['Tingloy', $anilaoOrigin],
];
if ($capacityVesselFilter !== 'all' && !array_key_exists($capacityVesselFilter, $vessels)) {
    $capacityVesselFilter = 'all';
}
$capacityInventoryBySailing = [];
$capacityDeparturesByRoute = [];
if ($isStaffSignedIn && $staffPage === 'port-staff-capacity.php') {
    $capacityInventoryQuery = $pdo->prepare(
        'SELECT route_code, departure_time, vessel_name, seat_capacity, seats_available
         FROM trip_inventory
         WHERE travel_date = ? AND route_code IN (?, ?)
         ORDER BY route_code, STR_TO_DATE(departure_time, "%l:%i %p"), vessel_name'
    );
    $capacityInventoryQuery->execute([$date, 'anilao-tingloy', 'tingloy-anilao']);
    foreach ($capacityInventoryQuery->fetchAll() as $capacityInventoryRow) {
        if (
            !in_array($capacityInventoryRow['route_code'], $capacityRoutes, true)
            || ($capacityVesselFilter !== 'all' && $capacityInventoryRow['vessel_name'] !== $capacityVesselFilter)
        ) {
            continue;
        }
        $capacityInventoryBySailing[
            $capacityInventoryRow['route_code'] . '|' . $capacityInventoryRow['departure_time'] . '|' . strtolower($capacityInventoryRow['vessel_name'])
        ] = $capacityInventoryRow;
        $capacityDeparturesByRoute[$capacityInventoryRow['route_code']][$capacityInventoryRow['departure_time']][] = $capacityInventoryRow;
    }
}
$inventoryBySailing = [];

if ($isStaffSignedIn) {
    $inventoryQuery = $pdo->prepare(
        'SELECT departure_time, vessel_name, seat_capacity, seats_available
         FROM trip_inventory
         WHERE route_code = ? AND travel_date = ?'
    );
    $inventoryQuery->execute([$route, $date]);

    foreach ($inventoryQuery->fetchAll() as $inventoryRow) {
        $inventoryBySailing[
            $inventoryRow['departure_time'] . '|' . strtolower($inventoryRow['vessel_name'])
        ] = $inventoryRow;
    }
}
$sailingStats = $isStaffSignedIn
    ? sailingSeatStats($pdo, $route, $date)
    : [];
$scheduleInventoryBySailing = [];
if ($isStaffSignedIn && $staffPage === 'port-staff-schedules.php') {
    $scheduleInventoryQuery = $pdo->prepare(
        'SELECT route_code, departure_time, vessel_name, seat_capacity, seats_available
         FROM trip_inventory
         WHERE travel_date = ? AND route_code IN (?, ?)'
    );
    $scheduleInventoryQuery->execute([$date, 'anilao-tingloy', 'tingloy-anilao']);
    foreach ($scheduleInventoryQuery->fetchAll() as $scheduleInventoryRow) {
        $scheduleInventoryBySailing[
            $scheduleInventoryRow['route_code'] . '|' . $scheduleInventoryRow['departure_time'] . '|' . strtolower($scheduleInventoryRow['vessel_name'])
        ] = $scheduleInventoryRow;
    }
}

$rows = [];
$trip = [];
$search = trim((string) ($_GET['q'] ?? ''));
$status = (string) ($_GET['status'] ?? ($staffPage === 'port-staff-bookings.php' ? 'pending' : ''));
$allowedBookingListStatuses = ['pending', 'verified', 'on_board', 'cancelled', 'expired'];
if (!in_array($status, $allowedBookingListStatuses, true)) {
    $status = '';
}
$bookingRouteFilter = (string) ($_GET['booking_route'] ?? '');
if (!in_array($bookingRouteFilter, ['anilao-tingloy', 'tingloy-anilao'], true)) {
    $bookingRouteFilter = '';
}

if ($isStaffSignedIn) {
    $bookingListNow = date('Y-m-d H:i:s');
    $bookingListQuery = $pdo->prepare(
        'SELECT *
         FROM bookings
         ORDER BY
            CASE WHEN STR_TO_DATE(CONCAT(travel_date, " ", departure_time), "%Y-%m-%d %l:%i %p") >= ? THEN 0 ELSE 1 END,
            CASE WHEN STR_TO_DATE(CONCAT(travel_date, " ", departure_time), "%Y-%m-%d %l:%i %p") >= ? THEN STR_TO_DATE(CONCAT(travel_date, " ", departure_time), "%Y-%m-%d %l:%i %p") END ASC,
            CASE WHEN STR_TO_DATE(CONCAT(travel_date, " ", departure_time), "%Y-%m-%d %l:%i %p") < ? THEN STR_TO_DATE(CONCAT(travel_date, " ", departure_time), "%Y-%m-%d %l:%i %p") END DESC,
            created_at DESC
         LIMIT 500'
    );
    $bookingListQuery->execute([$bookingListNow, $bookingListNow, $bookingListNow]);
    $rows = $bookingListQuery->fetchAll();

    foreach ($rows as $row) {
        if (
            ($row['travel_date'] ?? '') === $date
            && ($row['route_code'] ?? '') === $route
            && !in_array(($row['status'] ?? ''), ['cancelled', 'expired'], true)
        ) {
            $trip[] = $row;
        }
    }

}

$filtered = [];
foreach ($rows as $row) {
    $searchableText = strtolower(
        ($row['booking_code'] ?? '')
        . ' '
        . ($row['lead_name'] ?? '')
        . ' '
        . ($row['phone'] ?? '')
    );

    if ($search !== '' && !str_contains($searchableText, strtolower($search))) {
        continue;
    }

    if ($status !== '' && ($row['status'] ?? '') !== $status) {
        continue;
    }

    if ($bookingRouteFilter !== '' && ($row['route_code'] ?? '') !== $bookingRouteFilter) {
        continue;
    }

    $filtered[] = $row;
}

$bookingSortNow = time();
usort($filtered, static function ($left, $right) use ($today, $bookingSortNow): int {
    $now = $bookingSortNow;
    $leftDeparture = strtotime(($left['travel_date'] ?? '') . ' ' . ($left['departure_time'] ?? ''));
    $rightDeparture = strtotime(($right['travel_date'] ?? '') . ' ' . ($right['departure_time'] ?? ''));
    $leftUpcoming = $leftDeparture !== false ? $leftDeparture >= $now : (string) ($left['travel_date'] ?? '') >= $today;
    $rightUpcoming = $rightDeparture !== false ? $rightDeparture >= $now : (string) ($right['travel_date'] ?? '') >= $today;
    if ($leftUpcoming !== $rightUpcoming) {
        return $leftUpcoming ? -1 : 1;
    }
    if ($leftDeparture !== false && $rightDeparture !== false && $leftDeparture !== $rightDeparture) {
        return $leftUpcoming ? $leftDeparture <=> $rightDeparture : $rightDeparture <=> $leftDeparture;
    }
    $leftPending = ($left['status'] ?? '') === 'pending' ? 0 : 1;
    $rightPending = ($right['status'] ?? '') === 'pending' ? 0 : 1;
    if ($leftPending !== $rightPending) {
        return $leftPending <=> $rightPending;
    }
    return strcmp((string) ($right['created_at'] ?? ''), (string) ($left['created_at'] ?? ''));
});

$pending = count(array_filter(
    $rows,
    fn ($row) => ($row['status'] ?? '') === 'pending'
));

$verified = count(array_filter(
    $rows,
    fn ($row) => ($row['status'] ?? '') === 'verified'
));

$onBoard = count(array_filter(
    $rows,
    fn ($row) => ($row['status'] ?? '') === 'on_board'
));

$currentMonthStart = new DateTimeImmutable('first day of this month');

if ($isStaffSignedIn) {
    $onBoardTotal = $pdo->query(
        "SELECT COUNT(*) FROM bookings WHERE status = 'on_board'"
    );
    $onBoard = (int) $onBoardTotal->fetchColumn();
}

$todayCount = count(array_filter(
    $rows,
    fn ($row) =>
        ($row['travel_date'] ?? '') === $today
        && !in_array(($row['status'] ?? ''), ['cancelled', 'expired'], true)
));
$totalBookingCount = count($rows);
$bookingStatusCounts = array_fill_keys($allowedBookingListStatuses, 0);
if ($isStaffSignedIn) {
    $totalBookingCount = (int) $pdo->query('SELECT COUNT(*) FROM bookings')->fetchColumn();
    if ($staffPage === 'port-staff-bookings.php') {
        $bookingStatusCountQuery = $pdo->query('SELECT status, COUNT(*) AS total FROM bookings GROUP BY status');
        foreach ($bookingStatusCountQuery->fetchAll() as $statusCountRow) {
            $bookingStatusCounts[(string) $statusCountRow['status']] = (int) $statusCountRow['total'];
        }
    }
}
$overviewSailings = [];
$pendingReviewQueue = [];
if ($isStaffSignedIn && $staffPage === 'port-staff.php') {
    $overviewInventoryQuery = $pdo->prepare(
        'SELECT route_code, departure_time, vessel_name, seat_capacity, seats_available
         FROM trip_inventory
         WHERE travel_date = ? AND route_code IN (?, ?)'
    );
    $overviewInventoryQuery->execute([$today, 'anilao-tingloy', 'tingloy-anilao']);
    $overviewInventory = [];
    foreach ($overviewInventoryQuery->fetchAll() as $inventoryRow) {
        $inventoryKey = $inventoryRow['route_code'] . '|' . $inventoryRow['departure_time'] . '|' . strtolower($inventoryRow['vessel_name']);
        $overviewInventory[$inventoryKey] = $inventoryRow;
    }

    $overviewSailingStats = [
        'anilao-tingloy' => sailingSeatStats($pdo, 'anilao-tingloy', $today),
        'tingloy-anilao' => sailingSeatStats($pdo, 'tingloy-anilao', $today),
    ];
    $overviewNow = time();
    foreach (['anilao-tingloy', 'tingloy-anilao'] as $overviewRoute) {
        $overviewRouteLabel = $overviewRoute === 'anilao-tingloy'
            ? $anilaoOrigin . ' → Tingloy'
            : 'Tingloy → ' . $anilaoOrigin;
        foreach ($times[$overviewRoute] as $departureTime) {
            $departureTimestamp = strtotime($today . ' ' . $departureTime);
            if ($departureTimestamp === false || $departureTimestamp < $overviewNow) {
                continue;
            }

            $capacityTotal = 0;
            $availableTotal = 0;
            $seatsBookedTotal = 0;
            $bookingCountTotal = 0;
            foreach ($vessels as $vesselName => $defaultCapacity) {
                $sailingKey = $departureTime . '|' . strtolower($vesselName);
                $inventoryKey = $overviewRoute . '|' . $sailingKey;
                $inventory = $overviewInventory[$inventoryKey] ?? null;
                $stats = $overviewSailingStats[$overviewRoute][$sailingKey] ?? [
                    'booking_count' => 0,
                    'seats_booked' => 0,
                ];
                $capacity = $inventory ? (int) $inventory['seat_capacity'] : $defaultCapacity;
                $available = $inventory
                    ? max(0, min($capacity, (int) $inventory['seats_available']))
                    : max(0, $capacity - (int) $stats['seats_booked']);
                $capacityTotal += $capacity;
                $availableTotal += $available;
                $seatsBookedTotal += (int) $stats['seats_booked'];
                $bookingCountTotal += (int) $stats['booking_count'];
            }

            $overviewSailings[] = [
                'route_code' => $overviewRoute,
                'route_label' => $overviewRouteLabel,
                'departure_time' => $departureTime,
                'timestamp' => $departureTimestamp,
                'capacity' => $capacityTotal,
                'available' => $availableTotal,
                'seats_booked' => $seatsBookedTotal,
                'booking_count' => $bookingCountTotal,
            ];
        }
    }
    usort($overviewSailings, static fn ($a, $b) => $a['timestamp'] <=> $b['timestamp']);
    $overviewSailings = array_slice($overviewSailings, 0, 6);

    $pendingReviewQueue = $pdo->query(
        "SELECT id, booking_code, lead_name, route_code, travel_date, departure_time, passenger_count, created_at
         FROM bookings
         WHERE status = 'pending'
         ORDER BY created_at ASC
         LIMIT 5"
    )->fetchAll();
}?>
<?php require __DIR__ . '/views/port-staff.php';
