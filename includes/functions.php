<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/firebase_config.php';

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

/**
 * Deletes a passenger/operator account from the admin panel (passengers.php,
 * operators.php). Refuses when the user has real transaction history
 * (vehicles, rides, bookings, cancellations, dues) -- those tables have a
 * hard FOREIGN KEY on users.id with no CASCADE, so deleting would either
 * fail outright or silently destroy ride/booking records other people
 * still reference. In that case, suspending the account is the admin's
 * only option. When there's no such history, this also clears out rows in
 * tables that reference the user WITHOUT a formal FK constraint (chat
 * messages, push tokens, reviews, support tickets, etc.) so no orphaned
 * rows are left pointing at a deleted user id.
 */
function adminDeleteUser(PDO $pdo, int $userId): array {
    $blockers = [];
    foreach ([
        'vehicles' => 'SELECT COUNT(*) FROM vehicles WHERE user_id = ?',
        'rides posted as a driver' => 'SELECT COUNT(*) FROM rides WHERE driver_id = ?',
        'bookings as a passenger' => 'SELECT COUNT(*) FROM bookings WHERE passenger_id = ?',
        'cancellation records' => 'SELECT COUNT(*) FROM cancellations WHERE user_id = ?',
        'due charges' => 'SELECT COUNT(*) FROM dues WHERE user_id = ?',
    ] as $label => $sql) {
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$userId]);
        if ((int) $stmt->fetchColumn() > 0) {
            $blockers[] = $label;
        }
    }
    if ($blockers) {
        return [
            'ok' => false,
            'reason' => 'Cannot delete: this account has ' . implode(', ', $blockers)
                . ' on record. Deleting would break that history for other users. Suspend the account instead.',
        ];
    }

    ensureChatTables();
    $pdo->beginTransaction();
    try {
        $pdo->prepare('DELETE FROM chat_messages WHERE sender_id = ?')->execute([$userId]);
        $pdo->prepare('DELETE FROM chat_reads WHERE user_id = ?')->execute([$userId]);
        $pdo->prepare('DELETE FROM push_tokens WHERE user_id = ?')->execute([$userId]);
        $pdo->prepare('DELETE FROM reviews WHERE from_user_id = ? OR to_user_id = ?')->execute([$userId, $userId]);
        $pdo->prepare('DELETE FROM support_tickets WHERE user_id = ?')->execute([$userId]);
        $pdo->prepare('UPDATE misuse_reports SET matched_user_id = NULL WHERE matched_user_id = ?')->execute([$userId]);
        $pdo->prepare('UPDATE phone_share SET requested_by = NULL WHERE requested_by = ?')->execute([$userId]);
        $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$userId]);
        $pdo->commit();
        return ['ok' => true, 'reason' => ''];
    } catch (Throwable $e) {
        $pdo->rollBack();
        return ['ok' => false, 'reason' => 'Delete failed: ' . $e->getMessage()];
    }
}

/**
 * Chat + notification tables, shared by the web chat pages (public/chat.php,
 * public/chat_poll.php) and the Android chat API (api/chat/*.php). Safe to call
 * repeatedly -- each statement is CREATE TABLE IF NOT EXISTS.
 */
function ensureChatTables(): void {
    global $pdo;
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS chat_messages (
            id INT AUTO_INCREMENT PRIMARY KEY,
            booking_id INT NOT NULL,
            sender_id INT NOT NULL,
            kind ENUM('text','phone_request','phone_approved','phone_declined') NOT NULL DEFAULT 'text',
            message VARCHAR(1000) NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX (booking_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS phone_share (
            booking_id INT PRIMARY KEY,
            requested_by INT NULL,
            status ENUM('none','requested','approved','declined') NOT NULL DEFAULT 'none',
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );
    // Tracks, per reader, the last chat_messages.id they've seen in a booking's thread --
    // the basis for unread badges/counts on both web and Android.
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS chat_reads (
            booking_id INT NOT NULL,
            user_id INT NOT NULL,
            last_read_message_id INT NOT NULL DEFAULT 0,
            PRIMARY KEY (booking_id, user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );
    // Device/browser push tokens, registered once Firebase Cloud Messaging is wired up;
    // sendPushToUser() below no-ops until FCM credentials are configured.
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS push_tokens (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            token VARCHAR(255) NOT NULL,
            platform ENUM('web','android') NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uniq_token (token),
            INDEX (user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );
}

/** Marks every message up to $uptoMessageId as read by $userId in a booking's chat thread. */
function markChatRead(int $bookingId, int $userId, int $uptoMessageId): void {
    global $pdo;
    if ($uptoMessageId <= 0) return;
    ensureChatTables();
    $pdo->prepare(
        'INSERT INTO chat_reads (booking_id, user_id, last_read_message_id) VALUES (?, ?, ?)
         ON DUPLICATE KEY UPDATE last_read_message_id = GREATEST(last_read_message_id, VALUES(last_read_message_id))'
    )->execute([$bookingId, $userId, $uptoMessageId]);
}

/** Unread message count for one booking's chat thread, from $userId's point of view. */
function unreadCountForBooking(int $bookingId, int $userId): int {
    global $pdo;
    ensureChatTables();
    $stmt = $pdo->prepare('SELECT last_read_message_id FROM chat_reads WHERE booking_id = ? AND user_id = ?');
    $stmt->execute([$bookingId, $userId]);
    $lastRead = (int) ($stmt->fetchColumn() ?: 0);
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM chat_messages WHERE booking_id = ? AND id > ? AND sender_id != ?');
    $stmt->execute([$bookingId, $lastRead, $userId]);
    return (int) $stmt->fetchColumn();
}

/** Bulk version of unreadCountForBooking() for a list of booking ids -- one query instead of N. */
function unreadCountsForBookings(array $bookingIds, int $userId): array {
    if (!$bookingIds) return [];
    global $pdo;
    ensureChatTables();
    $placeholders = implode(',', array_fill(0, count($bookingIds), '?'));
    $stmt = $pdo->prepare(
        "SELECT m.booking_id, COUNT(*) AS c
         FROM chat_messages m
         LEFT JOIN chat_reads cr ON cr.booking_id = m.booking_id AND cr.user_id = ?
         WHERE m.booking_id IN ($placeholders) AND m.sender_id != ? AND m.id > COALESCE(cr.last_read_message_id, 0)
         GROUP BY m.booking_id"
    );
    $stmt->execute(array_merge([$userId], $bookingIds, [$userId]));
    $out = [];
    foreach ($stmt->fetchAll() as $row) {
        $out[(int) $row['booking_id']] = (int) $row['c'];
    }
    return $out;
}

/** Total unread chat messages across every booking thread $userId is a party to. */
function totalUnreadChatCount(int $userId): int {
    global $pdo;
    ensureChatTables();
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM chat_messages m
         JOIN bookings b ON b.id = m.booking_id
         JOIN rides r ON r.id = b.ride_id
         LEFT JOIN chat_reads cr ON cr.booking_id = m.booking_id AND cr.user_id = ?
         WHERE (b.passenger_id = ? OR r.driver_id = ?)
           AND m.sender_id != ?
           AND m.id > COALESCE(cr.last_read_message_id, 0)"
    );
    $stmt->execute([$userId, $userId, $userId, $userId]);
    return (int) $stmt->fetchColumn();
}

/** Saves/refreshes a push token for a user. Safe to call again with the same token (just moves owner). */
function registerPushToken(int $userId, string $token, string $platform): void {
    global $pdo;
    ensureChatTables();
    $pdo->prepare(
        'INSERT INTO push_tokens (user_id, token, platform) VALUES (?, ?, ?)
         ON DUPLICATE KEY UPDATE user_id = VALUES(user_id), platform = VALUES(platform)'
    )->execute([$userId, $token, $platform]);
}

/**
 * Sends a push notification to every device/browser $userId has registered, via Firebase
 * Cloud Messaging. No-ops (does nothing, throws nothing) until FCM is configured --
 * see GOBYCAB_FCM_SERVER_KEY below -- so it's safe to call from chat send paths right now.
 */
/** Base64url-encodes (no padding, +/- and _/ swapped), as every JWT/JOSE part needs. */
function base64UrlEncode(string $data): string {
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

/**
 * Exchanges the Firebase service account's private key for a short-lived OAuth2 access
 * token (FCM's HTTP v1 API needs "Bearer <access token>", not an API/server key). Signs
 * a JWT with the service account's RSA private key (openssl -- no external library
 * needed) and trades it in at Google's token endpoint. Cached in the settings table
 * (shared across requests/workers) until shortly before it expires.
 */
function fcmAccessToken(): ?string {
    $account = fcmServiceAccount();
    if (!$account || empty($account['private_key']) || empty($account['client_email'])) return null;

    $cached = getSetting('fcm_access_token');
    $expiresAt = (int) (getSetting('fcm_access_token_expires_at') ?: 0);
    if ($cached && $expiresAt > time() + 60) {
        return $cached;
    }

    $tokenUri = $account['token_uri'] ?? 'https://oauth2.googleapis.com/token';
    $now = time();
    $header = base64UrlEncode(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
    $claims = base64UrlEncode(json_encode([
        'iss' => $account['client_email'],
        'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
        'aud' => $tokenUri,
        'iat' => $now,
        'exp' => $now + 3600,
    ]));
    $unsigned = $header . '.' . $claims;

    $signature = '';
    $signed = openssl_sign($unsigned, $signature, $account['private_key'], OPENSSL_ALGO_SHA256);
    if (!$signed) return null;
    $jwt = $unsigned . '.' . base64UrlEncode($signature);

    $ch = curl_init($tokenUri);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded'],
        CURLOPT_POSTFIELDS => http_build_query([
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion' => $jwt,
        ]),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 8,
    ]);
    $response = curl_exec($ch);
    curl_close($ch);
    $parsed = $response ? json_decode($response, true) : null;
    if (!is_array($parsed) || empty($parsed['access_token'])) return null;

    setSetting('fcm_access_token', $parsed['access_token']);
    setSetting('fcm_access_token_expires_at', (string) ($now + (int) ($parsed['expires_in'] ?? 3600)));
    return $parsed['access_token'];
}

/**
 * Sends a push notification to every device $userId has registered, via Firebase Cloud
 * Messaging's HTTP v1 API. No-ops (does nothing, throws nothing) until a Firebase service
 * account is configured -- see includes/firebase_config.php -- so it's safe to call from
 * chat send paths right now, before Firebase is set up.
 *
 * Sent as a data-only message (no "notification" key): that way GbcFcmService.onMessageReceived()
 * on Android always runs and decides how to show it, whether the app is foregrounded,
 * backgrounded, or fully closed, instead of the system tray building it automatically from
 * a "notification" payload (which Android skips delivering to our code while backgrounded).
 */
function sendPushToUser(int $userId, string $title, string $body, array $data = []): void {
    global $pdo;
    $account = fcmServiceAccount();
    if (!$account || empty($account['project_id'])) return; // Firebase not configured yet -- silently skip.

    $accessToken = fcmAccessToken();
    if (!$accessToken) return;

    ensureChatTables();
    $stmt = $pdo->prepare('SELECT token FROM push_tokens WHERE user_id = ?');
    $stmt->execute([$userId]);
    $tokens = array_column($stmt->fetchAll(), 'token');
    if (!$tokens) return;

    // FCM's "data" payload values must all be strings.
    $dataPayload = array_map('strval', array_merge(['title' => $title, 'body' => $body], $data));
    $url = 'https://fcm.googleapis.com/v1/projects/' . $account['project_id'] . '/messages:send';

    foreach ($tokens as $token) {
        $payload = json_encode([
            'message' => [
                'token' => $token,
                'data' => $dataPayload,
                'android' => ['priority' => 'high'],
            ],
        ]);
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $accessToken, 'Content-Type: application/json'],
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 5,
        ]);
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        // The device uninstalled the app or the token is otherwise dead -- stop trying it.
        $errorStatus = null;
        $parsed = $response ? json_decode($response, true) : null;
        if (is_array($parsed)) {
            $errorStatus = $parsed['error']['status'] ?? null;
        }
        if ($httpCode === 404 || in_array($errorStatus, ['UNREGISTERED', 'NOT_FOUND', 'INVALID_ARGUMENT'], true)) {
            $pdo->prepare('DELETE FROM push_tokens WHERE token = ?')->execute([$token]);
        }
    }
}
