<?php
require_once __DIR__ . '/_guard.php';
require_once __DIR__ . '/_layout.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ticketId = (int) ($_POST['ticket_id'] ?? 0);
    $status = $_POST['status'] ?? '';
    $reply = trim($_POST['admin_reply'] ?? '');
    $pdo->prepare('UPDATE support_tickets SET status = ?, admin_reply = ? WHERE id = ?')
        ->execute([$status ?: 'open', $reply ?: null, $ticketId]);
    logAdminAction((int) $admin['id'], 'support_update', 'support_ticket', $ticketId, $status);
    redirect('/admin/support.php?' . http_build_query(['status' => $_GET['status'] ?? '']));
}

$status = $_GET['status'] ?? '';
$viewId = (int) ($_GET['view'] ?? 0);
$sql = 'SELECT * FROM support_tickets WHERE 1=1';
$params = [];
if ($status !== '') { $sql .= ' AND status = ?'; $params[] = $status; }
$sql .= ' ORDER BY created_at DESC LIMIT 300';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$tickets = $stmt->fetchAll();

adminTop('Support Management', 'support');
?>
<form method="get" class="admin-filters">
    <select name="status">
        <option value="">All statuses</option>
        <?php foreach (['open', 'in_progress', 'resolved', 'closed'] as $st): ?>
            <option value="<?= $st ?>" <?= $status === $st ? 'selected' : '' ?>><?= ucfirst(str_replace('_', ' ', $st)) ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit">Filter</button>
</form>

<?php if (!$tickets): ?><p class="muted">Koi support ticket nahi hai.</p><?php endif; ?>
<?php foreach ($tickets as $t): ?>
    <div class="card" style="max-width:100%;margin-bottom:16px;">
        <strong><?= h($t['subject']) ?></strong>
        <span class="pill pill-<?= h($t['status']) ?>"><?= h(str_replace('_', ' ', $t['status'])) ?></span>
        <span class="muted">— <?= h($t['created_at']) ?></span>
        <p class="muted"><?= h($t['name'] ?: 'User #' . $t['user_id']) ?> · <?= h($t['contact'] ?? '') ?></p>
        <p><?= nl2br(h($t['message'])) ?></p>
        <?php if ($t['admin_reply']): ?><p><strong>Admin reply:</strong> <?= nl2br(h($t['admin_reply'])) ?></p><?php endif; ?>
        <form method="post">
            <input type="hidden" name="ticket_id" value="<?= $t['id'] ?>">
            <textarea name="admin_reply" rows="2" placeholder="Write a reply" style="width:100%;"><?= h($t['admin_reply'] ?? '') ?></textarea>
            <select name="status">
                <?php foreach (['open', 'in_progress', 'resolved', 'closed'] as $st): ?>
                    <option value="<?= $st ?>" <?= $t['status'] === $st ? 'selected' : '' ?>><?= ucfirst(str_replace('_', ' ', $st)) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit">Save</button>
        </form>
    </div>
<?php endforeach; ?>
<?php adminBottom(); ?>
