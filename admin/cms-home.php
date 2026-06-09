<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_verify($_POST['csrf'] ?? null)) {
    $headline = trim((string) ($_POST['headline'] ?? ''));
    $sub = trim((string) ($_POST['subheadline'] ?? ''));
    $aid = (int) $_SESSION['admin_id'];
    if ($headline !== '') {
        $st = $conn->prepare('UPDATE home_hero SET headline=?, subheadline=?, updated_by=? WHERE id=1');
        $st->bind_param('ssi', $headline, $sub, $aid);
        $st->execute();
        flash('ok', 'Hero updated.');
    }
    if (!empty($_POST['slide_caption']) && !empty($_POST['slide_image'])) {
        $cap = trim((string) $_POST['slide_caption']);
        $img = trim((string) $_POST['slide_image']);
        $link = trim((string) ($_POST['slide_link'] ?? ''));
        $ord = (int) ($_POST['slide_order'] ?? 0);
        $st = $conn->prepare('INSERT INTO home_slides (image_url, caption, link_url, sort_order, is_active) VALUES (?,?,?,?,1)');
        $st->bind_param('sssi', $img, $cap, $link, $ord);
        $st->execute();
        flash('ok', 'Slide added.');
    }
    redirect('admin/cms-home.php');
}

if (isset($_GET['delete_slide'])) {
    $sid = (int) $_GET['delete_slide'];
    if ($sid > 0 && csrf_verify($_GET['csrf'] ?? null)) {
        $st = $conn->prepare('DELETE FROM home_slides WHERE id=?');
        $st->bind_param('i', $sid);
        $st->execute();
        flash('ok', 'Slide removed.');
    }
    redirect('admin/cms-home.php');
}

$pageTitle = 'Home CMS';
$active = 'home';
require_once dirname(__DIR__) . '/includes/admin-layout.php';

$hero = $conn->query('SELECT * FROM home_hero WHERE id=1')->fetch_assoc();
$slides = $conn->query('SELECT * FROM home_slides ORDER BY sort_order ASC, id ASC')->fetch_all(MYSQLI_ASSOC);
?>
<div class="card" style="margin-bottom:1rem">
    <h3 style="margin-top:0;font-family:var(--font-display)">Hero text</h3>
    <form method="post" class="grid" style="gap:0.75rem">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <div><label class="label">Headline</label><input class="input" name="headline" value="<?= e((string) ($hero['headline'] ?? '')) ?>" required></div>
        <div><label class="label">Subheadline</label><textarea class="input" name="subheadline" rows="3"><?= e((string) ($hero['subheadline'] ?? '')) ?></textarea></div>
        <div><button class="btn btn-primary" type="submit">Save hero</button></div>
    </form>
</div>

<div class="card" style="margin-bottom:1rem">
    <h3 style="margin-top:0;font-family:var(--font-display)">Add slide</h3>
    <form method="post" class="grid grid-2">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <div style="grid-column:1/-1"><label class="label">Image URL</label><input class="input" name="slide_image" required placeholder="https://…"></div>
        <div><label class="label">Caption</label><input class="input" name="slide_caption" required></div>
        <div><label class="label">Link (optional)</label><input class="input" name="slide_link"></div>
        <div><label class="label">Sort order</label><input class="input" name="slide_order" type="number" value="0"></div>
        <div style="grid-column:1/-1"><button class="btn btn-primary" type="submit">Add slide</button></div>
    </form>
</div>

<div class="card">
    <h3 style="margin-top:0;font-family:var(--font-display)">Slides</h3>
    <div class="table-wrap">
        <table class="data">
            <thead><tr><th>Preview</th><th>Caption</th><th>Order</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($slides as $sl): ?>
                <tr>
                    <td><img src="<?= e((string) $sl['image_url']) ?>" alt="" style="width:120px;height:70px;object-fit:cover;border-radius:8px;border:1px solid var(--border)"></td>
                    <td><?= e((string) $sl['caption']) ?></td>
                    <td><?= (int) $sl['sort_order'] ?></td>
                    <td><a class="btn" href="<?= e(url('admin/cms-home.php?delete_slide=' . (int) $sl['id'] . '&csrf=' . rawurlencode(csrf_token()))) ?>" onclick="return confirm('Delete slide?')">Delete</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require_once dirname(__DIR__) . '/includes/admin-layout-footer.php';
