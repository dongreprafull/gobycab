<?php
require_once __DIR__ . '/../../includes/api.php';

$in = jsonInput();
$mobile = trim($in['mobile'] ?? '');
if (!preg_match('/^[6-9]\d{9}$/', $mobile)) {
    jsonError('Valid 10-digit mobile number dalo.');
}

$otp = (string) random_int(100000, 999999);
$stmt = $pdo->prepare(
    'INSERT INTO otp_requests (mobile, otp_code, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 10 MINUTE))'
);
$stmt->execute([$mobile, $otp]);

// TODO: integrate a real SMS gateway. Dev mode returns the OTP in the
// response so the app flow can be tested before a gateway is wired up.
jsonOut(['ok' => true, 'dev_otp' => $otp]);
