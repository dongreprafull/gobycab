<?php
// TEMPORARY one-time script — promotes user id=3 (confirmed by the user as
// their own account, mobile ending in 14) to admin. Removed right after use.
require_once __DIR__ . '/../includes/functions.php';
header('Content-Type: text/plain');

$pdo->prepare('UPDATE users SET is_admin = 1 WHERE id = 3')->execute();
$stmt = $pdo->prepare('SELECT id, name, mobile, is_admin FROM users WHERE id = 3');
$stmt->execute();
$u = $stmt->fetch();
echo $u ? "Promoted: id={$u['id']} name={$u['name']} is_admin={$u['is_admin']}\n" : "User not found\n";
