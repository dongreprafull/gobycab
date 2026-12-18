<?php
require_once __DIR__ . '/_guard.php';
require_once __DIR__ . '/_layout.php';

$tab = $_GET['tab'] ?? 'app';
$notice = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $do = $_POST['do'] ?? '';
    if ($do === 'save_app_settings') {
        $enabled = isset($_POST['per_seat_charge_enabled']) ? '1' : '0';
        $rate = (float) ($_POST['per_seat_charge_rate'] ?? 49);
        setSetting('per_seat_charge_enabled', $enabled);
        setSetting('per_seat_charge_rate', number_format($rate, 2, '.', ''));
        setSetting('app_name', trim($_POST['app_name'] ?? 'GoByCab'));
        setSetting('support_email', trim($_POST['support_email'] ?? ''));
        setSetting('support_phone', trim($_POST['support_phone'] ?? ''));
        setSetting('vehicle_verification_enabled', isset($_POST['vehicle_verification_enabled']) ? '1' : '0');
        $notice = 'App settings saved.'; $tab = 'app';
    } elseif ($do === 'save_notification_settings') {
        setSetting('notifications_email_enabled', isset($_POST['notifications_email_enabled']) ? '1' : '0');
        $notice = 'Notification settings saved.'; $tab = 'notifications';
    } elseif ($do === 'save_report_email') {
        setSetting('report_email', trim($_POST['report_email'] ?? ''));
        $notice = 'Report email saved.'; $tab = 'report_email';
    } elseif ($do === 'save_verification_requirements') {
        setSetting('verification_requirements', trim($_POST['verification_requirements'] ?? ''));
        $notice = 'Verification requirements saved.'; $tab = 'verification';
    } elseif ($do === 'add_category') {
        $pdo->prepare('INSERT INTO vehicle_categories (seats, label) VALUES (?, ?)')
            ->execute([(int) $_POST['seats'], trim($_POST['label'] ?? '')]);
        $tab = 'categories';
    } elseif ($do === 'edit_category') {
        $pdo->prepare('UPDATE vehicle_categories SET seats = ?, label = ? WHERE id = ?')
            ->execute([(int) $_POST['seats'], trim($_POST['label'] ?? ''), (int) $_POST['id']]);
        $notice = 'Category updated. Already-registered vehicles keep their seat count.';
        $tab = 'categories';
    } elseif ($do === 'toggle_category') {
        $pdo->prepare('UPDATE vehicle_categories SET active = 1 - active WHERE id = ?')->execute([(int) $_POST['id']]);
        $tab = 'categories';
    } elseif ($do === 'delete_category') {
        $inUse = $pdo->prepare('SELECT COUNT(*) AS c FROM vehicles WHERE category_seats = (SELECT seats FROM vehicle_categories WHERE id = ?)');
        $inUse->execute([(int) $_POST['id']]);
        if ((int) $inUse->fetch()['c'] > 0) {
            $notice = 'Some registered vehicles use this category -- disable it instead of deleting.';
        } else {
            $pdo->prepare('DELETE FROM vehicle_categories WHERE id = ?')->execute([(int) $_POST['id']]);
        }
        $tab = 'categories';
    } elseif ($do === 'add_city') {
        $pdo->prepare('INSERT IGNORE INTO cities (name) VALUES (?)')->execute([trim($_POST['name'] ?? '')]);
        $tab = 'cities';
    } elseif ($do === 'toggle_city') {
        $pdo->prepare('UPDATE cities SET active = 1 - active WHERE id = ?')->execute([(int) $_POST['id']]);
        $tab = 'cities';
    } elseif ($do === 'delete_city') {
        $pdo->prepare('DELETE FROM cities WHERE id = ?')->execute([(int) $_POST['id']]);
        $tab = 'cities';
    } elseif ($do === 'add_route') {
        $pdo->prepare('INSERT INTO routes (from_city, to_city) VALUES (?, ?)')
            ->execute([trim($_POST['from_city'] ?? ''), trim($_POST['to_city'] ?? '')]);
        $tab = 'routes';
    } elseif ($do === 'toggle_route') {
        $pdo->prepare('UPDATE routes SET active = 1 - active WHERE id = ?')->execute([(int) $_POST['id']]);
        $tab = 'routes';
    } elseif ($do === 'delete_route') {
        $pdo->prepare('DELETE FROM routes WHERE id = ?')->execute([(int) $_POST['id']]);
        $tab = 'routes';
    } elseif ($do === 'promote_admin') {
        $identifier = trim($_POST['identifier'] ?? '');
        $role = trim($_POST['admin_role'] ?? '');
        $stmt = $pdo->prepare('UPDATE users SET is_admin = 1, admin_role = ? WHERE mobile = ? OR email = ?');
        $stmt->execute([$role ?: null, $identifier, $identifier]);
        if ($stmt->rowCount()) {
            logAdminAction((int) $admin['id'], 'promote_admin', 'user', null, $identifier);
            $notice = "Admin role granted to $identifier. Ask them to set a password at /admin/set_password.php (setup key required) before they log in.";
        } else {
            $notice = "No registered user found with mobile/email $identifier.";
        }
        $tab = 'roles';
    } elseif ($do === 'demote_admin') {
        $userId = (int) $_POST['user_id'];
        if ($userId !== (int) $admin['id']) {
            $pdo->prepare('UPDATE users SET is_admin = 0, admin_role = NULL WHERE id = ?')->execute([$userId]);
            logAdminAction((int) $admin['id'], 'demote_admin', 'user', $userId);
        } else {
            $notice = 'You cannot demote yourself.';
        }
        $tab = 'roles';
    }
    if ($notice === '') redirect('/admin/settings.php?tab=' . $tab);
}

$categories = $pdo->query('SELECT * FROM vehicle_categories ORDER BY seats')->fetchAll();
$cities = $pdo->query('SELECT * FROM cities ORDER BY name')->fetchAll();
$routes = $pdo->query('SELECT * FROM routes ORDER BY from_city, to_city')->fetchAll();
$admins = $pdo->query("SELECT id, name, mobile, email, admin_role, is_suspended FROM users WHERE is_admin = 1 ORDER BY id")->fetchAll();

adminTop('Settings', 'settings');
?>
<?php if ($notice): ?><p class="success"><?= h($notice) ?></p><?php endif; ?>
<div class="tab-row">
    <a class="<?= $tab === 'app' ? 'active' : '' ?>" href="/admin/settings.php?tab=app">App Settings</a>
    <a class="<?= $tab === 'categories' ? 'active' : '' ?>" href="/admin/settings.php?tab=categories">Vehicle Categories</a>
    <a class="<?= $tab === 'cities' ? 'active' : '' ?>" href="/admin/settings.php?tab=cities">Cities</a>
    <a class="<?= $tab === 'routes' ? 'active' : '' ?>" href="/admin/settings.php?tab=routes">Routes</a>
    <a class="<?= $tab === 'verification' ? 'active' : '' ?>" href="/admin/settings.php?tab=verification">Verification Requirements</a>
    <a class="<?= $tab === 'notifications' ? 'active' : '' ?>" href="/admin/settings.php?tab=notifications">Notification Settings</a>
    <a class="<?= $tab === 'report_email' ? 'active' : '' ?>" href="/admin/settings.php?tab=report_email">Report Email</a>
    <a class="<?= $tab === 'roles' ? 'active' : '' ?>" href="/admin/settings.php?tab=roles">Admin Roles</a>
</div>

<?php if ($tab === 'app'): ?>
    <form method="post" style="max-width:480px;">
        <input type="hidden" name="do" value="save_app_settings">
        <label>App Name</label>
        <input type="text" name="app_name" value="<?= h(getSetting('app_name', 'GoByCab')) ?>">
        <label>Support Email</label>
        <input type="text" name="support_email" value="<?= h(getSetting('support_email', '')) ?>">
        <label>Support Phone</label>
        <input type="text" name="support_phone" value="<?= h(getSetting('support_phone', '')) ?>">
        <hr>
        <label><input type="checkbox" name="vehicle_verification_enabled" <?= vehicleVerificationEnabled() ? 'checked' : '' ?>> Require vehicle document upload + manual verification</label>
        <p class="muted" style="font-size:12px;">OFF (default for now): vehicles are auto-approved with no document upload, so new operators can start posting rides immediately. Turn this ON once there's enough volume to justify manual document checks again.</p>
        <hr>
        <label><input type="checkbox" name="per_seat_charge_enabled" <?= perSeatChargeEnabled() ? 'checked' : '' ?>> Per-Seat Charge Feature Active</label>
        <label>Rate per seat (&#8377;)</label>
        <input type="number" step="0.01" name="per_seat_charge_rate" value="<?= h((string) perSeatChargeRate()) ?>">
        <p class="muted" style="font-size:12px;">Jab ON hota hai: driver jab ride post karta hai to is rate se per-seat due add hota hai, ride complete hone par due payable ban jaata hai, aur clear hone tak agli ride post block rehti hai.</p>
        <button type="submit">Save</button>
    </form>

<?php elseif ($tab === 'categories'): ?>
    <p class="muted">Seen by drivers as "Car category" when they register or edit a vehicle. Adding, editing or disabling a category here reflects on the website and app immediately -- no deploy needed.
        <strong>Seats must match the actual seat count the Label says</strong> -- a vehicle's seat badge everywhere (profile, Post Ride, etc.) is just this Seats number, so e.g. a "7-Seater" label needs Seats = 7, not 6.</p>
    <?php $editingCat = null; foreach ($categories as $c) { if ((int) $c['id'] === (int) ($_GET['edit'] ?? 0)) { $editingCat = $c; break; } } ?>
    <form method="post" class="admin-filters" id="catForm">
        <input type="hidden" name="do" value="<?= $editingCat ? 'edit_category' : 'add_category' ?>">
        <?php if ($editingCat): ?><input type="hidden" name="id" value="<?= $editingCat['id'] ?>"><?php endif; ?>
        <input type="number" name="seats" id="catSeats" placeholder="Seats" required style="width:80px;" value="<?= $editingCat ? h((string) $editingCat['seats']) : '' ?>">
        <input type="text" name="label" id="catLabel" placeholder="Label (e.g. 7-Seater)" required style="width:160px;" value="<?= $editingCat ? h($editingCat['label']) : '' ?>">
        <button type="submit"><?= $editingCat ? 'Save Changes' : 'Add Category' ?></button>
        <?php if ($editingCat): ?><a href="/admin/settings.php?tab=categories">Cancel</a><?php endif; ?>
    </form>
    <script>
    // Keep Label in sync with Seats while it still looks auto-generated
    // ("7-Seater" / "7 Seater"), so the common case can't drift apart like
    // it did before -- a custom label the admin typed is left alone.
    (function () {
        var seats = document.getElementById('catSeats');
        var label = document.getElementById('catLabel');
        if (!seats || !label) return;
        function looksAuto(v) { return /^\d+[\s-]Seater$/.test(v.trim()); }
        seats.addEventListener('input', function () {
            if (label.value.trim() === '' || looksAuto(label.value)) {
                label.value = seats.value ? seats.value + '-Seater' : '';
            }
        });
    })();
    </script>
    <table class="admin-table"><thead><tr><th>Seats</th><th>Label</th><th>Status</th><th></th></tr></thead><tbody>
    <?php foreach ($categories as $c): ?>
        <tr><td><?= $c['seats'] ?></td><td><?= h($c['label']) ?></td>
            <td><?= $c['active'] ? '<span class="pill pill-approved">Active</span>' : '<span class="pill pill-suspended">Hidden</span>' ?></td>
            <td>
                <a href="/admin/settings.php?tab=categories&amp;edit=<?= $c['id'] ?>">Edit</a>
                <form method="post" class="inline-form"><input type="hidden" name="do" value="toggle_category"><input type="hidden" name="id" value="<?= $c['id'] ?>"><button type="submit"><?= $c['active'] ? 'Disable' : 'Enable' ?></button></form>
                <form method="post" class="inline-form" onsubmit="return confirm('Delete this category? Only possible if no vehicle uses it.');"><input type="hidden" name="do" value="delete_category"><input type="hidden" name="id" value="<?= $c['id'] ?>"><button type="submit">Delete</button></form>
            </td></tr>
    <?php endforeach; ?>
    </tbody></table>

<?php elseif ($tab === 'cities'): ?>
    <form method="post" class="admin-filters">
        <input type="hidden" name="do" value="add_city">
        <input type="text" name="name" placeholder="City name" required style="width:200px;">
        <button type="submit">Add City</button>
    </form>
    <table class="admin-table"><thead><tr><th>City</th><th>Status</th><th></th></tr></thead><tbody>
    <?php foreach ($cities as $c): ?>
        <tr><td><?= h($c['name']) ?></td>
            <td><?= $c['active'] ? '<span class="pill pill-approved">Active</span>' : '<span class="pill pill-suspended">Hidden</span>' ?></td>
            <td>
                <form method="post" class="inline-form"><input type="hidden" name="do" value="toggle_city"><input type="hidden" name="id" value="<?= $c['id'] ?>"><button type="submit"><?= $c['active'] ? 'Disable' : 'Enable' ?></button></form>
                <form method="post" class="inline-form"><input type="hidden" name="do" value="delete_city"><input type="hidden" name="id" value="<?= $c['id'] ?>"><button type="submit">Delete</button></form>
            </td></tr>
    <?php endforeach; ?>
    </tbody></table>

<?php elseif ($tab === 'routes'): ?>
    <form method="post" class="admin-filters">
        <input type="hidden" name="do" value="add_route">
        <input type="text" name="from_city" placeholder="From city" required style="width:160px;">
        <input type="text" name="to_city" placeholder="To city" required style="width:160px;">
        <button type="submit">Add Route</button>
    </form>
    <table class="admin-table"><thead><tr><th>Route</th><th>Status</th><th></th></tr></thead><tbody>
    <?php foreach ($routes as $r): ?>
        <tr><td><?= h($r['from_city']) ?> → <?= h($r['to_city']) ?></td>
            <td><?= $r['active'] ? '<span class="pill pill-approved">Active</span>' : '<span class="pill pill-suspended">Hidden</span>' ?></td>
            <td>
                <form method="post" class="inline-form"><input type="hidden" name="do" value="toggle_route"><input type="hidden" name="id" value="<?= $r['id'] ?>"><button type="submit"><?= $r['active'] ? 'Disable' : 'Enable' ?></button></form>
                <form method="post" class="inline-form"><input type="hidden" name="do" value="delete_route"><input type="hidden" name="id" value="<?= $r['id'] ?>"><button type="submit">Delete</button></form>
            </td></tr>
    <?php endforeach; ?>
    </tbody></table>

<?php elseif ($tab === 'verification'): ?>
    <form method="post" style="max-width:600px;">
        <input type="hidden" name="do" value="save_verification_requirements">
        <label>Verification Requirements (shown to operators before they add a vehicle)</label>
        <textarea name="verification_requirements" rows="8" style="width:100%;"><?= h(getSetting('verification_requirements', '')) ?></textarea>
        <button type="submit">Save</button>
    </form>

<?php elseif ($tab === 'notifications'): ?>
    <form method="post" style="max-width:480px;">
        <input type="hidden" name="do" value="save_notification_settings">
        <label><input type="checkbox" name="notifications_email_enabled" <?= getSetting('notifications_email_enabled', '1') === '1' ? 'checked' : '' ?>> Email notifications enabled</label>
        <button type="submit">Save</button>
    </form>

<?php elseif ($tab === 'report_email'): ?>
    <form method="post" style="max-width:480px;">
        <input type="hidden" name="do" value="save_report_email">
        <label>Email to notify on new misuse report</label>
        <input type="text" name="report_email" value="<?= h(getSetting('report_email', getSetting('support_email', ''))) ?>">
        <button type="submit">Save</button>
    </form>

<?php else: ?>
    <form method="post" class="admin-filters">
        <input type="hidden" name="do" value="promote_admin">
        <input type="text" name="identifier" placeholder="Mobile or email of existing user" required style="width:220px;">
        <input type="text" name="admin_role" placeholder="Role label (e.g. Support, Super Admin)" style="width:220px;">
        <button type="submit">Grant Admin</button>
    </form>
    <table class="admin-table"><thead><tr><th>Name</th><th>Mobile</th><th>Role</th><th>Status</th><th></th></tr></thead><tbody>
    <?php foreach ($admins as $a): ?>
        <tr>
            <td><?= h($a['name'] ?: '(no name)') ?></td><td><?= h($a['mobile'] ?: '-') ?></td>
            <td><?= h($a['admin_role'] ?: '-') ?></td>
            <td><?= $a['is_suspended'] ? '<span class="pill pill-suspended">Suspended</span>' : '<span class="pill pill-approved">Active</span>' ?></td>
            <td>
                <?php if ((int) $a['id'] !== (int) $admin['id']): ?>
                <form method="post" class="inline-form" onsubmit="return confirm('Remove admin access for this user?');">
                    <input type="hidden" name="do" value="demote_admin">
                    <input type="hidden" name="user_id" value="<?= $a['id'] ?>">
                    <button type="submit">Remove Admin Access</button>
                </form>
                <?php else: ?><span class="muted">(you)</span><?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody></table>
<?php endif; ?>
<?php adminBottom(); ?>
