<?php
// Shared security helpers: CSRF tokens, login/API rate-limiting, and a
// couple of small utilities. Included by includes/functions.php, so every
// page that already does `require_once functions.php` gets these for free.

/* ---------------- CSRF protection ---------------------------------
   One token per session. csrfField() prints a hidden input to drop into
   any <form method="post">; csrfVerify() must be called as the very
   first line of a POST handler. On mismatch it stops the request with
   a 403 rather than silently continuing. ------------------------- */

function csrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfField(): string {
    return '<input type="hidden" name="csrf_token" value="' . h(csrfToken()) . '">';
}

function csrfVerify(): void {
    $sent = $_POST['csrf_token'] ?? '';
    $valid = !empty($_SESSION['csrf_token']) && is_string($sent)
        && hash_equals($_SESSION['csrf_token'], $sent);
    if (!$valid) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=utf-8');
        die('Security check failed (invalid or expired form). Please go back, refresh the page, and try again.');
    }
}

/** Same check for the JSON API, where the token travels as a header instead of a POST field. */
function csrfVerifyApi(): void {
    $sent = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    $valid = !empty($_SESSION['csrf_token']) && is_string($sent)
        && hash_equals($_SESSION['csrf_token'], $sent);
    if (!$valid) {
        jsonError('Security check failed. Please retry.', 403);
    }
}

/* ---------------- Client IP --------------------------------------- */

function clientIp(): string {
    // Hostinger/shared hosting sits behind a proxy; trust the first
    // X-Forwarded-For hop only as a best-effort label (never for ACLs).
    $fwd = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? '';
    if ($fwd !== '') {
        $parts = explode(',', $fwd);
        $ip = trim($parts[0]);
        if (filter_var($ip, FILTER_VALIDATE_IP)) return $ip;
    }
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

/* ---------------- Rate limiting / brute-force lockout --------------
   DB-backed so it works the same whether the request is handled by
   PHP-FPM, CLI, or multiple servers behind a load balancer. One row
   per (action, identifier) pair. ------------------------------------ */

function ensureRateLimitsTable(): void {
    global $pdo;
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS rate_limits (
            rl_key VARCHAR(190) PRIMARY KEY,
            attempts INT UNSIGNED NOT NULL DEFAULT 1,
            window_start DATETIME NOT NULL,
            locked_until DATETIME NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );
}

/**
 * Returns true if the caller is still within limits (and records this
 * attempt); false if they've been locked out. `$action` groups attempts
 * (e.g. 'admin_login', 'oauth_callback', 'api_add_vehicle'); `$identifier`
 * is usually the client IP, optionally combined with a username/mobile.
 */
function rateLimitCheck(string $action, string $identifier, int $maxAttempts, int $windowSeconds, int $lockSeconds = 0): bool {
    global $pdo;
    ensureRateLimitsTable();
    $key = $action . ':' . $identifier;

    $stmt = $pdo->prepare('SELECT * FROM rate_limits WHERE rl_key = ?');
    $stmt->execute([$key]);
    $row = $stmt->fetch();

    $now = time();
    if (!$row) {
        $pdo->prepare('INSERT INTO rate_limits (rl_key, attempts, window_start) VALUES (?, 1, NOW())')->execute([$key]);
        return true;
    }

    if ($row['locked_until'] && strtotime($row['locked_until']) > $now) {
        return false;
    }

    $windowStart = strtotime($row['window_start']);
    if ($now - $windowStart > $windowSeconds) {
        // window expired, reset
        $pdo->prepare('UPDATE rate_limits SET attempts = 1, window_start = NOW(), locked_until = NULL WHERE rl_key = ?')->execute([$key]);
        return true;
    }

    $attempts = (int) $row['attempts'] + 1;
    if ($attempts > $maxAttempts) {
        if ($lockSeconds > 0) {
            $pdo->prepare('UPDATE rate_limits SET attempts = ?, locked_until = DATE_ADD(NOW(), INTERVAL ? SECOND) WHERE rl_key = ?')
                ->execute([$attempts, $lockSeconds, $key]);
        }
        return false;
    }

    $pdo->prepare('UPDATE rate_limits SET attempts = ? WHERE rl_key = ?')->execute([$attempts, $key]);
    return true;
}

/** Clears a rate-limit bucket, e.g. after a successful login. */
function rateLimitReset(string $action, string $identifier): void {
    global $pdo;
    ensureRateLimitsTable();
    $pdo->prepare('DELETE FROM rate_limits WHERE rl_key = ?')->execute([$action . ':' . $identifier]);
}

/* ---------------- Tiny HTTP client for OAuth calls ------------------ */

/** POST form-encoded data, return decoded JSON (or null on any failure). */
function httpPostForm(string $url, array $fields, int $timeout = 10): ?array {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query($fields),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => $timeout,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_HTTPHEADER => ['Accept: application/json'],
    ]);
    $body = curl_exec($ch);
    $ok = $body !== false && curl_errno($ch) === 0;
    curl_close($ch);
    if (!$ok) return null;
    $data = json_decode($body, true);
    return is_array($data) ? $data : null;
}

/** GET a URL, return decoded JSON (or null on any failure). */
function httpGetJson(string $url, int $timeout = 10): ?array {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => $timeout,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_HTTPHEADER => ['Accept: application/json'],
    ]);
    $body = curl_exec($ch);
    $ok = $body !== false && curl_errno($ch) === 0;
    curl_close($ch);
    if (!$ok) return null;
    $data = json_decode($body, true);
    return is_array($data) ? $data : null;
}
