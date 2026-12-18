<?php
// Google / Facebook OAuth: both the browser (authorization-code) flow used
// by the website, and the token-verification used by the Android app
// (which signs in natively and just hands us the resulting token).

require_once __DIR__ . '/oauth_config.php';
require_once __DIR__ . '/security.php';

/* ============================= GOOGLE ============================= */

function googleAuthUrl(string $redirectUri, string $state): string {
    $params = [
        'client_id' => GOBYCAB_GOOGLE_CLIENT_ID,
        'redirect_uri' => $redirectUri,
        'response_type' => 'code',
        'scope' => 'openid email profile',
        'state' => $state,
        'prompt' => 'select_account',
    ];
    return 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params);
}

/** Exchanges a browser-flow ?code=... for the user's verified profile. */
function googleExchangeCodeForProfile(string $code, string $redirectUri): ?array {
    $resp = httpPostForm('https://oauth2.googleapis.com/token', [
        'code' => $code,
        'client_id' => GOBYCAB_GOOGLE_CLIENT_ID,
        'client_secret' => GOBYCAB_GOOGLE_CLIENT_SECRET,
        'redirect_uri' => $redirectUri,
        'grant_type' => 'authorization_code',
    ]);
    if (!$resp || empty($resp['id_token'])) return null;
    return verifyGoogleIdToken($resp['id_token']);
}

/**
 * Verifies a Google ID token (used both for the web code-exchange above,
 * and directly for the Android app, which obtains an ID token via Google
 * Identity Services / Credential Manager and sends it straight to our API).
 * Uses Google's tokeninfo endpoint, which validates the signature and
 * expiry for us -- simple and dependency-free, fine at GoByCab's volume.
 */
function verifyGoogleIdToken(string $idToken): ?array {
    $info = httpGetJson('https://oauth2.googleapis.com/tokeninfo?id_token=' . urlencode($idToken));
    if (!$info || empty($info['sub'])) return null;

    $validIssuer = in_array($info['iss'] ?? '', ['accounts.google.com', 'https://accounts.google.com'], true);
    if (!$validIssuer) return null;

    // The audience must be one of our own client IDs (web client; the
    // Android app is configured to request an ID token for this same
    // web client ID, which is Google's documented approach).
    $aud = $info['aud'] ?? '';
    if ($aud !== GOBYCAB_GOOGLE_CLIENT_ID) return null;

    if (($info['email_verified'] ?? 'false') !== 'true' && ($info['email_verified'] ?? false) !== true) {
        // Still allow it through if there's simply no email on the account,
        // but if Google explicitly marked it unverified, reject.
        if (!empty($info['email'])) return null;
    }

    return [
        'provider' => 'google',
        'provider_id' => $info['sub'],
        'email' => $info['email'] ?? null,
        'name' => $info['name'] ?? ($info['given_name'] ?? ''),
        'avatar' => $info['picture'] ?? null,
    ];
}

/* ============================ FACEBOOK ============================= */

function facebookAuthUrl(string $redirectUri, string $state): string {
    $params = [
        'client_id' => GOBYCAB_FACEBOOK_APP_ID,
        'redirect_uri' => $redirectUri,
        'state' => $state,
        'scope' => 'email,public_profile',
        'response_type' => 'code',
    ];
    return 'https://www.facebook.com/v19.0/dialog/oauth?' . http_build_query($params);
}

function facebookExchangeCodeForProfile(string $code, string $redirectUri): ?array {
    $tokenResp = httpGetJson('https://graph.facebook.com/v19.0/oauth/access_token?' . http_build_query([
        'client_id' => GOBYCAB_FACEBOOK_APP_ID,
        'client_secret' => GOBYCAB_FACEBOOK_APP_SECRET,
        'redirect_uri' => $redirectUri,
        'code' => $code,
    ]));
    if (!$tokenResp || empty($tokenResp['access_token'])) return null;
    return verifyFacebookAccessToken($tokenResp['access_token']);
}

/** Verifies a Facebook user access token (web flow above, or sent directly by the Android app after native Facebook Login). */
function verifyFacebookAccessToken(string $accessToken): ?array {
    // appsecret_proof proves the request comes from our server, not a
    // replayed/forged token -- recommended by Facebook for server-side calls.
    $proof = hash_hmac('sha256', $accessToken, GOBYCAB_FACEBOOK_APP_SECRET);

    // Validate the token actually belongs to OUR app before trusting it.
    $appToken = GOBYCAB_FACEBOOK_APP_ID . '|' . GOBYCAB_FACEBOOK_APP_SECRET;
    $debug = httpGetJson('https://graph.facebook.com/debug_token?' . http_build_query([
        'input_token' => $accessToken,
        'access_token' => $appToken,
    ]));
    $data = $debug['data'] ?? null;
    if (!$data || empty($data['is_valid']) || ($data['app_id'] ?? '') !== GOBYCAB_FACEBOOK_APP_ID) {
        return null;
    }

    $profile = httpGetJson('https://graph.facebook.com/me?' . http_build_query([
        'fields' => 'id,name,email,picture',
        'access_token' => $accessToken,
        'appsecret_proof' => $proof,
    ]));
    if (!$profile || empty($profile['id'])) return null;

    return [
        'provider' => 'facebook',
        'provider_id' => $profile['id'],
        'email' => $profile['email'] ?? null,
        'name' => $profile['name'] ?? '',
        'avatar' => $profile['picture']['data']['url'] ?? null,
    ];
}

/* ===================== Shared find-or-create user ==================== */

/**
 * Finds an existing user by provider id (or by matching verified email to
 * link accounts), or creates a new one. Returns the full user row.
 */
function findOrCreateOauthUser(array $profile): array {
    global $pdo;
    $column = $profile['provider'] === 'google' ? 'google_id' : 'facebook_id';

    $stmt = $pdo->prepare("SELECT * FROM users WHERE $column = ? LIMIT 1");
    $stmt->execute([$profile['provider_id']]);
    $user = $stmt->fetch();
    if ($user) return $user;

    // If the email matches an existing account (e.g. they first signed up
    // with the other provider), link this provider to it instead of
    // creating a duplicate account.
    if (!empty($profile['email'])) {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$profile['email']]);
        $existing = $stmt->fetch();
        if ($existing) {
            $pdo->prepare("UPDATE users SET $column = ? WHERE id = ?")->execute([$profile['provider_id'], $existing['id']]);
            $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
            $stmt->execute([$existing['id']]);
            return $stmt->fetch();
        }
    }

    $stmt = $pdo->prepare(
        "INSERT INTO users (name, mobile, email, password_hash, $column, avatar_url) VALUES (?, NULL, ?, '', ?, ?)"
    );
    $stmt->execute([$profile['name'] ?: '', $profile['email'] ?: null, $profile['provider_id'], $profile['avatar'] ?? null]);
    $userId = (int) $pdo->lastInsertId();
    $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
    $stmt->execute([$userId]);
    return $stmt->fetch();
}

/** A logged-in user still needs to add a contact mobile number (used for ride chat/calls) before they can post or book. */
function profileNeedsMobile(array $user): bool {
    return trim((string) ($user['mobile'] ?? '')) === '';
}
