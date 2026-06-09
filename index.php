<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

$hero = $conn->query('SELECT headline, subheadline FROM home_hero WHERE id=1')->fetch_assoc();
$slides = $conn->query("SELECT id, image_url, caption, link_url FROM home_slides WHERE is_active=1 ORDER BY sort_order ASC, id ASC")->fetch_all(MYSQLI_ASSOC);
$newsPreview = $conn->query("SELECT id, title, slug, excerpt FROM news WHERE status='published' ORDER BY COALESCE(published_at, created_at) DESC LIMIT 3")->fetch_all(MYSQLI_ASSOC);
$publicAdmin = $conn->query('SELECT full_name, profile_image FROM admins ORDER BY id ASC LIMIT 1')->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Home — Multi-school portal</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="<?= e(url('assets/css/app.css')) ?>">
</head>
<body>
<?php $activePage = 'home'; require __DIR__ . '/includes/header.php'; ?>


<main class="container" style="padding:2rem 0 3rem">
    <section class="card" style="margin-bottom:1.5rem">
        <h1 style="font-family:var(--font-display);margin-top:0;font-size:clamp(1.75rem,4vw,2.35rem)"><?= e((string) ($hero['headline'] ?? 'Welcome')) ?></h1>
        <p style="color:var(--muted);font-size:1.05rem;margin-bottom:0"><?= nl2br(e((string) ($hero['subheadline'] ?? ''))) ?></p>
    </section>

    <?php if ($slides): ?>
    <section class="hero-slider" style="margin-bottom:2rem" id="homeSlider">
        <?php foreach ($slides as $i => $sl): ?>
            <div class="hero-slide <?= $i === 0 ? 'active' : '' ?>" data-slide="<?= (int) $i ?>">
                <?php $href = trim((string) ($sl['link_url'] ?? '')); ?>
                <?php if ($href !== ''): ?><a href="<?= e($href) ?>" style="display:block;color:inherit"><?php endif; ?>
                <img src="<?= e((string) $sl['image_url']) ?>" alt="<?= e((string) ($sl['caption'] ?? '')) ?>" loading="<?= $i === 0 ? 'eager' : 'lazy' ?>">
                <?php if ((string) ($sl['caption'] ?? '') !== ''): ?>
                    <div class="hero-caption"><?= e((string) $sl['caption']) ?></div>
                <?php endif; ?>
                <?php if ($href !== ''): ?></a><?php endif; ?>
            </div>
        <?php endforeach; ?>
        <?php if (count($slides) > 1): ?>
        <div class="slider-dots" role="tablist" aria-label="Slides">
            <?php foreach ($slides as $i => $_): ?>
                <button type="button" class="<?= $i === 0 ? 'active' : '' ?>" data-go="<?= (int) $i ?>" aria-label="Slide <?= (int) ($i + 1) ?>"></button>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </section>
    <?php endif; ?>

    <section style="margin-bottom:2rem">
        <h2 style="font-family:var(--font-display);margin:0 0 1rem">Explore the site</h2>
        <div class="grid grid-3">
            <a class="card" href="<?= e(url('about.php')) ?>" style="text-decoration:none">
                <strong><i class="fas fa-circle-info" style="color:var(--accent)"></i> About</strong>
                <p style="color:var(--muted);margin:0.5rem 0 0;font-size:0.9rem">Mission, vision, and leadership.</p>
            </a>
            <a class="card" href="<?= e(url('news.php')) ?>" style="text-decoration:none">
                <strong><i class="fas fa-newspaper" style="color:var(--accent)"></i> News</strong>
                <p style="color:var(--muted);margin:0.5rem 0 0;font-size:0.9rem">Announcements and campus updates.</p>
            </a>
            <a class="card" href="<?= e(url('entertainment.php')) ?>" style="text-decoration:none">
                <strong><i class="fas fa-masks-theater" style="color:var(--accent)"></i> Entertainment</strong>
                <p style="color:var(--muted);margin:0.5rem 0 0;font-size:0.9rem">Sports, arts, and community events.</p>
            </a>
            <a class="card" href="<?= e(url('teachers.php')) ?>" style="text-decoration:none">
                <strong><i class="fas fa-chalkboard-user" style="color:var(--accent)"></i> Teachers</strong>
                <p style="color:var(--muted);margin:0.5rem 0 0;font-size:0.9rem">Meet our teaching staff.</p>
            </a>
            <a class="card" href="<?= e(url('register.php')) ?>" style="text-decoration:none">
                <strong><i class="fas fa-file-signature" style="color:var(--accent)"></i> Registration</strong>
                <p style="color:var(--muted);margin:0.5rem 0 0;font-size:0.9rem">Apply to join a partner school.</p>
            </a>
            <a class="card" href="<?= e(url('student/login.php')) ?>" style="text-decoration:none">
                <strong><i class="fas fa-right-to-bracket" style="color:var(--accent)"></i> Student portal</strong>
                <p style="color:var(--muted);margin:0.5rem 0 0;font-size:0.9rem">Secure login for approved students.</p>
            </a>
            <a class="card" href="<?= e(url('student-status.php')) ?>" style="text-decoration:none">
                <strong><i class="fas fa-magnifying-glass" style="color:var(--accent)"></i> Application status</strong>
                <p style="color:var(--muted);margin:0.5rem 0 0;font-size:0.9rem">Track registration progress.</p>
            </a>
            <a class="card" href="<?= e(url('contact.php')) ?>" style="text-decoration:none">
                <strong><i class="fas fa-envelope" style="color:var(--accent)"></i> Contact</strong>
                <p style="color:var(--muted);margin:0.5rem 0 0;font-size:0.9rem">Reach the school office.</p>
            </a>
            <a class="card" href="<?= e(url('admin/login.php')) ?>" style="text-decoration:none;border-color:rgba(201,168,76,0.45)">
                <strong><i class="fas fa-shield-halved" style="color:var(--accent)"></i> Admin dashboard</strong>
                <p style="color:var(--muted);margin:0.5rem 0 0;font-size:0.9rem">Staff console, students, chat, and CMS.</p>
            </a>
        </div>
    </section>

    <?php if ($newsPreview): ?>
    <section>
        <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:1rem;margin-bottom:1rem">
            <h2 style="font-family:var(--font-display);margin:0">Latest news</h2>
            <a class="btn" href="<?= e(url('news.php')) ?>">View all</a>
        </div>
        <div class="grid grid-3">
            <?php foreach ($newsPreview as $n): ?>
                <article class="card">
                    <h3 style="margin-top:0;font-size:1.05rem"><a href="<?= e(url('news.php')) ?>#<?= (int) $n['id'] ?>"><?= e((string) $n['title']) ?></a></h3>
                    <p style="color:var(--muted);margin:0;font-size:0.9rem"><?= e((string) ($n['excerpt'] ?? '')) ?></p>
                </article>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>
</main>

<?php if (count($slides ?? []) > 1): ?>
<script>
(function () {
    var slides = document.querySelectorAll('#homeSlider .hero-slide');
    var dots = document.querySelectorAll('#homeSlider .slider-dots button');
    var i = 0;
    function show(n) {
        i = (n + slides.length) % slides.length;
        slides.forEach(function (el, idx) { el.classList.toggle('active', idx === i); });
        dots.forEach(function (el, idx) { el.classList.toggle('active', idx === i); });
    }
    dots.forEach(function (btn) {
        btn.addEventListener('click', function () { show(parseInt(btn.getAttribute('data-go'), 10)); });
    });
    setInterval(function () { show(i + 1); }, 7000);
})();
</script>
<?php endif; ?>

<?php $chatMode = 'visitor'; require __DIR__ . '/includes/chat-widget.php'; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
</body>
</html>
