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
    $loan_id = $_POST['loan_id'] ?? 0;
    $amount = $_POST['amount'] ?? 0;
    $payment_date = $_POST['payment_date'] ?? '';
    $payment_type = $_POST['payment_type'] ?? 'emi';
    $notes = trim($_POST['notes'] ?? '');
    $received_by = $_SESSION['user_id'];
    
    // Validation
    $errors = [];
    
    if (!$loan_id) {
        $errors[] = 'Loan ID is required';
    }
    
    if (!$amount || $amount <= 0) {
        $errors[] = 'Please enter a valid payment amount';
    }
    
    if (empty($payment_date)) {
        $errors[] = 'Payment date is required';
    }
    
    // Get loan details
    $loanStmt = $pdo->prepare("SELECT * FROM loans WHERE id = ? AND status = 'approved'");
    $loanStmt->execute([$loan_id]);
    $loan = $loanStmt->fetch();
    
    if (!$loan) {
        $errors[] = 'Loan not found or not approved';
    } else {
        // Check if total repayable would be exceeded
        $paidStmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) as total_paid FROM loan_payments WHERE loan_id = ?");
        $paidStmt->execute([$loan_id]);
        $total_paid = $paidStmt->fetchColumn();
        
        $remaining = $loan['total_repayable'] - $total_paid;
        
        if ($amount > $remaining) {
            $errors[] = 'Payment amount cannot exceed remaining balance of ₹' . number_format($remaining, 2);
        }
    }
    
    if (!empty($errors)) {
        $_SESSION['error_message'] = implode(', ', $errors);
        header('Location: ../loan_payment.php?loan_id=' . $loan_id);
        exit;
    }
    
    try {
        // Insert payment
        $stmt = $pdo->prepare("INSERT INTO loan_payments (loan_id, amount, payment_date, payment_type, notes, received_by) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$loan_id, $amount, $payment_date, $payment_type, $notes, $received_by]);
        
        // Check if loan is fully paid
        $paidStmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) as total_paid FROM loan_payments WHERE loan_id = ?");
        $paidStmt->execute([$loan_id]);
        $total_paid = $paidStmt->fetchColumn();
        
        if ($total_paid >= $loan['total_repayable']) {
            // Mark loan as completed
            $completeStmt = $pdo->prepare("UPDATE loans SET status = 'completed' WHERE id = ?");
            $completeStmt->execute([$loan_id]);
            $_SESSION['success_message'] = 'Payment recorded successfully! Loan is now fully paid.';
        } else {
            $_SESSION['success_message'] = 'Payment recorded successfully! Remaining: ₹' . number_format($loan['total_repayable'] - $total_paid, 2);
        }
        
        header('Location: ../loan_payment.php?loan_id=' . $loan_id);
        exit;
        
    } catch (PDOException $e) {
        $_SESSION['error_message'] = 'Failed to record payment: ' . $e->getMessage();
        header('Location: ../loan_payment.php?loan_id=' . $loan_id);
        exit;
    }
} else {
    header('Location: ../loans.php');
    exit;
}
?>
