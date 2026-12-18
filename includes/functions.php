<?php
require_once __DIR__ . '/db.php';

// Production error handling: never show stack traces / file paths to
// visitors (set GOBYCAB_DEBUG=1 in your local env to see errors while
// developing). Real errors still go to the PHP error log either way.
if (!getenv('GOBYCAB_DEBUG')) {
    ini_set('display_errors', '0');
    ini_set('display_startup_errors', '0');
    error_reporting(E_ALL);
}

if (session_status() === PHP_SESSION_NONE) {
    // Harden the session cookie before starting the session: HttpOnly stops
    // JavaScript (incl. an XSS payload) from reading it, Secure stops it
    // ever being sent over plain HTTP, SameSite=Lax stops it being sent on
    // cross-site POSTs (the main CSRF delivery vector), and a short-ish
    // lifetime limits the damage of a stolen cookie.
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_name('gbc_sid');
    session_start();
}

require_once __DIR__ . '/security.php';

/** Currently logged-in user id, or null. */
function currentUserId(): ?int {
    return $_SESSION['user_id'] ?? null;
}

/**
 * Logs a user in. Regenerates the session id first (session fixation
 * protection: an attacker who handed the victim a pre-known session id
 * before login can't ride along after it).
 */
function establishSession(int $userId): void {
    session_regenerate_id(true);
    $_SESSION['user_id'] = $userId;
}

function requireLogin(): void {
    if (!currentUserId()) {
        header('Location: /public/login.php');
        exit;
    }
}

function currentUser(): ?array {
    global $pdo;
    $id = currentUserId();
    if (!$id) return null;
    $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

/* ---------------- Settings (admin-configurable) ---------------- */

function getSetting(string $key, $default = null) {
    global $pdo;
    $stmt = $pdo->prepare('SELECT setting_value FROM settings WHERE setting_key = ?');
    $stmt->execute([$key]);
    $row = $stmt->fetch();
    return $row ? $row['setting_value'] : $default;
}

function setSetting(string $key, string $value): void {
    global $pdo;
    $stmt = $pdo->prepare(
        'INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
    );
    $stmt->execute([$key, $value]);
}

function perSeatChargeEnabled(): bool {
    return getSetting('per_seat_charge_enabled', '0') === '1';
}

function perSeatChargeRate(): float {
    return (float) getSetting('per_seat_charge_rate', '49.00');
}

/**
 * Document upload + manual admin verification for a vehicle is turned OFF
 * for now (early-growth phase: fewer signup hoops). Flip
 * vehicle_verification_enabled back to '1' in Settings once there are
 * enough users that manual document checks are worth the friction again --
 * no code change needed, admin/vehicles.php and add_vehicle.php both read
 * this flag.
 */
function vehicleVerificationEnabled(): bool {
    return getSetting('vehicle_verification_enabled', '0') === '1';
}

/* ---------------- Cancellation-penalty rule ---------------------
   If a user (as driver or passenger) cancels 2 times on the same
   calendar day, they cannot post a new ride or make a new booking
   for the rest of that day. Resets automatically the next day
   because the check only counts rows from "today".
------------------------------------------------------------------ */

function cancellationsToday(int $userId): int {
    global $pdo;
    $stmt = $pdo->prepare(
        'SELECT COUNT(*) AS c FROM cancellations
         WHERE user_id = ? AND DATE(cancelled_at) = CURDATE()'
    );
    $stmt->execute([$userId]);
    return (int) $stmt->fetch()['c'];
}

function isBlockedForCancellationsToday(int $userId): bool {
    return cancellationsToday($userId) >= 2;
}

function logCancellation(int $userId, string $role, string $reason, ?int $bookingId = null, ?int $rideId = null): void {
    global $pdo;
    $stmt = $pdo->prepare(
        'INSERT INTO cancellations (user_id, booking_id, ride_id, role, reason)
         VALUES (?, ?, ?, ?, ?)'
    );
    $stmt->execute([$userId, $bookingId, $rideId, $role, $reason]);
}

/* ---------------- Dues gate (per-seat charge) -------------------
   A driver cannot post a new ride while they have any due in
   status 'due' (ride completed, amount payable, not yet cleared).
------------------------------------------------------------------ */

function pendingDueAmount(int $userId): float {
    global $pdo;
    $stmt = $pdo->prepare(
        "SELECT COALESCE(SUM(amount), 0) AS total FROM dues WHERE user_id = ? AND status = 'due'"
    );
    $stmt->execute([$userId]);
    return (float) $stmt->fetch()['total'];
}

function isBlockedForDues(int $userId): bool {
    return pendingDueAmount($userId) > 0;
}

/* ---------------- Seat map helpers ------------------------------- */

/** Allowed car categories and how many of the seats are bookable (total minus driver's own seat). */
function categoryBookableSeats(int $categorySeats): int {
    $map = [4 => 3, 6 => 5, 7 => 6, 8 => 7];
    return $map[$categorySeats] ?? max(0, $categorySeats - 1);
}

/**
 * Admin-managed vehicle categories (seats + label), e.g. "4-Seater", "7-Seater".
 * Shown to drivers when they register/edit a vehicle. Edit from
 * /admin/settings.php?tab=categories -- changes there reflect here immediately,
 * no deploy needed.
 */
function activeVehicleCategories(): array {
    global $pdo;
    return $pdo->query('SELECT seats, label FROM vehicle_categories WHERE active = 1 ORDER BY seats')->fetchAll();
}

/** The plain seat-count list from activeVehicleCategories(), for validation (in_array checks). */
function activeVehicleCategorySeats(): array {
    return array_map(fn($c) => (int) $c['seats'], activeVehicleCategories());
}

function seatLabels(int $bookableSeats): array {
    $labels = [];
    for ($i = 1; $i <= $bookableSeats; $i++) {
        $labels[] = 'S' . $i;
    }
    return $labels;
}

/* ---------------- Small utilities -------------------------------- */

function h(string $s): string {
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

function redirect(string $path): void {
    header("Location: $path");
    exit;
}

/* ---------------- Admin panel helpers ----------------------------- */

/**
 * Normalizes a free-text location (a typed city name, a full address, or a
 * reverse-geocoded place like "Hadapsar, Pune, Maharashtra") down to a known
 * city from the admin-managed `cities` table, so a ride posted from anywhere
 * within a city, and a search for that city, always match on the same token.
 * Falls back to the original (trimmed) text when no known city is found in
 * it, so free-text routes for cities not yet in the table still work via the
 * existing LIKE-based matching.
 */
function resolveCityToken(string $text): string {
    global $pdo;
    $text = trim($text);
    if ($text === '') return $text;
    static $cities = null;
    if ($cities === null) {
        $cities = $pdo->query('SELECT name FROM cities WHERE active = 1')->fetchAll(PDO::FETCH_COLUMN) ?: [];
        // Longest names first, so e.g. "Navi Mumbai" matches before "Mumbai" would.
        usort($cities, fn($a, $b) => mb_strlen($b) <=> mb_strlen($a));
    }
    foreach ($cities as $city) {
        if ($city !== '' && stripos($text, $city) !== false) return $city;
    }
    return $text;
}

/** Records an admin action for the "verification history" / "track history" views. */
function logAdminAction(int $adminId, string $action, string $targetType, ?int $targetId, ?string $notes = null): void {
    global $pdo;
    $pdo->prepare('INSERT INTO admin_action_log (admin_id, action, target_type, target_id, notes) VALUES (?, ?, ?, ?, ?)')
        ->execute([$adminId, $action, $targetType, $targetId, $notes]);
}
