<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

$raw  = file_get_contents('php://input');
$data = json_decode(is_string($raw) ? $raw : '', true);

$email    = is_array($data) ? trim((string) ($data['email'] ?? ''))    : '';
$password = is_array($data) ? (string) ($data['password'] ?? '')       : '';

if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['found' => false]);
    exit;
}

// Fetch registration by email
$st = $conn->prepare(
    'SELECT r.id, r.first_name, r.last_name, r.email, r.level,
            r.status, r.registration_code, r.password_hash, r.created_at,
            s.name AS school_name
     FROM registrations r
     JOIN schools s ON s.id = r.school_id
     WHERE r.email = ? LIMIT 1'
);
$st->bind_param('s', $email);
$st->execute();
$row = $st->get_result()->fetch_assoc();

if (!$row) {
    echo json_encode(['found' => false]);
    exit;
}

// Verify password
if (!password_verify($password, (string) $row['password_hash'])) {
    echo json_encode(['found' => false, 'auth_failed' => true]);
    exit;
}

// Build login URL for approved students
$loginUrl = url('student/login.php');

// Send email with Reg Number
$emailSent = false;
$emailError = null;

$to      = (string) $row['email'];
$name    = trim($row['first_name'] . ' ' . $row['last_name']);
$regCode = (string) $row['registration_code'];
$status  = (string) $row['status'];

$subject = 'Your Lycée de Muhura Registration Number';
$body    = "Dear {$name},\r\n\r\n"
         . "Thank you for registering at Lycée de Muhura.\r\n\r\n"
         . "Your Registration Number is:\r\n\r\n"
         . "    {$regCode}\r\n\r\n"
         . "Application Status: " . strtoupper($status) . "\r\n"
         . "School: " . (string) ($row['school_name'] ?? '') . "\r\n"
         . "Level: " . (string) $row['level'] . "\r\n\r\n";

if ($status === 'approved') {
    $body .= "✅ Your application has been APPROVED!\r\n"
           . "You can now log in to the Student Portal using:\r\n"
           . "  • Reg Number: {$regCode}\r\n"
           . "  • Your password\r\n\r\n";
} elseif ($status === 'pending') {
    $body .= "⏳ Your application is currently PENDING review.\r\n"
           . "You will be notified once an administrator approves it.\r\n\r\n";
} else {
    $body .= "❌ Your application status is: " . strtoupper($status) . ".\r\n"
           . "Please contact the school administration for more information.\r\n\r\n";
}

$body .= "---\r\n"
       . "Lycée de Muhura Management System\r\n"
       . "info@lyceedemuhura.rw | +250 788 123 456\r\n";

$headers  = "From: Lycée de Muhura <noreply@lyceedemuhura.rw>\r\n";
$headers .= "Reply-To: info@lyceedemuhura.rw\r\n";
$headers .= "MIME-Version: 1.0\r\n";
$headers .= "Content-Type: text/plain; charset=UTF-8\r\n";

try {
    $emailSent = @mail($to, $subject, $body, $headers);
    if (!$emailSent) {
        $emailError = 'mail() returned false';
    }
} catch (Throwable $ex) {
    $emailError = $ex->getMessage();
}

echo json_encode([
    'found'             => true,
    'auth_failed'       => false,
    'first_name'        => $row['first_name'],
    'last_name'         => $row['last_name'],
    'email'             => $row['email'],
    'level'             => $row['level'],
    'status'            => $row['status'],
    'registration_code' => $regCode,
    'school_name'       => $row['school_name'],
    'created_at'        => $row['created_at'],
    'login_url'         => $loginUrl,
    'email_sent'        => $emailSent,
    'email_error'       => $emailError,
]);
