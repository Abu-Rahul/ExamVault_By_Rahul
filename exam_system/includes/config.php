<?php
// Database Configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'exam_system');
define('SITE_URL', 'http://localhost/exam_system');

// Site Configuration
define('SITE_NAME', 'ExamVault');
define('SITE_OWNER', 'Abu Rahul Nafis');
define('SITE_DEPT', 'Dept. of ECE, RUET');
//define('SITE_URL', 'http://localhost/exam_system');

// Session Config
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database Connection
function getDB() {
    static $conn = null;
    if ($conn === null) {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        if ($conn->connect_error) {
            die(json_encode(['error' => 'Database connection failed: ' . $conn->connect_error]));
        }
        $conn->set_charset('utf8mb4');
    }
    return $conn;
}

// Utility Functions
function sanitize($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

function redirect($url) {
    header("Location: $url");
    exit;
}

function isAdminLoggedIn() {
    return isset($_SESSION['admin_id']) && !empty($_SESSION['admin_id']);
}

function isStudentLoggedIn() {
    return isset($_SESSION['student_id']) && !empty($_SESSION['student_id']);
}

function requireAdmin() {
    if (!isAdminLoggedIn()) {
        redirect(SITE_URL . '/admin/login.php');
    }
}

function requireStudent() {
    if (!isStudentLoggedIn()) {
        redirect(SITE_URL . '/student/login.php');
    }
}

function hashPassword($password) {
    return password_hash($password, PASSWORD_BCRYPT);
}

function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

function timeAgo($datetime) {
    $time = strtotime($datetime);
    $diff = time() - $time;
    if ($diff < 60) return $diff . 's ago';
    if ($diff < 3600) return floor($diff/60) . 'm ago';
    if ($diff < 86400) return floor($diff/3600) . 'h ago';
    return floor($diff/86400) . 'd ago';
}

function getGrade($percentage) {
    if ($percentage >= 80) return ['A+', '#00c853'];
    if ($percentage >= 70) return ['A', '#64dd17'];
    if ($percentage >= 60) return ['B+', '#aeea00'];
    if ($percentage >= 50) return ['B', '#ffd600'];
    if ($percentage >= 40) return ['C', '#ff6d00'];
    return ['F', '#d50000'];
}
?>
