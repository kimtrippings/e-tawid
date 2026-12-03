<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

try {
    $db = require __DIR__ . '/config.php';
    $dsn = sprintf('mysql:host=%s;dbname=%s;charset=%s', $db['host'], $db['database'], $db['charset']);
    $pdo = new PDO($dsn, $db['username'], $db['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    // Return only aggregate fingerprints; no booking or account data leaves the server.
    $fingerprints = [];
    $queries = [
        'bookings' => "SELECT COUNT(*), COALESCE(BIT_XOR(CRC32(CONCAT_WS(CHAR(31), id, booking_code, status, route_code, travel_date, departure_time, vessel_name, passenger_count, trip_type, return_date, return_departure_time, return_vessel_name, user_id))), 0) FROM bookings",
        'users' => "SELECT COUNT(*), COALESCE(BIT_XOR(CRC32(CONCAT_WS(CHAR(31), id, full_name, email, phone, role))), 0) FROM users",
        'schedules' => "SELECT COUNT(*), COALESCE(BIT_XOR(CRC32(CONCAT_WS(CHAR(31), route_code, departure_time, vessel_name))), 0) FROM route_schedules",
        'vessels' => "SELECT COUNT(*), COALESCE(BIT_XOR(CRC32(CONCAT_WS(CHAR(31), id, vessel_name, seat_capacity, image_path, is_active))), 0) FROM vessels",
        'inventory' => "SELECT COUNT(*), COALESCE(BIT_XOR(CRC32(CONCAT_WS(CHAR(31), id, route_code, travel_date, departure_time, vessel_name, seat_capacity, seats_available))), 0) FROM trip_inventory",
        'turnover' => "SELECT COUNT(*), COALESCE(BIT_XOR(CRC32(CONCAT_WS(CHAR(31), id, anilao_origin, updated_by, updated_at))), 0) FROM port_turnover_settings",
        'disruptions' => "SELECT COUNT(*), COALESCE(BIT_XOR(CRC32(CONCAT_WS(CHAR(31), id, travel_date, reason, is_active, updated_at))), 0) FROM service_disruptions",
        'disruption_bookings' => "SELECT COUNT(*), COALESCE(BIT_XOR(CRC32(CONCAT_WS(CHAR(31), id, disruption_id, booking_id, notification_status, attempted_at))), 0) FROM service_disruption_bookings",
    ];

    foreach ($queries as $key => $sql) {
        try {
            $fingerprints[$key] = implode(':', $pdo->query($sql)->fetch(PDO::FETCH_NUM) ?: []);
        } catch (PDOException $exception) {
            // Optional migrations may not exist in older local databases.
            $fingerprints[$key] = 'unavailable';
        }
    }

    echo json_encode(['revision' => hash('sha256', json_encode($fingerprints, JSON_THROW_ON_ERROR))], JSON_THROW_ON_ERROR);
} catch (Throwable $exception) {
    http_response_code(503);
    echo json_encode(['error' => 'Live updates are temporarily unavailable.']);
}
