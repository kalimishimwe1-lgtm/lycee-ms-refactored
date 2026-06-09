<?php
// db_install.php - Run this file once to install database

$host = 'localhost';
$user = 'root';
$pass = '';

$conn = new mysqli($host, $user, $pass);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Read the SQL file
$sql = file_get_contents('complete_database.sql');

if ($conn->multi_query($sql)) {
    echo "✅ Database created successfully!<br>";
    echo "✅ All tables created!<br>";
    echo "✅ Sample data inserted!<br>";
    echo "<br>🔐 Login credentials:<br>";
    echo "Username: <strong>lycee</strong><br>";
    echo "Password: <strong>7654321</strong><br>";
} else {
    echo "Error: " . $conn->error;
}

$conn->close();
?>
