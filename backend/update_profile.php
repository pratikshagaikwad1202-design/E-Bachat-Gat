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
    $member_id = $_POST['member_id'] ?? 0;
    $name = trim($_POST['name'] ?? '');
    $mobile = trim($_POST['mobile'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    
    // Verify member owns this profile
    if ($member_id != $_SESSION['member_id']) {
        $_SESSION['error_message'] = 'You can only edit your own profile';
        header('Location: ../member_dashboard.php');
        exit;
    }
    
    // Validation
    if (empty($name) || empty($mobile)) {
        $_SESSION['error_message'] = 'Name and mobile are required';
        header('Location: ../edit_profile.php');
        exit;
    }
    
    try {
        // Handle photo upload
        $photo_path = null;
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = '../images/uploads/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            
            $file_extension = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
            $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];
            
            if (!in_array($file_extension, $allowed_extensions)) {
                $_SESSION['error_message'] = 'Invalid file type. Only JPG, PNG, GIF allowed';
                header('Location: ../edit_profile.php');
                exit;
            }
            
            // Check file size (max 2MB)
            if ($_FILES['photo']['size'] > 2 * 1024 * 1024) {
                $_SESSION['error_message'] = 'Photo file too large. Max size is 2MB';
                header('Location: ../edit_profile.php');
                exit;
            }
            
            $new_filename = 'member_' . $member_id . '_' . time() . '.' . $file_extension;
            $upload_path = $upload_dir . $new_filename;
            
            if (move_uploaded_file($_FILES['photo']['tmp_name'], $upload_path)) {
                $photo_path = 'images/uploads/' . $new_filename;
            }
        }
        
        // Handle signature upload
        $signature_path = null;
        if (isset($_FILES['signature']) && $_FILES['signature']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = '../images/uploads/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            
            $file_extension = strtolower(pathinfo($_FILES['signature']['name'], PATHINFO_EXTENSION));
            $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];
            
            if (!in_array($file_extension, $allowed_extensions)) {
                $_SESSION['error_message'] = 'Invalid file type for signature. Only JPG, PNG, GIF allowed';
                header('Location: ../edit_profile.php');
                exit;
            }
            
            // Check file size (max 1MB)
            if ($_FILES['signature']['size'] > 1 * 1024 * 1024) {
                $_SESSION['error_message'] = 'Signature file too large. Max size is 1MB';
                header('Location: ../edit_profile.php');
                exit;
            }
            
            $new_filename = 'signature_' . $member_id . '_' . time() . '.' . $file_extension;
            $upload_path = $upload_dir . $new_filename;
            
            if (move_uploaded_file($_FILES['signature']['tmp_name'], $upload_path)) {
                $signature_path = 'images/uploads/' . $new_filename;
            }
        }
        
        // Update member profile
        $updateFields = ["name = ?, mobile = ?, email = ?, address = ?, updated_at = NOW()"];
        $params = [$name, $mobile, $email, $address];
        
        if ($photo_path) {
            $updateFields[] = "photo_path = ?";
            $params[] = $photo_path;
        }
        
        if ($signature_path) {
            $updateFields[] = "signature_path = ?";
            $params[] = $signature_path;
        }
        
        $params[] = $member_id;
        $sql = "UPDATE members SET " . implode(", ", $updateFields) . " WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        
        // Update password if provided
        if (!empty($current_password) && !empty($new_password)) {
            if (strlen($new_password) < 6) {
                $_SESSION['error_message'] = 'New password must be at least 6 characters';
                header('Location: ../edit_profile.php');
                exit;
            }
            
            // Verify current password
            $userStmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
            $userStmt->execute([$_SESSION['user_id']]);
            $user = $userStmt->fetch();
            
            if (!$user || !password_verify($current_password, $user['password'])) {
                $_SESSION['error_message'] = 'Current password is incorrect';
                header('Location: ../edit_profile.php');
                exit;
            }
            
            // Update password
            $hashedPassword = password_hash($new_password, PASSWORD_DEFAULT);
            $passStmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            $passStmt->execute([$hashedPassword, $_SESSION['user_id']]);
            
            $_SESSION['success_message'] = 'Profile and password updated successfully!';
        } else {
            $_SESSION['success_message'] = 'Profile updated successfully!';
        }
        
        header('Location: ../member_profile.php');
        exit;
        
    } catch (PDOException $e) {
        $_SESSION['error_message'] = 'Failed to update profile: ' . $e->getMessage();
        header('Location: ../edit_profile.php');
        exit;
    }
} else {
    header('Location: ../member_profile.php');
    exit;
}
?>
