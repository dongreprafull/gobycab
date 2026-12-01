<?php
require_once __DIR__ . '/../../includes/api.php';

$in = jsonInput();
$mobile = trim($in['mobile'] ?? '');
$otp = trim($in['otp'] ?? '');

$stmt = $pdo->prepare(
    "SELECT * FROM otp_requests WHERE mobile = ? AND otp_code = ? AND verified = 0
     AND expires_at >= NOW() ORDER BY id DESC LIMIT 1"
);
$stmt->execute([$mobile, $otp]);
$row = $stmt->fetch();
if (!$row) jsonError('OTP galat ya expire ho gaya.');

$pdo->prepare('UPDATE otp_requests SET verified = 1 WHERE id = ?')->execute([$row['id']]);

$stmt = $pdo->prepare('SELECT * FROM users WHERE mobile = ?');
$stmt->execute([$mobile]);
$user = $stmt->fetch();

if (!$user) {
    $pdo->prepare("INSERT INTO users (name, mobile, password_hash) VALUES ('', ?, '')")->execute([$mobile]);
    $userId = (int) $pdo->lastInsertId();
    $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
}

$token = issueApiToken((int) $user['id']);
jsonOut(['ok' => true, 'token' => $token, 'user' => userPublic($user)]);
