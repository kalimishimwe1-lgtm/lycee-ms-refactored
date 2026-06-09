<?php
session_start();
$host = 'localhost';
$dbname = 'lycee_sms';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = $_POST['username'];
    $pass = $_POST['password'];
    
    // Direct comparison
    $stmt = $pdo->prepare("SELECT * FROM admin_users WHERE username = ? AND password = ?");
    $stmt->execute([$user, $pass]);
    $admin = $stmt->fetch();
    
    if ($admin) {
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_username'] = $admin['username'];
        header("Location: dashboard.php");
        exit();
    } else {
        $error = "Invalid username or password!";
    }
}

// Check current admin in database
$stmt = $pdo->query("SELECT username, password FROM admin_users");
$current_admin = $stmt->fetch();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Test Login - Lycee de Muhura</title>
    <style>
        body { font-family: Arial; background: #0a0a0a; color: white; display: flex; justify-content: center; align-items: center; height: 100vh; }
        .box { background: #161616; padding: 2rem; border-radius: 10px; width: 380px; border: 1px solid #c9a84c; }
        h2 { color: #c9a84c; }
        input { width: 100%; padding: 10px; margin: 10px 0; background: #1a1a1a; border: 1px solid #333; color: white; border-radius: 5px; }
        button { width: 100%; padding: 10px; background: #c9a84c; border: none; cursor: pointer; border-radius: 5px; font-weight: bold; }
        .error { background: #e74c3c; padding: 10px; border-radius: 5px; margin-bottom: 15px; }
        .info { background: #2ecc71; padding: 10px; border-radius: 5px; margin-bottom: 15px; font-size: 12px; }
        .warning { background: #f39c12; padding: 10px; border-radius: 5px; margin-top: 15px; font-size: 12px; color: black; }
    </style>
</head>
<body>
    <div class="box">
        <h2>Test Login</h2>
        <?php if($error): ?><div class="error"><?php echo $error; ?></div><?php endif; ?>
        <div class="info">
            <strong>New Credentials (No Hash):</strong><br>
            Username: lycee<br>
            Password: 123456789
        </div>
        <?php if($current_admin): ?>
        <div class="warning">
            <i class="fas fa-database"></i> Current admin in DB:<br>
            Username: <strong><?php echo $current_admin['username']; ?></strong><br>
            Password: <strong><?php echo $current_admin['password']; ?></strong>
        </div>
        <?php endif; ?>
        <form method="POST">
            <input type="text" name="username" placeholder="Username (lycee)" required>
            <input type="password" name="password" placeholder="Password (123456789)" required>
            <button type="submit">Login</button>
        </form>
    </div>
</body>
</html>