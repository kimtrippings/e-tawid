-- Run once in phpMyAdmin with the etawid database selected.
-- Adds optional age storage; the booking form will require age for new passengers.
-- Existing passenger rows stay NULL and appear as "Age not recorded" in analytics.

ALTER TABLE booking_passengers
    ADD COLUMN age TINYINT UNSIGNED NULL AFTER classification;
