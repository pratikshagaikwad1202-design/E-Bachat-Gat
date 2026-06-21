<?php
session_start();
require_once 'includes/db.php';

// Auto-login as admin
$username = 'admin';
$password = 'password';

$stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
$stmt->execute([$username]);
$user = $stmt->fetch();

if ($user && password_verify($password, $user['password'])) {
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['role'] = $user['role'];
    $_SESSION['member_id'] = $user['member_id'];
    $_SESSION['logged_in'] = true;
    
    header('Location: dashboard.php');
    exit;
} else {
    echo "Login failed. Testing password verify...<br>";
    echo "User found: " . ($user ? 'YES' : 'NO') . "<br>";
    if ($user) {
        echo "Password verify test: " . (password_verify($password, $user['password']) ? 'SUCCESS' : 'FAILED') . "<br>";
        echo "Stored hash: " . substr($user['password'], 0, 20) . "...<br>";
    }
}
?>
