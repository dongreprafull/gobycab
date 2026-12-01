<?php
require_once __DIR__ . '/_guard.php';
require_once __DIR__ . '/_layout.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $reviewId = (int) ($_POST['review_id'] ?? 0);
    $action = $_POST['action'] ?? '';
    if ($action === 'hide') {
        $pdo->prepare('UPDATE reviews SET hidden = 1 WHERE id = ?')->execute([$reviewId]);
        logAdminAction((int) $admin['id'], 'hide_review', 'review', $reviewId);
    } elseif ($action === 'unhide') {
        $pdo->prepare('UPDATE reviews SET hidden = 0 WHERE id = ?')->execute([$reviewId]);
        logAdminAction((int) $admin['id'], 'unhide_review', 'review', $reviewId);
    } elseif ($action === 'flag') {
        $pdo->prepare('UPDATE reviews SET flagged = 1 WHERE id = ?')->execute([$reviewId]);
        logAdminAction((int) $admin['id'], 'flag_review_abusive', 'review', $reviewId);
    } elseif ($action === 'unflag') {
        $pdo->prepare('UPDATE reviews SET flagged = 0 WHERE id = ?')->execute([$reviewId]);
        logAdminAction((int) $admin['id'], 'unflag_review', 'review', $reviewId);
    }
    redirect('/admin/reviews.php?' . http_build_query(['filter' => $_GET['filter'] ?? '']));
}

$filter = $_GET['filter'] ?? '';
$sql = "SELECT r.*, fu.name AS from_name, fu.mobile AS from_mobile, tu.name AS to_name, tu.mobile AS to_mobile
        FROM reviews r JOIN users fu ON fu.id = r.from_user_id JOIN users tu ON tu.id = r.to_user_id WHERE 1=1";
if ($filter === 'flagged') $sql .= ' AND r.flagged = 1';
elseif ($filter === 'hidden') $sql .= ' AND r.hidden = 1';
$sql .= ' ORDER BY r.created_at DESC LIMIT 300';
$reviews = $pdo->query($sql)->fetchAll();

adminTop('Review Management', 'reviews');
?>
<div class="tab-row">
    <a class="<?= $filter === '' ? 'active' : '' ?>" href="/admin/reviews.php">All</a>
    <a class="<?= $filter === 'flagged' ? 'active' : '' ?>" href="/admin/reviews.php?filter=flagged">Flagged</a>
    <a class="<?= $filter === 'hidden' ? 'active' : '' ?>" href="/admin/reviews.php?filter=hidden">Hidden</a>
</div>

<table class="admin-table">
<thead><tr><th>From</th><th>To</th><th>Rating</th><th>Comment</th><th>Flags</th><th>Actions</th></tr></thead>
<tbody>
<?php foreach ($reviews as $r): ?>
    <tr>
        <td><?= h($r['from_name'] ?: '(no name)') ?><br><span class="muted"><?= h($r['from_mobile']) ?></span></td>
        <td><?= h($r['to_name'] ?: '(no name)') ?><br><span class="muted"><?= h($r['to_mobile']) ?></span></td>
        <td><?= str_repeat('★', (int) $r['rating']) . str_repeat('☆', 5 - (int) $r['rating']) ?></td>
        <td><?= h($r['comment'] ?? '') ?></td>
        <td>
            <?php if ($r['flagged']): ?><span class="pill pill-suspended">Flagged</span><?php endif; ?>
            <?php if ($r['hidden']): ?><span class="pill pill-pending">Hidden</span><?php endif; ?>
        </td>
        <td>
            <form method="post" class="inline-form">
                <input type="hidden" name="review_id" value="<?= $r['id'] ?>">
                <?php if ($r['hidden']): ?><button name="action" value="unhide">Unhide</button><?php else: ?><button name="action" value="hide">Hide</button><?php endif; ?>
                <?php if ($r['flagged']): ?><button name="action" value="unflag">Unflag</button><?php else: ?><button name="action" value="flag">Flag abusive</button><?php endif; ?>
            </form>
        </td>
    </tr>
<?php endforeach; ?>
</tbody>
</table>
<?php adminBottom(); ?>
