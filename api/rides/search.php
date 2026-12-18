<?php
require_once __DIR__ . '/../../includes/api.php';

$fromCity = resolveCityToken($_GET['from_city'] ?? '');
$toCity = resolveCityToken($_GET['to_city'] ?? '');
$rideDate = $_GET['ride_date'] ?? '';
$acOnly = isset($_GET['ac_only']) && $_GET['ac_only'] !== '0' && $_GET['ac_only'] !== 'false';
$minSeats = max(1, (int) ($_GET['seats'] ?? 1));

$sql = "SELECT r.*, v.vehicle_number, v.car_name, v.category_seats, v.ac_type, u.name AS driver_name,
               (SELECT COUNT(*) FROM ride_seats WHERE ride_id = r.id AND status = 'available') AS seats_left
        FROM rides r
        JOIN vehicles v ON v.id = r.vehicle_id
        JOIN users u ON u.id = r.driver_id
        WHERE r.status = 'live'";
$params = [];
if ($fromCity !== '') { $sql .= ' AND r.from_city LIKE ?'; $params[] = "%$fromCity%"; }
if ($toCity !== '') { $sql .= ' AND r.to_city LIKE ?'; $params[] = "%$toCity%"; }
if ($rideDate !== '') { $sql .= ' AND r.ride_date = ?'; $params[] = $rideDate; }
if ($acOnly) { $sql .= " AND v.ac_type = 'AC'"; }
$sql .= ' HAVING seats_left >= ?';
$params[] = $minSeats;
$sql .= ' ORDER BY r.ride_date, r.departure_time';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rides = array_map(function ($r) {
    return [
        'id' => (int) $r['id'],
        'from_city' => $r['from_city'],
        'to_city' => $r['to_city'],
        'via_stops' => $r['via_stops'],
        'ride_date' => $r['ride_date'],
        'departure_time' => substr($r['departure_time'], 0, 5),
        'price_per_seat' => (float) $r['price_per_seat'],
        'vehicle_number' => $r['vehicle_number'],
        'car_name' => $r['car_name'],
        'category_seats' => (int) $r['category_seats'],
        'ac_type' => $r['ac_type'],
        'driver_name' => $r['driver_name'] ?: 'GoByCab user',
        'seats_left' => (int) $r['seats_left'],
    ];
}, $stmt->fetchAll());

jsonOut(['ok' => true, 'rides' => $rides]);
