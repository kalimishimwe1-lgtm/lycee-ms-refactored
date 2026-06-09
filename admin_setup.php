<?php
/**
 * admin_setup.php  —  One-time Admin Credential Setup / Reset
 *
 * HOW TO USE:
 *   1. Upload to your server root (same folder as index.php).
 *   2. Visit: https://yoursite.com/lycee-ms/admin_setup.php
 *   3. Use the "Create / Reset" action for username=lycee, password=lycee123
 *   4. DELETE this file from the server immediately after use.
 *
 * ADMIN CREDENTIALS (as specified):
 *   Username : lycee
 *   Password : lycee123
 */
declare(strict_types=1);

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'lycee_ms');

$message = '';
$msgType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action   = $_POST['action']   ?? '';
    $username = trim((string)($_POST['username'] ?? 'lycee'));
    $password = (string)($_POST['password'] ?? '');
    $fullname = trim((string)($_POST['fullname'] ?? 'System Administrator'));
    $email    = trim((string)($_POST['email']    ?? 'admin@lyceemuhura.edu.rw'));

    if (strlen($username) < 3) { $message = 'Username must be at least 3 characters.'; $msgType = 'error'; }
    elseif (strlen($password) < 6) { $message = 'Password must be at least 6 characters.'; $msgType = 'error'; }
    else {
        try {
            mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
            $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
            $conn->set_charset('utf8mb4');
            $hash = password_hash($password, PASSWORD_DEFAULT);

            if ($action === 'create') {
                $st = $conn->prepare('INSERT IGNORE INTO admins (username, password_hash, full_name, email) VALUES (?,?,?,?)');
                $st->bind_param('ssss', $username, $hash, $fullname, $email);
                $st->execute();
                $message = $st->affected_rows > 0
                    ? "✅ Admin <strong>{$username}</strong> created successfully!"
                    : "⚠️ Username <strong>{$username}</strong> already exists — use Reset instead.";
                $msgType = $st->affected_rows > 0 ? 'success' : 'warn';
            } elseif ($action === 'reset') {
                $st = $conn->prepare('UPDATE admins SET password_hash=?, full_name=?, email=? WHERE username=?');
                $st->bind_param('ssss', $hash, $fullname, $email, $username);
                $st->execute();
                $message = $st->affected_rows > 0
                    ? "✅ Password for <strong>{$username}</strong> has been reset!"
                    : "❌ No admin found with username <strong>{$username}</strong> — use Create first.";
                $msgType = $st->affected_rows > 0 ? 'success' : 'error';
            }
        } catch (Throwable $ex) {
            $message = '❌ DB Error: ' . htmlspecialchars($ex->getMessage());
            $msgType = 'error';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin Setup — Lycée de Muhura</title>
<style>
body{font-family:sans-serif;background:#0f2e2e;display:flex;justify-content:center;align-items:center;min-height:100vh;padding:2rem}
.box{background:#fff;border-radius:20px;padding:32px;width:min(460px,100%);box-shadow:0 10px 40px rgba(0,0,0,.5)}
h2{color:#1e3c3c;font-size:1.4rem;margin-bottom:6px}
p.sub{color:#777;font-size:.85rem;margin-bottom:20px}
label{display:block;font-weight:600;color:#1e3c3c;margin-bottom:5px;font-size:.88rem}
input{width:100%;padding:10px 12px;border:2px solid #e5e7eb;border-radius:10px;font-size:.95rem;margin-bottom:14px}
input:focus{outline:none;border-color:#c9a84c}
.btns{display:flex;gap:10px;margin-top:6px}
button{flex:1;padding:11px;border:none;border-radius:10px;font-weight:700;cursor:pointer;font-size:.92rem}
.btn-create{background:#1e3c3c;color:#c9a84c}
.btn-reset{background:#c9a84c;color:#1e3c3c}
.msg{padding:12px 14px;border-radius:10px;margin-bottom:16px;font-size:.9rem}
.success{background:#d1fae5;color:#065f46}
.error{background:#fee2e2;color:#991b1b}
.warn{background:#fef9e6;color:#92400e}
.warn-box{background:#fff3cd;border:1px solid #ffc107;border-radius:10px;padding:12px 14px;font-size:.82rem;color:#7a5200;margin-top:18px}
</style>
</head>
<body>
<div class="box">
    <h2>🛠 Admin Setup — Lycée de Muhura</h2>
    <p class="sub">Create or reset the admin account. <strong>Delete this file after use.</strong></p>

    <?php if ($message && $message !== 'list'): ?>
        <div class="msg <?= htmlspecialchars($msgType) ?>"><?= $message ?></div>
    <?php endif; ?>

    <form method="post">
        <label>Username</label>
        <input type="text" name="username" value="lycee" required>

        <label>Password</label>
        <input type="password" name="password" placeholder="lycee123" required>

        <label>Full Name</label>
        <input type="text" name="fullname" value="System Administrator">

        <label>Email</label>
        <input type="email" name="email" value="admin@lyceemuhura.edu.rw">

        <div class="btns">
            <button type="submit" name="action" value="create" class="btn-create">Create</button>
            <button type="submit" name="action" value="reset"  class="btn-reset">Reset Password</button>
        </div>
    </form>

    <div class="warn-box">
        ⚠️ <strong>Security:</strong> Delete <code>admin_setup.php</code> from the server immediately after creating the admin account.
    </div>
</div>
</body>
</html>
