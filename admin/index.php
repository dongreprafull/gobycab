<?php
require_once __DIR__ . '/_guard.php';

$counts = $pdo->query(
    "SELECT
        (SELECT COUNT(*) FROM vehicles WHERE status = 'pending') AS pending_vehicles,
        (SELECT COUNT(*) FROM misuse_reports WHERE status = 'new') AS new_reports,
        (SELECT COUNT(*) FROM rides WHERE status = 'live') AS live_rides,
        (SELECT COALESCE(SUM(amount),0) FROM dues WHERE status = 'due') AS pending_dues"
)->fetch();
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><title>Admin - GoByCab</title><link rel="stylesheet" href="/assets/css/style.css"></head>
<body>
<nav class="nav">
    <a href="/admin/index.php" class="brand">GoByCab Admin</a>
    <a href="/admin/verifications.php">Vehicle Verifications</a>
    <a href="/admin/reports.php">Misuse Reports</a>
    <a href="/admin/settings.php">Settings</a>
    <a href="/public/logout.php">Logout</a>
</nav>
<div class="card">
    <h1>Dashboard</h1>
    <ul>
        <li>Pending vehicle verifications: <strong><?= (int) $counts['pending_vehicles'] ?></strong></li>
        <li>New misuse reports: <strong><?= (int) $counts['new_reports'] ?></strong></li>
        <li>Live rides right now: <strong><?= (int) $counts['live_rides'] ?></strong></li>
        <li>Total pending dues (all drivers): <strong>&#8377;<?= number_format($counts['pending_dues'], 2) ?></strong></li>
    </ul>
</div>
</body>
</html>
