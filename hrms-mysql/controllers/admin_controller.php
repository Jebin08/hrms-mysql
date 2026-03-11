<?php
// controllers/admin_controller.php

require_once '../config/db.php';

$action = $_POST['action'] ?? '';

// ── REGISTER ─────────────────────────────────────
if ($action == 'register') {

    csrf_check();

    $name  = clean($_POST['name'] ?? '');
    $email = clean($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';
    $cpass = $_POST['confirm_password'] ?? '';

    // Server validation
    if (empty($name)) {
        echo json_encode(['status' => 'error', 'field' => 'name', 'msg' => 'Name is required.']); exit;
    }
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['status' => 'error', 'field' => 'email', 'msg' => 'Valid email is required.']); exit;
    }
    if (strlen($pass) < 6) {
        echo json_encode(['status' => 'error', 'field' => 'pass', 'msg' => 'Password min 6 characters.']); exit;
    }
    if ($pass !== $cpass) {
        echo json_encode(['status' => 'error', 'field' => 'cpass', 'msg' => 'Passwords do not match.']); exit;
    }

    // Check email exists
    $stmt = $pdo->prepare("SELECT id FROM admins WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        echo json_encode(['status' => 'error', 'field' => 'email', 'msg' => 'Email already registered.']); exit;
    }

    $hashed = password_hash($pass, PASSWORD_BCRYPT);
    $stmt = $pdo->prepare("INSERT INTO admins (name, email, password) VALUES (?, ?, ?)");
    $stmt->execute([$name, $email, $hashed]);

    echo json_encode(['status' => 'success', 'msg' => 'Registered successfully! Redirecting...']);
    exit;
}

// ── LOGIN ────────────────────────────────────────
if ($action == 'login') {

    csrf_check();

    $email = clean($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';

    if (empty($email)) {
        echo json_encode(['status' => 'error', 'field' => 'email', 'msg' => 'Email is required.']); exit;
    }
    if (empty($pass)) {
        echo json_encode(['status' => 'error', 'field' => 'pass', 'msg' => 'Password is required.']); exit;
    }

    $stmt = $pdo->prepare("SELECT * FROM admins WHERE email = ?");
    $stmt->execute([$email]);
    $admin = $stmt->fetch();

    if ($admin && password_verify($pass, $admin['password'])) {
        session_regenerate_id(true);
        $_SESSION['admin_id']   = $admin['id'];
        $_SESSION['admin_name'] = $admin['name'];
        echo json_encode(['status' => 'success', 'msg' => 'Login successful!']);
    } else {
        echo json_encode(['status' => 'error', 'field' => 'pass', 'msg' => 'Invalid email or password.']);
    }
    exit;
}

// ── LOGOUT ───────────────────────────────────────
if ($action == 'logout') {
    $_SESSION = [];
    session_destroy();
    echo json_encode(['status' => 'success']);
    exit;
}

echo json_encode(['status' => 'error', 'msg' => 'Unknown action.']);
