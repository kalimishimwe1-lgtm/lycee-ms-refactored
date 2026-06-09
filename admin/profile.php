<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/includes/Totp.php';
require_admin();
$aid = (int) $_SESSION['admin_id'];
$totpReady = admin_totp_columns_ready($conn);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_verify($_POST['csrf'] ?? null)) {
    $action = (string) ($_POST['action'] ?? 'profile');

    if ($action === 'totp_begin' && $totpReady) {
        $secret = Totp::randomSecret(20);
        $_SESSION['totp_enroll'] = ['secret' => $secret, 'admin' => $aid];
        flash('ok', 'Scan the QR code with your authenticator app, then enter a 6-digit code to confirm.');
        redirect('admin/profile.php#twofa');
    }

    if ($action === 'totp_confirm' && $totpReady) {
        $en = $_SESSION['totp_enroll'] ?? null;
        $code = trim((string) ($_POST['totp_code'] ?? ''));
        if (!is_array($en) || (int) ($en['admin'] ?? 0) !== $aid || empty($en['secret'])) {
            flash('err', 'Enrollment session expired. Start again.');
        } elseif (!Totp::verify((string) $en['secret'], $code)) {
            flash('err', 'That code does not match. Try again.');
        } else {
            $hashes = [];
            $plainCodes = [];
            for ($i = 0; $i < 10; $i++) {
                $norm = strtoupper(substr(bin2hex(random_bytes(6)), 0, 12));
                $display = rtrim(chunk_split($norm, 4, '-'), '-');
                $plainCodes[] = $display;
                $hashes[] = password_hash($norm, PASSWORD_DEFAULT);
            }
            $json = json_encode($hashes, JSON_THROW_ON_ERROR);
            $secret = (string) $en['secret'];
            $st = $conn->prepare('UPDATE admins SET totp_secret=?, totp_enabled=1, totp_recovery_hashes=? WHERE id=?');
            $st->bind_param('ssi', $secret, $json, $aid);
            $st->execute();
            unset($_SESSION['totp_enroll']);
            $_SESSION['totp_backup_codes_once'] = $plainCodes;
            flash('ok', 'Two-factor authentication is now enabled. Save your recovery codes below.');
        }
        redirect('admin/profile.php#twofa');
    }

    if ($action === 'totp_disable' && $totpReady) {
        $pw = (string) ($_POST['current_password'] ?? '');
        $code = trim((string) ($_POST['disable_totp_code'] ?? ''));
        $st = $conn->prepare('SELECT password_hash, totp_secret, totp_recovery_hashes FROM admins WHERE id=? LIMIT 1');
        $st->bind_param('i', $aid);
        $st->execute();
        $row = $st->get_result()->fetch_assoc();
        if (!$row || !password_verify($pw, (string) $row['password_hash'])) {
            flash('err', 'Current password is incorrect.');
        } else {
            $secret = (string) ($row['totp_secret'] ?? '');
            $ok = $secret !== '' && Totp::verify($secret, $code);
            if (!$ok && $code !== '') {
                $norm = strtoupper(preg_replace('/[^A-Z0-9]/', '', $code) ?? '');
                $arr = json_decode((string) ($row['totp_recovery_hashes'] ?? ''), true);
                if (is_array($arr)) {
                    foreach ($arr as $h) {
                        if (is_string($h) && password_verify($norm, $h)) {
                            $ok = true;
                            break;
                        }
                    }
                }
            }
            if (!$ok) {
                flash('err', 'Enter a valid authenticator code or recovery code together with your password.');
            } else {
                $st2 = $conn->prepare('UPDATE admins SET totp_secret=NULL, totp_enabled=0, totp_recovery_hashes=NULL WHERE id=?');
                $st2->bind_param('i', $aid);
                $st2->execute();
                flash('ok', 'Two-factor authentication has been turned off.');
            }
        }
        redirect('admin/profile.php#twofa');
    }

    if ($action === 'profile') {
        $full = trim((string) ($_POST['full_name'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $img = trim((string) ($_POST['profile_image'] ?? ''));
        $pw = (string) ($_POST['password'] ?? '');
        if ($full !== '') {
            if ($pw !== '') {
                if (strlen($pw) < 8) {
                    flash('err', 'Password must be at least 8 characters.');
                } else {
                    $hash = password_hash($pw, PASSWORD_DEFAULT);
                    $st = $conn->prepare('UPDATE admins SET full_name=?, email=?, profile_image=?, password_hash=? WHERE id=?');
                    $st->bind_param('ssssi', $full, $email, $img, $hash, $aid);
                    $st->execute();
                    $_SESSION['admin_name'] = $full;
                    flash('ok', 'Profile saved.');
                }
            } else {
                $st = $conn->prepare('UPDATE admins SET full_name=?, email=?, profile_image=? WHERE id=?');
                $st->bind_param('sssi', $full, $email, $img, $aid);
                $st->execute();
                $_SESSION['admin_name'] = $full;
                flash('ok', 'Profile saved.');
            }
        }
        redirect('admin/profile.php');
    }

    redirect('admin/profile.php');
}

$pageTitle = 'Admin profile';
$active = 'profile';
require_once dirname(__DIR__) . '/includes/admin-layout.php';

$st = $conn->prepare('SELECT * FROM admins WHERE id=?');
$st->bind_param('i', $aid);
$st->execute();
$a = $st->get_result()->fetch_assoc();

$enroll = $_SESSION['totp_enroll'] ?? null;
$backupOnce = $_SESSION['totp_backup_codes_once'] ?? null;
unset($_SESSION['totp_backup_codes_once']);

$issuer = 'Lycee MS Admin';
$username = (string) ($a['username'] ?? '');
$totpEnabled = $totpReady && (int) ($a['totp_enabled'] ?? 0) === 1;
$provisioningUri = '';
if ($totpReady && is_array($enroll) && (int) ($enroll['admin'] ?? 0) === $aid && !empty($enroll['secret'])) {
    $provisioningUri = Totp::provisioningUri((string) $enroll['secret'], $username, $issuer);
}
$qrUrl = $provisioningUri !== ''
    ? 'https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=' . rawurlencode($provisioningUri)
    : '';
?>
<div class="card" style="max-width:640px;margin-bottom:1rem">
    <p style="color:var(--muted);margin-top:0">This profile is shown on the public home page and across admin screens.</p>
    <form method="post" class="grid" style="gap:0.75rem">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="profile">
        <div><label class="label">Full name</label><input class="input" name="full_name" required value="<?= e((string) ($a['full_name'] ?? '')) ?>" maxlength="120"></div>
        <div><label class="label">Email</label><input class="input" name="email" type="email" value="<?= e((string) ($a['email'] ?? '')) ?>" maxlength="190"></div>
        <div><label class="label">Profile image URL</label><input class="input" name="profile_image" value="<?= e((string) ($a['profile_image'] ?? '')) ?>" placeholder="https://…" maxlength="500"></div>
        <div><label class="label">New password (optional)</label><input class="input" name="password" type="password" autocomplete="new-password" minlength="8"></div>
        <button class="btn btn-primary" type="submit">Save profile</button>
    </form>
</div>

<div class="card" style="max-width:720px" id="twofa">
    <h3 style="margin-top:0;font-family:var(--font-display)">Two-factor authentication (2FA)</h3>
    <?php if (!$totpReady): ?>
        <p style="color:var(--muted);margin-bottom:0">Run <code>database/migrations/002_admin_totp.sql</code> on your MySQL database to add authenticator columns to <code>admins</code>.</p>
    <?php elseif ($backupOnce && is_array($backupOnce)): ?>
        <div class="flash flash-ok" style="margin-bottom:1rem">
            <strong>Save these recovery codes now.</strong> Each code works once. Store them offline; they will not be shown again.
        </div>
        <ul style="margin:0;padding-left:1.2rem;line-height:1.85;font-family:ui-monospace,Menlo,Consolas,monospace;font-size:0.9rem">
            <?php foreach ($backupOnce as $c): ?>
                <li><?= e((string) $c) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php elseif ($totpEnabled): ?>
        <p style="color:var(--muted);margin-top:0">Your account requires an authenticator code when you sign in.</p>
        <form method="post" class="grid" style="gap:0.75rem;max-width:440px;margin-top:1rem">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="totp_disable">
            <div><label class="label">Current password</label><input class="input" name="current_password" type="password" required autocomplete="current-password"></div>
            <div><label class="label">Authenticator or recovery code</label><input class="input" name="disable_totp_code" required autocomplete="one-time-code" placeholder="6-digit code or backup code"></div>
            <button class="btn" type="submit" style="border-color:rgba(231,76,60,0.45)">Disable 2FA</button>
        </form>
    <?php else: ?>
        <p style="color:var(--muted);margin-top:0">Protect the control panel with a time-based code from Google Authenticator, Microsoft Authenticator, or any compatible TOTP app.</p>
        <?php if ($qrUrl !== ''): ?>
            <div class="grid grid-2" style="gap:1.25rem;align-items:start;margin-top:1rem">
                <div>
                    <img src="<?= e($qrUrl) ?>" alt="Scan QR code" width="200" height="200" style="border-radius:12px;border:1px solid var(--border)">
                    <p style="color:var(--muted);font-size:0.8rem">Manual entry secret:</p>
                    <code style="word-break:break-all;font-size:0.8rem"><?= e((string) ($enroll['secret'] ?? '')) ?></code>
                </div>
                <form method="post" class="grid" style="gap:0.65rem">
                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="totp_confirm">
                    <div><label class="label">6-digit code from the app</label><input class="input" name="totp_code" inputmode="numeric" required autocomplete="one-time-code" maxlength="8" placeholder="123456"></div>
                    <button class="btn btn-primary" type="submit">Confirm and enable</button>
                </form>
            </div>
            <form method="post" style="margin-top:0.75rem">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="totp_begin">
                <button class="btn" type="submit">Regenerate QR</button>
            </form>
        <?php else: ?>
            <form method="post" style="margin-top:1rem">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="totp_begin">
                <button class="btn btn-primary" type="submit">Start 2FA setup</button>
            </form>
        <?php endif; ?>
    <?php endif; ?>
</div>
<?php require_once dirname(__DIR__) . '/includes/admin-layout-footer.php';
