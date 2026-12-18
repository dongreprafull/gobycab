<?php
// JSON polling endpoint for the web chat page (public/chat.php).
// Uses the same session-based login as the rest of the website (not the
// mobile app's token auth), so it works with a plain fetch() from chat.php.
require_once __DIR__ . '/../includes/functions.php';
requireLogin();
header('Content-Type: application/json');

$userId = currentUserId();
$bookingId = (int) ($_GET['booking_id'] ?? 0);
$afterId = (int) ($_GET['after_id'] ?? 0);

$stmt = $pdo->prepare(
    'SELECT b.*, r.driver_id, pu.mobile AS passenger_mobile, du.mobile AS driver_mobile
     FROM bookings b
     JOIN rides r ON r.id = b.ride_id
     JOIN users pu ON pu.id = b.passenger_id
     JOIN users du ON du.id = r.driver_id
     WHERE b.id = ?'
);
$stmt->execute([$bookingId]);
$booking = $stmt->fetch();
if (!$booking) { http_response_code(404); echo json_encode(['ok' => false, 'error' => 'not_found']); exit; }

$isDriver = (int) $booking['driver_id'] === $userId;
$isPassenger = (int) $booking['passenger_id'] === $userId;
if (!$isDriver && !$isPassenger) { http_response_code(403); echo json_encode(['ok' => false, 'error' => 'forbidden']); exit; }

$stmt = $pdo->prepare(
    'SELECT m.*, u.name AS sender_name FROM chat_messages m JOIN users u ON u.id = m.sender_id
     WHERE m.booking_id = ? AND m.id > ? ORDER BY m.id ASC'
);
$stmt->execute([$bookingId, $afterId]);
$rows = $stmt->fetchAll();

$messages = array_map(function ($m) use ($userId) {
    return [
        'id' => (int) $m['id'],
        'from_me' => (int) $m['sender_id'] === $userId,
        'sender_name' => $m['sender_name'],
        'kind' => $m['kind'],
        'message' => $m['message'],
    ];
}, $rows);

// The chat page is actively open and polling, which counts as reading up to whatever
// came back (or $afterId if nothing new arrived yet).
$latestId = $rows ? (int) end($rows)['id'] : $afterId;
if ($latestId > 0) {
    markChatRead($bookingId, $userId, $latestId);
}

$shareStmt = $pdo->prepare('SELECT * FROM phone_share WHERE booking_id = ?');
$shareStmt->execute([$bookingId]);
$share = $shareStmt->fetch();
$phoneStatus = $share['status'] ?? 'none';
$requestedBy = $share ? (int) $share['requested_by'] : null;
$requestedByMe = $requestedBy !== null && $requestedBy === $userId;
$otherMobile = $phoneStatus === 'approved' ? ($isDriver ? $booking['passenger_mobile'] : $booking['driver_mobile']) : null;

echo json_encode([
    'ok' => true,
    'messages' => $messages,
    'phone_status' => $phoneStatus,
    'requested_by_me' => $requestedByMe,
    'can_respond' => $phoneStatus === 'requested' && !$requestedByMe,
    'other_mobile' => $otherMobile,
]);
