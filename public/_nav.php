<?php
// Shared nav bar. Assumes functions.php already loaded by the including page.
$user = currentUser();
?>
<nav class="nav">
    <a href="/public/index.php" class="brand">🚕 GoByCab</a>
    <a href="/public/index.php">Ride Dhundho</a>
    <a href="/public/post_ride.php">Ride Post Karo</a>
    <a href="/public/my_bookings.php">My Rides</a>
    <a href="/public/dues.php">Dues</a>
    <a href="/public/report.php">Report a Vehicle</a>
    <?php if ($user): ?>
        <?php if (!empty($user['is_admin'])): ?>
            <a href="/admin/index.php" style="color:#FFC107;font-weight:700;">Admin Panel</a>
        <?php endif; ?>
        <span class="nav-user">Hi, <?= h($user['name'] ?: $user['mobile']) ?></span>
        <a href="/public/logout.php">Logout</a>
    <?php else: ?>
        <a href="/public/login.php">Login</a>
    <?php endif; ?>
</nav>
