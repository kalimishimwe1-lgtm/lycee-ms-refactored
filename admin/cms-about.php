<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_verify($_POST['csrf'] ?? null)) {
    $aid = (int) $_SESSION['admin_id'];
    foreach (['mission', 'vision'] as $k) {
        if (!isset($_POST['title_' . $k])) {
            continue;
        }
        $title = trim((string) $_POST['title_' . $k]);
        $body = trim((string) $_POST['body_' . $k]);
        $img = trim((string) ($_POST['image_' . $k] ?? ''));
        if ($body === '') {
            continue;
        }
        $st = $conn->prepare('UPDATE about_content SET title=?, body=?, image_url=?, updated_by=? WHERE section_key=?');
        $st->bind_param('sssis', $title, $body, $img, $aid, $k);
        $st->execute();
    }
    flash('ok', 'About sections saved.');
    redirect('admin/cms-about.php');
}

$pageTitle = 'About CMS';
$active = 'about';
require_once dirname(__DIR__) . '/includes/admin-layout.php';

$sections = $conn->query("SELECT * FROM about_content WHERE section_key IN ('mission','vision') ORDER BY FIELD(section_key,'mission','vision')")->fetch_all(MYSQLI_ASSOC);
$byKey = [];
foreach ($sections as $s) {
    $byKey[$s['section_key']] = $s;
}
?>
<form method="post" class="grid" style="gap:1.25rem">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <?php foreach (['mission' => 'Mission', 'vision' => 'Vision'] as $key => $label): ?>
        <?php $s = $byKey[$key] ?? ['title' => '', 'body' => '', 'image_url' => '']; ?>
        <div class="card">
            <h3 style="margin-top:0;font-family:var(--font-display)"><?= e($label) ?></h3>
            <div class="grid" style="gap:0.65rem">
                <div><label class="label">Title</label><input class="input" name="title_<?= e($key) ?>" value="<?= e((string) ($s['title'] ?? '')) ?>"></div>
                <div><label class="label">Body</label><textarea class="input" name="body_<?= e($key) ?>" rows="6" required><?= e((string) ($s['body'] ?? '')) ?></textarea></div>
                <div><label class="label">Image URL</label><input class="input" name="image_<?= e($key) ?>" value="<?= e((string) ($s['image_url'] ?? '')) ?>"></div>
            </div>
        </div>
    <?php endforeach; ?>
    <button class="btn btn-primary" type="submit">Save about page</button>
</form>
<?php require_once dirname(__DIR__) . '/includes/admin-layout-footer.php';
