-- E-tawid boarding scan status migration
-- Run once in the e-tawid database using phpMyAdmin. Back up the database first.

ALTER TABLE bookings
  MODIFY status ENUM('pending', 'verified', 'on_board', 'cancelled') NOT NULL DEFAULT 'pending';

ALTER TABLE booking_passengers
  ADD COLUMN ticket_status ENUM('pending', 'verified', 'on_board') NOT NULL DEFAULT 'pending';

-- Keep existing booking verification state in sync for passengers already checked in.
UPDATE booking_passengers p
JOIN bookings b ON b.id = p.booking_id
SET p.ticket_status = b.status
WHERE b.status IN ('verified', 'on_board');
