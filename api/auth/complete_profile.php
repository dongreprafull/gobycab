<?php
require_once __DIR__ . '/../../includes/api.php';

$userId = requireApiAuth();
$in = jsonInput();
$name = trim($in['name'] ?? '');
$mobile = trim($in['mobile'] ?? '');

if ($name === '') jsonError('Name is required.');
if (!preg_match('/^[6-9]\d{9}$/', $mobile)) {
    jsonError('Please enter a valid 10-digit mobile number.');
}

$dupe = $pdo->prepare('SELECT id FROM users WHERE mobile = ? AND id != ?');
$dupe->execute([$mobile, $userId]);
if ($dupe->fetch()) jsonError('This mobile number is already linked to another GoByCab account.');

$pdo->prepare('UPDATE users SET name = ?, mobile = ? WHERE id = ?')->execute([$name, $mobile, $userId]);
$stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
$stmt->execute([$userId]);
jsonOut(['ok' => true, 'user' => userPublic($stmt->fetch())]);
