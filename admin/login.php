<?php
require_once __DIR__ . '/../includes/functions.php';

// Separate admin login -- same OTP mechanism as the main site, but it never
// auto-registers a new account and only lets an is_admin=1 account in.
if (currentUserId()) {
    $u = currentUser();
    if ($u && $u['is_admin'] && !$u['is_suspended']) redirect('/admin/index.php');
}

$step = $_GET['step'] ?? 'mobile';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['mobile']) && !isset($_POST['otp'])) {
        $mobile = trim($_POST['mobile']);
        if (!preg_match('/^[6-9]\d{9}$/', $mobile)) {
            $error = 'Please enter a valid 10-digit mobile number.';
        } else {
            $stmt = $pdo->prepare('SELECT id FROM users WHERE mobile = ? AND is_admin = 1');
            $stmt->execute([$mobile]);
            if (!$stmt->fetch()) {
                $error = 'This mobile number is not linked to any admin account.';
            } else {
                $otp = (string) random_int(100000, 999999);
                $pdo->prepare('INSERT INTO otp_requests (mobile, otp_code, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 10 MINUTE))')
                    ->execute([$mobile, $otp]);
                $_SESSION['admin_pending_mobile'] = $mobile;
                $_SESSION['admin_dev_otp_preview'] = $otp;
                $step = 'otp';
            }
        }
    } elseif (isset($_POST['otp'])) {
        $mobile = $_SESSION['admin_pending_mobile'] ?? '';
        $otp = trim($_POST['otp']);
        $stmt = $pdo->prepare(
            "SELECT * FROM otp_requests WHERE mobile = ? AND otp_code = ? AND verified = 0
             AND expires_at >= NOW() ORDER BY id DESC LIMIT 1"
        );
        $stmt->execute([$mobile, $otp]);
        $row = $stmt->fetch();

        if (!$row) {
            $error = 'Incorrect or expired OTP.';
            $step = 'otp';
        } else {
            $pdo->prepare('UPDATE otp_requests SET verified = 1 WHERE id = ?')->execute([$row['id']]);
            $stmt = $pdo->prepare('SELECT * FROM users WHERE mobile = ? AND is_admin = 1');
            $stmt->execute([$mobile]);
            $admin = $stmt->fetch();
            if (!$admin) {
                $error = 'Admin account not found.';
            } elseif ($admin['is_suspended']) {
                $error = 'This admin account is suspended.';
            } else {
                $_SESSION['user_id'] = (int) $admin['id'];
                unset($_SESSION['admin_pending_mobile'], $_SESSION['admin_dev_otp_preview']);
                redirect('/admin/index.php');
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Login - GoByCab</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
<div class="card auth-card">
    <h1>🚕 GoByCab Admin</h1>
    <p class="muted">Admin-only login. Ye panel normal user login se alag hai.</p>

    <?php if ($error): ?><p class="error"><?= h($error) ?></p><?php endif; ?>

    <?php if ($step === 'mobile'): ?>
        <form method="post">
            <label>Admin mobile number</label>
            <input type="tel" name="mobile" maxlength="10" placeholder="10-digit mobile" required>
            <button type="submit">Send OTP</button>
        </form>
    <?php else: ?>
        <form method="post">
            <label>Enter OTP sent to <?= h($_SESSION['admin_pending_mobile'] ?? '') ?></label>
            <input type="text" name="otp" maxlength="6" required>
            <button type="submit">Verify & Login</button>
        </form>
        <?php if (!empty($_SESSION['admin_dev_otp_preview'])): ?>
            <p class="dev-note">DEV MODE (no SMS gateway yet) — OTP: <strong><?= h($_SESSION['admin_dev_otp_preview']) ?></strong></p>
        <?php endif; ?>
    <?php endif; ?>
</div>
</body>
</html>
