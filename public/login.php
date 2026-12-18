<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/oauth.php';

if (currentUserId()) {
    redirect('/public/index.php');
}

// A short-lived random "state" value, bound to this session, is sent to
// Google/Facebook and checked again on the way back -- this is what stops
// an attacker from forging a login callback (OAuth's equivalent of a CSRF
// token for the login flow itself).
$state = bin2hex(random_bytes(16));
$_SESSION['oauth_state'] = $state;

$googleUrl = googleLoginConfigured()
    ? googleAuthUrl(siteBaseUrl() . '/public/auth_google_callback.php', $state)
    : null;
$facebookUrl = facebookLoginConfigured()
    ? facebookAuthUrl(siteBaseUrl() . '/public/auth_facebook_callback.php', $state)
    : null;

$error = $_GET['error'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Login - GoByCab</title>
    <link rel="stylesheet" href="/assets/css/style.css"><link rel="icon" href="/assets/images/favicon.ico"><link rel="icon" type="image/png" href="/assets/images/favicon-32.png"><link rel="apple-touch-icon" href="/assets/images/apple-touch-icon.png">
</head>
<body>
<div class="card auth-card">
    <h1>GoByCab</h1>
    <p class="muted">Tourist-vehicle carpooling. One login to post a ride or book a seat.</p>

    <?php if ($error): ?><p class="error"><?= h($error) ?></p><?php endif; ?>

    <div class="oauth-buttons">
        <?php if ($googleUrl): ?>
            <a href="<?= h($googleUrl) ?>" class="nav-btn oauth-btn oauth-btn-google">Continue with Google</a>
        <?php else: ?>
            <p class="muted">Google login coming soon.</p>
        <?php endif; ?>

        <?php if ($facebookUrl): ?>
            <a href="<?= h($facebookUrl) ?>" class="nav-btn oauth-btn oauth-btn-facebook">Continue with Facebook</a>
        <?php else: ?>
            <p class="muted">Facebook login coming soon.</p>
        <?php endif; ?>
    </div>

    <p class="muted" style="margin-top:16px;font-size:12px;">
        By continuing you agree to GoByCab's Terms &amp; Privacy Policy.
    </p>
</div>
</body>
</html>
