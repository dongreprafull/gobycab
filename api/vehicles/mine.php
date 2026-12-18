<?php
require_once __DIR__ . '/../../includes/api.php';

$userId = requireApiAuth();
$stmt = $pdo->prepare('SELECT id, vehicle_number, car_name, category_seats, status, rejection_reason FROM vehicles WHERE user_id = ? ORDER BY id DESC');
$stmt->execute([$userId]);
jsonOut(['ok' => true, 'vehicles' => $stmt->fetchAll()]);
