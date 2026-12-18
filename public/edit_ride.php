<?php
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

$userId = currentUserId();
$rideId = (int) ($_GET['id'] ?? $_POST['ride_id'] ?? 0);

$stmt = $pdo->prepare('SELECT r.*, v.vehicle_number, v.car_name, v.category_seats FROM rides r JOIN vehicles v ON v.id = r.vehicle_id WHERE r.id = ?');
$stmt->execute([$rideId]);
$ride = $stmt->fetch();

if (!$ride) { http_response_code(404); die('Ride not found.'); }
if ((int) $ride['driver_id'] !== $userId) { http_response_code(403); die('You are not allowed to edit this ride.'); }

$countStmt = $pdo->prepare("SELECT COUNT(*) AS c FROM bookings WHERE ride_id = ? AND status IN ('pending','accepted')");
$countStmt->execute([$rideId]);
$hasBookings = (int) $countStmt->fetch()['c'] > 0;

$error = '';
$success = '';
$canEdit = $ride['status'] === 'live' && !$hasBookings;
$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';

// Prefill from whatever the driver just typed (so a failed save doesn't wipe
// their edits back to the old saved values) -- fall back to the saved ride
// on a plain GET load.
$fromCity = $isPost ? trim($_POST['from_city'] ?? '') : $ride['from_city'];
$toCity = $isPost ? trim($_POST['to_city'] ?? '') : $ride['to_city'];
$viaStops = $isPost ? trim($_POST['via_stops'] ?? '') : ($ride['via_stops'] ?? '');
$rideDate = $isPost ? ($_POST['ride_date'] ?? '') : $ride['ride_date'];
$departureTime = $isPost ? ($_POST['departure_time'] ?? '') : substr($ride['departure_time'], 0, 5);
$priceInput = $isPost ? ($_POST['price_per_seat'] ?? '') : $ride['price_per_seat'];
$acType = $isPost ? ($_POST['ac_type'] ?? '') : $ride['ac_type'];

if ($isPost) {
    csrfVerify();
    if ($ride['status'] !== 'live') {
        $error = 'Only an active ride can be edited.';
    } elseif ($hasBookings) {
        $error = 'This ride already has passenger bookings, so the route, date, or time cannot be changed. Cancel this ride and post a new one instead.';
    } else {
        $fromCityResolved = resolveCityToken($fromCity);
        $toCityResolved = resolveCityToken($toCity);
        $price = (float) $priceInput;

        if ($fromCity === '' || $toCity === '' || $rideDate === '' || $departureTime === '') {
            $error = 'Please fill in all route details.';
        } elseif ($price <= 0) {
            $error = 'Please enter a valid price per seat.';
        } elseif (!in_array($acType, ['AC', 'NON_AC'], true)) {
            $error = 'AC ya Non-AC chuno.';
        } else {
            $pdo->prepare(
                'UPDATE rides SET from_city = ?, to_city = ?, via_stops = ?, ride_date = ?, departure_time = ?, price_per_seat = ?, ac_type = ? WHERE id = ?'
            )->execute([$fromCityResolved, $toCityResolved, $viaStops ?: null, $rideDate, $departureTime, $price, $acType, $rideId]);

            redirect('/public/my_bookings.php?edited=1');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><title>Edit Ride - GoByCab</title><link rel="stylesheet" href="/assets/css/style.css"><link rel="icon" href="/assets/images/favicon.ico"><link rel="icon" type="image/png" href="/assets/images/favicon-32.png"><link rel="apple-touch-icon" href="/assets/images/apple-touch-icon.png"></head>
<body>
<?php include __DIR__ . '/_nav.php'; ?>
<div class="card">
    <h1>Edit Ride</h1>
    <p class="muted">
        <?= $ride['car_name'] ? h($ride['car_name']) . ' &mdash; ' : '' ?><?= h($ride['vehicle_number']) ?>
        &middot; <?= $ride['category_seats'] ?>-Seater
    </p>

    <?php if ($error): ?><p class="error"><?= h($error) ?></p><?php endif; ?>

    <?php if (!$canEdit): ?>
        <p class="error">
            <?php if ($ride['status'] !== 'live'): ?>
                This ride is <?= h($ride['status']) ?>, so it can no longer be edited.
            <?php else: ?>
                This ride already has passenger bookings, so the route, date, or time cannot be changed.
                Cancel this ride and post a new one instead.
            <?php endif; ?>
        </p>
        <p><a href="/public/my_bookings.php">&larr; Back to My Rides</a></p>
    <?php else: ?>
        <form method="post">
            <?= csrfField() ?>
            <input type="hidden" name="ride_id" value="<?= $ride['id'] ?>">

            <label>AC / Non-AC</label>
            <select name="ac_type" required>
                <option value="AC" <?= $acType === 'AC' ? 'selected' : '' ?>>AC</option>
                <option value="NON_AC" <?= $acType === 'NON_AC' ? 'selected' : '' ?>>Non-AC</option>
            </select>

            <label>From city</label>
            <input type="text" name="from_city" value="<?= h($fromCity) ?>" required>
            <label>To city</label>
            <input type="text" name="to_city" value="<?= h($toCity) ?>" required>
            <label>Via stops (optional)</label>
            <input type="text" name="via_stops" value="<?= h($viaStops) ?>">
            <label>Date</label>
            <input type="date" name="ride_date" value="<?= h($rideDate) ?>" required>
            <label>Departure time</label>
            <input type="time" name="departure_time" value="<?= h($departureTime) ?>" required>
            <label>Price per seat (&#8377;)</label>
            <input type="number" step="0.01" name="price_per_seat" value="<?= h((string) $priceInput) ?>" required>

            <button type="submit">Save Changes</button>
        </form>
        <p class="muted">Vehicle and seats offered can't be changed here -- cancel and post a new ride for that.</p>
    <?php endif; ?>
</div>
</body>
</html>
