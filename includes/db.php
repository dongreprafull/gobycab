<?php
// Database connection (PDO). Fill in real credentials on the hosting server.
// For local/dev testing, copy this file to db.local.php and adjust, or set env vars.

$DB_HOST = getenv('GOBYCAB_DB_HOST') ?: '127.0.0.1';
$DB_NAME = getenv('GOBYCAB_DB_NAME') ?: 'gobycab';
$DB_USER = getenv('GOBYCAB_DB_USER') ?: 'root';
$DB_PASS = getenv('GOBYCAB_DB_PASS') ?: '';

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
