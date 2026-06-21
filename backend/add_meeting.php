<?php
session_start();
require_once '../includes/db.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['logged_in']) || $_SESSION['role'] !== 'admin') {
    $_SESSION['error_message'] = 'Access denied';
    header('Location: ../index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $meeting_date = $_POST['meeting_date'] ?? '';
    $meeting_time = $_POST['meeting_time'] ?? '10:00:00';
    $location = trim($_POST['location'] ?? 'Group Center');
    $topic = trim($_POST['topic'] ?? '');
    $notes = trim($_POST['notes'] ?? '');
    $created_by = $_SESSION['user_id'] ?? null;
    
    // Check session
    if (!$created_by) {
        $_SESSION['error_message'] = 'Session error: Please login again';
        header('Location: ../index.php');
        exit;
    }
    
    // Validation
    if (empty($meeting_date)) {
        $_SESSION['error_message'] = 'Meeting date is required';
        header('Location: ../meetings.php');
        exit;
    }
    
    try {
        // Insert meeting
        $stmt = $pdo->prepare("INSERT INTO meetings (meeting_date, meeting_time, location, topic, notes, created_by) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$meeting_date, $meeting_time, $location, $topic, $notes, $created_by]);
        
        $_SESSION['success_message'] = 'Meeting scheduled successfully!';
        header('Location: ../meetings.php');
        exit;
        
    } catch (PDOException $e) {
        $_SESSION['error_message'] = 'Database error (Code: ' . $e->getCode() . '): ' . $e->getMessage();
        header('Location: ../meetings.php');
        exit;
    }
} else {
    header('Location: ../meetings.php');
    exit;
}
?>
