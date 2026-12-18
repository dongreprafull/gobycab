<?php
// Lightweight JSON endpoint the nav bar polls to show/update the unread chat badge,
// without pulling in a full inbox/booking list each time.
require_once __DIR__ . '/../includes/functions.php';
requireLogin();
header('Content-Type: application/json');

echo json_encode(['ok' => true, 'count' => totalUnreadChatCount(currentUserId())]);
