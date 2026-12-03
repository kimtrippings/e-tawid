<?php
declare(strict_types=1);
date_default_timezone_set('Asia/Manila');
$isHttps = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => $isHttps, 'httponly' => true, 'samesite' => 'Lax']);
session_start();

$db = require __DIR__ . '/config.php';
$pdo = new PDO(
    sprintf('mysql:host=%s;dbname=%s;charset=%s', $db['host'], $db['database'], $db['charset']),
    $db['username'],
    $db['password'],
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]
);
$pdo->exec("SET time_zone = '+08:00'");
$_SESSION['management_csrf'] ??= bin2hex(random_bytes(32));
$csrf = $_SESSION['management_csrf'];
$loginError = ''; if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'management_logout') { $postedCsrf = $_POST['csrf'] ?? ''; if (is_string($postedCsrf) && hash_equals($csrf, $postedCsrf)) { unset($_SESSION['management_user']); session_regenerate_id(true); $_SESSION['management_csrf'] = bin2hex(random_bytes(32)); header('Location: management.php', true, 303); exit; } $loginError = 'Your session expired. Refresh the page and try again.'; }
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'management_login') {
    $postedCsrf = $_POST['csrf'] ?? '';
    $email = isset($_POST['email']) && is_string($_POST['email']) ? strtolower(trim($_POST['email'])) : '';
    $password = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';
    if (!is_string($postedCsrf) || !hash_equals($csrf, $postedCsrf)) {
        $loginError = 'Your session expired. Refresh the page and try again.';
    } elseif (filter_var($email, FILTER_VALIDATE_EMAIL) === false || $password === '') {
        $loginError = 'Enter your management email and password.';
    } else {
        $loginQuery = $pdo->prepare("SELECT id, full_name, password_hash FROM users WHERE LOWER(email) = ? AND LOWER(email) = 'management@gmail.com' LIMIT 1");
        $loginQuery->execute([$email]);
        $loginUser = $loginQuery->fetch();
        if ($loginUser && password_verify($password, $loginUser['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['management_user'] = ['id' => (int) $loginUser['id'], 'name' => $loginUser['full_name']];
            $_SESSION['management_csrf'] = bin2hex(random_bytes(32));
            header('Location: management.php', true, 303);
            exit;
        }
        $loginError = 'The email or password is incorrect, or this account is not enabled for management access.';
    }
}
$storedAdmin = $_SESSION['management_user'] ?? null;
$admin = null;
if (is_array($storedAdmin) && isset($storedAdmin['id'])) {
    $adminQuery = $pdo->prepare("SELECT id, full_name FROM users WHERE id = ? AND LOWER(email) = 'management@gmail.com' LIMIT 1");
    $adminQuery->execute([(int) $storedAdmin['id']]);
    $admin = $adminQuery->fetch() ?: null;
}

function reportEscape(mixed $value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function reportRouteName(string $route): string {
    return $route === 'anilao-tingloy' ? 'Anilao → Tingloy' : 'Tingloy → Anilao';
}
function reportXlsxWorksheetXml(array $rows, array $widths, bool $freezeHeader = false, bool $autoFilter = false): string {
    $escape = static fn(string $value): string => htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    $columnName = static function (int $number): string {
        $name = '';
        while ($number > 0) { $number--; $name = chr(65 + ($number % 26)) . $name; $number = intdiv($number, 26); }
        return $name;
    };
    $lastColumn = $columnName(max(1, count($widths)));
    $lastRow = max(1, count($rows));
    $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><dimension ref="A1:' . $lastColumn . $lastRow . '"/><sheetViews><sheetView workbookViewId="0">';
    if ($freezeHeader) $xml .= '<pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/>';
    $xml .= '</sheetView></sheetViews><sheetFormatPr defaultRowHeight="21"/><cols>';
    foreach ($widths as $index => $width) $xml .= '<col min="' . ($index + 1) . '" max="' . ($index + 1) . '" width="' . (float) $width . '" customWidth="1"/>';
    $xml .= '</cols><sheetData>';
    foreach ($rows as $rowIndex => $row) {
        $rowNumber = $rowIndex + 1;
        $cells = array_values($row);
        $rowText = implode('|', array_map('strval', $cells));
        $sectionRows = ['Booking summary', 'Bookings by route', 'Bookings by status', 'Passenger classification', 'Booked trips by departure schedule'];
        $tableHeaders = ['Metric|Value', 'Route|Bookings', 'Status|Bookings', 'Classification|Passengers', 'Route|Departure|Booked trips|Passengers'];
        $rowStyle = $rowIndex === 0 && ($cells[0] ?? '') === 'E-tawid Management Report' ? 1
            : ($rowIndex === 0 && ($cells[0] ?? '') === 'Booking reference' ? 3
            : (in_array($rowText, $sectionRows, true) ? 2
            : (in_array($rowText, $tableHeaders, true) ? 3
            : ($rowIndex > 0 && $freezeHeader && $rowIndex % 2 === 0 ? 5 : 0))));
        $rowAttributes = $rowStyle === 1 ? ' ht="30" customHeight="1"' : ($rowStyle === 2 || $rowStyle === 3 ? ' ht="24" customHeight="1"' : '');
        $xml .= '<row r="' . $rowNumber . '"' . $rowAttributes . '>';
        foreach ($cells as $columnIndex => $value) {
            $cell = $columnName($columnIndex + 1) . $rowNumber;
            $style = $rowStyle;
            if ($rowIndex >= 2 && in_array((string) ($cells[0] ?? ''), ['Generated', 'Date from', 'Date to', 'Route', 'Status'], true) && $columnIndex === 0) $style = 4;
            $styleAttribute = $style > 0 ? ' s="' . $style . '"' : '';
            if (is_int($value) || is_float($value)) $xml .= '<c r="' . $cell . '"' . $styleAttribute . ' t="n"><v>' . $value . '</v></c>';
            else $xml .= '<c r="' . $cell . '"' . $styleAttribute . ' t="inlineStr"><is><t xml:space="preserve">' . $escape((string) $value) . '</t></is></c>';
        }
        $xml .= '</row>';
    }
    $xml .= '</sheetData>';
    if ($autoFilter && $lastRow > 1) $xml .= '<autoFilter ref="A1:' . $lastColumn . $lastRow . '"/>';
    if (($rows[0][0] ?? '') === 'E-tawid Management Report') $xml .= '<mergeCells count="1"><mergeCell ref="A1:D1"/></mergeCells>';
    return $xml . '</worksheet>';
}
$from = isset($_GET['date_from']) && is_string($_GET['date_from']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['date_from']) ? $_GET['date_from'] : '';
$to = isset($_GET['date_to']) && is_string($_GET['date_to']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['date_to']) ? $_GET['date_to'] : '';
$route = isset($_GET['route']) && in_array($_GET['route'], ['anilao-tingloy', 'tingloy-anilao'], true) ? $_GET['route'] : '';
$status = isset($_GET['status']) && in_array($_GET['status'], ['pending', 'confirmed', 'cancelled', 'expired'], true) ? $_GET['status'] : '';
$statusSql = "CASE WHEN b.status = 'cancelled' THEN 'cancelled' WHEN b.status = 'expired' THEN 'expired' WHEN b.status = 'pending' AND STR_TO_DATE(CONCAT(b.travel_date, ' ', b.departure_time), '%Y-%m-%d %l:%i %p') <= NOW() THEN 'expired' WHEN b.status IN ('verified', 'on_board') THEN 'confirmed' WHEN b.status = 'pending' THEN 'pending' ELSE 'pending' END";
$conditions = [];
$params = [];
if ($from !== '') { $conditions[] = 'b.travel_date >= ?'; $params[] = $from; }
if ($to !== '') { $conditions[] = 'b.travel_date < DATE_ADD(?, INTERVAL 1 DAY)'; $params[] = $to; }
if ($route !== '') { $conditions[] = 'b.route_code = ?'; $params[] = $route; }
if ($status !== '') { $conditions[] = "($statusSql) = ?"; $params[] = $status; }
$whereSql = $conditions ? implode(' AND ', $conditions) : '1 = 1';
$loadError = '';
$metrics = ['total' => 0, 'confirmed' => 0, 'pending' => 0, 'cancelled' => 0, 'passengers' => 0];
$routes = []; $statuses = []; $classifications = []; $bookings = []; $sailings = [];
try {
    $summaryQuery = $pdo->prepare("SELECT COUNT(*) AS total, COALESCE(SUM(($statusSql) = 'confirmed'), 0) AS confirmed, COALESCE(SUM(($statusSql) = 'pending'), 0) AS pending, COALESCE(SUM(($statusSql) = 'cancelled'), 0) AS cancelled, COALESCE(SUM(b.passenger_count), 0) AS passengers FROM bookings AS b WHERE $whereSql");
    $summaryQuery->execute($params); $metrics = array_map('intval', $summaryQuery->fetch());
    $routeQuery = $pdo->prepare("SELECT b.route_code AS label, COUNT(*) AS total FROM bookings AS b WHERE $whereSql GROUP BY b.route_code ORDER BY total DESC");
    $routeQuery->execute($params); $routes = $routeQuery->fetchAll();
    $statusQuery = $pdo->prepare("SELECT ($statusSql) AS label, COUNT(*) AS total FROM bookings AS b WHERE $whereSql GROUP BY label ORDER BY total DESC");
    $statusQuery->execute($params); $statuses = $statusQuery->fetchAll();
    $classQuery = $pdo->prepare("SELECT p.classification AS label, COUNT(*) AS total FROM booking_passengers AS p JOIN bookings AS b ON b.id = p.booking_id WHERE $whereSql GROUP BY p.classification ORDER BY total DESC");
    $classQuery->execute($params); $classifications = $classQuery->fetchAll();
        $sailingQuery = $pdo->prepare("SELECT legs.route_code, legs.departure_time, COUNT(*) AS trips, COALESCE(SUM(legs.passenger_count), 0) AS passengers FROM (SELECT b.route_code, b.departure_time, b.passenger_count FROM bookings AS b WHERE $whereSql UNION ALL SELECT CASE b.route_code WHEN 'anilao-tingloy' THEN 'tingloy-anilao' ELSE 'anilao-tingloy' END AS route_code, b.return_departure_time AS departure_time, b.passenger_count FROM bookings AS b WHERE $whereSql AND b.trip_type = 'round_trip') AS legs GROUP BY legs.route_code, legs.departure_time ORDER BY legs.route_code, STR_TO_DATE(legs.departure_time, '%l:%i %p')");
    $sailingQuery->execute(array_merge($params, $params)); $sailings = $sailingQuery->fetchAll();
$bookingQuery = $pdo->prepare("SELECT b.booking_code, b.lead_name, b.route_code, b.travel_date, b.departure_time, b.passenger_count, b.status, b.created_at, ($statusSql) AS report_status FROM bookings AS b WHERE $whereSql ORDER BY b.travel_date DESC, b.id DESC LIMIT 1000");
    $bookingQuery->execute($params); $bookings = $bookingQuery->fetchAll();
} catch (Throwable $exception) {
    error_log('E-tawid management report loading failed: ' . $exception->getMessage());
    $loadError = 'Reports could not be loaded. Confirm the dashboard database migrations have been applied.';
}
$reportDate = (new DateTimeImmutable('now'))->format('F j, Y · g:i A');
$exportParams = array_filter(['date_from' => $from, 'date_to' => $to, 'route' => $route, 'status' => $status, 'export' => 'excel'], static fn(string $value): bool => $value !== '');
if ($admin && ($_GET['export'] ?? '') === 'excel') {
    if ($loadError !== '' || !class_exists(ZipArchive::class)) { http_response_code(503); exit('Excel export is unavailable because report data or ZIP support could not be loaded.'); }
    $summaryRows = [['E-tawid Management Report'], ['Generated', $reportDate], ['Date from', $from ?: 'All dates'], ['Date to', $to ?: 'All dates'], ['Route', $route !== '' ? reportRouteName($route) : 'All routes'], ['Status', $status !== '' ? ucfirst($status) : 'All statuses'], [], ['Booking summary'], ['Metric', 'Value'], ['Bookings', (int) $metrics['total']], ['Passengers / seats booked', (int) $metrics['passengers']], ['Confirmed', (int) $metrics['confirmed']], ['Pending', (int) $metrics['pending']], ['Cancelled', (int) $metrics['cancelled']], [], ['Bookings by route'], ['Route', 'Bookings']];
    foreach ($routes as $row) $summaryRows[] = [reportRouteName((string) $row['label']), (int) $row['total']];
    array_push($summaryRows, [], ['Bookings by status'], ['Status', 'Bookings']);
    foreach ($statuses as $row) $summaryRows[] = [ucfirst((string) $row['label']), (int) $row['total']];
    array_push($summaryRows, [], ['Passenger classification'], ['Classification', 'Passengers']);
    foreach ($classifications as $row) $summaryRows[] = [ucwords(str_replace('_', ' ', (string) $row['label'])), (int) $row['total']];
    array_push($summaryRows, [], ['Booked trips by departure schedule'], ['Route', 'Departure', 'Booked trips', 'Passengers']);
    foreach ($sailings as $row) $summaryRows[] = [reportRouteName((string) $row['route_code']), (string) $row['departure_time'], (int) $row['trips'], (int) $row['passengers']];
    $bookingRows = [['Booking reference', 'Lead passenger', 'Route', 'Travel date', 'Departure', 'Passengers', 'Status', 'Date created']];
    foreach ($bookings as $row) $bookingRows[] = [(string) $row['booking_code'], (string) $row['lead_name'], reportRouteName((string) $row['route_code']), (string) $row['travel_date'], (string) $row['departure_time'], (int) $row['passenger_count'], ucfirst((string) $row['report_status']), (string) $row['created_at']];
    $temporaryWorkbook = tempnam(sys_get_temp_dir(), 'etawid-report-');
    if ($temporaryWorkbook === false) { http_response_code(500); exit('The Excel workbook could not be created.'); }
    $zip = new ZipArchive();
    if ($zip->open($temporaryWorkbook, ZipArchive::OVERWRITE) !== true) { @unlink($temporaryWorkbook); http_response_code(500); exit('The Excel workbook could not be created.'); }
    $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/worksheets/sheet2.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>');
    $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
    $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Summary" sheetId="1" r:id="rId1"/><sheet name="Bookings" sheetId="2" r:id="rId2"/></sheets></workbook>');
    $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet2.xml"/><Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>');
    $zip->addFromString('xl/styles.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><fonts count="4"><font><sz val="11"/><name val="Calibri"/><family val="2"/></font><font><b/><color rgb="FFFFFFFF"/><sz val="11"/><name val="Calibri"/><family val="2"/></font><font><b/><color rgb="FFFFFFFF"/><sz val="16"/><name val="Calibri"/><family val="2"/></font><font><b/><color rgb="FF123F7A"/><sz val="12"/><name val="Calibri"/><family val="2"/></font></fonts><fills count="5"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FF123F7A"/><bgColor indexed="64"/></patternFill></fill><fill><patternFill patternType="solid"><fgColor rgb="FFDCEEFF"/><bgColor indexed="64"/></patternFill></fill><fill><patternFill patternType="solid"><fgColor rgb="FFF3F8FD"/><bgColor indexed="64"/></patternFill></fill></fills><borders count="2"><border><left/><right/><top/><bottom/><diagonal/></border><border><left/><right/><top/><bottom style="thin"><color rgb="FFD9E6F2"/></bottom><diagonal/></border></borders><cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs><cellXfs count="6"><xf numFmtId="0" fontId="0" fillId="0" borderId="1" applyBorder="1"/><xf numFmtId="0" fontId="2" fillId="2" borderId="0" applyFont="1" applyFill="1"><alignment vertical="center"/></xf><xf numFmtId="0" fontId="3" fillId="3" borderId="0" applyFont="1" applyFill="1"><alignment vertical="center"/></xf><xf numFmtId="0" fontId="1" fillId="2" borderId="1" applyFont="1" applyFill="1" applyBorder="1"><alignment vertical="center" wrapText="1"/></xf><xf numFmtId="0" fontId="3" fillId="0" borderId="1" applyFont="1" applyBorder="1"/><xf numFmtId="0" fontId="0" fillId="4" borderId="1" applyFill="1" applyBorder="1"/></cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>');    $zip->addFromString('xl/worksheets/sheet1.xml', reportXlsxWorksheetXml($summaryRows, [36, 24, 20, 20]));
    $zip->addFromString('xl/worksheets/sheet2.xml', reportXlsxWorksheetXml($bookingRows, [25, 30, 25, 16, 16, 14, 17, 23], true, true));
    $zip->close();
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="etawid-management-report-' . date('Y-m-d') . '.xlsx"');
    header('Content-Length: ' . filesize($temporaryWorkbook));
    header('Cache-Control: no-store, no-cache, must-revalidate');
    readfile($temporaryWorkbook); @unlink($temporaryWorkbook); exit;
}
?>
<?php require __DIR__ . '/views/management.php';
