<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Manila');
$isHttps = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => $isHttps,
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

$adminPage = basename((string) ($_SERVER['SCRIPT_NAME'] ?? 'admin.php'));
$allowedAdminPages = [
    'admin.php',
    'admin-users.php',
    'admin-port-turnover.php',
    'admin-schedules.php',
    'admin-vessels.php',
    'admin-bookings.php',
];
if (!in_array($adminPage, $allowedAdminPages, true)) {
    $adminPage = 'admin.php';
}

$db = require __DIR__ . '/config.php';
require_once __DIR__ . '/port-turnover.php';
require_once __DIR__ . '/booking-email.php';
require_once __DIR__ . '/booking-expiration.php';
$pdo = new PDO(
    sprintf('mysql:host=%s;dbname=%s;charset=%s', $db['host'], $db['database'], $db['charset']),
    $db['username'],
    $db['password'],
    [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]
);
$pdo->exec("SET time_zone = '+08:00'");
try {
    expirePastUnboardedBookings($pdo);
} catch (Throwable $exception) {
    error_log('E-tawid admin automatic booking expiration failed: ' . $exception->getMessage());
}

$_SESSION['admin_csrf'] ??= bin2hex(random_bytes(32));
$csrf = $_SESSION['admin_csrf'];
$error = '';
$isAdmin = false;
$adminUser = null;
$flash = $_SESSION['admin_flash'] ?? null;
unset($_SESSION['admin_flash']);

function h(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function receiveVesselImageUpload(bool $required): ?string
{
    $upload = $_FILES['vessel_image'] ?? null;
    if (!is_array($upload) || (int) ($upload['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        if ($required) {
            throw new DomainException('Choose a vessel photo to upload.');
        }
        return null;
    }

    if ((int) ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK
        || !isset($upload['tmp_name'], $upload['size'])
        || !is_uploaded_file((string) $upload['tmp_name'])) {
        throw new DomainException('The vessel photo could not be uploaded. Try selecting it again.');
    }
    if ((int) $upload['size'] < 1 || (int) $upload['size'] > 5 * 1024 * 1024) {
        throw new DomainException('Vessel photos must be smaller than 5 MB.');
    }

    $imageInfo = @getimagesize((string) $upload['tmp_name']);
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file((string) $upload['tmp_name']);
    $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $width = (int) ($imageInfo[0] ?? 0);
    $height = (int) ($imageInfo[1] ?? 0);
    if (!is_array($imageInfo) || !isset($extensions[$mime])
        || $width < 1 || $height < 1 || $width > 6000 || $height > 6000 || $width * $height > 25000000) {
        throw new DomainException('Use a valid JPG, PNG, or WebP image no larger than 25 megapixels.');
    }

    $directory = __DIR__ . '/uploads/vessels';
    if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
        throw new RuntimeException('Vessel photo storage is unavailable.');
    }
    $filename = bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
    if (!move_uploaded_file((string) $upload['tmp_name'], $directory . '/' . $filename)) {
        throw new RuntimeException('The vessel photo could not be saved.');
    }

    return 'uploads/vessels/' . $filename;
}

function deleteVesselImageFile(?string $imagePath): void
{
    if ($imagePath === null || !preg_match('~^uploads/vessels/[a-f0-9]{32}\\.(?:jpg|png|webp)$~', $imagePath)) {
        return;
    }
    $absolutePath = __DIR__ . '/' . $imagePath;
    if (is_file($absolutePath)) {
        @unlink($absolutePath);
    }
}

function adminRedirect(string $section = 'overview'): never
{
    $pages = [
        'overview' => 'admin.php',
        'users' => 'admin-users.php',
        'port-turnover' => 'admin-port-turnover.php',
        'schedules' => 'admin-schedules.php',
        'vessels' => 'admin-vessels.php',
        'bookings' => 'admin-bookings.php',
    ];
    header('Location: ' . ($pages[$section] ?? 'admin.php'), true, 303);
    exit;
}

function validRoute(string $route): bool
{
    return in_array($route, ['anilao-tingloy', 'tingloy-anilao'], true);
}

function routeName(string $route, string $anilaoOrigin = 'Anilao'): string
{
    return $route === 'anilao-tingloy' ? $anilaoOrigin . ' → Tingloy' : 'Tingloy → ' . $anilaoOrigin;
}

function lockServiceDisruptionGuard(PDO $pdo): void
{
    $guard = $pdo->query('SELECT id FROM service_disruption_guard WHERE id = 1 FOR UPDATE')->fetchColumn();
    if ($guard === false) {
        throw new RuntimeException('The service disruption migration is not installed.');
    }
}

function restoreDisruptionSeats(PDO $pdo, string $route, string $date, string $departure, string $vessel, int $seats): void
{
    $lock = $pdo->prepare('SELECT id FROM trip_inventory WHERE route_code = ? AND travel_date = ? AND departure_time = ? AND vessel_name = ? FOR UPDATE');
    $lock->execute([$route, $date, $departure, $vessel]);
    $id = $lock->fetchColumn();
    if ($id === false) {
        throw new RuntimeException('Trip inventory is missing for a cancelled booking. No booking changes were committed.');
    }
    $restore = $pdo->prepare('UPDATE trip_inventory SET seats_available = LEAST(seat_capacity, seats_available + ?) WHERE id = ?');
    $restore->execute([$seats, $id]);
}

function sendDisruptionNotices(PDO $pdo, int $disruptionId, bool $failedOnly = false): array
{
    $status = $failedOnly ? "notification_status = 'failed'" : "notification_status IN ('pending', 'failed')";
    $query = $pdo->prepare("SELECT log.*, disruption.reason FROM service_disruption_bookings AS log JOIN service_disruptions AS disruption ON disruption.id = log.disruption_id WHERE log.disruption_id = ? AND $status ORDER BY log.id");
    $query->execute([$disruptionId]);
    $submitted = 0;
    $failed = 0;
    $save = $pdo->prepare('UPDATE service_disruption_bookings SET notification_status = ?, attempted_at = CURRENT_TIMESTAMP WHERE id = ?');
    foreach ($query->fetchAll() as $notice) {
        $returnDetails = null;
        if ($notice['trip_type'] === 'round_trip' && $notice['return_date'] !== null) {
            $returnRoute = $notice['route_code'] === 'anilao-tingloy' ? 'tingloy-anilao' : 'anilao-tingloy';
            $returnDetails = routeName($returnRoute) . ' on ' . $notice['return_date'] . ' at ' . $notice['return_departure_time'] . ' (' . $notice['return_vessel_name'] . ')';
        }
        $result = sendServiceDisruptionEmail((string) ($notice['recipient_email'] ?? ''), (string) $notice['recipient_name'], (string) $notice['booking_code'], (string) $notice['travel_date'], (string) $notice['reason'], routeName((string) $notice['route_code']), (string) $notice['departure_time'], (string) $notice['vessel_name'], $returnDetails);
        $save->execute([$result['sent'] ? 'submitted' : 'failed', (int) $notice['id']]);
        if ($result['sent']) {
            $submitted++;
        } else {
            $failed++;
            error_log('E-tawid disruption notice failed for ' . $notice['booking_code'] . ': ' . $result['message']);
        }
    }
    return ['submitted' => $submitted, 'failed' => $failed];
}

function adminChartGradient(array $values, array $colors): string
{
    $total = array_sum(array_map('intval', $values));
    if ($total === 0) {
        return 'conic-gradient(#e5edf7 0deg 360deg)';
    }

    $stops = [];
    $start = 0.0;
    foreach ($values as $index => $value) {
        $value = (int) $value;
        if ($value <= 0) {
            continue;
        }
        $end = $start + ($value / $total * 360);
        $stops[] = sprintf('%s %.2fdeg %.2fdeg', $colors[$index % count($colors)], $start, $end);
        $start = $end;
    }

    return 'conic-gradient(' . implode(', ', $stops) . ')';
}

$storedAdmin = $_SESSION['admin_user'] ?? null;
if (is_array($storedAdmin) && isset($storedAdmin['id'])) {
    $adminQuery = $pdo->prepare(
        "SELECT id, full_name, email
         FROM users
         WHERE id = ? AND role = 'admin'
         LIMIT 1"
    );
    $adminQuery->execute([(int) $storedAdmin['id']]);
    $adminUser = $adminQuery->fetch() ?: null;
    $isAdmin = $adminUser !== null;
    if (!$isAdmin) {
        unset($_SESSION['admin_user']);
    }
}

if (isset($_GET['dashboard_counts'])) {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate');

    if (!$isAdmin) {
        http_response_code(401);
        echo json_encode(['error' => 'Admin authentication is required.']);
        exit;
    }

    $countsMonth = isset($_GET['dashboard_month']) && is_string($_GET['dashboard_month'])
        ? $_GET['dashboard_month']
        : date('Y-m');
    if (
        preg_match('/^\d{4}-(0[1-9]|1[0-2])$/D', $countsMonth) !== 1
        || !checkdate((int) substr($countsMonth, 5, 2), 1, (int) substr($countsMonth, 0, 4))
    ) {
        $countsMonth = date('Y-m');
    }

    $countsMonthStart = new DateTimeImmutable($countsMonth . '-01');
    $countsStartDate = $countsMonthStart->format('Y-m-d');
    $countsEndDate = $countsMonthStart->modify('+1 month')->format('Y-m-d');
    $countsQuery = $pdo->prepare(
        "SELECT
            (SELECT COUNT(*)
             FROM bookings
             WHERE travel_date >= ? AND travel_date < ?) AS bookings,
            (SELECT COUNT(*)
             FROM booking_passengers AS passenger
             JOIN bookings AS booking ON booking.id = passenger.booking_id
             WHERE booking.travel_date >= ? AND booking.travel_date < ?
               AND booking.status NOT IN ('cancelled', 'expired')) AS passengers,
            (SELECT COALESCE(SUM(passenger.ticket_status = 'on_board'), 0)
             FROM booking_passengers AS passenger
             JOIN bookings AS booking ON booking.id = passenger.booking_id
             WHERE booking.travel_date >= ? AND booking.travel_date < ?
               AND booking.status NOT IN ('cancelled', 'expired')) AS on_board"
    );
    $countsQuery->execute([
        $countsStartDate, $countsEndDate,
        $countsStartDate, $countsEndDate,
        $countsStartDate, $countsEndDate,
    ]);
    $counts = $countsQuery->fetch();

    echo json_encode([
        'bookings' => (int) $counts['bookings'],
        'passengers' => (int) $counts['passengers'],
        'on_board' => (int) $counts['on_board'],
    ], JSON_THROW_ON_ERROR);
    exit;
}

if (isset($_POST['admin_login'])) {
    $postedCsrf = $_POST['csrf'] ?? '';
    $email = isset($_POST['email']) && is_string($_POST['email'])
        ? strtolower(trim($_POST['email']))
        : '';
    $password = isset($_POST['password']) && is_string($_POST['password'])
        ? $_POST['password']
        : '';

    if (!is_string($postedCsrf) || !hash_equals($csrf, $postedCsrf)) {
        $error = 'Your session expired. Refresh the page and try again.';
    } elseif (filter_var($email, FILTER_VALIDATE_EMAIL) === false || $password === '') {
        $error = 'Enter a valid admin email and password.';
    } else {
        $loginQuery = $pdo->prepare(
            "SELECT id, full_name, email, password_hash
             FROM users
             WHERE email = ? AND role = 'admin'
             LIMIT 1"
        );
        $loginQuery->execute([$email]);
        $user = $loginQuery->fetch();
        if ($user && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['admin_user'] = [
                'id' => (int) $user['id'],
                'name' => $user['full_name'],
            ];
            $_SESSION['admin_csrf'] = bin2hex(random_bytes(32));
            adminRedirect('overview');
        }
        $error = 'Check your admin email and password.';
    }
}

if ($isAdmin && isset($_POST['admin_logout'])) {
    $postedCsrf = $_POST['csrf'] ?? '';
    if (is_string($postedCsrf) && hash_equals($csrf, $postedCsrf)) {
        unset($_SESSION['admin_user'], $_SESSION['admin_csrf']);
        session_regenerate_id(true);
        header('Location: admin.php', true, 303);
        exit;
    }
    $error = 'Your session expired. Refresh the page and try again.';
}

if ($isAdmin && isset($_POST['admin_action'])) {
    $postedCsrf = $_POST['csrf'] ?? '';
    if (!is_string($postedCsrf) || !hash_equals($csrf, $postedCsrf)) {
        $_SESSION['admin_flash'] = ['type' => 'error', 'text' => 'Your session expired. Refresh and try again.'];
        adminRedirect('overview');
    }

    $action = is_string($_POST['admin_action']) ? $_POST['admin_action'] : '';
    $section = 'overview';
    $newVesselImagePath = null;
    $previousVesselImagePath = null;
    try {
        if ($action === 'set_port_turnover') {
            $section = 'port-turnover';
            $newOrigin = $_POST['anilao_origin'] ?? '';
            if (!is_string($newOrigin) || !in_array($newOrigin, ['Anilao', 'Talaga'], true)) {
                throw new DomainException('Choose a valid Anilao port location.');
            }
            $currentOrigin = etawidAnilaoOrigin($pdo);
            if ($currentOrigin === $newOrigin) {
                $_SESSION['admin_flash'] = [
                    'type' => 'success',
                    'text' => $newOrigin . ' is already the active origin for this route.',
                ];
            } else {
                $saveOrigin = $pdo->prepare(
                    'UPDATE port_turnover_settings
                     SET anilao_origin = ?, updated_by = ?
                     WHERE id = 1'
                );
                $saveOrigin->execute([$newOrigin, (int) $adminUser['id']]);
                if ($saveOrigin->rowCount() !== 1) {
                    throw new RuntimeException('The port turnover setting was not updated.');
                }
                $emailSummary = '';
                try {
                    $passengerEmails = $pdo->query(
                        "SELECT id, full_name, email
                         FROM users
                         WHERE role = 'passenger' AND email IS NOT NULL AND email <> ''
                         ORDER BY id"
                    )->fetchAll();
                    $uniqueRecipients = [];
                    foreach ($passengerEmails as $passengerEmail) {
                        $email = trim((string) $passengerEmail['email']);
                        if ($email !== '') {
                            $uniqueRecipients[strtolower($email)] ??= [
                                'id' => (int) $passengerEmail['id'],
                                'name' => (string) $passengerEmail['full_name'],
                                'email' => $email,
                            ];
                        }
                    }

                    $submittedCount = 0;
                    $failedCount = 0;
                    $changedAt = new DateTimeImmutable('now', new DateTimeZone('Asia/Manila'));
                    foreach ($uniqueRecipients as $recipient) {
                        $emailResult = sendPortTurnoverEmail(
                            $recipient['email'],
                            $recipient['name'],
                            $newOrigin,
                            $changedAt
                        );
                        if ($emailResult['sent']) {
                            $submittedCount++;
                        } else {
                            $failedCount++;
                            error_log(
                                'E-tawid port turnover email failed for passenger account '
                                . $recipient['id'] . ': ' . $emailResult['message']
                            );
                        }
                    }

                    $emailSummary = count($uniqueRecipients) === 0
                        ? ' No registered passenger email addresses were found.'
                        : sprintf(
                            ' Notification submitted for %d passenger(s); %d failed.',
                            $submittedCount,
                            $failedCount
                        );
                } catch (Throwable $exception) {
                    error_log('E-tawid port turnover passenger notifications could not be sent: ' . $exception->getMessage());
                    $emailSummary = ' The port change succeeded, but passenger email notifications could not be processed.';
                }
                $_SESSION['admin_flash'] = [
                    'type' => 'success',
                    'text' => 'Port origin changed to ' . $newOrigin . '. Route schedules and route codes were not changed.' . $emailSummary,
                ];
            }
        } elseif ($action === 'suspend_sailings') {
            $section = 'port-turnover';
            $travelDate = isset($_POST['travel_date']) && is_string($_POST['travel_date']) ? $_POST['travel_date'] : '';
            $reason = isset($_POST['reason']) && is_string($_POST['reason']) ? trim($_POST['reason']) : '';
            $dateObject = DateTimeImmutable::createFromFormat('!Y-m-d', $travelDate, new DateTimeZone('Asia/Manila'));
            if (!$dateObject || $dateObject->format('Y-m-d') !== $travelDate || $travelDate < date('Y-m-d')) {
                throw new DomainException('Choose today or a future date for the sailing postponement.');
            }
            if ($reason === '' || mb_strlen($reason) > 500) {
                throw new DomainException('Enter a postponement reason of up to 500 characters.');
            }

            $pdo->beginTransaction();
            lockServiceDisruptionGuard($pdo);
            $saveDisruption = $pdo->prepare(
                'INSERT INTO service_disruptions (travel_date, reason, is_active, created_by)
                 VALUES (?, ?, 1, ?)
                 ON DUPLICATE KEY UPDATE reason = VALUES(reason), is_active = 1'
            );
            $saveDisruption->execute([$travelDate, $reason, (int) $adminUser['id']]);
            $findDisruption = $pdo->prepare('SELECT id FROM service_disruptions WHERE travel_date = ? FOR UPDATE');
            $findDisruption->execute([$travelDate]);
            $disruptionId = (int) $findDisruption->fetchColumn();

            $affectedQuery = $pdo->prepare(
                "SELECT booking.*,
                        COALESCE(NULLIF(booking.email, ''), (SELECT account.email FROM users AS account WHERE account.id = booking.user_id), '') AS notification_email
                 FROM bookings AS booking
                 WHERE booking.status IN ('pending', 'verified')
                   AND (booking.travel_date = ? OR (booking.trip_type = 'round_trip' AND booking.return_date = ?))
                 ORDER BY booking.id
                 FOR UPDATE"
            );
            $affectedQuery->execute([$travelDate, $travelDate]);
            $affectedBookings = $affectedQuery->fetchAll();
            $cancelBooking = $pdo->prepare("UPDATE bookings SET status = 'cancelled' WHERE id = ? AND status IN ('pending', 'verified')");
            $recordNotice = $pdo->prepare(
                'INSERT INTO service_disruption_bookings
                    (disruption_id, booking_id, booking_code, recipient_name, recipient_email, route_code,
                     travel_date, departure_time, vessel_name, trip_type, return_date, return_departure_time, return_vessel_name)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE booking_id = VALUES(booking_id)'
            );
            foreach ($affectedBookings as $booking) {
                $passengerCount = (int) $booking['passenger_count'];
                restoreDisruptionSeats($pdo, (string) $booking['route_code'], (string) $booking['travel_date'], (string) $booking['departure_time'], (string) $booking['vessel_name'], $passengerCount);
                if ($booking['trip_type'] === 'round_trip' && $booking['return_date'] !== null) {
                    $returnRoute = $booking['route_code'] === 'anilao-tingloy' ? 'tingloy-anilao' : 'anilao-tingloy';
                    restoreDisruptionSeats($pdo, $returnRoute, (string) $booking['return_date'], (string) $booking['return_departure_time'], (string) $booking['return_vessel_name'], $passengerCount);
                }
                $cancelBooking->execute([(int) $booking['id']]);
                $recordNotice->execute([
                    $disruptionId, (int) $booking['id'], (string) $booking['booking_code'], (string) $booking['lead_name'],
                    trim((string) $booking['notification_email']) !== '' ? trim((string) $booking['notification_email']) : null,
                    (string) $booking['route_code'], (string) $booking['travel_date'], (string) $booking['departure_time'],
                    (string) $booking['vessel_name'], (string) $booking['trip_type'], $booking['return_date'],
                    $booking['return_departure_time'], $booking['return_vessel_name'],
                ]);
            }
            $pdo->commit();
            $emailCounts = sendDisruptionNotices($pdo, $disruptionId);
            $_SESSION['admin_flash'] = [
                'type' => $emailCounts['failed'] > 0 ? 'error' : 'success',
                'text' => sprintf('%s sailings postponed. %d active booking(s) cancelled; %d notice email(s) submitted and %d failed.', $travelDate, count($affectedBookings), $emailCounts['submitted'], $emailCounts['failed']),
            ];
        } elseif ($action === 'resume_sailings') {
            $section = 'port-turnover';
            $disruptionId = filter_var($_POST['disruption_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($disruptionId === false) {
                throw new DomainException('Choose a valid postponement record.');
            }
            $pdo->beginTransaction();
            lockServiceDisruptionGuard($pdo);
            $resume = $pdo->prepare('UPDATE service_disruptions SET is_active = 0 WHERE id = ? AND is_active = 1');
            $resume->execute([$disruptionId]);
            if ($resume->rowCount() !== 1) {
                throw new DomainException('That postponement is already inactive or no longer exists.');
            }
            $pdo->commit();
            $_SESSION['admin_flash'] = ['type' => 'success', 'text' => 'Sailings reopened for new bookings. Previously cancelled bookings remain cancelled.'];
        } elseif ($action === 'retry_disruption_emails') {
            $section = 'port-turnover';
            $disruptionId = filter_var($_POST['disruption_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($disruptionId === false) {
                throw new DomainException('Choose a valid postponement record.');
            }
            $emailCounts = sendDisruptionNotices($pdo, (int) $disruptionId, true);
            $_SESSION['admin_flash'] = [
                'type' => $emailCounts['failed'] > 0 ? 'error' : 'success',
                'text' => sprintf('Email retry complete: %d submitted and %d failed.', $emailCounts['submitted'], $emailCounts['failed']),
            ];
        } elseif ($action === 'change_role') {
            $section = 'users';
            $userId = filter_var($_POST['user_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $newRole = $_POST['role'] ?? '';
            $allowedRoles = ['passenger', 'port_staff', 'management', 'admin'];
            if ($userId === false || !is_string($newRole) || !in_array($newRole, $allowedRoles, true)) {
                throw new DomainException('Choose a valid user and role.');
            }

            $pdo->beginTransaction();
            $adminLocks = $pdo->query("SELECT id FROM users WHERE role = 'admin' FOR UPDATE")->fetchAll();
            $targetQuery = $pdo->prepare('SELECT id, role FROM users WHERE id = ? FOR UPDATE');
            $targetQuery->execute([$userId]);
            $target = $targetQuery->fetch();
            if (!$target) {
                throw new DomainException('That user account no longer exists.');
            }
            if (
                $target['role'] === 'admin'
                && $newRole !== 'admin'
                && (count($adminLocks) <= 1 || (int) $target['id'] === (int) $adminUser['id'])
            ) {
                throw new DomainException('You cannot remove the last admin or change your own admin role.');
            }
            $updateRole = $pdo->prepare('UPDATE users SET role = ? WHERE id = ?');
            $updateRole->execute([$newRole, $userId]);
            $pdo->commit();
            $_SESSION['admin_flash'] = ['type' => 'success', 'text' => 'User role updated.'];
        } elseif ($action === 'save_schedule') {
            $section = 'schedules';
            $route = $_POST['route'] ?? '';
            $rawTime = $_POST['departure_time'] ?? '';
            $vesselName = isset($_POST['vessel_name']) && is_string($_POST['vessel_name']) ? trim($_POST['vessel_name']) : '';
            $oldRoute = $_POST['old_route'] ?? '';
            $oldTime = $_POST['old_time'] ?? '';
            $rawTime = is_string($rawTime) ? $rawTime : '';
            $time = DateTimeImmutable::createFromFormat('!H:i', $rawTime);
            if (
                !is_string($route)
                || !validRoute($route)
                || !$time
                || $time->format('H:i') !== $rawTime
            ) {
                throw new DomainException('Choose a valid route and departure time.');
            }
            $assignedVessel = $pdo->prepare('SELECT vessel_name FROM vessels WHERE vessel_name = ? AND is_active = 1 LIMIT 1');
            $assignedVessel->execute([$vesselName]);
            if ($vesselName === '' || !$assignedVessel->fetchColumn()) {
                throw new DomainException('Choose an active vessel for this schedule.');
            }
            $departure = $time->format('g:i A');
            $isEdit = is_string($oldRoute) && $oldRoute !== '' && is_string($oldTime) && $oldTime !== '';
            $pdo->beginTransaction();
            if ($isEdit) {
                if (!validRoute($oldRoute) || !preg_match('/^(1[0-2]|[1-9]):[0-5][0-9] (AM|PM)$/', $oldTime)) {
                    throw new DomainException('The schedule being edited is invalid. Refresh and try again.');
                }
                $scheduleLock = $pdo->prepare(
                    'SELECT route_code
                     FROM route_schedules
                     WHERE route_code = ? AND departure_time = ?
                     FOR UPDATE'
                );
                $scheduleLock->execute([$oldRoute, $oldTime]);
                if (!$scheduleLock->fetch()) {
                    throw new DomainException('That schedule no longer exists.');
                }
                $activeBookingCheck = $pdo->prepare(
                    "SELECT COUNT(*)
                     FROM bookings
                     WHERE status IN ('pending', 'verified')
                       AND (
                           (route_code = ? AND departure_time = ?
                            AND STR_TO_DATE(CONCAT(travel_date, ' ', departure_time), '%Y-%m-%d %l:%i %p') >= NOW())
                           OR (
                               trip_type = 'round_trip'
                               AND (CASE route_code WHEN 'anilao-tingloy' THEN 'tingloy-anilao' ELSE 'anilao-tingloy' END) = ?
                               AND return_departure_time = ?
                               AND STR_TO_DATE(CONCAT(return_date, ' ', return_departure_time), '%Y-%m-%d %l:%i %p') >= NOW()
                           )
                       )"
                );
                $activeBookingCheck->execute([$oldRoute, $oldTime, $oldRoute, $oldTime]);
                if ((int) $activeBookingCheck->fetchColumn() > 0) {
                    throw new DomainException('This daily departure has future pending or verified bookings and cannot be changed.');
                }
                $save = $pdo->prepare(
                    'UPDATE route_schedules
                     SET route_code = ?, departure_time = ?, vessel_name = ?
                     WHERE route_code = ? AND departure_time = ?'
                );
                $save->execute([$route, $departure, $vesselName, $oldRoute, $oldTime]);
            } else {
                $save = $pdo->prepare(
                    'INSERT INTO route_schedules (route_code, departure_time, vessel_name) VALUES (?, ?, ?)'
                );
                $save->execute([$route, $departure, $vesselName]);
            }
            $pdo->commit();
            $_SESSION['admin_flash'] = ['type' => 'success', 'text' => $isEdit ? 'Schedule updated.' : 'Schedule added.'];
        } elseif ($action === 'delete_schedule') {
            $section = 'schedules';
            $route = $_POST['route'] ?? '';
            $departure = $_POST['departure_time'] ?? '';
            if (!is_string($route) || !validRoute($route) || !is_string($departure)) {
                throw new DomainException('Choose a valid schedule.');
            }
            $pdo->beginTransaction();
            $scheduleLock = $pdo->prepare(
                'SELECT route_code
                 FROM route_schedules
                 WHERE route_code = ? AND departure_time = ?
                 FOR UPDATE'
            );
            $scheduleLock->execute([$route, $departure]);
            if (!$scheduleLock->fetch()) {
                throw new DomainException('That schedule no longer exists.');
            }
            $activeBookingCheck = $pdo->prepare(
                "SELECT COUNT(*)
                 FROM bookings
                 WHERE status IN ('pending', 'verified')
                   AND (
                       (route_code = ? AND departure_time = ?
                        AND STR_TO_DATE(CONCAT(travel_date, ' ', departure_time), '%Y-%m-%d %l:%i %p') >= NOW())
                       OR (
                           trip_type = 'round_trip'
                           AND (CASE route_code WHEN 'anilao-tingloy' THEN 'tingloy-anilao' ELSE 'anilao-tingloy' END) = ?
                           AND return_departure_time = ?
                           AND STR_TO_DATE(CONCAT(return_date, ' ', return_departure_time), '%Y-%m-%d %l:%i %p') >= NOW()
                       )
                   )"
            );
            $activeBookingCheck->execute([$route, $departure, $route, $departure]);
            if ((int) $activeBookingCheck->fetchColumn() > 0) {
                throw new DomainException('This daily departure has future pending or verified bookings and cannot be deleted.');
            }
            $delete = $pdo->prepare(
                'DELETE FROM route_schedules WHERE route_code = ? AND departure_time = ?'
            );
            $delete->execute([$route, $departure]);
            $pdo->commit();
            $_SESSION['admin_flash'] = ['type' => 'success', 'text' => 'Schedule deleted.'];
        } elseif ($action === 'save_vessel') {
            $section = 'vessels';
            $vesselId = filter_var($_POST['vessel_id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $name = isset($_POST['vessel_name']) && is_string($_POST['vessel_name'])
                ? trim($_POST['vessel_name'])
                : '';
            $capacity = filter_var($_POST['seat_capacity'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 1000]]);
            $active = isset($_POST['is_active']) && $_POST['is_active'] === '1' ? 1 : 0;
            if ($name === '' || mb_strlen($name) > 50 || $capacity === false) {
                throw new DomainException('Enter a vessel name and capacity from 1 to 1000 seats.');
            }
            $newVesselImagePath = receiveVesselImageUpload($vesselId === false || $vesselId === null);

            $pdo->beginTransaction();
            if ($vesselId === false || $vesselId === null) {
                $insert = $pdo->prepare(
                    'INSERT INTO vessels (vessel_name, seat_capacity, image_path, is_active) VALUES (?, ?, ?, ?)'
                );
                $insert->execute([$name, $capacity, $newVesselImagePath, $active]);
            } else {
                $vesselLock = $pdo->prepare('SELECT vessel_name, image_path FROM vessels WHERE id = ? FOR UPDATE');
                $vesselLock->execute([$vesselId]);
                $lockedVessel = $vesselLock->fetch();
                if (!is_array($lockedVessel)) {
                    throw new DomainException('That vessel no longer exists.');
                }
                $oldName = (string) $lockedVessel['vessel_name'];
                $previousVesselImagePath = is_string($lockedVessel['image_path']) ? $lockedVessel['image_path'] : null;
                if ($oldName !== $name) {
                    $duplicate = $pdo->prepare('SELECT COUNT(*) FROM vessels WHERE vessel_name = ? AND id <> ?');
                    $duplicate->execute([$name, $vesselId]);
                    if ((int) $duplicate->fetchColumn() > 0) {
                        throw new DomainException('A vessel already uses that name.');
                    }
                    $references = $pdo->prepare(
                        'SELECT COUNT(*)
                         FROM bookings
                         WHERE vessel_name = ? OR return_vessel_name = ?'
                    );
                    $references->execute([$oldName, $oldName]);
                    if ((int) $references->fetchColumn() > 0) {
                        throw new DomainException('This vessel has booking history and cannot be renamed.');
                    }
                    $inventoryRename = $pdo->prepare('UPDATE trip_inventory SET vessel_name = ? WHERE vessel_name = ?');
                    $inventoryRename->execute([$name, $oldName]);
                    $scheduleRename = $pdo->prepare('UPDATE route_schedules SET vessel_name = ? WHERE vessel_name = ?');
                    $scheduleRename->execute([$name, $oldName]);
                }

                if ($active === 0) {
                    $assignedSchedules = $pdo->prepare('SELECT COUNT(*) FROM route_schedules WHERE vessel_name = ?');
                    $assignedSchedules->execute([$name]);
                    if ((int) $assignedSchedules->fetchColumn() > 0) {
                        throw new DomainException('This vessel is assigned to daily schedules. Reassign those schedules before deactivating it.');
                    }
                    $upcomingBookings = $pdo->prepare(
                        "SELECT COUNT(*)
                         FROM bookings
                         WHERE status IN ('pending', 'verified')
                           AND (
                               (vessel_name = ? AND travel_date >= CURDATE())
                               OR (return_vessel_name = ? AND return_date >= CURDATE())
                           )"
                    );
                    $upcomingBookings->execute([$name, $name]);
                    if ((int) $upcomingBookings->fetchColumn() > 0) {
                        throw new DomainException('This vessel has upcoming bookings and cannot be deactivated yet.');
                    }
                }

                $inventoryRows = $pdo->prepare(
                    'SELECT id, seat_capacity, seats_available
                     FROM trip_inventory
                     WHERE vessel_name = ? AND travel_date >= CURDATE()
                     FOR UPDATE'
                );
                $inventoryRows->execute([$name]);
                $updates = [];
                foreach ($inventoryRows->fetchAll() as $inventory) {
                    $reservedSeats = max(0, (int) $inventory['seat_capacity'] - (int) $inventory['seats_available']);
                    if ($capacity < $reservedSeats) {
                        throw new DomainException(
                            'Capacity cannot be lower than the ' . $reservedSeats . ' seats already reserved on an upcoming sailing.'
                        );
                    }
                    $updates[] = [(int) $inventory['id'], $capacity, $capacity - $reservedSeats];
                }
                if ($newVesselImagePath !== null) {
                    $vesselUpdate = $pdo->prepare(
                        'UPDATE vessels SET vessel_name = ?, seat_capacity = ?, image_path = ?, is_active = ? WHERE id = ?'
                    );
                    $vesselUpdate->execute([$name, $capacity, $newVesselImagePath, $active, $vesselId]);
                } else {
                    $vesselUpdate = $pdo->prepare(
                        'UPDATE vessels SET vessel_name = ?, seat_capacity = ?, is_active = ? WHERE id = ?'
                    );
                    $vesselUpdate->execute([$name, $capacity, $active, $vesselId]);
                }
                $inventoryUpdate = $pdo->prepare(
                    'UPDATE trip_inventory SET seat_capacity = ?, seats_available = ? WHERE id = ?'
                );
                foreach ($updates as [$inventoryId, $newCapacity, $newAvailable]) {
                    $inventoryUpdate->execute([$newCapacity, $newAvailable, $inventoryId]);
                }
            }
            $pdo->commit();
            if ($newVesselImagePath !== null) {
                deleteVesselImageFile($previousVesselImagePath);
            }
            $_SESSION['admin_flash'] = ['type' => 'success', 'text' => 'Vessel saved.'];
        } else {
            throw new DomainException('Unknown admin action.');
        }
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        deleteVesselImageFile($newVesselImagePath);
        if ($exception instanceof DomainException) {
            $_SESSION['admin_flash'] = ['type' => 'error', 'text' => $exception->getMessage()];
        } elseif ($exception instanceof PDOException && $exception->getCode() === '23000') {
            $_SESSION['admin_flash'] = ['type' => 'error', 'text' => 'That record already exists. Check the name or departure time.'];
        } else {
            error_log('E-tawid admin action failed: ' . $exception->getMessage());
            $_SESSION['admin_flash'] = ['type' => 'error', 'text' => 'The change could not be completed. Check the server log and try again.'];
        }
    }
    adminRedirect($section);
}

$anilaoOrigin = 'Anilao';
$portTurnoverLoadError = '';
$serviceDisruptions = [];
$serviceDisruptionLoadError = '';
if ($isAdmin) {
    try {
        $anilaoOrigin = etawidAnilaoOrigin($pdo);
    } catch (Throwable $exception) {
        error_log('E-tawid port turnover setting could not be loaded: ' . $exception->getMessage());
        $portTurnoverLoadError = 'Port turnover is not set up yet. Run db/port-turnover.sql in phpMyAdmin on the E-tawid database.';
    }
}
if ($isAdmin && $adminPage === 'admin-port-turnover.php') {
    try {
        $serviceDisruptions = $pdo->query(
            "SELECT disruption.id, disruption.travel_date, disruption.reason, disruption.is_active, disruption.created_at,
                    COALESCE(SUM(notice.id IS NOT NULL), 0) AS cancelled_bookings,
                    COALESCE(SUM(notice.notification_status = 'submitted'), 0) AS emails_submitted,
                    COALESCE(SUM(notice.notification_status = 'failed'), 0) AS emails_failed
             FROM service_disruptions AS disruption
             LEFT JOIN service_disruption_bookings AS notice ON notice.disruption_id = disruption.id
             GROUP BY disruption.id
             ORDER BY disruption.travel_date DESC
             LIMIT 30"
        )->fetchAll();
    } catch (Throwable $exception) {
        error_log('E-tawid sailing postponements could not be loaded: ' . $exception->getMessage());
        $serviceDisruptionLoadError = 'Sailing postponements are not set up yet. Run db/service-disruptions.sql in phpMyAdmin on the E-tawid database.';
    }
}

$totalUsers = 0;
$dashboardMonth = isset($_GET['dashboard_month']) && is_string($_GET['dashboard_month'])
    ? $_GET['dashboard_month']
    : date('Y-m');
if (
    preg_match('/^\d{4}-(0[1-9]|1[0-2])$/D', $dashboardMonth) !== 1
    || !checkdate((int) substr($dashboardMonth, 5, 2), 1, (int) substr($dashboardMonth, 0, 4))
) {
    $dashboardMonth = date('Y-m');
}
$dashboardMonthStart = new DateTimeImmutable($dashboardMonth . '-01');
$dashboardStartDate = $dashboardMonthStart->format('Y-m-d');
$dashboardEndDate = $dashboardMonthStart->modify('+1 month')->format('Y-m-d');
$dashboardDaysInMonth = (int) $dashboardMonthStart->format('t');
$dashboardWeekCount = (int) ceil($dashboardDaysInMonth / 7);
$dashboardWeek = isset($_GET['dashboard_week']) && is_string($_GET['dashboard_week'])
    ? filter_var($_GET['dashboard_week'], FILTER_VALIDATE_INT)
    : false;
if ($dashboardWeek === false || $dashboardWeek < 1 || $dashboardWeek > $dashboardWeekCount) {
    $dashboardWeek = 1;
}
$dashboardWeekStart = $dashboardMonthStart->modify('+' . (($dashboardWeek - 1) * 7) . ' days');
$dashboardWeekEnd = $dashboardWeekStart->modify('+7 days');
$dashboardStatusLabels = [
    'pending' => 'Pending',
    'verified' => 'Verified',
    'on_board' => 'On board',
    'cancelled' => 'Cancelled',
];
$dashboardColors = ['#102f5e', '#00c8ff', '#28a67a', '#f0a642'];
$dashboardMetrics = ['bookings' => 0, 'passengers' => 0, 'on_board' => 0];
$dashboardClassifications = ['Regular' => 0, 'Student' => 0, 'Senior Citizen' => 0, 'Children' => 0];
$dashboardClassificationColors = array_combine(array_keys($dashboardClassifications), $dashboardColors);
$dashboardStatusColors = array_combine(array_keys($dashboardStatusLabels), $dashboardColors);
$dashboardRoutes = [
    'anilao-tingloy' => 0,
    'tingloy-anilao' => 0,
];
$dashboardWeekdays = [
    'Monday' => 0,
    'Tuesday' => 0,
    'Wednesday' => 0,
    'Thursday' => 0,
    'Friday' => 0,
    'Saturday' => 0,
    'Sunday' => 0,
];
$dashboardWeeklyBookings = array_fill_keys(range(1, $dashboardWeekCount), 0);
$dashboardStatusDistribution = [
    'pending' => 0,
    'confirmed' => 0,
    'cancelled' => 0,
    'expired' => 0,
];
$dashboardStatusDistributionLabels = [
    'pending' => 'Pending',
    'confirmed' => 'Confirmed',
    'cancelled' => 'Cancelled',
    'expired' => 'Expired',
];
$dashboardStatusDistributionColors = [
    'pending' => '#102f5e',
    'confirmed' => '#00c8ff',
    'cancelled' => '#f0a642',
    'expired' => '#8795a7',
];
$dashboardDailyPassengers = [];
$dashboardDepartureDemand = [];
$users = [];
$schedules = [];
$vessels = [];
$bookings = [];
$loadError = '';
$search = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
$userSearch = isset($_GET['user_q']) && is_string($_GET['user_q']) ? trim($_GET['user_q']) : '';
$bookingStatus = isset($_GET['booking_status']) && is_string($_GET['booking_status'])
    ? $_GET['booking_status']
    : '';
$allowedBookingStatuses = ['pending', 'verified', 'on_board', 'cancelled'];
if (!in_array($bookingStatus, $allowedBookingStatuses, true)) {
    $bookingStatus = '';
}

if ($isAdmin) {
    try {
        $totalUsers = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();

        $bookingSummaryQuery = $pdo->prepare(
            'SELECT COUNT(*) AS bookings
             FROM bookings
             WHERE travel_date >= ? AND travel_date < ?'
        );
        $bookingSummaryQuery->execute([$dashboardStartDate, $dashboardEndDate]);
        $dashboardMetrics['bookings'] = (int) $bookingSummaryQuery->fetchColumn();

        $passengerSummaryQuery = $pdo->prepare(
            "SELECT COUNT(*) AS passengers,
                    COALESCE(SUM(passenger.ticket_status = 'on_board'), 0) AS on_board
             FROM booking_passengers AS passenger
             JOIN bookings AS booking ON booking.id = passenger.booking_id
             WHERE booking.travel_date >= ? AND booking.travel_date < ?
               AND booking.status NOT IN ('cancelled', 'expired')"
        );
        $passengerSummaryQuery->execute([$dashboardStartDate, $dashboardEndDate]);
        $passengerSummary = $passengerSummaryQuery->fetch();
        $dashboardMetrics['passengers'] = (int) $passengerSummary['passengers'];
        $dashboardMetrics['on_board'] = (int) $passengerSummary['on_board'];

        $classificationQuery = $pdo->prepare(
            "SELECT passenger.classification, COUNT(*) AS total
             FROM booking_passengers AS passenger
             JOIN bookings AS booking ON booking.id = passenger.booking_id
             WHERE booking.travel_date >= ? AND booking.travel_date < ?
               AND booking.status NOT IN ('cancelled', 'expired')
             GROUP BY passenger.classification"
        );
        $classificationQuery->execute([$dashboardStartDate, $dashboardEndDate]);
        $classificationRows = $classificationQuery->fetchAll();
        $classificationLabels = [
            'regular' => 'Regular',
            'student' => 'Student',
            'senior_citizen' => 'Senior Citizen',
            'children' => 'Children',
        ];
        foreach ($classificationRows as $row) {
            $classification = $classificationLabels[$row['classification']] ?? null;
            if ($classification !== null) {
                $dashboardClassifications[$classification] = (int) $row['total'];
            }
        }

        $bookingStatusQuery = $pdo->prepare(
            "SELECT CASE
                        WHEN status IN ('verified', 'on_board') THEN 'confirmed'
                        ELSE status
                    END AS status_group,
                    COUNT(*) AS total
             FROM bookings
             WHERE travel_date >= ? AND travel_date < ?
             GROUP BY status_group"
        );
        $bookingStatusQuery->execute([$dashboardStartDate, $dashboardEndDate]);
        foreach ($bookingStatusQuery->fetchAll() as $row) {
            if (array_key_exists($row['status_group'], $dashboardStatusDistribution)) {
                $dashboardStatusDistribution[$row['status_group']] = (int) $row['total'];
            }
        }

        $routeBookingsQuery = $pdo->prepare(
            'SELECT route_code, COUNT(*) AS total
             FROM bookings
             WHERE travel_date >= ? AND travel_date < ?
             GROUP BY route_code'
        );
        $routeBookingsQuery->execute([$dashboardStartDate, $dashboardEndDate]);
        foreach ($routeBookingsQuery->fetchAll() as $row) {
            if (array_key_exists($row['route_code'], $dashboardRoutes)) {
                $dashboardRoutes[$row['route_code']] = (int) $row['total'];
            }
        }

        $weekdayLabels = array_keys($dashboardWeekdays);
        $weekdayQuery = $pdo->prepare(
            'SELECT WEEKDAY(travel_date) AS weekday, COUNT(*) AS total
             FROM bookings
             WHERE travel_date >= ? AND travel_date < ?
             GROUP BY weekday'
        );
        $weekdayQuery->execute([$dashboardStartDate, $dashboardEndDate]);
        foreach ($weekdayQuery->fetchAll() as $row) {
            $weekday = (int) $row['weekday'];
            if (isset($weekdayLabels[$weekday])) {
                $dashboardWeekdays[$weekdayLabels[$weekday]] = (int) $row['total'];
            }
        }

        $weeklyQuery = $pdo->prepare(
            'SELECT FLOOR((DAYOFMONTH(travel_date) - 1) / 7) + 1 AS week_of_month,
                    COUNT(*) AS total
             FROM bookings
             WHERE travel_date >= ? AND travel_date < ?
             GROUP BY week_of_month'
        );
        $weeklyQuery->execute([$dashboardStartDate, $dashboardEndDate]);
        foreach ($weeklyQuery->fetchAll() as $row) {
            $week = (int) $row['week_of_month'];
            if (array_key_exists($week, $dashboardWeeklyBookings)) {
                $dashboardWeeklyBookings[$week] = (int) $row['total'];
            }
        }

        $dailyPassengersQuery = $pdo->prepare(
            "SELECT sailing.travel_date, SUM(sailing.passenger_count) AS total
             FROM (
                 SELECT travel_date, passenger_count
                 FROM bookings
                 WHERE status NOT IN ('cancelled', 'expired')
                   AND travel_date >= ? AND travel_date < ?
                 UNION ALL
                 SELECT return_date AS travel_date, passenger_count
                 FROM bookings
                 WHERE trip_type = 'round_trip' AND status NOT IN ('cancelled', 'expired')
                   AND return_date >= ? AND return_date < ?
             ) AS sailing
             WHERE sailing.travel_date >= ? AND sailing.travel_date < ?
             GROUP BY sailing.travel_date
             ORDER BY sailing.travel_date"
        );
        $dailyPassengersQuery->execute([
            $dashboardWeekStart->format('Y-m-d'),
            $dashboardWeekEnd->format('Y-m-d'),
            $dashboardWeekStart->format('Y-m-d'),
            $dashboardWeekEnd->format('Y-m-d'),
            $dashboardStartDate,
            $dashboardEndDate,
        ]);
        foreach ($dailyPassengersQuery->fetchAll() as $row) {
            $dashboardDailyPassengers[$row['travel_date']] = (int) $row['total'];
        }

        $departureDemandQuery = $pdo->prepare(
            "SELECT schedule.route_code, schedule.departure_time,
                    COALESCE(demand.passengers, 0) AS passengers
             FROM route_schedules AS schedule
             LEFT JOIN (
                 SELECT sailing.route_code, sailing.departure_time,
                        SUM(sailing.passenger_count) AS passengers
                 FROM (
                     SELECT route_code, travel_date, departure_time, passenger_count
                     FROM bookings
                     WHERE status NOT IN ('cancelled', 'expired')
                       AND travel_date >= ? AND travel_date < ?
                     UNION ALL
                     SELECT CASE route_code
                                WHEN 'anilao-tingloy' THEN 'tingloy-anilao'
                                ELSE 'anilao-tingloy'
                            END AS route_code,
                            return_date AS travel_date,
                            return_departure_time AS departure_time,
                            passenger_count
                     FROM bookings
                     WHERE trip_type = 'round_trip' AND status NOT IN ('cancelled', 'expired')
                       AND return_date >= ? AND return_date < ?
                 ) AS sailing
                 GROUP BY sailing.route_code, sailing.departure_time
             ) AS demand
               ON demand.route_code = schedule.route_code
              AND demand.departure_time = schedule.departure_time
             ORDER BY passengers DESC, schedule.route_code,
                      STR_TO_DATE(schedule.departure_time, '%l:%i %p')"
        );
        $departureDemandQuery->execute([
            $dashboardStartDate,
            $dashboardEndDate,
            $dashboardStartDate,
            $dashboardEndDate,
        ]);
        $dashboardDepartureDemand = $departureDemandQuery->fetchAll();

        $userQuery = $pdo->prepare(
            'SELECT id, full_name, email, phone, role
             FROM users
             WHERE (? = \'\'
                    OR full_name LIKE ?
                    OR email LIKE ?
                    OR phone LIKE ?)
             ORDER BY full_name, id
             LIMIT 500'
        );
        $userWildcard = '%' . $userSearch . '%';
        $userQuery->execute([$userSearch, $userWildcard, $userWildcard, $userWildcard]);
        $users = $userQuery->fetchAll();
        $schedules = $pdo->query(
            "SELECT schedule.route_code, schedule.departure_time, schedule.vessel_name,
                    (SELECT COUNT(*)
                     FROM bookings AS booking
                     WHERE booking.status IN ('pending', 'verified')
                       AND (
                           (booking.route_code = schedule.route_code
                            AND booking.departure_time = schedule.departure_time
                            AND STR_TO_DATE(CONCAT(booking.travel_date, ' ', booking.departure_time), '%Y-%m-%d %l:%i %p') >= NOW())
                           OR (
                               booking.trip_type = 'round_trip'
                               AND (CASE booking.route_code WHEN 'anilao-tingloy' THEN 'tingloy-anilao' ELSE 'anilao-tingloy' END) = schedule.route_code
                               AND booking.return_departure_time = schedule.departure_time
                               AND STR_TO_DATE(CONCAT(booking.return_date, ' ', booking.return_departure_time), '%Y-%m-%d %l:%i %p') >= NOW()
                           )
                       )) AS active_booking_count
             FROM route_schedules AS schedule
             ORDER BY schedule.route_code, STR_TO_DATE(schedule.departure_time, '%l:%i %p')"
        )->fetchAll();
        $vessels = $pdo->query(
            "SELECT vessel.id, vessel.vessel_name, vessel.seat_capacity, vessel.image_path, vessel.is_active,
                    (SELECT COUNT(*)
                     FROM bookings AS booking
                     WHERE booking.status IN ('pending', 'verified')
                       AND (
                           (booking.vessel_name = vessel.vessel_name AND booking.travel_date >= CURDATE())
                           OR (booking.return_vessel_name = vessel.vessel_name AND booking.return_date >= CURDATE())
                       )) AS upcoming_booking_count,
                    (SELECT COALESCE(MAX(inventory.seat_capacity - inventory.seats_available), 0)
                     FROM trip_inventory AS inventory
                     WHERE inventory.vessel_name = vessel.vessel_name
                       AND inventory.travel_date >= CURDATE()) AS reserved_seat_floor
             FROM vessels AS vessel
             ORDER BY vessel.is_active DESC, vessel.vessel_name"
        )->fetchAll();

        $bookingSql = 'SELECT booking.id, booking.booking_code, booking.route_code, booking.trip_type, booking.travel_date, booking.departure_time,
                              vessel_name, return_date, return_departure_time, return_vessel_name,
                              passenger_count, lead_name, phone, email, booking.status, booking.created_at
                       FROM bookings AS booking';
        $conditions = [];
        $parameters = [];
        if ($search !== '') {
            $conditions[] = '(booking.booking_code LIKE ? OR booking.lead_name LIKE ? OR booking.phone LIKE ? OR booking.email LIKE ?)';
            $wildcard = '%' . $search . '%';
            array_push($parameters, $wildcard, $wildcard, $wildcard, $wildcard);
        }
        if ($bookingStatus !== '') {
            $conditions[] = 'booking.status = ?';
            $parameters[] = $bookingStatus;
        }
        if ($conditions) {
            $bookingSql .= ' WHERE ' . implode(' AND ', $conditions);
        }
        $bookingSql .= ' ORDER BY booking.created_at DESC, booking.id DESC LIMIT 500';
        $bookingQuery = $pdo->prepare($bookingSql);
        $bookingQuery->execute($parameters);
        $bookings = $bookingQuery->fetchAll();
    } catch (Throwable $exception) {
        error_log('E-tawid admin dashboard loading failed: ' . $exception->getMessage());
        $loadError = 'Admin records could not be loaded. Confirm the admin dashboard database migration has been applied.';
    }
}

$analyticsData = [
    'trends' => [],
    'routes' => [],
    'statuses' => [],
    'classifications' => [],
    'schedules' => [],
    'weekdays' => [],
];
$analyticsFrom = isset($_GET['date_from']) && is_string($_GET['date_from']) ? trim($_GET['date_from']) : '';
$analyticsTo = isset($_GET['date_to']) && is_string($_GET['date_to']) ? trim($_GET['date_to']) : '';
$analyticsRoute = isset($_GET['route']) && is_string($_GET['route']) ? $_GET['route'] : '';
$analyticsStatus = isset($_GET['status']) && is_string($_GET['status']) ? $_GET['status'] : '';
$analyticsClassification = isset($_GET['classification']) && is_string($_GET['classification']) ? $_GET['classification'] : '';
$analyticsWeekday = isset($_GET['weekday']) && is_string($_GET['weekday']) ? $_GET['weekday'] : '';
$trendInterval = isset($_GET['trend_interval']) && is_string($_GET['trend_interval']) ? $_GET['trend_interval'] : 'month';
$totalPassengerAccounts = 0;
$totalSchedules = 0;
$analyticsFilterNotice = '';
$dashboardMetrics = ['total' => 0, 'confirmed' => 0, 'pending' => 0, 'cancelled' => 0, 'expired' => 0];
$allowedAnalyticsStatuses = ['pending', 'confirmed', 'cancelled', 'expired'];
$allowedClassifications = ['regular', 'student', 'senior_citizen', 'children'];
$trendIntervals = ['day', 'week', 'month', 'year'];
$validDate = static function (string $value): bool {
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    return $date !== false && $date->format('Y-m-d') === $value;
};
if ($analyticsFrom !== '' && !$validDate($analyticsFrom)) {
    $analyticsFrom = '';
    $analyticsFilterNotice = 'The start date was invalid and has been cleared.';
}
if ($analyticsTo !== '' && !$validDate($analyticsTo)) {
    $analyticsTo = '';
    $analyticsFilterNotice = 'The end date was invalid and has been cleared.';
}
if ($analyticsFrom !== '' && $analyticsTo !== '' && $analyticsFrom > $analyticsTo) {
    $analyticsFrom = '';
    $analyticsTo = '';
    $analyticsFilterNotice = 'The date range was reversed and has been cleared.';
}
if (!validRoute($analyticsRoute)) {
    $analyticsRoute = '';
}
if (!in_array($analyticsStatus, $allowedAnalyticsStatuses, true)) {
    $analyticsStatus = '';
}
if (!in_array($analyticsClassification, $allowedClassifications, true)) {
    $analyticsClassification = '';
}
if (!preg_match('/^[0-6]$/D', $analyticsWeekday)) {
    $analyticsWeekday = '';
}
if (!in_array($trendInterval, $trendIntervals, true)) {
    $trendInterval = 'month';
}
$analyticsStatusSql = "CASE
    WHEN b.status = 'cancelled' THEN 'cancelled'
    WHEN b.status = 'expired' THEN 'expired'
    WHEN b.status = 'pending' AND STR_TO_DATE(CONCAT(b.travel_date, ' ', b.departure_time), '%Y-%m-%d %l:%i %p') <= NOW() THEN 'expired'
    WHEN b.status = 'pending' THEN 'pending'
    WHEN b.status IN ('verified', 'on_board') THEN 'confirmed'
    ELSE 'pending'
END";
$analyticsConditions = [];
$analyticsParameters = [];
if ($analyticsFrom !== '') {
                $analyticsConditions[] = 'b.travel_date >= ?';
                $analyticsParameters[] = $analyticsFrom;
}
if ($analyticsTo !== '') {
                $analyticsConditions[] = 'b.travel_date < DATE_ADD(?, INTERVAL 1 DAY)';
    $analyticsParameters[] = $analyticsTo;
}
if ($analyticsRoute !== '') {
    $analyticsConditions[] = 'b.route_code = ?';
    $analyticsParameters[] = $analyticsRoute;
}
if ($analyticsStatus !== '') {
    $analyticsConditions[] = $analyticsStatusSql . ' = ?';
    $analyticsParameters[] = $analyticsStatus;
}
if ($analyticsClassification !== '') {
    $analyticsConditions[] = 'EXISTS (
        SELECT 1 FROM booking_passengers AS selected_passenger
        WHERE selected_passenger.booking_id = b.id AND selected_passenger.classification = ?
    )';
    $analyticsParameters[] = $analyticsClassification;
}
if ($analyticsWeekday !== '') {
    $analyticsConditions[] = 'WEEKDAY(b.created_at) = ?';
    $analyticsParameters[] = (int) $analyticsWeekday;
}
$analyticsWhereSql = $analyticsConditions ? implode(' AND ', $analyticsConditions) : '1 = 1';
if (($_GET['action'] ?? '') === 'summary') {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    if (!$isAdmin) {
        http_response_code(403);
        echo json_encode(['error' => 'Unauthorized']);
        exit;
    }
    try {
        $summaryStatement = $pdo->prepare(
            "SELECT COUNT(*) AS total,
                COALESCE(SUM(($analyticsStatusSql) = 'confirmed'), 0) AS confirmed,
                COALESCE(SUM(($analyticsStatusSql) = 'pending'), 0) AS pending,
                COALESCE(SUM(($analyticsStatusSql) = 'cancelled'), 0) AS cancelled,
                COALESCE(SUM(($analyticsStatusSql) = 'expired'), 0) AS expired
             FROM bookings AS b WHERE $analyticsWhereSql"
        );
        $summaryStatement->execute($analyticsParameters);
        $summary = array_map('intval', $summaryStatement->fetch(PDO::FETCH_ASSOC));
        $expiredTicketQuery = $pdo->prepare(
            "SELECT COUNT(*)
             FROM booking_passengers AS passenger_ticket
             JOIN bookings AS b ON b.id = passenger_ticket.booking_id
             WHERE passenger_ticket.ticket_status = 'expired'
               AND $analyticsWhereSql"
        );
        $expiredTicketQuery->execute($analyticsParameters);
        $summary['expired_tickets'] = (int) $expiredTicketQuery->fetchColumn();
        $summary['passengers'] = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'passenger'")->fetchColumn();
        if ($analyticsRoute !== '') {
            $scheduleStatement = $pdo->prepare('SELECT COUNT(*) FROM route_schedules WHERE route_code = ?');
            $scheduleStatement->execute([$analyticsRoute]);
            $summary['schedules'] = (int) $scheduleStatement->fetchColumn();
        } else {
            $summary['schedules'] = (int) $pdo->query('SELECT COUNT(*) FROM route_schedules')->fetchColumn();
        }
        echo json_encode($summary, JSON_THROW_ON_ERROR);
    } catch (Throwable $exception) {
        http_response_code(500);
        echo json_encode(['error' => 'Summary unavailable']);
    }
    exit;
}


if ($isAdmin) {
    try {
        $dashboardSummaryQuery = $pdo->prepare(
            "SELECT COUNT(*) AS total,
                    COALESCE(SUM(($analyticsStatusSql) = 'confirmed'), 0) AS confirmed,
                    COALESCE(SUM(($analyticsStatusSql) = 'pending'), 0) AS pending,
                    COALESCE(SUM(($analyticsStatusSql) = 'cancelled'), 0) AS cancelled,
                    COALESCE(SUM(($analyticsStatusSql) = 'expired'), 0) AS expired
             FROM bookings AS b
             WHERE $analyticsWhereSql"
        );
        $dashboardSummaryQuery->execute($analyticsParameters);
        $dashboardMetrics = array_map('intval', $dashboardSummaryQuery->fetch());
        $expiredTicketQuery = $pdo->prepare(
            "SELECT COUNT(*)
             FROM booking_passengers AS passenger_ticket
             JOIN bookings AS b ON b.id = passenger_ticket.booking_id
             WHERE passenger_ticket.ticket_status = 'expired'
               AND $analyticsWhereSql"
        );
        $expiredTicketQuery->execute($analyticsParameters);
        $dashboardMetrics['expired_tickets'] = (int) $expiredTicketQuery->fetchColumn();

        $registeredPassengersQuery = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'passenger'");
        $totalPassengerAccounts = (int) $registeredPassengersQuery->fetchColumn();
        $scheduleSql = 'SELECT COUNT(*) FROM route_schedules';
        if ($analyticsRoute !== '') {
            $scheduleCount = $pdo->prepare('SELECT COUNT(*) FROM route_schedules WHERE route_code = ?');
            $scheduleCount->execute([$analyticsRoute]);
            $totalSchedules = (int) $scheduleCount->fetchColumn();
        } else {
            $totalSchedules = (int) $pdo->query($scheduleSql)->fetchColumn();
        }

        $trendExpressions = [
                        'day' => 'DATE(b.travel_date)',
            'week' => "DATE_SUB(DATE(b.travel_date), INTERVAL WEEKDAY(b.travel_date) DAY)",
            'month' => "DATE_FORMAT(b.travel_date, '%Y-%m-01')",
            'year' => "DATE_FORMAT(b.travel_date, '%Y-01-01')",
];


$trendQuery = $pdo->prepare(
            "SELECT {$trendExpressions[$trendInterval]} AS period, COUNT(*) AS total
             FROM bookings AS b
             WHERE $analyticsWhereSql
             GROUP BY period
             ORDER BY period"
        );
        $trendQuery->execute($analyticsParameters);
        foreach ($trendQuery->fetchAll() as $row) {
            $period = new DateTimeImmutable((string) $row['period']);
            $format = ['day' => 'M j, Y', 'week' => 'M j, Y', 'month' => 'M Y', 'year' => 'Y'][$trendInterval];
            $analyticsData['trends'][] = [
                'label' => $period->format($format),
                'start' => $period->format('Y-m-d'),
                'end' => $period->modify(match ($trendInterval) {
                    'day' => '+1 day',
                    'week' => '+6 days',
                    'month' => '+1 month -1 day',
                    'year' => '+1 year -1 day',
                })->format('Y-m-d'),
                'value' => (int) $row['total'],
            ];
        }

        $analyticsData['routes'] = [
            ['key' => 'anilao-tingloy', 'label' => routeName('anilao-tingloy', $anilaoOrigin), 'value' => 0],
            ['key' => 'tingloy-anilao', 'label' => routeName('tingloy-anilao', $anilaoOrigin), 'value' => 0],
        ];
        $routeQuery = $pdo->prepare(
            "SELECT b.route_code, COUNT(*) AS total
             FROM bookings AS b
             WHERE $analyticsWhereSql
             GROUP BY b.route_code"
        );
        $routeQuery->execute($analyticsParameters);
        foreach ($routeQuery->fetchAll() as $row) {
            foreach ($analyticsData['routes'] as &$routeRow) {
                if ($routeRow['key'] === $row['route_code']) {
                    $routeRow['value'] = (int) $row['total'];
                    break;
                }
            }
            unset($routeRow);
        }

        $statusQuery = $pdo->prepare(
            "SELECT ($analyticsStatusSql) AS status_group, COUNT(*) AS total
             FROM bookings AS b
             WHERE $analyticsWhereSql
             GROUP BY status_group"
        );
        $statusQuery->execute($analyticsParameters);
        $statusLabels = [
            'pending' => 'Pending Approval',
            'confirmed' => 'Confirmed',
            'cancelled' => 'Cancelled',
            'expired' => 'Expired',
        ];
        foreach ($statusLabels as $key => $label) {
            $analyticsData['statuses'][] = ['key' => $key, 'label' => $label, 'value' => 0];
        }
        foreach ($statusQuery->fetchAll() as $row) {
            foreach ($analyticsData['statuses'] as &$statusRow) {
                if ($statusRow['key'] === $row['status_group']) {
                    $statusRow['value'] = (int) $row['total'];
                    break;
                }
            }
            unset($statusRow);
        }

        $classificationQuery = $pdo->prepare(
            "SELECT p.classification, COUNT(*) AS total
             FROM booking_passengers AS p
             JOIN bookings AS b ON b.id = p.booking_id
             WHERE $analyticsWhereSql
               " . ($analyticsClassification !== '' ? 'AND p.classification = ?' : '') . "
             GROUP BY p.classification"
        );
        $classificationQuery->execute(
            $analyticsClassification === ''
                ? $analyticsParameters
                : array_merge($analyticsParameters, [$analyticsClassification])
        );
        $classificationLabels = [
            'regular' => 'Regular',
            'student' => 'Student',
            'senior_citizen' => 'Senior Citizen',
            'children' => 'Children',
        ];
        foreach ($classificationLabels as $key => $label) {
            $analyticsData['classifications'][] = ['key' => $key, 'label' => $label, 'value' => 0];
        }
        foreach ($classificationQuery->fetchAll() as $row) {
            foreach ($analyticsData['classifications'] as &$classificationRow) {
                if ($classificationRow['key'] === $row['classification']) {
                    $classificationRow['value'] = (int) $row['total'];
                    break;
                }
            }
            unset($classificationRow);
        }

        $weekdayQuery = $pdo->prepare(
            "SELECT WEEKDAY(b.created_at) AS weekday, COUNT(*) AS total
             FROM bookings AS b
             WHERE $analyticsWhereSql
             GROUP BY weekday"
        );
        $weekdayQuery->execute($analyticsParameters);
        $weekdayTotals = array_fill(0, 7, 0);
        foreach ($weekdayQuery->fetchAll() as $row) {
            $weekdayTotals[(int) $row['weekday']] = (int) $row['total'];
        }
        foreach (['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'] as $index => $weekday) {
            $analyticsData['weekdays'][] = ['label' => $weekday, 'value' => $weekdayTotals[$index]];
        }

        $sailingQuery = $pdo->prepare(
            "SELECT sailing.route_code, sailing.departure_time, COUNT(*) AS total
             FROM (
                 SELECT b.route_code, b.departure_time
                 FROM bookings AS b
                 WHERE $analyticsWhereSql
                 UNION ALL
                 SELECT CASE b.route_code
                            WHEN 'anilao-tingloy' THEN 'tingloy-anilao'
                            ELSE 'anilao-tingloy'
                        END AS route_code,
                        b.return_departure_time AS departure_time
                 FROM bookings AS b
                 WHERE $analyticsWhereSql AND b.trip_type = 'round_trip'
             ) AS sailing
             WHERE (? = '' OR sailing.route_code = ?)
             GROUP BY sailing.route_code, sailing.departure_time
             ORDER BY STR_TO_DATE(sailing.departure_time, '%l:%i %p'), sailing.route_code"
        );
        $sailingQuery->execute(array_merge($analyticsParameters, $analyticsParameters, [$analyticsRoute, $analyticsRoute]));
        foreach ($sailingQuery->fetchAll() as $row) {
            $analyticsData['schedules'][] = [
                'route' => (string) $row['route_code'],
                'routeLabel' => routeName((string) $row['route_code'], $anilaoOrigin),
                'label' => (string) $row['departure_time'],
                'value' => (int) $row['total'],
            ];
        }


        $totalUsers = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
        $userQuery = $pdo->prepare(
            'SELECT id, full_name, email, phone, role
             FROM users
             WHERE (? = \'\' OR full_name LIKE ? OR email LIKE ? OR phone LIKE ?)
             ORDER BY full_name, id
             LIMIT 500'
        );
        $userWildcard = '%' . $userSearch . '%';
        $userQuery->execute([$userSearch, $userWildcard, $userWildcard, $userWildcard]);
        $users = $userQuery->fetchAll();
        $schedules = $pdo->query(
            "SELECT schedule.route_code, schedule.departure_time,
                    vessel.vessel_name AS assigned_vessel,
                    (SELECT COUNT(*)
                     FROM bookings AS booking
                     WHERE booking.status IN ('pending', 'verified')
                       AND (
                           (booking.route_code = schedule.route_code
                            AND booking.departure_time = schedule.departure_time
                            AND STR_TO_DATE(CONCAT(booking.travel_date, ' ', booking.departure_time), '%Y-%m-%d %l:%i %p') >= NOW())
                           OR (
                               booking.trip_type = 'round_trip'
                               AND (CASE booking.route_code WHEN 'anilao-tingloy' THEN 'tingloy-anilao' ELSE 'anilao-tingloy' END) = schedule.route_code
                               AND booking.return_departure_time = schedule.departure_time
                               AND STR_TO_DATE(CONCAT(booking.return_date, ' ', booking.return_departure_time), '%Y-%m-%d %l:%i %p') >= NOW()
                           )
                       )) AS active_booking_count
             FROM route_schedules AS schedule
             LEFT JOIN vessels AS vessel ON vessel.vessel_name = schedule.vessel_name
             ORDER BY schedule.route_code, STR_TO_DATE(schedule.departure_time, '%l:%i %p')"
        )->fetchAll();
        $vessels = $pdo->query(
            "SELECT vessel.id, vessel.vessel_name, vessel.seat_capacity, vessel.image_path, vessel.is_active,
                    (SELECT COUNT(*)
                     FROM bookings AS booking
                     WHERE booking.status IN ('pending', 'verified')
                       AND (
                           (booking.vessel_name = vessel.vessel_name AND booking.travel_date >= CURDATE())
                           OR (booking.return_vessel_name = vessel.vessel_name AND booking.return_date >= CURDATE())
                       )) AS upcoming_booking_count,
                    (SELECT COALESCE(MAX(inventory.seat_capacity - inventory.seats_available), 0)
                     FROM trip_inventory AS inventory
                     WHERE inventory.vessel_name = vessel.vessel_name
                       AND inventory.travel_date >= CURDATE()) AS reserved_seat_floor
             FROM vessels AS vessel
             ORDER BY vessel.is_active DESC, vessel.vessel_name"
        )->fetchAll();
    } catch (Throwable $exception) {
        error_log('E-tawid admin analytics loading failed: ' . $exception->getMessage());
        $loadError = 'Admin records could not be loaded. Confirm the dashboard database migrations have been applied.';
    }
}
?>
<?php require __DIR__ . '/views/admin.php';
