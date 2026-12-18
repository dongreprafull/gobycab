<?php
// Firebase Cloud Messaging (push notifications) service account.
//
// Real secrets never live in this repo (it's public on GitHub). On the real
// server, either set the environment variables below, or create
// includes/firebase.local.php (gitignored, same pattern as includes/db.local.php
// and includes/oauth.local.php) that sets $FCM_SERVICE_ACCOUNT_JSON to the raw
// contents of the service account JSON file downloaded from Firebase Console ->
// Project settings -> Service accounts -> Generate new private key. Until a real
// value is filled in, sendPushToUser() silently no-ops instead of crashing.

$FCM_SERVICE_ACCOUNT_JSON = getenv('GOBYCAB_FCM_SERVICE_ACCOUNT_JSON') ?: '';

$fcmLocalConfig = __DIR__ . '/firebase.local.php';
if (file_exists($fcmLocalConfig)) {
    require $fcmLocalConfig; // may set $FCM_SERVICE_ACCOUNT_JSON
}

define('GOBYCAB_FCM_SERVICE_ACCOUNT_JSON', $FCM_SERVICE_ACCOUNT_JSON);

function fcmConfigured(): bool {
    return GOBYCAB_FCM_SERVICE_ACCOUNT_JSON !== '';
}

/** Decoded service account (project_id, client_email, private_key, token_uri, ...), or null. */
function fcmServiceAccount(): ?array {
    if (!fcmConfigured()) return null;
    $decoded = json_decode(GOBYCAB_FCM_SERVICE_ACCOUNT_JSON, true);
    return is_array($decoded) ? $decoded : null;
}
