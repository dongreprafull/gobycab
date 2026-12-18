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

/**
 * Renders every stored field of a users row (minus password_hash, which is
 * never shown) as a definition list, plus an inline Edit form. Shared by
 * passengers.php and operators.php so both panels show the same complete
 * profile instead of only the handful of columns the list table has room for.
 */
function adminUserProfileBlock(array $u, string $backUrl): void {
    $loginMethod = $u['google_id'] ? 'Google' : ($u['facebook_id'] ? 'Facebook' : 'Mobile OTP');
    ?>
    <div class="card" style="max-width:100%;margin:0 0 20px;">
        <h4>Full Profile</h4>
        <table class="admin-table"><tbody>
            <tr><td><strong>ID</strong></td><td><?= (int) $u['id'] ?></td></tr>
            <tr><td><strong>Name</strong></td><td><?= h($u['name'] ?: '(no name)') ?></td></tr>
            <tr><td><strong>Mobile</strong></td><td><?= h($u['mobile'] ?: '—') ?></td></tr>
            <tr><td><strong>Email</strong></td><td><?= h($u['email'] ?: '—') ?></td></tr>
            <tr><td><strong>Login method</strong></td><td><?= h($loginMethod) ?></td></tr>
            <tr><td><strong>Can post rides</strong></td><td><?= $u['can_post_rides'] ? 'Yes' : 'No' ?></td></tr>
            <tr><td><strong>Account status</strong></td><td><?= $u['is_suspended'] ? '<span class="pill pill-suspended">Suspended</span>' : '<span class="pill pill-approved">Active</span>' ?></td></tr>
            <tr><td><strong>Joined</strong></td><td><?= h((string) $u['created_at']) ?></td></tr>
            <?php if (!empty($u['photo_path'])): ?>
                <tr><td><strong>Photo</strong></td><td><a href="/<?= h($u['photo_path']) ?>" target="_blank"><img src="/<?= h($u['photo_path']) ?>" alt="Photo" style="height:60px;border-radius:6px;"></a></td></tr>
            <?php endif; ?>
            <?php if (!empty($u['avatar_url'])): ?>
                <tr><td><strong>OAuth avatar</strong></td><td><img src="<?= h($u['avatar_url']) ?>" alt="Avatar" style="height:60px;border-radius:50%;"></td></tr>
            <?php endif; ?>
        </tbody></table>

        <h4 style="margin-top:18px;">Edit Profile</h4>
        <form method="post" style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end;">
            <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
            <input type="hidden" name="action" value="update_profile">
            <label>Name<br><input type="text" name="name" value="<?= h($u['name'] ?? '') ?>"></label>
            <label>Mobile<br><input type="text" name="mobile" value="<?= h($u['mobile'] ?? '') ?>"></label>
            <label>Email<br><input type="email" name="email" value="<?= h($u['email'] ?? '') ?>"></label>
            <label><input type="checkbox" name="can_post_rides" value="1" <?= $u['can_post_rides'] ? 'checked' : '' ?>> Can post rides</label>
            <button type="submit">Save Changes</button>
        </form>

        <form method="post" style="margin-top:12px;" onsubmit="return confirm('Permanently delete this account? This cannot be undone.');">
            <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
            <input type="hidden" name="action" value="delete_user">
            <button type="submit" class="btn-dark">Delete Account</button>
        </form>
        <a href="<?= h($backUrl) ?>">← Back to list</a>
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
