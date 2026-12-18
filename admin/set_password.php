<?php
// One-time (re-usable) admin password setup/reset tool. Protected by a
// secret key that only exists in the server's environment / local config
// (never in this public repo), so it's useless to anyone who doesn't
// already have shell/hosting-panel access to the server.
//
// Set GOBYCAB_ADMIN_SETUP_KEY as an environment variable (or in
// includes/db.local.php) to a long random string, then visit:
//   /admin/set_password.php?setup_key=YOUR_KEY
// to set or reset the password for an existing is_admin=1 account.
require_once __DIR__ . '/../includes/functions.php';

$setupKey = getenv('GOBYCAB_ADMIN_SETUP_KEY') ?: '';
$given = $_GET['setup_key'] ?? $_POST['setup_key'] ?? '';

if ($setupKey === '' || !hash_equals($setupKey, (string) $given)) {
    http_response_code(404);
    die('Not found.');
}

if (!rateLimitCheck('admin_set_password', clientIp(), 10, 900, 900)) {
    die('Too many attempts, please wait a while and try again.');
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfVerify();
    $identifier = trim($_POST['identifier'] ?? '');
    $password = (string) ($_POST['password'] ?? '');

    if (strlen($password) < 10) {
        $error = 'Password must be at least 10 characters.';
    } else {
        $stmt = $pdo->prepare('SELECT id FROM users WHERE is_admin = 1 AND (email = ? OR mobile = ?) LIMIT 1');
        $stmt->execute([$identifier, $identifier]);
        $admin = $stmt->fetch();
        if (!$admin) {
            $error = 'No admin account found with that email/mobile. Create the account first (is_admin=1 in the users table), then set its password here.';
        } else {
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([$hash, $admin['id']]);
            $success = 'Password set. You can now log in at /admin/login.php.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><title>Admin Password Setup - GoByCab</title><link rel="stylesheet" href="/assets/css/style.css"><link rel="icon" href="/assets/images/favicon.ico"><link rel="icon" type="image/png" href="/assets/images/favicon-32.png"><link rel="apple-touch-icon" href="/assets/images/apple-touch-icon.png"></head>
<body>
<div class="card auth-card">
    <h1>Set Admin Password</h1>
    <p class="muted">Use this once to set (or reset) the password for an existing admin account.</p>
    <?php if ($error): ?><p class="error"><?= h($error) ?></p><?php endif; ?>
    <?php if ($success): ?><p class="success"><?= h($success) ?></p><?php endif; ?>
    <form method="post">
        <?= csrfField() ?>
        <input type="hidden" name="setup_key" value="<?= h($given) ?>">
        <label>Admin email or mobile (existing admin account)</label>
        <input type="text" name="identifier" required>
        <label>New password (min 10 characters)</label>
        <input type="password" name="password" minlength="10" required>
        <button type="submit">Set Password</button>
    </form>
</div>
</body>
</html>
