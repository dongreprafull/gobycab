<?php
require_once __DIR__ . '/../includes/functions.php';

// Centralized CSRF check: every admin/*.php page requires this file before
// doing anything else, so every admin POST action is covered from one
// place rather than needing to be wired into each page individually.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfVerify();
}

if (!currentUserId()) {
    redirect('/admin/login.php');
}
$admin = currentUser();
if (!$admin || !$admin['is_admin']) {
    session_destroy();
    redirect('/admin/login.php');
}
if (!empty($admin['is_suspended'])) {
    session_destroy();
    redirect('/admin/login.php');
}
