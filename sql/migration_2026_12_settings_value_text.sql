-- The FCM OAuth access token (cached in settings.setting_value under key
-- fcm_access_token, see includes/functions.php:fcmAccessToken()) runs to
-- ~1000+ characters, well past VARCHAR(255)'s limit. MySQL/MariaDB silently
-- truncate the INSERT instead of erroring, so the cached token read back on
-- the next request was corrupt and FCM sends failed with HTTP 401
-- UNAUTHENTICATED even though a "token" was present. Widen the column.
ALTER TABLE settings MODIFY COLUMN setting_value TEXT NOT NULL;
