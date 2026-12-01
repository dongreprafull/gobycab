<?php
require_once __DIR__ . '/../../includes/api.php';

$userId = requireApiAuth();
$in = jsonInput();
$rideId = (int) ($in['ride_id'] ?? 0);
$seatIds = array_map('intval', $in['seat_ids'] ?? []);

if (isBlockedForCancellationsToday($userId)) {
    jsonError('Aaj 2 baar cancel ho chuka hai, aaj booking nahi kar sakte.', 403);
}
if (!$seatIds) jsonError('Kam se kam ek seat select karo.');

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
        jsonError('Koi seat already book ho chuki hai, refresh karke dobara try karo.', 409);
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
    jsonError('Booking fail ho gayi, dobara try karo.', 500);
}
