-- Run once on an existing database before deploying the vessel assignment UI.
-- Requires MySQL 8+ or MariaDB 10.2+ for ROW_NUMBER().
ALTER TABLE route_schedules
    ADD COLUMN vessel_name VARCHAR(50) NULL AFTER departure_time;

-- Assign existing departures in alternating order per route, using active vessels.
UPDATE route_schedules AS schedule
JOIN (
    SELECT ranked.route_code,
           ranked.departure_time,
           SUBSTRING_INDEX(
               SUBSTRING_INDEX(fleet.vessel_names, ',', MOD(ranked.row_number - 1, fleet.vessel_count) + 1),
               ',',
               -1
           ) AS vessel_name
    FROM (
        SELECT route_code,
               departure_time,
               ROW_NUMBER() OVER (
                   PARTITION BY route_code
                   ORDER BY STR_TO_DATE(departure_time, '%l:%i %p'), departure_time
               ) AS row_number
        FROM route_schedules
    ) AS ranked
    CROSS JOIN (
        SELECT COUNT(*) AS vessel_count,
               GROUP_CONCAT(vessel_name ORDER BY vessel_name SEPARATOR ',') AS vessel_names
        FROM vessels
        WHERE is_active = 1
    ) AS fleet
    WHERE fleet.vessel_count > 0
) AS assignment
    ON assignment.route_code = schedule.route_code
   AND assignment.departure_time = schedule.departure_time
SET schedule.vessel_name = assignment.vessel_name
WHERE schedule.vessel_name IS NULL OR schedule.vessel_name = '';

ALTER TABLE route_schedules
    MODIFY COLUMN vessel_name VARCHAR(50) NOT NULL;
