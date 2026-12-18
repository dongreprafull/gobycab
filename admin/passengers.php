<?php
require_once __DIR__ . '/_guard.php';
require_once __DIR__ . '/_layout.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userId = (int) ($_POST['user_id'] ?? 0);
    $action = $_POST['action'] ?? '';
    if ($action === 'suspend') {
        $pdo->prepare('UPDATE users SET is_suspended = 1 WHERE id = ?')->execute([$userId]);
        logAdminAction((int) $admin['id'], 'suspend_user', 'user', $userId);
    } elseif ($action === 'restore') {
        $pdo->prepare('UPDATE users SET is_suspended = 0 WHERE id = ?')->execute([$userId]);
        logAdminAction((int) $admin['id'], 'restore_user', 'user', $userId);
    } elseif ($action === 'update_profile') {
        $name = trim($_POST['name'] ?? '');
        $mobile = trim($_POST['mobile'] ?? '') ?: null;
        $email = trim($_POST['email'] ?? '') ?: null;
        $canPost = isset($_POST['can_post_rides']) ? 1 : 0;
        $pdo->prepare('UPDATE users SET name = ?, mobile = ?, email = ?, can_post_rides = ? WHERE id = ?')
            ->execute([$name, $mobile, $email, $canPost, $userId]);
        logAdminAction((int) $admin['id'], 'edit_user_profile', 'user', $userId);
        redirect('/admin/passengers.php?view=' . $userId);
    } elseif ($action === 'delete_user') {
        $result = adminDeleteUser($pdo, $userId);
        logAdminAction((int) $admin['id'], 'delete_user', 'user', $userId, $result['ok'] ? null : $result['reason']);
        if (!$result['ok']) {
            $_SESSION['admin_flash_error'] = $result['reason'];
            redirect('/admin/passengers.php?view=' . $userId);
        }
    }
    redirect('/admin/passengers.php' . (isset($_GET['q']) ? '?q=' . urlencode($_GET['q']) : ''));
}

$q = trim($_GET['q'] ?? '');
$viewId = (int) ($_GET['view'] ?? 0);

$sql = "SELECT u.*,
        (SELECT COUNT(*) FROM bookings b WHERE b.passenger_id = u.id) AS booking_count,
        (SELECT COUNT(*) FROM vehicles v WHERE v.user_id = u.id) AS vehicle_count
        FROM users u WHERE u.is_admin = 0";
$params = [];
if ($q !== '') {
    $sql .= ' AND (u.name LIKE ? OR u.mobile LIKE ?)';
    $params = ["%$q%", "%$q%"];
}
$sql .= ' ORDER BY u.created_at DESC LIMIT 200';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();

$viewUser = null; $viewBookings = []; $viewComplaints = [];
if ($viewId) {
    $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
    $stmt->execute([$viewId]);
    $viewUser = $stmt->fetch();
    if ($viewUser) {
        $stmt = $pdo->prepare(
            "SELECT b.*, r.from_city, r.to_city, r.ride_date FROM bookings b JOIN rides r ON r.id = b.ride_id
             WHERE b.passenger_id = ? ORDER BY b.created_at DESC LIMIT 50"
        );
        $stmt->execute([$viewId]);
        $viewBookings = $stmt->fetchAll();
        $stmt = $pdo->prepare('SELECT * FROM support_tickets WHERE user_id = ? ORDER BY created_at DESC LIMIT 20');
        $stmt->execute([$viewId]);
        $viewComplaints = $stmt->fetchAll();
    }
}

adminTop('Passenger Management', 'passengers');
?>
<form method="get" class="admin-filters">
    <input type="text" name="q" placeholder="Search by name or mobile" value="<?= h($q) ?>">
    <button type="submit">Search</button>
</form>

<?php if (!empty($_SESSION['admin_flash_error'])): ?>
    <div class="card" style="max-width:100%;margin:0 0 16px;border-color:#c0392b;">
        <p style="color:#c0392b;margin:0;"><?= h($_SESSION['admin_flash_error']) ?></p>
    </div>
    <?php unset($_SESSION['admin_flash_error']); ?>
<?php endif; ?>

<?php if ($viewUser): ?>
    <?php adminUserProfileBlock($viewUser, '/admin/passengers.php'); ?>
    <div class="card" style="max-width:100%;margin:0 0 20px;">
        <h4>Bookings</h4>
        <?php if (!$viewBookings): ?><p class="muted">Koi booking nahi.</p><?php endif; ?>
        <table class="admin-table"><tbody>
        <?php foreach ($viewBookings as $b): ?>
            <tr><td><?= h($b['from_city']) ?> → <?= h($b['to_city']) ?></td><td><?= h($b['ride_date']) ?></td>
                <td><?= $b['seats_booked'] ?> seat(s)</td><td>₹<?= number_format($b['total_fare'], 2) ?></td>
                <td><span class="pill pill-<?= h($b['status']) ?>"><?= h($b['status']) ?></span></td></tr>
        <?php endforeach; ?>
        </tbody></table>

        <h4>Complaints / Support Tickets</h4>
        <?php if (!$viewComplaints): ?><p class="muted">Koi complaint/ticket nahi.</p><?php endif; ?>
        <table class="admin-table"><tbody>
        <?php foreach ($viewComplaints as $t): ?>
            <tr><td><?= h($t['subject']) ?></td><td><?= h($t['created_at']) ?></td>
                <td><span class="pill pill-<?= h($t['status']) ?>"><?= h($t['status']) ?></span></td>
                <td><a href="/admin/support.php?view=<?= $t['id'] ?>">Open</a></td></tr>
        <?php endforeach; ?>
        </tbody></table>
        <a href="/admin/passengers.php">← Back to list</a>
    </div>
<?php endif; ?>

<table class="admin-table">
<thead><tr><th>Name</th><th>Mobile</th><th>Bookings</th><th>Vehicles</th><th>Joined</th><th>Status</th><th>Actions</th></tr></thead>
<tbody>
<?php foreach ($users as $u): ?>
    <tr>
        <td><?= h($u['name'] ?: '(no name)') ?></td>
        <td><?= h($u['mobile'] ?: '—') ?></td>
        <td><?= (int) $u['booking_count'] ?></td>
        <td><?= (int) $u['vehicle_count'] ?></td>
        <td><?= h(substr((string) $u['created_at'], 0, 10)) ?></td>
        <td><?= $u['is_suspended'] ? '<span class="pill pill-suspended">Suspended</span>' : '<span class="pill pill-approved">Active</span>' ?></td>
        <td>
            <a href="/admin/passengers.php?view=<?= $u['id'] ?>">View / Edit</a> &middot;
            <form method="post" class="inline-form">
                <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                <?php if ($u['is_suspended']): ?>
                    <button name="action" value="restore">Restore</button>
                <?php else: ?>
                    <button name="action" value="suspend">Suspend</button>
                <?php endif; ?>
            </form>
            &middot;
            <form method="post" class="inline-form" onsubmit="return confirm('Permanently delete this account? This cannot be undone.');">
                <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                <button name="action" value="delete_user">Delete</button>
            </form>
        </td>
    </tr>
<?php endforeach; ?>
</tbody>
</table>
<?php adminBottom(); ?>
