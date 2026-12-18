<?php
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

$error = '';
$success = '';
$docsRequired = vehicleVerificationEnabled();
$categories = activeVehicleCategories();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfVerify();
    $vehicleNumber = strtoupper(trim($_POST['vehicle_number'] ?? ''));
    $carName = trim($_POST['car_name'] ?? '');
    $category = (int) ($_POST['category_seats'] ?? 0);

    if ($carName === '' || mb_strlen($carName) > 60) {
        $error = 'Please enter the car name (e.g. Maruti Suzuki Ertiga), max 60 characters.';
    } elseif (!in_array($category, activeVehicleCategorySeats(), true)) {
        $error = 'Valid car category chuno.';
    } elseif ($vehicleNumber === '' || !preg_match('/^[A-Z0-9]{6,12}$/', $vehicleNumber)) {
        $error = 'Please enter a valid vehicle number (e.g. MH20AB1234).';
    } else {
        $saved = ['permit_doc' => null, 'rc_doc' => null, 'dl_doc' => null, 'vehicle_photo' => null];
        $ok = true;

        if ($docsRequired) {
            $uploadDir = __DIR__ . '/../uploads/vehicles/';
            $required = ['permit_doc', 'rc_doc', 'dl_doc', 'vehicle_photo'];
            foreach ($required as $field) {
                if (empty($_FILES[$field]['tmp_name']) || $_FILES[$field]['error'] !== UPLOAD_ERR_OK) {
                    $ok = false;
                    break;
                }
                $tmp = $_FILES[$field]['tmp_name'];
                $mime = function_exists('mime_content_type') ? mime_content_type($tmp) : null;
                $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'application/pdf' => 'pdf'];
                if (!$mime || !isset($allowed[$mime])) { $ok = false; break; }
                $fname = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
                move_uploaded_file($tmp, $uploadDir . $fname);
                $saved[$field] = 'uploads/vehicles/' . $fname;
            }
            if (!$ok) $error = 'Permit, RC, DL and vehicle photo are all required (valid JPG/PNG/PDF).';
        }

        if ($error === '') {
            $status = $docsRequired ? 'pending' : 'approved';
            $stmt = $pdo->prepare(
                'INSERT INTO vehicles (user_id, vehicle_number, car_name, category_seats, permit_doc_path, rc_doc_path, dl_doc_path, vehicle_photo_path, status, reviewed_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ' . ($docsRequired ? 'NULL' : 'NOW()') . ')'
            );
            $stmt->execute([
                currentUserId(), $vehicleNumber, $carName, $category,
                $saved['permit_doc'], $saved['rc_doc'], $saved['dl_doc'], $saved['vehicle_photo'], $status,
            ]);

            if (!$docsRequired) {
                $pdo->prepare('UPDATE users SET can_post_rides = 1 WHERE id = ?')->execute([currentUserId()]);
                $success = 'Vehicle added! You can post a ride right away.';
            } else {
                $success = 'Vehicle submitted. "Post a Ride" will unlock once the admin verifies it.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><title>Add Vehicle - GoByCab</title><link rel="stylesheet" href="/assets/css/style.css"><link rel="icon" href="/assets/images/favicon.ico"><link rel="icon" type="image/png" href="/assets/images/favicon-32.png"><link rel="apple-touch-icon" href="/assets/images/apple-touch-icon.png"></head>
<body>
<?php include __DIR__ . '/_nav.php'; ?>
<div class="card">
    <h1>Tourist Vehicle Register Karo</h1>
    <p class="muted">Private (non-tourist-permit) vehicle allowed nahi hai.
        <?= $docsRequired ? 'Approval ke baad hi aap ride post kar sakte hain.' : 'Register karte hi aap turant ride post kar sakte hain.' ?></p>
    <?php if ($error): ?><p class="error"><?= h($error) ?></p><?php endif; ?>
    <?php if ($success): ?><p class="success"><?= h($success) ?></p><?php endif; ?>
    <form method="post" <?= $docsRequired ? 'enctype="multipart/form-data"' : '' ?>>
        <?= csrfField() ?>
        <label>Vehicle number</label>
        <input type="text" name="vehicle_number" placeholder="MH20AB1234" required>

        <label>Car name</label>
        <input type="text" name="car_name" placeholder="e.g. Maruti Suzuki Ertiga" maxlength="60" required>

        <label>Car category</label>
        <select name="category_seats" required>
            <option value="">-- select --</option>
            <?php foreach ($categories as $c): ?>
                <option value="<?= $c['seats'] ?>"><?= h($c['label']) ?></option>
            <?php endforeach; ?>
        </select>

        <?php if ($docsRequired): ?>
            <label>Tourist Permit Certificate (RTO)</label>
            <input type="file" name="permit_doc" accept="image/jpeg,image/png,application/pdf" required>

            <label>RC (Registration Certificate)</label>
            <input type="file" name="rc_doc" accept="image/jpeg,image/png,application/pdf" required>

            <label>Driving License</label>
            <input type="file" name="dl_doc" accept="image/jpeg,image/png,application/pdf" required>

            <label>Vehicle Photo (number plate visible)</label>
            <input type="file" name="vehicle_photo" accept="image/jpeg,image/png" required>

            <button type="submit">Submit for Verification</button>
        <?php else: ?>
            <button type="submit">Add Vehicle</button>
        <?php endif; ?>
    </form>
</div>
</body>
</html>
