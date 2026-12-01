<?php
require_once __DIR__ . '/../../includes/api.php';

$userId = requireApiAuth();
$in = jsonInput();
$rideId = (int) ($in['ride_id'] ?? 0);
$reason = trim($in['reason'] ?? '');
if ($reason === '') jsonError('Please provide a reason for cancelling this ride.');

$stmt = $pdo->prepare('SELECT * FROM rides WHERE id = ?');
$stmt->execute([$rideId]);
$ride = $stmt->fetch();
if (!$ride) jsonError('Ride not found.', 404);
if ((int) $ride['driver_id'] !== $userId) jsonError('You are not allowed to cancel this ride.', 403);
if (!in_array($ride['status'], ['live', 'full'], true)) jsonError('This ride can no longer be cancelled.', 400);
if (isBlockedForCancellationsToday($userId)) {
    jsonError('You have already cancelled twice today. Please try again tomorrow.', 403);
}

$pdo->beginTransaction();
try {
    $pdo->prepare("UPDATE rides SET status = 'cancelled', cancel_reason = ? WHERE id = ?")->execute([$reason, $rideId]);
    $pdo->prepare(
        "UPDATE bookings SET status = 'cancelled', cancel_reason = ?, cancelled_by = 'driver'
         WHERE ride_id = ? AND status IN ('pending','accepted')"
    )->execute([$reason, $rideId]);
    $pdo->prepare("UPDATE ride_seats SET status = 'available', booking_id = NULL WHERE ride_id = ?")->execute([$rideId]);
    logCancellation($userId, 'driver', $reason, null, $rideId);
    $pdo->commit();
    jsonOut(['ok' => true, 'status' => 'cancelled', 'cancellations_today' => cancellationsToday($userId)]);
} catch (Exception $e) {
    $pdo->rollBack();
    jsonError('Could not cancel the ride, please try again.', 500);
}
