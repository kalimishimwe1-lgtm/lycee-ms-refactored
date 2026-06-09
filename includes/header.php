<?php
// includes/header.php — Unified Header 1 style (from register.php)
// Usage: <?php $activePage = 'register'; require __DIR__ . '/includes/header.php'; ?>
$_activePage = $activePage ?? '';
?>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&family=DM+Sans:wght@400;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
/* ── Unified Header ──────────────────────────────────────── */
.lycee-navbar {
    position: fixed; top: 0; left: 0; right: 0;
    background: rgba(10, 10, 10, 0.97);
    backdrop-filter: blur(20px);
    border-bottom: 1px solid rgba(201,168,76,0.18);
    padding: 0 2rem; height: 70px;
    display: flex; align-items: center; justify-content: space-between;
    z-index: 1000;
}
.lycee-nav-brand {
    display: flex; align-items: center; gap: 12px; text-decoration: none;
}
.lycee-nav-brand-text {
    font-family: 'Playfair Display', serif;
    font-weight: 700; color: #f0ece4; line-height: 1.2;
    font-size: 1rem;
}
.lycee-nav-brand-text span { color: #c9a84c; }
.lycee-nav-links { display: flex; gap: 4px; list-style: none; flex-wrap: wrap; margin: 0; padding: 0; }
.lycee-nav-links a {
    text-decoration: none; color: #8a8578;
    padding: 7px 14px; border-radius: 10px;
    font-size: 0.88rem; font-family: 'DM Sans', sans-serif;
    transition: all 0.2s;
}
.lycee-nav-links a:hover,
.lycee-nav-links a.active { color: #c9a84c; background: rgba(201,168,76,0.12); }
.lycee-nav-links a.btn-admin {
    background: #c9a84c; color: #0a0a0a !important; font-weight: 700;
}
.lycee-nav-links a.btn-admin:hover { background: #b8922e; }
.lycee-mobile-toggle {
    display: none; background: none; border: 0;
    color: #f0ece4; font-size: 1.25rem; cursor: pointer;
}
@media (max-width: 900px) {
    .lycee-mobile-toggle { display: block; }
    .lycee-nav-links {
        display: none; position: fixed;
        top: 70px; left: 0; right: 0;
        background: rgba(10,10,10,0.98);
        flex-direction: column; padding: 1rem;
        border-bottom: 1px solid rgba(201,168,76,0.18);
    }
    .lycee-nav-links.open { display: flex; }
}
</style>
<nav class="lycee-navbar">
    <a class="lycee-nav-brand" href="<?= e(url('index.php')) ?>">
        <svg width="38" height="38" viewBox="0 0 100 100">
            <path d="M50 5 L90 20 L90 55 Q90 85 50 97 Q10 85 10 55 L10 20 Z"
                  fill="none" stroke="#c9a84c" stroke-width="2.5"/>
            <text x="50" y="60" text-anchor="middle" fill="#c9a84c"
                  font-size="28" font-family="serif" font-weight="bold">L</text>
        </svg>
        <div class="lycee-nav-brand-text">
            Lycée de Muhura<br><span>Management System</span>
        </div>
    </a>
    <button type="button" class="lycee-mobile-toggle"
            onclick="document.getElementById('lyceeNavLinks').classList.toggle('open')"
            aria-label="Toggle menu">
        <i class="fas fa-bars"></i>
    </button>
    <ul class="lycee-nav-links" id="lyceeNavLinks">
        <li><a href="<?= e(url('index.php')) ?>"       class="<?= $_activePage==='home'?'active':'' ?>"><i class="fas fa-home fa-sm"></i> Home</a></li>
        <li><a href="<?= e(url('register.php')) ?>"    class="<?= $_activePage==='register'?'active':'' ?>"><i class="fas fa-user-plus fa-sm"></i> Register</a></li>
        <li><a href="<?= e(url('about.php')) ?>"       class="<?= $_activePage==='about'?'active':'' ?>"><i class="fas fa-circle-info fa-sm"></i> About</a></li>
        <li><a href="<?= e(url('news.php')) ?>"        class="<?= $_activePage==='news'?'active':'' ?>"><i class="fas fa-newspaper fa-sm"></i> News</a></li>
        <li><a href="<?= e(url('entertainment.php')) ?>" class="<?= $_activePage==='entertainment'?'active':'' ?>"><i class="fas fa-futbol fa-sm"></i> Entertainment</a></li>
        <li><a href="<?= e(url('teachers.php')) ?>"    class="<?= $_activePage==='teachers'?'active':'' ?>"><i class="fas fa-chalkboard-user fa-sm"></i> Teachers</a></li>
        <li><a href="<?= e(url('student-status.php')) ?>" class="<?= $_activePage==='status'?'active':'' ?>"><i class="fas fa-search fa-sm"></i> Check Status</a></li>
        <li><a href="<?= e(url('student/login.php')) ?>" class="<?= $_activePage==='student-login'?'active':'' ?>"><i class="fas fa-graduation-cap fa-sm"></i> Student Login</a></li>
        <li><a href="<?= e(url('admin/login.php')) ?>" class="btn-admin"><i class="fas fa-shield-halved fa-sm"></i> Admin</a></li>
    </ul>
</nav>
<div style="height:70px"></div><!-- spacer for fixed navbar -->
