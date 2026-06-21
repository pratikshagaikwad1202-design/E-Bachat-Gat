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
    
    // Check if mobile already exists
    $checkStmt = $pdo->prepare("SELECT id FROM members WHERE mobile = ?");
    $checkStmt->execute([$mobile]);
    if ($checkStmt->fetch()) {
        $errors[] = 'A member with this mobile number already exists';
    }
    
    if (!empty($errors)) {
        $_SESSION['error_message'] = implode(', ', $errors);
        header('Location: ../add_member.php');
        exit;
    }
    
    // Handle file uploads
    $photo_path = null;
    $signature_path = null;
    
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
            $photo_name = 'photo_' . time() . '_' . uniqid() . '.' . $photo_ext;
            $photo_path = 'images/uploads/' . $photo_name;
            
            if (!move_uploaded_file($_FILES['photo']['tmp_name'], $upload_dir . $photo_name)) {
                $_SESSION['error_message'] = 'Failed to upload photo';
                header('Location: ../add_member.php');
                exit;
            }
        }
    }
    
    // Handle signature upload
    if (isset($_FILES['signature']) && $_FILES['signature']['error'] === UPLOAD_ERR_OK) {
        $sig_ext = strtolower(pathinfo($_FILES['signature']['name'], PATHINFO_EXTENSION));
        $allowed_exts = ['jpg', 'jpeg', 'png', 'gif'];
        
        if (in_array($sig_ext, $allowed_exts)) {
            $sig_name = 'sig_' . time() . '_' . uniqid() . '.' . $sig_ext;
            $signature_path = 'images/uploads/' . $sig_name;
            
            if (!move_uploaded_file($_FILES['signature']['tmp_name'], $upload_dir . $sig_name)) {
                $_SESSION['error_message'] = 'Failed to upload signature';
                header('Location: ../add_member.php');
                exit;
            }
        }
    }
    
    try {
        // Insert member
        $stmt = $pdo->prepare("INSERT INTO members (name, mobile, email, address, photo_path, signature_path, join_date, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$name, $mobile, $email, $address, $photo_path, $signature_path, $join_date, $status]);
        
        $member_id = $pdo->lastInsertId();
        
        // Create a user account for the member (optional - for member login)
        $username = 'member' . $member_id;
        $password = password_hash($mobile, PASSWORD_DEFAULT); // Default password is mobile number
        
        $userStmt = $pdo->prepare("INSERT INTO users (username, password, role, member_id) VALUES (?, ?, 'member', ?)");
        $userStmt->execute([$username, $password, $member_id]);
        
        $_SESSION['success_message'] = 'Member added successfully! Username: ' . $username . ', Password: ' . $mobile;
        header('Location: ../members.php');
        exit;
        
    } catch (PDOException $e) {
        $_SESSION['error_message'] = 'Failed to add member: ' . $e->getMessage();
        header('Location: ../add_member.php');
        exit;
    }
} else {
    header('Location: ../add_member.php');
    exit;
}
?>
