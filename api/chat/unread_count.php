<?php
require_once __DIR__ . '/../../includes/api.php';

// Lightweight endpoint for the Android bottom-nav "Chats" badge -- cheaper than
// fetching the whole inbox just to show a number.
$userId = requireApiAuth();
ensureChatTables();

jsonOut(['ok' => true, 'count' => totalUnreadChatCount($userId)]);
