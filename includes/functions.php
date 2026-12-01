<?php
require_once __DIR__ . '/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/** Currently logged-in user id, or null. */
function currentUserId(): ?int {
    return $_SESSION['user_id'] ?? null;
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
