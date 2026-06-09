<?php session_start(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us - Lycee de Muhura</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700;800;900&family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Poppins', sans-serif;
            background: #0a0a0a;
            color: #f0ece4;
        }
        .navbar {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            background: rgba(10,10,10,0.95);
            backdrop-filter: blur(20px);
            border-bottom: 1px solid #2a2a2a;
            padding: 0 2rem;
            height: 70px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            z-index: 1000;
        }
        .nav-brand { display: flex; align-items: center; gap: 12px; text-decoration: none; }
        .logo-icon { width: 42px; height: 42px; }
        .nav-brand-text { font-family: 'Playfair Display', serif; font-weight: 700; font-size: 1.2rem; color: #f0ece4; }
        .nav-brand-text span { color: #c9a84c; }
        .nav-links { display: flex; align-items: center; gap: 8px; list-style: none; }
        .nav-links a {
            text-decoration: none;
            color: #8a8578;
            font-size: 0.9rem;
            font-weight: 500;
            padding: 8px 16px;
            border-radius: 10px;
            transition: all 0.3s;
        }
        .nav-links a:hover, .nav-links a.active { color: #c9a84c; background: rgba(201,168,76,0.1); }
        .mobile-toggle {
            display: none;
            background: none;
            border: none;
            color: #f0ece4;
            font-size: 1.5rem;
            cursor: pointer;
        }
        .contact-hero {
            padding: 120px 2rem 60px;
            text-align: center;
            background: linear-gradient(135deg, #0a0a0a 0%, #1a1a2e 100%);
        }
        .contact-hero h1 {
            font-family: 'Playfair Display', serif;
            font-size: 3rem;
            margin-bottom: 1rem;
        }
        .contact-hero h1 span { color: #c9a84c; }
        .contact-section {
            max-width: 1200px;
            margin: 0 auto;
            padding: 60px 2rem;
        }
        .contact-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 40px;
        }
        .info-card {
            background: #161616;
            border: 1px solid #2a2a2a;
            border-radius: 20px;
            padding: 30px;
            text-align: center;
        }
        .info-card i {
            font-size: 40px;
            color: #c9a84c;
            margin-bottom: 20px;
        }
        .info-card h3 { margin-bottom: 15px; }
        .info-card p { color: #8a8578; line-height: 1.6; }
        .footer {
            background: #111111;
            border-top: 1px solid #2a2a2a;
            padding: 2rem;
            text-align: center;
            color: #8a8578;
        }
        @media (max-width: 768px) {
            .mobile-toggle { display: block; }
            .nav-links {
                position: fixed;
                top: 70px;
                left: 0;
                right: 0;
                background: rgba(10,10,10,0.95);
                flex-direction: column;
                padding: 1rem;
                display: none;
            }
            .nav-links.open { display: flex; }
            .contact-hero h1 { font-size: 2rem; }
        }
    </style>
</head>
<body>
<?php $activePage = 'contact'; require __DIR__ . '/includes/header.php'; ?>

<nav class="navbar">
    <a class="nav-brand" href="index.php">
        <svg class="logo-icon" viewBox="0 0 100 100">
            <path d="M50 5 L90 20 L90 55 Q90 85 50 97 Q10 85 10 55 L10 20 Z" fill="none" stroke="#c9a84c" stroke-width="2.5"/>
            <path d="M50 38 L30 28 L35 35 L50 42 Z" fill="#c9a84c" opacity="0.9"/>
            <path d="M50 38 L70 28 L65 35 L50 42 Z" fill="#c9a84c" opacity="0.9"/>
            <ellipse cx="50" cy="48" rx="5" ry="8" fill="#c9a84c"/>
            <circle cx="50" cy="36" r="4" fill="#c9a84c"/>
        </svg>
        <div class="nav-brand-text">Lycee SMS<br><span>System</span></div>
    </a>
    <button class="mobile-toggle" onclick="toggleMobileMenu()">
        <i class="fas fa-bars"></i>
    </button>
    <ul class="nav-links" id="navLinks">
        <li><a href="index.php">Home</a></li>
        <li><a href="register.php">Registration</a></li>
        <li><a href="about.php">About</a></li>
        <li><a href="news.php">News</a></li>
        <li><a href="entertainment.php">Entertainment</a></li>
        <li><a href="contact.php" class="active">Contact</a></li>
        <li><a href="login.php" class="btn-admin">Admin</a></li>
    </ul>
</nav>

<section class="contact-hero">
    <h1>Contact <span>Us</span></h1>
    <p>We'd love to hear from you. Reach out with any questions or concerns.</p>
</section>

<div class="contact-section">
    <div class="contact-grid">
        <div class="info-card">
            <i class="fas fa-map-marker-alt"></i>
            <h3>Visit Us</h3>
            <p>KG 123 Street, Kacyiru<br>Kigali, Rwanda</p>
        </div>
        <div class="info-card">
            <i class="fas fa-phone-alt"></i>
            <h3>Call Us</h3>
            <p>+250 788 123 456<br>+250 788 123 457</p>
        </div>
        <div class="info-card">
            <i class="fas fa-envelope"></i>
            <h3>Email Us</h3>
            <p>info@lyceemuhura.rw<br>admissions@lyceemuhura.rw</p>
        </div>
        <div class="info-card">
            <i class="fas fa-clock"></i>
            <h3>Office Hours</h3>
            <p>Monday - Friday: 8:00 AM - 5:00 PM<br>Saturday: 9:00 AM - 1:00 PM</p>
        </div>
    </div>
</div>

<footer class="footer">
    <p>&copy; 2026 Lycee de Muhura. All rights reserved.</p>
</footer>

<script>
    function toggleMobileMenu() {
        document.getElementById('navLinks').classList.toggle('open');
    }
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
</body>
</html>