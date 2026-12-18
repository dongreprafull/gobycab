<?php
require_once __DIR__ . '/../../includes/api.php';

$userId = requireApiAuth();
$bookingId = (int) ($_GET['booking_id'] ?? 0);
$booking = loadBookingForParty($bookingId, $userId);
ensureChatTables();

$stmt = $pdo->prepare(
    'SELECT m.*, u.name AS sender_name FROM chat_messages m JOIN users u ON u.id = m.sender_id
     WHERE m.booking_id = ? ORDER BY m.id ASC'
);
$stmt->execute([$bookingId]);
$messages = array_map(function ($m) use ($userId) {
    return [
        'id' => (int) $m['id'],
        'sender_id' => (int) $m['sender_id'],
        'from_me' => (int) $m['sender_id'] === $userId,
        'sender_name' => $m['sender_name'],
        'kind' => $m['kind'],
        'message' => $m['message'],
        'created_at' => $m['created_at'],
    ];
}, $stmt->fetchAll());

// Fetching the thread (the app polls this while the chat screen is open) counts as
// reading everything in it so far.
if ($messages) {
    markChatRead($bookingId, $userId, (int) end($messages)['id']);
}

$stmt = $pdo->prepare('SELECT * FROM phone_share WHERE booking_id = ?');
$stmt->execute([$bookingId]);
$share = $stmt->fetch();
$status = $share['status'] ?? 'none';
$requestedBy = $share ? (int) $share['requested_by'] : null;

$otherMobile = null;
$myMobile = null;
if ($status === 'approved') {
    $stmt = $pdo->prepare('SELECT id, mobile FROM users WHERE id IN (?, ?)');
    $stmt->execute([$userId, $booking['_other_user_id']]);
    foreach ($stmt->fetchAll() as $u) {
        if ((int) $u['id'] === $userId) $myMobile = $u['mobile'];
        else $otherMobile = $u['mobile'];
    }
}

jsonOut([
    'ok' => true,
    'messages' => $messages,
    'phone_status' => $status, // none | requested | approved | declined
    'phone_requested_by_me' => $requestedBy !== null && $requestedBy === $userId,
    'can_respond' => $status === 'requested' && $requestedBy !== $userId,
    'other_mobile' => $otherMobile,
    'my_mobile' => $myMobile,
]);
