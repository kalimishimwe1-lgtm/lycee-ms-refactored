<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_verify($_POST['csrf'] ?? null)) {
    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'create') {
        $name = trim((string) ($_POST['name'] ?? ''));
        $slug = slugify(trim((string) ($_POST['slug'] ?? '')) ?: $name);
        $addr = trim((string) ($_POST['address'] ?? ''));
        $phone = trim((string) ($_POST['phone'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        if ($name !== '') {
            $st = $conn->prepare('INSERT INTO schools (name, slug, address, phone, email, is_active) VALUES (?,?,?,?,?,1)');
            $st->bind_param('sssss', $name, $slug, $addr, $phone, $email);
            try {
                $st->execute();
                flash('ok', 'School added.');
            } catch (Throwable $e) {
                flash('err', 'Could not add school (duplicate slug?).');
            }
        }
        redirect('admin/schools.php');
    }
    if ($action === 'update') {
        $id = (int) ($_POST['id'] ?? 0);
        $name = trim((string) ($_POST['name'] ?? ''));
        $slug = slugify(trim((string) ($_POST['slug'] ?? '')) ?: $name);
        $addr = trim((string) ($_POST['address'] ?? ''));
        $phone = trim((string) ($_POST['phone'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $active = isset($_POST['is_active']) ? 1 : 0;
        if ($id > 0 && $name !== '') {
            $st = $conn->prepare('UPDATE schools SET name=?, slug=?, address=?, phone=?, email=?, is_active=? WHERE id=?');
            $st->bind_param('sssssii', $name, $slug, $addr, $phone, $email, $active, $id);
            try {
                $st->execute();
                flash('ok', 'School updated.');
            } catch (Throwable $e) {
                flash('err', 'Update failed (slug unique?).');
            }
        }
        redirect('admin/schools.php');
    }
}

$pageTitle = 'Schools';
$active = 'schools';
require_once dirname(__DIR__) . '/includes/admin-layout.php';

$rows = $conn->query('SELECT * FROM schools ORDER BY name')->fetch_all(MYSQLI_ASSOC);
?>
<div class="card" style="margin-bottom:1.25rem">
    <h3 style="margin-top:0;font-family:var(--font-display)">Add school</h3>
    <form method="post" class="grid grid-2">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="create">
        <div><label class="label">Name</label><input class="input" name="name" required></div>
        <div><label class="label">Slug (URL)</label><input class="input" name="slug" placeholder="auto from name"></div>
        <div><label class="label">Address</label><input class="input" name="address"></div>
        <div><label class="label">Phone</label><input class="input" name="phone"></div>
        <div style="grid-column:1/-1"><label class="label">Email</label><input class="input" name="email" type="email"></div>
        <div><button class="btn btn-primary" type="submit">Save school</button></div>
    </form>
</div>

<div class="card">
    <h3 style="margin-top:0;font-family:var(--font-display)">All schools</h3>
    <div class="table-wrap">
        <table class="data">
            <thead><tr><th>Name</th><th>Slug</th><th>Active</th><th>Edit</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $s): ?>
                <tr>
                    <form method="post">
                        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="action" value="update">
                        <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
                        <td><input class="input" name="name" value="<?= e((string) $s['name']) ?>" required></td>
                        <td><input class="input" name="slug" value="<?= e((string) $s['slug']) ?>"></td>
                        <td><label><input type="checkbox" name="is_active" <?= ((int) $s['is_active']) ? 'checked' : '' ?>> Active</label></td>
                        <td><button class="btn btn-primary" type="submit">Update</button></td>
                    </form>
                </tr>
                <tr>
                    <td colspan="4" style="font-size:0.85rem;color:var(--muted)">
                        <?= e((string) $s['address']) ?> · <?= e((string) $s['phone']) ?> · <?= e((string) $s['email']) ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require_once dirname(__DIR__) . '/includes/admin-layout-footer.php';
