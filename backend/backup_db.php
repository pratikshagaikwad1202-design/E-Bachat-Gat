<?php
session_start();
require_once '../includes/db.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['logged_in']) || $_SESSION['role'] !== 'admin') {
    $_SESSION['error_message'] = 'Access denied';
    header('Location: ../index.php');
    exit;
}

$type = $_GET['type'] ?? 'sql';
$backup_file = '';
$content = '';
$filename = '';

switch ($type) {
    case 'sql':
        // Generate SQL backup
        $tables = ['members', 'savings', 'loans', 'loan_payments', 'users'];
        $sql = "-- E-Bachat Database Backup\n";
        $sql .= "-- Generated: " . date('Y-m-d H:i:s') . "\n";
        $sql .= "-- Database: ebachat\n\n";
        $sql .= "SET FOREIGN_KEY_CHECKS=0;\n\n";
        
        foreach ($tables as $table) {
            // Get table structure
            $stmt = $pdo->query("SHOW CREATE TABLE $table");
            $row = $stmt->fetch();
            $sql .= "-- Table structure for table `$table`\n";
            $sql .= "DROP TABLE IF EXISTS `$table`;\n";
            $sql .= $row['Create Table'] . ";\n\n";
            
            // Get table data
            $stmt = $pdo->query("SELECT * FROM $table");
            $rows = $stmt->fetchAll();
            
            if (!empty($rows)) {
                $sql .= "-- Dumping data for table `$table`\n";
                foreach ($rows as $row) {
                    $columns = array_keys($row);
                    $values = array_map(function($val) use ($pdo) {
                        if ($val === null) return 'NULL';
                        return $pdo->quote($val);
                    }, array_values($row));
                    
                    $sql .= "INSERT INTO `$table` (`" . implode('`, `', $columns) . "`) VALUES (" . implode(', ', $values) . ");\n";
                }
                $sql .= "\n";
            }
        }
        
        $sql .= "SET FOREIGN_KEY_CHECKS=1;\n";
        
        $content = $sql;
        $filename = 'ebachat_backup_' . date('Y-m-d_H-i-s') . '.sql';
        $content_type = 'application/sql';
        break;
        
    case 'csv_members':
        $stmt = $pdo->query("SELECT id, name, mobile, email, address, join_date, status, created_at FROM members ORDER BY id");
        $rows = $stmt->fetchAll();
        
        $csv = "ID,Name,Mobile,Email,Address,Join Date,Status,Created At\n";
        foreach ($rows as $row) {
            $csv .= implode(',', [
                $row['id'],
                '"' . str_replace('"', '""', $row['name']) . '"',
                $row['mobile'],
                '"' . str_replace('"', '""', $row['email'] ?? '') . '"',
                '"' . str_replace('"', '""', $row['address'] ?? '') . '"',
                $row['join_date'],
                $row['status'],
                $row['created_at']
            ]) . "\n";
        }
        
        $content = $csv;
        $filename = 'members_' . date('Y-m-d') . '.csv';
        $content_type = 'text/csv';
        break;
        
    case 'csv_savings':
        $stmt = $pdo->query("SELECT s.id, m.name as member_name, s.amount, s.month, s.year, s.payment_date, s.notes, s.created_at FROM savings s JOIN members m ON s.member_id = m.id ORDER BY s.created_at DESC");
        $rows = $stmt->fetchAll();
        
        $csv = "ID,Member Name,Amount,Month,Year,Payment Date,Notes,Created At\n";
        foreach ($rows as $row) {
            $csv .= implode(',', [
                $row['id'],
                '"' . str_replace('"', '""', $row['member_name']) . '"',
                $row['amount'],
                $row['month'],
                $row['year'],
                $row['payment_date'],
                '"' . str_replace('"', '""', $row['notes'] ?? '') . '"',
                $row['created_at']
            ]) . "\n";
        }
        
        $content = $csv;
        $filename = 'savings_' . date('Y-m-d') . '.csv';
        $content_type = 'text/csv';
        break;
        
    case 'csv_loans':
        $stmt = $pdo->query("SELECT l.id, m.name as member_name, l.amount, l.interest_rate, l.duration_months, l.purpose, l.status, l.applied_date, l.approved_date, l.total_repayable, l.emi_amount FROM loans l JOIN members m ON l.member_id = m.id ORDER BY l.applied_date DESC");
        $rows = $stmt->fetchAll();
        
        $csv = "ID,Member Name,Amount,Interest Rate,Duration,Purpose,Status,Applied Date,Approved Date,Total Repayable,EMI\n";
        foreach ($rows as $row) {
            $csv .= implode(',', [
                $row['id'],
                '"' . str_replace('"', '""', $row['member_name']) . '"',
                $row['amount'],
                $row['interest_rate'],
                $row['duration_months'],
                '"' . str_replace('"', '""', $row['purpose'] ?? '') . '"',
                $row['status'],
                $row['applied_date'],
                $row['approved_date'] ?? '',
                $row['total_repayable'] ?? '',
                $row['emi_amount'] ?? ''
            ]) . "\n";
        }
        
        $content = $csv;
        $filename = 'loans_' . date('Y-m-d') . '.csv';
        $content_type = 'text/csv';
        break;
        
    default:
        $_SESSION['error_message'] = 'Invalid backup type';
        header('Location: ../backup.php');
        exit;
}

// Output file
header('Content-Type: ' . $content_type);
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Content-Length: ' . strlen($content));
header('Cache-Control: no-cache, must-revalidate');

echo $content;
exit;
?>
