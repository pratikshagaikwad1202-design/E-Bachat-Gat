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
    $member_id = $_POST['member_id'] ?? 0;
    
    if (!$member_id) {
        $_SESSION['error_message'] = 'Member ID is required';
        header('Location: ../members.php');
        exit;
    }
    
    // Sanitize inputs
    $name = trim($_POST['name'] ?? '');
    $mobile = trim($_POST['mobile'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $join_date = $_POST['join_date'] ?? date('Y-m-d');
    $status = $_POST['status'] ?? 'active';
    
    // Validation
    $errors = [];
    
    if (empty($name)) {
        $errors[] = 'Name is required';
    }
    
    if (empty($mobile)) {
        $errors[] = 'Mobile number is required';
    } elseif (!preg_match('/^[0-9]{10}$/', $mobile)) {
        $errors[] = 'Mobile number must be 10 digits';
    }
    
    if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Invalid email address';
    }
    
    // Check if mobile already exists for another member
    $checkStmt = $pdo->prepare("SELECT id FROM members WHERE mobile = ? AND id != ?");
    $checkStmt->execute([$mobile, $member_id]);
    if ($checkStmt->fetch()) {
        $errors[] = 'Another member with this mobile number already exists';
    }
    
    if (!empty($errors)) {
        $_SESSION['error_message'] = implode(', ', $errors);
        header('Location: ../edit_member.php?id=' . $member_id);
        exit;
    }
    
    // Get current member data
    $currentStmt = $pdo->prepare("SELECT * FROM members WHERE id = ?");
    $currentStmt->execute([$member_id]);
    $current = $currentStmt->fetch();
    
    if (!$current) {
        $_SESSION['error_message'] = 'Member not found';
        header('Location: ../members.php');
        exit;
    }
    
    // Handle file uploads
    $photo_path = $current['photo_path'];
    $signature_path = $current['signature_path'];
    
    // Upload directory
    $upload_dir = '../images/uploads/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }
    
    // Handle photo upload
    if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
        $photo_ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
        $allowed_exts = ['jpg', 'jpeg', 'png', 'gif'];
        
        if (in_array($photo_ext, $allowed_exts)) {
            // Delete old photo if exists
            if ($photo_path && file_exists('../' . $photo_path)) {
                unlink('../' . $photo_path);
            }
            
            $photo_name = 'photo_' . time() . '_' . uniqid() . '.' . $photo_ext;
            $photo_path = 'images/uploads/' . $photo_name;
            
            if (!move_uploaded_file($_FILES['photo']['tmp_name'], $upload_dir . $photo_name)) {
                $_SESSION['error_message'] = 'Failed to upload photo';
                header('Location: ../edit_member.php?id=' . $member_id);
                exit;
            }
        }
    }
    
    // Handle signature upload
    if (isset($_FILES['signature']) && $_FILES['signature']['error'] === UPLOAD_ERR_OK) {
        $sig_ext = strtolower(pathinfo($_FILES['signature']['name'], PATHINFO_EXTENSION));
        $allowed_exts = ['jpg', 'jpeg', 'png', 'gif'];
        
        if (in_array($sig_ext, $allowed_exts)) {
            // Delete old signature if exists
            if ($signature_path && file_exists('../' . $signature_path)) {
                unlink('../' . $signature_path);
            }
            
            $sig_name = 'sig_' . time() . '_' . uniqid() . '.' . $sig_ext;
            $signature_path = 'images/uploads/' . $sig_name;
            
            if (!move_uploaded_file($_FILES['signature']['tmp_name'], $upload_dir . $sig_name)) {
                $_SESSION['error_message'] = 'Failed to upload signature';
                header('Location: ../edit_member.php?id=' . $member_id);
                exit;
            }
        }
    }
    
    try {
        // Update member
        $stmt = $pdo->prepare("UPDATE members SET name = ?, mobile = ?, email = ?, address = ?, photo_path = ?, signature_path = ?, join_date = ?, status = ? WHERE id = ?");
        $stmt->execute([$name, $mobile, $email, $address, $photo_path, $signature_path, $join_date, $status, $member_id]);
        
        $_SESSION['success_message'] = 'Member updated successfully!';
        header('Location: ../members.php');
        exit;
        
    } catch (PDOException $e) {
        $_SESSION['error_message'] = 'Failed to update member: ' . $e->getMessage();
        header('Location: ../edit_member.php?id=' . $member_id);
        exit;
    }
} else {
    header('Location: ../members.php');
    exit;
}
?>
