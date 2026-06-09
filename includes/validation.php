<?php
declare(strict_types=1);

/**
 * Server-side validation for student (registration) records used by admin APIs.
 */
final class StudentRecordValidator
{
    /** @return array{ok:bool,errors:array<int,string>,data?:array<string,mixed>} */
    public static function validateUpdatePayload(mysqli $conn, int $registrationId, array $in): array
    {
        $errors = [];
        $first = trim((string) ($in['first_name'] ?? ''));
        $last = trim((string) ($in['last_name'] ?? ''));
        $email = trim((string) ($in['email'] ?? ''));
        $phone = trim((string) ($in['phone'] ?? ''));
        $level = trim((string) ($in['level'] ?? ''));
        $parentName = trim((string) ($in['parent_name'] ?? ''));
        $parentPhone = trim((string) ($in['parent_phone'] ?? ''));
        $province = trim((string) ($in['province'] ?? ''));
        $district = trim((string) ($in['district'] ?? ''));
        $sector = trim((string) ($in['sector'] ?? ''));
        $cell = trim((string) ($in['cell'] ?? ''));
        $village = trim((string) ($in['village'] ?? ''));
        $schoolId = (int) ($in['school_id'] ?? 0);

        if (strlen($first) < 2 || strlen($first) > 80) {
            $errors[] = 'First name must be between 2 and 80 characters.';
        } elseif (!preg_match('/^[\p{L}\s\-\']+$/u', $first)) {
            $errors[] = 'First name contains invalid characters.';
        }
        if (strlen($last) < 2 || strlen($last) > 80) {
            $errors[] = 'Last name must be between 2 and 80 characters.';
        } elseif (!preg_match('/^[\p{L}\s\-\']+$/u', $last)) {
            $errors[] = 'Last name contains invalid characters.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'A valid email address is required.';
        } elseif (strlen($email) > 190) {
            $errors[] = 'Email is too long.';
        }
        if ($phone !== '' && (strlen($phone) > 40 || !preg_match('/^[\d\s+\-()]+$/', $phone))) {
            $errors[] = 'Phone format is invalid.';
        }
        if ($level === '' || strlen($level) > 40) {
            $errors[] = 'Level is required (max 40 characters).';
        }
        if (strlen($parentName) > 120) {
            $errors[] = 'Parent name is too long.';
        }
        if ($parentPhone !== '' && (strlen($parentPhone) > 40 || !preg_match('/^[\d\s+\-()]+$/', $parentPhone))) {
            $errors[] = 'Parent phone format is invalid.';
        }
        $loc = [
            'Province' => $province,
            'District' => $district,
            'Sector' => $sector,
            'Cell' => $cell,
            'Village' => $village,
        ];
        foreach ($loc as $label => $v) {
            if (strlen($v) > 80) {
                $errors[] = $label . ' is too long.';
            }
        }
        if ($schoolId <= 0) {
            $errors[] = 'A valid school must be selected.';
        } else {
            $st = $conn->prepare('SELECT id FROM schools WHERE id=? AND is_active=1 LIMIT 1');
            $st->bind_param('i', $schoolId);
            $st->execute();
            if ($st->get_result()->fetch_assoc() === null) {
                $errors[] = 'Selected school is not available.';
            }
        }

        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $st = $conn->prepare('SELECT id FROM registrations WHERE email=? AND id<>? LIMIT 1');
            $st->bind_param('si', $email, $registrationId);
            $st->execute();
            if ($st->get_result()->fetch_assoc()) {
                $errors[] = 'Another registration already uses this email.';
            }
        }

        if ($errors !== []) {
            return ['ok' => false, 'errors' => $errors];
        }

        return [
            'ok' => true,
            'errors' => [],
            'data' => [
                'first_name' => $first,
                'last_name' => $last,
                'email' => $email,
                'phone' => $phone === '' ? null : $phone,
                'level' => $level,
                'parent_name' => $parentName === '' ? null : $parentName,
                'parent_phone' => $parentPhone === '' ? null : $parentPhone,
                'province' => $province === '' ? null : $province,
                'district' => $district === '' ? null : $district,
                'sector' => $sector === '' ? null : $sector,
                'cell' => $cell === '' ? null : $cell,
                'village' => $village === '' ? null : $village,
                'school_id' => $schoolId,
            ],
        ];
    }
}
