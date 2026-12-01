<?php
require_once __DIR__ . '/../includes/functions.php';
requireLogin();
$admin = currentUser();
if (!$admin || !$admin['is_admin']) {
    http_response_code(403);
    die('Admin access only.');
}
