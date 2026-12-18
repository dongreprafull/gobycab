<?php
require_once __DIR__ . '/../includes/functions.php';

$rideId = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare(
    'SELECT r.*, v.vehicle_number, v.car_name, v.category_seats, u.name AS driver_name
     FROM rides r JOIN vehicles v ON v.id = r.vehicle_id JOIN users u ON u.id = r.driver_id
     WHERE r.id = ?'
);
$stmt->execute([$rideId]);
$ride = $stmt->fetch();
if (!$ride) { http_response_code(404); die('Ride not found.'); }

$seatStmt = $pdo->prepare('SELECT * FROM ride_seats WHERE ride_id = ? ORDER BY id');
$seatStmt->execute([$rideId]);
$seats = $seatStmt->fetchAll();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireLogin();
    csrfVerify();
    $userId = currentUserId();
    $selectedSeatIds = array_map('intval', $_POST['seat_ids'] ?? []);

    if (isBlockedForCancellationsToday($userId)) {
        $error = 'You have already cancelled twice today, so you cannot book today.';
    } elseif (!$selectedSeatIds) {
        $error = 'Please select at least one seat.';
    } else {
        $pdo->beginTransaction();
        try {
            // Lock & re-check the chosen seats are still available.
            $placeholders = implode(',', array_fill(0, count($selectedSeatIds), '?'));
            $check = $pdo->prepare(
                "SELECT * FROM ride_seats WHERE id IN ($placeholders) AND ride_id = ? AND status = 'available' FOR UPDATE"
            );
            $check->execute([...$selectedSeatIds, $rideId]);
            $available = $check->fetchAll();

            if (count($available) !== count($selectedSeatIds)) {
                $pdo->rollBack();
                $error = 'One of the selected seats was just booked, please refresh the page and try again.';
            } else {
                $fare = $ride['price_per_seat'] * count($selectedSeatIds);
                $bookStmt = $pdo->prepare(
                    "INSERT INTO bookings (ride_id, passenger_id, seats_booked, total_fare, status) VALUES (?, ?, ?, ?, 'pending')"
                );
                $bookStmt->execute([$rideId, $userId, count($selectedSeatIds), $fare]);
                $bookingId = (int) $pdo->lastInsertId();

                $updateSeat = $pdo->prepare("UPDATE ride_seats SET status = 'booked', booking_id = ? WHERE id = ?");
                foreach ($selectedSeatIds as $sid) {
                    $updateSeat->execute([$bookingId, $sid]);
                }
                $pdo->commit();
                redirect('/public/my_bookings.php?booked=1');
            }
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = 'Booking failed, please try again.';
        }
    }
    // refresh seats after any failed attempt
    $seatStmt->execute([$rideId]);
    $seats = $seatStmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><title>Ride Details - GoByCab</title><link rel="stylesheet" href="/assets/css/style.css"><link rel="icon" href="/assets/images/favicon.ico"><link rel="icon" type="image/png" href="/assets/images/favicon-32.png"><link rel="apple-touch-icon" href="/assets/images/apple-touch-icon.png"></head>
<body>
<?php include __DIR__ . '/_nav.php'; ?>
<div class="card">
    <h1><?= h($ride['from_city']) ?> &rarr; <?= h($ride['to_city']) ?></h1>
    <p>
        <?= h($ride['ride_date']) ?> at <?= h(substr($ride['departure_time'], 0, 5)) ?>
        &middot; <?= $ride['category_seats'] ?>-Seater
        &middot; <span class="badge <?= $ride['ac_type'] === 'AC' ? 'badge-ac' : 'badge-nonac' ?>">
            <?= $ride['ac_type'] === 'AC' ? 'AC' : 'Non-AC' ?>
        </span>
    </p>
    <p>Driver: <?= h($ride['driver_name'] ?: 'GoByCab user') ?> &middot; Vehicle: <?= $ride['car_name'] ? h($ride['car_name']) . ' &mdash; ' : '' ?><?= h($ride['vehicle_number']) ?></p>
    <p class="ride-price">&#8377;<?= number_format($ride['price_per_seat'], 2) ?> / seat</p>

    <?php if ($error): ?><p class="error"><?= h($error) ?></p><?php endif; ?>

    <form method="post" id="seatForm">
        <?= csrfField() ?>
        <div class="seat-map">
            <?php foreach ($seats as $seat): ?>
                <label class="seat
                    <?= $seat['status'] === 'available' ? 'seat-available' : 'seat-taken' ?>">
                    <input type="checkbox" name="seat_ids[]" value="<?= $seat['id'] ?>"
                        <?= $seat['status'] !== 'available' ? 'disabled' : '' ?>>
                    <?= h($seat['seat_label']) ?>
                </label>
            <?php endforeach; ?>
        </div>
        <p class="muted">Green = available (tap to select), Grey = already booked. Selected seats turn dark with a ✓.</p>
        <p class="seat-summary" id="seatSummary">No seats selected</p>
        <button type="submit">Book Selected Seats</button>
    </form>
</div>
<script>
(function () {
    var pricePerSeat = <?= json_encode((float) $ride['price_per_seat']) ?>;
    var form = document.getElementById('seatForm');
    var summary = document.getElementById('seatSummary');
    var checkboxes = form.querySelectorAll('input[name="seat_ids[]"]');

    function refresh() {
        var count = 0;
        checkboxes.forEach(function (cb) {
            var label = cb.closest('label');
            if (cb.checked) {
                label.classList.add('seat-selected');
                count++;
            } else {
                label.classList.remove('seat-selected');
            }
        });
        summary.textContent = count === 0
            ? 'No seats selected'
            : count + ' seat' + (count > 1 ? 's' : '') + ' selected · ₹' + (count * pricePerSeat).toFixed(2);
    }

    checkboxes.forEach(function (cb) {
        cb.addEventListener('change', refresh);
    });
    refresh();
})();
</script>
</body>
</html>
