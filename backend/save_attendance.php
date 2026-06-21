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
    $meeting_id = $_POST['meeting_id'] ?? 0;
    $attendance = $_POST['attendance'] ?? [];
    
    if (!$meeting_id) {
        $_SESSION['error_message'] = 'Meeting ID is required';
        header('Location: ../meetings.php');
        exit;
    }
    
    try {
        $pdo->beginTransaction();
        
        // Delete existing attendance for this meeting
        $deleteStmt = $pdo->prepare("DELETE FROM meeting_attendance WHERE meeting_id = ?");
        $deleteStmt->execute([$meeting_id]);
        
        // Insert new attendance records
        $insertStmt = $pdo->prepare("INSERT INTO meeting_attendance (meeting_id, member_id, status) VALUES (?, ?, ?)");
        
        $presentCount = 0;
        foreach ($attendance as $member_id => $status) {
            if (in_array($status, ['present', 'absent'])) {
                $insertStmt->execute([$meeting_id, $member_id, $status]);
                if ($status === 'present') {
                    $presentCount++;
                }
            }
        }
        
        // Update meeting with attendance count
        $totalMembers = count($attendance);
        $updateStmt = $pdo->prepare("UPDATE meetings SET total_members = ?, present_count = ? WHERE id = ?");
        $updateStmt->execute([$totalMembers, $presentCount, $meeting_id]);
        
        $pdo->commit();
        
        $_SESSION['success_message'] = "Attendance saved! $presentCount/$totalMembers members present.";
        header('Location: ../meeting_attendance.php?meeting_id=' . $meeting_id);
        exit;
        
    } catch (PDOException $e) {
        $pdo->rollBack();
        $_SESSION['error_message'] = 'Failed to save attendance: ' . $e->getMessage();
        header('Location: ../meeting_attendance.php?meeting_id=' . $meeting_id);
        exit;
    }
} else {
    header('Location: ../meetings.php');
    exit;
}
?>
