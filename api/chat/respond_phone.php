<?php
require_once __DIR__ . '/../../includes/api.php';

// The OTHER party (not the requester) approves or declines.
$userId = requireApiAuth();
$in = jsonInput();
$bookingId = (int) ($in['booking_id'] ?? 0);
$approve = (bool) ($in['approve'] ?? false);
loadBookingForParty($bookingId, $userId);
ensureChatTables();

$stmt = $pdo->prepare('SELECT * FROM phone_share WHERE booking_id = ?');
$stmt->execute([$bookingId]);
$share = $stmt->fetch();
if (!$share || $share['status'] !== 'requested') jsonError('Koi pending request nahi hai.', 409);
if ((int) $share['requested_by'] === $userId) jsonError('Apni khud ki request approve nahi kar sakte.', 403);

$newStatus = $approve ? 'approved' : 'declined';
$pdo->prepare('UPDATE phone_share SET status = ? WHERE booking_id = ?')->execute([$newStatus, $bookingId]);

$kind = $approve ? 'phone_approved' : 'phone_declined';
$pdo->prepare("INSERT INTO chat_messages (booking_id, sender_id, kind, message) VALUES (?, ?, ?, NULL)")
    ->execute([$bookingId, $userId, $kind]);

jsonOut(['ok' => true, 'status' => $newStatus]);
