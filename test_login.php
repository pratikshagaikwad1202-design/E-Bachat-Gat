<?php
session_start();
require_once 'includes/db.php';

// Test login
$username = 'admin';
$password = 'password';

$stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
$stmt->execute([$username]);
$user = $stmt->fetch();

echo "<h2>Login Test</h2>";
echo "User found: " . ($user ? 'YES' : 'NO') . "<br>";

if ($user) {
    echo "Username: " . $user['username'] . "<br>";
    echo "Role: " . $user['role'] . "<br>";
    echo "Password verify: " . (password_verify($password, $user['password']) ? 'SUCCESS' : 'FAILED') . "<br>";
    
    if (password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['member_id'] = $user['member_id'];
        $_SESSION['logged_in'] = true;
        echo "<br><b>Session set! Try:</b> <a href='dashboard.php'>Dashboard</a>";
    }
}
?>
