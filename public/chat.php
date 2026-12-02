<?php
require_once __DIR__ . '/../includes/functions.php';
requireLogin();
$userId = currentUserId();

function ensureChatTablesWeb(): void {
    global $pdo;
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS chat_messages (
            id INT AUTO_INCREMENT PRIMARY KEY,
            booking_id INT NOT NULL,
            sender_id INT NOT NULL,
            kind ENUM('text','phone_request','phone_approved','phone_declined') NOT NULL DEFAULT 'text',
            message VARCHAR(1000) NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX (booking_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS phone_share (
            booking_id INT PRIMARY KEY,
            requested_by INT NULL,
            status ENUM('none','requested','approved','declined') NOT NULL DEFAULT 'none',
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );
}
ensureChatTablesWeb();

$bookingId = (int) ($_GET['booking_id'] ?? 0);
$stmt = $pdo->prepare(
    'SELECT b.*, r.from_city, r.to_city, r.ride_date, r.departure_time, r.driver_id,
            pu.name AS passenger_name, pu.mobile AS passenger_mobile,
            du.name AS driver_name, du.mobile AS driver_mobile
     FROM bookings b
     JOIN rides r ON r.id = b.ride_id
     JOIN users pu ON pu.id = b.passenger_id
     JOIN users du ON du.id = r.driver_id
     WHERE b.id = ?'
);
$stmt->execute([$bookingId]);
$booking = $stmt->fetch();
if (!$booking) { http_response_code(404); die('Booking not found.'); }

$isDriver = (int) $booking['driver_id'] === $userId;
$isPassenger = (int) $booking['passenger_id'] === $userId;
if (!$isDriver && !$isPassenger) { http_response_code(403); die('Not allowed.'); }

$otherUserId = $isDriver ? (int) $booking['passenger_id'] : (int) $booking['driver_id'];
$otherName = $isDriver ? ($booking['passenger_name'] ?: $booking['passenger_mobile']) : ($booking['driver_name'] ?: $booking['driver_mobile']);

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'send') {
        $message = trim($_POST['message'] ?? '');
        if ($message !== '') {
            $pdo->prepare("INSERT INTO chat_messages (booking_id, sender_id, kind, message) VALUES (?, ?, 'text', ?)")
                ->execute([$bookingId, $userId, $message]);
        }
    } elseif ($action === 'request_phone') {
        $pdo->prepare(
            "INSERT INTO phone_share (booking_id, requested_by, status) VALUES (?, ?, 'requested')
             ON DUPLICATE KEY UPDATE requested_by = VALUES(requested_by), status = 'requested'"
        )->execute([$bookingId, $userId]);
        $pdo->prepare("INSERT INTO chat_messages (booking_id, sender_id, kind, message) VALUES (?, ?, 'phone_request', NULL)")
            ->execute([$bookingId, $userId]);
    } elseif ($action === 'respond_phone') {
        $approve = ($_POST['approve'] ?? '') === '1';
        $shareStmt = $pdo->prepare('SELECT * FROM phone_share WHERE booking_id = ?');
        $shareStmt->execute([$bookingId]);
        $share = $shareStmt->fetch();
        if ($share && $share['status'] === 'requested' && (int) $share['requested_by'] !== $userId) {
            $newStatus = $approve ? 'approved' : 'declined';
            $pdo->prepare('UPDATE phone_share SET status = ? WHERE booking_id = ?')->execute([$newStatus, $bookingId]);
            $kind = $approve ? 'phone_approved' : 'phone_declined';
            $pdo->prepare("INSERT INTO chat_messages (booking_id, sender_id, kind, message) VALUES (?, ?, ?, NULL)")
                ->execute([$bookingId, $userId, $kind]);
        }
    }
    redirect('/public/chat.php?booking_id=' . $bookingId);
}

$stmt = $pdo->prepare(
    'SELECT m.*, u.name AS sender_name FROM chat_messages m JOIN users u ON u.id = m.sender_id
     WHERE m.booking_id = ? ORDER BY m.id ASC'
);
$stmt->execute([$bookingId]);
$messages = $stmt->fetchAll();

$shareStmt = $pdo->prepare('SELECT * FROM phone_share WHERE booking_id = ?');
$shareStmt->execute([$bookingId]);
$share = $shareStmt->fetch();
$phoneStatus = $share['status'] ?? 'none';
$requestedBy = $share ? (int) $share['requested_by'] : null;
$requestedByMe = $requestedBy !== null && $requestedBy === $userId;
$canRespond = $phoneStatus === 'requested' && !$requestedByMe;
$otherMobile = $phoneStatus === 'approved' ? ($isDriver ? $booking['passenger_mobile'] : $booking['driver_mobile']) : null;
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><title>Chat - GoByCab</title><link rel="stylesheet" href="/assets/css/style.css"></head>
<body>
<?php include __DIR__ . '/_nav.php'; ?>

<div class="card chat-card">
    <a href="/public/my_bookings.php" class="muted">&larr; Back to My Rides</a>
    <h1>Chat with <?= h($otherName) ?></h1>
    <p class="muted"><?= h($booking['from_city']) ?> &rarr; <?= h($booking['to_city']) ?> on <?= h($booking['ride_date']) ?></p>

    <?php if ($phoneStatus === 'approved' && $otherMobile): ?>
        <div class="card notice">Number shared: <strong><a href="tel:<?= h($otherMobile) ?>"><?= h($otherMobile) ?></a></strong></div>
    <?php elseif ($phoneStatus === 'requested' && $canRespond): ?>
        <div class="card notice">
            <p>The other user has requested your phone number.</p>
            <form method="post" class="inline-form">
                <input type="hidden" name="action" value="respond_phone">
                <button name="approve" value="1">Approve</button>
                <button name="approve" value="0">Decline</button>
            </form>
        </div>
    <?php elseif ($phoneStatus === 'requested' && $requestedByMe): ?>
        <p class="muted">Phone number request sent, waiting for approval.</p>
    <?php else: ?>
        <form method="post" class="inline-form">
            <input type="hidden" name="action" value="request_phone">
            <button type="submit">Request Phone Number</button>
        </form>
    <?php endif; ?>

    <div class="chat-messages">
        <?php if (!$messages): ?>
            <p class="muted">No messages yet. Say hello!</p>
        <?php endif; ?>
        <?php foreach ($messages as $m): ?>
            <?php $fromMe = (int) $m['sender_id'] === $userId; ?>
            <?php if ($m['kind'] === 'text'): ?>
                <div class="chat-bubble <?= $fromMe ? 'chat-bubble-me' : 'chat-bubble-other' ?>"><?= h($m['message'] ?? '') ?></div>
            <?php else: ?>
                <?php
                $label = match ($m['kind']) {
                    'phone_request' => ($fromMe ? 'You' : h($m['sender_name'])) . ' requested the phone number',
                    'phone_approved' => ($fromMe ? 'You' : h($m['sender_name'])) . ' approved the phone number request',
                    'phone_declined' => ($fromMe ? 'You' : h($m['sender_name'])) . ' declined the phone number request',
                    default => '',
                };
                ?>
                <div class="chat-system-note"><?= $label ?></div>
            <?php endif; ?>
        <?php endforeach; ?>
    </div>

    <form method="post" class="chat-input-row">
        <input type="hidden" name="action" value="send">
        <input type="text" name="message" placeholder="Type a message..." autocomplete="off" required>
        <button type="submit">Send</button>
    </form>
</div>
</body>
</html>
