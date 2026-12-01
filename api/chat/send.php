<?php
require_once __DIR__ . '/../../includes/api.php';

$userId = requireApiAuth();
$in = jsonInput();
$bookingId = (int) ($in['booking_id'] ?? 0);
$message = trim($in['message'] ?? '');
loadBookingForParty($bookingId, $userId);
if ($message === '') jsonError('Message khali nahi ho sakta.');
ensureChatTables();

$pdo->prepare("INSERT INTO chat_messages (booking_id, sender_id, kind, message) VALUES (?, ?, 'text', ?)")
    ->execute([$bookingId, $userId, $message]);

jsonOut(['ok' => true]);
