<?php
require_once __DIR__ . '/../../includes/api.php';

// Public (no auth needed) -- same list shown on the web add/edit vehicle forms,
// admin-managed at /admin/settings.php?tab=categories.
$categories = activeVehicleCategories();
jsonOut(['ok' => true, 'categories' => array_map(fn($c) => [
    'seats' => (int) $c['seats'],
    'label' => $c['label'],
], $categories)]);
