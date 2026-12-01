<?php
require_once __DIR__ . '/../../includes/api.php';

$userId = requireApiAuth();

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
        "SELECT b.*, u.name AS passenger_name, u.mobile AS passenger_mobile FROM bookings b
         JOIN users u ON u.id = b.passenger_id WHERE b.ride_id IN ($placeholders) ORDER BY b.created_at DESC"
    );
    $stmt->execute($ids);
    foreach ($stmt->fetchAll() as $b) {
        $bookingsByRide[$b['ride_id']][] = [
            'id' => (int) $b['id'],
            'passenger_name' => $b['passenger_name'] ?: $b['passenger_mobile'],
            'seats_booked' => (int) $b['seats_booked'],
            'total_fare' => (float) $b['total_fare'],
            'status' => $b['status'],
        ];
    }
}

$asDriver = array_map(function ($r) use ($bookingsByRide) {
    return [
        'ride_id' => (int) $r['id'],
        'from_city' => $r['from_city'],
        'to_city' => $r['to_city'],
        'ride_date' => $r['ride_date'],
        'departure_time' => substr($r['departure_time'], 0, 5),
        'status' => $r['status'],
        'pending_count' => (int) $r['pending_count'],
        'bookings' => $bookingsByRide[$r['id']] ?? [],
    ];
}, $myRides);

$stmt = $pdo->prepare(
    'SELECT b.*, r.from_city, r.to_city, r.ride_date, r.departure_time, u.name AS driver_name
     FROM bookings b JOIN rides r ON r.id = b.ride_id JOIN users u ON u.id = r.driver_id
     WHERE b.passenger_id = ? ORDER BY b.created_at DESC'
);
$stmt->execute([$userId]);
$asPassenger = array_map(function ($b) {
    return [
        'id' => (int) $b['id'],
        'ride_id' => (int) $b['ride_id'],
        'from_city' => $b['from_city'],
        'to_city' => $b['to_city'],
        'ride_date' => $b['ride_date'],
        'departure_time' => substr($b['departure_time'], 0, 5),
        'seats_booked' => (int) $b['seats_booked'],
        'total_fare' => (float) $b['total_fare'],
        'driver_name' => $b['driver_name'] ?: 'GoByCab user',
        'status' => $b['status'],
    ];
}, $stmt->fetchAll());

jsonOut(['ok' => true, 'as_driver' => $asDriver, 'as_passenger' => $asPassenger]);
