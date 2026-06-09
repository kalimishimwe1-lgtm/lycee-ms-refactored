<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');

require_once dirname(__DIR__) . '/includes/bootstrap.php';

function out(array $a): void
{
    echo json_encode($a);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    out(['ok' => false, 'error' => 'Invalid method']);
}
if (!csrf_verify($_POST['csrf'] ?? null)) {
    out(['ok' => false, 'error' => 'Invalid session']);
}

$body = trim((string) ($_POST['body'] ?? ''));
if ($body === '') {
    out(['ok' => false, 'error' => 'Message is empty']);
}
if (mb_strlen($body) > 4000) {
    out(['ok' => false, 'error' => 'Message is too long (maximum 4000 characters).']);
}

if (is_admin()) {
    $key = trim((string) ($_POST['conversation_key'] ?? ''));
    $name = trim((string) ($_POST['sender_name'] ?? 'Administrator'));
    if (mb_strlen($name) > 120) {
        out(['ok' => false, 'error' => 'Display name is too long.']);
    }
    if ($key === '') {
        out(['ok' => false, 'error' => 'Missing conversation']);
    }
    $aid = (int) $_SESSION['admin_id'];
    $st = $conn->prepare("INSERT INTO messages (conversation_key, school_id, sender_type, sender_name, visitor_token, student_id, admin_id, body, is_read_by_admin) VALUES (?,NULL,'admin',?,NULL,NULL,?,?,1)");
    $st->bind_param('ssis', $key, $name, $aid, $body);
    $st->execute();
    out(['ok' => true]);
}

if (is_student()) {
    $sid = (int) $_SESSION['student_id'];
    $name = trim((string) ($_SESSION['student_name'] ?? 'Student'));
    $key = 's:' . $sid;
    $st = $conn->prepare("INSERT INTO messages (conversation_key, school_id, sender_type, sender_name, visitor_token, student_id, admin_id, body, is_read_by_admin) VALUES (?,NULL,'student',?,NULL,?,NULL,?,0)");
    $st->bind_param('ssis', $key, $name, $sid, $body);
    $st->execute();
    out(['ok' => true]);
}

$tok = ensure_chat_visitor_token();
$key = 'v:' . $tok;
$name = trim((string) ($_POST['sender_name'] ?? ''));
if ($name === '') {
    out(['ok' => false, 'error' => 'Please enter your name']);
}
if (mb_strlen($name) < 2 || mb_strlen($name) > 120) {
    out(['ok' => false, 'error' => 'Please enter a name between 2 and 120 characters.']);
}
if (!preg_match('/^[\p{L}\p{N}\s\-\'.]+$/u', $name)) {
    out(['ok' => false, 'error' => 'Name contains unsupported characters.']);
}
$st = $conn->prepare("INSERT INTO messages (conversation_key, school_id, sender_type, sender_name, visitor_token, student_id, admin_id, body, is_read_by_admin) VALUES (?,NULL,'visitor',?,?,NULL,NULL,?,0)");
$st->bind_param('ssss', $key, $name, $tok, $body);
$st->execute();
out(['ok' => true]);
