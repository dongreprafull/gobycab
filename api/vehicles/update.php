<?php
require_once __DIR__ . '/../../includes/api.php';

// JSON body: vehicle_id, vehicle_number, car_name, category_seats.
$userId = requireApiAuth();

if (!rateLimitCheck('api_update_vehicle', clientIp(), 20, 600, 600)) {
    jsonError('Too many attempts, please wait a while and try again.', 429);
}

$in = jsonInput();
$vehicleId = (int) ($in['vehicle_id'] ?? 0);

$stmt = $pdo->prepare('SELECT * FROM vehicles WHERE id = ? AND user_id = ?');
$stmt->execute([$vehicleId, $userId]);
$vehicle = $stmt->fetch();
if (!$vehicle) jsonError('Vehicle not found.', 404);

$vehicleNumber = strtoupper(trim($in['vehicle_number'] ?? ''));
$carName = trim($in['car_name'] ?? '');
$category = (int) ($in['category_seats'] ?? 0);

if ($carName === '' || mb_strlen($carName) > 60) {
    jsonError('Please enter the car name (e.g. Maruti Suzuki Ertiga), max 60 characters.');
}
$allowedSeats = activeVehicleCategorySeats();
if ((int) $vehicle['category_seats'] === $category) $allowedSeats[] = $category; // keep current even if since disabled
if (!in_array($category, $allowedSeats, true)) jsonError('Valid car category chuno.');
if ($vehicleNumber === '' || !preg_match('/^[A-Z0-9]{6,12}$/', $vehicleNumber)) {
    jsonError('Please enter a valid vehicle number.');
}

$dupStmt = $pdo->prepare('SELECT id FROM vehicles WHERE vehicle_number = ? AND id != ?');
$dupStmt->execute([$vehicleNumber, $vehicleId]);
if ($dupStmt->fetch()) jsonError('This vehicle number is already registered.');

$pdo->prepare('UPDATE vehicles SET vehicle_number = ?, car_name = ?, category_seats = ? WHERE id = ?')
    ->execute([$vehicleNumber, $carName, $category, $vehicleId]);

jsonOut(['ok' => true]);
