<?php
declare(strict_types=1);

/**
 * Draft row for the public registration form (autosave). Passwords are never stored.
 */
function registration_drafts_ensure_table(mysqli $conn): bool
{
    static $done = null;
    if ($done !== null) {
        return $done;
    }
    try {
        $conn->query(
            'CREATE TABLE IF NOT EXISTS registration_drafts (
                session_id VARCHAR(128) NOT NULL,
                form_data MEDIUMTEXT NOT NULL,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (session_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
        $done = true;
    } catch (Throwable $e) {
        $done = false;
    }
    return $done;
}

function registration_draft_load(mysqli $conn, string $sessionId): ?array
{
    if ($sessionId === '' || !registration_drafts_ensure_table($conn)) {
        return null;
    }
    $st = $conn->prepare('SELECT form_data FROM registration_drafts WHERE session_id = ? LIMIT 1');
    $st->bind_param('s', $sessionId);
    $st->execute();
    $row = $st->get_result()->fetch_assoc();
    if (!$row) {
        return null;
    }
    $data = json_decode((string) $row['form_data'], true);
    return is_array($data) ? $data : null;
}

function registration_draft_delete(mysqli $conn, string $sessionId): void
{
    if ($sessionId === '' || !registration_drafts_ensure_table($conn)) {
        return;
    }
    $st = $conn->prepare('DELETE FROM registration_drafts WHERE session_id = ?');
    $st->bind_param('s', $sessionId);
    $st->execute();
}
