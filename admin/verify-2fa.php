<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/includes/Totp.php';

$pending = (int) ($_SESSION['admin_2fa_pending_id'] ?? 0);
if ($pending <= 0) {
    redirect('admin/login.php');
}

$cols = admin_totp_columns_ready($conn);
if (!$cols) {
    unset($_SESSION['admin_2fa_pending_id']);
    redirect('admin/login.php');
}

$st = $conn->prepare('SELECT id, username, full_name, totp_secret, totp_recovery_hashes FROM admins WHERE id=? LIMIT 1');
$st->bind_param('i', $pending);
$st->execute();
$admin = $st->get_result()->fetch_assoc();
if (!$admin || empty($admin['totp_secret'])) {
    unset($_SESSION['admin_2fa_pending_id']);
    redirect('admin/login.php');
}

$error = '';

function totp_verify_recovery(mysqli $conn, int $adminId, string $plain): bool
{
    $st = $conn->prepare('SELECT totp_recovery_hashes FROM admins WHERE id=? LIMIT 1');
    $st->bind_param('i', $adminId);
    $st->execute();
    $row = $st->get_result()->fetch_assoc();
    $json = (string) ($row['totp_recovery_hashes'] ?? '');
    if ($json === '') {
        return false;
    }
    /** @var mixed $arr */
    $arr = json_decode($json, true);
    if (!is_array($arr)) {
        return false;
    }
    $norm = strtoupper(preg_replace('/[^A-Z0-9]/', '', $plain) ?? '');
    if (strlen($norm) < 8) {
        return false;
    }
    $remaining = [];
    $matched = false;
    foreach ($arr as $h) {
        if (!is_string($h)) {
            continue;
        }
        if (!$matched && password_verify($norm, $h)) {
            $matched = true;
            continue;
        }
        $remaining[] = $h;
    }
    if (!$matched) {
        return false;
    }
    $newJson = json_encode($remaining, JSON_THROW_ON_ERROR);
    $up = $conn->prepare('UPDATE admins SET totp_recovery_hashes=? WHERE id=?');
    $up->bind_param('si', $newJson, $adminId);
    $up->execute();
    return true;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf'] ?? null)) {
        $error = 'Invalid session. Please try again.';
    } else {
        $code = trim((string) ($_POST['code'] ?? ''));
        $secret = (string) $admin['totp_secret'];
        $ok = Totp::verify($secret, $code);
        if (!$ok) {
            $recovery = trim((string) ($_POST['recovery'] ?? ''));
            if ($recovery !== '') {
                $ok = totp_verify_recovery($conn, $pending, $recovery);
            }
        }
        if ($ok) {
            session_regenerate_id(true);
            $_SESSION['admin_id'] = (int) $admin['id'];
            $_SESSION['admin_username'] = (string) $admin['username'];
            $_SESSION['admin_name'] = (string) $admin['full_name'];
            unset($_SESSION['admin_2fa_pending_id']);
            redirect('admin/index.php');
        }
        $error = 'Invalid authentication code.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Two-factor authentication</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;600;700&family=Playfair+Display:wght@600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(url('assets/css/app.css')) ?>">
    <style>
        body { display: grid; place-items: center; min-height: 100vh; padding: 1.5rem; }
        .box { width: min(440px, 100%); }
    </style>
</head>
<body>
<div class="box card">
    <h1 style="font-family:var(--font-display);margin-top:0">Verify your identity</h1>
    <p style="color:var(--muted);margin-top:0">Enter the 6-digit code from your authenticator app. If you cannot access the app, use a one-time recovery code instead.</p>
    <?php if ($error): ?><div class="flash flash-err"><?= e($error) ?></div><?php endif; ?>
    <form method="post" class="grid" style="gap:0.85rem;margin-top:1rem">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <div>
            <label class="label" for="code">Authenticator code</label>
            <input class="input" id="code" name="code" inputmode="numeric" pattern="[0-9]*" autocomplete="one-time-code" maxlength="8" placeholder="123456">
        </div>
        <div>
            <label class="label" for="recovery">Recovery code (optional)</label>
            <input class="input" id="recovery" name="recovery" autocomplete="off" placeholder="One-time backup code">
        </div>
        <button class="btn btn-primary" type="submit">Continue</button>
    </form>
    <p style="margin-bottom:0"><a href="<?= e(url('admin/logout.php')) ?>">Cancel and sign out</a></p>
</div>
</body>
</html>
