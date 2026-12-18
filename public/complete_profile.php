<?php
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

$user = currentUser();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfVerify();
    $name = trim($_POST['name'] ?? '');
    $mobile = trim($_POST['mobile'] ?? '');

    if ($name === '') {
        $error = 'Name is required.';
    } elseif (!preg_match('/^[6-9]\d{9}$/', $mobile)) {
        $error = 'Please enter a valid 10-digit mobile number (used so a driver/passenger can contact you).';
    } else {
        // Someone else may already have this number on their account.
        $dupe = $pdo->prepare('SELECT id FROM users WHERE mobile = ? AND id != ?');
        $dupe->execute([$mobile, currentUserId()]);
        if ($dupe->fetch()) {
            $error = 'This mobile number is already linked to another GoByCab account.';
        } else {
            $stmt = $pdo->prepare('UPDATE users SET name = ?, mobile = ? WHERE id = ?');
            $stmt->execute([$name, $mobile, currentUserId()]);
            redirect('/public/index.php');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><title>Complete Profile - GoByCab</title><link rel="stylesheet" href="/assets/css/style.css"><link rel="icon" href="/assets/images/favicon.ico"><link rel="icon" type="image/png" href="/assets/images/favicon-32.png"><link rel="apple-touch-icon" href="/assets/images/apple-touch-icon.png"></head>
<body>
<div class="card auth-card">
    <h1>Profile complete karo</h1>
    <p class="muted">Bas ek aakhri step &mdash; aapka mobile number taaki driver/passenger aapse contact kar sake.</p>
    <?php if ($error): ?><p class="error"><?= h($error) ?></p><?php endif; ?>
    <form method="post">
        <?= csrfField() ?>
        <label>Pura naam</label>
        <input type="text" name="name" value="<?= h($user['name'] ?? '') ?>" required>
        <label>Mobile number</label>
        <input type="tel" name="mobile" maxlength="10" placeholder="10-digit mobile" value="<?= h($user['mobile'] ?? '') ?>" required>
        <button type="submit">Save & Continue</button>
    </form>
</div>
</body>
</html>
