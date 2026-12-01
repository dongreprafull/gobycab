<?php
// Read-only / idempotent diagnostic + re-importer. Re-attempts the schema
// import with FULL (untruncated) error messages, and reports table state.
// Safe to leave deployed temporarily; delete once the app is confirmed
// working -- it can create tables (an admin-only action in practice,
// but no auth gate here since this is a short-lived diagnostic page).
require_once __DIR__ . '/../includes/db.php';

header('Content-Type: text/plain');

if (($_GET['run'] ?? '') === '1') {
    $sqlFile = __DIR__ . '/../sql/schema.sql';
    $sql = file_get_contents($sqlFile);
    $sql = preg_replace('/^(CREATE DATABASE.*?;|USE .*?;)\s*$/mi', '', $sql);
    $statements = array_filter(array_map('trim', explode(";\n", $sql)));

    foreach ($statements as $i => $stmt) {
        if ($stmt === '') continue;
        echo "=== Statement " . ($i + 1) . " ===\n";
        try {
            $pdo->exec($stmt);
            echo "OK\n\n";
        } catch (PDOException $e) {
            echo "FAILED: " . $e->getMessage() . "\n";
            echo "SQL was:\n" . $stmt . "\n\n";
        }
    }
    echo "--- done, see table list below ---\n\n";
}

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
