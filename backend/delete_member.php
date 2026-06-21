<?php
session_start();
require_once '../includes/db.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['logged_in']) || $_SESSION['role'] !== 'admin') {
    $_SESSION['error_message'] = 'Access denied';
    header('Location: ../index.php');
    exit;
}

$member_id = $_GET['id'] ?? 0;

if (!$member_id) {
    $_SESSION['error_message'] = 'Member ID is required';
    header('Location: ../members.php');
    exit;
}

try {
    // Get member data first to delete files
    $stmt = $pdo->prepare("SELECT photo_path, signature_path FROM members WHERE id = ?");
    $stmt->execute([$member_id]);
    $member = $stmt->fetch();
    
    if ($member) {
        // Delete photo file if exists
        if ($member['photo_path'] && file_exists('../' . $member['photo_path'])) {
            unlink('../' . $member['photo_path']);
        }
        
        // Delete signature file if exists
        if ($member['signature_path'] && file_exists('../' . $member['signature_path'])) {
            unlink('../' . $member['signature_path']);
        }
        
        // Delete associated user account
        $deleteUserStmt = $pdo->prepare("DELETE FROM users WHERE member_id = ?");
        $deleteUserStmt->execute([$member_id]);
        
        // Delete member (cascade will handle savings and loans)
        $deleteStmt = $pdo->prepare("DELETE FROM members WHERE id = ?");
        $deleteStmt->execute([$member_id]);
        
        $_SESSION['success_message'] = 'Member deleted successfully!';
    } else {
        $_SESSION['error_message'] = 'Member not found';
    }
    
} catch (PDOException $e) {
    $_SESSION['error_message'] = 'Failed to delete member: ' . $e->getMessage();
}

header('Location: ../members.php');
exit;
?>
