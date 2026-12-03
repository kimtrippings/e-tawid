CREATE DATABASE IF NOT EXISTS etawid
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE etawid;

CREATE TABLE IF NOT EXISTS bookings (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  booking_code VARCHAR(24) NOT NULL,
  route_code ENUM('anilao-tingloy', 'tingloy-anilao') NOT NULL,
  travel_date DATE NOT NULL,
  departure_time VARCHAR(20) NOT NULL,
  passenger_count TINYINT UNSIGNED NOT NULL,
  lead_name VARCHAR(100) NOT NULL,
  phone VARCHAR(30) NOT NULL,
  email VARCHAR(254) NULL,
  status ENUM('pending', 'verified', 'cancelled') NOT NULL DEFAULT 'pending',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_bookings_booking_code (booking_code),
  KEY idx_bookings_travel_date (travel_date),
  KEY idx_bookings_route_status (route_code, status)
) ENGINE=InnoDB;


-- Per-sailing seat inventory used by availability.php and index.php.
CREATE TABLE IF NOT EXISTS trip_inventory (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    route_code ENUM('anilao-tingloy', 'tingloy-anilao') NOT NULL,
    travel_date DATE NOT NULL,
    departure_time VARCHAR(20) NOT NULL,
    vessel_name VARCHAR(50) NOT NULL,
    seat_capacity SMALLINT UNSIGNED NOT NULL,
    seats_available SMALLINT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_trip_inventory_sailing (route_code, travel_date, departure_time, vessel_name),
    KEY idx_trip_inventory_date (travel_date, route_code)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS vessels (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    vessel_name VARCHAR(50) NOT NULL,
    seat_capacity SMALLINT UNSIGNED NOT NULL,
    image_path VARCHAR(255) NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_vessels_name (vessel_name)
) ENGINE=InnoDB;

INSERT IGNORE INTO vessels (vessel_name, seat_capacity, is_active) VALUES
    ('Vigan', 148, 1),
    ('Quezon', 144, 1);

-- Daily sailing times available for each route.
CREATE TABLE IF NOT EXISTS route_schedules (
    route_code ENUM('anilao-tingloy', 'tingloy-anilao') NOT NULL,
    departure_time VARCHAR(20) NOT NULL,
    vessel_name VARCHAR(50) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (route_code, departure_time)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS port_turnover_settings (
    id TINYINT UNSIGNED NOT NULL,
    anilao_origin ENUM('Anilao', 'Talaga') NOT NULL DEFAULT 'Anilao',
    updated_by BIGINT UNSIGNED NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
) ENGINE=InnoDB;

INSERT IGNORE INTO port_turnover_settings (id, anilao_origin) VALUES (1, 'Anilao');

INSERT IGNORE INTO route_schedules (route_code, departure_time, vessel_name) VALUES
    ('anilao-tingloy', '7:00 AM', 'Vigan'),
    ('anilao-tingloy', '9:00 AM', 'Quezon'),
    ('anilao-tingloy', '11:00 AM', 'Vigan'),
    ('anilao-tingloy', '1:00 PM', 'Quezon'),
    ('anilao-tingloy', '3:00 PM', 'Vigan'),
    ('anilao-tingloy', '5:00 PM', 'Quezon'),
    ('tingloy-anilao', '6:00 AM', 'Vigan'),
    ('tingloy-anilao', '8:00 AM', 'Quezon'),
    ('tingloy-anilao', '10:00 AM', 'Vigan'),
    ('tingloy-anilao', '12:00 PM', 'Quezon'),
    ('tingloy-anilao', '1:30 PM', 'Vigan'),
    ('tingloy-anilao', '4:00 PM', 'Quezon');

-- Initialize inventory from active bookings, including their return legs.
INSERT INTO trip_inventory (route_code, travel_date, departure_time, vessel_name, seat_capacity, seats_available)
SELECT occupied.route_code,
       occupied.travel_date,
       occupied.departure_time,
       vessel.seat_capacity,
       GREATEST(0, vessel.seat_capacity - SUM(occupied.passenger_count)) AS seats_available
FROM (
    SELECT route_code, travel_date, departure_time, vessel_name, passenger_count
    FROM bookings
    WHERE status IN ('pending', 'verified')
    UNION ALL
    SELECT CASE route_code WHEN 'anilao-tingloy' THEN 'tingloy-anilao' ELSE 'anilao-tingloy' END,
           return_date, return_departure_time, return_vessel_name, passenger_count
    FROM bookings
    WHERE trip_type = 'round_trip' AND status IN ('pending', 'verified')
) AS occupied
JOIN vessels AS vessel ON vessel.vessel_name = occupied.vessel_name AND vessel.is_active = 1
GROUP BY occupied.route_code, occupied.travel_date, occupied.departure_time, occupied.vessel_name, vessel.seat_capacity
ON DUPLICATE KEY UPDATE
    seat_capacity = VALUES(seat_capacity),
    seats_available = VALUES(seats_available);
