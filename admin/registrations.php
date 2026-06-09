<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_admin();
$adminId = (int) $_SESSION['admin_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_verify($_POST['csrf'] ?? null)) {
    $action = (string) ($_POST['action'] ?? '');
    $rid = (int) ($_POST['registration_id'] ?? 0);
    if ($rid > 0) {
        if ($action === 'approve') {
            $conn->begin_transaction();
            try {
                $st = $conn->prepare("UPDATE registrations SET status='approved', reviewed_by=?, reviewed_at=NOW() WHERE id=? AND status='pending'");
                $st->bind_param('ii', $adminId, $rid);
                $st->execute();
                $st2 = $conn->prepare('INSERT IGNORE INTO students (registration_id) VALUES (?)');
                $st2->bind_param('i', $rid);
                $st2->execute();
                $conn->commit();
                flash('ok', 'Registration approved. Student may sign in.');
            } catch (Throwable $e) {
                $conn->rollback();
                flash('err', 'Approval failed.');
            }
            redirect('admin/registrations.php');
        }
        if ($action === 'reject') {
            $st = $conn->prepare('DELETE FROM students WHERE registration_id=?');
            $st->bind_param('i', $rid);
            $st->execute();
            $st2 = $conn->prepare("UPDATE registrations SET status='rejected', reviewed_by=?, reviewed_at=NOW() WHERE id=?");
            $st2->bind_param('ii', $adminId, $rid);
            $st2->execute();
            flash('ok', 'Registration rejected.');
            redirect('admin/registrations.php');
        }
    }
}

$pageTitle = 'Registrations';
$active = 'regs';
require_once dirname(__DIR__) . '/includes/admin-layout.php';

$filter = (string) ($_GET['status'] ?? 'all');
$where = '1=1';
if (in_array($filter, ['pending', 'approved', 'rejected'], true)) {
    $where = "r.status='" . $conn->real_escape_string($filter) . "'";
}
$sql = "SELECT r.*, s.name AS school_name FROM registrations r JOIN schools s ON s.id=r.school_id WHERE $where ORDER BY r.created_at DESC";
$rows = $conn->query($sql)->fetch_all(MYSQLI_ASSOC);
?>
<div class="card" style="margin-bottom:1rem;display:flex;flex-wrap:wrap;gap:0.5rem;align-items:center">
    <strong>Filter:</strong>
    <a class="btn <?= $filter === 'all' ? 'btn-primary' : '' ?>" href="<?= e(url('admin/registrations.php')) ?>">All</a>
    <a class="btn <?= $filter === 'pending' ? 'btn-primary' : '' ?>" href="<?= e(url('admin/registrations.php?status=pending')) ?>">Pending</a>
    <a class="btn <?= $filter === 'approved' ? 'btn-primary' : '' ?>" href="<?= e(url('admin/registrations.php?status=approved')) ?>">Approved</a>
    <a class="btn <?= $filter === 'rejected' ? 'btn-primary' : '' ?>" href="<?= e(url('admin/registrations.php?status=rejected')) ?>">Rejected</a>
</div>

<div class="card">
    <div class="table-wrap">
        <table class="data">
            <thead>
            <tr>
                <th>Code</th><th>Student</th><th>Email</th><th>School</th><th>Level</th><th>Status</th><th>Actions</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td><?= e((string) $r['registration_code']) ?></td>
                    <td><?= e($r['first_name'] . ' ' . $r['last_name']) ?></td>
                    <td><?= e((string) $r['email']) ?></td>
                    <td><?= e((string) $r['school_name']) ?></td>
                    <td><?= e((string) $r['level']) ?></td>
                    <td><span class="badge badge-<?= e((string) $r['status']) ?>"><?= e(ucfirst((string) $r['status'])) ?></span></td>
                    <td>
                        <?php if ($r['status'] === 'pending'): ?>
                            <form method="post" style="display:inline">
                                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="action" value="approve">
                                <input type="hidden" name="registration_id" value="<?= (int) $r['id'] ?>">
                                <button class="btn btn-primary" type="submit">Approve</button>
                            </form>
                            <form method="post" style="display:inline;margin-left:0.35rem">
                                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="action" value="reject">
                                <input type="hidden" name="registration_id" value="<?= (int) $r['id'] ?>">
                                <button class="btn" type="submit" onclick="return confirm('Reject this application?')">Reject</button>
                            </form>
                        <?php else: ?>
                            <span style="color:var(--muted)">—</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require_once dirname(__DIR__) . '/includes/admin-layout-footer.php';
