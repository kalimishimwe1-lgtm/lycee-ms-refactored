<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Check Registration Status — Lycée de Muhura</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&family=DM+Sans:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body { font-family: 'DM Sans', sans-serif; background: linear-gradient(135deg, #0f2e2e, #1a4a4a); min-height: 100vh; padding: 90px 20px 60px; }
    /* Navbar */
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
    /* Card */
    .container { max-width: 600px; margin: 0 auto; background: #fff; border-radius: 28px; overflow: hidden; box-shadow: 0 20px 60px rgba(0,0,0,.4); }
    .card-header { background: linear-gradient(135deg, #c9a84c, #b8922e); padding: 30px; text-align: center; }
    .card-header h1 { font-family: 'Playfair Display', serif; color: #1e3c3c; font-size: 1.7rem; margin-top: 8px; }
    .card-header p { color: #1e3c3c; opacity: .8; font-size: .9rem; margin-top: 6px; }
    .card-body { padding: 35px; }
    .form-group { margin-bottom: 20px; }
    .form-group label { display: block; font-weight: 600; color: #1e3c3c; margin-bottom: 6px; font-size: .9rem; }
    .form-group input { width: 100%; padding: 12px 14px; border: 2px solid #e5e7eb; border-radius: 12px; font-size: .95rem; font-family: inherit; transition: border-color .2s; }
    .form-group input:focus { outline: none; border-color: #c9a84c; }
    .btn { width: 100%; background: linear-gradient(135deg, #c9a84c, #b8922e); color: #1e3c3c; border: none; padding: 14px; border-radius: 14px; font-weight: 700; font-size: 1rem; cursor: pointer; transition: opacity .2s; }
    .btn:hover { opacity: .9; }
    .btn:disabled { opacity: .6; cursor: not-allowed; }
    .result { margin-top: 22px; padding: 24px; border-radius: 16px; display: none; }
    .result-approved { background: #d1fae5; border: 1.5px solid #2ecc71; }
    .result-pending  { background: #fef9e6; border: 1.5px solid #f39c12; }
    .result-rejected { background: #fee2e2; border: 1.5px solid #e74c3c; }
    .result-notfound { background: #f3f4f6; border: 1.5px solid #6b7280; }
    .result-icon { font-size: 3rem; margin-bottom: 10px; }
    .result h3 { font-family: 'Playfair Display', serif; color: #1e3c3c; margin-bottom: 10px; }
    .result p { margin-bottom: 5px; font-size: .92rem; color: #333; }
    .reg-number-reveal { font-size: 1.5rem; font-weight: bold; color: #c9a84c; font-family: monospace; letter-spacing: 2px; background: #fff; border: 2px solid #c9a84c; border-radius: 10px; padding: 10px 18px; display: inline-block; margin: 10px 0; }
    .email-sent-note { background: #eff6ff; border: 1px solid #3b82f6; border-radius: 10px; padding: 10px 14px; font-size: .85rem; color: #1d4ed8; margin-top: 12px; }
    .spinner { display: inline-block; width: 16px; height: 16px; border: 2px solid #1e3c3c; border-top-color: transparent; border-radius: 50%; animation: spin .6s linear infinite; vertical-align: middle; margin-right: 6px; }
    @keyframes spin { to { transform: rotate(360deg); } }
    </style>
</head>
<body>
<!-- Unified Navbar -->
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
        <li><a href="<?= e(url('register.php')) ?>"><i class="fas fa-user-plus fa-sm"></i> Register</a></li>
        <li><a href="<?= e(url('about.php')) ?>"><i class="fas fa-circle-info fa-sm"></i> About</a></li>
        <li><a href="<?= e(url('news.php')) ?>"><i class="fas fa-newspaper fa-sm"></i> News</a></li>
        <li><a href="<?= e(url('student-status.php')) ?>" class="active"><i class="fas fa-search fa-sm"></i> Check Status</a></li>
        <li><a href="<?= e(url('student/login.php')) ?>"><i class="fas fa-graduation-cap fa-sm"></i> Student Login</a></li>
        <li><a href="<?= e(url('admin/login.php')) ?>" class="btn-admin"><i class="fas fa-shield-halved fa-sm"></i> Admin</a></li>
    </ul>
</nav>

<div class="container">
    <div class="card-header">
        <svg width="48" viewBox="0 0 100 100">
            <path d="M50 5 L90 20 L90 55 Q90 85 50 97 Q10 85 10 55 L10 20 Z" fill="none" stroke="#1e3c3c" stroke-width="2.5"/>
        </svg>
        <h1><i class="fas fa-magnifying-glass"></i> Check Status</h1>
        <p>Enter your email &amp; password to check your application status and receive your Reg Number by email</p>
    </div>
    <div class="card-body">
        <form id="statusForm">
            <div class="form-group">
                <label><i class="fas fa-envelope"></i> Registered Email</label>
                <input type="email" id="statusEmail" placeholder="your@email.com" required autocomplete="email">
            </div>
            <div class="form-group">
                <label><i class="fas fa-lock"></i> Your Password</label>
                <input type="password" id="statusPassword" placeholder="Password you set during registration" required autocomplete="current-password">
            </div>
            <button type="submit" class="btn" id="statusBtn">
                <i class="fas fa-search"></i> Check My Status &amp; Send Reg Number
            </button>
        </form>
        <div id="result" class="result"></div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

<script>
document.getElementById('statusForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const btn = document.getElementById('statusBtn');
    const email    = document.getElementById('statusEmail').value.trim();
    const password = document.getElementById('statusPassword').value;
    const resultDiv = document.getElementById('result');

    btn.disabled = true;
    btn.innerHTML = '<span class="spinner"></span> Checking & sending email…';
    resultDiv.style.display = 'none';

    try {
        const res  = await fetch('check-status-api.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ email, password })
        });
        const data = await res.json();

        if (data.found) {
            let cls = '', icon = '', statusText = '';
            if      (data.status === 'approved') { cls = 'result-approved'; icon = '✅'; statusText = 'APPROVED'; }
            else if (data.status === 'pending')  { cls = 'result-pending';  icon = '⏳'; statusText = 'PENDING';  }
            else                                  { cls = 'result-rejected'; icon = '❌'; statusText = 'REJECTED'; }

            let emailNote = '';
            if (data.email_sent) {
                emailNote = `<div class="email-sent-note"><i class="fas fa-envelope-circle-check"></i> Your Reg Number has been emailed to <strong>${email}</strong></div>`;
            } else if (data.email_error) {
                emailNote = `<div class="email-sent-note" style="background:#fff7ed;border-color:#f97316;color:#9a3412"><i class="fas fa-triangle-exclamation"></i> Could not send email automatically — please note your Reg Number below.</div>`;
            }

            resultDiv.className = 'result ' + cls;
            resultDiv.style.display = 'block';
            resultDiv.innerHTML = `
                <div class="result-icon">${icon}</div>
                <h3>Status: ${statusText}</h3>
                <p><strong>Name:</strong> ${data.first_name} ${data.last_name}</p>
                <p><strong>Level:</strong> ${data.level}</p>
                <p><strong>Registered:</strong> ${data.created_at}</p>
                <p style="margin-top:10px"><strong>Your Reg Number:</strong></p>
                <div class="reg-number-reveal">${data.registration_code}</div>
                ${emailNote}
                ${data.status === 'approved' ? `<p style="margin-top:14px;font-size:.85rem;color:#155724"><i class="fas fa-arrow-right"></i> You can now <a href="${data.login_url}" style="color:#155724;font-weight:700">sign in to the Student Portal</a> using your Reg Number + password.</p>` : ''}
                ${data.status === 'pending' ? '<p style="margin-top:10px;font-size:.85rem;color:#856404">Your application is under review. You will be notified once approved.</p>' : ''}
            `;
        } else if (data.auth_failed) {
            resultDiv.className = 'result result-notfound';
            resultDiv.style.display = 'block';
            resultDiv.innerHTML = `<div class="result-icon">🔒</div><h3>Authentication Failed</h3><p>The email or password does not match our records. Please try again.</p><p style="margin-top:10px"><a href="register.php" style="color:#c9a84c">Register now →</a></p>`;
        } else {
            resultDiv.className = 'result result-notfound';
            resultDiv.style.display = 'block';
            resultDiv.innerHTML = `<div class="result-icon">❓</div><h3>Not Found</h3><p>No registration found for: <strong>${email}</strong></p><p style="margin-top:10px"><a href="register.php" style="color:#c9a84c">Register now →</a></p>`;
        }
    } catch (err) {
        resultDiv.className = 'result result-notfound';
        resultDiv.style.display = 'block';
        resultDiv.innerHTML = `<div class="result-icon">⚠️</div><h3>Error</h3><p>Could not connect. Please try again.</p>`;
    } finally {
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-search"></i> Check My Status & Send Reg Number';
    }
});
</script>
</body>
</html>
