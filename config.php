```php id="6o11qg"
<?php
// =========================
// START SESSION
// =========================
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// =========================
// DATABASE CONFIGURATION
// =========================
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'lycee--ms');

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");

// =========================
// GENERATE REGISTRATION CODE
// =========================
if (!function_exists('generateRegistrationCode')) {

    function generateRegistrationCode() {

        $year = date('Y');

        $random = strtoupper(substr(uniqid(), -6));

        return "LYC/" . $year . "/" . $random;
    }
}

// =========================
// SANITIZE FUNCTION
// =========================
if (!function_exists('sanitize')) {

    function sanitize($data) {

        return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
    }
}

// =========================
// ADMIN SESSION CHECK
// =========================
if (!function_exists('isAdminLoggedIn')) {

    function isAdminLoggedIn() {

        return isset($_SESSION['admin_logged_in']) &&
               $_SESSION['admin_logged_in'] === true;
    }
}

if (!function_exists('requireAdminLogin')) {

    function requireAdminLogin() {

        if (!isAdminLoggedIn()) {

            header("Location: admin-login.php");

            exit();
        }
    }
}

// =========================
// TOAST FUNCTIONS
// =========================
if (!function_exists('showToast')) {

    function showToast($message, $type = 'success') {

        $_SESSION['toast'] = [
            'message' => $message,
            'type' => $type
        ];
    }
}

if (!function_exists('displayToast')) {

    function displayToast() {

        if (isset($_SESSION['toast'])) {

            $toast = $_SESSION['toast'];

            unset($_SESSION['toast']);

            $icon = ($toast['type'] == 'success')
                ? 'fa-check-circle'
                : 'fa-exclamation-circle';

            return "
            <div class='toast {$toast['type']}'>
                <i class='fas {$icon}'></i>
                {$toast['message']}
            </div>
            ";
        }

        return '';
    }
}

// =========================
// REDIRECT FUNCTION
// =========================
if (!function_exists('redirect')) {

    function redirect($url) {

        header("Location: $url");

        exit();
    }
}

// =========================
// STATISTICS FUNCTIONS
// =========================
if (!function_exists('getTotalStudents')) {

    function getTotalStudents() {

        global $conn;

        $result = $conn->query("SELECT COUNT(*) AS total FROM students");

        $row = $result->fetch_assoc();

        return $row['total'] ?? 0;
    }
}

if (!function_exists('getPendingStudents')) {

    function getPendingStudents() {

        global $conn;

        $result = $conn->query("
            SELECT COUNT(*) AS total
            FROM students
            WHERE status='pending'
        ");

        $row = $result->fetch_assoc();

        return $row['total'] ?? 0;
    }
}

if (!function_exists('getApprovedStudents')) {

    function getApprovedStudents() {

        global $conn;

        $result = $conn->query("
            SELECT COUNT(*) AS total
            FROM students
            WHERE status='approved'
        ");

        $row = $result->fetch_assoc();

        return $row['total'] ?? 0;
    }
}

if (!function_exists('getUnreadMessages')) {

    function getUnreadMessages() {

        global $conn;

        $result = $conn->query("
            SELECT COUNT(*) AS total
            FROM messages
            WHERE status='unread'
        ");

        $row = $result->fetch_assoc();

        return $row['total'] ?? 0;
    }
}

if (!function_exists('getAllStudents')) {

    function getAllStudents() {

        global $conn;

        $result = $conn->query("
            SELECT *
            FROM students
            ORDER BY created_at DESC
        ");

        return $result->fetch_all(MYSQLI_ASSOC);
    }
}

// =========================
// RWANDA PROVINCES
// =========================
if (!function_exists('getRwandanProvinces')) {

    function getRwandanProvinces() {

        return [

            'Kigali City' => [
                'Gasabo',
                'Kicukiro',
                'Nyarugenge'
            ],

            'Southern Province' => [
                'Nyanza',
                'Gisagara',
                'Nyaruguru',
                'Huye',
                'Nyamagabe',
                'Ruhango',
                'Muhanga',
                'Kamonyi'
            ],

            'Western Province' => [
                'Karongi',
                'Rutsiro',
                'Rubavu',
                'Nyabihu',
                'Ngororero',
                'Rusizi',
                'Nyamasheke'
            ],

            'Northern Province' => [
                'Rulindo',
                'Gakenke',
                'Musanze',
                'Burera',
                'Gicumbi'
            ],

            'Eastern Province' => [
                'Bugesera',
                'Ngoma',
                'Kirehe',
                'Kayonza',
                'Nyagatare',
                'Rwamagana',
                'Gatsibo'
            ]
        ];
    }
}
?>
```
