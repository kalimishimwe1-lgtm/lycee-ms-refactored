<?php
$host = 'localhost';
$dbname = 'lycee_sms';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Check if table exists
    $table_check = $pdo->query("SHOW TABLES LIKE 'admin_users'");
    if($table_check->rowCount() == 0) {
        // Create table if not exists
        $pdo->exec("CREATE TABLE admin_users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(50) NOT NULL UNIQUE,
            password VARCHAR(255) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");
        echo "✅ Table 'admin_users' created successfully!<br>";
    } else {
        // Check if column exists
        $col_check = $pdo->query("SHOW COLUMNS FROM admin_users LIKE 'password'");
        if($col_check->rowCount() == 0) {
            // Add password column if missing
            $pdo->exec("ALTER TABLE admin_users ADD COLUMN password VARCHAR(255) NOT NULL AFTER username");
            echo "✅ Column 'password' added successfully!<br>";
        } else {
            echo "✅ Column 'password' already exists.<br>";
        }
        
        // Check if password_hash column exists (old version)
        $hash_check = $pdo->query("SHOW COLUMNS FROM admin_users LIKE 'password_hash'");
        if($hash_check->rowCount() > 0) {
            // Rename password_hash to password
            $pdo->exec("ALTER TABLE admin_users CHANGE password_hash password VARCHAR(255)");
            echo "✅ Renamed 'password_hash' to 'password'<br>";
        }
    }
    
    // Delete existing admin
    $pdo->exec("DELETE FROM admin_users");
    
    // Insert new admin with plain password
    $stmt = $pdo->prepare("INSERT INTO admin_users (username, password) VALUES (?, ?)");
    $stmt->execute(['lycee', '123456789']);
    echo "✅ Admin user created: lycee / 123456789<br>";
    
    echo "<hr>";
    echo "<h2 style='color:green;'>✓ Database fixed successfully!</h2>";
    echo "<p>Username: <strong>lycee</strong></p>";
    echo "<p>Password: <strong>123456789</strong></p>";
    echo "<a href='login.php' style='display:inline-block; margin-top:15px; padding:10px 20px; background:#c9a84c; color:black; text-decoration:none; border-radius:5px;'>Click here to login</a>";
    
} catch(PDOException $e) {
    echo "<h2 style='color:red;'>Error: " . $e->getMessage() . "</h2>";
}
?>