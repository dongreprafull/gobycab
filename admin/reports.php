<?php
require_once __DIR__ . '/_guard.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $reportId = (int) $_POST['report_id'];
    $status = $_POST['status'] ?? '';
    if (in_array($status, ['under_review', 'forwarded', 'closed'], true)) {
        $pdo->prepare('UPDATE misuse_reports SET status = ? WHERE id = ?')->execute([$status, $reportId]);
    }
}

$reports = $pdo->query('SELECT * FROM misuse_reports ORDER BY created_at DESC')->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><title>Misuse Reports - GoByCab Admin</title><link rel="stylesheet" href="/assets/css/style.css"></head>
<body>
<nav class="nav">
    <a href="/admin/index.php" class="brand">GoByCab Admin</a>
    <a href="/admin/verifications.php">Vehicle Verifications</a>
    <a href="/admin/reports.php">Misuse Reports</a>
    <a href="/admin/settings.php">Settings</a>
    <a href="/public/logout.php">Logout</a>
</nav>
<div class="card">
    <h1>Misuse Reports</h1>
    <?php if (!$reports): ?><p class="muted">Koi report nahi hai.</p><?php endif; ?>
    <?php foreach ($reports as $r): ?>
        <div class="booking-row">
            <strong><?= h($r['vehicle_number']) ?></strong> &mdash; <?= h($r['created_at']) ?>
            &mdash; status: <strong><?= h($r['status']) ?></strong>
            <?php if ($r['matched_user_id']): ?><span class="error">(registered vehicle match!)</span><?php endif; ?><br>
            <?= h($r['description'] ?? '') ?><br>
            <a href="/<?= h($r['photo_path']) ?>" target="_blank">Photo</a>
            &mdash; reporter: <?= h($r['reporter_name'] ?: 'anonymous') ?> (<?= h($r['reporter_contact'] ?: '-') ?>)
            <form method="post" class="inline-form">
                <input type="hidden" name="report_id" value="<?= $r['id'] ?>">
                <select name="status">
                    <option value="under_review">Under Review</option>
                    <option value="forwarded">Forwarded</option>
                    <option value="closed">Closed</option>
                </select>
                <button type="submit">Update</button>
            </form>
        </div>
    <?php endforeach; ?>
</div>
</body>
</html>
