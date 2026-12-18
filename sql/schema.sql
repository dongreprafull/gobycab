-- GoByCab database schema
-- Tourist-vehicle-only carpooling platform (web + android, shared backend)

CREATE DATABASE IF NOT EXISTS gobycab CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE gobycab;

-- ---------------------------------------------------------------
-- Users (single login, dual role: can post rides AND book rides)
-- ---------------------------------------------------------------
CREATE TABLE users (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name            VARCHAR(120) NOT NULL,
    mobile          VARCHAR(15) NOT NULL UNIQUE,
    email           VARCHAR(150) NULL,
    password_hash   VARCHAR(255) NOT NULL,
    photo_path      VARCHAR(255) NULL,
    is_admin        TINYINT(1) NOT NULL DEFAULT 0,
    can_post_rides  TINYINT(1) NOT NULL DEFAULT 0,  -- true only after a vehicle is admin-approved
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE otp_requests (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    mobile      VARCHAR(15) NOT NULL,
    otp_code    VARCHAR(6) NOT NULL,
    expires_at  DATETIME NOT NULL,
    verified    TINYINT(1) NOT NULL DEFAULT 0,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- Vehicles: tourist-permit vehicles only. Category fixes the seat map.
-- ---------------------------------------------------------------
CREATE TABLE vehicles (
    id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id             INT UNSIGNED NOT NULL,
    vehicle_number      VARCHAR(20) NOT NULL,
    car_name            VARCHAR(60) NULL,               -- e.g. "Maruti Suzuki Ertiga"
    category_seats      TINYINT UNSIGNED NOT NULL,     -- admin-managed, see vehicle_categories below
    ac_type             ENUM('AC','NON_AC') NULL,      -- unused: AC/Non-AC is now chosen per ride, see rides.ac_type
    permit_doc_path     VARCHAR(255) NOT NULL,          -- tourist permit certificate (RTO)
    rc_doc_path         VARCHAR(255) NOT NULL,
    dl_doc_path         VARCHAR(255) NOT NULL,
    vehicle_photo_path  VARCHAR(255) NOT NULL,
    status              ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
    rejection_reason    VARCHAR(255) NULL,
    created_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    reviewed_at         DATETIME NULL,
    CONSTRAINT fk_vehicles_user FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- Rides posted by a verified driver/owner
-- ---------------------------------------------------------------
CREATE TABLE rides (
    id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    driver_id           INT UNSIGNED NOT NULL,
    vehicle_id          INT UNSIGNED NOT NULL,
    from_city           VARCHAR(120) NOT NULL,
    to_city             VARCHAR(120) NOT NULL,
    via_stops           VARCHAR(255) NULL,
    ride_date           DATE NOT NULL,
    departure_time      TIME NOT NULL,
    price_per_seat      DECIMAL(10,2) NOT NULL,
    ac_type             ENUM('AC','NON_AC') NOT NULL DEFAULT 'NON_AC',  -- chosen by the driver when posting this ride
    seats_offered        TINYINT UNSIGNED NOT NULL,      -- how many of the bookable seats the driver is offering
    status              ENUM('live','full','completed','cancelled') NOT NULL DEFAULT 'live',
    cancel_reason       VARCHAR(255) NULL,
    created_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_rides_driver FOREIGN KEY (driver_id) REFERENCES users(id),
    CONSTRAINT fk_rides_vehicle FOREIGN KEY (vehicle_id) REFERENCES vehicles(id)
) ENGINE=InnoDB;

-- One row per physical seat in the ride (bus-booking style seat map)
CREATE TABLE ride_seats (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ride_id     INT UNSIGNED NOT NULL,
    seat_label  VARCHAR(5) NOT NULL,               -- e.g. S1, S2, S3
    status      ENUM('available','booked','blocked') NOT NULL DEFAULT 'available',
    booking_id  INT UNSIGNED NULL,                  -- set once booked
    CONSTRAINT fk_seats_ride FOREIGN KEY (ride_id) REFERENCES rides(id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- Bookings (a passenger booking 1+ seats on a ride)
-- ---------------------------------------------------------------
CREATE TABLE bookings (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ride_id         INT UNSIGNED NOT NULL,
    passenger_id    INT UNSIGNED NOT NULL,
    seats_booked    TINYINT UNSIGNED NOT NULL,
    total_fare      DECIMAL(10,2) NOT NULL,
    status          ENUM('pending','accepted','rejected','cancelled','completed') NOT NULL DEFAULT 'pending',
    cancel_reason   VARCHAR(255) NULL,
    cancelled_by    ENUM('driver','passenger') NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_bookings_ride FOREIGN KEY (ride_id) REFERENCES rides(id),
    CONSTRAINT fk_bookings_passenger FOREIGN KEY (passenger_id) REFERENCES users(id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- Cancellation log, used to enforce: 2 cancels in a day => blocked that day
-- ---------------------------------------------------------------
CREATE TABLE cancellations (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id     INT UNSIGNED NOT NULL,
    booking_id  INT UNSIGNED NULL,
    ride_id     INT UNSIGNED NULL,
    role        ENUM('driver','passenger') NOT NULL,
    reason      VARCHAR(255) NOT NULL,
    cancelled_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_cancel_user FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- Dues ledger: per-seat charge on ride posting (hidden, admin-toggled)
-- ---------------------------------------------------------------
CREATE TABLE dues (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id     INT UNSIGNED NOT NULL,
    ride_id     INT UNSIGNED NOT NULL,
    seats       TINYINT UNSIGNED NOT NULL,
    rate        DECIMAL(10,2) NOT NULL,
    amount      DECIMAL(10,2) NOT NULL,
    status      ENUM('provisional','due','cleared') NOT NULL DEFAULT 'provisional',
    -- provisional: ride posted, not yet completed. due: ride completed, payable.
    -- cleared: paid, unlocks next ride post.
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    cleared_at  DATETIME NULL,
    CONSTRAINT fk_dues_user FOREIGN KEY (user_id) REFERENCES users(id),
    CONSTRAINT fk_dues_ride FOREIGN KEY (ride_id) REFERENCES rides(id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- Reviews / ratings (both directions, after ride completion)
-- ---------------------------------------------------------------
CREATE TABLE reviews (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    booking_id  INT UNSIGNED NOT NULL,
    from_user_id INT UNSIGNED NOT NULL,
    to_user_id  INT UNSIGNED NOT NULL,
    rating      TINYINT UNSIGNED NOT NULL,   -- 1 to 5
    comment     VARCHAR(500) NULL,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_review_booking FOREIGN KEY (booking_id) REFERENCES bookings(id),
    CONSTRAINT chk_rating CHECK (rating BETWEEN 1 AND 5)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- Misuse reports: private car running under a tourist-permit claim
-- ---------------------------------------------------------------
CREATE TABLE misuse_reports (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    vehicle_number  VARCHAR(20) NOT NULL,
    photo_path      VARCHAR(255) NOT NULL,
    description     VARCHAR(500) NULL,
    reporter_name   VARCHAR(120) NULL,
    reporter_contact VARCHAR(150) NULL,
    matched_user_id INT UNSIGNED NULL,       -- filled if the number matches a registered vehicle
    status          ENUM('new','under_review','forwarded','closed') NOT NULL DEFAULT 'new',
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- Admin-configurable settings (per-seat charge toggle & rate, etc.)
-- ---------------------------------------------------------------
CREATE TABLE settings (
    setting_key     VARCHAR(60) PRIMARY KEY,
    -- TEXT, not VARCHAR(255): this table also caches the FCM OAuth access
    -- token (fcm_access_token), which runs well over 1000 characters and was
    -- silently truncated (and therefore invalid on reuse) under VARCHAR(255).
    setting_value   TEXT NOT NULL
) ENGINE=InnoDB;

INSERT INTO settings (setting_key, setting_value) VALUES
    ('per_seat_charge_enabled', '0'),   -- 0 = OFF by default, admin turns ON later
    ('per_seat_charge_rate', '49.00'),
    ('admin_report_email', 'admin@gobycab.in');

-- ---------------------------------------------------------------
-- API bearer tokens for the native Android app (issued on OTP login).
-- Also auto-created on demand by includes/api.php if missing.
-- ---------------------------------------------------------------
CREATE TABLE api_tokens (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT NOT NULL,
    token       VARCHAR(64) NOT NULL UNIQUE,
    created_at  DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX (user_id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- Per-booking chat between driver and passenger, plus a symmetric
-- "request phone number" flow: either side can request, either side
-- approves, and once approved BOTH see each other's number and can
-- call directly. Also auto-created on demand by includes/api.php.
-- ---------------------------------------------------------------
CREATE TABLE chat_messages (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    booking_id  INT NOT NULL,
    sender_id   INT NOT NULL,
    kind        ENUM('text','phone_request','phone_approved','phone_declined') NOT NULL DEFAULT 'text',
    message     VARCHAR(1000) NULL,
    created_at  DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX (booking_id)
) ENGINE=InnoDB;

CREATE TABLE phone_share (
    booking_id      INT PRIMARY KEY,
    requested_by    INT NULL,
    status          ENUM('none','requested','approved','declined') NOT NULL DEFAULT 'none',
    updated_at      DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- Admin panel support: suspension flags, admin roles, extra statuses,
-- document expiry, moderation, and new modules (support tickets,
-- content pages, FAQ, banners, cities, routes, vehicle categories,
-- notification log, admin action log). Applied to an existing live
-- DB via a one-time migration script (see admin panel build notes).
-- ---------------------------------------------------------------
ALTER TABLE users
    ADD COLUMN is_suspended TINYINT(1) NOT NULL DEFAULT 0,
    ADD COLUMN admin_role VARCHAR(20) NULL; -- e.g. 'super_admin', 'support' -- NULL for non-admins

ALTER TABLE vehicles
    MODIFY status ENUM('pending','approved','rejected','suspended') NOT NULL DEFAULT 'pending',
    ADD COLUMN permit_expiry DATE NULL;

ALTER TABLE rides
    MODIFY status ENUM('live','full','completed','cancelled','suspended') NOT NULL DEFAULT 'live';

ALTER TABLE misuse_reports
    MODIFY status ENUM('new','under_review','forwarded','verified','dismissed','closed') NOT NULL DEFAULT 'new',
    ADD COLUMN admin_notes TEXT NULL;

ALTER TABLE reviews
    ADD COLUMN hidden TINYINT(1) NOT NULL DEFAULT 0,
    ADD COLUMN flagged TINYINT(1) NOT NULL DEFAULT 0;

CREATE TABLE support_tickets (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT NULL,
    name        VARCHAR(120) NULL,
    contact     VARCHAR(150) NULL,
    subject     VARCHAR(150) NOT NULL,
    message     TEXT NOT NULL,
    status      ENUM('open','in_progress','resolved','closed') NOT NULL DEFAULT 'open',
    admin_reply TEXT NULL,
    created_at  DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE content_pages (
    slug        VARCHAR(40) PRIMARY KEY,
    title       VARCHAR(150) NOT NULL,
    body        MEDIUMTEXT NULL,
    updated_at  DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO content_pages (slug, title, body) VALUES
    ('about', 'About Us', ''),
    ('terms', 'Terms & Conditions', ''),
    ('privacy', 'Privacy Policy', ''),
    ('cancellation', 'Cancellation Policy', ''),
    ('safety', 'Safety Information', ''),
    -- Required by Facebook Login ("User Data Deletion" setting) and good
    -- practice generally: a public page telling users how to request their
    -- account/data be deleted. Real copy is filled in via the admin panel
    -- (Content Management -> Pages) / sql/migration_2026_12_data_deletion_page.sql
    -- on the live site; this seed row just keeps the slug available on a
    -- fresh install.
    ('data-deletion', 'Data Deletion Instructions', '');

CREATE TABLE faqs (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    question    VARCHAR(255) NOT NULL,
    answer      TEXT NOT NULL,
    sort_order  INT NOT NULL DEFAULT 0,
    active      TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE banners (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    image_path  VARCHAR(255) NOT NULL,
    link_url    VARCHAR(255) NULL,
    sort_order  INT NOT NULL DEFAULT 0,
    active      TINYINT(1) NOT NULL DEFAULT 1,
    created_at  DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE cities (
    id      INT AUTO_INCREMENT PRIMARY KEY,
    name    VARCHAR(100) NOT NULL UNIQUE,
    active  TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE routes (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    from_city   VARCHAR(100) NOT NULL,
    to_city     VARCHAR(100) NOT NULL,
    active      TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE vehicle_categories (
    id      INT AUTO_INCREMENT PRIMARY KEY,
    seats   TINYINT UNSIGNED NOT NULL,
    label   VARCHAR(60) NOT NULL,
    active  TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

INSERT INTO vehicle_categories (seats, label) VALUES (4,'4-Seater'), (6,'6-Seater'), (7,'7-Seater'), (8,'8-Seater');

CREATE TABLE notification_log (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    title       VARCHAR(150) NOT NULL,
    message     TEXT NOT NULL,
    audience    ENUM('all','passengers','operators','single') NOT NULL DEFAULT 'all',
    target_user_id INT NULL,
    channel     ENUM('push','email') NOT NULL DEFAULT 'push',
    sent_count  INT NOT NULL DEFAULT 0,
    created_at  DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE admin_action_log (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    admin_id    INT NOT NULL,
    action      VARCHAR(100) NOT NULL,
    target_type VARCHAR(40) NOT NULL,
    target_id   INT NULL,
    notes       VARCHAR(255) NULL,
    created_at  DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX (target_type, target_id)
) ENGINE=InnoDB;

INSERT INTO settings (setting_key, setting_value) VALUES
    ('app_name', 'GoByCab'),
    ('support_email', 'admin@gobycab.in'),
    ('support_phone', ''),
    ('notifications_email_enabled', '1'),
    ('verification_requirements', 'Tourist Permit Certificate (RTO issued), RC (Registration Certificate), Driving License, clear vehicle photo. All 4 are mandatory before a vehicle can be approved.')
    ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value);

-- ---------------------------------------------------------------
-- Dec 2026: mobile+OTP login replaced with Google/Facebook login;
-- vehicle document verification switched off by default (feature
-- flag). See sql/migration_2026_12_oauth_security.sql for the
-- idempotent ALTERs applied to any already-live database.
-- ---------------------------------------------------------------
ALTER TABLE users
    MODIFY mobile VARCHAR(15) NULL,
    ADD COLUMN google_id VARCHAR(64) NULL UNIQUE,
    ADD COLUMN facebook_id VARCHAR(64) NULL UNIQUE,
    ADD COLUMN avatar_url VARCHAR(500) NULL;

ALTER TABLE vehicles
    MODIFY permit_doc_path VARCHAR(255) NULL,
    MODIFY rc_doc_path VARCHAR(255) NULL,
    MODIFY dl_doc_path VARCHAR(255) NULL,
    MODIFY vehicle_photo_path VARCHAR(255) NULL;

CREATE TABLE IF NOT EXISTS rate_limits (
    rl_key VARCHAR(190) PRIMARY KEY,
    attempts INT UNSIGNED NOT NULL DEFAULT 1,
    window_start DATETIME NOT NULL,
    locked_until DATETIME NULL
) ENGINE=InnoDB;

INSERT INTO settings (setting_key, setting_value) VALUES
    ('vehicle_verification_enabled', '0')
    ON DUPLICATE KEY UPDATE setting_key = setting_key;

-- Dec 2026: vehicles.car_name (driver-entered car model name, e.g. "Maruti
-- Suzuki Ertiga"), picked at the same time as the category/seats. See
-- sql/migration_2026_12_car_name.sql for the idempotent ALTER applied to
-- any already-live database (this CREATE TABLE above already has it for a
-- fresh install).
