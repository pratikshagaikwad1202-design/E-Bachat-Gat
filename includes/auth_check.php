<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    // Not logged in, redirect to login page
    header('Location: index.php');
    exit;
}

// Check role-based access
$current_page = basename($_SERVER['PHP_SELF'], '.php');
$user_role = $_SESSION['role'] ?? '';

// Define page access rules
$admin_only_pages = ['dashboard', 'members', 'meetings', 'meeting_attendance', 'savings_report', 'approve_loan', 'users', 'user_details', 'backup', 'edit_member', 'add_member'];
$member_only_pages = ['member_dashboard', 'member_meetings', 'member_payments', 'pay_loan'];

// Check if member is trying to access admin pages
if (in_array($current_page, $admin_only_pages) && $user_role !== 'admin') {
    $_SESSION['error_message'] = 'Access denied. Admin privileges required.';
    header('Location: member_dashboard.php');
    exit;
}

// Check if admin is trying to access member-specific pages
if (in_array($current_page, $member_only_pages) && $user_role !== 'member') {
    header('Location: dashboard.php');
    exit;
}
?>
