<?php
require_once __DIR__ . '/../includes/api.php';

$userId = requireApiAuth();
$stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
$stmt->execute([$userId]);
$user = $stmt->fetch();
if (!$user) jsonError('User not found.', 404);

$stmt = $pdo->prepare("SELECT COUNT(*) c FROM vehicles WHERE user_id = ? AND status = 'approved'");
$stmt->execute([$userId]);
$hasApprovedVehicle = (int) $stmt->fetch()['c'] > 0;

jsonOut([
    'ok' => true,
    'user' => userPublic($user),
    'has_approved_vehicle' => $hasApprovedVehicle,
    'pending_due_amount' => pendingDueAmount($userId),
    'blocked_for_dues' => isBlockedForDues($userId),
    'blocked_for_cancellations_today' => isBlockedForCancellationsToday($userId),
    'cancellations_today' => cancellationsToday($userId),
]);
