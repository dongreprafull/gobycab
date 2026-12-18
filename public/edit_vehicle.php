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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfVerify();
    $vehicleNumber = strtoupper(trim($_POST['vehicle_number'] ?? ''));
    $carName = trim($_POST['car_name'] ?? '');
    $category = (int) ($_POST['category_seats'] ?? 0);
    $acType = $_POST['ac_type'] ?? '';

    if ($carName === '' || mb_strlen($carName) > 60) {
        $error = 'Please enter the car name (e.g. Maruti Suzuki Ertiga), max 60 characters.';
    } elseif (!in_array($category, [4, 6, 7, 8], true)) {
        $error = 'Valid car category chuno (4/6/7/8 seater).';
    } elseif (!in_array($acType, ['AC', 'NON_AC'], true)) {
        $error = 'AC ya Non-AC chuno.';
    } elseif ($vehicleNumber === '' || !preg_match('/^[A-Z0-9]{6,12}$/', $vehicleNumber)) {
        $error = 'Please enter a valid vehicle number (e.g. MH20AB1234).';
    } else {
        $dupStmt = $pdo->prepare('SELECT id FROM vehicles WHERE vehicle_number = ? AND id != ?');
        $dupStmt->execute([$vehicleNumber, $vehicleId]);
        if ($dupStmt->fetch()) {
            $error = 'This vehicle number is already registered.';
        } else {
            $pdo->prepare('UPDATE vehicles SET vehicle_number = ?, car_name = ?, category_seats = ?, ac_type = ? WHERE id = ?')
                ->execute([$vehicleNumber, $carName, $category, $acType, $vehicleId]);
            $vehicle['vehicle_number'] = $vehicleNumber;
            $vehicle['car_name'] = $carName;
            $vehicle['category_seats'] = $category;
            $vehicle['ac_type'] = $acType;
            $success = 'Vehicle updated.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><title>Edit Vehicle - GoByCab</title><link rel="stylesheet" href="/assets/css/style.css"></head>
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
            <?php foreach ([4, 6, 7, 8] as $cat): ?>
                <option value="<?= $cat ?>" <?= $vehicle['category_seats'] == $cat ? 'selected' : '' ?>><?= $cat ?>-Seater</option>
            <?php endforeach; ?>
        </select>

        <label>AC / Non-AC</label>
        <select name="ac_type" required>
            <option value="AC" <?= $vehicle['ac_type'] === 'AC' ? 'selected' : '' ?>>AC</option>
            <option value="NON_AC" <?= $vehicle['ac_type'] === 'NON_AC' ? 'selected' : '' ?>>Non-AC</option>
        </select>

        <button type="submit">Save Changes</button>
    </form>
    <p><a href="/public/profile.php">&larr; Back to My Profile</a></p>
</div>
</body>
</html>
