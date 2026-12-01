<?php
require_once __DIR__ . '/../../includes/api.php';

// Symmetric: either driver or passenger can request the other's number.
$userId = requireApiAuth();
$in = jsonInput();
$bookingId = (int) ($in['booking_id'] ?? 0);
loadBookingForParty($bookingId, $userId);
ensureChatTables();

$pdo->prepare(
    "INSERT INTO phone_share (booking_id, requested_by, status) VALUES (?, ?, 'requested')
     ON DUPLICATE KEY UPDATE requested_by = VALUES(requested_by), status = 'requested'"
)->execute([$bookingId, $userId]);

$pdo->prepare("INSERT INTO chat_messages (booking_id, sender_id, kind, message) VALUES (?, ?, 'phone_request', NULL)")
    ->execute([$bookingId, $userId]);

jsonOut(['ok' => true]);
