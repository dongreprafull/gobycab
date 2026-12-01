<?php
require_once __DIR__ . '/_guard.php';
require_once __DIR__ . '/_layout.php';

$s = $pdo->query(
    "SELECT
        (SELECT COUNT(*) FROM users WHERE is_admin = 0) AS total_passengers,
        (SELECT COUNT(DISTINCT user_id) FROM vehicles) AS total_operators,
        (SELECT COUNT(DISTINCT user_id) FROM vehicles WHERE status = 'approved') AS approved_operators,
        (SELECT COUNT(DISTINCT v1.user_id) FROM vehicles v1
            WHERE v1.status = 'pending'
            AND v1.user_id NOT IN (SELECT user_id FROM vehicles WHERE status = 'approved')) AS pending_operators,
        (SELECT COUNT(*) FROM vehicles) AS total_vehicles,
        (SELECT COUNT(*) FROM vehicles WHERE status = 'approved') AS approved_vehicles,
        (SELECT COUNT(*) FROM vehicles WHERE status = 'pending') AS pending_vehicles,
        (SELECT COUNT(*) FROM vehicles WHERE status = 'suspended') AS suspended_vehicles,
        (SELECT COUNT(*) FROM rides WHERE status = 'live' AND ride_date = CURDATE()) AS active_trips,
        (SELECT COUNT(*) FROM rides WHERE status = 'live' AND ride_date > CURDATE()) AS upcoming_trips,
        (SELECT COUNT(*) FROM bookings) AS total_bookings,
        (SELECT COUNT(*) FROM bookings WHERE status = 'pending') AS pending_bookings,
        (SELECT COUNT(*) FROM rides WHERE status = 'completed') AS completed_trips,
        (SELECT COUNT(*) FROM rides WHERE status = 'cancelled') AS cancelled_trips,
        (SELECT COUNT(*) FROM misuse_reports) AS reports_received,
        (SELECT COUNT(*) FROM misuse_reports WHERE status IN ('new','under_review')) AS reports_pending,
        (SELECT COUNT(*) FROM misuse_reports WHERE status = 'verified') AS reports_verified,
        (SELECT COUNT(*) FROM support_tickets WHERE status IN ('open','in_progress')) AS support_requests
    "
)->fetch();

adminTop('Dashboard', 'dashboard');
?>
<div class="stat-section-title">Users</div>
<div class="stat-grid">
    <div class="stat-tile"><div class="num"><?= (int) $s['total_passengers'] ?></div><div class="lbl">Total Passengers</div></div>
    <div class="stat-tile"><div class="num"><?= (int) $s['total_operators'] ?></div><div class="lbl">Total Operators</div></div>
    <div class="stat-tile"><div class="num"><?= (int) $s['approved_operators'] ?></div><div class="lbl">Approved Operators</div></div>
    <div class="stat-tile"><div class="num warn"><?= (int) $s['pending_operators'] ?></div><div class="lbl">Pending Operators</div></div>
</div>

<div class="stat-section-title">Vehicles</div>
<div class="stat-grid">
    <div class="stat-tile"><div class="num"><?= (int) $s['total_vehicles'] ?></div><div class="lbl">Total Vehicles</div></div>
    <div class="stat-tile"><div class="num"><?= (int) $s['approved_vehicles'] ?></div><div class="lbl">Approved Vehicles</div></div>
    <div class="stat-tile"><div class="num warn"><?= (int) $s['pending_vehicles'] ?></div><div class="lbl">Pending Verification</div></div>
    <div class="stat-tile"><div class="num danger"><?= (int) $s['suspended_vehicles'] ?></div><div class="lbl">Suspended Vehicles</div></div>
</div>

<div class="stat-section-title">Trips &amp; Bookings</div>
<div class="stat-grid">
    <div class="stat-tile"><div class="num"><?= (int) $s['active_trips'] ?></div><div class="lbl">Active Trips (today)</div></div>
    <div class="stat-tile"><div class="num"><?= (int) $s['upcoming_trips'] ?></div><div class="lbl">Upcoming Trips</div></div>
    <div class="stat-tile"><div class="num"><?= (int) $s['total_bookings'] ?></div><div class="lbl">Total Bookings</div></div>
    <div class="stat-tile"><div class="num warn"><?= (int) $s['pending_bookings'] ?></div><div class="lbl">Pending Bookings</div></div>
    <div class="stat-tile"><div class="num"><?= (int) $s['completed_trips'] ?></div><div class="lbl">Completed Trips</div></div>
    <div class="stat-tile"><div class="num danger"><?= (int) $s['cancelled_trips'] ?></div><div class="lbl">Cancelled Trips</div></div>
</div>

<div class="stat-section-title">Reports &amp; Support</div>
<div class="stat-grid">
    <div class="stat-tile"><div class="num"><?= (int) $s['reports_received'] ?></div><div class="lbl">Reports Received</div></div>
    <div class="stat-tile"><div class="num warn"><?= (int) $s['reports_pending'] ?></div><div class="lbl">Reports Pending Review</div></div>
    <div class="stat-tile"><div class="num"><?= (int) $s['reports_verified'] ?></div><div class="lbl">Verified Reports</div></div>
    <div class="stat-tile"><div class="num warn"><?= (int) $s['support_requests'] ?></div><div class="lbl">Support Requests</div></div>
</div>
<?php adminBottom(); ?>
