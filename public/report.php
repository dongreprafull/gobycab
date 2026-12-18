<?php
require_once __DIR__ . '/../includes/functions.php';
// Deliberately NOT requireLogin() -- guest reporting is an open question in
// the workflow doc; allowing it without login for now since misuse reports
// benefit from being easy to file. Revisit once that's decided.

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfVerify();
    $vehicleNumber = strtoupper(trim($_POST['vehicle_number'] ?? ''));
    $description = trim($_POST['description'] ?? '');
    $reporterName = trim($_POST['reporter_name'] ?? '');
    $reporterContact = trim($_POST['reporter_contact'] ?? '');

    if (!rateLimitCheck('report_vehicle', clientIp(), 10, 3600, 1800)) {
        $error = 'Too many reports submitted from this connection, please try again later.';
    } elseif ($vehicleNumber === '') {
        $error = 'Please enter the vehicle number.';
    } elseif (empty($_FILES['photo']['tmp_name']) || $_FILES['photo']['error'] !== UPLOAD_ERR_OK) {
        $error = 'Please upload a photo of the vehicle.';
    } else {
        $mime = function_exists('mime_content_type') ? mime_content_type($_FILES['photo']['tmp_name']) : null;
        $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png'];
        if (!$mime || !isset($allowed[$mime])) {
            $error = 'Photo must be a JPG or PNG image.';
        } else {
            $fname = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
            move_uploaded_file($_FILES['photo']['tmp_name'], __DIR__ . '/../uploads/reports/' . $fname);
            $photoPath = 'uploads/reports/' . $fname;

            // If this number matches a registered vehicle, flag its owner for review.
            $match = $pdo->prepare('SELECT user_id FROM vehicles WHERE vehicle_number = ?');
            $match->execute([$vehicleNumber]);
            $matchedUser = $match->fetch();

            $stmt = $pdo->prepare(
                'INSERT INTO misuse_reports (vehicle_number, photo_path, description, reporter_name, reporter_contact, matched_user_id)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $vehicleNumber, $photoPath, $description ?: null, $reporterName ?: null, $reporterContact ?: null,
                $matchedUser ? $matchedUser['user_id'] : null,
            ]);

            $adminEmail = getSetting('admin_report_email', 'admin@gobycab.in');
            $body = "New misuse report on GoByCab\n\nVehicle: $vehicleNumber\nDescription: $description\n"
                  . "Reporter: $reporterName ($reporterContact)\nPhoto: $photoPath\n";
            // @ suppresses a warning if the server has no mail transport configured yet.
            @mail($adminEmail, 'GoByCab misuse report: ' . $vehicleNumber, $body);

            $success = 'Report submitted. Thank you, we will review it.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><title>Report a Vehicle - GoByCab</title><link rel="stylesheet" href="/assets/css/style.css"><link rel="icon" href="/assets/images/favicon.ico"><link rel="icon" type="image/png" href="/assets/images/favicon-32.png"><link rel="apple-touch-icon" href="/assets/images/apple-touch-icon.png"></head>
<body>
<?php include __DIR__ . '/_nav.php'; ?>
<div class="card">
    <h1>Private Car / Tourist Permit Misuse Report Karo</h1>
    <p class="muted">Agar koi tourist permit ke naam pe private car chala raha hai, yahan report karo &mdash; gaadi number + photo ke saath.</p>

    <?php if ($error): ?><p class="error"><?= h($error) ?></p><?php endif; ?>
    <?php if ($success): ?><p class="success"><?= h($success) ?></p><?php endif; ?>

    <form method="post" enctype="multipart/form-data">
        <?= csrfField() ?>
        <label>Vehicle/gaadi number</label>
        <input type="text" name="vehicle_number" required>
        <label>Photo (proof)</label>
        <input type="file" name="photo" accept="image/jpeg,image/png" required>
        <label>Description</label>
        <textarea name="description" rows="3"></textarea>
        <label>Your name (optional)</label>
        <input type="text" name="reporter_name">
        <label>Your mobile/email (optional)</label>
        <input type="text" name="reporter_contact">
        <button type="submit">Submit Report</button>
    </form>
</div>
</body>
</html>
