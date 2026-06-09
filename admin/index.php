<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/bootstrap.php';


$pageTitle = 'Dashboard';
$active = 'dash';
require_once dirname(__DIR__) . '/includes/admin-layout.php';

$totalSchools = count_query($conn, 'SELECT COUNT(*) FROM schools WHERE is_active=1');
$totalRegs = count_query($conn, 'SELECT COUNT(*) FROM registrations');
$pending = count_query($conn, "SELECT COUNT(*) FROM registrations WHERE status='pending'");
$approved = count_query($conn, "SELECT COUNT(*) FROM registrations WHERE status='approved'");
$students = count_query($conn, 'SELECT COUNT(*) FROM students');
$unreadChat = count_query($conn, 'SELECT COUNT(*) FROM messages WHERE is_read_by_admin=0 AND sender_type IN (\'visitor\',\'student\')');
?>
<div class="grid grid-3">
    <div class="card"><strong style="font-size:1.6rem"><?= (int) $totalSchools ?></strong><div class="label" style="margin:0.35rem 0 0">Active schools</div></div>
    <div class="card"><strong style="font-size:1.6rem"><?= (int) $totalRegs ?></strong><div class="label" style="margin:0.35rem 0 0">Registrations</div></div>
    <div class="card"><strong style="font-size:1.6rem"><?= (int) $pending ?></strong><div class="label" style="margin:0.35rem 0 0">Pending review</div></div>
    <div class="card"><strong style="font-size:1.6rem"><?= (int) $approved ?></strong><div class="label" style="margin:0.35rem 0 0">Approved</div></div>
    <div class="card"><strong style="font-size:1.6rem"><?= (int) $students ?></strong><div class="label" style="margin:0.35rem 0 0">Portal accounts</div></div>
    <div class="card"><strong style="font-size:1.6rem"><?= (int) $unreadChat ?></strong><div class="label" style="margin:0.35rem 0 0">Unread chat (visitor/student)</div></div>
</div>

<div class="card" style="margin-top:1.25rem">
    <h3 style="margin-top:0;font-family:var(--font-display)">Recent registrations</h3>
    <div class="table-wrap">
        <table class="data">
            <thead><tr><th>Code</th><th>Name</th><th>School</th><th>Status</th><th>Date</th></tr></thead>
            <tbody>
            <?php
            $q = $conn->query("SELECT r.*, s.name AS school_name FROM registrations r JOIN schools s ON s.id=r.school_id ORDER BY r.created_at DESC LIMIT 8");
            if ($q) {
                while ($r = $q->fetch_assoc()) {
                    $st = $r['status'];
                    echo '<tr>';
                    echo '<td>' . e((string) $r['registration_code']) . '</td>';
                    echo '<td>' . e($r['first_name'] . ' ' . $r['last_name']) . '</td>';
                    echo '<td>' . e((string) $r['school_name']) . '</td>';
                    echo '<td><span class="badge badge-' . e($st) . '">' . e(ucfirst((string) $st)) . '</span></td>';
                    echo '<td>' . e(date('M j, Y', strtotime((string) $r['created_at']))) . '</td>';
                    echo '</tr>';
                }
            }
            ?>
            </tbody>
        </table>
    </div>
    <p style="margin-bottom:0"><a class="btn" href="<?= e(url('admin/registrations.php')) ?>">Manage registrations</a></p>
</div>
<?php require_once dirname(__DIR__) . '/includes/admin-layout-footer.php';
