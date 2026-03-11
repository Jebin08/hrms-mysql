<?php
// config/db.php

$host   = "localhost";
$dbname = "hrms_mysql";
$user   = "root";
$pass   = "";           // XAMPP default is empty. Change if you set a password.

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("DB Error: " . $e->getMessage());
}

// Session start
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// CSRF token generate
function csrf_token() {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

// CSRF check
function csrf_check() {
    $token = $_POST['csrf'] ?? '';
    if (empty($_SESSION['csrf']) || $token !== $_SESSION['csrf']) {
        echo json_encode(['status' => 'error', 'msg' => 'Invalid request. Refresh and try again.']);
        exit;
    }
}

// Admin session check
function auth_check() {
    if (empty($_SESSION['admin_id'])) {
        echo json_encode(['status' => 'error', 'msg' => 'Session expired. Please login.', 'redirect' => 1]);
        exit;
    }
}

// Clean input
function clean($val) {
    return htmlspecialchars(strip_tags(trim($val)));
}
?>
