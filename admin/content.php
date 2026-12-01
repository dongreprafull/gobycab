<?php
require_once __DIR__ . '/_guard.php';
require_once __DIR__ . '/_layout.php';

$tab = $_GET['tab'] ?? 'pages';
$notice = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $do = $_POST['do'] ?? '';
    if ($do === 'save_page') {
        $slug = $_POST['slug'] ?? '';
        $body = $_POST['body'] ?? '';
        $pdo->prepare('UPDATE content_pages SET body = ? WHERE slug = ?')->execute([$body, $slug]);
        logAdminAction((int) $admin['id'], 'update_content_page', 'content_page', null, $slug);
        $notice = 'Page saved.'; $tab = 'pages';
    } elseif ($do === 'add_faq') {
        $pdo->prepare('INSERT INTO faqs (question, answer, sort_order) VALUES (?, ?, ?)')
            ->execute([trim($_POST['question'] ?? ''), trim($_POST['answer'] ?? ''), (int) ($_POST['sort_order'] ?? 0)]);
        $tab = 'faq';
    } elseif ($do === 'toggle_faq') {
        $pdo->prepare('UPDATE faqs SET active = 1 - active WHERE id = ?')->execute([(int) $_POST['id']]);
        $tab = 'faq';
    } elseif ($do === 'delete_faq') {
        $pdo->prepare('DELETE FROM faqs WHERE id = ?')->execute([(int) $_POST['id']]);
        $tab = 'faq';
    } elseif ($do === 'add_banner') {
        $pdo->prepare('INSERT INTO banners (image_path, link_url, sort_order) VALUES (?, ?, ?)')
            ->execute([trim($_POST['image_path'] ?? ''), trim($_POST['link_url'] ?? '') ?: null, (int) ($_POST['sort_order'] ?? 0)]);
        $tab = 'banners';
    } elseif ($do === 'toggle_banner') {
        $pdo->prepare('UPDATE banners SET active = 1 - active WHERE id = ?')->execute([(int) $_POST['id']]);
        $tab = 'banners';
    } elseif ($do === 'delete_banner') {
        $pdo->prepare('DELETE FROM banners WHERE id = ?')->execute([(int) $_POST['id']]);
        $tab = 'banners';
    }
    redirect('/admin/content.php?tab=' . $tab);
}

$pages = $pdo->query('SELECT * FROM content_pages ORDER BY slug')->fetchAll();
$faqs = $pdo->query('SELECT * FROM faqs ORDER BY sort_order, id')->fetchAll();
$banners = $pdo->query('SELECT * FROM banners ORDER BY sort_order, id')->fetchAll();
$editSlug = $_GET['edit'] ?? '';
$editPage = null;
foreach ($pages as $p) { if ($p['slug'] === $editSlug) $editPage = $p; }

adminTop('Content Management', 'content');
?>
<?php if ($notice): ?><p class="success"><?= h($notice) ?></p><?php endif; ?>
<div class="tab-row">
    <a class="<?= $tab === 'pages' ? 'active' : '' ?>" href="/admin/content.php?tab=pages">Pages</a>
    <a class="<?= $tab === 'faq' ? 'active' : '' ?>" href="/admin/content.php?tab=faq">FAQ</a>
    <a class="<?= $tab === 'banners' ? 'active' : '' ?>" href="/admin/content.php?tab=banners">Banners</a>
</div>

<?php if ($tab === 'pages'): ?>
    <?php if ($editPage): ?>
        <form method="post">
            <input type="hidden" name="do" value="save_page">
            <input type="hidden" name="slug" value="<?= h($editPage['slug']) ?>">
            <label><?= h($editPage['title']) ?></label>
            <textarea name="body" rows="14" style="width:100%;font-family:monospace;"><?= h($editPage['body'] ?? '') ?></textarea>
            <p class="muted">HTML allowed — iska content public pages par as-is dikhega.</p>
            <button type="submit">Save</button>
            <a href="/admin/content.php?tab=pages" style="margin-left:10px;">Cancel</a>
        </form>
    <?php else: ?>
        <table class="admin-table"><thead><tr><th>Page</th><th>Last Updated</th><th></th></tr></thead><tbody>
        <?php foreach ($pages as $p): ?>
            <tr><td><?= h($p['title']) ?></td><td><?= h($p['updated_at'] ?? '-') ?></td>
                <td><a href="/admin/content.php?tab=pages&edit=<?= h($p['slug']) ?>">Edit</a></td></tr>
        <?php endforeach; ?>
        </tbody></table>
    <?php endif; ?>

<?php elseif ($tab === 'faq'): ?>
    <form method="post" class="admin-filters">
        <input type="hidden" name="do" value="add_faq">
        <input type="text" name="question" placeholder="Question" required style="width:220px;">
        <input type="text" name="answer" placeholder="Answer" required style="width:260px;">
        <input type="number" name="sort_order" placeholder="Order" style="width:70px;">
        <button type="submit">Add FAQ</button>
    </form>
    <table class="admin-table"><thead><tr><th>Question</th><th>Answer</th><th>Status</th><th></th></tr></thead><tbody>
    <?php foreach ($faqs as $f): ?>
        <tr>
            <td><?= h($f['question']) ?></td><td><?= h($f['answer']) ?></td>
            <td><?= $f['active'] ? '<span class="pill pill-approved">Active</span>' : '<span class="pill pill-suspended">Hidden</span>' ?></td>
            <td>
                <form method="post" class="inline-form"><input type="hidden" name="do" value="toggle_faq"><input type="hidden" name="id" value="<?= $f['id'] ?>"><button type="submit"><?= $f['active'] ? 'Hide' : 'Show' ?></button></form>
                <form method="post" class="inline-form"><input type="hidden" name="do" value="delete_faq"><input type="hidden" name="id" value="<?= $f['id'] ?>"><button type="submit">Delete</button></form>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody></table>

<?php else: ?>
    <form method="post" class="admin-filters">
        <input type="hidden" name="do" value="add_banner">
        <input type="text" name="image_path" placeholder="Image path (e.g. uploads/banners/x.jpg)" required style="width:260px;">
        <input type="text" name="link_url" placeholder="Link URL (optional)" style="width:220px;">
        <input type="number" name="sort_order" placeholder="Order" style="width:70px;">
        <button type="submit">Add Banner</button>
    </form>
    <table class="admin-table"><thead><tr><th>Image</th><th>Link</th><th>Status</th><th></th></tr></thead><tbody>
    <?php foreach ($banners as $b): ?>
        <tr>
            <td><a href="/<?= h($b['image_path']) ?>" target="_blank"><?= h($b['image_path']) ?></a></td>
            <td><?= h($b['link_url'] ?? '-') ?></td>
            <td><?= $b['active'] ? '<span class="pill pill-approved">Active</span>' : '<span class="pill pill-suspended">Hidden</span>' ?></td>
            <td>
                <form method="post" class="inline-form"><input type="hidden" name="do" value="toggle_banner"><input type="hidden" name="id" value="<?= $b['id'] ?>"><button type="submit"><?= $b['active'] ? 'Hide' : 'Show' ?></button></form>
                <form method="post" class="inline-form"><input type="hidden" name="do" value="delete_banner"><input type="hidden" name="id" value="<?= $b['id'] ?>"><button type="submit">Delete</button></form>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody></table>
<?php endif; ?>
<?php adminBottom(); ?>
