<?php
require_once __DIR__ . '/../../includes/api.php';

// multipart/form-data: vehicle_number, car_name, category_seats, ac_type,
// and (only while vehicleVerificationEnabled() is on) permit_doc, rc_doc,
// dl_doc, vehicle_photo.
$userId = requireApiAuth();

if (!rateLimitCheck('api_add_vehicle', clientIp(), 20, 600, 600)) {
    jsonError('Too many attempts, please wait a while and try again.', 429);
}

$vehicleNumber = strtoupper(trim($_POST['vehicle_number'] ?? ''));
$carName = trim($_POST['car_name'] ?? '');
$category = (int) ($_POST['category_seats'] ?? 0);
$acType = $_POST['ac_type'] ?? '';
$docsRequired = vehicleVerificationEnabled();

if ($carName === '' || mb_strlen($carName) > 60) {
    jsonError('Please enter the car name (e.g. Maruti Suzuki Ertiga), max 60 characters.');
}
if (!in_array($category, [4, 6, 7, 8], true)) jsonError('Valid car category chuno (4/6/7/8 seater).');
if (!in_array($acType, ['AC', 'NON_AC'], true)) jsonError('AC ya Non-AC chuno.');
if ($vehicleNumber === '' || !preg_match('/^[A-Z0-9]{6,12}$/', $vehicleNumber)) {
    jsonError('Please enter a valid vehicle number.');
}

$saved = ['permit_doc' => null, 'rc_doc' => null, 'dl_doc' => null, 'vehicle_photo' => null];

if ($docsRequired) {
    $uploadDir = __DIR__ . '/../../uploads/vehicles/';
    $required = ['permit_doc', 'rc_doc', 'dl_doc', 'vehicle_photo'];
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'application/pdf' => 'pdf'];
    foreach ($required as $field) {
        if (empty($_FILES[$field]['tmp_name']) || $_FILES[$field]['error'] !== UPLOAD_ERR_OK) {
            jsonError('Permit, RC, DL and vehicle photo are all required.');
        }
        $tmp = $_FILES[$field]['tmp_name'];
        $mime = function_exists('mime_content_type') ? mime_content_type($tmp) : null;
        if (!$mime || !isset($allowed[$mime])) jsonError('Documents must be JPG, PNG, or PDF.');
        $fname = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
        move_uploaded_file($tmp, $uploadDir . $fname);
        $saved[$field] = 'uploads/vehicles/' . $fname;
    }
}

$status = $docsRequired ? 'pending' : 'approved';
$stmt = $pdo->prepare(
    'INSERT INTO vehicles (user_id, vehicle_number, car_name, category_seats, ac_type, permit_doc_path, rc_doc_path, dl_doc_path, vehicle_photo_path, status, reviewed_at)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ' . ($docsRequired ? 'NULL' : 'NOW()') . ')'
);
$stmt->execute([
    $userId, $vehicleNumber, $carName, $category, $acType,
    $saved['permit_doc'], $saved['rc_doc'], $saved['dl_doc'], $saved['vehicle_photo'], $status,
]);

if (!$docsRequired) {
    $pdo->prepare('UPDATE users SET can_post_rides = 1 WHERE id = ?')->execute([$userId]);
}

jsonOut(['ok' => true, 'vehicle_id' => (int) $pdo->lastInsertId(), 'auto_approved' => !$docsRequired]);
