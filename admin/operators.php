<?php
require_once __DIR__ . '/_guard.php';
require_once __DIR__ . '/_layout.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userId = (int) ($_POST['user_id'] ?? 0);
    $action = $_POST['action'] ?? '';
    if (in_array($action, ['approve', 'reject', 'suspend'], true)) {
        $statusMap = ['approve' => 'approved', 'reject' => 'rejected', 'suspend' => 'suspended'];
        $pdo->prepare("UPDATE vehicles SET status = ?, reviewed_at = NOW() WHERE user_id = ? AND status != 'rejected'")
            ->execute([$statusMap[$action], $userId]);
        if ($action === 'approve') {
            $pdo->prepare('UPDATE users SET can_post_rides = 1 WHERE id = ?')->execute([$userId]);
        }
        logAdminAction((int) $admin['id'], "operator_$action", 'operator', $userId);
    } elseif ($action === 'suspend_account') {
        $pdo->prepare('UPDATE users SET is_suspended = 1 WHERE id = ?')->execute([$userId]);
        logAdminAction((int) $admin['id'], 'suspend_operator_account', 'operator', $userId);
    } elseif ($action === 'restore_account') {
        $pdo->prepare('UPDATE users SET is_suspended = 0 WHERE id = ?')->execute([$userId]);
        logAdminAction((int) $admin['id'], 'restore_operator_account', 'operator', $userId);
    } elseif ($action === 'update_profile') {
        $name = trim($_POST['name'] ?? '');
        $mobile = trim($_POST['mobile'] ?? '') ?: null;
        $email = trim($_POST['email'] ?? '') ?: null;
        $canPost = isset($_POST['can_post_rides']) ? 1 : 0;
        $pdo->prepare('UPDATE users SET name = ?, mobile = ?, email = ?, can_post_rides = ? WHERE id = ?')
            ->execute([$name, $mobile, $email, $canPost, $userId]);
        logAdminAction((int) $admin['id'], 'edit_operator_profile', 'operator', $userId);
        redirect('/admin/operators.php?view=' . $userId);
    } elseif ($action === 'delete_user') {
        $result = adminDeleteUser($pdo, $userId);
        logAdminAction((int) $admin['id'], 'delete_operator', 'operator', $userId, $result['ok'] ? null : $result['reason']);
        if (!$result['ok']) {
            $_SESSION['admin_flash_error'] = $result['reason'];
            redirect('/admin/operators.php?view=' . $userId);
        }
    }
    redirect('/admin/operators.php' . ($_GET['view'] ?? false ? '?view=' . (int) $_GET['view'] : ''));
}

$q = trim($_GET['q'] ?? '');
$viewId = (int) ($_GET['view'] ?? 0);

$sql = "SELECT u.id, u.name, u.mobile, u.is_suspended,
        COUNT(v.id) AS vehicle_count,
        SUM(v.status = 'approved') AS approved_count,
        SUM(v.status = 'pending') AS pending_count,
        SUM(v.status = 'rejected') AS rejected_count,
        SUM(v.status = 'suspended') AS suspended_count
        FROM users u JOIN vehicles v ON v.user_id = u.id";
$params = [];
if ($q !== '') {
    $sql .= ' WHERE u.name LIKE ? OR u.mobile LIKE ? OR v.vehicle_number LIKE ?';
    $params = ["%$q%", "%$q%", "%$q%"];
}
$sql .= ' GROUP BY u.id ORDER BY u.created_at DESC LIMIT 200';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$operators = $stmt->fetchAll();

$viewOp = null; $viewVehicles = []; $viewHistory = [];
if ($viewId) {
    $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
    $stmt->execute([$viewId]);
    $viewOp = $stmt->fetch();
    if ($viewOp) {
        $stmt = $pdo->prepare('SELECT * FROM vehicles WHERE user_id = ? ORDER BY created_at DESC');
        $stmt->execute([$viewId]);
        $viewVehicles = $stmt->fetchAll();
        $vehicleIds = array_column($viewVehicles, 'id');
        if ($vehicleIds) {
            $ph = implode(',', array_fill(0, count($vehicleIds), '?'));
            $stmt = $pdo->prepare(
                "SELECT * FROM admin_action_log WHERE (target_type = 'vehicle' AND target_id IN ($ph)) OR (target_type = 'operator' AND target_id = ?)
                 ORDER BY created_at DESC LIMIT 50"
            );
            $stmt->execute([...$vehicleIds, $viewId]);
            $viewHistory = $stmt->fetchAll();
        }
    }
}

adminTop('Operator Management', 'operators');
?>
<form method="get" class="admin-filters">
    <input type="text" name="q" placeholder="Search by name, mobile or vehicle number" value="<?= h($q) ?>">
    <button type="submit">Search</button>
</form>

<?php if (!empty($_SESSION['admin_flash_error'])): ?>
    <div class="card" style="max-width:100%;margin:0 0 16px;border-color:#c0392b;">
        <p style="color:#c0392b;margin:0;"><?= h($_SESSION['admin_flash_error']) ?></p>
    </div>
    <?php unset($_SESSION['admin_flash_error']); ?>
<?php endif; ?>

<?php if ($viewOp): ?>
    <?php adminUserProfileBlock($viewOp, '/admin/operators.php'); ?>
    <div class="card" style="max-width:100%;margin:0 0 20px;">
        <h4>Vehicles</h4>
        <table class="admin-table"><thead><tr><th>Number</th><th>Car name</th><th>Category</th><th>Status</th><th>Docs</th></tr></thead><tbody>
        <?php foreach ($viewVehicles as $v): ?>
            <tr>
                <td><?= h($v['vehicle_number']) ?></td>
                <td><?= h($v['car_name'] ?: '—') ?></td>
                <td><?= $v['category_seats'] ?>-Seater</td>
                <td><span class="pill pill-<?= h($v['status']) ?>"><?= h($v['status']) ?></span></td>
                <td>
                    <a href="/<?= h($v['permit_doc_path']) ?>" target="_blank">Permit</a> ·
                    <a href="/<?= h($v['rc_doc_path']) ?>" target="_blank">RC</a> ·
                    <a href="/<?= h($v['dl_doc_path']) ?>" target="_blank">DL</a> ·
                    <a href="/<?= h($v['vehicle_photo_path']) ?>" target="_blank">Photo</a>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody></table>

        <h4>Verification History</h4>
        <?php if (!$viewHistory): ?><p class="muted">Koi history nahi.</p><?php endif; ?>
        <table class="admin-table"><tbody>
        <?php foreach ($viewHistory as $h2): ?>
            <tr><td><?= h($h2['created_at']) ?></td><td><?= h($h2['action']) ?></td><td><?= h($h2['notes'] ?? '') ?></td></tr>
        <?php endforeach; ?>
        </tbody></table>

        <div style="margin-top:14px;display:flex;gap:10px;flex-wrap:wrap;">
            <form method="post"><input type="hidden" name="user_id" value="<?= $viewOp['id'] ?>"><button name="action" value="approve">Approve All Vehicles</button></form>
            <form method="post"><input type="hidden" name="user_id" value="<?= $viewOp['id'] ?>"><button name="action" value="reject">Reject All Pending</button></form>
            <form method="post"><input type="hidden" name="user_id" value="<?= $viewOp['id'] ?>"><button name="action" value="suspend">Suspend All Vehicles</button></form>
            <?php if ($viewOp['is_suspended']): ?>
                <form method="post"><input type="hidden" name="user_id" value="<?= $viewOp['id'] ?>"><button name="action" value="restore_account" class="btn-dark">Restore Account</button></form>
            <?php else: ?>
                <form method="post"><input type="hidden" name="user_id" value="<?= $viewOp['id'] ?>"><button name="action" value="suspend_account" class="btn-dark">Suspend Account</button></form>
            <?php endif; ?>
        </div>
        <a href="/admin/operators.php">← Back to list</a>
    </div>
<?php endif; ?>

<table class="admin-table">
<thead><tr><th>Name</th><th>Mobile</th><th>Vehicles</th><th>Approved</th><th>Pending</th><th>Suspended</th><th>Account</th><th>Actions</th></tr></thead>
<tbody>
<?php foreach ($operators as $o): ?>
    <tr>
        <td><?= h($o['name'] ?: '(no name)') ?></td>
        <td><?= h($o['mobile'] ?: '—') ?></td>
        <td><?= (int) $o['vehicle_count'] ?></td>
        <td><?= (int) $o['approved_count'] ?></td>
        <td><?= (int) $o['pending_count'] ?></td>
        <td><?= (int) $o['suspended_count'] ?></td>
        <td><?= $o['is_suspended'] ? '<span class="pill pill-suspended">Suspended</span>' : '<span class="pill pill-approved">Active</span>' ?></td>
        <td>
            <a href="/admin/operators.php?view=<?= $o['id'] ?>">View / Edit</a> &middot;
            <form method="post" class="inline-form" onsubmit="return confirm('Permanently delete this account? This cannot be undone.');">
                <input type="hidden" name="user_id" value="<?= $o['id'] ?>">
                <button name="action" value="delete_user">Delete</button>
            </form>
        </td>
    </tr>
<?php endforeach; ?>
</tbody>
</table>
<?php adminBottom(); ?>
