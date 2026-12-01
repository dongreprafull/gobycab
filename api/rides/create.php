<?php
require_once __DIR__ . '/../../includes/api.php';

$userId = requireApiAuth();
$in = jsonInput();

if (isBlockedForDues($userId)) {
    jsonError('Pichla due clear karo, tab nayi ride post kar sakte ho.', 403);
}
if (isBlockedForCancellationsToday($userId)) {
    jsonError('Aaj 2 baar cancel ho chuka hai, kal try karo.', 403);
}

$vehicleId = (int) ($in['vehicle_id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM vehicles WHERE id = ? AND user_id = ? AND status = 'approved'");
$stmt->execute([$vehicleId, $userId]);
$vehicle = $stmt->fetch();
if (!$vehicle) jsonError('Approved vehicle select karo.', 403);

$fromCity = resolveCityToken($in['from_city'] ?? '');
$toCity = resolveCityToken($in['to_city'] ?? '');
$viaStops = trim($in['via_stops'] ?? '');
$rideDate = $in['ride_date'] ?? '';
$departureTime = $in['departure_time'] ?? '';
$price = (float) ($in['price_per_seat'] ?? 0);
$seatsOffered = (int) ($in['seats_offered'] ?? 0);
$maxBookable = categoryBookableSeats((int) $vehicle['category_seats']);

if ($fromCity === '' || $toCity === '' || $rideDate === '' || $departureTime === '') {
    jsonError('Saari route details bharo.');
}
if ($price <= 0) jsonError('Price per seat sahi daalo.');
if ($seatsOffered < 1 || $seatsOffered > $maxBookable) {
    jsonError("Seats offered 1 se $maxBookable ke beech honi chahiye.");
}

$pdo->beginTransaction();
try {
    $stmt = $pdo->prepare(
        'INSERT INTO rides (driver_id, vehicle_id, from_city, to_city, via_stops, ride_date, departure_time, price_per_seat, seats_offered)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([$userId, $vehicleId, $fromCity, $toCity, $viaStops ?: null, $rideDate, $departureTime, $price, $seatsOffered]);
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
    jsonError('Ride post nahi ho payi, dobara try karo.', 500);
}
