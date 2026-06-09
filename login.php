<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

if (is_admin()) {
    redirect('admin/index.php');
}
if (is_student()) {
    redirect('student/dashboard.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf'] ?? null)) {
        $error = 'Invalid session. Please refresh the page and try again.';
    } else {
        $identifier = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        if ($identifier === '' || $password === '') {
            $error = 'Please enter your credentials.';
        } else {
            // 1) Administrator (table: admins)
            $stAdmin = $conn->prepare('SELECT id, username, password_hash, full_name FROM admins WHERE username = ? LIMIT 1');
            $stAdmin->bind_param('s', $identifier);
            $stAdmin->execute();
            $admin = $stAdmin->get_result()->fetch_assoc();

            if ($admin && password_verify($password, (string) $admin['password_hash'])) {
                $cols = admin_totp_columns_ready($conn);
                if ($cols) {
                    $st2 = $conn->prepare('SELECT COALESCE(totp_enabled,0) AS totp_enabled, totp_secret FROM admins WHERE id=? LIMIT 1');
                    $st2->bind_param('i', $admin['id']);
                    $st2->execute();
                    $row2 = $st2->get_result()->fetch_assoc();
                    $totpOn = $row2 && (int) ($row2['totp_enabled'] ?? 0) === 1 && !empty($row2['totp_secret']);
                    if ($totpOn) {
                        session_regenerate_id(true);
                        $_SESSION['admin_2fa_pending_id'] = (int) $admin['id'];
                        redirect('admin/verify-2fa.php');
                    }
                }
                session_regenerate_id(true);
                $_SESSION['admin_id'] = (int) $admin['id'];
                $_SESSION['admin_username'] = (string) $admin['username'];
                $_SESSION['admin_name'] = (string) $admin['full_name'];
                redirect('admin/index.php');
            }

            // 2) Student by email (registrations + students)
            if (strpos($identifier, '@') !== false) {
                $st = $conn->prepare(
                    "SELECT st.id AS student_pk, r.first_name, r.last_name, r.password_hash
                     FROM students st
                     JOIN registrations r ON r.id = st.registration_id
                     WHERE r.email = ? AND r.status = 'approved' LIMIT 1"
                );
                $st->bind_param('s', $identifier);
                $st->execute();
                $row = $st->get_result()->fetch_assoc();
                if ($row && password_verify($password, (string) $row['password_hash'])) {
                    session_regenerate_id(true);
                    $_SESSION['student_id'] = (int) $row['student_pk'];
                    $_SESSION['student_name'] = trim((string) $row['first_name'] . ' ' . (string) $row['last_name']);
                    redirect('student/dashboard.php');
                }
                $error = 'Invalid email or password, or your application is not approved yet.';
            } else {
                // 3) Student by registration code (on registrations, not students table)
                $st = $conn->prepare(
                    "SELECT st.id AS student_pk, r.first_name, r.last_name, r.password_hash
                     FROM registrations r
                     INNER JOIN students st ON st.registration_id = r.id
                     WHERE r.registration_code = ? AND r.status = 'approved' LIMIT 1"
                );
                $st->bind_param('s', $identifier);
                $st->execute();
                $row = $st->get_result()->fetch_assoc();
                if ($row && password_verify($password, (string) $row['password_hash'])) {
                    session_regenerate_id(true);
                    $_SESSION['student_id'] = (int) $row['student_pk'];
                    $_SESSION['student_name'] = trim((string) $row['first_name'] . ' ' . (string) $row['last_name']);
                    redirect('student/dashboard.php');
                }
                $error = 'Invalid username or registration code, or account not approved.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — Lycee MS</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600&family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="<?= e(url('assets/css/app.css')) ?>">
    <style>
        body { display: flex; align-items: center; justify-content: center; min-height: 100vh; padding: 1.5rem; }
        .login-container {
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: var(--radius-lg);
            padding: 2rem 2.25rem;
            width: 100%;
            max-width: 440px;
        }
        h1 { font-family: var(--font-display); margin: 0 0 0.35rem; font-size: 1.5rem; }
        .subtitle { color: var(--muted); margin: 0 0 1.25rem; font-size: 0.95rem; }
        .demo-box {
            background: var(--bg-elev);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 0.85rem 1rem;
            margin-top: 1.25rem;
            font-size: 0.85rem;
            color: var(--muted);
        }
        .demo-box strong { color: var(--accent); }
        .links { text-align: center; margin-top: 1.25rem; font-size: 0.9rem; color: var(--muted); }
    </style>
</head>
<body>
    <div class="login-container card">
        <h1><i class="fas fa-right-to-bracket" style="color:var(--accent)"></i> Sign in</h1>
        <p class="subtitle">Admin username, student <strong>email</strong>, or approved <strong>registration code</strong> (e.g. REG-…) plus your password.</p>

        <?php if ($error !== ''): ?>
            <div class="flash flash-err"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post" class="grid" style="gap:0.85rem;margin-top:0.5rem">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <div>
                <label class="label" for="username">Username, email, or registration code</label>
                <input class="input" id="username" name="username" required autocomplete="username" maxlength="190" placeholder="admin / your@email.com / REG-…">
            </div>
            <div>
                <label class="label" for="password">Password</label>
                <input class="input" id="password" name="password" type="password" required autocomplete="current-password">
            </div>
            <button class="btn btn-primary" type="submit"><i class="fas fa-sign-in-alt"></i> Login</button>
        </form>

        <div class="demo-box">
            <div style="margin-bottom:0.35rem;font-weight:600;color:var(--fg)">After importing <code style="font-size:0.8rem">database/install.sql</code></div>
            <div><strong>Admin:</strong> <code>admin</code> / <code>admin123</code> — or use <a href="<?= e(url('admin/login.php')) ?>">admin login</a> with 2FA.</div>
            <div style="margin-top:0.5rem"><strong>Student:</strong> use the email and password from your approved registration, or your registration code as the username.</div>
        </div>

        <div class="links">
            <a href="<?= e(url('student/login.php')) ?>">Student portal (email only)</a>
            · <a href="<?= e(url('index.php')) ?>">Home</a>
            · <a href="<?= e(url('register.php')) ?>">Register</a>
        </div>
    </div>
</body>
</html>
