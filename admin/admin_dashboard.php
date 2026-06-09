<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_admin();   // redirects to admin/login.php if not authenticated

// Pull stats
$totalRegs    = count_query($conn, "SELECT COUNT(*) FROM registrations");
$pendingRegs  = count_query($conn, "SELECT COUNT(*) FROM registrations WHERE status='pending'");
$approvedRegs = count_query($conn, "SELECT COUNT(*) FROM registrations WHERE status='approved'");
$rejectedRegs = count_query($conn, "SELECT COUNT(*) FROM registrations WHERE status='rejected'");

// Recent registrations (latest 8)
$recent = $conn->query(
    "SELECT r.first_name, r.last_name, r.email, r.registration_code, r.status, r.created_at,
            s.name AS school_name
     FROM registrations r
     JOIN schools s ON s.id = r.school_id
     ORDER BY r.created_at DESC LIMIT 8"
)->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard — Lycée de Muhura</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&family=DM+Sans:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body { font-family: 'DM Sans', sans-serif; background: #f5f5f0; color: #1e3c3c; min-height: 100vh; }
    .topbar { background: linear-gradient(135deg, #1e3c3c, #0f2020); border-bottom: 3px solid #c9a84c; padding: 0 2rem; height: 64px; display: flex; align-items: center; justify-content: space-between; position: sticky; top: 0; z-index: 100; }
    .topbar-brand { font-family: 'Playfair Display', serif; color: #f0ece4; font-size: 1.1rem; text-decoration: none; }
    .topbar-brand span { color: #c9a84c; }
    .topbar-right { display: flex; align-items: center; gap: 12px; }
    .topbar-user { color: #c9a84c; font-size: .88rem; font-weight: 600; }
    .btn-logout { background: rgba(201,168,76,.18); color: #c9a84c; border: 1px solid rgba(201,168,76,.3); padding: 7px 14px; border-radius: 8px; font-size: .85rem; font-weight: 600; text-decoration: none; }
    .btn-logout:hover { background: rgba(201,168,76,.35); }

    .page { max-width: 1100px; margin: 0 auto; padding: 2rem 1.5rem 4rem; }
    .page-title { font-family: 'Playfair Display', serif; font-size: 1.6rem; color: #1e3c3c; margin-bottom: 1.5rem; }
    .page-title span { color: #c9a84c; }

    .stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 1rem; margin-bottom: 2rem; }
    .stat-card { background: #fff; border-radius: 16px; padding: 20px 22px; box-shadow: 0 2px 10px rgba(0,0,0,.06); border-top: 4px solid #e5e7eb; }
    .stat-card.total    { border-top-color: #c9a84c; }
    .stat-card.approved { border-top-color: #27ae60; }
    .stat-card.pending  { border-top-color: #f39c12; }
    .stat-card.rejected { border-top-color: #e74c3c; }
    .stat-num   { font-size: 2.2rem; font-weight: 700; font-family: 'Playfair Display', serif; }
    .stat-label { font-size: .85rem; color: #6b7280; margin-top: 4px; }

    .card { background: #fff; border-radius: 18px; padding: 24px; box-shadow: 0 2px 10px rgba(0,0,0,.06); }
    .card h3 { font-family: 'Playfair Display', serif; margin-bottom: 16px; padding-bottom: 10px; border-bottom: 2px solid #f0e8d0; }
    table { width: 100%; border-collapse: collapse; font-size: .9rem; }
    th { text-align: left; padding: 9px 12px; color: #6b7280; font-weight: 600; border-bottom: 2px solid #f0e8d0; }
    td { padding: 10px 12px; border-bottom: 1px solid #f3f4f6; vertical-align: middle; }
    tr:last-child td { border-bottom: 0; }
    .badge { display: inline-block; padding: 3px 10px; border-radius: 12px; font-size: .8rem; font-weight: 700; }
    .badge-approved { background: #d1fae5; color: #065f46; }
    .badge-pending  { background: #fef9e6; color: #92400e; }
    .badge-rejected { background: #fee2e2; color: #991b1b; }
    .nav-links { display: flex; gap: 10px; flex-wrap: wrap; margin-bottom: 1.5rem; }
    .nav-link { background: #1e3c3c; color: #c9a84c; padding: 9px 18px; border-radius: 10px; text-decoration: none; font-weight: 600; font-size: .88rem; }
    .nav-link:hover { background: #0f2020; }
    .nav-link.gold { background: #c9a84c; color: #1e3c3c; }
    @media (max-width: 700px) { .stats-grid { grid-template-columns: 1fr 1fr; } }
    @media (max-width: 480px) { .stats-grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body>

<div class="topbar">
    <a href="<?= e(url('admin/admin_dashboard.php')) ?>" class="topbar-brand">
        Lycée de Muhura &mdash; <span>Admin Panel</span>
    </a>
    <div class="topbar-right">
        <span class="topbar-user"><i class="fas fa-user-shield"></i> <?= e((string) $_SESSION['admin_name']) ?></span>
        <a href="<?= e(url('admin/logout.php')) ?>" class="btn-logout"><i class="fas fa-right-from-bracket"></i> Logout</a>
    </div>
</div>

<div class="page">
    <h1 class="page-title"><i class="fas fa-gauge-high"></i> Admin <span>Dashboard</span></h1>

    <!-- Quick nav -->
    <div class="nav-links">
        <a href="<?= e(url('admin/registrations.php')) ?>" class="nav-link gold"><i class="fas fa-file-signature"></i> Registrations</a>
        <a href="<?= e(url('admin/students.php')) ?>"      class="nav-link"><i class="fas fa-users"></i> Students</a>
        <a href="<?= e(url('admin/teachers.php')) ?>"      class="nav-link"><i class="fas fa-chalkboard-teacher"></i> Teachers</a>
        <a href="<?= e(url('admin/news.php')) ?>"          class="nav-link"><i class="fas fa-newspaper"></i> News</a>
        <a href="<?= e(url('admin/schools.php')) ?>"       class="nav-link"><i class="fas fa-school"></i> Schools</a>
        <a href="<?= e(url('admin/profile.php')) ?>"       class="nav-link"><i class="fas fa-user-cog"></i> Profile</a>
    </div>

    <!-- Stats -->
    <div class="stats-grid">
        <div class="stat-card total">
            <div class="stat-num"><?= $totalRegs ?></div>
            <div class="stat-label"><i class="fas fa-file-signature"></i> Total Registrations</div>
        </div>
        <div class="stat-card approved">
            <div class="stat-num" style="color:#27ae60"><?= $approvedRegs ?></div>
            <div class="stat-label"><i class="fas fa-check-circle"></i> Approved</div>
        </div>
        <div class="stat-card pending">
            <div class="stat-num" style="color:#f39c12"><?= $pendingRegs ?></div>
            <div class="stat-label"><i class="fas fa-clock"></i> Pending Review</div>
        </div>
        <div class="stat-card rejected">
            <div class="stat-num" style="color:#e74c3c"><?= $rejectedRegs ?></div>
            <div class="stat-label"><i class="fas fa-times-circle"></i> Rejected</div>
        </div>
    </div>

    <!-- Recent Registrations table -->
    <div class="card">
        <h3><i class="fas fa-list-ul"></i> Recent Registrations</h3>
        <?php if ($recent): ?>
            <div style="overflow-x:auto">
                <table>
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Reg. Number</th>
                            <th>School</th>
                            <th>Email</th>
                            <th>Status</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent as $r): ?>
                            <tr>
                                <td><?= e($r['first_name'] . ' ' . $r['last_name']) ?></td>
                                <td style="font-family:monospace;color:#c9a84c;font-weight:700"><?= e((string) $r['registration_code']) ?></td>
                                <td><?= e((string) $r['school_name']) ?></td>
                                <td><?= e((string) $r['email']) ?></td>
                                <td>
                                    <span class="badge badge-<?= e((string) $r['status']) ?>">
                                        <?= e(ucfirst((string) $r['status'])) ?>
                                    </span>
                                </td>
                                <td><?= e(date('d M Y', strtotime((string) $r['created_at']))) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <p style="margin-top:12px;font-size:.85rem;color:#6b7280">
                <a href="<?= e(url('admin/registrations.php')) ?>" style="color:#c9a84c;font-weight:600">View all registrations →</a>
            </p>
        <?php else: ?>
            <p style="color:#6b7280;font-size:.9rem"><i class="fas fa-inbox"></i> No registrations yet.</p>
        <?php endif; ?>
    </div>
</div>

</body>
</html>
