<?php
require_once __DIR__ . '/../../includes/api.php';

// Called once the Android app has a Firebase Cloud Messaging token (and, later, once the
// website has a web-push token too). Safe to call again with the same token -- it just
// re-points it at whichever user is currently logged in.
$userId = requireApiAuth();
$in = jsonInput();
$token = trim($in['token'] ?? '');
$platform = trim($in['platform'] ?? 'android');
if ($token === '') jsonError('Token is required.');
if (!in_array($platform, ['android', 'web'], true)) jsonError('Invalid platform.');

registerPushToken($userId, $token, $platform);

jsonOut(['ok' => true]);
