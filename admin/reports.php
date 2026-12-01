<?php
require_once __DIR__ . '/_guard.php';
require_once __DIR__ . '/_layout.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $reportId = (int) ($_POST['report_id'] ?? 0);
    $status = $_POST['status'] ?? '';
    $notes = trim($_POST['admin_notes'] ?? '');
    if (in_array($status, ['new', 'under_review', 'forwarded', 'verified', 'dismissed', 'closed'], true)) {
        $pdo->prepare('UPDATE misuse_reports SET status = ?, admin_notes = ? WHERE id = ?')
            ->execute([$status, $notes ?: null, $reportId]);
        logAdminAction((int) $admin['id'], 'report_status_' . $status, 'report', $reportId, $notes);
    }
    redirect('/admin/reports.php?' . http_build_query(['status' => $_GET['status'] ?? '']));
}

$status = $_GET['status'] ?? '';
$sql = 'SELECT * FROM misuse_reports WHERE 1=1';
$params = [];
if ($status !== '') { $sql .= ' AND status = ?'; $params[] = $status; }
$sql .= ' ORDER BY created_at DESC LIMIT 300';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$reports = $stmt->fetchAll();

$historyByReport = [];
$ids = array_column($reports, 'id');
if ($ids) {
    $ph = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare("SELECT * FROM admin_action_log WHERE target_type = 'report' AND target_id IN ($ph) ORDER BY created_at DESC");
    $stmt->execute($ids);
    foreach ($stmt->fetchAll() as $h) { $historyByReport[$h['target_id']][] = $h; }
}

adminTop('Reports Management', 'reports');
?>
<form method="get" class="admin-filters">
    <select name="status">
        <option value="">All statuses</option>
        <?php foreach (['new', 'under_review', 'forwarded', 'verified', 'dismissed', 'closed'] as $st): ?>
            <option value="<?= $st ?>" <?= $status === $st ? 'selected' : '' ?>><?= ucfirst(str_replace('_', ' ', $st)) ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit">Filter</button>
</form>

<?php if (!$reports): ?><p class="muted">Koi report nahi hai.</p><?php endif; ?>
<?php foreach ($reports as $r): ?>
    <div class="card" style="max-width:100%;margin-bottom:16px;">
        <strong><?= h($r['vehicle_number']) ?></strong>
        <span class="pill pill-<?= h($r['status']) ?>"><?= h($r['status']) ?></span>
        <?php if ($r['matched_user_id']): ?><span class="pill pill-suspended">Registered vehicle match!</span><?php endif; ?>
        <span class="muted">— <?= h($r['created_at']) ?></span>
        <p><?= h($r['description'] ?? '') ?></p>
        <p><a href="/<?= h($r['photo_path']) ?>" target="_blank">View Evidence Photo</a> ·
           Reporter: <?= h($r['reporter_name'] ?: 'Anonymous') ?> (<?= h($r['reporter_contact'] ?: '-') ?>)</p>
        <?php if ($r['admin_notes']): ?><p class="muted">Notes: <?= h($r['admin_notes']) ?></p><?php endif; ?>
        <?php if (!empty($historyByReport[$r['id']])): ?>
            <details><summary>History (<?= count($historyByReport[$r['id']]) ?>)</summary>
            <ul>
            <?php foreach ($historyByReport[$r['id']] as $h): ?>
                <li><?= h($h['created_at']) ?> — <?= h($h['action']) ?><?= $h['notes'] ? ': ' . h($h['notes']) : '' ?></li>
            <?php endforeach; ?>
            </ul></details>
        <?php endif; ?>
        <form method="post" class="inline-form">
            <input type="hidden" name="report_id" value="<?= $r['id'] ?>">
            <select name="status">
                <?php foreach (['new', 'under_review', 'forwarded', 'verified', 'dismissed', 'closed'] as $st): ?>
                    <option value="<?= $st ?>" <?= $r['status'] === $st ? 'selected' : '' ?>><?= ucfirst(str_replace('_', ' ', $st)) ?></option>
                <?php endforeach; ?>
            </select>
            <input type="text" name="admin_notes" placeholder="Add a note" value="<?= h($r['admin_notes'] ?? '') ?>" style="width:220px;">
            <button type="submit">Update</button>
        </form>
    </div>
<?php endforeach; ?>
<?php adminBottom(); ?>
