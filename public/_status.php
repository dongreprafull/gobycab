<?php
// Read-only diagnostic. Lists tables in the configured database and row
// counts, so setup problems can be checked without guessing. Safe to
// leave deployed temporarily; delete once the app is confirmed working.
require_once __DIR__ . '/../includes/db.php';

header('Content-Type: text/plain');

try {
    $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    echo "Tables (" . count($tables) . "):\n";
    foreach ($tables as $t) {
        $count = $pdo->query("SELECT COUNT(*) FROM `$t`")->fetchColumn();
        echo "- $t ($count rows)\n";
    }
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}
