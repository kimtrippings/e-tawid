USE etawid;

-- Store the uploaded photo path for each vessel. Safe to run repeatedly on MySQL/MariaDB.
SET @vessel_image_column_exists = (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'vessels'
      AND COLUMN_NAME = 'image_path'
);
SET @vessel_image_ddl = IF(
    @vessel_image_column_exists = 0,
    'ALTER TABLE vessels ADD COLUMN image_path VARCHAR(255) NULL AFTER seat_capacity',
    'SELECT 1'
);
PREPARE vessel_image_statement FROM @vessel_image_ddl;
EXECUTE vessel_image_statement;
DEALLOCATE PREPARE vessel_image_statement;
