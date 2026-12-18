<?php
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

$error = '';
$success = '';
$docsRequired = vehicleVerificationEnabled();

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
                'INSERT INTO vehicles (user_id, vehicle_number, car_name, category_seats, ac_type, permit_doc_path, rc_doc_path, dl_doc_path, vehicle_photo_path, status, reviewed_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ' . ($docsRequired ? 'NULL' : 'NOW()') . ')'
            );
            $stmt->execute([
                currentUserId(), $vehicleNumber, $carName, $category, $acType,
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
<head><meta charset="UTF-8"><title>Add Vehicle - GoByCab</title><link rel="stylesheet" href="/assets/css/style.css"></head>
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
            <option value="4">4-Seater</option>
            <option value="6">6-Seater</option>
            <option value="7">7-Seater</option>
            <option value="8">8-Seater</option>
        </select>

        <label>AC / Non-AC</label>
        <select name="ac_type" required>
            <option value="">-- select --</option>
            <option value="AC">AC</option>
            <option value="NON_AC">Non-AC</option>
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
