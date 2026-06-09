<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

$error  = '';
$regData = null;
$provinces = rwanda_districts();
$schools = $conn->query('SELECT id, name FROM schools WHERE is_active = 1 ORDER BY name')->fetch_all(MYSQLI_ASSOC);
if ($schools === []) {
    try {
        $conn->query(
            "INSERT INTO schools (name, slug, address, phone, email, is_active) VALUES
            ('Lycee de Muhura', 'lycee-de-muhura', 'Muhura Sector, Gicumbi District', '+250 788 000 001', 'info@lyceemuhura.edu.rw', 1)"
        );
    } catch (Throwable $e) { /* ignore */ }
    $schools = $conn->query('SELECT id, name FROM schools WHERE is_active = 1 ORDER BY name')->fetch_all(MYSQLI_ASSOC);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf'] ?? null)) {
        $error = 'Invalid session. Please refresh and try again.';
    } else {
        // Collect fields — NO password / confirm-password / guardian name
        $first        = trim((string) ($_POST['first_name']   ?? ''));
        $last         = trim((string) ($_POST['last_name']    ?? ''));
        $email        = trim((string) ($_POST['email']        ?? ''));
        $phone        = trim((string) ($_POST['phone']        ?? ''));
        $dob          = trim((string) ($_POST['dob']          ?? ''));
        $gender       = trim((string) ($_POST['gender']       ?? ''));
        $level        = trim((string) ($_POST['level']        ?? ''));
        $parent_phone = trim((string) ($_POST['parent_phone'] ?? ''));
        $province     = trim((string) ($_POST['province']     ?? ''));
        $district     = trim((string) ($_POST['district']     ?? ''));
        $prev_school  = trim((string) ($_POST['prev_school']  ?? ''));
        $nationality  = trim((string) ($_POST['nationality']  ?? 'Rwandan'));
        $school_id    = (int) ($_POST['school_id'] ?? 0);

        $errors = [];
        if (strlen($first) < 2)                              $errors[] = 'First name too short';
        if (strlen($last)  < 2)                              $errors[] = 'Last name too short';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL))      $errors[] = 'Invalid email address';
        if (strlen($phone) < 10)                             $errors[] = 'Phone number too short';
        if ($dob === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dob)) $errors[] = 'Date of birth required';
        if (!in_array($gender, ['Male','Female','Other'],true))         $errors[] = 'Select a gender';
        if ($level === '')                                   $errors[] = 'Select a level';
        if (strlen($parent_phone) < 10)                     $errors[] = 'Parent/guardian phone required';
        if ($province === '' || !isset($provinces[$province]))          $errors[] = 'Select a valid province';
        if ($district === '' || !in_array($district,$provinces[$province]??[],true)) $errors[] = 'Select a valid district';
        if ($school_id <= 0) {
            $errors[] = 'Select a school';
        } else {
            $chk = $conn->prepare('SELECT id FROM schools WHERE id = ? AND is_active = 1 LIMIT 1');
            $chk->bind_param('i', $school_id); $chk->execute();
            if ($chk->get_result()->fetch_assoc() === null) $errors[] = 'Invalid school selected';
        }
        if ($errors === []) {
            $dup = $conn->prepare('SELECT id FROM registrations WHERE email = ? LIMIT 1');
            $dup->bind_param('s', $email); $dup->execute();
            if ($dup->get_result()->num_rows > 0) $errors[] = 'Email already registered';
        }

        if ($errors !== []) {
            $error = implode("\n", $errors);
        } else {
            // Auto-generate unique Reg Number: LYC/YEAR/XXXXXX
            $year = date('Y');
            do {
                $rand      = strtoupper(bin2hex(random_bytes(3)));
                $regNumber = "LYC/{$year}/{$rand}";
                $dupChk    = $conn->prepare('SELECT id FROM registrations WHERE registration_code = ? LIMIT 1');
                $dupChk->bind_param('s', $regNumber); $dupChk->execute();
            } while ($dupChk->get_result()->num_rows > 0);

            // DEFAULT PASSWORD: 12345 — hashed, never shown in any input field
            $hash = password_hash('12345', PASSWORD_DEFAULT);

            // Add dob, gender, prev_school, nationality columns if missing
            @$conn->query("ALTER TABLE registrations ADD COLUMN dob DATE NULL DEFAULT NULL");
            @$conn->query("ALTER TABLE registrations ADD COLUMN gender VARCHAR(20) NULL DEFAULT NULL");
            @$conn->query("ALTER TABLE registrations ADD COLUMN prev_school VARCHAR(200) NULL DEFAULT NULL");
            @$conn->query("ALTER TABLE registrations ADD COLUMN nationality VARCHAR(100) NULL DEFAULT NULL");

            $stmt = $conn->prepare(
                'INSERT INTO registrations
                 (school_id, registration_code, first_name, last_name, email, phone,
                  level, parent_phone, province, district, sector, cell, village,
                  password_hash, status, dob, gender, prev_school, nationality)
                 VALUES (?,?,?,?,?,?,?,?,?,?,\'\',\'\',\'\',?,\'pending\',?,?,?,?)'
            );
            // i = school_id, then 14 strings
            $stmt->bind_param(
                'i' . str_repeat('s', 14),
                $school_id, $regNumber,
                $first, $last, $email, $phone,
                $level, $parent_phone, $province, $district,
                $hash, $dob, $gender, $prev_school, $nationality
            );

            try {
                if ($stmt->execute()) {
                    $regData = [
                        'id'                => (int) $stmt->insert_id,
                        'first_name'        => $first,
                        'last_name'         => $last,
                        'email'             => $email,
                        'phone'             => $phone,
                        'level'             => $level,
                        'dob'               => $dob,
                        'gender'            => $gender,
                        'registration_code' => $regNumber,
                        'created_at'        => date('Y-m-d H:i:s'),
                    ];
                } else {
                    $error = 'Could not save registration. Please try again.';
                }
            } catch (Throwable $e) {
                $error = 'Could not save registration. If the email is already used, choose another.';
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
    <title>Register — Lycée de Muhura</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&family=DM+Sans:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body { font-family: 'DM Sans', sans-serif; background: linear-gradient(135deg, #0f2e2e, #1a4a4a); padding: 90px 20px 60px; min-height: 100vh; }
    .lycee-navbar { position: fixed; top: 0; left: 0; right: 0; background: rgba(10,10,10,.97); backdrop-filter: blur(20px); border-bottom: 1px solid rgba(201,168,76,.18); padding: 0 2rem; height: 70px; display: flex; align-items: center; justify-content: space-between; z-index: 1000; }
    .lycee-nav-brand { display: flex; align-items: center; gap: 12px; text-decoration: none; }
    .lycee-nav-brand-text { font-family: 'Playfair Display', serif; font-weight: 700; color: #f0ece4; line-height: 1.2; font-size: 1rem; }
    .lycee-nav-brand-text span { color: #c9a84c; }
    .lycee-nav-links { display: flex; gap: 4px; list-style: none; flex-wrap: wrap; }
    .lycee-nav-links a { text-decoration: none; color: #8a8578; padding: 7px 14px; border-radius: 10px; font-size: .88rem; transition: all .2s; }
    .lycee-nav-links a:hover, .lycee-nav-links a.active { color: #c9a84c; background: rgba(201,168,76,.12); }
    .lycee-nav-links a.btn-admin { background: #c9a84c; color: #0a0a0a !important; font-weight: 700; }
    .lycee-mobile-toggle { display: none; background: none; border: 0; color: #f0ece4; font-size: 1.25rem; cursor: pointer; }
    @media (max-width: 900px) {
        .lycee-mobile-toggle { display: block; }
        .lycee-nav-links { display: none; position: fixed; top: 70px; left: 0; right: 0; background: rgba(10,10,10,.98); flex-direction: column; padding: 1rem; border-bottom: 1px solid rgba(201,168,76,.18); }
        .lycee-nav-links.open { display: flex; }
    }
    .register-container { max-width: 940px; margin: 0 auto; background: #fff; border-radius: 28px; overflow: hidden; box-shadow: 0 20px 60px rgba(0,0,0,.4); }
    .register-header { background: linear-gradient(135deg, #c9a84c, #b8922e); padding: 30px; text-align: center; }
    .register-header h1 { font-family: 'Playfair Display', serif; color: #1e3c3c; font-size: 1.8rem; margin-top: 8px; }
    .register-header p { color: #1e3c3c; opacity: .8; margin-top: 6px; font-size: .9rem; }
    .register-body { padding: 35px; color: #1e3c3c; }
    .section-title { font-family: 'Playfair Display', serif; font-size: 1.05rem; font-weight: 700; color: #1e3c3c; border-bottom: 2px solid #f0e8d0; padding-bottom: 8px; margin: 24px 0 16px; }
    .section-title:first-child { margin-top: 0; }
    .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 18px; }
    .form-group label { font-weight: 600; color: #1e3c3c; display: block; margin-bottom: 6px; font-size: .9rem; }
    .form-group input, .form-group select { width: 100%; padding: 12px 14px; border: 2px solid #e5e7eb; border-radius: 12px; font-size: .95rem; font-family: inherit; transition: border-color .2s; background: #fff; }
    .form-group input:focus, .form-group select:focus { outline: none; border-color: #c9a84c; box-shadow: 0 0 0 3px rgba(201,168,76,.15); }
    .span-full { grid-column: 1 / -1; }
    .info-notice { background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 12px; padding: 13px 16px; font-size: .86rem; color: #1e40af; margin-bottom: 20px; }
    .btn-register { width: 100%; background: linear-gradient(135deg, #c9a84c, #b8922e); color: #1e3c3c; border: none; padding: 15px; border-radius: 14px; font-weight: 700; font-size: 1rem; margin-top: 22px; cursor: pointer; transition: opacity .2s; }
    .btn-register:hover { opacity: .9; }
    .alert-error { background: #fee2e2; color: #991b1b; padding: 14px 16px; border-radius: 12px; margin-bottom: 20px; white-space: pre-line; font-size: .9rem; }
    .reg-code-box { background: #fef9e6; border: 2px solid #c9a84c; border-radius: 16px; padding: 28px; text-align: center; }
    .reg-code { font-size: 2rem; font-weight: bold; color: #c9a84c; letter-spacing: 2px; margin: 12px 0; font-family: monospace; }
    .reg-badge { display: inline-block; background: #f39c12; color: #fff; border-radius: 20px; padding: 4px 14px; font-size: .8rem; font-weight: 700; margin-bottom: 8px; }
    .pw-notice { background: #d1fae5; border: 1px solid #34d399; border-radius: 10px; padding: 11px 14px; font-size: .87rem; color: #065f46; margin: 14px 0; }
    .btn-print { background: #1e3c3c; color: white; padding: 10px 22px; border-radius: 10px; display: inline-flex; gap: 8px; align-items: center; margin-top: 15px; cursor: pointer; border: 0; font-weight: 600; font-size: .95rem; }
    .btn-print:hover { background: #0f2020; }
    @media (max-width: 640px) { .form-grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
<nav class="lycee-navbar">
    <a class="lycee-nav-brand" href="<?= e(url('index.php')) ?>">
        <svg width="38" height="38" viewBox="0 0 100 100">
            <path d="M50 5 L90 20 L90 55 Q90 85 50 97 Q10 85 10 55 L10 20 Z" fill="none" stroke="#c9a84c" stroke-width="2.5"/>
            <text x="50" y="60" text-anchor="middle" fill="#c9a84c" font-size="28" font-family="serif" font-weight="bold">L</text>
        </svg>
        <div class="lycee-nav-brand-text">Lycée de Muhura<br><span>Management System</span></div>
    </a>
    <button type="button" class="lycee-mobile-toggle" onclick="document.getElementById('lyceeNav').classList.toggle('open')" aria-label="Menu"><i class="fas fa-bars"></i></button>
    <ul class="lycee-nav-links" id="lyceeNav">
        <li><a href="<?= e(url('index.php')) ?>"><i class="fas fa-home fa-sm"></i> Home</a></li>
        <li><a href="<?= e(url('register.php')) ?>" class="active"><i class="fas fa-user-plus fa-sm"></i> Register</a></li>
        <li><a href="<?= e(url('about.php')) ?>"><i class="fas fa-circle-info fa-sm"></i> About</a></li>
        <li><a href="<?= e(url('student-status.php')) ?>"><i class="fas fa-search fa-sm"></i> Check Status</a></li>
        <li><a href="<?= e(url('student/login.php')) ?>"><i class="fas fa-graduation-cap fa-sm"></i> Student Login</a></li>
        <li><a href="<?= e(url('admin/login.php')) ?>" class="btn-admin"><i class="fas fa-shield-halved fa-sm"></i> Admin</a></li>
    </ul>
</nav>

<div class="register-container">
    <div class="register-header">
        <svg width="48" viewBox="0 0 100 100">
            <path d="M50 5 L90 20 L90 55 Q90 85 50 97 Q10 85 10 55 L10 20 Z" fill="none" stroke="#1e3c3c" stroke-width="2.5"/>
        </svg>
        <h1><i class="fas fa-file-signature"></i> Student Registration</h1>
        <p>Complete the form — your Reg Number and login credentials are generated automatically upon submission</p>
    </div>
    <div class="register-body">
        <?php if ($error !== ''): ?>
            <div class="alert-error"><i class="fas fa-exclamation-triangle"></i> <?= nl2br(e($error)) ?></div>
        <?php endif; ?>

        <?php if ($regData): ?>
            <!-- ════ SUCCESS ════ -->
            <div id="printArea" class="reg-code-box">
                <div><i class="fas fa-check-circle" style="font-size:3rem;color:#27ae60"></i></div>
                <h2 style="font-family:'Playfair Display',serif;margin:10px 0 4px">Registration Successful!</h2>
                <p style="color:#555;font-size:.9rem">Your application is <strong>pending admin approval</strong>.</p>
                <div class="reg-badge">YOUR REGISTRATION NUMBER</div>
                <div class="reg-code"><?= e((string) $regData['registration_code']) ?></div>
                <div class="pw-notice">
                    <i class="fas fa-key"></i>
                    <strong>Default login password: <code style="background:#b7f5d8;padding:1px 6px;border-radius:4px">12345</code></strong><br>
                    Use your Registration Number + this password to sign in once the admin approves your application.
                </div>
                <hr style="border:0;border-top:1px solid #e5d8b0;margin:14px 0">
                <p><strong>Name:</strong> <?= e($regData['first_name'] . ' ' . $regData['last_name']) ?></p>
                <p><strong>Email:</strong> <?= e((string) $regData['email']) ?></p>
                <p><strong>Level:</strong> <?= e((string) $regData['level']) ?></p>
                <p><strong>Date of Birth:</strong> <?= e((string) $regData['dob']) ?></p>
                <p><strong>Status:</strong> <span style="color:#f39c12;font-weight:700">⏳ Pending approval</span></p>
                <p style="font-size:.82rem;color:#888;margin-top:10px">
                    After approval, sign into the Student Portal using your <strong>Reg Number</strong> + default password <strong>12345</strong>.
                </p>
                <button type="button" onclick="printConfirmation()" class="btn-print">
                    <i class="fas fa-print"></i> Print Confirmation
                </button>
            </div>

        <?php elseif (!$schools): ?>
            <p style="color:#991b1b">No schools are set up yet. Ask an administrator to add schools first.</p>

        <?php else: ?>
            <!-- ════ FORM ════ -->
            <div class="info-notice">
                <i class="fas fa-circle-info"></i>
                <strong>No password required during registration.</strong>
                A default password (<strong>12345</strong>) is assigned automatically.
                You will use your <em>Registration Number</em> + this password to access the Student Portal after admin approval.
            </div>

            <form method="post" id="regForm">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

                <p class="section-title"><i class="fas fa-school"></i> School Selection</p>
                <div class="form-grid">
                    <div class="form-group span-full">
                        <label>School *</label>
                        <select name="school_id" required>
                            <option value="">— Select school —</option>
                            <?php foreach ($schools as $sc): ?>
                                <option value="<?= (int) $sc['id'] ?>" <?= (int)($_POST['school_id']??0) === (int)$sc['id'] ? 'selected':'' ?>>
                                    <?= e((string) $sc['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <p class="section-title"><i class="fas fa-user"></i> Personal Information</p>
                <div class="form-grid">
                    <div class="form-group">
                        <label><i class="fas fa-user"></i> First Name *</label>
                        <input type="text" name="first_name" id="fn" required value="<?= e((string)($_POST['first_name']??'')) ?>">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-user"></i> Last Name *</label>
                        <input type="text" name="last_name" id="ln" required value="<?= e((string)($_POST['last_name']??'')) ?>">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-envelope"></i> Email Address *</label>
                        <input type="email" name="email" id="em" required value="<?= e((string)($_POST['email']??'')) ?>">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-phone"></i> Phone Number *</label>
                        <input type="tel" name="phone" id="ph" required value="<?= e((string)($_POST['phone']??'')) ?>" placeholder="+250 7XX XXX XXX">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-calendar"></i> Date of Birth *</label>
                        <input type="date" name="dob" id="dob" required value="<?= e((string)($_POST['dob']??'')) ?>">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-venus-mars"></i> Gender *</label>
                        <select name="gender" id="gender" required>
                            <option value="">— Select —</option>
                            <?php foreach (['Male','Female','Other'] as $g): ?>
                                <option value="<?= e($g) ?>" <?= (string)($_POST['gender']??'') === $g ? 'selected':'' ?>><?= e($g) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-flag"></i> Nationality</label>
                        <input type="text" name="nationality" value="<?= e((string)($_POST['nationality']??'Rwandan')) ?>">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-layer-group"></i> Level Applying For *</label>
                        <select name="level" id="lv" required>
                            <option value="">— Select level —</option>
                            <?php foreach (['Level 3','Level 4','Level 5'] as $lv): ?>
                                <option value="<?= e($lv) ?>" <?= (string)($_POST['level']??'') === $lv ? 'selected':'' ?>><?= e($lv) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <p class="section-title"><i class="fas fa-phone-alt"></i> Parent / Guardian Contact</p>
                <div class="form-grid">
                    <div class="form-group">
                        <label><i class="fas fa-phone-alt"></i> Parent/Guardian Phone *</label>
                        <input type="tel" name="parent_phone" id="pp" required value="<?= e((string)($_POST['parent_phone']??'')) ?>" placeholder="+250 7XX XXX XXX">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-school"></i> Previous School (optional)</label>
                        <input type="text" name="prev_school" value="<?= e((string)($_POST['prev_school']??'')) ?>">
                    </div>
                </div>

                <p class="section-title"><i class="fas fa-map-marker-alt"></i> Location</p>
                <div class="form-grid">
                    <div class="form-group">
                        <label><i class="fas fa-map"></i> Province *</label>
                        <select name="province" id="province" onchange="updateDistricts()" required>
                            <option value="">— Select province —</option>
                            <?php foreach (array_keys($provinces) as $p): ?>
                                <option value="<?= e($p) ?>" <?= (string)($_POST['province']??'') === $p ? 'selected':'' ?>><?= e($p) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-map-pin"></i> District *</label>
                        <select name="district" id="district" required>
                            <option value="">— Select district —</option>
                        </select>
                    </div>
                </div>

                <p style="font-size:.8rem;color:#888;margin-top:14px;text-align:center">
                    <i class="fas fa-magic"></i> Your <strong>Reg Number</strong> (e.g. LYC/2025/XXXXXX) will be auto-generated and data saved directly to the database on submission.
                </p>
                <button type="submit" class="btn-register" onclick="return validateForm()">
                    <i class="fas fa-paper-plane"></i> Submit Application
                </button>
            </form>
        <?php endif; ?>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

<script>
const districtsData = <?= json_encode($provinces, JSON_THROW_ON_ERROR) ?>;
const postProvince  = <?= json_encode((string)($_POST['province']??''), JSON_THROW_ON_ERROR) ?>;
const postDistrict  = <?= json_encode((string)($_POST['district']??''), JSON_THROW_ON_ERROR) ?>;

function updateDistricts() {
    const prov = document.getElementById('province').value;
    const dist = document.getElementById('district');
    dist.innerHTML = '<option value="">— Select district —</option>';
    if (prov && districtsData[prov]) {
        districtsData[prov].forEach(function(d) {
            const opt = document.createElement('option');
            opt.value = d; opt.textContent = d;
            if (postDistrict && d === postDistrict && prov === postProvince) opt.selected = true;
            dist.appendChild(opt);
        });
    }
}
if (postProvince) { document.getElementById('province').value = postProvince; updateDistricts(); }

function validateForm() {
    const fn   = document.getElementById('fn').value.trim();
    const ln   = document.getElementById('ln').value.trim();
    const em   = document.getElementById('em').value.trim();
    const ph   = document.getElementById('ph').value.trim();
    const dob  = document.getElementById('dob').value;
    const gen  = document.getElementById('gender').value;
    const lv   = document.getElementById('lv').value;
    const pp   = document.getElementById('pp').value.trim();
    const prov = document.getElementById('province').value;
    const dist = document.getElementById('district').value;
    if (fn.length < 2)     { alert('First name is too short.'); return false; }
    if (ln.length < 2)     { alert('Last name is too short.'); return false; }
    if (!em.includes('@')) { alert('Please enter a valid email address.'); return false; }
    if (ph.length < 10)    { alert('Phone number is too short.'); return false; }
    if (!dob)              { alert('Please enter your date of birth.'); return false; }
    if (!gen)              { alert('Please select your gender.'); return false; }
    if (!lv)               { alert('Please select a level.'); return false; }
    if (pp.length < 10)    { alert('Parent/guardian phone is required.'); return false; }
    if (!prov)             { alert('Please select a province.'); return false; }
    if (!dist)             { alert('Please select a district.'); return false; }
    return true;
}

function printConfirmation() {
    const content = document.getElementById('printArea').innerHTML;
    const w = window.open('', '_blank');
    w.document.write(
        '<html><head><title>Registration Confirmation — Lycée de Muhura</title>'
        + '<link href="https://fonts.googleapis.com/css2?family=Playfair+Display&family=DM+Sans&display=swap" rel="stylesheet">'
        + '<style>body{font-family:"DM Sans",sans-serif;padding:40px}'
        + '.card{max-width:620px;margin:0 auto;border:2px solid #c9a84c;padding:30px;border-radius:16px}'
        + '.reg-code{font-size:2rem;color:#c9a84c;font-weight:bold;letter-spacing:2px;font-family:monospace}'
        + 'code{background:#e5f7ef;padding:2px 8px;border-radius:4px;font-weight:bold}'
        + '</style></head><body><div class="card">' + content
        + '<p style="margin-top:30px;font-size:11px;color:#888">Lycée de Muhura — Official Registration Confirmation</p>'
        + '</div><script>window.onload=function(){window.print();setTimeout(function(){window.close()},500)}<\/script>'
        + '</body></html>'
    );
    w.document.close();
}
</script>
</body>
</html>
