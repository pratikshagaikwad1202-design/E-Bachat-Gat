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
    $loan_id = $_POST['loan_id'] ?? 0;
    $user_id = $_POST['user_id'] ?? 0;
    $amount = $_POST['amount'] ?? 0;
    $payment_date = $_POST['payment_date'] ?? date('Y-m-d');
    $payment_method = $_POST['payment_method'] ?? 'cash';
    $transaction_id = trim($_POST['transaction_id'] ?? '');
    $received_by = $_SESSION['user_id'];
    
    // Validation
    if (!$loan_id || !$amount || $amount <= 0) {
        $_SESSION['error_message'] = 'Invalid payment amount';
        header('Location: ../user_details.php?id=' . $user_id);
        exit;
    }
    
    // Get loan details
    $loanStmt = $pdo->prepare("SELECT * FROM loans WHERE id = ? AND status = 'approved'");
    $loanStmt->execute([$loan_id]);
    $loan = $loanStmt->fetch();
    
    if (!$loan) {
        $_SESSION['error_message'] = 'Loan not found or not approved';
        header('Location: ../user_details.php?id=' . $user_id);
        exit;
    }
    
    // Calculate remaining
    $paidStmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM loan_payments WHERE loan_id = ?");
    $paidStmt->execute([$loan_id]);
    $paid = $paidStmt->fetchColumn();
    $remaining = $loan['total_repayable'] - $paid;
    
    if ($amount > $remaining) {
        $_SESSION['error_message'] = 'Payment amount exceeds remaining balance (₹' . number_format($remaining, 2) . ')';
        header('Location: ../user_details.php?id=' . $user_id);
        exit;
    }
    
    try {
        // Insert payment
        $stmt = $pdo->prepare("INSERT INTO loan_payments (loan_id, amount, payment_date, payment_type, payment_method, transaction_id, received_by) VALUES (?, ?, ?, 'emi', ?, ?, ?)");
        $stmt->execute([$loan_id, $amount, $payment_date, $payment_method, $transaction_id, $received_by]);
        
        // Check if fully paid
        $newPaid = $paid + $amount;
        if ($newPaid >= $loan['total_repayable']) {
            $completeStmt = $pdo->prepare("UPDATE loans SET status = 'completed', updated_at = NOW() WHERE id = ?");
            $completeStmt->execute([$loan_id]);
            $_SESSION['success_message'] = 'Payment recorded! Loan fully repaid via ' . ucfirst(str_replace('_', ' ', $payment_method));
        } else {
            $_SESSION['success_message'] = 'Payment recorded! ₹' . number_format($amount, 2) . ' via ' . ucfirst(str_replace('_', ' ', $payment_method)) . ' • Remaining: ₹' . number_format($remaining - $amount, 2);
        }
        
        header('Location: ../user_details.php?id=' . $user_id);
        exit;
        
    } catch (PDOException $e) {
        $_SESSION['error_message'] = 'Payment failed: ' . $e->getMessage();
        header('Location: ../user_details.php?id=' . $user_id);
        exit;
    }
} else {
    header('Location: ../users.php');
    exit;
}
?>
