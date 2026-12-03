-- Run once in phpMyAdmin with the etawid database selected.
-- Adds a terminal expired state for bookings and their passenger tickets.

ALTER TABLE bookings
    MODIFY status ENUM('pending', 'verified', 'on_board', 'cancelled', 'expired') NOT NULL DEFAULT 'pending';

ALTER TABLE booking_passengers
    MODIFY ticket_status ENUM('pending', 'verified', 'on_board', 'expired') NOT NULL DEFAULT 'pending';
