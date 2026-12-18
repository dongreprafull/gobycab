<?php
require_once __DIR__ . '/../includes/functions.php';
requireLogin();
$userId = currentUserId();
ensureChatTables();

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
    csrfVerify();
    $action = $_POST['action'] ?? '';

    if ($action === 'send') {
        $message = trim($_POST['message'] ?? '');
        if ($message !== '') {
            $pdo->prepare("INSERT INTO chat_messages (booking_id, sender_id, kind, message) VALUES (?, ?, 'text', ?)")
                ->execute([$bookingId, $userId, $message]);
            markChatRead($bookingId, $userId, (int) $pdo->lastInsertId());
            $senderName = currentUser()['name'] ?? 'New message';
            sendPushToUser($otherUserId, $senderName, $message, ['booking_id' => (string) $bookingId]);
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

// Viewing this page counts as reading the thread up to the latest message so far.
if ($messages) {
    markChatRead($bookingId, $userId, (int) end($messages)['id']);
}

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
<head><meta charset="UTF-8"><title>Chat - GoByCab</title><link rel="stylesheet" href="/assets/css/style.css"><link rel="icon" href="/assets/images/favicon.ico"><link rel="icon" type="image/png" href="/assets/images/favicon-32.png"><link rel="apple-touch-icon" href="/assets/images/apple-touch-icon.png"></head>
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
                <?= csrfField() ?>
                <input type="hidden" name="action" value="respond_phone">
                <button name="approve" value="1">Approve</button>
                <button name="approve" value="0">Decline</button>
            </form>
        </div>
    <?php elseif ($phoneStatus === 'requested' && $requestedByMe): ?>
        <p class="muted">Phone number request sent, waiting for approval.</p>
    <?php else: ?>
        <form method="post" class="inline-form">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="request_phone">
            <button type="submit">Request Phone Number</button>
        </form>
    <?php endif; ?>

    <div class="chat-messages" id="chatMessages" data-last-id="<?= $messages ? (int) end($messages)['id'] : 0 ?>">
        <?php if (!$messages): ?>
            <p class="muted" id="chatEmptyNote">No messages yet. Say hello!</p>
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

    <form method="post" class="chat-input-row" id="chatForm">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="send">
        <input type="text" name="message" id="chatMessageInput" placeholder="Type a message..." autocomplete="off" required>
        <button type="submit">Send</button>
    </form>
</div>
<script>
(function () {
    var bookingId = <?= json_encode($bookingId) ?>;
    var messagesEl = document.getElementById('chatMessages');
    var emptyNote = document.getElementById('chatEmptyNote');
    var form = document.getElementById('chatForm');
    var input = document.getElementById('chatMessageInput');
    var originalTitle = document.title;
    var titleFlashTimer = null;

    // Short two-tone "ding" built with the Web Audio API -- no audio file needed, works
    // offline, and browsers allow it here because it follows the page's own fetch/poll
    // activity rather than firing with no prior user interaction.
    function playNotificationSound() {
        try {
            var ctx = new (window.AudioContext || window.webkitAudioContext)();
            [880, 1175].forEach(function (freq, i) {
                var osc = ctx.createOscillator();
                var gain = ctx.createGain();
                osc.type = 'sine';
                osc.frequency.value = freq;
                var start = ctx.currentTime + i * 0.12;
                gain.gain.setValueAtTime(0.0001, start);
                gain.gain.exponentialRampToValueAtTime(0.25, start + 0.01);
                gain.gain.exponentialRampToValueAtTime(0.0001, start + 0.22);
                osc.connect(gain).connect(ctx.destination);
                osc.start(start);
                osc.stop(start + 0.25);
            });
        } catch (e) { /* Web Audio unsupported -- skip the sound, chat still works */ }
    }

    // Flashes the browser tab title so a reply is noticeable even when the tab isn't focused.
    function flashTitle() {
        if (document.hasFocus()) return;
        var showingAlert = false;
        if (titleFlashTimer) clearInterval(titleFlashTimer);
        titleFlashTimer = setInterval(function () {
            document.title = showingAlert ? originalTitle : '\uD83D\uDCAC New message!';
            showingAlert = !showingAlert;
        }, 1000);
    }
    window.addEventListener('focus', function () {
        if (titleFlashTimer) { clearInterval(titleFlashTimer); titleFlashTimer = null; }
        document.title = originalTitle;
    });

    function escapeHtml(s) {
        return (s || '').replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }

    function systemLabel(m) {
        var who = m.from_me ? 'You' : escapeHtml(m.sender_name || '');
        if (m.kind === 'phone_request') return who + ' requested the phone number';
        if (m.kind === 'phone_approved') return who + ' approved the phone number request';
        if (m.kind === 'phone_declined') return who + ' declined the phone number request';
        return '';
    }

    function appendMessages(messages) {
        if (!messages.length) return;
        if (emptyNote) { emptyNote.remove(); }
        var newFromOther = false;
        messages.forEach(function (m) {
            var div = document.createElement('div');
            if (m.kind === 'text') {
                div.className = 'chat-bubble ' + (m.from_me ? 'chat-bubble-me' : 'chat-bubble-other');
                div.textContent = m.message || '';
                if (!m.from_me) {
                    newFromOther = true;
                    div.style.transition = 'background-color 1.2s ease';
                    div.style.boxShadow = '0 0 0 2px #ffd400';
                    setTimeout(function () { div.style.boxShadow = 'none'; }, 1500);
                }
            } else {
                div.className = 'chat-system-note';
                div.innerHTML = systemLabel(m);
            }
            messagesEl.appendChild(div);
        });
        messagesEl.dataset.lastId = messages[messages.length - 1].id;
        messagesEl.scrollTop = messagesEl.scrollHeight;
        if (newFromOther) {
            playNotificationSound();
            flashTitle();
        }
    }

    function poll() {
        var afterId = messagesEl.dataset.lastId || 0;
        fetch('/public/chat_poll.php?booking_id=' + bookingId + '&after_id=' + afterId)
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (!data.ok) return;
                appendMessages(data.messages || []);
                // If the phone-share status just changed, do a full reload so the
                // approve/decline box or revealed number stays in sync.
                if (data.messages && data.messages.some(function (m) {
                    return m.kind === 'phone_request' || m.kind === 'phone_approved' || m.kind === 'phone_declined';
                })) {
                    location.reload();
                }
            })
            .catch(function () { /* ignore transient network errors */ });
    }

    // Scroll to the latest message on load, then poll for new ones every 3s.
    messagesEl.scrollTop = messagesEl.scrollHeight;
    setInterval(poll, 3000);

    // After sending, clear the box right away (the page reload on submit
    // already shows the new message, this just avoids a stale draft flash).
    form.addEventListener('submit', function () {
        setTimeout(function () { input.value = ''; }, 0);
    });
})();
</script>
</body>
</html>
