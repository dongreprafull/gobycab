<?php
require_once __DIR__ . '/_guard.php';
require_once __DIR__ . '/_layout.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rideId = (int) ($_POST['ride_id'] ?? 0);
    $action = $_POST['action'] ?? '';
    if ($action === 'suspend') {
        $pdo->prepare("UPDATE rides SET status = 'suspended' WHERE id = ?")->execute([$rideId]);
        logAdminAction((int) $admin['id'], 'suspend_trip', 'ride', $rideId);
    } elseif ($action === 'cancel') {
        $reason = trim($_POST['reason'] ?? 'Cancelled by admin');
        $pdo->prepare("UPDATE rides SET status = 'cancelled', cancel_reason = ? WHERE id = ?")->execute([$reason, $rideId]);
        logAdminAction((int) $admin['id'], 'cancel_trip', 'ride', $rideId, $reason);
    } elseif ($action === 'reactivate') {
        $pdo->prepare("UPDATE rides SET status = 'live' WHERE id = ?")->execute([$rideId]);
        logAdminAction((int) $admin['id'], 'reactivate_trip', 'ride', $rideId);
    } elseif ($action === 'edit') {
        $price = $_POST['price_per_seat'] ?? null;
        $via = trim($_POST['via_stops'] ?? '');
        $pdo->prepare('UPDATE rides SET price_per_seat = ?, via_stops = ? WHERE id = ?')
            ->execute([$price !== '' ? $price : 0, $via ?: null, $rideId]);
        logAdminAction((int) $admin['id'], 'edit_trip', 'ride', $rideId, "price=$price via=$via");
    }
    redirect('/admin/trips.php?' . http_build_query(['q' => $_GET['q'] ?? '', 'status' => $_GET['status'] ?? '']));
}

$q = trim($_GET['q'] ?? '');
$status = $_GET['status'] ?? '';
$viewRide = (int) ($_GET['view'] ?? 0);

$sql = "SELECT r.*, u.name AS driver_name, u.mobile AS driver_mobile, v.vehicle_number, v.car_name,
        (SELECT COUNT(*) FROM bookings b WHERE b.ride_id = r.id AND b.status NOT IN ('rejected','cancelled')) AS booking_count
        FROM rides r JOIN users u ON u.id = r.driver_id JOIN vehicles v ON v.id = r.vehicle_id WHERE 1=1";
$params = [];
if ($q !== '') {
    $sql .= ' AND (r.from_city LIKE ? OR r.to_city LIKE ? OR u.mobile LIKE ? OR v.vehicle_number LIKE ?)';
    $params = ["%$q%", "%$q%", "%$q%", "%$q%"];
}
if ($status !== '') { $sql .= ' AND r.status = ?'; $params[] = $status; }
$sql .= ' ORDER BY r.ride_date DESC, r.departure_time DESC LIMIT 300';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$trips = $stmt->fetchAll();

$bookingsForView = [];
if ($viewRide) {
    $stmt = $pdo->prepare(
        "SELECT b.*, u.name, u.mobile FROM bookings b JOIN users u ON u.id = b.passenger_id
         WHERE b.ride_id = ? ORDER BY b.created_at DESC"
    );
    $stmt->execute([$viewRide]);
    $bookingsForView = $stmt->fetchAll();
}

adminTop('Trip Management', 'trips');
?>
<form method="get" class="admin-filters">
    <input type="text" name="q" placeholder="Search city, driver mobile or vehicle number" value="<?= h($q) ?>">
    <select name="status">
        <option value="">All statuses</option>
        <?php foreach (['live', 'full', 'completed', 'cancelled', 'suspended'] as $st): ?>
            <option value="<?= $st ?>" <?= $status === $st ? 'selected' : '' ?>><?= ucfirst($st) ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit">Filter</button>
</form>

<?php if ($viewRide): ?>
    <div class="card" style="max-width:100%;margin:0 0 20px;">
        <h3>Bookings for Trip #<?= $viewRide ?></h3>
        <?php if (!$bookingsForView): ?><p class="muted">Koi booking nahi.</p><?php endif; ?>
        <table class="admin-table"><thead><tr><th>Passenger</th><th>Seats</th><th>Fare</th><th>Status</th></tr></thead><tbody>
        <?php foreach ($bookingsForView as $b): ?>
            <tr><td><?= h($b['name'] ?: '(no name)') ?> (<?= h($b['mobile']) ?>)</td>
                <td><?= $b['seats_booked'] ?></td><td>₹<?= number_format($b['total_fare'], 2) ?></td>
                <td><span class="pill pill-<?= h($b['status']) ?>"><?= h($b['status']) ?></span></td></tr>
        <?php endforeach; ?>
        </tbody></table>
        <a href="/admin/trips.php">← Back to list</a>
    </div>
<?php endif; ?>

<table class="admin-table">
<thead><tr><th>Route</th><th>Driver</th><th>Vehicle</th><th>Date/Time</th><th>Price/Seat</th><th>Bookings</th><th>Status</th><th>Actions</th></tr></thead>
<tbody>
<?php foreach ($trips as $t): ?>
    <tr>
        <td><?= h($t['from_city']) ?> → <?= h($t['to_city']) ?><?= $t['via_stops'] ? '<br><span class="muted">via ' . h($t['via_stops']) . '</span>' : '' ?></td>
        <td><?= h($t['driver_name'] ?: '(no name)') ?><br><span class="muted"><?= h($t['driver_mobile']) ?></span></td>
        <td><?= h($t['vehicle_number']) ?><?= $t['car_name'] ? '<br><span class="muted">' . h($t['car_name']) . '</span>' : '' ?></td>
        <td><?= h($t['ride_date']) ?> <?= h(substr($t['departure_time'], 0, 5)) ?></td>
        <td>
            <form method="post" class="inline-form">
                <input type="hidden" name="ride_id" value="<?= $t['id'] ?>">
                <input type="number" step="0.01" name="price_per_seat" value="<?= h($t['price_per_seat']) ?>" style="width:80px;">
                <input type="text" name="via_stops" value="<?= h($t['via_stops'] ?? '') ?>" placeholder="via stops" style="width:90px;">
                <button name="action" value="edit">Save</button>
            </form>
        </td>
        <td><a href="/admin/trips.php?view=<?= $t['id'] ?>"><?= (int) $t['booking_count'] ?></a></td>
        <td><span class="pill pill-<?= h($t['status']) ?>"><?= h($t['status']) ?></span></td>
        <td>
            <?php if ($t['status'] !== 'cancelled'): ?>
            <form method="post" class="inline-form">
                <input type="hidden" name="ride_id" value="<?= $t['id'] ?>">
                <input type="text" name="reason" placeholder="Cancel reason">
                <button name="action" value="cancel">Cancel</button>
            </form>
            <?php endif; ?>
            <?php if ($t['status'] === 'suspended'): ?>
                <form method="post" class="inline-form"><input type="hidden" name="ride_id" value="<?= $t['id'] ?>"><button name="action" value="reactivate">Reactivate</button></form>
            <?php elseif ($t['status'] === 'live' || $t['status'] === 'full'): ?>
                <form method="post" class="inline-form"><input type="hidden" name="ride_id" value="<?= $t['id'] ?>"><button name="action" value="suspend">Suspend</button></form>
            <?php endif; ?>
        </td>
    </tr>
<?php endforeach; ?>
</tbody>
</table>
<?php adminBottom(); ?>
