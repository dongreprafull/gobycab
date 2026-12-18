<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/oauth.php';

$state = $_GET['state'] ?? '';
$code = $_GET['code'] ?? '';

if (!empty($_GET['error'])) {
    redirect('/public/login.php?error=' . urlencode('Google login was cancelled.'));
}

if ($state === '' || empty($_SESSION['oauth_state']) || !hash_equals($_SESSION['oauth_state'], $state)) {
    redirect('/public/login.php?error=' . urlencode('Login session expired, please try again.'));
}
unset($_SESSION['oauth_state']);

// Basic abuse brake: cap how many callback attempts a single IP can make.
if (!rateLimitCheck('oauth_callback', clientIp(), 20, 300, 300)) {
    redirect('/public/login.php?error=' . urlencode('Too many attempts, please wait a few minutes and try again.'));
}

if ($code === '') {
    redirect('/public/login.php?error=' . urlencode('Google login failed, please try again.'));
}

$profile = googleExchangeCodeForProfile($code, siteBaseUrl() . '/public/auth_google_callback.php');
if (!$profile) {
    redirect('/public/login.php?error=' . urlencode('Could not verify your Google account, please try again.'));
}

$user = findOrCreateOauthUser($profile);
establishSession((int) $user['id']);

if (trim((string) $user['name']) === '') {
    redirect('/public/complete_profile.php');
}
redirect('/public/index.php');
