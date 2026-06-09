<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/bootstrap.php';

$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) {
    http_response_code(400);
    exit('Invalid request');
}

$st = $conn->prepare('SELECT r.*, s.name AS school_name FROM registrations r JOIN schools s ON s.id=r.school_id WHERE r.id=?');
$st->bind_param('i', $id);
$st->execute();
$reg = $st->get_result()->fetch_assoc();
if (!$reg) {
    http_response_code(404);
    exit('Not found');
}

$allowed = false;
if (is_admin()) {
    $allowed = true;
}
if (!$allowed && is_student()) {
    $sid = (int) $_SESSION['student_id'];
    $chk = $conn->prepare('SELECT 1 FROM students WHERE id=? AND registration_id=?');
    $chk->bind_param('ii', $sid, $id);
    $chk->execute();
    $allowed = (bool) $chk->get_result()->fetch_row();
}
if (!$allowed && !empty($_SESSION['print_registration_id']) && (int) $_SESSION['print_registration_id'] === $id) {
    $allowed = true;
}
if (!$allowed) {
    http_response_code(403);
    exit('Forbidden');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Registration <?= e((string) $reg['registration_code']) ?></title>
    <link rel="stylesheet" href="<?= e(url('assets/css/app.css')) ?>">
    <style>
        @media print { .no-print { display: none !important; } body { background: #fff; color: #000; } }
        body { padding: 2rem; max-width: 800px; margin: 0 auto; }
    </style>
</head>
<body>
<p class="no-print"><button class="btn btn-primary" type="button" onclick="window.print()">Print</button> <a class="btn" href="<?= e(url('index.php')) ?>">Home</a></p>
<h1>Registration summary</h1>
<p><strong>Code:</strong> <?= e((string) $reg['registration_code']) ?></p>
<p><strong>School:</strong> <?= e((string) $reg['school_name']) ?></p>
<p><strong>Name:</strong> <?= e($reg['first_name'] . ' ' . $reg['last_name']) ?></p>
<p><strong>Email:</strong> <?= e((string) $reg['email']) ?></p>
<p><strong>Phone:</strong> <?= e((string) $reg['phone']) ?></p>
<p><strong>Level:</strong> <?= e((string) $reg['level']) ?></p>
<p><strong>Status:</strong> <?= e(ucfirst((string) $reg['status'])) ?></p>
<p><strong>Parent:</strong> <?= e((string) $reg['parent_name']) ?> / <?= e((string) $reg['parent_phone']) ?></p>
<p><strong>Location:</strong> <?= e(trim(implode(', ', array_filter([$reg['province'], $reg['district'], $reg['sector'], $reg['cell'], $reg['village']])))) ?></p>
<p><strong>Submitted:</strong> <?= e((string) $reg['created_at']) ?></p>
</body>
</html>
