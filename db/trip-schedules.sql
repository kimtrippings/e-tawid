-- New installs: run this once with the e-tawid database selected.
-- Existing installs: apply route-schedule-vessels.sql first.
CREATE TABLE IF NOT EXISTS route_schedules (
    route_code ENUM('anilao-tingloy', 'tingloy-anilao') NOT NULL,
    departure_time VARCHAR(20) NOT NULL,
    vessel_name VARCHAR(50) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (route_code, departure_time)
) ENGINE=InnoDB;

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
