<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_student();   // redirects to student/login.php if not authenticated

$sid = (int) $_SESSION['student_id'];

$st = $conn->prepare(
    "SELECT r.*, s.name AS school_name
     FROM students st
     JOIN registrations r ON r.id = st.registration_id
     JOIN schools s ON s.id = r.school_id
     WHERE st.id = ? LIMIT 1"
);
$st->bind_param('i', $sid);
$st->execute();
$reg = $st->get_result()->fetch_assoc();

if (!$reg) {
    flash('err', 'Registration not found. Please contact the administrator.');
    redirect('student/logout.php');
}

$isApproved = ((string) $reg['status'] === 'approved');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard — Lycée de Muhura</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&family=DM+Sans:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body { font-family: 'DM Sans', sans-serif; background: #f0f4f0; color: #1e3c3c; min-height: 100vh; }

    /* ── Topbar ── */
    .topbar { background: linear-gradient(135deg, #1e3c3c, #0f2020); border-bottom: 3px solid #c9a84c; padding: 0 2rem; height: 64px; display: flex; align-items: center; justify-content: space-between; position: sticky; top: 0; z-index: 100; box-shadow: 0 2px 12px rgba(0,0,0,.3); }
    .topbar-brand { font-family: 'Playfair Display', serif; font-size: 1.1rem; color: #f0ece4; text-decoration: none; }
    .topbar-brand span { color: #c9a84c; }
    .topbar-right { display: flex; align-items: center; gap: 12px; }
    .topbar-user { color: #c9a84c; font-size: .88rem; font-weight: 600; }
    .btn-logout { background: rgba(201,168,76,.18); color: #c9a84c; border: 1px solid rgba(201,168,76,.3); padding: 7px 14px; border-radius: 8px; font-size: .85rem; font-weight: 600; text-decoration: none; transition: background .2s; }
    .btn-logout:hover { background: rgba(201,168,76,.35); }

    /* ── Layout ── */
    .page { max-width: 960px; margin: 0 auto; padding: 2rem 1.5rem 4rem; }
    .welcome-bar { background: linear-gradient(135deg, #c9a84c, #b8922e); border-radius: 18px; padding: 22px 28px; margin-bottom: 1.5rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px; }
    .welcome-bar h2 { font-family: 'Playfair Display', serif; color: #1e3c3c; font-size: 1.4rem; margin: 0; }
    .welcome-bar p  { color: #1e3c3c; opacity: .8; font-size: .9rem; margin: 4px 0 0; }

    /* Status badge */
    .status-badge { display: inline-flex; align-items: center; gap: 6px; padding: 6px 16px; border-radius: 20px; font-weight: 700; font-size: .85rem; }
    .status-approved { background: #d1fae5; color: #065f46; }
    .status-pending  { background: #fef9e6; color: #92400e; }
    .status-rejected { background: #fee2e2; color: #991b1b; }

    /* ── Cards grid ── */
    .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 1.25rem; }
    .card { background: #fff; border-radius: 18px; padding: 24px; box-shadow: 0 2px 12px rgba(0,0,0,.07); }
    .card h3 { font-family: 'Playfair Display', serif; font-size: 1rem; color: #1e3c3c; margin-bottom: 14px; padding-bottom: 10px; border-bottom: 2px solid #f0e8d0; }
    .detail-row { display: flex; justify-content: space-between; padding: 7px 0; border-bottom: 1px solid #f3f4f6; font-size: .9rem; }
    .detail-row:last-child { border-bottom: 0; }
    .detail-label { color: #6b7280; font-weight: 600; }
    .detail-value { color: #1e3c3c; font-weight: 500; text-align: right; max-width: 60%; }

    /* ── Print/PDF section ── */
    .action-card { background: #fff; border-radius: 18px; padding: 24px; box-shadow: 0 2px 12px rgba(0,0,0,.07); margin-bottom: 1.25rem; }
    .action-card h3 { font-family: 'Playfair Display', serif; font-size: 1rem; color: #1e3c3c; margin-bottom: 14px; padding-bottom: 10px; border-bottom: 2px solid #f0e8d0; }
    .action-btns { display: flex; flex-wrap: wrap; gap: 12px; }
    .btn { display: inline-flex; align-items: center; gap: 8px; padding: 11px 22px; border-radius: 10px; font-weight: 700; font-size: .9rem; text-decoration: none; border: none; cursor: pointer; transition: opacity .2s; }
    .btn:hover { opacity: .85; }
    .btn-print-doc  { background: #1e3c3c; color: #fff; }
    .btn-pdf        { background: linear-gradient(135deg, #e74c3c, #c0392b); color: #fff; }
    .btn-locked     { background: #e5e7eb; color: #9ca3af; cursor: not-allowed; }

    .locked-notice { background: #fef9e6; border: 1px solid #f39c12; border-radius: 10px; padding: 13px 16px; font-size: .87rem; color: #92400e; margin-top: 12px; }
    .approved-notice { background: #d1fae5; border: 1px solid #34d399; border-radius: 10px; padding: 13px 16px; font-size: .87rem; color: #065f46; margin-top: 12px; }

    @media (max-width: 640px) {
        .grid-2 { grid-template-columns: 1fr; }
        .welcome-bar { flex-direction: column; align-items: flex-start; }
    }

    /* ── Print styles ── */
    @media print {
        .topbar, .action-card, .no-print { display: none !important; }
        body { background: #fff; }
        .card { box-shadow: none; border: 1px solid #e5e7eb; }
    }
    </style>
</head>
<body>

<!-- ── Top Navigation Bar ── -->
<div class="topbar">
    <a href="<?= e(url('index.php')) ?>" class="topbar-brand">
        Lycée de Muhura &mdash; <span>Student Portal</span>
    </a>
    <div class="topbar-right">
        <span class="topbar-user"><i class="fas fa-graduation-cap"></i> <?= e((string) $_SESSION['student_name']) ?></span>
        <a href="<?= e(url('student/logout.php')) ?>" class="btn-logout"><i class="fas fa-right-from-bracket"></i> Logout</a>
    </div>
</div>

<div class="page">

    <!-- Welcome bar -->
    <div class="welcome-bar">
        <div>
            <h2><i class="fas fa-graduation-cap"></i> Welcome, <?= e((string) $reg['first_name']) ?>!</h2>
            <p><?= e((string) $reg['school_name']) ?></p>
        </div>
        <div>
            <?php
            $statusClass = match((string) $reg['status']) {
                'approved' => 'status-approved',
                'rejected' => 'status-rejected',
                default    => 'status-pending',
            };
            $statusIcon = match((string) $reg['status']) {
                'approved' => '✅',
                'rejected' => '❌',
                default    => '⏳',
            };
            ?>
            <span class="status-badge <?= $statusClass ?>">
                <?= $statusIcon ?> <?= e(ucfirst((string) $reg['status'])) ?>
            </span>
        </div>
    </div>

    <!-- ── Print/PDF Actions (CONDITIONAL: only if status = approved) ── -->
    <div class="action-card no-print">
        <h3><i class="fas fa-file-alt"></i> Registration Documents</h3>
        <div class="action-btns">
            <?php if ($isApproved): ?>
                <!-- Admin has approved → show Print and PDF buttons -->
                <a href="<?= e(url('student/registration-print.php?id=' . (int) $reg['id'])) ?>"
                   target="_blank" class="btn btn-print-doc">
                    <i class="fas fa-print"></i> Print Registration Form
                </a>
                <a href="<?= e(url('student/registration-pdf.php?id=' . (int) $reg['id'])) ?>"
                   class="btn btn-pdf">
                    <i class="fas fa-file-pdf"></i> Download PDF
                </a>
            <?php else: ?>
                <!-- Not yet approved → hide print/PDF buttons, show locked state -->
                <button class="btn btn-locked" type="button" disabled>
                    <i class="fas fa-lock"></i> Print (Locked)
                </button>
                <button class="btn btn-locked" type="button" disabled>
                    <i class="fas fa-lock"></i> PDF (Locked)
                </button>
            <?php endif; ?>
        </div>

        <?php if ($isApproved): ?>
            <div class="approved-notice">
                <i class="fas fa-check-circle"></i>
                <strong>Congratulations! You have been accepted.</strong>
                You can now print or download your official registration form.
            </div>
        <?php else: ?>
            <div class="locked-notice">
                <i class="fas fa-info-circle"></i>
                <strong>Print &amp; PDF are locked.</strong>
                These documents will become available once the administrator approves your application.
                Current status: <strong><?= e(ucfirst((string) $reg['status'])) ?></strong>.
            </div>
        <?php endif; ?>
    </div>

    <!-- ── Registration Summary Grid ── -->
    <div class="grid-2">
        <!-- Personal Details -->
        <div class="card">
            <h3><i class="fas fa-user"></i> Personal Details</h3>
            <div class="detail-row">
                <span class="detail-label">Full Name</span>
                <span class="detail-value"><?= e($reg['first_name'] . ' ' . $reg['last_name']) ?></span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Email</span>
                <span class="detail-value"><?= e((string) $reg['email']) ?></span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Phone</span>
                <span class="detail-value"><?= e((string) ($reg['phone'] ?? '—')) ?></span>
            </div>
            <?php if (!empty($reg['dob'])): ?>
            <div class="detail-row">
                <span class="detail-label">Date of Birth</span>
                <span class="detail-value"><?= e((string) $reg['dob']) ?></span>
            </div>
            <?php endif; ?>
            <?php if (!empty($reg['gender'])): ?>
            <div class="detail-row">
                <span class="detail-label">Gender</span>
                <span class="detail-value"><?= e((string) $reg['gender']) ?></span>
            </div>
            <?php endif; ?>
            <?php if (!empty($reg['nationality'])): ?>
            <div class="detail-row">
                <span class="detail-label">Nationality</span>
                <span class="detail-value"><?= e((string) $reg['nationality']) ?></span>
            </div>
            <?php endif; ?>
        </div>

        <!-- Academic Details -->
        <div class="card">
            <h3><i class="fas fa-graduation-cap"></i> Academic Details</h3>
            <div class="detail-row">
                <span class="detail-label">Reg. Number</span>
                <span class="detail-value" style="font-family:monospace;color:#c9a84c;font-weight:700"><?= e((string) $reg['registration_code']) ?></span>
            </div>
            <div class="detail-row">
                <span class="detail-label">School</span>
                <span class="detail-value"><?= e((string) $reg['school_name']) ?></span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Level</span>
                <span class="detail-value"><?= e((string) $reg['level']) ?></span>
            </div>
            <?php if (!empty($reg['prev_school'])): ?>
            <div class="detail-row">
                <span class="detail-label">Previous School</span>
                <span class="detail-value"><?= e((string) $reg['prev_school']) ?></span>
            </div>
            <?php endif; ?>
            <div class="detail-row">
                <span class="detail-label">Applied On</span>
                <span class="detail-value"><?= e(date('d M Y', strtotime((string) $reg['created_at']))) ?></span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Status</span>
                <span class="detail-value">
                    <span class="status-badge <?= $statusClass ?>" style="padding:3px 10px;font-size:.8rem">
                        <?= $statusIcon ?> <?= e(ucfirst((string) $reg['status'])) ?>
                    </span>
                </span>
            </div>
        </div>

        <!-- Location Details -->
        <div class="card">
            <h3><i class="fas fa-map-marker-alt"></i> Location</h3>
            <div class="detail-row">
                <span class="detail-label">Province</span>
                <span class="detail-value"><?= e((string) ($reg['province'] ?? '—')) ?></span>
            </div>
            <div class="detail-row">
                <span class="detail-label">District</span>
                <span class="detail-value"><?= e((string) ($reg['district'] ?? '—')) ?></span>
            </div>
        </div>

        <!-- Parent/Guardian Contact -->
        <div class="card">
            <h3><i class="fas fa-phone-alt"></i> Parent / Guardian</h3>
            <?php if (!empty($reg['parent_name'])): ?>
            <div class="detail-row">
                <span class="detail-label">Name</span>
                <span class="detail-value"><?= e((string) $reg['parent_name']) ?></span>
            </div>
            <?php endif; ?>
            <div class="detail-row">
                <span class="detail-label">Phone</span>
                <span class="detail-value"><?= e((string) ($reg['parent_phone'] ?? '—')) ?></span>
            </div>
        </div>
    </div><!-- /grid -->
</div><!-- /page -->

<?php
$chatMode = 'student';
$chatConversationKey = 's:' . $sid;
if (file_exists(dirname(__DIR__) . '/includes/chat-widget.php')) {
    require dirname(__DIR__) . '/includes/chat-widget.php';
}
?>
</body>
</html>
