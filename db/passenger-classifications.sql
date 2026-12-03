-- Run once in phpMyAdmin with the etawid database selected.
-- Replaces the old Senior/Child/Infant labels with the new fare classifications.
-- Existing Senior rows become Senior Citizen; Child and Infant rows become Children.

ALTER TABLE booking_passengers
    MODIFY classification ENUM(
        'senior',
        'regular',
        'child',
        'infant',
        'student',
        'senior_citizen',
        'children'
    ) NOT NULL DEFAULT 'regular';

UPDATE booking_passengers
SET classification = CASE classification
    WHEN 'senior' THEN 'senior_citizen'
    WHEN 'child' THEN 'children'
    WHEN 'infant' THEN 'children'
    ELSE classification
END
WHERE classification IN ('senior', 'child', 'infant');

ALTER TABLE booking_passengers
    MODIFY classification ENUM(
        'regular',
        'student',
        'senior_citizen',
        'children'
    ) NOT NULL DEFAULT 'regular';
