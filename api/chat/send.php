<?php
require_once __DIR__ . '/../../includes/api.php';

$userId = requireApiAuth();
$in = jsonInput();
$bookingId = (int) ($in['booking_id'] ?? 0);
$message = trim($in['message'] ?? '');
$booking = loadBookingForParty($bookingId, $userId);
if ($message === '') jsonError('Message cannot be empty.');
ensureChatTables();

$pdo->prepare("INSERT INTO chat_messages (booking_id, sender_id, kind, message) VALUES (?, ?, 'text', ?)")
    ->execute([$bookingId, $userId, $message]);
markChatRead($bookingId, $userId, (int) $pdo->lastInsertId());

$senderStmt = $pdo->prepare('SELECT name FROM users WHERE id = ?');
$senderStmt->execute([$userId]);
$senderName = $senderStmt->fetchColumn() ?: 'New message';
sendPushToUser((int) $booking['_other_user_id'], $senderName, $message, ['booking_id' => (string) $bookingId]);

jsonOut(['ok' => true]);
