<?php
// ONE-TIME setup script. Imports sql/schema.sql into the database this
// server is configured for (includes/db.php), then deletes itself so it
// can't be run twice or found by anyone else. Run it once right after a
// fresh deploy, nothing else.

require_once __DIR__ . '/../includes/db.php';

$sqlFile = __DIR__ . '/../sql/schema.sql';
$sql = file_get_contents($sqlFile);

// Strip the CREATE DATABASE / USE lines -- the database already exists
// and PDO is already connected to it.
$sql = preg_replace('/^(CREATE DATABASE.*?;|USE .*?;)\s*$/mi', '', $sql);

$statements = array_filter(array_map('trim', explode(";\n", $sql)));

$results = [];
foreach ($statements as $stmt) {
    if ($stmt === '' || str_starts_with($stmt, '--')) continue;
    try {
        $pdo->exec($stmt);
        $results[] = 'OK: ' . substr($stmt, 0, 60);
    } catch (PDOException $e) {
        $results[] = 'SKIP (' . $e->getMessage() . '): ' . substr($stmt, 0, 60);
    }
}

$log = "GoByCab schema import finished.\n\n" . implode("\n", $results) . "\n\n";

header('Content-Type: text/plain');
echo $log;
echo "Deleting this script now...\n";

// Also write the log to a plain file (next to this one) so it can be
// read back exactly -- WebFetch summarizes page content and can drop
// lines, which makes a long OK/SKIP list unreliable to verify from.
@file_put_contents(__DIR__ . '/_install_log.txt', $log);

@unlink(__FILE__);
echo "Done. This file is now removed.\n";
