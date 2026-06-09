<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
$sections = $conn->query("SELECT * FROM about_content ORDER BY FIELD(section_key,'mission','vision')")->fetch_all(MYSQLI_ASSOC);
$publicAdmin = $conn->query('SELECT full_name, profile_image FROM admins ORDER BY id ASC LIMIT 1')->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;600;700&family=Playfair+Display:wght@600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="<?= e(url('assets/css/app.css')) ?>">
</head>
<body>
<?php $activePage = 'about'; require __DIR__ . '/includes/header.php'; ?>

<main class="container" style="padding:2rem 0 3rem">
    <?php foreach ($sections as $s): ?>
        <article class="card" style="margin-bottom:1.25rem" id="<?= e((string) $s['section_key']) ?>">
            <?php if (!empty($s['image_url'])): ?>
                <img src="<?= e((string) $s['image_url']) ?>" alt="" style="max-height:220px;width:100%;object-fit:cover;border-radius:12px;margin-bottom:1rem;border:1px solid var(--border)">
            <?php endif; ?>
            <h1 style="font-family:var(--font-display);margin-top:0"><?= e((string) ($s['title'] ?? '')) ?></h1>
            <div style="color:var(--muted)"><?= $s['body'] ?></div>
        </article>
    <?php endforeach; ?>
</main>
<?php $chatMode = 'visitor'; require __DIR__ . '/includes/chat-widget.php'; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
</body>
</html>
