<?php
session_start();

// Simple inline login - no database needed
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    // Valid credentials
    if ($username === 'admin' && $password === 'password') {
        $_SESSION['user_id'] = 1;
        $_SESSION['username'] = 'admin';
        $_SESSION['role'] = 'admin';
        $_SESSION['member_id'] = null;
        $_SESSION['logged_in'] = true;
        header('Location: users.php');
        exit;
    } elseif ($username === 'sakshi' && $password === 'password') {
        $_SESSION['user_id'] = 4;
        $_SESSION['username'] = 'sakshi';
        $_SESSION['role'] = 'member';
        $_SESSION['member_id'] = 1;
        $_SESSION['logged_in'] = true;
        header('Location: member_dashboard.php');
        exit;
    } else {
        $error_message = 'Invalid username or password. Try: admin/password or sakshi/password';
    }
} else {
    $error_message = $_SESSION['error_message'] ?? '';
    $success_message = $_SESSION['success_message'] ?? '';
    unset($_SESSION['error_message']);
    unset($_SESSION['success_message']);
}
?>
<!DOCTYPE html>
<html lang="hi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>E-Bachat - SHG Management System</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Noto+Sans+Devanagari:wght@400;500;600;700&display=swap');
        
        body {
            font-family: 'Inter', 'Noto Sans Devanagari', sans-serif;
        }
        
        .gradient-bg {
            background: linear-gradient(135deg, #0ea5e9 0%, #10b981 100%);
        }
        
        .glass-effect {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
        }
        
        .dark .glass-effect {
            background: rgba(17, 24, 39, 0.95);
        }
        
        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-20px); }
        }
        
        .float-animation {
            animation: float 6s ease-in-out infinite;
        }
    </style>
</head>
<body class="min-h-screen gradient-bg flex items-center justify-center p-4">
    <!-- Background Pattern -->
    <div class="fixed inset-0 overflow-hidden pointer-events-none">
        <div class="absolute top-0 left-0 w-96 h-96 bg-white/10 rounded-full -translate-x-1/2 -translate-y-1/2 blur-3xl"></div>
        <div class="absolute bottom-0 right-0 w-96 h-96 bg-white/10 rounded-full translate-x-1/2 translate-y-1/2 blur-3xl"></div>
    </div>
    
    <!-- Login Container -->
    <div class="relative z-10 w-full max-w-5xl">
        <div class="flex flex-col lg:flex-row bg-white dark:bg-gray-900 rounded-3xl shadow-2xl overflow-hidden">
            
            <!-- Left Side - Branding -->
            <div class="lg:w-1/2 gradient-bg p-8 lg:p-12 text-white flex flex-col justify-between">
                <div>
                    <div class="flex items-center gap-3 mb-6">
                        <div class="w-12 h-12 bg-white/20 rounded-xl flex items-center justify-center">
                            <i data-lucide="users" class="w-6 h-6"></i>
                        </div>
                        <h1 class="text-2xl font-bold">E-Bachat</h1>
                    </div>
                    <p class="text-white/80 text-lg mb-4">Self Help Group Digital Management System</p>
                    <p class="text-white/60 text-sm">महिला / SHG group का digital management system</p>
                </div>
                
                <div class="space-y-4 mt-8 lg:mt-0">
                    <div class="flex items-center gap-3 text-white/90">
                        <i data-lucide="check-circle" class="w-5 h-5"></i>
                        <span>Member Management</span>
                    </div>
                    <div class="flex items-center gap-3 text-white/90">
                        <i data-lucide="check-circle" class="w-5 h-5"></i>
                        <span>Savings Tracking</span>
                    </div>
                    <div class="flex items-center gap-3 text-white/90">
                        <i data-lucide="check-circle" class="w-5 h-5"></i>
                        <span>Loan Management</span>
                    </div>
                    <div class="flex items-center gap-3 text-white/90">
                        <i data-lucide="check-circle" class="w-5 h-5"></i>
                        <span>Transparent Reports</span>
                    </div>
                </div>
                
                <div class="mt-8 text-center">
                    <div class="float-animation">
                        <i data-lucide="shield-check" class="w-24 h-24 mx-auto text-white/30"></i>
                    </div>
                </div>
            </div>
            
            <!-- Right Side - Login Form -->
            <div class="lg:w-1/2 p-8 lg:p-12">
                <div class="max-w-sm mx-auto">
                    <h2 class="text-2xl font-bold text-gray-800 dark:text-white mb-2">Welcome Back!</h2>
                    <p class="text-gray-600 dark:text-gray-400 mb-8">Please sign in to continue</p>
                    
                    <?php if ($error_message): ?>
                    <div class="p-4 bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 rounded-xl flex items-center gap-3">
                        <i data-lucide="alert-circle" class="w-5 h-5 text-red-500 flex-shrink-0"></i>
                        <p class="text-sm text-red-700 dark:text-red-400"><?php echo htmlspecialchars($error_message); ?></p>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($success_message): ?>
                    <div class="p-4 bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 rounded-xl flex items-center gap-3">
                        <i data-lucide="check-circle" class="w-5 h-5 text-green-500 flex-shrink-0"></i>
                        <p class="text-sm text-green-700 dark:text-green-400"><?php echo htmlspecialchars($success_message); ?></p>
                    </div>
                    <?php endif; ?>
                    
                    <form method="POST" class="space-y-5">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                Username
                            </label>
                            <div class="relative">
                                <i data-lucide="user" class="w-5 h-5 absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
                                <input 
                                    type="text" 
                                    name="username" 
                                    required
                                    class="w-full pl-10 pr-4 py-3 border border-gray-200 dark:border-gray-700 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-transparent outline-none transition-all bg-gray-50 dark:bg-gray-800 dark:text-white"
                                    placeholder="Enter your username"
                                >
                            </div>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                Password
                            </label>
                            <div class="relative">
                                <i data-lucide="lock" class="w-5 h-5 absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
                                <input 
                                    type="password" 
                                    name="password" 
                                    id="password"
                                    required
                                    class="w-full pl-10 pr-12 py-3 border border-gray-200 dark:border-gray-700 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-transparent outline-none transition-all bg-gray-50 dark:bg-gray-800 dark:text-white"
                                    placeholder="Enter your password"
                                >
                                <button 
                                    type="button"
                                    onclick="togglePassword()"
                                    class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600"
                                >
                                    <i data-lucide="eye" class="w-5 h-5" id="eyeIcon"></i>
                                </button>
                            </div>
                        </div>
                        
                        <div class="flex items-center justify-between">
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" class="w-4 h-4 text-blue-600 rounded border-gray-300 focus:ring-blue-500">
                                <span class="text-sm text-gray-600 dark:text-gray-400">Remember me</span>
                            </label>
                            <a href="#" class="text-sm text-blue-600 hover:text-blue-700 font-medium">Forgot password?</a>
                        </div>
                        
                        <button 
                            type="submit"
                            class="w-full py-3 px-4 gradient-bg text-white font-semibold rounded-xl hover:shadow-lg hover:shadow-blue-500/30 transition-all transform hover:-translate-y-0.5"
                        >
                            Sign In
                        </button>
                    </form>
                    
                    <div class="mt-6 p-4 bg-blue-50 dark:bg-blue-900/20 rounded-xl border border-blue-200 dark:border-blue-800">
                        <p class="text-sm font-semibold text-blue-800 dark:text-blue-300 mb-2">Demo Credentials:</p>
                        <div class="space-y-1 text-sm">
                            <div class="flex justify-between">
                                <span class="text-gray-600 dark:text-gray-400">👤 Admin:</span>
                                <span class="font-mono font-medium">admin / password</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-600 dark:text-gray-400">👥 Member:</span>
                                <span class="font-mono font-medium">sakshi / password</span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mt-8 pt-6 border-t border-gray-200 dark:border-gray-700">
                        <div class="flex items-center justify-center gap-4">
                            <span class="text-sm text-gray-500 dark:text-gray-400">Theme:</span>
                            <button 
                                onclick="toggleDarkMode()"
                                class="flex items-center gap-2 px-3 py-1.5 rounded-lg bg-gray-100 dark:bg-gray-800 text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-700 transition-colors"
                            >
                                <i data-lucide="moon" class="w-4 h-4 hidden dark:block"></i>
                                <i data-lucide="sun" class="w-4 h-4 block dark:hidden"></i>
                                <span class="dark:hidden">Light</span>
                                <span class="hidden dark:block">Dark</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        // Initialize Lucide icons
        lucide.createIcons();
        
        // Password visibility toggle
        function togglePassword() {
            const passwordInput = document.getElementById('password');
            const eyeIcon = document.getElementById('eyeIcon');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                eyeIcon.setAttribute('data-lucide', 'eye-off');
            } else {
                passwordInput.type = 'password';
                eyeIcon.setAttribute('data-lucide', 'eye');
            }
            lucide.createIcons();
        }
        
        // Dark mode toggle
        function toggleDarkMode() {
            document.documentElement.classList.toggle('dark');
            localStorage.setItem('darkMode', document.documentElement.classList.contains('dark'));
        }
        
        // Check for saved dark mode preference
        if (localStorage.getItem('darkMode') === 'true') {
            document.documentElement.classList.add('dark');
        }
    </script>
</body>
</html>
