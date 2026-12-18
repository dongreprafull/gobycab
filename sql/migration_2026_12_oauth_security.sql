-- Idempotent migration for the live GoByCab database: adds OAuth login
-- columns, makes vehicle document columns optional, and adds the
-- rate-limit table + feature-flag setting. Safe to run more than once --
-- guards below skip anything already applied.

-- users: mobile becomes optional (OAuth signup has no mobile yet), add
-- google_id / facebook_id / avatar_url if missing.
SET @col_exists = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'google_id');
SET @sql = IF(@col_exists = 0, 'ALTER TABLE users ADD COLUMN google_id VARCHAR(64) NULL UNIQUE', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col_exists = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'facebook_id');
SET @sql = IF(@col_exists = 0, 'ALTER TABLE users ADD COLUMN facebook_id VARCHAR(64) NULL UNIQUE', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col_exists = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'avatar_url');
SET @sql = IF(@col_exists = 0, 'ALTER TABLE users ADD COLUMN avatar_url VARCHAR(500) NULL', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

ALTER TABLE users MODIFY mobile VARCHAR(15) NULL;

-- vehicles: document paths become optional.
ALTER TABLE vehicles
    MODIFY permit_doc_path VARCHAR(255) NULL,
    MODIFY rc_doc_path VARCHAR(255) NULL,
    MODIFY dl_doc_path VARCHAR(255) NULL,
    MODIFY vehicle_photo_path VARCHAR(255) NULL;

-- rate limiting table (also auto-created on demand by includes/security.php,
-- this just gets it in place up front).
CREATE TABLE IF NOT EXISTS rate_limits (
    rl_key VARCHAR(190) PRIMARY KEY,
    attempts INT UNSIGNED NOT NULL DEFAULT 1,
    window_start DATETIME NOT NULL,
    locked_until DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- vehicle document verification OFF by default (manual review + uploads
-- hidden until there's enough volume to justify the friction again).
INSERT INTO settings (setting_key, setting_value) VALUES ('vehicle_verification_enabled', '0')
    ON DUPLICATE KEY UPDATE setting_key = setting_key;
