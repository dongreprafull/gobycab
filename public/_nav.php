<?php
// Shared nav bar. Assumes functions.php already loaded by the including page.
$user = currentUser();
?>
<nav class="nav">
    <a href="/public/index.php" class="brand">🚕 GoByCab</a>

    <div class="nav-links">
        <a href="/public/index.php">Find a Ride</a>
        <a href="/public/post_ride.php">Post a Ride</a>
        <a href="/public/my_bookings.php">My Rides</a>
        <a href="/public/report.php">Report a Vehicle</a>
        <?php if ($user): ?><a href="/public/profile.php">My Profile</a><?php endif; ?>
        <?php if ($user && !empty($user['is_admin'])): ?>
            <a href="/admin/index.php" class="nav-admin">Admin Panel</a>
        <?php endif; ?>
    </div>

    <div class="nav-auth">
        <?php if ($user): ?>
            <a href="/public/profile.php" class="nav-user">Hi, <?= h($user['name'] ?: ($user['mobile'] ?: ($user['email'] ?: 'there'))) ?></a>
            <a href="/public/logout.php" class="nav-btn nav-btn-ghost">Logout</a>
        <?php else: ?>
            <a href="/public/login.php" class="nav-btn nav-btn-login">
                <span class="nav-btn-icon">👤</span> Login
            </a>
        <?php endif; ?>
    </div>
</nav>
