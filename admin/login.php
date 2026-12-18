<?php
require_once __DIR__ . '/../includes/functions.php';

// Admin login is intentionally separate from the Google/Facebook login used
// by ordinary users: it's a small, trusted group, and a password (not a
// third-party account) keeps it under GoByCab's own control. It's rate
// limited and lockout-protected below.
if (currentUserId()) {
    $u = currentUser();
    if ($u && $u['is_admin'] && !$u['is_suspended']) redirect('/admin/index.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfVerify();
    $identifier = trim($_POST['identifier'] ?? '');
    $password = (string) ($_POST['password'] ?? '');
    $ip = clientIp();

    // Two independent brake pedals: per-IP (stops a scripted attack from
    // anywhere) and per-account (stops distributed attempts at one admin).
    $ipOk = rateLimitCheck('admin_login_ip', $ip, 20, 900, 900);
    $acctOk = $identifier === '' ? true : rateLimitCheck('admin_login_acct', strtolower($identifier), 6, 900, 900);

    if (!$ipOk || !$acctOk) {
        $error = 'Too many failed attempts. Please wait 15 minutes and try again.';
    } elseif ($identifier === '' || $password === '') {
        $error = 'Please enter your admin email/mobile and password.';
    } else {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE is_admin = 1 AND (email = ? OR mobile = ?) LIMIT 1');
        $stmt->execute([$identifier, $identifier]);
        $admin = $stmt->fetch();

        if (!$admin || empty($admin['password_hash']) || !password_verify($password, $admin['password_hash'])) {
            $error = 'Incorrect email/mobile or password.';
        } elseif (!empty($admin['is_suspended'])) {
            $error = 'This admin account is suspended.';
        } else {
            rateLimitReset('admin_login_ip', $ip);
            rateLimitReset('admin_login_acct', strtolower($identifier));
            establishSession((int) $admin['id']);
            redirect('/admin/index.php');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Login - GoByCab</title>
    <link rel="stylesheet" href="/assets/css/style.css"><link rel="icon" href="/assets/images/favicon.ico"><link rel="icon" type="image/png" href="/assets/images/favicon-32.png"><link rel="apple-touch-icon" href="/assets/images/apple-touch-icon.png">
</head>
<body>
<div class="card auth-card">
    <h1>🚕 GoByCab Admin</h1>
    <p class="muted">Admin-only login. Ye panel normal user login se alag hai.</p>

    <?php if ($error): ?><p class="error"><?= h($error) ?></p><?php endif; ?>

    <form method="post">
        <?= csrfField() ?>
        <label>Admin email or mobile</label>
        <input type="text" name="identifier" required autofocus>
        <label>Password</label>
        <input type="password" name="password" required>
        <button type="submit">Login</button>
    </form>
</div>
</body>
</html>
