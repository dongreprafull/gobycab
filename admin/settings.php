<?php
require_once __DIR__ . '/_guard.php';

$notice = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $enabled = isset($_POST['per_seat_charge_enabled']) ? '1' : '0';
    $rate = (float) ($_POST['per_seat_charge_rate'] ?? 49);
    setSetting('per_seat_charge_enabled', $enabled);
    setSetting('per_seat_charge_rate', number_format($rate, 2, '.', ''));
    $notice = 'Settings save ho gayi.';
}

$enabled = perSeatChargeEnabled();
$rate = perSeatChargeRate();
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><title>Settings - GoByCab Admin</title><link rel="stylesheet" href="/assets/css/style.css"></head>
<body>
<nav class="nav">
    <a href="/admin/index.php" class="brand">GoByCab Admin</a>
    <a href="/admin/verifications.php">Vehicle Verifications</a>
    <a href="/admin/reports.php">Misuse Reports</a>
    <a href="/admin/settings.php">Settings</a>
    <a href="/public/logout.php">Logout</a>
</nav>
<div class="card">
    <h1>Per-Seat Charge (Hidden Feature)</h1>
    <p class="muted">Ye feature abhi OFF rakha gaya hai jaisa decide hua tha. ON karne se pehle confirm kar lena.</p>
    <?php if ($notice): ?><p class="success"><?= h($notice) ?></p><?php endif; ?>
    <form method="post">
        <label>
            <input type="checkbox" name="per_seat_charge_enabled" <?= $enabled ? 'checked' : '' ?>>
            Feature Active (ON)
        </label>
        <label>Rate per seat (&#8377;)</label>
        <input type="number" step="0.01" name="per_seat_charge_rate" value="<?= h((string) $rate) ?>">
        <button type="submit">Save</button>
    </form>
    <p class="muted">Jab ON hota hai: driver jab ride post karta hai to is rate se per-seat due add hota hai,
    ride complete hone par due payable ban jaata hai, aur clear hone tak agli ride post block rehti hai.</p>
</div>
</body>
</html>
