<?php
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

$userId = currentUserId();
$user = currentUser();
$error = '';

// Gate 1: must have an admin-approved vehicle
$stmt = $pdo->prepare("SELECT * FROM vehicles WHERE user_id = ? AND status = 'approved'");
$stmt->execute([$userId]);
$vehicles = $stmt->fetchAll();

// Gate 2: dues must be clear (section 7 of the workflow doc)
$blockedForDues = isBlockedForDues($userId);
$dueAmount = pendingDueAmount($userId);

// Gate 3: 2 cancellations today => blocked for today
$blockedForCancellations = isBlockedForCancellationsToday($userId);

// Captured here (not just inside the POST branch) so a failed submit can
// re-show exactly what the driver typed instead of resetting the form.
$vehicleId = (int) ($_POST['vehicle_id'] ?? 0);
$fromCity = trim($_POST['from_city'] ?? '');
$toCity = trim($_POST['to_city'] ?? '');
$viaStops = trim($_POST['via_stops'] ?? '');
$rideDate = $_POST['ride_date'] ?? '';
$departureTime = $_POST['departure_time'] ?? '';
$priceInput = $_POST['price_per_seat'] ?? '';
$price = (float) $priceInput;
$seatsInput = $_POST['seats_offered'] ?? '';
$seatsOffered = (int) $seatsInput;
$acType = $_POST['ac_type'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$blockedForDues && !$blockedForCancellations && $vehicles) {
    csrfVerify();
    $vehicle = null;
    foreach ($vehicles as $v) {
        if ((int) $v['id'] === $vehicleId) { $vehicle = $v; break; }
    }

    $maxBookable = $vehicle ? categoryBookableSeats((int) $vehicle['category_seats']) : 0;

    if (!$vehicle) {
        $error = 'Please select a vehicle.';
    } elseif ($fromCity === '' || $toCity === '' || $rideDate === '' || $departureTime === '') {
        $error = 'Please fill in all route details.';
    } elseif ($price <= 0) {
        $error = 'Please enter a valid price per seat.';
    } elseif ($seatsOffered < 1 || $seatsOffered > $maxBookable) {
        $error = "Seats offered must be between 1 and $maxBookable (this category's max bookable seats).";
    } elseif (!in_array($acType, ['AC', 'NON_AC'], true)) {
        $error = 'AC ya Non-AC chuno.';
    } else {
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO rides (driver_id, vehicle_id, from_city, to_city, via_stops, ride_date, departure_time, price_per_seat, ac_type, seats_offered)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([$userId, $vehicleId, $fromCity, $toCity, $viaStops ?: null, $rideDate, $departureTime, $price, $acType, $seatsOffered]);
            $rideId = (int) $pdo->lastInsertId();

            $labels = seatLabels($seatsOffered);
            $seatStmt = $pdo->prepare('INSERT INTO ride_seats (ride_id, seat_label, status) VALUES (?, ?, \'available\')');
            foreach ($labels as $label) {
                $seatStmt->execute([$rideId, $label]);
            }

            // Hidden per-seat charge (admin on/off switch). Default OFF until admin enables it.
            if (perSeatChargeEnabled()) {
                $rate = perSeatChargeRate();
                $amount = $rate * $seatsOffered;
                $dueStmt = $pdo->prepare(
                    "INSERT INTO dues (user_id, ride_id, seats, rate, amount, status) VALUES (?, ?, ?, ?, ?, 'provisional')"
                );
                $dueStmt->execute([$userId, $rideId, $seatsOffered, $rate, $amount]);
            }

            $pdo->commit();
            redirect('/public/my_bookings.php?posted=1');
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = 'Could not post the ride, please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><title>Post a Ride - GoByCab</title><link rel="stylesheet" href="/assets/css/style.css"><link rel="icon" href="/assets/images/favicon.ico"><link rel="icon" type="image/png" href="/assets/images/favicon-32.png"><link rel="apple-touch-icon" href="/assets/images/apple-touch-icon.png"></head>
<body>
<?php include __DIR__ . '/_nav.php'; ?>
<div class="card">
    <h1>Ride Post Karo</h1>

    <?php if ($blockedForDues): ?>
        <p class="error">Aapka pichla due <strong>&#8377;<?= number_format($dueAmount, 2) ?></strong> clear nahi hua hai.
        Jab tak due clear nahi hota, nayi ride post nahi kar sakte.
        <a href="/public/dues.php">Clear due for next ride &rarr;</a></p>
    <?php elseif ($blockedForCancellations): ?>
        <p class="error">Aapne aaj 2 baar cancel kiya hai. Is wajah se aaj koi nayi ride post nahi kar sakte.
        Kal phir se try karo.</p>
    <?php elseif (!$vehicles): ?>
        <p class="error">Koi approved tourist-permit vehicle nahi mili aapke account mein.
        <a href="/public/add_vehicle.php">Vehicle register karo</a> aur admin verification ka wait karo.</p>
    <?php else: ?>
        <?php if ($error): ?><p class="error"><?= h($error) ?></p><?php endif; ?>
        <form method="post">
            <?= csrfField() ?>
            <label>Vehicle</label>
            <select name="vehicle_id" required>
                <?php foreach ($vehicles as $v): ?>
                    <option value="<?= $v['id'] ?>" <?= $vehicleId === (int) $v['id'] ? 'selected' : '' ?>>
                        <?= $v['car_name'] ? h($v['car_name']) . ' &mdash; ' : '' ?><?= h($v['vehicle_number']) ?> &mdash; <?= $v['category_seats'] ?>-Seater
                    </option>
                <?php endforeach; ?>
            </select>

            <label>AC / Non-AC</label>
            <select name="ac_type" required>
                <option value="">-- select --</option>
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
            <label>Seats offering</label>
            <input type="number" name="seats_offered" min="1" value="<?= h((string) $seatsInput) ?>" required>

            <button type="submit">Post Ride</button>
        </form>
    <?php endif; ?>
</div>
</body>
</html>
