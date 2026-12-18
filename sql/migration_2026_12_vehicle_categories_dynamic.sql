-- Dec 2026: vehicle categories (seats + label) become admin-editable from
-- /admin/settings.php?tab=categories instead of a fixed 4/6/7/8 list, so the
-- old CHECK constraint that only allowed those four values has to go.
-- Idempotent: safe to run again on an already-migrated DB.

-- Syntax differs between MySQL 8 ("DROP CHECK") and MariaDB ("DROP
-- CONSTRAINT") for a constraint that was declared with CONSTRAINT ... CHECK
-- (...). @@version_comment reliably names MariaDB on Hostinger-style
-- installs; fall back to MySQL's syntax otherwise.
SET @chk_exists = (
    SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'vehicles' AND CONSTRAINT_NAME = 'chk_category_seats'
);
SET @is_mariadb = (SELECT VERSION() LIKE '%MariaDB%');
SET @sql = IF(@chk_exists = 0, 'SELECT 1',
    IF(@is_mariadb, 'ALTER TABLE vehicles DROP CONSTRAINT chk_category_seats', 'ALTER TABLE vehicles DROP CHECK chk_category_seats')
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- vehicle_categories should already exist with the 4/6/7/8 seed (see
-- schema.sql); create it here too in case this is an older DB that predates
-- it, so admin/settings.php?tab=categories always has something to manage.
CREATE TABLE IF NOT EXISTS vehicle_categories (
    id      INT AUTO_INCREMENT PRIMARY KEY,
    seats   TINYINT UNSIGNED NOT NULL,
    label   VARCHAR(60) NOT NULL,
    active  TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

SET @cat_count = (SELECT COUNT(*) FROM vehicle_categories);
SET @sql2 = IF(@cat_count = 0,
    "INSERT INTO vehicle_categories (seats, label) VALUES (4,'4-Seater'), (6,'6-Seater'), (7,'7-Seater'), (8,'8-Seater')",
    'SELECT 1'
);
PREPARE stmt2 FROM @sql2;
EXECUTE stmt2;
DEALLOCATE PREPARE stmt2;
