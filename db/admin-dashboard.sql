-- Run once in phpMyAdmin with the etawid database selected.
-- Run db/port-staff.sql first if the users.role column is not installed yet.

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

-- After creating a normal account, grant it admin access:
-- UPDATE users SET role = 'admin' WHERE email = 'your-admin-email@example.com';
