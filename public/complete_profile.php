<?php
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    if ($name === '') {
        $error = 'Naam zaroori hai.';
    } else {
        $stmt = $pdo->prepare('UPDATE users SET name = ?, email = ? WHERE id = ?');
        $stmt->execute([$name, $email ?: null, currentUserId()]);
        redirect('/public/index.php');
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><title>Complete Profile - GoByCab</title><link rel="stylesheet" href="/assets/css/style.css"></head>
<body>
<div class="card auth-card">
    <h1>Profile complete karo</h1>
    <?php if ($error): ?><p class="error"><?= h($error) ?></p><?php endif; ?>
    <form method="post">
        <label>Pura naam</label>
        <input type="text" name="name" required>
        <label>Email (optional)</label>
        <input type="email" name="email">
        <button type="submit">Save & Continue</button>
    </form>
</div>
</body>
</html>
