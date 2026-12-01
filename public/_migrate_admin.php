<?php
// TEMPORARY one-time migration for the admin panel build. Applies new
// columns/tables to the LIVE database idempotently (safe to re-run).
// No auth gate (same pattern as earlier one-time scripts) -- removed
// from the repo right after a confirmed successful run.
require_once __DIR__ . '/../includes/functions.php';
header('Content-Type: text/plain');

function run(PDO $pdo, string $label, string $sql): void {
    try {
        $pdo->exec($sql);
        echo "OK: $label\n";
    } catch (PDOException $e) {
        // 1060 = duplicate column, 1061 = duplicate key, 1050 = table exists
        if (in_array((int) $e->errorInfo[1], [1060, 1061, 1050], true)) {
            echo "SKIP (already applied): $label\n";
        } else {
            echo "FAIL: $label -- " . $e->getMessage() . "\n";
        }
    }
}

run($pdo, 'users.is_suspended', "ALTER TABLE users ADD COLUMN is_suspended TINYINT(1) NOT NULL DEFAULT 0");
run($pdo, 'users.admin_role', "ALTER TABLE users ADD COLUMN admin_role VARCHAR(20) NULL");
run($pdo, 'vehicles.status enum', "ALTER TABLE vehicles MODIFY status ENUM('pending','approved','rejected','suspended') NOT NULL DEFAULT 'pending'");
run($pdo, 'vehicles.permit_expiry', "ALTER TABLE vehicles ADD COLUMN permit_expiry DATE NULL");
run($pdo, 'rides.status enum', "ALTER TABLE rides MODIFY status ENUM('live','full','completed','cancelled','suspended') NOT NULL DEFAULT 'live'");
run($pdo, 'misuse_reports.status enum', "ALTER TABLE misuse_reports MODIFY status ENUM('new','under_review','forwarded','verified','dismissed','closed') NOT NULL DEFAULT 'new'");
run($pdo, 'misuse_reports.admin_notes', "ALTER TABLE misuse_reports ADD COLUMN admin_notes TEXT NULL");
run($pdo, 'reviews.hidden', "ALTER TABLE reviews ADD COLUMN hidden TINYINT(1) NOT NULL DEFAULT 0");
run($pdo, 'reviews.flagged', "ALTER TABLE reviews ADD COLUMN flagged TINYINT(1) NOT NULL DEFAULT 0");

run($pdo, 'support_tickets table', "CREATE TABLE IF NOT EXISTS support_tickets (
    id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NULL, name VARCHAR(120) NULL, contact VARCHAR(150) NULL,
    subject VARCHAR(150) NOT NULL, message TEXT NOT NULL,
    status ENUM('open','in_progress','resolved','closed') NOT NULL DEFAULT 'open',
    admin_reply TEXT NULL, created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

run($pdo, 'content_pages table', "CREATE TABLE IF NOT EXISTS content_pages (
    slug VARCHAR(40) PRIMARY KEY, title VARCHAR(150) NOT NULL, body MEDIUMTEXT NULL,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

foreach ([
    ['about', 'About Us'], ['terms', 'Terms & Conditions'], ['privacy', 'Privacy Policy'],
    ['cancellation', 'Cancellation Policy'], ['safety', 'Safety Information'],
] as [$slug, $title]) {
    $stmt = $pdo->prepare("INSERT IGNORE INTO content_pages (slug, title, body) VALUES (?, ?, '')");
    $stmt->execute([$slug, $title]);
    echo "OK (or already present): content_pages $slug\n";
}

run($pdo, 'faqs table', "CREATE TABLE IF NOT EXISTS faqs (
    id INT AUTO_INCREMENT PRIMARY KEY, question VARCHAR(255) NOT NULL, answer TEXT NOT NULL,
    sort_order INT NOT NULL DEFAULT 0, active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

run($pdo, 'banners table', "CREATE TABLE IF NOT EXISTS banners (
    id INT AUTO_INCREMENT PRIMARY KEY, image_path VARCHAR(255) NOT NULL, link_url VARCHAR(255) NULL,
    sort_order INT NOT NULL DEFAULT 0, active TINYINT(1) NOT NULL DEFAULT 1, created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

run($pdo, 'cities table', "CREATE TABLE IF NOT EXISTS cities (
    id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) NOT NULL UNIQUE, active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

run($pdo, 'routes table', "CREATE TABLE IF NOT EXISTS routes (
    id INT AUTO_INCREMENT PRIMARY KEY, from_city VARCHAR(100) NOT NULL, to_city VARCHAR(100) NOT NULL,
    active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

run($pdo, 'vehicle_categories table', "CREATE TABLE IF NOT EXISTS vehicle_categories (
    id INT AUTO_INCREMENT PRIMARY KEY, seats TINYINT UNSIGNED NOT NULL, label VARCHAR(60) NOT NULL,
    active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$catCount = (int) $pdo->query('SELECT COUNT(*) FROM vehicle_categories')->fetchColumn();
if ($catCount === 0) {
    $pdo->exec("INSERT INTO vehicle_categories (seats, label) VALUES (4,'4-Seater'), (6,'6-Seater'), (7,'7-Seater'), (8,'8-Seater')");
    echo "OK: vehicle_categories seeded\n";
} else {
    echo "SKIP (already seeded): vehicle_categories\n";
}

run($pdo, 'notification_log table', "CREATE TABLE IF NOT EXISTS notification_log (
    id INT AUTO_INCREMENT PRIMARY KEY, title VARCHAR(150) NOT NULL, message TEXT NOT NULL,
    audience ENUM('all','passengers','operators','single') NOT NULL DEFAULT 'all',
    target_user_id INT NULL, channel ENUM('push','email') NOT NULL DEFAULT 'push',
    sent_count INT NOT NULL DEFAULT 0, created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

run($pdo, 'admin_action_log table', "CREATE TABLE IF NOT EXISTS admin_action_log (
    id INT AUTO_INCREMENT PRIMARY KEY, admin_id INT NOT NULL, action VARCHAR(100) NOT NULL,
    target_type VARCHAR(40) NOT NULL, target_id INT NULL, notes VARCHAR(255) NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP, INDEX (target_type, target_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

foreach ([
    ['app_name', 'GoByCab'],
    ['support_email', 'admin@gobycab.in'],
    ['support_phone', ''],
    ['notifications_email_enabled', '1'],
    ['verification_requirements', 'Tourist Permit Certificate (RTO issued), RC (Registration Certificate), Driving License, clear vehicle photo. All 4 are mandatory before a vehicle can be approved.'],
] as [$key, $val]) {
    $stmt = $pdo->prepare('INSERT IGNORE INTO settings (setting_key, setting_value) VALUES (?, ?)');
    $stmt->execute([$key, $val]);
    echo "OK (or already present): setting $key\n";
}

echo "\nMigration run complete.\n";
