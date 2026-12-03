USE etawid;

-- Serializes new booking submissions with date-wide sailing suspensions.
CREATE TABLE IF NOT EXISTS service_disruption_guard (
    id TINYINT UNSIGNED NOT NULL,
    PRIMARY KEY (id)
) ENGINE=InnoDB;

INSERT IGNORE INTO service_disruption_guard (id) VALUES (1);

-- One suspension notice per travel date. It applies to both routes and every departure.
CREATE TABLE IF NOT EXISTS service_disruptions (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    travel_date DATE NOT NULL,
    reason VARCHAR(500) NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_by BIGINT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_service_disruptions_travel_date (travel_date),
    KEY idx_service_disruptions_active_date (is_active, travel_date)
) ENGINE=InnoDB;

-- Keeps an audit of each cancelled booking and the delivery state of its notice email.
CREATE TABLE IF NOT EXISTS service_disruption_bookings (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    disruption_id BIGINT UNSIGNED NOT NULL,
    booking_id BIGINT UNSIGNED NOT NULL,
    booking_code VARCHAR(24) NOT NULL,
    recipient_name VARCHAR(100) NOT NULL,
    recipient_email VARCHAR(254) NULL,
    route_code VARCHAR(24) NOT NULL,
    travel_date DATE NOT NULL,
    departure_time VARCHAR(20) NOT NULL,
    vessel_name VARCHAR(50) NOT NULL,
    trip_type VARCHAR(20) NOT NULL,
    return_date DATE NULL,
    return_departure_time VARCHAR(20) NULL,
    return_vessel_name VARCHAR(50) NULL,
    notification_status ENUM('pending', 'submitted', 'failed') NOT NULL DEFAULT 'pending',
    attempted_at TIMESTAMP NULL DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_service_disruption_booking (disruption_id, booking_id),
    KEY idx_service_disruption_notification (disruption_id, notification_status)
) ENGINE=InnoDB;
