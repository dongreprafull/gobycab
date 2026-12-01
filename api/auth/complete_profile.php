<?php
require_once __DIR__ . '/../../includes/api.php';

$userId = requireApiAuth();
$in = jsonInput();
$name = trim($in['name'] ?? '');
$email = trim($in['email'] ?? '');
if ($name === '') jsonError('Naam zaroori hai.');

$pdo->prepare('UPDATE users SET name = ?, email = ? WHERE id = ?')->execute([$name, $email ?: null, $userId]);
$stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
$stmt->execute([$userId]);
jsonOut(['ok' => true, 'user' => userPublic($stmt->fetch())]);
