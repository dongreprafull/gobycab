<?php
require_once __DIR__ . '/../../includes/api.php';

// multipart/form-data: vehicle_number, category_seats, ac_type, permit_doc, rc_doc, dl_doc, vehicle_photo
$userId = requireApiAuth();

$vehicleNumber = strtoupper(trim($_POST['vehicle_number'] ?? ''));
$category = (int) ($_POST['category_seats'] ?? 0);
$acType = $_POST['ac_type'] ?? '';

if (!in_array($category, [4, 6, 7, 8], true)) jsonError('Valid car category chuno (4/6/7/8 seater).');
if (!in_array($acType, ['AC', 'NON_AC'], true)) jsonError('AC ya Non-AC chuno.');
if ($vehicleNumber === '') jsonError('Gaadi number daalo.');

$uploadDir = __DIR__ . '/../../uploads/vehicles/';
$saved = [];
$required = ['permit_doc', 'rc_doc', 'dl_doc', 'vehicle_photo'];
foreach ($required as $field) {
    if (empty($_FILES[$field]['tmp_name']) || $_FILES[$field]['error'] !== UPLOAD_ERR_OK) {
        jsonError('Permit, RC, DL aur vehicle photo — sab upload karna mandatory hai.');
    }
    $ext = pathinfo($_FILES[$field]['name'], PATHINFO_EXTENSION);
    $fname = uniqid($field . '_', true) . '.' . preg_replace('/[^a-zA-Z0-9]/', '', $ext);
    move_uploaded_file($_FILES[$field]['tmp_name'], $uploadDir . $fname);
    $saved[$field] = 'uploads/vehicles/' . $fname;
}

$stmt = $pdo->prepare(
    'INSERT INTO vehicles (user_id, vehicle_number, category_seats, ac_type, permit_doc_path, rc_doc_path, dl_doc_path, vehicle_photo_path)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
);
$stmt->execute([
    $userId, $vehicleNumber, $category, $acType,
    $saved['permit_doc'], $saved['rc_doc'], $saved['dl_doc'], $saved['vehicle_photo'],
]);

jsonOut(['ok' => true, 'vehicle_id' => (int) $pdo->lastInsertId()]);
