<?php
require_once __DIR__ . '/db.php';
session_start();

function isLoggedIn() {
    return isset($_SESSION['user_id']) && $_SESSION['role'] === 'student';
}

function isAdminLoggedIn() {
    return isset($_SESSION['admin_id']) && $_SESSION['role'] === 'admin';
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: /login.php');
        exit;
    }
}

function requireAdmin() {
    if (!isAdminLoggedIn()) {
        header('Location: /admin/login.php');
        exit;
    }
}

function generateStudentID() {
    $year = date('Y');
    $random = str_pad(rand(1, 99999), 5, '0', STR_PAD_LEFT);
    return 'STU-' . $year . '-' . $random;
}

function sanitize($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}
?>
