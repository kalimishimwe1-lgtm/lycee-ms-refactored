<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');

require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/includes/validation.php';

function json_out(array $a, int $code = 200): void
{
    http_response_code($code);
    echo json_encode($a, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    exit;
}

if (!is_admin()) {
    json_out(['ok' => false, 'error' => 'Unauthorized'], 401);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(['ok' => false, 'error' => 'Method not allowed'], 405);
}

$raw = file_get_contents('php://input');
$data = [];
if (is_string($raw) && $raw !== '') {
    try {
        $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        if (is_array($decoded)) {
            $data = $decoded;
        }
    } catch (Throwable $e) {
        json_out(['ok' => false, 'error' => 'Invalid JSON body'], 400);
    }
}

$csrf = (string) ($data['csrf'] ?? $_POST['csrf'] ?? '');
if (!csrf_verify($csrf)) {
    json_out(['ok' => false, 'error' => 'Invalid CSRF token'], 403);
}

$action = (string) ($data['action'] ?? '');

try {
    if ($action === 'list') {
        $sql = "SELECT r.id AS registration_id, r.registration_code, r.first_name, r.last_name, r.email, r.phone, r.level,
                       r.parent_name, r.parent_phone, r.province, r.district, r.sector, r.cell, r.village, r.status,
                       r.school_id, s.name AS school_name, st.id AS student_id
                FROM registrations r
                JOIN schools s ON s.id = r.school_id
                LEFT JOIN students st ON st.registration_id = r.id
                WHERE r.status = 'approved'
                ORDER BY r.created_at DESC";
        $rows = $conn->query($sql)->fetch_all(MYSQLI_ASSOC);
        json_out(['ok' => true, 'students' => $rows]);
    }

    if ($action === 'update') {
        $registrationId = (int) ($data['registration_id'] ?? 0);
        if ($registrationId <= 0) {
            json_out(['ok' => false, 'error' => 'Invalid registration id'], 400);
        }
        $st = $conn->prepare("SELECT id, status FROM registrations WHERE id=? LIMIT 1");
        $st->bind_param('i', $registrationId);
        $st->execute();
        $row = $st->get_result()->fetch_assoc();
        if (!$row || (string) $row['status'] !== 'approved') {
            json_out(['ok' => false, 'error' => 'Only approved registrations can be edited here.'], 400);
        }
        $v = StudentRecordValidator::validateUpdatePayload($conn, $registrationId, $data);
        if (!$v['ok']) {
            json_out(['ok' => false, 'errors' => $v['errors']], 422);
        }
        $d = $v['data'];
        assert(is_array($d));
        $upd = $conn->prepare('UPDATE registrations SET first_name=?, last_name=?, email=?, phone=?, level=?, parent_name=?, parent_phone=?, province=?, district=?, sector=?, cell=?, village=?, school_id=? WHERE id=?');
        $upd->bind_param(
            'ssssssssssssii',
            $d['first_name'],
            $d['last_name'],
            $d['email'],
            $d['phone'],
            $d['level'],
            $d['parent_name'],
            $d['parent_phone'],
            $d['province'],
            $d['district'],
            $d['sector'],
            $d['cell'],
            $d['village'],
            $d['school_id'],
            $registrationId
        );
        $upd->execute();
        $sel = $conn->prepare("SELECT r.id AS registration_id, r.registration_code, r.first_name, r.last_name, r.email, r.phone, r.level,
                r.parent_name, r.parent_phone, r.province, r.district, r.sector, r.cell, r.village, r.status,
                r.school_id, s.name AS school_name, st.id AS student_id
                FROM registrations r
                JOIN schools s ON s.id = r.school_id
                LEFT JOIN students st ON st.registration_id = r.id
                WHERE r.id=? LIMIT 1");
        $sel->bind_param('i', $registrationId);
        $sel->execute();
        $one = $sel->get_result()->fetch_assoc();
        json_out(['ok' => true, 'student' => $one]);
    }

    if ($action === 'delete') {
        $registrationId = (int) ($data['registration_id'] ?? 0);
        if ($registrationId <= 0) {
            json_out(['ok' => false, 'error' => 'Invalid registration id'], 400);
        }
        $st = $conn->prepare('DELETE FROM registrations WHERE id=?');
        $st->bind_param('i', $registrationId);
        $st->execute();
        if ($st->affected_rows === 0) {
            json_out(['ok' => false, 'error' => 'Record not found or already removed.'], 404);
        }
        json_out(['ok' => true, 'deleted_id' => $registrationId]);
    }

    if ($action === 'remove_portal') {
        $studentId = (int) ($data['student_id'] ?? 0);
        if ($studentId <= 0) {
            json_out(['ok' => false, 'error' => 'Invalid student id'], 400);
        }
        $st = $conn->prepare('DELETE FROM students WHERE id=?');
        $st->bind_param('i', $studentId);
        $st->execute();
        if ($st->affected_rows === 0) {
            json_out(['ok' => false, 'error' => 'Portal row not found.'], 404);
        }
        json_out(['ok' => true, 'removed_student_id' => $studentId]);
    }

    json_out(['ok' => false, 'error' => 'Unknown action'], 400);
} catch (Throwable $e) {
    json_out(['ok' => false, 'error' => 'Server error'], 500);
}
