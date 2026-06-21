<?php
session_start();
require_once '../includes/db.php';

// Admin only
if (!isset($_SESSION['logged_in']) || $_SESSION['role'] !== 'admin') {
    $_SESSION['error_message'] = 'Access denied';
    header('Location: ../index.php');
    exit;
}

$user_id = $_GET['id'] ?? 0;

if (!$user_id) {
    $_SESSION['error_message'] = 'User ID is required';
    header('Location: ../users.php');
    exit;
}

// Prevent deleting yourself or admin
$checkStmt = $pdo->prepare("SELECT username FROM users WHERE id = ?");
$checkStmt->execute([$user_id]);
$user = $checkStmt->fetch();

if (!$user) {
    $_SESSION['error_message'] = 'User not found';
    header('Location: ../users.php');
    exit;
}

if ($user['username'] === 'admin') {
    $_SESSION['error_message'] = 'Cannot delete default admin user';
    header('Location: ../users.php');
    exit;
}

if ($user_id == $_SESSION['user_id']) {
    $_SESSION['error_message'] = 'Cannot delete yourself';
    header('Location: ../users.php');
    exit;
}

try {
    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    
    $_SESSION['success_message'] = 'User deleted successfully';
    header('Location: ../users.php');
    exit;
    
} catch (PDOException $e) {
    $_SESSION['error_message'] = 'Failed to delete user: ' . $e->getMessage();
    header('Location: ../users.php');
    exit;
}
?>
