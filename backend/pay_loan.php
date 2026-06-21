<?php
session_start();
require_once '../includes/db.php';

// Check if user is logged in as member
if (!isset($_SESSION['logged_in']) || $_SESSION['role'] !== 'member') {
    $_SESSION['error_message'] = 'Access denied';
    header('Location: ../index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $loan_id = $_POST['loan_id'] ?? 0;
    $amount = $_POST['amount'] ?? 0;
    $payment_date = $_POST['payment_date'] ?? date('Y-m-d');
    $payment_method = $_POST['payment_method'] ?? 'cash';
    $transaction_id = trim($_POST['transaction_id'] ?? '');
    $notes = trim($_POST['notes'] ?? '');
    $member_id = $_SESSION['member_id'];
    
    // Validation
    if (!$loan_id || !$amount || $amount <= 0) {
        $_SESSION['error_message'] = 'Invalid payment amount';
        header('Location: ../pay_loan.php');
        exit;
    }
    
    // Verify loan belongs to this member and is approved
    $loanStmt = $pdo->prepare("SELECT * FROM loans WHERE id = ? AND member_id = ? AND status = 'approved'");
    $loanStmt->execute([$loan_id, $member_id]);
    $loan = $loanStmt->fetch();
    
    if (!$loan) {
        $_SESSION['error_message'] = 'Loan not found or not approved';
        header('Location: ../pay_loan.php');
        exit;
    }
    
    // Calculate remaining amount
    $paidStmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM loan_payments WHERE loan_id = ?");
    $paidStmt->execute([$loan_id]);
    $paid = $paidStmt->fetchColumn();
    $remaining = $loan['total_repayable'] - $paid;
    
    if ($amount > $remaining) {
        $_SESSION['error_message'] = 'Payment amount exceeds remaining balance';
        header('Location: ../pay_loan.php');
        exit;
    }
    
    try {
        // Insert payment record
        $stmt = $pdo->prepare("INSERT INTO loan_payments (loan_id, amount, payment_date, payment_type, payment_method, transaction_id, notes) VALUES (?, ?, ?, 'emi', ?, ?, ?)");
        $stmt->execute([$loan_id, $amount, $payment_date, $payment_method, $transaction_id, $notes]);
        
        // Check if loan is fully paid
        $newPaid = $paid + $amount;
        if ($newPaid >= $loan['total_repayable']) {
            // Mark loan as completed
            $completeStmt = $pdo->prepare("UPDATE loans SET status = 'completed', updated_at = NOW() WHERE id = ?");
            $completeStmt->execute([$loan_id]);
            $_SESSION['success_message'] = 'Payment successful via ' . ucfirst(str_replace('_', ' ', $payment_method)) . '! Your loan has been fully repaid. Total paid: ₹' . number_format($newPaid, 2);
        } else {
            $_SESSION['success_message'] = 'Payment successful via ' . ucfirst(str_replace('_', ' ', $payment_method)) . '! Amount: ₹' . number_format($amount, 2) . ' • Remaining: ₹' . number_format($loan['total_repayable'] - $newPaid, 2);
        }
        
        header('Location: ../pay_loan.php');
        exit;
        
    } catch (PDOException $e) {
        $_SESSION['error_message'] = 'Payment failed: ' . $e->getMessage();
        header('Location: ../pay_loan.php');
        exit;
    }
} else {
    header('Location: ../pay_loan.php');
    exit;
}
?>
