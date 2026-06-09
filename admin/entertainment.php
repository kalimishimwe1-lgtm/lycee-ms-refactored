<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_admin();
$aid = (int) $_SESSION['admin_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_verify($_POST['csrf'] ?? null)) {
    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'create' || $action === 'update') {
        $title = trim((string) ($_POST['title'] ?? ''));
        $slug = slugify(trim((string) ($_POST['slug'] ?? '')) ?: $title);
        $excerpt = trim((string) ($_POST['excerpt'] ?? ''));
        $content = trim((string) ($_POST['content'] ?? ''));
        $image = trim((string) ($_POST['image_url'] ?? ''));
        $status = in_array(($_POST['status'] ?? ''), ['draft', 'published'], true) ? (string) $_POST['status'] : 'published';
        $schoolId = ($_POST['school_id'] ?? '') === '' ? 0 : (int) $_POST['school_id'];
        if ($title !== '' && $content !== '') {
            if ($action === 'create') {
                if ($schoolId > 0) {
                    $st = $conn->prepare('INSERT INTO entertainment (school_id, title, slug, excerpt, content, image_url, status, published_at, created_by) VALUES (?,?,?,?,?,?,?,NOW(),?)');
                    $st->bind_param('issssssi', $schoolId, $title, $slug, $excerpt, $content, $image, $status, $aid);
                } else {
                    $st = $conn->prepare('INSERT INTO entertainment (school_id, title, slug, excerpt, content, image_url, status, published_at, created_by) VALUES (NULL,?,?,?,?,?,?,NOW(),?)');
                    $st->bind_param('ssssssi', $title, $slug, $excerpt, $content, $image, $status, $aid);
                }
                try {
                    $st->execute();
                    flash('ok', 'Entertainment post created.');
                } catch (Throwable $e) {
                    flash('err', 'Could not save (duplicate slug?).');
                }
            } else {
                $id = (int) ($_POST['id'] ?? 0);
                if ($schoolId > 0) {
                    $st = $conn->prepare('UPDATE entertainment SET school_id=?, title=?, slug=?, excerpt=?, content=?, image_url=?, status=? WHERE id=?');
                    $st->bind_param('issssssi', $schoolId, $title, $slug, $excerpt, $content, $image, $status, $id);
                } else {
                    $st = $conn->prepare('UPDATE entertainment SET school_id=NULL, title=?, slug=?, excerpt=?, content=?, image_url=?, status=? WHERE id=?');
                    $st->bind_param('ssssssi', $title, $slug, $excerpt, $content, $image, $status, $id);
                }
                try {
                    $st->execute();
                    flash('ok', 'Updated.');
                } catch (Throwable $e) {
                    flash('err', 'Update failed.');
                }
            }
        }
        redirect('admin/entertainment.php');
    }
    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            $st = $conn->prepare('DELETE FROM entertainment WHERE id=?');
            $st->bind_param('i', $id);
            $st->execute();
            flash('ok', 'Deleted.');
        }
        redirect('admin/entertainment.php');
    }
}

$pageTitle = 'Entertainment';
$active = 'ent';
require_once dirname(__DIR__) . '/includes/admin-layout.php';

$editId = (int) ($_GET['edit'] ?? 0);
$edit = null;
if ($editId > 0) {
    $st = $conn->prepare('SELECT * FROM entertainment WHERE id=?');
    $st->bind_param('i', $editId);
    $st->execute();
    $edit = $st->get_result()->fetch_assoc();
}

$rows = $conn->query('SELECT e.*, s.name AS school_name FROM entertainment e LEFT JOIN schools s ON s.id=e.school_id ORDER BY e.created_at DESC')->fetch_all(MYSQLI_ASSOC);
$schools = active_schools($conn);
?>
<div class="card" style="margin-bottom:1rem">
    <h3 style="margin-top:0;font-family:var(--font-display)"><?= $edit ? 'Edit post' : 'New post' ?></h3>
    <form method="post" class="grid grid-2">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="<?= $edit ? 'update' : 'create' ?>">
        <?php if ($edit): ?><input type="hidden" name="id" value="<?= (int) $edit['id'] ?>"><?php endif; ?>
        <div><label class="label">Title</label><input class="input" name="title" required value="<?= e((string) ($edit['title'] ?? '')) ?>"></div>
        <div><label class="label">Slug</label><input class="input" name="slug" value="<?= e((string) ($edit['slug'] ?? '')) ?>"></div>
        <div><label class="label">School (optional)</label>
            <select class="input" name="school_id">
                <option value="">All schools</option>
                <?php foreach ($schools as $sc): ?>
                    <option value="<?= (int) $sc['id'] ?>" <?= ($edit && (int) ($edit['school_id'] ?? 0) === (int) $sc['id']) ? 'selected' : '' ?>><?= e((string) $sc['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div><label class="label">Status</label>
            <select class="input" name="status">
                <?php foreach (['published', 'draft'] as $stt): ?>
                    <option value="<?= e($stt) ?>" <?= ($edit && ($edit['status'] ?? '') === $stt) ? 'selected' : '' ?>><?= e(ucfirst($stt)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div style="grid-column:1/-1"><label class="label">Excerpt</label><input class="input" name="excerpt" value="<?= e((string) ($edit['excerpt'] ?? '')) ?>"></div>
        <div style="grid-column:1/-1"><label class="label">Content (HTML allowed)</label><textarea class="input" name="content" rows="8" required><?= e((string) ($edit['content'] ?? '')) ?></textarea></div>
        <div style="grid-column:1/-1"><label class="label">Image URL</label><input class="input" name="image_url" value="<?= e((string) ($edit['image_url'] ?? '')) ?>"></div>
        <div><button class="btn btn-primary" type="submit"><?= $edit ? 'Update' : 'Publish' ?></button></div>
        <?php if ($edit): ?><div><a class="btn" href="<?= e(url('admin/entertainment.php')) ?>">Cancel edit</a></div><?php endif; ?>
    </form>
</div>

<div class="card">
    <div class="table-wrap">
        <table class="data">
            <thead><tr><th>Title</th><th>School</th><th>Status</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td><?= e((string) $r['title']) ?></td>
                    <td><?= e((string) ($r['school_name'] ?? 'All')) ?></td>
                    <td><?= e((string) $r['status']) ?></td>
                    <td>
                        <a class="btn" href="<?= e(url('admin/entertainment.php?edit=' . (int) $r['id'])) ?>">Edit</a>
                        <form method="post" style="display:inline" onsubmit="return confirm('Delete?')">
                            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                            <button class="btn" type="submit">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require_once dirname(__DIR__) . '/includes/admin-layout-footer.php';
