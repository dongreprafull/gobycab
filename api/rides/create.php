<?php
require_once __DIR__ . '/../../includes/api.php';

$userId = requireApiAuth();
$in = jsonInput();

if (isBlockedForDues($userId)) {
    jsonError('Please clear your pending due before posting a new ride.', 403);
}
if (isBlockedForCancellationsToday($userId)) {
    jsonError('You have already cancelled twice today. Please try again tomorrow.', 403);
}

$vehicleId = (int) ($in['vehicle_id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM vehicles WHERE id = ? AND user_id = ? AND status = 'approved'");
$stmt->execute([$vehicleId, $userId]);
$vehicle = $stmt->fetch();
if (!$vehicle) jsonError('Please select an approved vehicle.', 403);

$fromCity = resolveCityToken($in['from_city'] ?? '');
$toCity = resolveCityToken($in['to_city'] ?? '');
$viaStops = trim($in['via_stops'] ?? '');
$rideDate = $in['ride_date'] ?? '';
$departureTime = $in['departure_time'] ?? '';
$price = (float) ($in['price_per_seat'] ?? 0);
$seatsOffered = (int) ($in['seats_offered'] ?? 0);
$acType = $in['ac_type'] ?? '';
$maxBookable = categoryBookableSeats((int) $vehicle['category_seats']);

if ($fromCity === '' || $toCity === '' || $rideDate === '' || $departureTime === '') {
    jsonError('Please fill in all route details.');
}
if ($price <= 0) jsonError('Please enter a valid price per seat.');
if ($seatsOffered < 1 || $seatsOffered > $maxBookable) {
    jsonError("Seats offered must be between 1 and $maxBookable.");
}
if (!in_array($acType, ['AC', 'NON_AC'], true)) jsonError('AC ya Non-AC chuno.');

$pdo->beginTransaction();
try {
    $stmt = $pdo->prepare(
        'INSERT INTO rides (driver_id, vehicle_id, from_city, to_city, via_stops, ride_date, departure_time, price_per_seat, ac_type, seats_offered)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([$userId, $vehicleId, $fromCity, $toCity, $viaStops ?: null, $rideDate, $departureTime, $price, $acType, $seatsOffered]);
    $rideId = (int) $pdo->lastInsertId();

    $labels = seatLabels($seatsOffered);
    $seatStmt = $pdo->prepare("INSERT INTO ride_seats (ride_id, seat_label, status) VALUES (?, ?, 'available')");
    foreach ($labels as $label) { $seatStmt->execute([$rideId, $label]); }

    if (perSeatChargeEnabled()) {
        $rate = perSeatChargeRate();
        $amount = $rate * $seatsOffered;
        $pdo->prepare("INSERT INTO dues (user_id, ride_id, seats, rate, amount, status) VALUES (?, ?, ?, ?, ?, 'provisional')")
            ->execute([$userId, $rideId, $seatsOffered, $rate, $amount]);
    }

    $pdo->commit();
    jsonOut(['ok' => true, 'ride_id' => $rideId]);
} catch (Exception $e) {
    $pdo->rollBack();
    jsonError('Could not post the ride, please try again.', 500);
}
