<?php
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

$userId = currentUserId();
$user = currentUser();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfVerify();
    $name = trim($_POST['name'] ?? '');
    $mobile = trim($_POST['mobile'] ?? '');

    if ($name === '' || mb_strlen($name) > 120) {
        $error = 'Please enter a valid name.';
    } elseif (!preg_match('/^[6-9]\d{9}$/', $mobile)) {
        $error = 'Please enter a valid 10-digit Indian mobile number.';
    } else {
        $dupStmt = $pdo->prepare('SELECT id FROM users WHERE mobile = ? AND id != ?');
        $dupStmt->execute([$mobile, $userId]);
        if ($dupStmt->fetch()) {
            $error = 'This mobile number is already in use by another account.';
        } else {
            $pdo->prepare('UPDATE users SET name = ?, mobile = ? WHERE id = ?')->execute([$name, $mobile, $userId]);
            $user['name'] = $name;
            $user['mobile'] = $mobile;
            $success = 'Profile updated.';
        }
    }
}

$vStmt = $pdo->prepare('SELECT * FROM vehicles WHERE user_id = ? ORDER BY id DESC');
$vStmt->execute([$userId]);
$vehicles = $vStmt->fetchAll();

if (isset($_GET['deleted'])) $success = $success ?: 'Vehicle deleted.';
if (($_GET['error'] ?? '') === 'hasrides') {
    $error = $error ?: "This vehicle has rides on record and can't be deleted (keeps ride history intact). You can edit its details instead.";
} elseif (($_GET['error'] ?? '') === 'notfound') {
    $error = $error ?: 'Vehicle not found.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><title>My Profile - GoByCab</title><link rel="stylesheet" href="/assets/css/style.css"><link rel="icon" href="/assets/images/favicon.ico"><link rel="icon" type="image/png" href="/assets/images/favicon-32.png"><link rel="apple-touch-icon" href="/assets/images/apple-touch-icon.png"></head>
<body>
<?php include __DIR__ . '/_nav.php'; ?>

<div class="card">
    <h1>My Profile</h1>
    <?php if ($error): ?><p class="error"><?= h($error) ?></p><?php endif; ?>
    <?php if ($success): ?><p class="success"><?= h($success) ?></p><?php endif; ?>

    <?php if ($user['avatar_url']): ?>
        <img src="<?= h($user['avatar_url']) ?>" alt="Profile photo" style="width:64px;height:64px;border-radius:50%;margin-bottom:10px;">
    <?php endif; ?>

    <form method="post">
        <?= csrfField() ?>
        <label>Name</label>
        <input type="text" name="name" value="<?= h($user['name']) ?>" required maxlength="120">

        <label>Mobile number</label>
        <input type="tel" name="mobile" value="<?= h($user['mobile'] ?: '') ?>" placeholder="10-digit mobile" required pattern="[6-9][0-9]{9}">
        <p class="muted" style="margin-top:-6px;">Used for ride chat/calling -- never for signing in.</p>

        <label>Email</label>
        <input type="email" value="<?= h($user['email'] ?: '') ?>" disabled>
        <p class="muted" style="margin-top:-6px;">Linked from your Google/Facebook sign-in, can't be changed here.</p>

        <button type="submit">Save Changes</button>
    </form>
</div>

<div class="card">
    <h2>My Vehicles</h2>
    <p><a href="/public/add_vehicle.php" class="btn-chat">+ Add a new vehicle</a></p>

    <?php if (!$vehicles): ?>
        <p class="muted">You haven't registered any vehicles yet.</p>
    <?php endif; ?>

    <?php foreach ($vehicles as $v): ?>
        <div class="ride-card-static">
            <strong><?= $v['car_name'] ? h($v['car_name']) . ' &mdash; ' : '' ?><?= h($v['vehicle_number']) ?></strong>
            <span class="muted"><?= $v['category_seats'] ?>-Seater</span>
            &middot; <span class="pill pill-<?= h($v['status']) ?>"><?= h($v['status']) ?></span>
            <?php if ($v['status'] === 'rejected' && $v['rejection_reason']): ?>
                <br><span class="muted">Reason: <?= h($v['rejection_reason']) ?></span>
            <?php endif; ?>
            <br>
            <a href="/public/edit_vehicle.php?id=<?= $v['id'] ?>" class="btn-chat">Edit</a>
            <form method="post" action="/public/delete_vehicle.php" class="inline-form" onsubmit="return confirm('Delete this vehicle? This cannot be undone.');">
                <?= csrfField() ?>
                <input type="hidden" name="vehicle_id" value="<?= $v['id'] ?>">
                <button type="submit">Delete</button>
            </form>
        </div>
    <?php endforeach; ?>
</div>
</body>
</html>
