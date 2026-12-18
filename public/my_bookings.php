<?php
require_once __DIR__ . '/../includes/functions.php';
requireLogin();
$userId = currentUserId();
$notice = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfVerify();
    $action = $_POST['action'] ?? '';
    $bookingId = (int) ($_POST['booking_id'] ?? 0);

    if ($action === 'cancel_ride') {
        $rideId = (int) ($_POST['ride_id'] ?? 0);
        $reason = trim($_POST['reason'] ?? '');
        $stmt = $pdo->prepare('SELECT * FROM rides WHERE id = ?');
        $stmt->execute([$rideId]);
        $ride = $stmt->fetch();

        if (!$ride || (int) $ride['driver_id'] !== $userId) {
            $notice = 'Ride not found.';
        } elseif ($reason === '') {
            $notice = 'A reason is required to cancel.';
        } elseif (!in_array($ride['status'], ['live', 'full'], true)) {
            $notice = 'This ride can no longer be cancelled.';
        } elseif (isBlockedForCancellationsToday($userId)) {
            $notice = 'You have already cancelled twice today. Please try again tomorrow.';
        } else {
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
                $notice = 'Ride cancelled. You have used ' . cancellationsToday($userId) . '/2 cancellations today.';
            } catch (Exception $e) {
                $pdo->rollBack();
                $notice = 'Could not cancel the ride, please try again.';
            }
        }
    }

    $stmt = $pdo->prepare(
        'SELECT b.*, r.driver_id, r.id AS ride_id FROM bookings b JOIN rides r ON r.id = b.ride_id WHERE b.id = ?'
    );
    $stmt->execute([$bookingId]);
    $booking = $stmt->fetch();

    if ($booking) {
        $isDriver = (int) $booking['driver_id'] === $userId;
        $isPassenger = (int) $booking['passenger_id'] === $userId;

        if ($action === 'accept' && $isDriver && $booking['status'] === 'pending') {
            $pdo->prepare("UPDATE bookings SET status = 'accepted' WHERE id = ?")->execute([$bookingId]);
            $notice = 'Booking accepted.';
        } elseif ($action === 'reject' && $isDriver && $booking['status'] === 'pending') {
            $pdo->prepare("UPDATE bookings SET status = 'rejected' WHERE id = ?")->execute([$bookingId]);
            $pdo->prepare("UPDATE ride_seats SET status = 'available', booking_id = NULL WHERE booking_id = ?")->execute([$bookingId]);
            $notice = 'Booking rejected, seats are available again.';
        } elseif ($action === 'cancel' && ($isDriver || $isPassenger)) {
            $reason = trim($_POST['reason'] ?? '');
            if ($reason === '') {
                $notice = 'A reason is required to cancel.';
            } else {
                $pdo->prepare("UPDATE bookings SET status = 'cancelled', cancel_reason = ?, cancelled_by = ? WHERE id = ?")
                    ->execute([$reason, $isDriver ? 'driver' : 'passenger', $bookingId]);
                $pdo->prepare("UPDATE ride_seats SET status = 'available', booking_id = NULL WHERE booking_id = ?")
                    ->execute([$bookingId]);
                logCancellation($userId, $isDriver ? 'driver' : 'passenger', $reason, $bookingId, (int) $booking['ride_id']);
                $notice = 'Booking cancelled. You have used ' . cancellationsToday($userId) . '/2 cancellations today.';
            }
        } elseif ($action === 'complete' && $isDriver && $booking['status'] === 'accepted') {
            $pdo->prepare("UPDATE bookings SET status = 'completed' WHERE id = ?")->execute([$bookingId]);

            // Ride marked complete -> if this driver's seat-charge dues were provisional, make them "due" now.
            $pdo->prepare("UPDATE dues SET status = 'due' WHERE ride_id = ? AND status = 'provisional'")
                ->execute([$booking['ride_id']]);
            $pdo->prepare("UPDATE rides SET status = 'completed' WHERE id = ?")->execute([$booking['ride_id']]);
            $notice = 'Ride marked as complete. Don\'t forget to leave a rating.';
        } elseif ($action === 'review' && ($isDriver || $isPassenger) && $booking['status'] === 'completed') {
            $rating = max(1, min(5, (int) ($_POST['rating'] ?? 0)));
            $comment = trim($_POST['comment'] ?? '');
            $toUserId = $isDriver ? (int) $booking['passenger_id'] : (int) $booking['driver_id'];
            $pdo->prepare(
                'INSERT INTO reviews (booking_id, from_user_id, to_user_id, rating, comment) VALUES (?, ?, ?, ?, ?)'
            )->execute([$bookingId, $userId, $toUserId, $rating, $comment ?: null]);
            $notice = 'Review submitted, thank you!';
        }
    }
}

// Rides I posted (as driver) with their bookings
$stmt = $pdo->prepare(
    'SELECT r.*, (SELECT COUNT(*) FROM bookings b WHERE b.ride_id = r.id AND b.status = "pending") AS pending_count
     FROM rides r WHERE r.driver_id = ? ORDER BY r.ride_date DESC'
);
$stmt->execute([$userId]);
$myRides = $stmt->fetchAll();

$bookingsByRide = [];
if ($myRides) {
    $ids = array_column($myRides, 'id');
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare(
        "SELECT b.*, u.name AS passenger_name FROM bookings b JOIN users u ON u.id = b.passenger_id
         WHERE b.ride_id IN ($placeholders) ORDER BY b.created_at DESC"
    );
    $stmt->execute($ids);
    foreach ($stmt->fetchAll() as $b) {
        $bookingsByRide[$b['ride_id']][] = $b;
    }
}

// Seats I booked (as passenger)
$stmt = $pdo->prepare(
    'SELECT b.*, r.from_city, r.to_city, r.ride_date, r.departure_time, u.name AS driver_name
     FROM bookings b JOIN rides r ON r.id = b.ride_id JOIN users u ON u.id = r.driver_id
     WHERE b.passenger_id = ? ORDER BY b.created_at DESC'
);
$stmt->execute([$userId]);
$myBookings = $stmt->fetchAll();

// Unread chat counts for every booking shown on this page (one query instead of N).
$allBookingIds = array_merge(
    array_column(array_merge(...array_values($bookingsByRide ?: [])), 'id'),
    array_column($myBookings, 'id')
);
$unreadByBooking = unreadCountsForBookings($allBookingIds, $userId);
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><title>My Rides - GoByCab</title><link rel="stylesheet" href="/assets/css/style.css"><link rel="icon" href="/assets/images/favicon.ico"><link rel="icon" type="image/png" href="/assets/images/favicon-32.png"><link rel="apple-touch-icon" href="/assets/images/apple-touch-icon.png"></head>
<body>
<?php include __DIR__ . '/_nav.php'; ?>

<?php if ($notice): ?><div class="card notice"><?= h($notice) ?></div><?php endif; ?>
<?php if (isset($_GET['posted'])): ?><div class="card notice">Your ride has been posted!</div><?php endif; ?>
<?php if (isset($_GET['booked'])): ?><div class="card notice">Booking request sent. Please wait for the driver to accept.</div><?php endif; ?>
<?php if (isset($_GET['edited'])): ?><div class="card notice">Ride updated.</div><?php endif; ?>

<div class="card">
    <h2>Rides You've Posted (Driver)</h2>
    <?php if (!$myRides): ?><p class="muted">You haven't posted any rides yet.</p><?php endif; ?>
    <?php foreach ($myRides as $ride): ?>
        <div class="ride-card-static">
            <strong><?= h($ride['from_city']) ?> &rarr; <?= h($ride['to_city']) ?></strong>
            (<?= h($ride['ride_date']) ?>, <?= h($ride['status']) ?>)
            <?php if (in_array($ride['status'], ['live', 'full'], true)): ?>
                <a href="/public/edit_ride.php?id=<?= $ride['id'] ?>" class="btn-chat">Edit</a>
                <form method="post" class="inline-form" onsubmit="return confirm('Cancel this ride? This cannot be undone.');">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="cancel_ride">
                    <input type="hidden" name="ride_id" value="<?= $ride['id'] ?>">
                    <input type="text" name="reason" placeholder="Cancel reason" required>
                    <button type="submit">Cancel Ride</button>
                </form>
            <?php endif; ?>
            <?php foreach ($bookingsByRide[$ride['id']] ?? [] as $b): ?>
                <div class="booking-row">
                    <?= h($b['passenger_name']) ?> &mdash; <?= $b['seats_booked'] ?> seat(s), &#8377;<?= number_format($b['total_fare'], 2) ?>
                    &mdash; status: <strong><?= h($b['status']) ?></strong>
                    <?php if (in_array($b['status'], ['pending', 'accepted', 'completed'], true)): ?>
                        <a href="/public/chat.php?booking_id=<?= $b['id'] ?>" class="btn-chat">Chat<?php if (!empty($unreadByBooking[$b['id']])): ?> <span class="chat-badge"><?= $unreadByBooking[$b['id']] ?></span><?php endif; ?></a>
                    <?php endif; ?>
                    <?php if ($b['status'] === 'pending'): ?>
                        <form method="post" class="inline-form">
                            <?= csrfField() ?>
                            <input type="hidden" name="booking_id" value="<?= $b['id'] ?>">
                            <button name="action" value="accept">Accept</button>
                            <button name="action" value="reject">Reject</button>
                        </form>
                    <?php elseif ($b['status'] === 'accepted'): ?>
                        <form method="post" class="inline-form">
                            <?= csrfField() ?>
                            <input type="hidden" name="booking_id" value="<?= $b['id'] ?>">
                            <button name="action" value="complete">Mark Completed</button>
                        </form>
                        <form method="post" class="inline-form">
                            <?= csrfField() ?>
                            <input type="hidden" name="booking_id" value="<?= $b['id'] ?>">
                            <input type="text" name="reason" placeholder="Cancel reason" required>
                            <button name="action" value="cancel">Cancel</button>
                        </form>
                    <?php elseif ($b['status'] === 'completed'): ?>
                        <form method="post" class="inline-form">
                            <?= csrfField() ?>
                            <input type="hidden" name="booking_id" value="<?= $b['id'] ?>">
                            <select name="rating"><option value="5">5</option><option value="4">4</option><option value="3">3</option><option value="2">2</option><option value="1">1</option></select>
                            <input type="text" name="comment" placeholder="Comment (optional)">
                            <button name="action" value="review">Rate Passenger</button>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endforeach; ?>
</div>

<div class="card">
    <h2>My Bookings (Passenger)</h2>
    <?php if (!$myBookings): ?><p class="muted">You haven't booked any seats yet.</p><?php endif; ?>
    <?php foreach ($myBookings as $b): ?>
        <div class="booking-row">
            <?= h($b['from_city']) ?> &rarr; <?= h($b['to_city']) ?> on <?= h($b['ride_date']) ?>
            &mdash; <?= $b['seats_booked'] ?> seat(s), &#8377;<?= number_format($b['total_fare'], 2) ?>
            &mdash; driver: <?= h($b['driver_name']) ?> &mdash; status: <strong><?= h($b['status']) ?></strong>
            <?php if (in_array($b['status'], ['pending', 'accepted', 'completed'], true)): ?>
                <a href="/public/chat.php?booking_id=<?= $b['id'] ?>" class="btn-chat">Chat<?php if (!empty($unreadByBooking[$b['id']])): ?> <span class="chat-badge"><?= $unreadByBooking[$b['id']] ?></span><?php endif; ?></a>
            <?php endif; ?>

            <?php if (in_array($b['status'], ['pending', 'accepted'], true)): ?>
                <form method="post" class="inline-form">
                    <?= csrfField() ?>
                    <input type="hidden" name="booking_id" value="<?= $b['id'] ?>">
                    <input type="text" name="reason" placeholder="Cancel reason" required>
                    <button name="action" value="cancel">Cancel</button>
                </form>
            <?php elseif ($b['status'] === 'completed'): ?>
                <form method="post" class="inline-form">
                    <?= csrfField() ?>
                    <input type="hidden" name="booking_id" value="<?= $b['id'] ?>">
                    <select name="rating"><option value="5">5</option><option value="4">4</option><option value="3">3</option><option value="2">2</option><option value="1">1</option></select>
                    <input type="text" name="comment" placeholder="Comment (optional)">
                    <button name="action" value="review">Rate Driver</button>
                </form>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</div>
</body>
</html>
