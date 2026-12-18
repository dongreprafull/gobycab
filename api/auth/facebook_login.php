<?php
// Called by the Android app after it signs the user in with the native
// Facebook Login SDK and gets back a user access token.
require_once __DIR__ . '/../../includes/api.php';
require_once __DIR__ . '/../../includes/oauth.php';

if (!rateLimitCheck('api_facebook_login', clientIp(), 30, 300, 300)) {
    jsonError('Too many attempts, please wait a few minutes and try again.', 429);
}

$in = jsonInput();
$accessToken = trim($in['access_token'] ?? '');
if ($accessToken === '') jsonError('Missing access_token.');

$profile = verifyFacebookAccessToken($accessToken);
if (!$profile) jsonError('Could not verify this Facebook sign-in. Please try again.', 401);

$user = findOrCreateOauthUser($profile);
$token = issueApiToken((int) $user['id']);
jsonOut(['ok' => true, 'token' => $token, 'user' => userPublic($user)]);
