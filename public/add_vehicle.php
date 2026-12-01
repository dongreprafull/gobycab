<?php
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $vehicleNumber = strtoupper(trim($_POST['vehicle_number'] ?? ''));
    $category = (int) ($_POST['category_seats'] ?? 0);
    $acType = $_POST['ac_type'] ?? '';

    if (!in_array($category, [4, 6, 7, 8], true)) {
        $error = 'Valid car category chuno (4/6/7/8 seater).';
    } elseif (!in_array($acType, ['AC', 'NON_AC'], true)) {
        $error = 'AC ya Non-AC chuno.';
    } elseif ($vehicleNumber === '') {
        $error = 'Gaadi number daalo.';
    } else {
        $uploadDir = __DIR__ . '/../uploads/vehicles/';
        $saved = [];
        $required = ['permit_doc', 'rc_doc', 'dl_doc', 'vehicle_photo'];
        $ok = true;
        foreach ($required as $field) {
            if (empty($_FILES[$field]['tmp_name']) || $_FILES[$field]['error'] !== UPLOAD_ERR_OK) {
                $ok = false;
                break;
            }
            $ext = pathinfo($_FILES[$field]['name'], PATHINFO_EXTENSION);
            $fname = uniqid($field . '_', true) . '.' . preg_replace('/[^a-zA-Z0-9]/', '', $ext);
            move_uploaded_file($_FILES[$field]['tmp_name'], $uploadDir . $fname);
            $saved[$field] = 'uploads/vehicles/' . $fname;
        }

        if (!$ok) {
            $error = 'Permit, RC, DL aur vehicle photo — sab upload karna mandatory hai.';
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO vehicles (user_id, vehicle_number, category_seats, ac_type, permit_doc_path, rc_doc_path, dl_doc_path, vehicle_photo_path)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                currentUserId(), $vehicleNumber, $category, $acType,
                $saved['permit_doc'], $saved['rc_doc'], $saved['dl_doc'], $saved['vehicle_photo'],
            ]);
            $success = 'Vehicle submit ho gaya. Admin verify karne ke baad "Post a Ride" unlock ho jayega.';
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
    <p class="muted">Approval ke baad hi aap ride post kar sakte hain. Private (non-tourist-permit) vehicle allowed nahi hai.</p>
    <?php if ($error): ?><p class="error"><?= h($error) ?></p><?php endif; ?>
    <?php if ($success): ?><p class="success"><?= h($success) ?></p><?php endif; ?>
    <form method="post" enctype="multipart/form-data">
        <label>Vehicle number</label>
        <input type="text" name="vehicle_number" placeholder="MH20AB1234" required>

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

        <label>Tourist Permit Certificate (RTO)</label>
        <input type="file" name="permit_doc" required>

        <label>RC (Registration Certificate)</label>
        <input type="file" name="rc_doc" required>

        <label>Driving License</label>
        <input type="file" name="dl_doc" required>

        <label>Vehicle Photo (number plate visible)</label>
        <input type="file" name="vehicle_photo" required>

        <button type="submit">Submit for Verification</button>
    </form>
</div>
</body>
</html>
