<?php
session_start();

$user = $_POST['user'] ?? '';

if ($user === 'admin') {
    $_SESSION['user_id'] = 1;
    $_SESSION['username'] = 'admin';
    $_SESSION['role'] = 'admin';
    $_SESSION['member_id'] = null;
    $_SESSION['logged_in'] = true;
    header('Location: users.php');
    exit;
} elseif ($user === 'sakshi') {
    $_SESSION['user_id'] = 4;
    $_SESSION['username'] = 'sakshi';
    $_SESSION['role'] = 'member';
    $_SESSION['member_id'] = 1;
    $_SESSION['logged_in'] = true;
    header('Location: member_dashboard.php');
    exit;
} else {
    header('Location: direct_login.html');
    exit;
}
?>
