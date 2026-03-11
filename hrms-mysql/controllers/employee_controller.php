<?php
// controllers/employee_controller.php

require_once '../config/db.php';

$action = $_POST['action'] ?? $_GET['action'] ?? '';

// ── GET DISTRICTS (dynamic dropdown) ─────────────
if ($action == 'get_districts') {
    $state_id = (int)($_GET['state_id'] ?? 0);
    $stmt = $pdo->prepare("SELECT id, name FROM districts WHERE state_id = ? ORDER BY name");
    $stmt->execute([$state_id]);
    echo json_encode($stmt->fetchAll());
    exit;
}

// ── GET SINGLE EMPLOYEE (for edit form) ──────────
if ($action == 'get_employee') {
    auth_check();
    $id = (int)($_GET['id'] ?? 0);
    $stmt = $pdo->prepare("
        SELECT e.*, s.name AS state_name, d.name AS district_name
        FROM employees e
        LEFT JOIN states s    ON e.state_id    = s.id
        LEFT JOIN districts d ON e.district_id = d.id
        WHERE e.id = ?
    ");
    $stmt->execute([$id]);
    $emp = $stmt->fetch();
    echo json_encode($emp ? $emp : ['status' => 'error']);
    exit;
}

// ── GET ALL EMPLOYEES (dashboard table) ──────────
if ($action == 'get_all') {
    auth_check();
    $stmt = $pdo->query("
        SELECT e.*, s.name AS state_name, d.name AS district_name
        FROM employees e
        LEFT JOIN states s    ON e.state_id    = s.id
        LEFT JOIN districts d ON e.district_id = d.id
        ORDER BY e.created_at DESC
    ");
    echo json_encode($stmt->fetchAll());
    exit;
}

// ── ADD EMPLOYEE ──────────────────────────────────
if ($action == 'add') {
    auth_check();
    csrf_check();

    // Collect inputs
    $name     = clean($_POST['name']            ?? '');
    $email    = clean($_POST['email']           ?? '');
    $phone    = clean($_POST['phone']           ?? '');
    $age      = (int)($_POST['age']             ?? 0);
    $state_id = (int)($_POST['state_id']        ?? 0);
    $dist_id  = (int)($_POST['district_id']     ?? 0);
    $gender   = clean($_POST['gender']          ?? '');
    $skills   = isset($_POST['skills']) ? implode(', ', $_POST['skills']) : '';
    $username = clean($_POST['username']        ?? '');
    $pass     = $_POST['password']              ?? '';
    $cpass    = $_POST['confirm_password']      ?? '';

    // Server validation
    $err = validate_employee($name, $email, $phone, $age, $state_id, $dist_id, $gender, $skills, $username, $pass, $cpass, false);
    if ($err) { echo json_encode($err); exit; }

    // Check duplicate email
    $stmt = $pdo->prepare("SELECT id FROM employees WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) { echo json_encode(['status' => 'error', 'field' => 'email', 'msg' => 'Email already used.']); exit; }

    // Check duplicate username
    $stmt = $pdo->prepare("SELECT id FROM employees WHERE username = ?");
    $stmt->execute([$username]);
    if ($stmt->fetch()) { echo json_encode(['status' => 'error', 'field' => 'username', 'msg' => 'Username already taken.']); exit; }

    // File upload
    $file_path = handle_upload();
    if (isset($file_path['status'])) { echo json_encode($file_path); exit; }

    // Direct INSERT into MySQL
    $hashed = password_hash($pass, PASSWORD_BCRYPT);
    $stmt = $pdo->prepare("
        INSERT INTO employees (name, email, phone, age, state_id, district_id, gender, skills, file_path, username, password)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([$name, $email, $phone, $age, $state_id, $dist_id, $gender, $skills, $file_path, $username, $hashed]);

    // MySQL lastInsertId() - gets the new auto_increment id
    $new_id = $pdo->lastInsertId();

    echo json_encode(['status' => 'success', 'msg' => 'Employee added successfully!', 'id' => $new_id]);
    exit;
}

// ── EDIT EMPLOYEE ─────────────────────────────────
if ($action == 'edit') {
    auth_check();
    csrf_check();

    $id       = (int)($_POST['emp_id']          ?? 0);
    $name     = clean($_POST['name']            ?? '');
    $email    = clean($_POST['email']           ?? '');
    $phone    = clean($_POST['phone']           ?? '');
    $age      = (int)($_POST['age']             ?? 0);
    $state_id = (int)($_POST['state_id']        ?? 0);
    $dist_id  = (int)($_POST['district_id']     ?? 0);
    $gender   = clean($_POST['gender']          ?? '');
    $skills   = isset($_POST['skills']) ? implode(', ', $_POST['skills']) : '';
    $username = clean($_POST['username']        ?? '');
    $pass     = $_POST['password']              ?? '';
    $cpass    = $_POST['confirm_password']      ?? '';

    // Server validation (is_edit = true so password is optional)
    $err = validate_employee($name, $email, $phone, $age, $state_id, $dist_id, $gender, $skills, $username, $pass, $cpass, true);
    if ($err) { echo json_encode($err); exit; }

    // Duplicate email check - exclude self
    $stmt = $pdo->prepare("SELECT id FROM employees WHERE email = ? AND id != ?");
    $stmt->execute([$email, $id]);
    if ($stmt->fetch()) { echo json_encode(['status' => 'error', 'field' => 'email', 'msg' => 'Email already used.']); exit; }

    // Duplicate username check - exclude self
    $stmt = $pdo->prepare("SELECT id FROM employees WHERE username = ? AND id != ?");
    $stmt->execute([$username, $id]);
    if ($stmt->fetch()) { echo json_encode(['status' => 'error', 'field' => 'username', 'msg' => 'Username already taken.']); exit; }

    // File upload (optional on edit)
    $file_path = '';
    if (!empty($_FILES['emp_file']['name'])) {
        $file_path = handle_upload();
        if (isset($file_path['status'])) { echo json_encode($file_path); exit; }
    }

    // Direct UPDATE - 4 cases based on password and file
    if (!empty($pass)) {
        $hashed = password_hash($pass, PASSWORD_BCRYPT);

        if (!empty($file_path)) {
            // new password + new file uploaded
            $stmt = $pdo->prepare("
                UPDATE employees
                SET name=?, email=?, phone=?, age=?, state_id=?, district_id=?,
                    gender=?, skills=?, file_path=?, username=?, password=?, updated_at=NOW()
                WHERE id=?
            ");
            $stmt->execute([$name, $email, $phone, $age, $state_id, $dist_id, $gender, $skills, $file_path, $username, $hashed, $id]);
        } else {
            // new password + keep old file
            $stmt = $pdo->prepare("
                UPDATE employees
                SET name=?, email=?, phone=?, age=?, state_id=?, district_id=?,
                    gender=?, skills=?, username=?, password=?, updated_at=NOW()
                WHERE id=?
            ");
            $stmt->execute([$name, $email, $phone, $age, $state_id, $dist_id, $gender, $skills, $username, $hashed, $id]);
        }

    } else {

        if (!empty($file_path)) {
            // no password change + new file uploaded
            $stmt = $pdo->prepare("
                UPDATE employees
                SET name=?, email=?, phone=?, age=?, state_id=?, district_id=?,
                    gender=?, skills=?, file_path=?, username=?, updated_at=NOW()
                WHERE id=?
            ");
            $stmt->execute([$name, $email, $phone, $age, $state_id, $dist_id, $gender, $skills, $file_path, $username, $id]);
        } else {
            // no password change + keep old file
            $stmt = $pdo->prepare("
                UPDATE employees
                SET name=?, email=?, phone=?, age=?, state_id=?, district_id=?,
                    gender=?, skills=?, username=?, updated_at=NOW()
                WHERE id=?
            ");
            $stmt->execute([$name, $email, $phone, $age, $state_id, $dist_id, $gender, $skills, $username, $id]);
        }
    }

    echo json_encode(['status' => 'success', 'msg' => 'Employee updated successfully!']);
    exit;
}

// ── DELETE EMPLOYEE ───────────────────────────────
if ($action == 'delete') {
    auth_check();
    csrf_check();

    $id = (int)($_POST['emp_id'] ?? 0);
    if ($id <= 0) { echo json_encode(['status' => 'error', 'msg' => 'Invalid ID.']); exit; }

    // Direct DELETE
    $stmt = $pdo->prepare("DELETE FROM employees WHERE id = ?");
    $stmt->execute([$id]);

    echo json_encode(['status' => 'success', 'msg' => 'Employee deleted.']);
    exit;
}

// ─────────────────────────────────────────────────
// HELPER: Server validation
// ─────────────────────────────────────────────────
function validate_employee($name, $email, $phone, $age, $state_id, $dist_id, $gender, $skills, $username, $pass, $cpass, $is_edit) {
    if (empty($name))
        return ['status' => 'error', 'field' => 'name',         'msg' => 'Name is required.'];
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL))
        return ['status' => 'error', 'field' => 'email',        'msg' => 'Valid email required.'];
    if (!preg_match('/^[0-9]{10}$/', $phone))
        return ['status' => 'error', 'field' => 'phone',        'msg' => 'Phone must be 10 digits.'];
    if ($age < 18 || $age > 65)
        return ['status' => 'error', 'field' => 'age',          'msg' => 'Age must be 18 to 65.'];
    if ($state_id <= 0)
        return ['status' => 'error', 'field' => 'state_id',     'msg' => 'Select a state.'];
    if ($dist_id <= 0)
        return ['status' => 'error', 'field' => 'district_id',  'msg' => 'Select a district.'];
    if (!in_array($gender, ['male', 'female', 'other']))
        return ['status' => 'error', 'field' => 'gender',       'msg' => 'Select a gender.'];
    if (empty($skills))
        return ['status' => 'error', 'field' => 'skills',       'msg' => 'Select at least one skill.'];
    if (empty($username))
        return ['status' => 'error', 'field' => 'username',     'msg' => 'Username is required.'];

    if (!$is_edit) {
        if (strlen($pass) < 6)
            return ['status' => 'error', 'field' => 'password',         'msg' => 'Password min 6 characters.'];
        if ($pass !== $cpass)
            return ['status' => 'error', 'field' => 'confirm_password', 'msg' => 'Passwords do not match.'];
    } else {
        if (!empty($pass) && strlen($pass) < 6)
            return ['status' => 'error', 'field' => 'password',         'msg' => 'Password min 6 characters.'];
        if (!empty($pass) && $pass !== $cpass)
            return ['status' => 'error', 'field' => 'confirm_password', 'msg' => 'Passwords do not match.'];
    }

    return null;
}

// ─────────────────────────────────────────────────
// HELPER: File upload
// ─────────────────────────────────────────────────
function handle_upload() {
    if (empty($_FILES['emp_file']['name'])) return '';

    $file    = $_FILES['emp_file'];
    $allowed = ['image/jpeg', 'image/png', 'image/gif', 'application/pdf'];
    $finfo   = new finfo(FILEINFO_MIME_TYPE);
    $mime    = $finfo->file($file['tmp_name']);

    if ($file['error'] != 0)
        return ['status' => 'error', 'msg' => 'File upload failed.'];
    if ($file['size'] > 2 * 1024 * 1024)
        return ['status' => 'error', 'msg' => 'File too large. Max 2MB.'];
    if (!in_array($mime, $allowed))
        return ['status' => 'error', 'msg' => 'Only JPG, PNG, PDF allowed.'];

    $ext      = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $filename = time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $dest     = '../uploads/' . $filename;

    if (!is_dir('../uploads/')) mkdir('../uploads/', 0755, true);
    move_uploaded_file($file['tmp_name'], $dest);

    return $filename;
}

echo json_encode(['status' => 'error', 'msg' => 'Unknown action.']);
