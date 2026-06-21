<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Create simple login that works without database for testing
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    // Simple hardcoded login for testing
    if (($username === 'admin' && $password === 'password') || 
        ($username === 'sakshi' && $password === 'password')) {
        
        $_SESSION['user_id'] = ($username === 'admin') ? 1 : 4;
        $_SESSION['username'] = $username;
        $_SESSION['role'] = ($username === 'admin') ? 'admin' : 'member';
        $_SESSION['member_id'] = ($username === 'admin') ? null : 1;
        $_SESSION['logged_in'] = true;
        
        header('Location: ' . ($_SESSION['role'] === 'admin' ? 'dashboard.php' : 'member_dashboard.php'));
        exit;
    } else {
        $error = 'Invalid username or password. Try admin/password or sakshi/password';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>E-Bachat Login</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body class="min-h-screen bg-gradient-to-br from-blue-500 to-green-500 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl p-8 w-full max-w-md">
        <div class="text-center mb-8">
            <h1 class="text-3xl font-bold text-gray-800">E-Bachat</h1>
            <p class="text-gray-500 mt-2">Sign in to your account</p>
        </div>
        
        <?php if (isset($error)): ?>
        <div class="mb-4 p-4 bg-red-50 border border-red-200 rounded-xl text-red-600 text-sm">
            <?php echo $error; ?>
        </div>
        <?php endif; ?>
        
        <form method="POST" class="space-y-5">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Username</label>
                <input type="text" name="username" required 
                       class="w-full px-4 py-3 border border-gray-200 rounded-xl focus:ring-2 focus:ring-blue-500 outline-none"
                       placeholder="Enter username">
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Password</label>
                <input type="password" name="password" required 
                       class="w-full px-4 py-3 border border-gray-200 rounded-xl focus:ring-2 focus:ring-blue-500 outline-none"
                       placeholder="Enter password">
            </div>
            
            <button type="submit" 
                    class="w-full py-3 bg-gradient-to-r from-blue-500 to-green-500 text-white font-semibold rounded-xl hover:shadow-lg transition-all">
                Sign In
            </button>
        </form>
        
        <div class="mt-6 text-center text-sm text-gray-500">
            <p>Demo Accounts:</p>
            <p class="mt-1"><b>admin</b> / password (Admin)</p>
            <p><b>sakshi</b> / password (Member)</p>
        </div>
    </div>
    
    <script>
        lucide.createIcons();
    </script>
</body>
</html>
