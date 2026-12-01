<?php
require_once __DIR__ . '/../includes/functions.php';

$rideId = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare(
    'SELECT r.*, v.vehicle_number, v.category_seats, v.ac_type, u.name AS driver_name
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
    $userId = currentUserId();
    $selectedSeatIds = array_map('intval', $_POST['seat_ids'] ?? []);

    if (isBlockedForCancellationsToday($userId)) {
        $error = 'Aapne aaj 2 baar cancel kiya hai, is wajah se aaj booking nahi kar sakte.';
    } elseif (!$selectedSeatIds) {
        $error = 'Kam se kam ek seat select karo.';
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
                $error = 'Koi seat already book ho chuki hai, page refresh karke dobara try karo.';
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
            $error = 'Booking fail ho gayi, dobara try karo.';
        }
    }
    // refresh seats after any failed attempt
    $seatStmt->execute([$rideId]);
    $seats = $seatStmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><title>Ride Details - GoByCab</title><link rel="stylesheet" href="/assets/css/style.css"></head>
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
    <p>Driver: <?= h($ride['driver_name'] ?: 'GoByCab user') ?> &middot; Vehicle: <?= h($ride['vehicle_number']) ?></p>
    <p class="ride-price">&#8377;<?= number_format($ride['price_per_seat'], 2) ?> / seat</p>

    <?php if ($error): ?><p class="error"><?= h($error) ?></p><?php endif; ?>

    <h3>Seat Map (bus-booking style)</h3>
    <form method="post">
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
        <p class="muted">Green = available, Grey = already booked / driver's own seat.</p>
        <button type="submit">Book Selected Seats</button>
    </form>
</div>
</body>
</html>
