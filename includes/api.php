<?php
// Shared bootstrap for all JSON API endpoints consumed by the native Android app.
// Auth model: a bearer token (api_tokens table) maps to a user_id, sent as
// "Authorization: Bearer <token>". Session cookies are NOT used here since a
// native HTTP client doesn't carry PHP's session cookie by default.

require_once __DIR__ . '/functions.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Authorization, Content-Type');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

function jsonInput(): array {
    $raw = file_get_contents('php://input');
    if ($raw === '' || $raw === false) return [];
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

function jsonOut($data, int $code = 200): void {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function jsonError(string $message, int $code = 400): void {
    jsonOut(['ok' => false, 'error' => $message], $code);
}

function ensureApiTokensTable(): void {
    global $pdo;
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS api_tokens (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            token VARCHAR(64) NOT NULL UNIQUE,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX (user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );
}

function issueApiToken(int $userId): string {
    global $pdo;
    ensureApiTokensTable();
    $token = bin2hex(random_bytes(32));
    $stmt = $pdo->prepare('INSERT INTO api_tokens (user_id, token) VALUES (?, ?)');
    $stmt->execute([$userId, $token]);
    return $token;
}

/** Authenticated user id from the Authorization: Bearer header, or null. */
function apiAuthUserId(): ?int {
    global $pdo;
    $header = $_SERVER['HTTP_AUTHORIZATION'] ?? ($_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');
    if (!$header && function_exists('getallheaders')) {
        foreach (getallheaders() as $k => $v) {
            if (strtolower($k) === 'authorization') { $header = $v; break; }
        }
    }
    if (!preg_match('/Bearer\s+(.+)/i', $header, $m)) return null;
    ensureApiTokensTable();
    $stmt = $pdo->prepare('SELECT user_id FROM api_tokens WHERE token = ?');
    $stmt->execute([trim($m[1])]);
    $row = $stmt->fetch();
    return $row ? (int) $row['user_id'] : null;
}

function requireApiAuth(): int {
    $id = apiAuthUserId();
    if (!$id) jsonError('Login required.', 401);
    return $id;
}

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
}

/** Loads a booking + its ride, and checks the given user is the driver or passenger on it. Exits with 403/404 if not. */
function loadBookingForParty(int $bookingId, int $userId): array {
    global $pdo;
    $stmt = $pdo->prepare(
        'SELECT b.*, r.driver_id FROM bookings b JOIN rides r ON r.id = b.ride_id WHERE b.id = ?'
    );
    $stmt->execute([$bookingId]);
    $booking = $stmt->fetch();
    if (!$booking) jsonError('Booking not found.', 404);
    $isDriver = (int) $booking['driver_id'] === $userId;
    $isPassenger = (int) $booking['passenger_id'] === $userId;
    if (!$isDriver && !$isPassenger) jsonError('Not allowed.', 403);
    $booking['_is_driver'] = $isDriver;
    $booking['_other_user_id'] = $isDriver ? (int) $booking['passenger_id'] : (int) $booking['driver_id'];
    return $booking;
}

function userPublic(array $u): array {
    return [
        'id' => (int) $u['id'],
        'name' => $u['name'] ?: '',
        'mobile' => $u['mobile'] ?? null,
        'email' => $u['email'] ?? null,
        'avatar_url' => $u['avatar_url'] ?? null,
        'is_admin' => !empty($u['is_admin']),
        'profile_complete' => trim($u['name'] ?? '') !== '' && trim((string) ($u['mobile'] ?? '')) !== '',
    ];
}
