<?php
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

$userId = currentUserId();
$vehicleId = (int) ($_GET['id'] ?? $_POST['vehicle_id'] ?? 0);

$stmt = $pdo->prepare('SELECT * FROM vehicles WHERE id = ? AND user_id = ?');
$stmt->execute([$vehicleId, $userId]);
$vehicle = $stmt->fetch();

if (!$vehicle) { http_response_code(404); die('Vehicle not found.'); }

$error = '';
$success = '';
$categories = activeVehicleCategories();
// Keep the vehicle's current category selectable even if admin has since
// disabled it -- otherwise editing an older vehicle could silently fail.
if (!in_array((int) $vehicle['category_seats'], array_column($categories, 'seats'), true)) {
    $categories[] = ['seats' => (int) $vehicle['category_seats'], 'label' => $vehicle['category_seats'] . '-Seater'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfVerify();
    $vehicleNumber = strtoupper(trim($_POST['vehicle_number'] ?? ''));
    $carName = trim($_POST['car_name'] ?? '');
    $category = (int) ($_POST['category_seats'] ?? 0);

    if ($carName === '' || mb_strlen($carName) > 60) {
        $error = 'Please enter the car name (e.g. Maruti Suzuki Ertiga), max 60 characters.';
    } elseif (!in_array($category, array_column($categories, 'seats'), true)) {
        $error = 'Valid car category chuno.';
    } elseif ($vehicleNumber === '' || !preg_match('/^[A-Z0-9]{6,12}$/', $vehicleNumber)) {
        $error = 'Please enter a valid vehicle number (e.g. MH20AB1234).';
    } else {
        $dupStmt = $pdo->prepare('SELECT id FROM vehicles WHERE vehicle_number = ? AND id != ?');
        $dupStmt->execute([$vehicleNumber, $vehicleId]);
        if ($dupStmt->fetch()) {
            $error = 'This vehicle number is already registered.';
        } else {
            $pdo->prepare('UPDATE vehicles SET vehicle_number = ?, car_name = ?, category_seats = ? WHERE id = ?')
                ->execute([$vehicleNumber, $carName, $category, $vehicleId]);
            $vehicle['vehicle_number'] = $vehicleNumber;
            $vehicle['car_name'] = $carName;
            $vehicle['category_seats'] = $category;
            $success = 'Vehicle updated.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><title>Edit Vehicle - GoByCab</title><link rel="stylesheet" href="/assets/css/style.css"><link rel="icon" href="/assets/images/favicon.ico"><link rel="icon" type="image/png" href="/assets/images/favicon-32.png"><link rel="apple-touch-icon" href="/assets/images/apple-touch-icon.png"></head>
<body>
<?php include __DIR__ . '/_nav.php'; ?>
<div class="card">
    <h1>Edit Vehicle</h1>
    <?php if ($error): ?><p class="error"><?= h($error) ?></p><?php endif; ?>
    <?php if ($success): ?><p class="success"><?= h($success) ?></p><?php endif; ?>

    <form method="post">
        <?= csrfField() ?>
        <input type="hidden" name="vehicle_id" value="<?= $vehicle['id'] ?>">

        <label>Vehicle number</label>
        <input type="text" name="vehicle_number" value="<?= h($vehicle['vehicle_number']) ?>" placeholder="MH20AB1234" required>

        <label>Car name</label>
        <input type="text" name="car_name" value="<?= h($vehicle['car_name'] ?: '') ?>" placeholder="e.g. Maruti Suzuki Ertiga" maxlength="60" required>

        <label>Car category</label>
        <select name="category_seats" required>
            <?php foreach ($categories as $c): ?>
                <option value="<?= $c['seats'] ?>" <?= $vehicle['category_seats'] == $c['seats'] ? 'selected' : '' ?>><?= h($c['label']) ?></option>
            <?php endforeach; ?>
        </select>

        <button type="submit">Save Changes</button>
    </form>
    <p><a href="/public/profile.php">&larr; Back to My Profile</a></p>
</div>
</body>
</html>
