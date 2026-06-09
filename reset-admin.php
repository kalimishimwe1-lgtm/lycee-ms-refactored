<?php
$host = 'localhost';
$dbname = 'lycee_sms';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Create table if not exists
    $pdo->exec("CREATE TABLE IF NOT EXISTS admin_users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    
    // Delete existing admins
    $pdo->exec("DELETE FROM admin_users");
    
    // Insert new admin with plain password
    $stmt = $pdo->prepare("INSERT INTO admin_users (username, password) VALUES (?, ?)");
    $stmt->execute(['lycee', '123456789']);
    
    echo "<h2 style='color:green;'>✓ Admin reset successful!</h2>";
    echo "<p>Username: <strong>lycee</strong></p>";
    echo "<p>Password: <strong>123456789</strong></p>";
    echo "<hr>";
    echo "<p><strong>Note:</strong> No hash used - plain text password</p>";
    echo "<a href='login.php' style='display:inline-block; margin-top:15px; padding:10px 20px; background:#c9a84c; color:black; text-decoration:none; border-radius:5px;'>Click here to login</a>";
    
} catch(PDOException $e) {
    echo "<h2 style='color:red;'>Error: " . $e->getMessage() . "</h2>";
    echo "<p>Make sure database 'lycee_sms' exists</p>";
}
?>