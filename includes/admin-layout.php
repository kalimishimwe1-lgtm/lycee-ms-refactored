<?php
declare(strict_types=1);

/** @var mysqli $conn */
/** @var string $pageTitle */
/** @var string $active */

require_admin();
$admin = admin_user($conn);
if (!$admin) {
    redirect('admin/login.php');
}

$active = $active ?? '';
$profileUrl = !empty($admin['profile_image']) ? url(ltrim((string) $admin['profile_image'], '/')) : '';
$initials = strtoupper(substr((string) $admin['full_name'], 0, 1));

function nav_active(string $slug, string $active): string
{
    return $slug === $active ? 'active' : '';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle ?? 'Admin') ?> — School MS</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="<?= e(url('assets/css/app.css')) ?>">
    <style>
        .admin-shell { display: flex; min-height: 100vh; }
        .admin-side {
            width: 270px;
            flex-shrink: 0;
            background: var(--bg-card);
            border-right: 1px solid var(--border);
            padding: 1.25rem 0;
            position: sticky;
            top: 0;
            align-self: flex-start;
            height: 100vh;
            overflow-y: auto;
        }
        .admin-brand {
            padding: 0 1.25rem 1rem;
            border-bottom: 1px solid var(--border);
            margin-bottom: 1rem;
        }
        .admin-brand h1 {
            font-family: var(--font-display);
            font-size: 1.15rem;
            margin: 0 0 0.25rem;
        }
        .admin-brand p { margin: 0; color: var(--muted); font-size: 0.8rem; }
        .admin-nav a {
            display: flex;
            align-items: center;
            gap: 0.65rem;
            padding: 0.65rem 1.25rem;
            color: var(--muted);
            font-weight: 600;
            text-decoration: none;
            border-left: 3px solid transparent;
        }
        .admin-nav a:hover { color: var(--fg); background: rgba(201,168,76,0.06); text-decoration: none; }
        .admin-nav a.active {
            color: var(--accent);
            background: var(--accent-dim);
            border-left-color: var(--accent);
        }
        .admin-main { flex: 1; padding: 1.5rem 1.75rem 3rem; }
        .admin-top {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            margin-bottom: 1.5rem;
        }
        .admin-top h2 {
            margin: 0;
            font-family: var(--font-display);
            font-size: 1.45rem;
        }
        @media (max-width: 900px) {
            .admin-shell { flex-direction: column; }
            .admin-side { width: 100%; height: auto; position: relative; }
        }
    </style>
</head>
<body>
<div class="admin-shell">
    <aside class="admin-side">
        <div class="admin-brand">
            <h1>Control panel</h1>
            <p>Multi-school management</p>
        </div>
        <nav class="admin-nav">
            <a class="<?= e(nav_active('dash', $active)) ?>" href="<?= e(url('admin/index.php')) ?>"><i class="fas fa-gauge-high"></i> Dashboard</a>
            <a class="<?= e(nav_active('schools', $active)) ?>" href="<?= e(url('admin/schools.php')) ?>"><i class="fas fa-school"></i> Schools</a>
            <a class="<?= e(nav_active('regs', $active)) ?>" href="<?= e(url('admin/registrations.php')) ?>"><i class="fas fa-file-signature"></i> Registrations</a>
            <a class="<?= e(nav_active('students', $active)) ?>" href="<?= e(url('admin/students.php')) ?>"><i class="fas fa-user-graduate"></i> Students</a>
            <a class="<?= e(nav_active('chat', $active)) ?>" href="<?= e(url('admin/chat.php')) ?>"><i class="fas fa-comments"></i> Live chat</a>
            <a class="<?= e(nav_active('home', $active)) ?>" href="<?= e(url('admin/cms-home.php')) ?>"><i class="fas fa-house"></i> Home CMS</a>
            <a class="<?= e(nav_active('about', $active)) ?>" href="<?= e(url('admin/cms-about.php')) ?>"><i class="fas fa-circle-info"></i> About CMS</a>
            <a class="<?= e(nav_active('news', $active)) ?>" href="<?= e(url('admin/news.php')) ?>"><i class="fas fa-newspaper"></i> News</a>
            <a class="<?= e(nav_active('ent', $active)) ?>" href="<?= e(url('admin/entertainment.php')) ?>"><i class="fas fa-masks-theater"></i> Entertainment</a>
            <a class="<?= e(nav_active('profile', $active)) ?>" href="<?= e(url('admin/profile.php')) ?>"><i class="fas fa-id-badge"></i> Admin profile</a>
            <a href="<?= e(url('admin/logout.php')) ?>"><i class="fas fa-right-from-bracket"></i> Logout</a>
            <a href="<?= e(url('index.php')) ?>"><i class="fas fa-globe"></i> View site</a>
        </nav>
    </aside>
    <main class="admin-main">
        <div class="admin-top">
            <h2><?= e($pageTitle ?? '') ?></h2>
            <div class="admin-mini">
                <?php if ($profileUrl): ?>
                    <img src="<?= e($profileUrl) ?>" alt="">
                <?php else: ?>
                    <span class="av"><?= e($initials) ?></span>
                <?php endif; ?>
                <div>
                    <strong><?= e((string) $admin['full_name']) ?></strong>
                    <small><?= e((string) $admin['username']) ?> · Administrator</small>
                </div>
            </div>
        </div>
        <?php
        $fok = flash('ok');
        $ferr = flash('err');
        if ($fok): ?>
            <div class="flash flash-ok"><?= e($fok) ?></div>
        <?php endif; ?>
        <?php if ($ferr): ?>
            <div class="flash flash-err"><?= e($ferr) ?></div>
        <?php endif; ?>
