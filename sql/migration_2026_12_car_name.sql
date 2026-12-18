-- Dec 2026: add an optional "car name" (e.g. "Maruti Suzuki Ertiga",
-- "Toyota Innova") to vehicles, filled in by the driver when they add/
-- register their car -- alongside the category (seats) they already pick
-- at that point. Idempotent: safe to run again on an already-migrated DB.

SET @col_exists = (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'vehicles' AND COLUMN_NAME = 'car_name'
);
SET @sql = IF(@col_exists = 0,
    'ALTER TABLE vehicles ADD COLUMN car_name VARCHAR(60) NULL AFTER vehicle_number',
    'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
