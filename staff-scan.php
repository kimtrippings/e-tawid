<?php
declare(strict_types=1);
$isHttps = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => $isHttps, 'httponly' => true, 'samesite' => 'Lax']);
session_start();
date_default_timezone_set('Asia/Manila');
if (empty($_SESSION['port_staff'])) { header('Location: port-staff.php', true, 303); exit; }
$_SESSION['staff_csrf'] ??= bin2hex(random_bytes(32));
$csrf = $_SESSION['staff_csrf'];
$emailNoticeType = 'ok';
$db = require __DIR__ . '/config.php';
require_once __DIR__ . '/booking-email.php';
require_once __DIR__ . '/booking-expiration.php';
$pdo = new PDO(sprintf('mysql:host=%s;dbname=%s;charset=%s', $db['host'], $db['database'], $db['charset']), $db['username'], $db['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]);
try {
    expirePastUnboardedBookings($pdo);
} catch (Throwable $exception) {
    error_log('E-tawid scan page automatic booking expiration failed: ' . $exception->getMessage());
}
function h(string $value): string { return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
$flash = $_SESSION['scan_flash'] ?? null;
unset($_SESSION['scan_flash']);
if ($flash && empty($flash['email_sent'])) {
    $emailNoticeType = 'error';
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postedCsrf = $_POST['csrf'] ?? '';
    $raw = isset($_POST['scan_code']) && is_string($_POST['scan_code']) ? trim($_POST['scan_code']) : '';
    if (!is_string($postedCsrf) || !hash_equals($csrf, $postedCsrf)) {
        $_SESSION['scan_flash'] = ['ok' => false, 'text' => 'Your session expired. Refresh and scan again.'];
    } else {
        if (filter_var($raw, FILTER_VALIDATE_URL)) {
            $parts = parse_url($raw);
            parse_str($parts['query'] ?? '', $params);
            $raw = (string)($params['ticket'] ?? $params['code'] ?? $raw);
        }
        $raw = strtoupper(trim($raw));
        try {
            $isPassengerCode = preg_match('/^ETW-TKT-[A-F0-9]{24}$/', $raw) === 1;
            $isVerificationToken = preg_match('/^[A-F0-9]{32}$/', $raw) === 1;
            if (!$isPassengerCode && !$isVerificationToken) {
                throw new DomainException('Scan an individual passenger QR. Verify the booking reference in Port Staff before boarding.');
            }
            $pdo->beginTransaction();
            $find = $pdo->prepare('SELECT p.id AS passenger_id, p.booking_id, p.passenger_name, p.ticket_status, b.booking_code, b.status AS booking_status, COALESCE(NULLIF(u.email, \'\'), NULLIF(b.email, \'\')) AS email FROM booking_passengers p JOIN bookings b ON b.id = p.booking_id LEFT JOIN users u ON u.id = b.user_id WHERE UPPER(p.verification_token) = :token OR p.ticket_code = :code FOR UPDATE');
            $find->execute([':token' => $raw, ':code' => $raw]);
            $ticket = $find->fetch();
            if (!$ticket) throw new DomainException('Ticket not found. Check that this E-tawid QR matches a saved ticket.');
            if ($ticket['booking_status'] === 'expired') throw new DomainException('This booking expired because boarding was not completed before departure.');
            if ($ticket['booking_status'] === 'cancelled') throw new DomainException('This booking was cancelled and cannot be boarded.');
            if ($ticket['ticket_status'] === 'expired') throw new DomainException('This passenger ticket expired because it was not scanned for boarding before departure.');
            if ($ticket['booking_status'] !== 'verified' && $ticket['booking_status'] !== 'on_board') {
                throw new DomainException('Verify the booking reference in Port Staff before scanning passenger tickets for boarding.');
            }
            if (in_array($ticket['ticket_status'], ['pending', 'verified'], true)) {
                $pdo->prepare("UPDATE booking_passengers SET ticket_status = 'on_board' WHERE id = :id AND ticket_status IN ('pending', 'verified')")->execute([':id' => $ticket['passenger_id']]);
                $remaining = $pdo->prepare("SELECT COUNT(*) FROM booking_passengers WHERE booking_id = :id AND ticket_status <> 'on_board'");
                $remaining->execute([':id' => $ticket['booking_id']]);
                if ((int)$remaining->fetchColumn() === 0) {
                    $pdo->prepare("UPDATE bookings SET status = 'on_board' WHERE id = :id AND status = 'verified'")->execute([':id' => $ticket['booking_id']]);
                }
                $message = $ticket['passenger_name'] . ' · ' . $ticket['booking_code'] . ' marked on board.';
                $boardingEmail = [
                    'recipient' => (string) ($ticket['email'] ?? ''),
                    'passenger_name' => (string) $ticket['passenger_name'],
                ];
            } else {
                throw new DomainException('This passenger is already On Board.');
            }
            $pdo->commit();
            try {
                $emailResult = sendBoardingThanksEmail(
                    $boardingEmail['recipient'],
                    $boardingEmail['passenger_name']
                );
            } catch (Throwable $emailError) {
                error_log('E-tawid boarding email failed: ' . $emailError->getMessage());
                $emailResult = [
                    'sent' => false,
                    'message' => 'The passenger was marked on board, but the thank-you email could not be sent.',
                ];
            }
            $message .= ' ' . $emailResult['message'];
            $_SESSION['scan_flash'] = [
                'ok' => true,
                'email_sent' => $emailResult['sent'],
                'text' => $message,
            ];
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $_SESSION['scan_flash'] = ['ok' => false, 'text' => $error instanceof DomainException ? $error->getMessage() : 'Could not update this ticket. Confirm the boarding-status database update is applied.'];
            if (!$error instanceof DomainException) error_log('E-tawid ticket scan failed: ' . $error->getMessage());
        }
    }
    header('Location: staff-scan.php', true, 303);
    exit;
}
?>
<?php require __DIR__ . '/views/staff-scan.php';
