<?php
require_once __DIR__ . '/_guard.php';
require_once __DIR__ . '/_layout.php';

$notice = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $message = trim($_POST['message'] ?? '');
    $audience = $_POST['audience'] ?? 'all';
    $channel = $_POST['channel'] ?? 'push';
    $targetMobile = trim($_POST['target_mobile'] ?? '');

    if ($title === '' || $message === '') {
        $notice = 'Please fill in both title and message.';
    } else {
        $targetUserId = null;
        if ($audience === 'single') {
            $stmt = $pdo->prepare('SELECT id FROM users WHERE mobile = ?');
            $stmt->execute([$targetMobile]);
            $targetUserId = $stmt->fetchColumn() ?: null;
        }

        // Build the recipient list for this audience.
        if ($audience === 'single' && $targetUserId) {
            $recipients = [$targetUserId];
        } elseif ($audience === 'operators') {
            $recipients = $pdo->query('SELECT DISTINCT user_id FROM vehicles')->fetchAll(PDO::FETCH_COLUMN);
        } elseif ($audience === 'passengers') {
            $recipients = $pdo->query('SELECT id FROM users WHERE is_admin = 0')->fetchAll(PDO::FETCH_COLUMN);
        } else {
            $recipients = $pdo->query('SELECT id FROM users WHERE is_admin = 0')->fetchAll(PDO::FETCH_COLUMN);
        }

        $sentCount = 0;
        if ($channel === 'email' && $recipients) {
            $ph = implode(',', array_fill(0, count($recipients), '?'));
            $stmt = $pdo->prepare("SELECT email FROM users WHERE id IN ($ph) AND email IS NOT NULL AND email != ''");
            $stmt->execute($recipients);
            foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $email) {
                // Best-effort PHP mail(); no SMTP/API gateway configured yet.
                if (@mail($email, $title, $message)) $sentCount++;
            }
        } else {
            // No push/FCM integration yet -- logged so the admin can see intended reach.
            $sentCount = count($recipients);
        }

        $pdo->prepare('INSERT INTO notification_log (title, message, audience, target_user_id, channel, sent_count) VALUES (?, ?, ?, ?, ?, ?)')
            ->execute([$title, $message, $audience, $targetUserId, $channel, $sentCount]);
        logAdminAction((int) $admin['id'], 'send_notification', 'notification', null, "$title ($audience/$channel)");
        $notice = "Notification logged. Target reach: $sentCount user(s).";
    }
}

$log = $pdo->query('SELECT * FROM notification_log ORDER BY created_at DESC LIMIT 50')->fetchAll();

adminTop('Notification Management', 'notifications');
?>
<?php if ($notice): ?><p class="success"><?= h($notice) ?></p><?php endif; ?>

<div class="card" style="max-width:600px;margin:0 0 24px;">
    <h3>Compose Notification</h3>
    <form method="post">
        <label>Title</label>
        <input type="text" name="title" required>
        <label>Message</label>
        <textarea name="message" rows="3" required></textarea>
        <label>Audience</label>
        <select name="audience" onchange="document.getElementById('singleMobile').style.display=(this.value==='single'?'block':'none')">
            <option value="all">All Users</option>
            <option value="passengers">Passengers</option>
            <option value="operators">Operators</option>
            <option value="single">Single User (by mobile)</option>
        </select>
        <div id="singleMobile" style="display:none;">
            <label>Target mobile number</label>
            <input type="text" name="target_mobile" maxlength="10">
        </div>
        <label>Channel</label>
        <select name="channel">
            <option value="push">Push (logged only — no gateway configured)</option>
            <option value="email">Email</option>
        </select>
        <button type="submit">Send</button>
    </form>
    <p class="muted" style="font-size:12px;">Note: Push notifications abhi sirf log hoti hain (no FCM/APNs integration yet).
    Email PHP's built-in mail() se jaati hai — production ke liye ek SMTP gateway (e.g. SendGrid/Mailgun) add karna recommended hai.</p>
</div>

<h3>Recent Notifications</h3>
<table class="admin-table">
<thead><tr><th>Title</th><th>Audience</th><th>Channel</th><th>Reach</th><th>Sent</th></tr></thead>
<tbody>
<?php foreach ($log as $n): ?>
    <tr><td><?= h($n['title']) ?><br><span class="muted"><?= h($n['message']) ?></span></td>
        <td><?= h($n['audience']) ?></td><td><?= h($n['channel']) ?></td>
        <td><?= (int) $n['sent_count'] ?></td><td><?= h($n['created_at']) ?></td></tr>
<?php endforeach; ?>
</tbody>
</table>
<?php adminBottom(); ?>
