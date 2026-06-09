<?php
// Run this file to setup database
$host = 'localhost';
$user = 'root';
$pass = '';

$conn = new mysqli($host, $user, $pass);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Create database (using lycee_ms because - is problematic)
$dbname = 'lycee_ms';
$sql = "CREATE DATABASE IF NOT EXISTS `$dbname`";
if ($conn->query($sql)) {
    echo "✅ Database '$dbname' created!<br>";
} else {
    echo "❌ Error: " . $conn->error . "<br>";
}

$conn->select_db($dbname);

// Create tables
$tables = [
    "CREATE TABLE IF NOT EXISTS admin_users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        full_name VARCHAR(100),
        role VARCHAR(50) DEFAULT 'admin',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )",
    
    "CREATE TABLE IF NOT EXISTS students (
        id INT AUTO_INCREMENT PRIMARY KEY,
        registration_code VARCHAR(20) UNIQUE,
        first_name VARCHAR(50) NOT NULL,
        last_name VARCHAR(50) NOT NULL,
        email VARCHAR(100) NOT NULL UNIQUE,
        phone VARCHAR(20),
        level VARCHAR(20) NOT NULL,
        parent_name VARCHAR(100),
        parent_phone VARCHAR(20),
        address TEXT,
        status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )",
    
    "CREATE TABLE IF NOT EXISTS messages (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        email VARCHAR(100),
        phone VARCHAR(20),
        message TEXT NOT NULL,
        admin_reply TEXT,
        status ENUM('unread', 'read', 'replied') DEFAULT 'unread',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )",
    
    "CREATE TABLE IF NOT EXISTS news (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(200) NOT NULL,
        content TEXT NOT NULL,
        image_url VARCHAR(500),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )"
];

foreach ($tables as $table_sql) {
    if ($conn->query($table_sql)) {
        echo "✅ Table created!<br>";
    } else {
        echo "❌ Error: " . $conn->error . "<br>";
    }
}

// Insert admin
$admin_pass = password_hash('admin123', PASSWORD_DEFAULT);
$conn->query("INSERT INTO admin_users (username, password, full_name) VALUES 
('admin', '$admin_pass', 'System Administrator')
ON DUPLICATE KEY UPDATE username = username");

// Insert sample news
$conn->query("INSERT INTO news (title, content) VALUES 
('Welcome to Lycee de Muhura', 'We are excited to announce the opening of registration for the 2026 academic year.'),
('New Computer Lab Opens', 'Our new state-of-the-art computer laboratory is now open for all students.')
ON DUPLICATE KEY UPDATE title = title");

echo "<hr>";
echo "<h2 style='color:green;'>✓ INSTALLATION COMPLETE!</h2>";
echo "<p><strong>Login Credentials:</strong></p>";
echo "<ul>";
echo "<li>Username: <strong>admin</strong></li>";
echo "<li>Password: <strong>admin123</strong></li>";
echo "</ul>";
echo "<a href='admin-login.php' style='padding:10px 20px; background:#4CAF50; color:white; text-decoration:none; border-radius:5px;'>Go to Admin Login →</a>";
echo "&nbsp;&nbsp;";
echo "<a href='index.php' style='padding:10px 20px; background:#c9a84c; color:black; text-decoration:none; border-radius:5px;'>Go to Homepage →</a>";

$conn->close();
?>