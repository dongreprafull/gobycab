<?php
require_once __DIR__ . '/../includes/functions.php';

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
