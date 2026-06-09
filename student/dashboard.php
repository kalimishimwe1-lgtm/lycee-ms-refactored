<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_student();
$sid = (int) $_SESSION['student_id'];

$st = $conn->prepare("SELECT r.*, s.name AS school_name FROM students st JOIN registrations r ON r.id=st.registration_id JOIN schools s ON s.id=r.school_id WHERE st.id=? LIMIT 1");
$st->bind_param('i', $sid);
$st->execute();
$reg = $st->get_result()->fetch_assoc();
if (!$reg) {
    flash('err', 'Registration not found.');
    redirect('student/logout.php');
}

$pageTitle = 'Student dashboard';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;600;700&family=Playfair+Display:wght@600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="<?= e(url('assets/css/app.css')) ?>">
</head>
<body>
<nav class="nav">
    <div class="container nav-inner">
        <a href="<?= e(url('index.php')) ?>" style="font-family:var(--font-display);font-weight:700;color:var(--fg);text-decoration:none">Student portal</a>
        <ul class="nav-links">
            <li><a href="<?= e(url('student/dashboard.php')) ?>" class="active">Dashboard</a></li>
            <li><a href="<?= e(url('news.php')) ?>">News</a></li>
            <li><a href="<?= e(url('student/logout.php')) ?>">Logout</a></li>
        </ul>
    </div>
</nav>

<main class="container" style="padding:2rem 0 4rem">
    <div class="grid grid-2" style="margin-bottom:1.25rem">
        <div class="card">
            <h2 style="margin-top:0;font-family:var(--font-display)">Welcome, <?= e((string) $_SESSION['student_name']) ?></h2>
            <p style="color:var(--muted);margin:0">School: <strong><?= e((string) $reg['school_name']) ?></strong></p>
            <p style="color:var(--muted)">Code: <strong><?= e((string) $reg['registration_code']) ?></strong> · Status: <span class="badge badge-<?= e((string) $reg['status']) ?>"><?= e(ucfirst((string) $reg['status'])) ?></span></p>
            <div style="display:flex;flex-wrap:wrap;gap:0.5rem;margin-top:0.75rem">
                <a class="btn" href="<?= e(url('student/registration-print.php?id=' . (int) $reg['id'])) ?>" target="_blank"><i class="fas fa-print"></i> Print record</a>
                <?php if ($reg['status'] === 'approved'): ?>
                    <a class="btn btn-primary" href="<?= e(url('student/registration-pdf.php?id=' . (int) $reg['id'])) ?>"><i class="fas fa-file-pdf"></i> Download PDF</a>
                <?php else: ?>
                    <button class="btn" type="button" disabled title="Available after approval">PDF locked</button>
                <?php endif; ?>
            </div>
        </div>
        <div class="card">
            <h3 style="margin-top:0;font-family:var(--font-display)">Details</h3>
            <p><strong>Email:</strong> <?= e((string) $reg['email']) ?></p>
            <p><strong>Level:</strong> <?= e((string) $reg['level']) ?></p>
            <p><strong>Parent:</strong> <?= e((string) $reg['parent_name']) ?> · <?= e((string) $reg['parent_phone']) ?></p>
        </div>
    </div>
</main>

<?php
$chatMode = 'student';
$chatConversationKey = 's:' . $sid;
require dirname(__DIR__) . '/includes/chat-widget.php';
?>
</body>
</html>
