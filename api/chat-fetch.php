<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');

require_once dirname(__DIR__) . '/includes/bootstrap.php';

function out(array $a): void
{
    echo json_encode($a);
    exit;
}

$key = trim((string) ($_GET['conversation_key'] ?? ''));
$sinceId = max(0, (int) ($_GET['since_id'] ?? 0));

if (is_admin()) {
    if ($key === '') {
        out(['ok' => true, 'messages' => [], 'conversation_key' => '', 'max_id' => 0]);
    }
} elseif (is_student()) {
    $key = 's:' . (int) $_SESSION['student_id'];
} else {
    $key = 'v:' . ensure_chat_visitor_token();
}

if ($sinceId > 0) {
    $st = $conn->prepare('SELECT id, sender_type, sender_name, body, created_at FROM messages WHERE conversation_key=? AND id > ? ORDER BY id ASC LIMIT 120');
    $st->bind_param('si', $key, $sinceId);
} else {
    $st = $conn->prepare('SELECT id, sender_type, sender_name, body, created_at FROM messages WHERE conversation_key=? ORDER BY created_at ASC LIMIT 300');
    $st->bind_param('s', $key);
}
$st->execute();
$rows = $st->get_result()->fetch_all(MYSQLI_ASSOC);
$maxId = 0;
foreach ($rows as $r) {
    $maxId = max($maxId, (int) ($r['id'] ?? 0));
}
out(['ok' => true, 'messages' => $rows, 'conversation_key' => $key, 'max_id' => $maxId]);
