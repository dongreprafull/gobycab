<?php
require_once __DIR__ . '/../../includes/api.php';

// multipart/form-data: vehicle_number, description, reporter_name, reporter_contact, photo
// Login not required -- mirrors public/report.php (open question in the workflow doc).

$vehicleNumber = strtoupper(trim($_POST['vehicle_number'] ?? ''));
$description = trim($_POST['description'] ?? '');
$reporterName = trim($_POST['reporter_name'] ?? '');
$reporterContact = trim($_POST['reporter_contact'] ?? '');

if ($vehicleNumber === '') jsonError('Please enter the vehicle number.');
if (empty($_FILES['photo']['tmp_name']) || $_FILES['photo']['error'] !== UPLOAD_ERR_OK) {
    jsonError('Please upload a photo of the vehicle.');
}

$ext = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
$fname = uniqid('report_', true) . '.' . preg_replace('/[^a-zA-Z0-9]/', '', $ext);
move_uploaded_file($_FILES['photo']['tmp_name'], __DIR__ . '/../../uploads/reports/' . $fname);
$photoPath = 'uploads/reports/' . $fname;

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
@mail($adminEmail, 'GoByCab misuse report', $body);

jsonOut(['ok' => true]);
