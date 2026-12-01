<?php
// TEMPORARY diagnostic — lists registered users so the admin account can be
// promoted. No auth gate (same pattern as the earlier _install.php /
// _status.php one-time scripts) — removed from the repo right after use.
require_once __DIR__ . '/../includes/functions.php';
header('Content-Type: text/plain');

$stmt = $pdo->query('SELECT id, name, mobile, is_admin, created_at FROM users ORDER BY id');
foreach ($stmt->fetchAll() as $u) {
    $masked = substr($u['mobile'], 0, 2) . 'XXXXXX' . substr($u['mobile'], -2);
    echo "id={$u['id']} name=" . ($u['name'] ?: '(none)') . " mobile=$masked is_admin={$u['is_admin']} created={$u['created_at']}\n";
}
