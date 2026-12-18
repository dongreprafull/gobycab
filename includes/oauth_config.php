<?php
// Google / Facebook OAuth app credentials.
//
// Real secrets never live in this repo (it's public on GitHub). On the real
// server, either set the environment variables below, or create
// includes/oauth.local.php (gitignored, same pattern as includes/db.local.php)
// that sets the four variables. Until real values are filled in, social
// login buttons will show a friendly "not configured yet" message instead
// of crashing.

$GOOGLE_CLIENT_ID     = getenv('GOBYCAB_GOOGLE_CLIENT_ID') ?: '';
$GOOGLE_CLIENT_SECRET = getenv('GOBYCAB_GOOGLE_CLIENT_SECRET') ?: '';
$FACEBOOK_APP_ID      = getenv('GOBYCAB_FACEBOOK_APP_ID') ?: '';
$FACEBOOK_APP_SECRET  = getenv('GOBYCAB_FACEBOOK_APP_SECRET') ?: '';

$oauthLocalConfig = __DIR__ . '/oauth.local.php';
if (file_exists($oauthLocalConfig)) {
    require $oauthLocalConfig; // may override the 4 variables above
}

define('GOBYCAB_GOOGLE_CLIENT_ID', $GOOGLE_CLIENT_ID);
define('GOBYCAB_GOOGLE_CLIENT_SECRET', $GOOGLE_CLIENT_SECRET);
define('GOBYCAB_FACEBOOK_APP_ID', $FACEBOOK_APP_ID);
define('GOBYCAB_FACEBOOK_APP_SECRET', $FACEBOOK_APP_SECRET);

function googleLoginConfigured(): bool {
    return GOBYCAB_GOOGLE_CLIENT_ID !== '' && GOBYCAB_GOOGLE_CLIENT_SECRET !== '';
}

function facebookLoginConfigured(): bool {
    return GOBYCAB_FACEBOOK_APP_ID !== '' && GOBYCAB_FACEBOOK_APP_SECRET !== '';
}

/** Always https, always the real host -- used to build OAuth redirect URIs. */
function siteBaseUrl(): string {
    $host = $_SERVER['HTTP_HOST'] ?? 'gobycab.in';
    return 'https://' . $host;
}
