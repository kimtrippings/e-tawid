<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Manila');
$isHttps = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => $isHttps, 'httponly' => true, 'samesite' => 'Lax']);
session_start();
$_SESSION['booking_csrf'] ??= bin2hex(random_bytes(32));
$csrf = $_SESSION['booking_csrf'];
$mode = ($_GET['mode'] ?? '') === 'register' ? 'register' : 'login';
$error = '';
$notice = '';
$values = ['name' => '', 'email' => '', 'phone' => ''];
$returnToCandidate = $_POST['return_to'] ?? $_GET['return_to'] ?? '';
$returnTo = is_string($returnToCandidate) && preg_match('/^(?:index\.php|booking\.php\?route=(?:anilao-tingloy|tingloy-anilao)|manage-bookings\.php)$/', $returnToCandidate) ? $returnToCandidate : 'index.php';

function e(string $value): string { return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function accountPdo(): PDO {
    $db = require __DIR__ . '/config.php';
    $dsn = sprintf('mysql:host=%s;dbname=%s;charset=%s', $db['host'], $db['database'], $db['charset']);
    return new PDO($dsn, $db['username'], $db['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => false]);
}
function signIn(array $user, string $returnTo): void {
    session_regenerate_id(true);
    $_SESSION['passenger'] = ['id' => (int)$user['id'], 'name' => (string)$user['full_name'], 'email' => (string)$user['email'], 'phone' => (string)$user['phone']];
    $_SESSION['booking_csrf'] = bin2hex(random_bytes(32));
    header('Location: ' . $returnTo, true, 303);
    exit;
}

if (!empty($_SESSION['passenger']['id'])) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'logout') {
        $postedToken = $_POST['csrf_token'] ?? '';
        if (is_string($postedToken) && hash_equals($csrf, $postedToken)) {
            $_SESSION = [];
            if (ini_get('session.use_cookies')) {
                $cookie = session_get_cookie_params();
                setcookie(session_name(), '', ['expires' => time() - 42000, 'path' => $cookie['path'], 'domain' => $cookie['domain'], 'secure' => $cookie['secure'], 'httponly' => $cookie['httponly'], 'samesite' => 'Lax']);
            }
            session_destroy();
            header('Location: index.php', true, 303);
            exit;
        }
        $error = 'Your session expired. Refresh the page and try again.';
    } else {
        header('Location: index.php', true, 303);
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && $mode === 'login') {
    header('Location: index.php?show_login=1&return_to=' . rawurlencode($returnTo), true, 303);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($_SESSION['passenger']['id'])) {
    $mode = isset($_POST['action']) && $_POST['action'] === 'register' ? 'register' : 'login';
    foreach ($values as $key => $_) if (isset($_POST[$key]) && is_string($_POST[$key])) $values[$key] = trim($_POST[$key]);
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals($csrf, $token)) $error = 'Your session expired. Refresh the page and try again.';
    elseif ($mode === 'register') {
        $password = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';
        $confirm = isset($_POST['confirm_password']) && is_string($_POST['confirm_password']) ? $_POST['confirm_password'] : '';
        $digits = preg_replace('/\D+/', '', $values['phone']);
        if ($values['name'] === '' || mb_strlen($values['name']) > 100) $error = 'Enter your name (up to 100 characters).';
        elseif (strlen($values['email']) > 254 || filter_var($values['email'], FILTER_VALIDATE_EMAIL) === false) $error = 'Enter a valid email address.';
        elseif (!preg_match('/^[+0-9() .-]{7,30}$/', $values['phone']) || strlen($digits) < 7) $error = 'Enter a valid mobile number.';
        elseif (strlen($password) < 10) $error = 'Choose a password with at least 10 characters.';
        elseif (strlen($password) > 72) $error = 'Choose a password of 72 characters or fewer.';
        elseif ($password !== $confirm) $error = 'The passwords do not match.';
        else {
            try {
                $pdo = accountPdo();
                $statement = $pdo->prepare('INSERT INTO users (full_name, email, phone, password_hash) VALUES (:name, :email, :phone, :password)');
                $statement->execute([':name' => $values['name'], ':email' => strtolower($values['email']), ':phone' => $values['phone'], ':password' => password_hash($password, PASSWORD_DEFAULT)]);
                signIn(['id' => $pdo->lastInsertId(), 'full_name' => $values['name'], 'email' => strtolower($values['email']), 'phone' => $values['phone']], $returnTo);
            } catch (PDOException $exception) {
                if ((string)$exception->getCode() === '23000') $error = 'An account already uses that email address or mobile number. Try signing in instead.';
                else { error_log('E-tawid sign-up failed: ' . $exception->getMessage()); $error = 'We couldn’t create your account just now. Please try again.'; }
            }
        }
    } else {
        $password = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';
        if (filter_var($values['email'], FILTER_VALIDATE_EMAIL) === false || $password === '') $error = 'Enter your email address and password.';
        else {
            try {
                $statement = accountPdo()->prepare('SELECT id, full_name, email, phone, password_hash FROM users WHERE email = :email LIMIT 1');
                $statement->execute([':email' => strtolower($values['email'])]);
                $user = $statement->fetch(PDO::FETCH_ASSOC);
                if (!$user || !password_verify($password, $user['password_hash'])) $error = 'Email or password is incorrect.';
                else signIn($user, $returnTo);
            } catch (Throwable $exception) {
                error_log('E-tawid sign-in failed: ' . $exception->getMessage());
                $error = 'We couldn’t sign you in just now. Please try again.';
            }
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $mode === 'login' && $error !== '') {
    $_SESSION['landing_auth_error'] = $error;
    $_SESSION['landing_auth_email'] = $values['email'];
    header('Location: index.php?show_login=1&return_to=' . rawurlencode($returnTo), true, 303);
    exit;
}
?>
<?php require __DIR__ . '/views/account.php';
