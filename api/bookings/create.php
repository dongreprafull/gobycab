<?php
require_once __DIR__ . '/../../includes/api.php';

$userId = requireApiAuth();
$in = jsonInput();
$rideId = (int) ($in['ride_id'] ?? 0);
$seatIds = array_map('intval', $in['seat_ids'] ?? []);

if (isBlockedForCancellationsToday($userId)) {
    jsonError('You have already cancelled twice today, so you cannot book today.', 403);
}
if (!$seatIds) jsonError('Please select at least one seat.');

$stmt = $pdo->prepare('SELECT * FROM rides WHERE id = ?');
$stmt->execute([$rideId]);
$ride = $stmt->fetch();
if (!$ride) jsonError('Ride not found.', 404);

$pdo->beginTransaction();
try {
    $placeholders = implode(',', array_fill(0, count($seatIds), '?'));
    $check = $pdo->prepare(
        "SELECT * FROM ride_seats WHERE id IN ($placeholders) AND ride_id = ? AND status = 'available' FOR UPDATE"
    );
    $check->execute([...$seatIds, $rideId]);
    $available = $check->fetchAll();

    if (count($available) !== count($seatIds)) {
        $pdo->rollBack();
        jsonError('One of the selected seats was just booked, please refresh and try again.', 409);
    }

    $fare = $ride['price_per_seat'] * count($seatIds);
    $bookStmt = $pdo->prepare(
        "INSERT INTO bookings (ride_id, passenger_id, seats_booked, total_fare, status) VALUES (?, ?, ?, ?, 'pending')"
    );
    $bookStmt->execute([$rideId, $userId, count($seatIds), $fare]);
    $bookingId = (int) $pdo->lastInsertId();

    $updateSeat = $pdo->prepare("UPDATE ride_seats SET status = 'booked', booking_id = ? WHERE id = ?");
    foreach ($seatIds as $sid) { $updateSeat->execute([$bookingId, $sid]); }

    $pdo->commit();
    jsonOut(['ok' => true, 'booking_id' => $bookingId, 'total_fare' => (float) $fare]);
} catch (Exception $e) {
    $pdo->rollBack();
    jsonError('Booking failed, please try again.', 500);
}
