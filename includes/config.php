<?php
// ---- Database connection (PHP-MySQL) ----
session_start();

$DB_HOST = 'localhost';
$DB_USER = 'root';      // XAMPP default
$DB_PASS = '';          // XAMPP default is empty
$DB_NAME = 'dianz_restaurant';
    // full name including the if0_ prefix
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
try {
    $conn = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
    $conn->set_charset('utf8mb4');
} catch (Exception $ex) {
    die("Failed: " . mysqli_connect_error());
    die('Database connection failed. Start MySQL in XAMPP and import database.sql.');
}

// Anyone registering as staff must type this code (change it!)
define('STAFF_CODE', 'DIANZ@2026');

// ---- Helpers ----
function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function money($n) { return 'UGX ' . number_format((float)$n, 0); }
function flash($type, $msg) { $_SESSION['flash'] = [$type, $msg]; }
function show_flash() {
    if (!empty($_SESSION['flash'])) {
        [$t, $m] = $_SESSION['flash'];
        unset($_SESSION['flash']);
        echo '<div class="alert ' . e($t) . '">' . e($m) . '</div>';
    }
}
function require_login() {
    if (empty($_SESSION['user_id'])) { header('Location: ../index.php'); exit; }
}
function is_staff() { return ($_SESSION['role'] ?? '') === 'staff'; }
function require_staff() {
    require_login();
    if (!is_staff()) { flash('error', 'That action is for staff only.'); header('Location: ../pages/dashboard.php'); exit; }
}
function csrf_token() {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_check() {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) die('Invalid request token. Go back and refresh the page.');
}
