<?php
require_once __DIR__ . '/../../includes/api.php';

// TODO: real payment gateway (UPI/wallet). For now this just marks the due
// cleared so the "clear due to unlock next ride" rule can be tested/demoed —
// mirrors public/dues.php's pay_stub action exactly.
$userId = requireApiAuth();
$in = jsonInput();
$dueId = (int) ($in['due_id'] ?? 0);

$stmt = $pdo->prepare("UPDATE dues SET status = 'cleared', cleared_at = NOW() WHERE id = ? AND user_id = ? AND status = 'due'");
$stmt->execute([$dueId, $userId]);

jsonOut(['ok' => true, 'total_due' => pendingDueAmount($userId)]);
