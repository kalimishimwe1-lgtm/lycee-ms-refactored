<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/bootstrap.php';

$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) {
    http_response_code(400);
    exit('Invalid request');
}

$st = $conn->prepare("SELECT r.*, s.name AS school_name FROM registrations r JOIN schools s ON s.id=r.school_id WHERE r.id=? AND r.status='approved'");
$st->bind_param('i', $id);
$st->execute();
$reg = $st->get_result()->fetch_assoc();
if (!$reg) {
    http_response_code(404);
    exit('Not found or not approved');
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
if (!$allowed) {
    http_response_code(403);
    exit('PDF is only available for approved students (or administrators).');
}

$autoload = SMS_ROOT . '/vendor/autoload.php';
if (!is_file($autoload)) {
    http_response_code(500);
    exit('PDF library missing. Run: composer install');
}
require_once $autoload;

use Dompdf\Dompdf;
use Dompdf\Options;

$opts = new Options();
$opts->set('isRemoteEnabled', true);
$dompdf = new Dompdf($opts);

$html = '<html><head><meta charset="utf-8"><style>body{font-family:DejaVu Sans,sans-serif;font-size:12px;color:#111}h1{font-size:18px}table{width:100%;border-collapse:collapse}td{padding:6px;border:1px solid #ccc}</style></head><body>';
$html .= '<h1>Registration certificate</h1>';
$html .= '<table>';
foreach ([
    'Registration code' => $reg['registration_code'],
    'School' => $reg['school_name'],
    'Student' => $reg['first_name'] . ' ' . $reg['last_name'],
    'Email' => $reg['email'],
    'Phone' => $reg['phone'],
    'Level' => $reg['level'],
    'Status' => ucfirst((string) $reg['status']),
    'Parent' => $reg['parent_name'],
    'Parent phone' => $reg['parent_phone'],
    'Submitted' => $reg['created_at'],
] as $k => $v) {
    $html .= '<tr><td><strong>' . htmlspecialchars((string) $k, ENT_QUOTES, 'UTF-8') . '</strong></td><td>' . htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8') . '</td></tr>';
}
$html .= '</table><p style="margin-top:16px;font-size:10px;color:#666">Generated electronically — Multi-School Management System.</p></body></html>';

$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();
$dompdf->stream('registration-' . preg_replace('/[^a-z0-9_-]+/i', '-', (string) $reg['registration_code']) . '.pdf', ['Attachment' => true]);
