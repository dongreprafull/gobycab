<?php
require_once __DIR__ . '/_guard.php';
require_once __DIR__ . '/_layout.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $bookingId = (int) ($_POST['booking_id'] ?? 0);
    $action = $_POST['action'] ?? '';
    if (in_array($action, ['accepted', 'rejected', 'cancelled', 'completed'], true)) {
        $reason = trim($_POST['reason'] ?? 'Updated by admin');
        $pdo->prepare('UPDATE bookings SET status = ?, cancel_reason = ? WHERE id = ?')
            ->execute([$action, in_array($action, ['rejected', 'cancelled'], true) ? $reason : null, $bookingId]);
        logAdminAction((int) $admin['id'], 'booking_status_' . $action, 'booking', $bookingId, $reason);
    }
    redirect('/admin/bookings.php?' . http_build_query(['q' => $_GET['q'] ?? '', 'status' => $_GET['status'] ?? '']));
}

$q = trim($_GET['q'] ?? '');
$status = $_GET['status'] ?? '';
$viewId = (int) ($_GET['view'] ?? 0);

$sql = "SELECT b.*, u.name AS passenger_name, u.mobile AS passenger_mobile,
        r.from_city, r.to_city, r.ride_date, r.departure_time
        FROM bookings b JOIN users u ON u.id = b.passenger_id JOIN rides r ON r.id = b.ride_id WHERE 1=1";
$params = [];
if ($q !== '') {
    $sql .= ' AND (u.mobile LIKE ? OR r.from_city LIKE ? OR r.to_city LIKE ?)';
    $params = ["%$q%", "%$q%", "%$q%"];
}
if ($status !== '') { $sql .= ' AND b.status = ?'; $params[] = $status; }
$sql .= ' ORDER BY b.created_at DESC LIMIT 300';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$bookings = $stmt->fetchAll();

$viewBooking = null; $viewPassengers = [];
if ($viewId) {
    $stmt = $pdo->prepare(
        "SELECT b.*, u.name, u.mobile, r.from_city, r.to_city, r.ride_date, r.departure_time, d.name AS driver_name, d.mobile AS driver_mobile
         FROM bookings b JOIN users u ON u.id = b.passenger_id JOIN rides r ON r.id = b.ride_id JOIN users d ON d.id = r.driver_id
         WHERE b.id = ?"
    );
    $stmt->execute([$viewId]);
    $viewBooking = $stmt->fetch();
}

adminTop('Booking Management', 'bookings');
?>
<form method="get" class="admin-filters">
    <input type="text" name="q" placeholder="Search passenger mobile or city" value="<?= h($q) ?>">
    <select name="status">
        <option value="">All statuses</option>
        <?php foreach (['pending', 'accepted', 'rejected', 'cancelled', 'completed'] as $st): ?>
            <option value="<?= $st ?>" <?= $status === $st ? 'selected' : '' ?>><?= ucfirst($st) ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit">Filter</button>
</form>

<?php if ($viewBooking): ?>
    <div class="card" style="max-width:100%;margin:0 0 20px;">
        <h3>Booking #<?= $viewBooking['id'] ?></h3>
        <p><?= h($viewBooking['from_city']) ?> → <?= h($viewBooking['to_city']) ?> on <?= h($viewBooking['ride_date']) ?> <?= h(substr($viewBooking['departure_time'], 0, 5)) ?></p>
        <p>Passenger: <?= h($viewBooking['name'] ?: '(no name)') ?> (<?= h($viewBooking['mobile']) ?>)</p>
        <p>Driver: <?= h($viewBooking['driver_name'] ?: '(no name)') ?> (<?= h($viewBooking['driver_mobile']) ?>)</p>
        <p>Seats: <?= $viewBooking['seats_booked'] ?> &middot; Fare: ₹<?= number_format($viewBooking['total_fare'], 2) ?></p>
        <p>Status: <span class="pill pill-<?= h($viewBooking['status']) ?>"><?= h($viewBooking['status']) ?></span></p>
        <a href="/admin/bookings.php">← Back to list</a>
    </div>
<?php endif; ?>

<table class="admin-table">
<thead><tr><th>Passenger</th><th>Route</th><th>Date</th><th>Seats</th><th>Fare</th><th>Status</th><th>Actions</th></tr></thead>
<tbody>
<?php foreach ($bookings as $b): ?>
    <tr>
        <td><?= h($b['passenger_name'] ?: '(no name)') ?><br><span class="muted"><?= h($b['passenger_mobile']) ?></span></td>
        <td><?= h($b['from_city']) ?> → <?= h($b['to_city']) ?></td>
        <td><?= h($b['ride_date']) ?> <?= h(substr($b['departure_time'], 0, 5)) ?></td>
        <td><?= $b['seats_booked'] ?></td>
        <td>₹<?= number_format($b['total_fare'], 2) ?></td>
        <td><span class="pill pill-<?= h($b['status']) ?>"><?= h($b['status']) ?></span></td>
        <td>
            <a href="/admin/bookings.php?view=<?= $b['id'] ?>">View</a>
            <?php if (!in_array($b['status'], ['cancelled', 'completed', 'rejected'], true)): ?>
                <form method="post" class="inline-form">
                    <input type="hidden" name="booking_id" value="<?= $b['id'] ?>">
                    <input type="text" name="reason" placeholder="Reason">
                    <select name="action">
                        <option value="accepted">Mark accepted</option>
                        <option value="completed">Mark completed</option>
                        <option value="cancelled">Cancel</option>
                        <option value="rejected">Reject</option>
                    </select>
                    <button type="submit">Apply</button>
                </form>
            <?php endif; ?>
        </td>
    </tr>
<?php endforeach; ?>
</tbody>
</table>
<?php adminBottom(); ?>
