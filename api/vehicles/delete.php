<?php
require_once __DIR__ . '/../../includes/api.php';

// JSON body: vehicle_id.
$userId = requireApiAuth();

if (!rateLimitCheck('api_delete_vehicle', clientIp(), 20, 600, 600)) {
    jsonError('Too many attempts, please wait a while and try again.', 429);
}

$in = jsonInput();
$vehicleId = (int) ($in['vehicle_id'] ?? 0);

$stmt = $pdo->prepare('SELECT * FROM vehicles WHERE id = ? AND user_id = ?');
$stmt->execute([$vehicleId, $userId]);
$vehicle = $stmt->fetch();
if (!$vehicle) jsonError('Vehicle not found.', 404);

$rideCheck = $pdo->prepare('SELECT COUNT(*) AS c FROM rides WHERE vehicle_id = ?');
$rideCheck->execute([$vehicleId]);
if ((int) $rideCheck->fetch()['c'] > 0) {
    jsonError("This vehicle has rides on record and can't be deleted (keeps ride history intact). You can edit its details instead.", 400);
}

foreach (['permit_doc_path', 'rc_doc_path', 'dl_doc_path', 'vehicle_photo_path'] as $col) {
    if (!empty($vehicle[$col])) {
        $path = __DIR__ . '/../../' . $vehicle[$col];
        if (is_file($path)) @unlink($path);
    }
}

$pdo->prepare('DELETE FROM vehicles WHERE id = ?')->execute([$vehicleId]);

$remaining = $pdo->prepare("SELECT COUNT(*) AS c FROM vehicles WHERE user_id = ? AND status = 'approved'");
$remaining->execute([$userId]);
if ((int) $remaining->fetch()['c'] === 0) {
    $pdo->prepare('UPDATE users SET can_post_rides = 0 WHERE id = ?')->execute([$userId]);
}

jsonOut(['ok' => true]);
