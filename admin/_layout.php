<?php
// Shared admin panel chrome: sidebar with every module + top bar.
// Usage: adminTop('Page Title', 'nav-key'); ... content ...; adminBottom();

function adminNavItems(): array {
    return [
        'dashboard' => ['/admin/index.php', 'Dashboard'],
        'passengers' => ['/admin/passengers.php', 'Passengers'],
        'operators' => ['/admin/operators.php', 'Operators'],
        'vehicles' => ['/admin/vehicles.php', 'Vehicles'],
        'trips' => ['/admin/trips.php', 'Trips'],
        'bookings' => ['/admin/bookings.php', 'Bookings'],
        'reports' => ['/admin/reports.php', 'Misuse Reports'],
        'reviews' => ['/admin/reviews.php', 'Reviews'],
        'support' => ['/admin/support.php', 'Support'],
        'notifications' => ['/admin/notifications.php', 'Notifications'],
        'content' => ['/admin/content.php', 'Content'],
        'settings' => ['/admin/settings.php', 'Settings'],
    ];
}

function adminTop(string $title, string $active): void {
    global $admin;
    // Buffer the page body so adminBottom() can auto-inject a CSRF hidden
    // field into every <form> on the page -- one place to secure every
    // admin form, instead of editing each one by hand. _guard.php (loaded
    // by every admin page before this) verifies that token on any POST.
    ob_start();
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?= h($title) ?> - GoByCab Admin</title>
    <link rel="stylesheet" href="/assets/css/style.css"><link rel="icon" href="/assets/images/favicon.ico"><link rel="icon" type="image/png" href="/assets/images/favicon-32.png"><link rel="apple-touch-icon" href="/assets/images/apple-touch-icon.png">
</head>
<body>
<div class="admin-wrap">
    <aside class="admin-sidebar">
        <a href="/admin/index.php" class="brand">🚕 GoByCab Admin</a>
        <?php foreach (adminNavItems() as $key => [$url, $label]): ?>
            <a class="nav-link <?= $key === $active ? 'active' : '' ?>" href="<?= h($url) ?>"><?= h($label) ?></a>
        <?php endforeach; ?>
        <div class="logout-link">
            <a class="nav-link" href="/admin/logout.php">Logout</a>
        </div>
    </aside>
    <main class="admin-main">
        <div class="admin-topbar">
            <h1 style="margin:0;font-size:20px;"><?= h($title) ?></h1>
            <div class="who">Logged in as <strong><?= h($admin['name'] ?: $admin['mobile']) ?></strong><?= !empty($admin['admin_role']) ? ' (' . h($admin['admin_role']) . ')' : '' ?></div>
        </div>
<?php
}

function adminBottom(): void {
    ?>
    </main>
</div>
</body>
</html>
<?php
    $html = ob_get_clean();
    $html = preg_replace('/(<form\b[^>]*>)/i', '$1' . csrfField(), $html);
    echo $html;
}
