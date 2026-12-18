<?php
require_once __DIR__ . '/../../includes/api.php';

$userId = requireApiAuth();
$in = jsonInput();
$rideId = (int) ($in['ride_id'] ?? 0);

$stmt = $pdo->prepare('SELECT * FROM rides WHERE id = ?');
$stmt->execute([$rideId]);
$ride = $stmt->fetch();
if (!$ride) jsonError('Ride not found.', 404);
if ((int) $ride['driver_id'] !== $userId) jsonError('You are not allowed to edit this ride.', 403);
if ($ride['status'] !== 'live') jsonError('Only an active ride can be edited.', 400);

$countStmt = $pdo->prepare("SELECT COUNT(*) AS c FROM bookings WHERE ride_id = ? AND status IN ('pending','accepted')");
$countStmt->execute([$rideId]);
if ((int) $countStmt->fetch()['c'] > 0) {
    jsonError('This ride already has passenger bookings, so the route, date, or time cannot be changed. Cancel this ride and post a new one instead.', 400);
}

$fromCity = resolveCityToken($in['from_city'] ?? $ride['from_city']);
$toCity = resolveCityToken($in['to_city'] ?? $ride['to_city']);
$viaStops = trim($in['via_stops'] ?? ($ride['via_stops'] ?? ''));
$rideDate = $in['ride_date'] ?? $ride['ride_date'];
$departureTime = $in['departure_time'] ?? $ride['departure_time'];
$price = isset($in['price_per_seat']) ? (float) $in['price_per_seat'] : (float) $ride['price_per_seat'];
$acType = $in['ac_type'] ?? $ride['ac_type'];

if ($fromCity === '' || $toCity === '' || $rideDate === '' || $departureTime === '') {
    jsonError('Please fill in all route details.');
}
if ($price <= 0) jsonError('Please enter a valid price per seat.');
if (!in_array($acType, ['AC', 'NON_AC'], true)) jsonError('AC ya Non-AC chuno.');

$pdo->prepare(
    'UPDATE rides SET from_city = ?, to_city = ?, via_stops = ?, ride_date = ?, departure_time = ?, price_per_seat = ?, ac_type = ? WHERE id = ?'
)->execute([$fromCity, $toCity, $viaStops ?: null, $rideDate, $departureTime, $price, $acType, $rideId]);

jsonOut(['ok' => true]);
