-- Run this once in phpMyAdmin with the e-tawid database selected.
-- Passenger accounts remain passengers by default; assign staff access explicitly below.
ALTER TABLE users
    ADD COLUMN role ENUM('passenger','port_staff','admin','management') NOT NULL DEFAULT 'passenger';

-- After the intended staff member has registered a normal account, grant port staff access:
-- UPDATE users SET role = 'port_staff' WHERE email = 'staff-email@example.com';
