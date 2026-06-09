<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');

require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/includes/registration_drafts.php';

function out(array $a, int $code = 200): void
{
    http_response_code($code);
    echo json_encode($a);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    out(['ok' => false, 'error' => 'Method not allowed'], 405);
}

$raw = file_get_contents('php://input');
$data = [];
if (is_string($raw) && $raw !== '') {
    $decoded = json_decode($raw, true);
    if (is_array($decoded)) {
        $data = $decoded;
    }
}

if (!csrf_verify($data['csrf'] ?? null)) {
    out(['ok' => false, 'error' => 'Invalid session'], 403);
}

$sid = session_id();
if ($sid === '') {
    out(['ok' => false, 'error' => 'No session'], 400);
}

if (!registration_drafts_ensure_table($conn)) {
    out(['ok' => false, 'error' => 'Draft storage unavailable'], 500);
}

$trim = static function (string $s, int $max): string {
    $s = trim($s);
    if (strlen($s) > $max) {
        $s = substr($s, 0, $max);
    }
    return $s;
};

$payload = [
    'school_id' => (int) ($data['school_id'] ?? 0),
    'first_name' => $trim((string) ($data['first_name'] ?? ''), 80),
    'last_name' => $trim((string) ($data['last_name'] ?? ''), 80),
    'email' => $trim((string) ($data['email'] ?? ''), 190),
    'phone' => $trim((string) ($data['phone'] ?? ''), 40),
    'level' => $trim((string) ($data['level'] ?? ''), 40),
    'parent_name' => $trim((string) ($data['parent_name'] ?? ''), 120),
    'parent_phone' => $trim((string) ($data['parent_phone'] ?? ''), 40),
    'province' => $trim((string) ($data['province'] ?? ''), 80),
    'district' => $trim((string) ($data['district'] ?? ''), 80),
    'sector' => $trim((string) ($data['sector'] ?? ''), 80),
    'cell' => $trim((string) ($data['cell'] ?? ''), 80),
    'village' => $trim((string) ($data['village'] ?? ''), 80),
];

$json = json_encode($payload, JSON_THROW_ON_ERROR);
if (strlen($json) > 65535) {
    out(['ok' => false, 'error' => 'Draft too large'], 413);
}

$st = $conn->prepare(
    'INSERT INTO registration_drafts (session_id, form_data) VALUES (?, ?)
     ON DUPLICATE KEY UPDATE form_data = VALUES(form_data), updated_at = CURRENT_TIMESTAMP'
);
$st->bind_param('ss', $sid, $json);
$st->execute();

out(['ok' => true, 'saved_at' => date('H:i:s')]);
