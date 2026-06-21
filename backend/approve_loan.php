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
    $action = $_POST['action'] ?? '';
    $approved_by = $_SESSION['user_id'];
    
    if (!$loan_id || !in_array($action, ['approve', 'reject'])) {
        $_SESSION['error_message'] = 'Invalid request';
        header('Location: ../approve_loan.php');
        exit;
    }
    
    try {
        // Verify loan exists and is pending
        $checkStmt = $pdo->prepare("SELECT * FROM loans WHERE id = ? AND status = 'pending'");
        $checkStmt->execute([$loan_id]);
        $loan = $checkStmt->fetch();
        
        if (!$loan) {
            $_SESSION['error_message'] = 'Loan not found or already processed';
            header('Location: ../approve_loan.php');
            exit;
        }
        
        if ($action === 'approve') {
            $total_repayable = $_POST['total_repayable'] ?? 0;
            $emi_amount = $_POST['emi_amount'] ?? 0;
            
            if (!$total_repayable || !$emi_amount) {
                $_SESSION['error_message'] = 'Total repayable and EMI amount are required';
                header('Location: ../approve_loan.php');
                exit;
            }
            
            $stmt = $pdo->prepare("UPDATE loans SET status = 'approved', approved_date = NOW(), approved_by = ?, total_repayable = ?, emi_amount = ? WHERE id = ?");
            $stmt->execute([$approved_by, $total_repayable, $emi_amount, $loan_id]);
            
            $_SESSION['success_message'] = 'Loan approved successfully!';
        } else {
            $stmt = $pdo->prepare("UPDATE loans SET status = 'rejected', approved_date = NOW(), approved_by = ? WHERE id = ?");
            $stmt->execute([$approved_by, $loan_id]);
            
            $_SESSION['success_message'] = 'Loan rejected successfully!';
        }
        
        header('Location: ../approve_loan.php');
        exit;
        
    } catch (PDOException $e) {
        $_SESSION['error_message'] = 'Failed to process loan: ' . $e->getMessage();
        header('Location: ../approve_loan.php');
        exit;
    }
} else {
    header('Location: ../approve_loan.php');
    exit;
}
?>
