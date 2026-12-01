<?php
require_once __DIR__ . '/../../includes/api.php';

$userId = requireApiAuth();
$in = jsonInput();
$action = $in['action'] ?? '';
$bookingId = (int) ($in['booking_id'] ?? 0);

$stmt = $pdo->prepare(
    'SELECT b.*, r.driver_id, r.id AS ride_id FROM bookings b JOIN rides r ON r.id = b.ride_id WHERE b.id = ?'
);
$stmt->execute([$bookingId]);
$booking = $stmt->fetch();
if (!$booking) jsonError('Booking not found.', 404);

$isDriver = (int) $booking['driver_id'] === $userId;
$isPassenger = (int) $booking['passenger_id'] === $userId;
if (!$isDriver && !$isPassenger) jsonError('Not allowed.', 403);

switch ($action) {
    case 'accept':
        if (!$isDriver || $booking['status'] !== 'pending') jsonError('Not allowed.', 403);
        $pdo->prepare("UPDATE bookings SET status = 'accepted' WHERE id = ?")->execute([$bookingId]);
        jsonOut(['ok' => true, 'status' => 'accepted']);
        break;

    case 'reject':
        if (!$isDriver || $booking['status'] !== 'pending') jsonError('Not allowed.', 403);
        $pdo->prepare("UPDATE bookings SET status = 'rejected' WHERE id = ?")->execute([$bookingId]);
        $pdo->prepare("UPDATE ride_seats SET status = 'available', booking_id = NULL WHERE booking_id = ?")->execute([$bookingId]);
        jsonOut(['ok' => true, 'status' => 'rejected']);
        break;

    case 'cancel':
        $reason = trim($in['reason'] ?? '');
        if ($reason === '') jsonError('A cancellation reason is required.');
        $pdo->prepare("UPDATE bookings SET status = 'cancelled', cancel_reason = ?, cancelled_by = ? WHERE id = ?")
            ->execute([$reason, $isDriver ? 'driver' : 'passenger', $bookingId]);
        $pdo->prepare("UPDATE ride_seats SET status = 'available', booking_id = NULL WHERE booking_id = ?")->execute([$bookingId]);
        logCancellation($userId, $isDriver ? 'driver' : 'passenger', $reason, $bookingId, (int) $booking['ride_id']);
        jsonOut(['ok' => true, 'status' => 'cancelled', 'cancellations_today' => cancellationsToday($userId)]);
        break;

    case 'complete':
        if (!$isDriver || $booking['status'] !== 'accepted') jsonError('Not allowed.', 403);
        $pdo->prepare("UPDATE bookings SET status = 'completed' WHERE id = ?")->execute([$bookingId]);
        $pdo->prepare("UPDATE dues SET status = 'due' WHERE ride_id = ? AND status = 'provisional'")->execute([$booking['ride_id']]);
        $pdo->prepare("UPDATE rides SET status = 'completed' WHERE id = ?")->execute([$booking['ride_id']]);
        jsonOut(['ok' => true, 'status' => 'completed']);
        break;

    case 'review':
        if ($booking['status'] !== 'completed') jsonError('Not allowed.', 403);
        $rating = max(1, min(5, (int) ($in['rating'] ?? 0)));
        $comment = trim($in['comment'] ?? '');
        $toUserId = $isDriver ? (int) $booking['passenger_id'] : (int) $booking['driver_id'];
        $pdo->prepare('INSERT INTO reviews (booking_id, from_user_id, to_user_id, rating, comment) VALUES (?, ?, ?, ?, ?)')
            ->execute([$bookingId, $userId, $toUserId, $rating, $comment ?: null]);
        jsonOut(['ok' => true]);
        break;

    default:
        jsonError('Unknown action.');
}
