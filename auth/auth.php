<?php
// Processes Login and Register (POST only) using prepared statements
require_once '../includes/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: ../index.php'); exit; }
$action = $_POST['action'] ?? '';

if ($action === 'register') {
    $name  = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $role  = $_POST['role'] ?? '';
    $pass  = $_POST['password'] ?? '';
    $conf  = $_POST['confirm_password'] ?? '';
    $code  = trim($_POST['staff_code'] ?? '');
    $_SESSION['tab'] = 'register';
    $_SESSION['old'] = ['full_name' => $name, 'email' => $email, 'role' => $role];

    // Validation: no empty submissions
    if ($name === '' || $email === '' || $role === '' || $pass === '' || $conf === '') {
        flash('error', 'Please fill in every field.');
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        flash('error', 'Enter a valid email address.');
    } elseif (!in_array($role, ['staff', 'customer'], true)) {
        flash('error', 'Choose staff or customer.');
    } elseif (strlen($pass) < 6) {
        flash('error', 'Password must be at least 6 characters.');
    } elseif ($pass !== $conf) {
        flash('error', 'Passwords do not match.');
    } elseif ($role === 'staff' && $code !== STAFF_CODE) {
        flash('error', 'Wrong staff access code.');
    } else {
        $s = $conn->prepare('SELECT id FROM users WHERE email = ?');
        $s->bind_param('s', $email);
        $s->execute();
        if ($s->get_result()->num_rows > 0) {
            flash('error', 'That email is already registered. Log in instead.');
        } else {
            $hash = password_hash($pass, PASSWORD_DEFAULT);
            $s = $conn->prepare('INSERT INTO users (full_name, email, role, password) VALUES (?, ?, ?, ?)'); // INSERT
            $s->bind_param('ssss', $name, $email, $role, $hash);
            $s->execute();
            unset($_SESSION['old']);
            $_SESSION['tab'] = 'login';
            flash('success', 'Account created. You can log in now.');
        }
    }
    header('Location: ../index.php'); exit;
}

if ($action === 'login') {
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';
    $_SESSION['tab'] = 'login';
    if ($email === '' || $pass === '') {
        flash('error', 'Enter your email and password.');
        header('Location: ../index.php'); exit;
    }
    $s = $conn->prepare('SELECT id, full_name, role, password FROM users WHERE email = ?'); // SELECT
    $s->bind_param('s', $email);
    $s->execute();
    $u = $s->get_result()->fetch_assoc();
    if ($u && password_verify($pass, $u['password'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $u['id'];
        $_SESSION['full_name'] = $u['full_name'];
        $_SESSION['role'] = $u['role'];
        unset($_SESSION['tab'], $_SESSION['old']);
        header('Location:  ../pages/dashboard.php'); exit;
    }
    flash('error', 'Wrong email or password.');
}
header('Location: ../index.php');
