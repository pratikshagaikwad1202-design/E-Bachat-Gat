<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Login Debug</h2>";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    echo "Username entered: " . htmlspecialchars($username) . "<br>";
    echo "Password entered: " . (empty($password) ? 'EMPTY' : '********') . "<br><br>";
    
    // Hardcoded test - bypass everything
    if ($username === 'admin' && $password === 'password') {
        $_SESSION['user_id'] = 1;
        $_SESSION['username'] = 'admin';
        $_SESSION['role'] = 'admin';
        $_SESSION['member_id'] = null;
        $_SESSION['logged_in'] = true;
        
        echo "<div style='color:green'><b>LOGIN SUCCESS!</b></div>";
        echo "<p>Session set. <a href='users.php'>Go to User Panel</a></p>";
        exit;
    } elseif ($username === 'sakshi' && $password === 'password') {
        $_SESSION['user_id'] = 4;
        $_SESSION['username'] = 'sakshi';
        $_SESSION['role'] = 'member';
        $_SESSION['member_id'] = 1;
        $_SESSION['logged_in'] = true;
        
        echo "<div style='color:green'><b>LOGIN SUCCESS!</b></div>";
        echo "<p>Session set. <a href='member_dashboard.php'>Go to Dashboard</a></p>";
        exit;
    } else {
        $error = "Invalid credentials. Use admin/password or sakshi/password";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Debug Login</title>
    <style>
        body { font-family: Arial; max-width: 400px; margin: 50px auto; padding: 20px; }
        input { width: 100%; padding: 10px; margin: 5px 0; border: 1px solid #ccc; }
        button { width: 100%; padding: 10px; background: #007bff; color: white; border: none; cursor: pointer; }
        .error { color: red; margin: 10px 0; }
    </style>
</head>
<body>
    <h2>Direct Login (Debug Mode)</h2>
    
    <?php if (isset($error)): ?>
    <div class="error"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <form method="POST">
        <label>Username:</label>
        <input type="text" name="username" value="admin" required>
        
        <label>Password:</label>
        <input type="password" name="password" value="password" required>
        
        <button type="submit">Login</button>
    </form>
    
    <p style="margin-top:20px; padding:10px; background:#f0f0f0; border-radius:5px;">
        <b>Test credentials:</b><br>
        admin / password<br>
        sakshi / password
    </p>
</body>
</html>
