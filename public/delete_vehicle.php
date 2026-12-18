<?php
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

$userId = currentUserId();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/public/profile.php');
}

csrfVerify();
$vehicleId = (int) ($_POST['vehicle_id'] ?? 0);

$stmt = $pdo->prepare('SELECT * FROM vehicles WHERE id = ? AND user_id = ?');
$stmt->execute([$vehicleId, $userId]);
$vehicle = $stmt->fetch();

if (!$vehicle) {
    redirect('/public/profile.php?error=notfound');
}

$rideCheck = $pdo->prepare('SELECT COUNT(*) AS c FROM rides WHERE vehicle_id = ?');
$rideCheck->execute([$vehicleId]);
$hasRides = (int) $rideCheck->fetch()['c'] > 0;

if ($hasRides) {
    redirect('/public/profile.php?error=hasrides');
}

// Clean up uploaded documents, if any, before removing the row.
foreach (['permit_doc_path', 'rc_doc_path', 'dl_doc_path', 'vehicle_photo_path'] as $col) {
    if (!empty($vehicle[$col])) {
        $path = __DIR__ . '/../' . $vehicle[$col];
        if (is_file($path)) @unlink($path);
    }
}

$pdo->prepare('DELETE FROM vehicles WHERE id = ?')->execute([$vehicleId]);

// If that was the user's last vehicle, they can no longer post rides.
$remaining = $pdo->prepare("SELECT COUNT(*) AS c FROM vehicles WHERE user_id = ? AND status = 'approved'");
$remaining->execute([$userId]);
if ((int) $remaining->fetch()['c'] === 0) {
    $pdo->prepare('UPDATE users SET can_post_rides = 0 WHERE id = ?')->execute([$userId]);
}

redirect('/public/profile.php?deleted=1');
