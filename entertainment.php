<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
$rows = $conn->query("SELECT * FROM entertainment WHERE status='published' ORDER BY COALESCE(published_at, created_at) DESC")->fetch_all(MYSQLI_ASSOC);
$publicAdmin = $conn->query('SELECT full_name, profile_image FROM admins ORDER BY id ASC LIMIT 1')->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Entertainment</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;600;700&family=Playfair+Display:wght@600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="<?= e(url('assets/css/app.css')) ?>">
</head>
<body>
<?php $activePage = 'entertainment'; require __DIR__ . '/includes/header.php'; ?>

<main class="container" style="padding:2rem 0 3rem">
    <div class="grid grid-2">
        <?php foreach ($rows as $n): ?>
            <article class="card" id="<?= (int) $n['id'] ?>">
                <?php if (!empty($n['image_url'])): ?>
                    <img src="<?= e((string) $n['image_url']) ?>" alt="" style="width:100%;height:200px;object-fit:cover;border-radius:12px;margin-bottom:0.75rem;border:1px solid var(--border)">
                <?php endif; ?>
                <h2 style="font-family:var(--font-display);margin:0 0 0.5rem"><?= e((string) $n['title']) ?></h2>
                <p style="color:var(--muted);font-size:0.9rem"><?= e((string) ($n['excerpt'] ?? '')) ?></p>
                <div style="margin-top:0.75rem"><?= $n['content'] ?></div>
            </article>
        <?php endforeach; ?>
    </div>
    <?php if (!$rows): ?><p style="color:var(--muted)">No posts yet.</p><?php endif; ?>
</main>
<?php $chatMode = 'visitor'; require __DIR__ . '/includes/chat-widget.php'; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
</body>
</html>
