<?php
require_once __DIR__ . '/../includes/functions.php';

$step = $_GET['step'] ?? 'mobile';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['mobile']) && !isset($_POST['otp'])) {
        // Step 1: request OTP
        $mobile = trim($_POST['mobile']);
        if (!preg_match('/^[6-9]\d{9}$/', $mobile)) {
            $error = 'Please enter a valid 10-digit mobile number.';
        } else {
            $otp = (string) random_int(100000, 999999);
            $stmt = $pdo->prepare(
                'INSERT INTO otp_requests (mobile, otp_code, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 10 MINUTE))'
            );
            $stmt->execute([$mobile, $otp]);

            // TODO: integrate a real SMS gateway (MSG91 / Twilio / etc.) here.
            // For now the OTP is only shown on-screen (dev mode) so the flow
            // can be tested end-to-end before an SMS provider is wired up.
            $_SESSION['pending_mobile'] = $mobile;
            $_SESSION['dev_otp_preview'] = $otp;
            $step = 'otp';
        }
    } elseif (isset($_POST['otp'])) {
        // Step 2: verify OTP
        $mobile = $_SESSION['pending_mobile'] ?? '';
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

            $stmt = $pdo->prepare('SELECT * FROM users WHERE mobile = ?');
            $stmt->execute([$mobile]);
            $user = $stmt->fetch();

            if (!$user) {
                $stmt = $pdo->prepare(
                    "INSERT INTO users (name, mobile, password_hash) VALUES ('', ?, '')"
                );
                $stmt->execute([$mobile]);
                $userId = (int) $pdo->lastInsertId();
                $_SESSION['user_id'] = $userId;
                unset($_SESSION['pending_mobile'], $_SESSION['dev_otp_preview']);
                redirect('/public/complete_profile.php');
            }

            $_SESSION['user_id'] = (int) $user['id'];
            unset($_SESSION['pending_mobile'], $_SESSION['dev_otp_preview']);
            redirect('/public/index.php');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Login - GoByCab</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
<div class="card auth-card">
    <h1>GoByCab</h1>
    <p class="muted">Tourist-vehicle carpooling. One login to post a ride or book a seat.</p>

    <?php if ($error): ?><p class="error"><?= h($error) ?></p><?php endif; ?>

    <?php if ($step === 'mobile'): ?>
        <form method="post">
            <label>Mobile number</label>
            <input type="tel" name="mobile" maxlength="10" placeholder="10-digit mobile" required>
            <button type="submit">Send OTP</button>
        </form>
    <?php else: ?>
        <form method="post">
            <label>Enter OTP sent to <?= h($_SESSION['pending_mobile'] ?? '') ?></label>
            <input type="text" name="otp" maxlength="6" required>
            <button type="submit">Verify & Continue</button>
        </form>
        <?php if (!empty($_SESSION['dev_otp_preview'])): ?>
            <p class="dev-note">DEV MODE (no SMS gateway yet) — OTP: <strong><?= h($_SESSION['dev_otp_preview']) ?></strong></p>
        <?php endif; ?>
    <?php endif; ?>
</div>
</body>
</html>
