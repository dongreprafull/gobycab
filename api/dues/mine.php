<?php
require_once __DIR__ . '/../../includes/api.php';

$userId = requireApiAuth();
$stmt = $pdo->prepare(
    'SELECT d.*, r.from_city, r.to_city, r.ride_date FROM dues d JOIN rides r ON r.id = d.ride_id
     WHERE d.user_id = ? ORDER BY d.created_at DESC'
);
$stmt->execute([$userId]);
$dues = array_map(function ($d) {
    return [
        'id' => (int) $d['id'],
        'from_city' => $d['from_city'],
        'to_city' => $d['to_city'],
        'ride_date' => $d['ride_date'],
        'seats' => (int) $d['seats'],
        'rate' => (float) $d['rate'],
        'amount' => (float) $d['amount'],
        'status' => $d['status'],
    ];
}, $stmt->fetchAll());

jsonOut(['ok' => true, 'dues' => $dues, 'total_due' => pendingDueAmount($userId)]);
