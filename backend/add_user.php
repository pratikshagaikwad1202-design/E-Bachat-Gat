<?php
session_start();
require_once '../includes/db.php';

// Admin only
if (!isset($_SESSION['logged_in']) || $_SESSION['role'] !== 'admin') {
    $_SESSION['error_message'] = 'Access denied';
    header('Location: ../index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? 'member';
    $member_id = $_POST['member_id'] ?? null;
    
    // Validation
    if (empty($username) || empty($password)) {
        $_SESSION['error_message'] = 'Username and password are required';
        header('Location: ../users.php');
        exit;
    }
    
    if (strlen($password) < 6) {
        $_SESSION['error_message'] = 'Password must be at least 6 characters';
        header('Location: ../users.php');
        exit;
    }
    
    // Check if username exists
    $checkStmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
    $checkStmt->execute([$username]);
    if ($checkStmt->fetch()) {
        $_SESSION['error_message'] = 'Username already exists';
        header('Location: ../users.php');
        exit;
    }
    
    // Hash password
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    
    try {
        $stmt = $pdo->prepare("INSERT INTO users (username, password, role, member_id) VALUES (?, ?, ?, ?)");
        $stmt->execute([$username, $hashedPassword, $role, $member_id ?: null]);
        
        $_SESSION['success_message'] = 'User created successfully!';
        header('Location: ../users.php');
        exit;
        
    } catch (PDOException $e) {
        $_SESSION['error_message'] = 'Failed to create user: ' . $e->getMessage();
        header('Location: ../users.php');
        exit;
    }
} else {
    header('Location: ../users.php');
    exit;
}
?>
