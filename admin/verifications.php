<?php
require_once __DIR__ . '/_guard.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $vehicleId = (int) $_POST['vehicle_id'];
    $action = $_POST['action'] ?? '';
    if ($action === 'approve') {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("UPDATE vehicles SET status = 'approved', reviewed_at = NOW() WHERE id = ?");
        $stmt->execute([$vehicleId]);
        $v = $pdo->prepare('SELECT user_id FROM vehicles WHERE id = ?');
        $v->execute([$vehicleId]);
        $userId = $v->fetchColumn();
        $pdo->prepare('UPDATE users SET can_post_rides = 1 WHERE id = ?')->execute([$userId]);
        $pdo->commit();
    } elseif ($action === 'reject') {
        $reason = trim($_POST['reason'] ?? 'Documents incomplete/unclear');
        $pdo->prepare("UPDATE vehicles SET status = 'rejected', rejection_reason = ?, reviewed_at = NOW() WHERE id = ?")
            ->execute([$reason, $vehicleId]);
    }
}

$pending = $pdo->query(
    "SELECT v.*, u.name, u.mobile FROM vehicles v JOIN users u ON u.id = v.user_id
     WHERE v.status = 'pending' ORDER BY v.created_at"
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><title>Vehicle Verifications - GoByCab Admin</title><link rel="stylesheet" href="/assets/css/style.css"></head>
<body>
<nav class="nav">
    <a href="/admin/index.php" class="brand">GoByCab Admin</a>
    <a href="/admin/verifications.php">Vehicle Verifications</a>
    <a href="/admin/reports.php">Misuse Reports</a>
    <a href="/admin/settings.php">Settings</a>
    <a href="/public/logout.php">Logout</a>
</nav>
<div class="card">
    <h1>Pending Vehicle Verifications</h1>
    <?php if (!$pending): ?><p class="muted">Koi pending verification nahi hai.</p><?php endif; ?>
    <?php foreach ($pending as $v): ?>
        <div class="booking-row">
            <strong><?= h($v['vehicle_number']) ?></strong> &mdash; <?= $v['category_seats'] ?>-Seater, <?= h($v['ac_type']) ?>
            &mdash; owner: <?= h($v['name']) ?> (<?= h($v['mobile']) ?>)<br>
            <a href="/<?= h($v['permit_doc_path']) ?>" target="_blank">Permit</a> &middot;
            <a href="/<?= h($v['rc_doc_path']) ?>" target="_blank">RC</a> &middot;
            <a href="/<?= h($v['dl_doc_path']) ?>" target="_blank">DL</a> &middot;
            <a href="/<?= h($v['vehicle_photo_path']) ?>" target="_blank">Photo</a>
            <form method="post" class="inline-form">
                <input type="hidden" name="vehicle_id" value="<?= $v['id'] ?>">
                <button name="action" value="approve">Approve</button>
            </form>
            <form method="post" class="inline-form">
                <input type="hidden" name="vehicle_id" value="<?= $v['id'] ?>">
                <input type="text" name="reason" placeholder="Rejection reason">
                <button name="action" value="reject">Reject</button>
            </form>
        </div>
    <?php endforeach; ?>
</div>
</body>
</html>
