-- Dec 2026: AC/Non-AC moves from being a fixed vehicle attribute (chosen once
-- at vehicle registration) to a per-ride choice (chosen each time a driver
-- posts a ride) -- the same car can be offered AC or Non-AC on different
-- trips. Idempotent: safe to run again on an already-migrated DB.

-- 1. Add rides.ac_type, backfilled from each ride's vehicle so existing live
--    rides keep showing their current AC/Non-AC badge.
SET @col_exists = (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'rides' AND COLUMN_NAME = 'ac_type'
);
SET @sql = IF(@col_exists = 0,
    "ALTER TABLE rides ADD COLUMN ac_type ENUM('AC','NON_AC') NOT NULL DEFAULT 'NON_AC' AFTER price_per_seat",
    'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

UPDATE rides r JOIN vehicles v ON v.id = r.vehicle_id SET r.ac_type = v.ac_type;

-- 2. vehicles.ac_type is no longer collected at registration -- relax it to
--    nullable so new vehicles can be inserted without it. Existing rows keep
--    their value (harmless, just unused going forward).
SET @col_nullable = (
    SELECT IS_NULLABLE FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'vehicles' AND COLUMN_NAME = 'ac_type'
);
SET @sql2 = IF(@col_nullable = 'NO',
    "ALTER TABLE vehicles MODIFY ac_type ENUM('AC','NON_AC') NULL DEFAULT NULL",
    'SELECT 1'
);
PREPARE stmt2 FROM @sql2;
EXECUTE stmt2;
DEALLOCATE PREPARE stmt2;
