<?php
session_start();
require_once '../includes/db.php';

// Check if user is logged in
if (!isset($_SESSION['logged_in'])) {
    $_SESSION['error_message'] = 'Please login first';
    header('Location: ../index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $member_id = $_POST['member_id'] ?? 0;
    $amount = $_POST['amount'] ?? 0;
    $interest_rate = $_POST['interest_rate'] ?? 12;
    $duration_months = $_POST['duration_months'] ?? 12;
    $purpose = trim($_POST['purpose'] ?? '');
    $applied_date = $_POST['applied_date'] ?? date('Y-m-d');
    
    // Validation
    $errors = [];
    
    // For member role, force their own member_id
    if ($_SESSION['role'] === 'member') {
        $member_id = $_SESSION['member_id'];
    }
    
    if (!$member_id) {
        $errors[] = 'Member is required';
    }
    
    if (!$amount || $amount < 1000) {
        $errors[] = 'Loan amount must be at least ₹1,000';
    }
    
    if (!$duration_months || $duration_months < 3) {
        $errors[] = 'Duration must be at least 3 months';
    }
    
    if (empty($purpose)) {
        $errors[] = 'Please specify the loan purpose';
    }
    
    // Check if member exists
    if ($member_id) {
        $checkStmt = $pdo->prepare("SELECT id FROM members WHERE id = ? AND status = 'active'");
        $checkStmt->execute([$member_id]);
        if (!$checkStmt->fetch()) {
            $errors[] = 'Selected member not found or inactive';
        }
    }
    
    // Check for existing pending loan for this member
    $existingStmt = $pdo->prepare("SELECT COUNT(*) FROM loans WHERE member_id = ? AND status = 'pending'");
    $existingStmt->execute([$member_id]);
    if ($existingStmt->fetchColumn() > 0) {
        $errors[] = 'You already have a pending loan application';
    }
    
    if (!empty($errors)) {
        $_SESSION['error_message'] = implode(', ', $errors);
        header('Location: ../apply_loan.php');
        exit;
    }
    
    try {
        $stmt = $pdo->prepare("INSERT INTO loans (member_id, amount, interest_rate, duration_months, purpose, applied_date, status) VALUES (?, ?, ?, ?, ?, ?, 'pending')");
        $stmt->execute([$member_id, $amount, $interest_rate, $duration_months, $purpose, $applied_date]);
        
        $_SESSION['success_message'] = 'Loan application submitted successfully! Waiting for admin approval.';
        
        if ($_SESSION['role'] === 'admin') {
            header('Location: ../approve_loan.php');
        } else {
            header('Location: ../member_dashboard.php');
        }
        exit;
        
    } catch (PDOException $e) {
        $_SESSION['error_message'] = 'Failed to submit loan application: ' . $e->getMessage();
        header('Location: ../apply_loan.php');
        exit;
    }
} else {
    header('Location: ../apply_loan.php');
    exit;
}
?>
