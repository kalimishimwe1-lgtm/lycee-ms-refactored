<?php
$host = 'localhost';
$dbname = 'lycee_sms';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<h2>🔧 Fixing Database...</h2>";
    
    // Drop existing admin_users table
    $pdo->exec("DROP TABLE IF EXISTS admin_users");
    echo "✅ Dropped old admin_users table<br>";
    
    // Create new admin_users table with correct structure
    $pdo->exec("CREATE TABLE admin_users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    echo "✅ Created new admin_users table with 'password' column<br>";
    
    // Insert admin user
    $stmt = $pdo->prepare("INSERT INTO admin_users (username, password) VALUES (?, ?)");
    $stmt->execute(['lycee', '123456789']);
    echo "✅ Admin user created: lycee / 123456789<br>";
    
    // Verify
    $check = $pdo->query("SELECT * FROM admin_users");
    $admin = $check->fetch();
    
    echo "<hr>";
    echo "<h3 style='color:green;'>✓ DATABASE FIXED SUCCESSFULLY!</h3>";
    echo "<p><strong>Username:</strong> " . $admin['username'] . "</p>";
    echo "<p><strong>Password:</strong> 123456789</p>";
    echo "<hr>";
    echo "<a href='login.php' style='display:inline-block; padding:10px 20px; background:#c9a84c; color:black; text-decoration:none; border-radius:5px;'>← Go to Login Page</a>";
    
} catch(PDOException $e) {
    echo "<h2 style='color:red;'>Error: " . $e->getMessage() . "</h2>";
    echo "<p>Make sure database 'lycee_sms' exists. If not, create it in phpMyAdmin first.</p>";
}
?>