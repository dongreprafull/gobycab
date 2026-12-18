<?php
require_once __DIR__ . '/_guard.php';
require_once __DIR__ . '/_layout.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfVerify();
    $vehicleId = (int) ($_POST['vehicle_id'] ?? 0);
    $action = $_POST['action'] ?? '';
    if ($action === 'approve') {
        $pdo->beginTransaction();
        $pdo->prepare("UPDATE vehicles SET status = 'approved', reviewed_at = NOW() WHERE id = ?")->execute([$vehicleId]);
        $v = $pdo->prepare('SELECT user_id FROM vehicles WHERE id = ?');
        $v->execute([$vehicleId]);
        $userId = $v->fetchColumn();
        if ($userId) $pdo->prepare('UPDATE users SET can_post_rides = 1 WHERE id = ?')->execute([$userId]);
        $pdo->commit();
        logAdminAction((int) $admin['id'], 'approve_vehicle', 'vehicle', $vehicleId);
    } elseif ($action === 'reject') {
        $reason = trim($_POST['reason'] ?? 'Documents incomplete/unclear');
        $pdo->prepare("UPDATE vehicles SET status = 'rejected', rejection_reason = ?, reviewed_at = NOW() WHERE id = ?")
            ->execute([$reason, $vehicleId]);
        logAdminAction((int) $admin['id'], 'reject_vehicle', 'vehicle', $vehicleId, $reason);
    } elseif ($action === 'suspend') {
        $pdo->prepare("UPDATE vehicles SET status = 'suspended', reviewed_at = NOW() WHERE id = ?")->execute([$vehicleId]);
        logAdminAction((int) $admin['id'], 'suspend_vehicle', 'vehicle', $vehicleId);
    } elseif ($action === 'set_expiry') {
        $expiry = $_POST['permit_expiry'] ?? '';
        $pdo->prepare('UPDATE vehicles SET permit_expiry = ? WHERE id = ?')->execute([$expiry ?: null, $vehicleId]);
        logAdminAction((int) $admin['id'], 'set_permit_expiry', 'vehicle', $vehicleId, $expiry);
    }
    redirect('/admin/vehicles.php?' . http_build_query(['q' => $_GET['q'] ?? '', 'status' => $_GET['status'] ?? '']));
}

$q = trim($_GET['q'] ?? '');
$status = $_GET['status'] ?? '';

$sql = "SELECT v.*, u.name, u.mobile FROM vehicles v JOIN users u ON u.id = v.user_id WHERE 1=1";
$params = [];
if ($q !== '') { $sql .= ' AND v.vehicle_number LIKE ?'; $params[] = "%$q%"; }
if ($status !== '') { $sql .= ' AND v.status = ?'; $params[] = $status; }
$sql .= ' ORDER BY v.created_at DESC LIMIT 300';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$vehicles = $stmt->fetchAll();

adminTop('Vehicle Management', 'vehicles');
?>
<?php if (!vehicleVerificationEnabled()): ?>
    <div class="card notice">
        Document verification is currently <strong>OFF</strong> &mdash; new vehicles are auto-approved without uploaded documents.
        Turn it back on anytime from <a href="/admin/settings.php">Settings</a> once there's enough volume to justify manual review.
    </div>
<?php endif; ?>
<form method="get" class="admin-filters">
    <input type="text" name="q" placeholder="Search registration number" value="<?= h($q) ?>">
    <select name="status">
        <option value="">All statuses</option>
        <?php foreach (['pending', 'approved', 'rejected', 'suspended'] as $st): ?>
            <option value="<?= $st ?>" <?= $status === $st ? 'selected' : '' ?>><?= ucfirst($st) ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit">Filter</button>
</form>

<table class="admin-table">
<thead><tr><th>Vehicle</th><th>Owner</th><th>Category</th><th>Status</th><th>Permit Expiry</th><th>Docs</th><th>Actions</th></tr></thead>
<tbody>
<?php foreach ($vehicles as $v):
    $expiryWarn = '';
    if ($v['permit_expiry']) {
        $days = (strtotime($v['permit_expiry']) - strtotime(date('Y-m-d'))) / 86400;
        if ($days < 0) $expiryWarn = ' <span class="pill pill-suspended">Expired</span>';
        elseif ($days <= 30) $expiryWarn = ' <span class="pill pill-pending">Expiring soon</span>';
    }
?>
    <tr>
        <td><strong><?= h($v['vehicle_number']) ?></strong><?php if ($v['car_name']): ?> <span class="muted">(<?= h($v['car_name']) ?>)</span><?php endif; ?><br><span class="muted"><?= $v['category_seats'] ?>-Seater · <?= h($v['ac_type']) ?></span></td>
        <td><?= h($v['name'] ?: '(no name)') ?><br><span class="muted"><?= h($v['mobile']) ?></span></td>
        <td><?= $v['category_seats'] ?>-Seater</td>
        <td><span class="pill pill-<?= h($v['status']) ?>"><?= h($v['status']) ?></span>
            <?php if ($v['status'] === 'rejected' && $v['rejection_reason']): ?><br><span class="muted"><?= h($v['rejection_reason']) ?></span><?php endif; ?>
        </td>
        <td>
            <form method="post" class="inline-form">
                <?= csrfField() ?>
                <input type="hidden" name="vehicle_id" value="<?= $v['id'] ?>">
                <input type="date" name="permit_expiry" value="<?= h($v['permit_expiry'] ?? '') ?>">
                <button name="action" value="set_expiry">Save</button>
            </form>
            <?= $expiryWarn ?>
        </td>
        <td>
            <?php if ($v['permit_doc_path']): ?>
                <a href="/<?= h($v['permit_doc_path']) ?>" target="_blank">Permit</a> ·
                <a href="/<?= h($v['rc_doc_path']) ?>" target="_blank">RC</a> ·
                <a href="/<?= h($v['dl_doc_path']) ?>" target="_blank">DL</a> ·
                <a href="/<?= h($v['vehicle_photo_path']) ?>" target="_blank">Photo</a>
            <?php else: ?>
                <span class="muted">No documents (auto-approved)</span>
            <?php endif; ?>
        </td>
        <td>
            <form method="post" class="inline-form"><?= csrfField() ?><input type="hidden" name="vehicle_id" value="<?= $v['id'] ?>"><button name="action" value="approve">Approve</button></form>
            <form method="post" class="inline-form">
                <?= csrfField() ?>
                <input type="hidden" name="vehicle_id" value="<?= $v['id'] ?>">
                <input type="text" name="reason" placeholder="Reason">
                <button name="action" value="reject">Reject</button>
            </form>
            <form method="post" class="inline-form"><?= csrfField() ?><input type="hidden" name="vehicle_id" value="<?= $v['id'] ?>"><button name="action" value="suspend">Suspend</button></form>
        </td>
    </tr>
<?php endforeach; ?>
</tbody>
</table>
<?php adminBottom(); ?>
