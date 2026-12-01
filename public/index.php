<?php
require_once __DIR__ . '/../includes/functions.php';

$fromCity = trim($_GET['from_city'] ?? '');
$toCity = trim($_GET['to_city'] ?? '');
$rideDate = $_GET['ride_date'] ?? '';
$acOnly = isset($_GET['ac_only']);

$sql = "SELECT r.*, v.vehicle_number, v.category_seats, v.ac_type, u.name AS driver_name,
               (SELECT COUNT(*) FROM ride_seats WHERE ride_id = r.id AND status = 'available') AS seats_left
        FROM rides r
        JOIN vehicles v ON v.id = r.vehicle_id
        JOIN users u ON u.id = r.driver_id
        WHERE r.status = 'live'";
$params = [];
if ($fromCity !== '') { $sql .= ' AND r.from_city LIKE ?'; $params[] = "%$fromCity%"; }
if ($toCity !== '') { $sql .= ' AND r.to_city LIKE ?'; $params[] = "%$toCity%"; }
if ($rideDate !== '') { $sql .= ' AND r.ride_date = ?'; $params[] = $rideDate; }
if ($acOnly) { $sql .= " AND v.ac_type = 'AC'"; }
$sql .= ' ORDER BY r.ride_date, r.departure_time';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rides = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><title>Find a Ride - GoByCab</title><link rel="stylesheet" href="/assets/css/style.css"></head>
<body>
<?php include __DIR__ . '/_nav.php'; ?>
<div class="hero">
    <h1>Book Seats in <span class="accent">Verified Tourist Cabs</span></h1>
    <p>Travel together, save more &mdash; no private cars, no booking fee for passengers.</p>
    <form method="get" class="search-form">
        <input type="text" name="from_city" placeholder="From" value="<?= h($fromCity) ?>">
        <input type="text" name="to_city" placeholder="To" value="<?= h($toCity) ?>">
        <input type="date" name="ride_date" value="<?= h($rideDate) ?>">
        <label style="color:#fff;margin:0;"><input type="checkbox" name="ac_only" <?= $acOnly ? 'checked' : '' ?> style="width:auto;"> AC only</label>
        <button type="submit">Search Cabs</button>
    </form>
</div>

<div class="ride-list">
<?php if (!$rides): ?>
    <p class="muted">Koi ride nahi mili. Baad mein try karo ya khud post karo.</p>
<?php endif; ?>
<?php foreach ($rides as $ride): ?>
    <a class="ride-card" href="/public/ride_details.php?id=<?= $ride['id'] ?>">
        <div class="ride-route"><?= h($ride['from_city']) ?> &rarr; <?= h($ride['to_city']) ?></div>
        <div class="ride-meta">
            <?= h($ride['ride_date']) ?> at <?= h(substr($ride['departure_time'], 0, 5)) ?>
            &middot; <?= $ride['category_seats'] ?>-Seater
            &middot; <span class="badge <?= $ride['ac_type'] === 'AC' ? 'badge-ac' : 'badge-nonac' ?>">
                <?= $ride['ac_type'] === 'AC' ? 'AC' : 'Non-AC' ?>
            </span>
            &middot; <?= $ride['seats_left'] ?> seats left
        </div>
        <div class="ride-price">&#8377;<?= number_format($ride['price_per_seat'], 2) ?> / seat</div>
        <div class="ride-driver">Driver: <?= h($ride['driver_name'] ?: 'GoByCab user') ?></div>
    </a>
<?php endforeach; ?>
</div>
</body>
</html>
