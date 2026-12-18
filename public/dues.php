<?php
require_once __DIR__ . '/../includes/functions.php';
requireLogin();
$userId = currentUserId();
$notice = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'pay_stub') {
    csrfVerify();
    // TODO: integrate a real payment method here (UPI/wallet) once that
    // open question in the workflow doc is decided. For now this just
    // marks the due as cleared so the "unlock next ride" rule can be tested.
    $dueId = (int) $_POST['due_id'];
    $stmt = $pdo->prepare("UPDATE dues SET status = 'cleared', cleared_at = NOW() WHERE id = ? AND user_id = ? AND status = 'due'");
    $stmt->execute([$dueId, $userId]);
    $notice = 'Due marked as cleared. You can now post your next ride.';
}

$stmt = $pdo->prepare(
    'SELECT d.*, r.from_city, r.to_city, r.ride_date FROM dues d JOIN rides r ON r.id = d.ride_id
     WHERE d.user_id = ? ORDER BY d.created_at DESC'
);
$stmt->execute([$userId]);
$dues = $stmt->fetchAll();
$totalDue = pendingDueAmount($userId);
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><title>Dues - GoByCab</title><link rel="stylesheet" href="/assets/css/style.css"><link rel="icon" href="/assets/images/favicon.ico"><link rel="icon" type="image/png" href="/assets/images/favicon-32.png"><link rel="apple-touch-icon" href="/assets/images/apple-touch-icon.png"></head>
<body>
<?php include __DIR__ . '/_nav.php'; ?>
<div class="card">
    <h1>Dues</h1>
    <?php if ($notice): ?><p class="success"><?= h($notice) ?></p><?php endif; ?>
    <p>Total pending due: <strong>&#8377;<?= number_format($totalDue, 2) ?></strong>
    <?php if ($totalDue > 0): ?><span class="error">(nayi ride post blocked hai)</span><?php endif; ?></p>

    <?php if (!$dues): ?><p class="muted">Abhi koi due record nahi hai (per-seat charge feature admin ne ON nahi kiya hai).</p><?php endif; ?>
    <?php foreach ($dues as $d): ?>
        <div class="booking-row">
            <?= h($d['from_city']) ?> &rarr; <?= h($d['to_city']) ?> (<?= h($d['ride_date']) ?>)
            &mdash; <?= $d['seats'] ?> seat(s) &times; &#8377;<?= number_format($d['rate'], 2) ?> = &#8377;<?= number_format($d['amount'], 2) ?>
            &mdash; status: <strong><?= h($d['status']) ?></strong>
            <?php if ($d['status'] === 'due'): ?>
                <form method="post" class="inline-form">
                    <?= csrfField() ?>
                    <input type="hidden" name="due_id" value="<?= $d['id'] ?>">
                    <button name="action" value="pay_stub">Clear Due (payment TBD)</button>
                </form>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</div>
</body>
</html>
