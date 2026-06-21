<?php
session_start();

// Handle logout
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: simple_login.php');
    exit;
}

// Handle login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        $error = 'Please enter both username and password';
    } else {
        // Check credentials
        $valid_users = [
            'admin' => ['password' => 'password', 'role' => 'admin', 'id' => 1, 'member_id' => null],
            'sakshi' => ['password' => 'password', 'role' => 'member', 'id' => 4, 'member_id' => 1]
        ];
        
        if (isset($valid_users[$username]) && $valid_users[$username]['password'] === $password) {
            $_SESSION['user_id'] = $valid_users[$username]['id'];
            $_SESSION['username'] = $username;
            $_SESSION['role'] = $valid_users[$username]['role'];
            $_SESSION['member_id'] = $valid_users[$username]['member_id'];
            $_SESSION['logged_in'] = true;
            
            // Redirect based on role
            if ($valid_users[$username]['role'] === 'admin') {
                header('Location: users.php');
            } else {
                header('Location: member_dashboard.php');
            }
            exit;
        } else {
            $error = 'Invalid username or password';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>E-Bachat - Login</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="min-h-screen bg-gradient-to-br from-blue-500 to-green-500 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl p-8 w-full max-w-md">
        <div class="text-center mb-8">
            <div class="w-16 h-16 bg-gradient-to-br from-blue-500 to-green-500 rounded-xl mx-auto mb-4 flex items-center justify-center">
                <i data-lucide="shield-check" class="w-8 h-8 text-white"></i>
            </div>
            <h1 class="text-2xl font-bold text-gray-800">E-Bachat</h1>
            <p class="text-gray-500 mt-2">Self Help Group Management</p>
        </div>
        
        <?php if (isset($error)): ?>
        <div class="mb-4 p-4 bg-red-50 border border-red-200 rounded-xl text-red-600 text-sm flex items-center gap-2">
            <i data-lucide="alert-circle" class="w-4 h-4"></i>
            <?php echo $error; ?>
        </div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['success_message'])): ?>
        <div class="mb-4 p-4 bg-green-50 border border-green-200 rounded-xl text-green-600 text-sm">
            <?php echo $_SESSION['success_message']; unset($_SESSION['success_message']); ?>
        </div>
        <?php endif; ?>
        
        <form method="POST" class="space-y-5">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Username</label>
                <div class="relative">
                    <i data-lucide="user" class="w-5 h-5 absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
                    <input type="text" name="username" required 
                           class="w-full pl-10 pr-4 py-3 border border-gray-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-transparent outline-none"
                           placeholder="Enter username">
                </div>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Password</label>
                <div class="relative">
                    <i data-lucide="lock" class="w-5 h-5 absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
                    <input type="password" name="password" required 
                           class="w-full pl-10 pr-4 py-3 border border-gray-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-transparent outline-none"
                           placeholder="Enter password">
                </div>
            </div>
            
            <button type="submit" 
                    class="w-full py-3 bg-gradient-to-r from-blue-500 to-green-500 text-white font-semibold rounded-xl hover:shadow-lg transition-all flex items-center justify-center gap-2">
                <i data-lucide="log-in" class="w-5 h-5"></i>
                Sign In
            </button>
        </form>
        
        <div class="mt-6 p-4 bg-gray-50 rounded-xl">
            <p class="text-xs font-medium text-gray-500 mb-2">Demo Accounts:</p>
            <div class="space-y-1 text-sm">
                <div class="flex justify-between">
                    <span class="text-gray-600">Admin:</span>
                    <span class="font-medium">admin / password</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-600">Member:</span>
                    <span class="font-medium">sakshi / password</span>
                </div>
            </div>
        </div>
    </div>
    
    <script>lucide.createIcons();</script>
</body>
</html>
