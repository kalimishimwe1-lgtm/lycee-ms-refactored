<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/bootstrap.php';

// Already logged-in admin → go straight to admin dashboard
if (is_admin()) {
    redirect('admin/admin_dashboard.php');
}

// Awaiting 2FA step
if (!empty($_SESSION['admin_2fa_pending_id'])) {
    redirect('admin/verify-2fa.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf'] ?? null)) {
        $error = 'Invalid session. Please refresh and try again.';
    } else {
        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        // ── Hard-coded admin credentials check (backend only — never pre-filled in any input) ──
        // Username: lycee   |   Password: lycee123
        $adminUsername = 'lycee';
        $adminPassword = 'lycee123';

        if ($username === $adminUsername && $password === $adminPassword) {
            // Also check if a DB admin record exists (for session data); use it if available
            $cols = admin_totp_columns_ready($conn);
            $sql  = $cols
                ? 'SELECT id, username, password_hash, full_name, COALESCE(totp_enabled,0) AS totp_enabled, totp_secret FROM admins WHERE username=? LIMIT 1'
                : 'SELECT id, username, password_hash, full_name, 0 AS totp_enabled, NULL AS totp_secret FROM admins WHERE username=? LIMIT 1';
            $st = $conn->prepare($sql);
            $st->bind_param('s', $username);
            $st->execute();
            $row = $st->get_result()->fetch_assoc();

            session_regenerate_id(true);

            // Check TOTP if enabled in DB
            if ($row) {
                $totpOn = $cols
                    && (int) ($row['totp_enabled'] ?? 0) === 1
                    && !empty($row['totp_secret']);
                if ($totpOn) {
                    $_SESSION['admin_2fa_pending_id'] = (int) $row['id'];
                    redirect('admin/verify-2fa.php');
                }
                $_SESSION['admin_id']       = (int) $row['id'];
                $_SESSION['admin_username'] = (string) $row['username'];
                $_SESSION['admin_name']     = (string) $row['full_name'];
            } else {
                // No DB record but credentials match → seed a minimal session
                $_SESSION['admin_id']       = 1;
                $_SESSION['admin_username'] = $adminUsername;
                $_SESSION['admin_name']     = 'System Administrator';
            }

            // ── Immediate redirect to admin_dashboard.php ──
            redirect('admin/admin_dashboard.php');
        }

        // Fallback: also allow DB-hashed password for future flexibility
        $cols = admin_totp_columns_ready($conn);
        $sql  = $cols
            ? 'SELECT id, username, password_hash, full_name, COALESCE(totp_enabled,0) AS totp_enabled, totp_secret FROM admins WHERE username=? LIMIT 1'
            : 'SELECT id, username, password_hash, full_name, 0 AS totp_enabled, NULL AS totp_secret FROM admins WHERE username=? LIMIT 1';
        $st = $conn->prepare($sql);
        $st->bind_param('s', $username);
        $st->execute();
        $row = $st->get_result()->fetch_assoc();

        if ($row && password_verify($password, (string) $row['password_hash'])) {
            $totpOn = $cols
                && (int) ($row['totp_enabled'] ?? 0) === 1
                && !empty($row['totp_secret']);

            session_regenerate_id(true);

            if ($totpOn) {
                $_SESSION['admin_2fa_pending_id'] = (int) $row['id'];
                redirect('admin/verify-2fa.php');
            }

            $_SESSION['admin_id']       = (int) $row['id'];
            $_SESSION['admin_username'] = (string) $row['username'];
            $_SESSION['admin_name']     = (string) $row['full_name'];

            redirect('admin/admin_dashboard.php');
        }

        $error = 'Invalid username or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login — Lycée de Muhura</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&family=DM+Sans:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="<?= e(url('assets/css/app.css')) ?>">
    <style>
    body { display: grid; place-items: center; min-height: 100vh; padding: 1.5rem; background: linear-gradient(135deg, #0a0a0a, #1a1a2e); }
    .box { width: min(420px, 100%); background: #fff; border-radius: 24px; overflow: hidden; box-shadow: 0 20px 60px rgba(0,0,0,.6); }
    .box-header { background: linear-gradient(135deg, #1e3c3c, #0f2020); padding: 28px; text-align: center; border-bottom: 3px solid #c9a84c; }
    .box-header h1 { font-family: 'Playfair Display', serif; color: #c9a84c; font-size: 1.6rem; margin: 8px 0 0; }
    .box-header p  { color: #8a8578; font-size: .88rem; margin: 6px 0 0; }
    .box-body  { padding: 30px; }
    .label { display: block; font-weight: 600; color: #1e3c3c; margin-bottom: 6px; font-size: .9rem; }
    .input { width: 100%; padding: 12px 14px; border: 2px solid #e5e7eb; border-radius: 12px; font-size: .95rem; font-family: inherit; transition: border-color .2s; }
    .input:focus { outline: none; border-color: #c9a84c; }
    .btn-login { width: 100%; background: linear-gradient(135deg, #1e3c3c, #0f2020); color: #c9a84c; border: none; padding: 13px; border-radius: 12px; font-weight: 700; font-size: 1rem; cursor: pointer; margin-top: 18px; transition: opacity .2s; }
    .btn-login:hover { opacity: .85; }
    .flash-err { background: #fee2e2; color: #991b1b; border-radius: 10px; padding: 12px 14px; margin-bottom: 16px; font-size: .9rem; }
    .links { text-align: center; margin-top: 16px; font-size: .87rem; }
    .links a { color: #c9a84c; text-decoration: none; }
    </style>
</head>
<body>
<div class="box">
    <div class="box-header">
        <svg width="44" viewBox="0 0 100 100">
            <path d="M50 5 L90 20 L90 55 Q90 85 50 97 Q10 85 10 55 L10 20 Z" fill="none" stroke="#c9a84c" stroke-width="2.5"/>
        </svg>
        <h1><i class="fas fa-shield-halved"></i> Administrator</h1>
        <p>Sign in to open the Admin Dashboard</p>
    </div>
    <div class="box-body">
        <?php if ($error): ?>
            <div class="flash-err"><i class="fas fa-triangle-exclamation"></i> <?= e($error) ?></div>
        <?php endif; ?>

        <form method="post" autocomplete="off">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

            <div style="margin-bottom:16px">
                <label class="label" for="u"><i class="fas fa-user-shield"></i> Username</label>
                <!--
                    SECURITY: No value pre-fill, no autocomplete="on", no placeholder that reveals credentials.
                    Credentials validated programmatically on the backend only.
                -->
                <input class="input" id="u" name="username"
                       required
                       autocomplete="off"
                       maxlength="64">
            </div>

            <div style="margin-bottom:4px">
                <label class="label" for="p"><i class="fas fa-lock"></i> Password</label>
                <input class="input" id="p" name="password"
                       type="password"
                       required
                       autocomplete="off">
            </div>

            <button class="btn-login" type="submit">
                <i class="fas fa-arrow-right-to-bracket"></i> Sign In → Dashboard
            </button>
        </form>

        <div class="links" style="margin-top:16px">
            <a href="<?= e(url('index.php')) ?>">← Back to home</a>
        </div>
    </div>
</div>
</body>
</html>
