<?php
session_start();
require_once '../includes/db.php';

// Check if user is logged in as admin
if (!isset($_SESSION['logged_in']) || $_SESSION['role'] !== 'admin') {
    $_SESSION['error_message'] = 'Access denied';
    header('Location: ../index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = $_POST['user_id'] ?? 0;
    $member_id = $_POST['member_id'] ?? 0;
    
    if (!$user_id || !$member_id) {
        $_SESSION['error_message'] = 'User ID and Member ID are required';
        header('Location: ../users.php');
        exit;
    }
    
    // Check if member is already linked to another user
    $checkStmt = $pdo->prepare("SELECT id FROM users WHERE member_id = ? AND id != ?");
    $checkStmt->execute([$member_id, $user_id]);
    if ($checkStmt->fetch()) {
        $_SESSION['error_message'] = 'This member is already linked to another user';
        header('Location: ../user_details.php?id=' . $user_id);
        exit;
    }
    
    try {
        $stmt = $pdo->prepare("UPDATE users SET member_id = ?, updated_at = NOW() WHERE id = ?");
        $stmt->execute([$member_id, $user_id]);
        
        $_SESSION['success_message'] = 'User linked to member successfully!';
        header('Location: ../user_details.php?id=' . $user_id);
        exit;
        
    } catch (PDOException $e) {
        $_SESSION['error_message'] = 'Failed to link: ' . $e->getMessage();
        header('Location: ../user_details.php?id=' . $user_id);
        exit;
    }
} else {
    header('Location: ../users.php');
    exit;
}
?>
