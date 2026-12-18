<?php
require_once __DIR__ . '/../../includes/api.php';

$rideId = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare(
    'SELECT r.*, v.vehicle_number, v.car_name, v.category_seats, v.ac_type, u.name AS driver_name, u.mobile AS driver_mobile
     FROM rides r JOIN vehicles v ON v.id = r.vehicle_id JOIN users u ON u.id = r.driver_id
     WHERE r.id = ?'
);
$stmt->execute([$rideId]);
$ride = $stmt->fetch();
if (!$ride) jsonError('Ride not found.', 404);

$seatStmt = $pdo->prepare('SELECT id, seat_label, status FROM ride_seats WHERE ride_id = ? ORDER BY id');
$seatStmt->execute([$rideId]);
$seats = array_map(function ($s) {
    return ['id' => (int) $s['id'], 'label' => $s['seat_label'], 'available' => $s['status'] === 'available'];
}, $seatStmt->fetchAll());

jsonOut([
    'ok' => true,
    'ride' => [
        'id' => (int) $ride['id'],
        'from_city' => $ride['from_city'],
        'to_city' => $ride['to_city'],
        'via_stops' => $ride['via_stops'],
        'ride_date' => $ride['ride_date'],
        'departure_time' => substr($ride['departure_time'], 0, 5),
        'price_per_seat' => (float) $ride['price_per_seat'],
        'vehicle_number' => $ride['vehicle_number'],
        'car_name' => $ride['car_name'],
        'category_seats' => (int) $ride['category_seats'],
        'ac_type' => $ride['ac_type'],
        'driver_name' => $ride['driver_name'] ?: 'GoByCab user',
        'driver_mobile' => $ride['driver_mobile'],
        'status' => $ride['status'],
    ],
    'seats' => $seats,
]);
