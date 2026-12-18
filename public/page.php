<?php
require_once __DIR__ . '/../includes/functions.php';

$slug = $_GET['slug'] ?? '';
$stmt = $pdo->prepare('SELECT * FROM content_pages WHERE slug = ?');
$stmt->execute([$slug]);
$page = $stmt->fetch();

if (!$page) {
    http_response_code(404);
    $page = ['title' => 'Page Not Found', 'body' => '<p>This page is not available right now.</p>'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?= h($page['title']) ?> - GoByCab</title>
    <link rel="stylesheet" href="/assets/css/style.css"><link rel="icon" href="/assets/images/favicon.ico"><link rel="icon" type="image/png" href="/assets/images/favicon-32.png"><link rel="apple-touch-icon" href="/assets/images/apple-touch-icon.png">
</head>
<body>
<?php include __DIR__ . '/_nav.php'; ?>
<div class="card content-page">
    <h1><?= h($page['title']) ?></h1>
    <?php if (trim((string) ($page['body'] ?? '')) !== ''): ?>
        <div class="content-body"><?= $page['body'] ?></div>
    <?php else: ?>
        <p class="muted">Ye page admin panel se jaldi update hoga.</p>
    <?php endif; ?>
</div>
<?php include __DIR__ . '/_footer.php'; ?>
</body>
</html>
