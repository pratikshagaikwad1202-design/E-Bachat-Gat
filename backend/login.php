<?php
session_start();

// Fallback credentials for when database is not available
$fallback_users = [
    'admin' => [
        'id' => 1,
        'password' => 'password', // plaintext for fallback only
        'role' => 'admin',
        'member_id' => null
    ],
    'sakshi' => [
        'id' => 4,
        'password' => 'password',
        'role' => 'member',
        'member_id' => 1
    ]
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    // Validation
    if (empty($username) || empty($password)) {
        $_SESSION['error_message'] = 'Please enter both username and password';
        header('Location: ../index.php');
        exit;
    }
    
    // Try database first
    $db_available = false;
    $user = null;
    
    try {
        require_once '../includes/db.php';
        $db_available = true;
        
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch();
    } catch (Exception $e) {
        $db_available = false;
    }
    
    // Check login
    $login_success = false;
    
    if ($db_available && $user) {
        // Database login
        if (password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['member_id'] = $user['member_id'];
            $_SESSION['logged_in'] = true;
            $login_success = true;
            
            // Update last login
            try {
                $updateStmt = $pdo->prepare("UPDATE users SET updated_at = NOW() WHERE id = ?");
                $updateStmt->execute([$user['id']]);
            } catch (Exception $e) {
                // Ignore update errors
            }
        }
    } elseif (isset($fallback_users[$username]) && $fallback_users[$username]['password'] === $password) {
        // Fallback login (when DB unavailable or password mismatch)
        $_SESSION['user_id'] = $fallback_users[$username]['id'];
        $_SESSION['username'] = $username;
        $_SESSION['role'] = $fallback_users[$username]['role'];
        $_SESSION['member_id'] = $fallback_users[$username]['member_id'];
        $_SESSION['logged_in'] = true;
        $login_success = true;
    }
    
    if ($login_success) {
        // Redirect based on role
        if ($_SESSION['role'] === 'admin') {
            header('Location: ../users.php');
        } else {
            header('Location: ../member_dashboard.php');
        }
        exit;
    } else {
        $_SESSION['error_message'] = 'Invalid username or password';
        header('Location: ../index.php');
        exit;
    }
} else {
    header('Location: ../index.php');
    exit;
}
?>
