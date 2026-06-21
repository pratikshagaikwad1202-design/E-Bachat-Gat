<?php
session_start();

// Set success message before destroying session
$_SESSION['success_message'] = 'You have been logged out successfully';

// Clear all session data except our message
$message = $_SESSION['success_message'];
$_SESSION = [];
$_SESSION['success_message'] = $message;

// Destroy session cookie
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', [
        'expires' => time() - 3600,
        'path' => '/',
        'secure' => false,
        'httponly' => true,
        'samesite' => 'Strict'
    ]);
}

// Redirect to login page
header('Location: ../index.php');
exit;
?>
