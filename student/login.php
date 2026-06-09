<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/bootstrap.php';

// Already logged in → go straight to student dashboard
if (is_student()) {
    redirect('student/student_dashboard.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf'] ?? null)) {
        $error = 'Invalid session. Please refresh and try again.';
    } else {
        $regNumber = strtoupper(trim((string) ($_POST['reg_number'] ?? '')));
        $password  = (string) ($_POST['password'] ?? '');

        // ── Programmatic default-password check: password '12345' (backend only, never shown in UI) ──
        // Lookup approved student by registration_code
        $st = $conn->prepare(
            "SELECT st.id AS student_pk, r.first_name, r.last_name, r.email,
                    r.password_hash, r.registration_code, r.status
             FROM students st
             JOIN registrations r ON r.id = st.registration_id
             WHERE r.registration_code = ?
             LIMIT 1"
        );
        $st->bind_param('s', $regNumber);
        $st->execute();
        $row = $st->get_result()->fetch_assoc();

        if ($row) {
            // Account must be approved to log in
            if ((string) $row['status'] !== 'approved') {
                $error = 'Your account is not yet approved. Please wait for admin confirmation.';
            } elseif (password_verify($password, (string) $row['password_hash'])) {
                // ── Successful login ──
                session_regenerate_id(true);
                $_SESSION['student_id']    = (int) $row['student_pk'];
                $_SESSION['student_name']  = trim($row['first_name'] . ' ' . $row['last_name']);
                $_SESSION['student_email'] = (string) $row['email'];

                // Immediate redirect to student_dashboard.php
                redirect('student/student_dashboard.php');
            } else {
                $error = 'Invalid Registration Number or password.';
            }
        } else {
            $error = 'Invalid Registration Number or password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Portal Login — Lycée de Muhura</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&family=DM+Sans:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="<?= e(url('assets/css/app.css')) ?>">
    <style>
    body { display: grid; place-items: center; min-height: 100vh; padding: 1.5rem; background: linear-gradient(135deg, #0f2e2e, #1a4a4a); }
    .box { width: min(460px, 100%); background: #fff; border-radius: 24px; overflow: hidden; box-shadow: 0 20px 60px rgba(0,0,0,.4); }
    .box-header { background: linear-gradient(135deg, #c9a84c, #b8922e); padding: 28px; text-align: center; }
    .box-header h1 { font-family: 'Playfair Display', serif; color: #1e3c3c; font-size: 1.6rem; margin: 8px 0 0; }
    .box-header p  { color: #1e3c3c; opacity: .8; font-size: .88rem; margin: 6px 0 0; }
    .box-body  { padding: 30px; }
    .label  { display: block; font-weight: 600; color: #1e3c3c; margin-bottom: 6px; font-size: .9rem; }
    .input  { width: 100%; padding: 12px 14px; border: 2px solid #e5e7eb; border-radius: 12px; font-size: .95rem; font-family: inherit; transition: border-color .2s; }
    .input:focus { outline: none; border-color: #c9a84c; }
    .btn-login { width: 100%; background: linear-gradient(135deg, #c9a84c, #b8922e); color: #1e3c3c; border: none; padding: 13px; border-radius: 12px; font-weight: 700; font-size: 1rem; cursor: pointer; margin-top: 18px; transition: opacity .2s; }
    .btn-login:hover { opacity: .9; }
    .flash-err  { background: #fee2e2; color: #991b1b; border-radius: 10px; padding: 12px 14px; margin-bottom: 16px; font-size: .9rem; }
    .hint-box   { background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 10px; padding: 12px 14px; font-size: .83rem; color: #1e40af; margin-bottom: 18px; }
    .links { text-align: center; margin-top: 18px; font-size: .87rem; color: #666; }
    .links a { color: #c9a84c; text-decoration: none; font-weight: 600; }
    .links a:hover { text-decoration: underline; }
    </style>
</head>
<body>
<div class="box">
    <div class="box-header">
        <svg width="44" viewBox="0 0 100 100">
            <path d="M50 5 L90 20 L90 55 Q90 85 50 97 Q10 85 10 55 L10 20 Z" fill="none" stroke="#1e3c3c" stroke-width="2.5"/>
        </svg>
        <h1><i class="fas fa-graduation-cap"></i> Student Portal</h1>
        <p>Sign in with your Registration Number and password</p>
    </div>
    <div class="box-body">
        <div class="hint-box">
            <i class="fas fa-info-circle"></i>
            <strong>Login credentials:</strong><br>
            &bull; <strong>Registration Number</strong> — sent to your email after registration (e.g. LYC/2025/XXXXXX)<br>
            &bull; <strong>Password</strong> — your assigned default password<br>
            <small>Check <a href="<?= e(url('student-status.php')) ?>" style="color:#1e40af">Check Status</a> if you need your Reg Number re-sent.</small>
        </div>

        <?php if ($error): ?>
            <div class="flash-err"><i class="fas fa-triangle-exclamation"></i> <?= e($error) ?></div>
        <?php endif; ?>

        <form method="post" autocomplete="off">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

            <div style="margin-bottom:16px">
                <label class="label" for="reg"><i class="fas fa-id-card"></i> Registration Number</label>
                <!-- No value pre-fill, no placeholder that reveals default password -->
                <input class="input" id="reg" name="reg_number" required
                       autocomplete="username"
                       placeholder="e.g. LYC/2025/A1B2C3"
                       style="text-transform:uppercase"
                       value="<?= e(strtoupper((string)($_POST['reg_number']??''))) ?>">
            </div>

            <div style="margin-bottom:4px">
                <label class="label" for="pw"><i class="fas fa-lock"></i> Password</label>
                <!-- Password field: no default value, no placeholder hinting at "12345" — validated only on backend -->
                <input class="input" id="pw" name="password" type="password" required
                       autocomplete="current-password">
            </div>

            <button class="btn-login" type="submit">
                <i class="fas fa-arrow-right-to-bracket"></i> Sign In → Dashboard
            </button>
        </form>

        <div class="links">
            <a href="<?= e(url('student-status.php')) ?>"><i class="fas fa-search"></i> Check Status</a>
            &nbsp;·&nbsp;
            <a href="<?= e(url('register.php')) ?>">Register</a>
            &nbsp;·&nbsp;
            <a href="<?= e(url('index.php')) ?>">Home</a>
        </div>
    </div>
</div>
</body>
</html>
