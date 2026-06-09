<?php
// Database connection function
function getDB() {
    $host = 'localhost';
    $dbname = 'lycee_sms_db';
    $username = 'root';
    $password = '';
    
    try {
        $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        return $pdo;
    } catch(PDOException $e) {
        die("Connection failed: " . $e->getMessage());
    }
}

// Escape HTML special characters
function e($string) {
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}

// Display toast message
function showToast($message, $type = 'info') {
    $_SESSION['toast'] = ['message' => $message, 'type' => $type];
}

// Display toast if exists
function displayToast() {
    if (isset($_SESSION['toast'])) {
        $toast = $_SESSION['toast'];
        unset($_SESSION['toast']);
        $icon = $toast['type'] == 'success' ? 'fa-check-circle' : 
                ($toast['type'] == 'error' ? 'fa-exclamation-circle' : 'fa-info-circle');
        return "<div class='toast {$toast['type']}'><i class='fas $icon'></i><span>{$toast['message']}</span></div>";
    }
    return '';
}

// Get all students
function getStudents() {
    $db = getDB();
    $stmt = $db->query("SELECT * FROM students ORDER BY created_at DESC");
    return $stmt->fetchAll();
}

// Get student count
function getStudentCount() {
    $db = getDB();
    $stmt = $db->query("SELECT COUNT(*) as total FROM students");
    $result = $stmt->fetch();
    return $result['total'];
}

// Get teacher count
function getTeacherCount() {
    $db = getDB();
    $stmt = $db->query("SELECT COUNT(*) as total FROM teachers");
    $result = $stmt->fetch();
    return $result['total'];
}

// Get confirmed students by level
function getConfirmedStudentsByLevel() {
    $db = getDB();
    $stmt = $db->query("SELECT level, COUNT(*) as count FROM students WHERE status = 'Confirmed' GROUP BY level");
    $result = [];
    while ($row = $stmt->fetch()) {
        $result[$row['level']] = $row['count'];
    }
    return $result;
}

// Get all news
function getAllNews() {
    $db = getDB();
    $stmt = $db->query("SELECT * FROM news WHERE status = 'Published' ORDER BY published_date DESC");
    return $stmt->fetchAll();
}

// Get school updates
function getSchoolUpdates() {
    $db = getDB();
    $stmt = $db->query("SELECT * FROM school_updates ORDER BY date DESC LIMIT 3");
    return $stmt->fetchAll();
}

// Get sports news by category
function getSportsNews($sport = null) {
    $db = getDB();
    if ($sport) {
        $stmt = $db->prepare("SELECT * FROM sports_news WHERE sport = ? ORDER BY date DESC");
        $stmt->execute([$sport]);
    } else {
        $stmt = $db->query("SELECT * FROM sports_news ORDER BY date DESC");
    }
    return $stmt->fetchAll();
}

// Register new student
function registerStudent($data) {
    $db = getDB();
    $stmt = $db->prepare("INSERT INTO students (name, dob, gender, phone, email, level, address, parent_name, parent_phone, prev_school, status, registration_date) 
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Pending', CURDATE())");
    return $stmt->execute([
        $data['name'],
        $data['dob'],
        $data['gender'],
        $data['phone'],
        $data['email'],
        $data['level'],
        $data['address'],
        $data['parent_name'],
        $data['parent_phone'],
        $data['prev_school']
    ]);
}

// Start session if not started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>