<?php 
require_once 'config/database.php';

if (isLoggedIn()) {
    redirect('dashboard.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    
    $stmt = $pdo->prepare("SELECT * FROM admin_users WHERE username = ?");
    $stmt->execute([$username]);
    $admin = $stmt->fetch();
    
    if ($admin && password_verify($password, $admin['password_hash'])) {
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_id'] = $admin['id'];
        $_SESSION['admin_username'] = $admin['username'];
        header("Location: dashboard.php");
        exit();
    } else {
        $error = "Invalid username or password";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Login - Lycee de Muhura</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700;900&family=DM+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="login-section">
        <div class="login-card">
            <div class="lock-icon"><i class="fas fa-lock"></i></div>
            <h2>Admin Access</h2>
            <p class="login-desc">Enter credentials to access the management dashboard.</p>
            
            <?php if($error): ?>
                <div class="alert alert-error" style="background:rgba(231,76,60,0.15); color:#e74c3c; padding:10px; border-radius:8px; margin-bottom:15px;">
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <form method="POST">
                <div class="form-group">
                    <label>Username</label>
                    <input type="text" name="username" required placeholder="admin">
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" required placeholder="admin123">
                </div>
                <button type="submit" class="btn btn-primary">Sign In</button>
            </form>
            <p style="margin-top:1.5rem;font-size:0.8rem;color:var(--fg-muted);">
                Default: <strong style="color:var(--accent);">admin</strong> / <strong style="color:var(--accent);">admin123</strong>
            </p>
            <a href="index.php" class="btn btn-outline btn-sm" style="margin-top:1rem;">Back to Home</a>
        </div>
    </div>
    <script src="assets/js/main.js"></script>
</body>
</html>