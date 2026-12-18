<?php
// Called by the Android app after it signs the user in with Google
// natively (Credential Manager / Google Identity Services) and gets back
// an ID token. We verify that token server-side and issue our own bearer
// token -- the app never needs to know our Google client secret.
require_once __DIR__ . '/../../includes/api.php';
require_once __DIR__ . '/../../includes/oauth.php';

if (!rateLimitCheck('api_google_login', clientIp(), 30, 300, 300)) {
    jsonError('Too many attempts, please wait a few minutes and try again.', 429);
}

$in = jsonInput();
$idToken = trim($in['id_token'] ?? '');
if ($idToken === '') jsonError('Missing id_token.');

$profile = verifyGoogleIdToken($idToken);
if (!$profile) jsonError('Could not verify this Google sign-in. Please try again.', 401);

$user = findOrCreateOauthUser($profile);
$token = issueApiToken((int) $user['id']);
jsonOut(['ok' => true, 'token' => $token, 'user' => userPublic($user)]);
