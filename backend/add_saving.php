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
    $month = $_POST['month'] ?? 0;
    $year = $_POST['year'] ?? 0;
    $payment_date = $_POST['payment_date'] ?? '';
    $notes = trim($_POST['notes'] ?? '');
    $created_by = $_SESSION['user_id'] ?? null;
    
    // Debug session
    if (!$created_by) {
        $_SESSION['error_message'] = 'Session error: user_id not found. Please login again.';
        header('Location: ../savings.php');
        exit;
    }
    
    // Validation
    $errors = [];
    
    if (!$member_id) {
        $errors[] = 'Please select a member';
    }
    
    if (!$amount || $amount <= 0) {
        $errors[] = 'Please enter a valid amount';
    }
    
    if (!$month || $month < 1 || $month > 12) {
        $errors[] = 'Please select a valid month';
    }
    
    if (!$year) {
        $errors[] = 'Please select a year';
    }
    
    if (empty($payment_date)) {
        $errors[] = 'Please select a payment date';
    }
    
    // Check if member exists
    if ($member_id) {
        $checkStmt = $pdo->prepare("SELECT id FROM members WHERE id = ? AND status = 'active'");
        $checkStmt->execute([$member_id]);
        if (!$checkStmt->fetch()) {
            $errors[] = 'Selected member not found or inactive';
        }
    }
    
    if (!empty($errors)) {
        $_SESSION['error_message'] = implode(', ', $errors);
        header('Location: ../savings.php');
        exit;
    }
    
    try {
        // Insert savings record
        $stmt = $pdo->prepare("INSERT INTO savings (member_id, amount, month, year, payment_date, notes, created_by) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $result = $stmt->execute([$member_id, $amount, $month, $year, $payment_date, $notes, $created_by]);
        
        if ($result) {
            $_SESSION['success_message'] = 'Savings entry added successfully! Amount: ₹' . number_format($amount, 2) . ' for member #' . $member_id;
        } else {
            $_SESSION['error_message'] = 'Database error: Could not insert record';
        }
        header('Location: ../savings.php');
        exit;
        
    } catch (PDOException $e) {
        $_SESSION['error_message'] = 'Database error: ' . $e->getMessage() . ' (Error code: ' . $e->getCode() . ')';
        header('Location: ../savings.php');
        exit;
    }
} else {
    header('Location: ../savings.php');
    exit;
}
?>
