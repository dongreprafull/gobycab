<?php
// Database connection (PDO).
//
// Real credentials never live in this repo (it's public on GitHub). On any
// real server, create includes/db.local.php (gitignored) defining $DB_HOST /
// $DB_NAME / $DB_USER / $DB_PASS, and it's picked up automatically below.
// Env vars are the fallback for setups that support them.

$DB_HOST = getenv('GOBYCAB_DB_HOST') ?: '127.0.0.1';
$DB_NAME = getenv('GOBYCAB_DB_NAME') ?: 'gobycab';
$DB_USER = getenv('GOBYCAB_DB_USER') ?: 'root';
$DB_PASS = getenv('GOBYCAB_DB_PASS') ?: '';

$localConfig = __DIR__ . '/db.local.php';
if (file_exists($localConfig)) {
    require $localConfig; // may override $DB_HOST / $DB_NAME / $DB_USER / $DB_PASS
}

try {
    $pdo = new PDO(
        "mysql:host={$DB_HOST};dbname={$DB_NAME};charset=utf8mb4",
        $DB_USER,
        $DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    http_response_code(500);
    die('Database connection failed. Check includes/db.php credentials.');
}
