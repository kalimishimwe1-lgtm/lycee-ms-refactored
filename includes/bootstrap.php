<?php
declare(strict_types=1);

if (!defined('SMS_ROOT')) {
    define('SMS_ROOT', dirname(__DIR__));
}

if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
    ]);
}

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'lycee_ms');

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    $conn->set_charset('utf8mb4');
} catch (Throwable $e) {
    http_response_code(500);
    die('Database connection failed. Import database/install.sql and check config in includes/bootstrap.php.');
}

$autoload = SMS_ROOT . '/vendor/autoload.php';
if (is_file($autoload)) {
    require_once $autoload;
}

function app_root_url(): string
{
    $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
    $dir = $scriptDir;
    while (preg_match('#/(admin|api|student)$#', $dir)) {
        $dir = dirname($dir);
    }
    if ($dir === '/' || $dir === '\\' || $dir === '.') {
        return '';
    }
    return rtrim($dir, '/');
}

function url(string $path = ''): string
{
    $base = app_root_url();
    $path = ltrim($path, '/');
    if ($base === '') {
        return '/' . $path;
    }
    return $base . '/' . $path;
}

function asset(string $path): string
{
    return url('assets/' . ltrim($path, '/'));
}

function e(?string $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}

function redirect(string $path): void
{
    if (!preg_match('#^https?://#i', $path)) {
        $path = url($path);
    }
    header('Location: ' . $path);
    exit;
}

function admin_totp_columns_ready(mysqli $c): bool
{
    static $ready = null;
    if ($ready !== null) {
        return $ready;
    }
    $r = @$c->query("SHOW COLUMNS FROM admins LIKE 'totp_enabled'");
    $ready = $r && $r->num_rows > 0;
    return $ready;
}

function is_admin(): bool
{
    return !empty($_SESSION['admin_id']);
}

function require_admin(): void
{
    if (!is_admin()) {
        redirect('admin/login.php');
    }
}

function is_student(): bool
{
    return !empty($_SESSION['student_id']);
}

function require_student(): void
{
    if (!is_student()) {
        redirect('student/login.php');
    }
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_verify(?string $t): bool
{
    return is_string($t) && isset($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $t);
}

function flash(string $key, ?string $msg = null): ?string
{
    if ($msg !== null) {
        $_SESSION['flash'][$key] = $msg;
        return null;
    }
    $v = $_SESSION['flash'][$key] ?? null;
    unset($_SESSION['flash'][$key]);
    return is_string($v) ? $v : null;
}

function generate_registration_code(): string
{
    return 'REG-' . strtoupper(bin2hex(random_bytes(4)));
}

function rwanda_districts(): array
{
    return [
        'Kigali City' => ['Gasabo', 'Kicukiro', 'Nyarugenge'],
        'Northern' => ['Burera', 'Gakenke', 'Gicumbi', 'Musanze', 'Rulindo'],
        'Southern' => ['Gisagara', 'Huye', 'Kamonyi', 'Muhanga', 'Nyamagabe', 'Nyanza', 'Nyaruguru', 'Ruhango'],
        'Eastern' => ['Bugesera', 'Gatsibo', 'Kayonza', 'Kirehe', 'Ngoma', 'Nyagatare', 'Rwamagana'],
        'Western' => ['Karongi', 'Ngororero', 'Nyabihu', 'Nyamasheke', 'Rubavu', 'Rusizi', 'Rutsiro'],
    ];
}

function admin_user(mysqli $c): ?array
{
    if (!is_admin()) {
        return null;
    }
    $id = (int) $_SESSION['admin_id'];
    $st = $c->prepare('SELECT id, username, full_name, email, profile_image FROM admins WHERE id=? LIMIT 1');
    $st->bind_param('i', $id);
    $st->execute();
    $row = $st->get_result()->fetch_assoc();
    return $row ?: null;
}

function active_schools(mysqli $c): array
{
    $r = $c->query("SELECT id, name, slug FROM schools WHERE is_active=1 ORDER BY name");
    return $r ? $r->fetch_all(MYSQLI_ASSOC) : [];
}

function count_query(mysqli $c, string $sql): int
{
    $r = $c->query($sql);
    if (!$r) {
        return 0;
    }
    $row = $r->fetch_row();
    return (int) ($row[0] ?? 0);
}

function ensure_chat_visitor_token(): string
{
    if (empty($_SESSION['chat_visitor_token'])) {
        $_SESSION['chat_visitor_token'] = bin2hex(random_bytes(16));
    }
    return (string) $_SESSION['chat_visitor_token'];
}

function slugify(string $s): string
{
    $s = strtolower(trim($s));
    $s = preg_replace('/[^a-z0-9]+/', '-', $s);
    $s = trim((string) $s, '-');
    return $s !== '' ? $s : 'item';
}
