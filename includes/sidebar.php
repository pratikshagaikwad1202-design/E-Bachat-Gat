<?php
// Define navigation items based on user role
$nav_items = [];

if ($user_role === 'admin') {
    $nav_items = [
        ['id' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'layout-dashboard', 'url' => 'dashboard.php'],
        ['id' => 'members', 'label' => 'Members', 'icon' => 'users', 'url' => 'members.php'],
        ['id' => 'meetings', 'label' => 'Meetings', 'icon' => 'calendar', 'url' => 'meetings.php'],
        ['id' => 'savings', 'label' => 'Savings', 'icon' => 'wallet', 'url' => 'savings.php'],
        ['id' => 'savings_report', 'label' => 'Savings Report', 'icon' => 'file-text', 'url' => 'savings_report.php'],
        ['id' => 'loans', 'label' => 'Loans', 'icon' => 'banknote', 'url' => 'loans.php'],
        ['id' => 'apply_loan', 'label' => 'Apply Loan', 'icon' => 'plus-circle', 'url' => 'apply_loan.php'],
        ['id' => 'approve_loan', 'label' => 'Approve Loans', 'icon' => 'check-circle', 'url' => 'approve_loan.php'],
        ['id' => 'users', 'label' => 'User Panel', 'icon' => 'user-cog', 'url' => 'users.php'],
        ['id' => 'backup', 'label' => 'Backup', 'icon' => 'download', 'url' => 'backup.php'],
    ];
} else {
    // Member role - limited access
    $nav_items = [
        ['id' => 'member_dashboard', 'label' => 'My Dashboard', 'icon' => 'layout-dashboard', 'url' => 'member_dashboard.php'],
        ['id' => 'member_profile', 'label' => 'My Profile', 'icon' => 'user', 'url' => 'member_profile.php'],
        ['id' => 'pay_loan', 'label' => 'Pay Loan EMI', 'icon' => 'credit-card', 'url' => 'pay_loan.php'],
        ['id' => 'member_meetings', 'label' => 'My Meetings', 'icon' => 'calendar-check', 'url' => 'member_meetings.php'],
        ['id' => 'member_payments', 'label' => 'My Payments', 'icon' => 'receipt', 'url' => 'member_payments.php'],
        ['id' => 'apply_loan', 'label' => 'Apply Loan', 'icon' => 'plus-circle', 'url' => 'apply_loan.php'],
    ];
}
?>

<!-- Sidebar -->
<aside id="sidebar" class="fixed left-0 top-0 h-full w-64 bg-white dark:bg-gray-800 border-r border-gray-200 dark:border-gray-700 z-40 sidebar-transition -translate-x-full lg:translate-x-0 flex flex-col">
    <!-- Logo Section -->
    <div class="p-6 border-b border-gray-200 dark:border-gray-700">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-blue-500 to-green-500 flex items-center justify-center">
                <i data-lucide="users" class="w-5 h-5 text-white"></i>
            </div>
            <div>
                <h1 class="font-bold text-lg text-gray-800 dark:text-white">E-Bachat</h1>
                <p class="text-xs text-gray-500 dark:text-gray-400">SHG Management</p>
            </div>
        </div>
    </div>
    
    <!-- Navigation -->
    <nav class="flex-1 overflow-y-auto py-4 px-3">
        <ul class="space-y-1">
            <?php foreach ($nav_items as $item): ?>
            <li>
                <a 
                    href="<?php echo $item['url']; ?>" 
                    class="flex items-center gap-3 px-4 py-3 rounded-xl transition-all <?php echo $current_page === $item['id'] ? 'bg-gradient-to-r from-blue-500 to-green-500 text-white shadow-lg shadow-blue-500/25' : 'text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-700 hover:text-gray-900 dark:hover:text-white'; ?>"
                >
                    <i data-lucide="<?php echo $item['icon']; ?>" class="w-5 h-5"></i>
                    <span class="font-medium"><?php echo $item['label']; ?></span>
                </a>
            </li>
            <?php endforeach; ?>
        </ul>
    </nav>
    
    <!-- User Section -->
    <div class="p-4 border-t border-gray-200 dark:border-gray-700">
        <div class="flex items-center gap-3 mb-4">
            <div class="w-10 h-10 rounded-full bg-gradient-to-br from-blue-500 to-green-500 flex items-center justify-center text-white font-semibold">
                <?php echo strtoupper(substr($user_name, 0, 1)); ?>
            </div>
            <div class="flex-1 min-w-0">
                <p class="font-medium text-gray-800 dark:text-white truncate"><?php echo htmlspecialchars($user_name); ?></p>
                <p class="text-xs text-gray-500 dark:text-gray-400 capitalize"><?php echo $user_role; ?></p>
            </div>
        </div>
        
        <div class="flex gap-2">
            <button 
                onclick="toggleDarkMode()"
                class="flex-1 flex items-center justify-center gap-2 px-3 py-2 rounded-lg bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-600 transition-colors text-sm"
            >
                <i data-lucide="moon" class="w-4 h-4 hidden dark:block"></i>
                <i data-lucide="sun" class="w-4 h-4 block dark:hidden"></i>
                <span class="dark:hidden">Dark</span>
                <span class="hidden dark:block">Light</span>
            </button>
            <a 
                href="backend/logout.php"
                class="flex items-center justify-center gap-2 px-3 py-2 rounded-lg bg-red-100 dark:bg-red-900/30 text-red-600 dark:text-red-400 hover:bg-red-200 dark:hover:bg-red-900/50 transition-colors text-sm"
            >
                <i data-lucide="log-out" class="w-4 h-4"></i>
                <span>Logout</span>
            </a>
        </div>
    </div>
</aside>

<!-- Mobile Header -->
<header class="lg:hidden fixed top-0 left-0 right-0 h-16 bg-white dark:bg-gray-800 border-b border-gray-200 dark:border-gray-700 z-30 flex items-center justify-between px-4">
    <div class="flex items-center gap-3">
        <button onclick="toggleSidebar()" class="p-2 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors">
            <i data-lucide="menu" class="w-5 h-5 text-gray-600 dark:text-gray-400"></i>
        </button>
        <div class="flex items-center gap-2">
            <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-blue-500 to-green-500 flex items-center justify-center">
                <i data-lucide="users" class="w-4 h-4 text-white"></i>
            </div>
            <span class="font-bold text-gray-800 dark:text-white">E-Bachat</span>
        </div>
    </div>
</header>

<!-- Main Content Wrapper -->
<div class="lg:ml-64 min-h-screen flex flex-col">
    <!-- Desktop Header -->
    <header class="hidden lg:flex h-16 items-center justify-between px-8 bg-white dark:bg-gray-800 border-b border-gray-200 dark:border-gray-700">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white"><?php echo $page_title ?? 'Dashboard'; ?></h2>
            <p class="text-sm text-gray-500 dark:text-gray-400">Welcome back, <?php echo htmlspecialchars($user_name); ?>!</p>
        </div>
        
        <div class="flex items-center gap-4">
            <!-- Search -->
            <div class="relative">
                <i data-lucide="search" class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
                <input 
                    type="text" 
                    placeholder="Search..."
                    class="pl-10 pr-4 py-2 rounded-lg border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 text-sm focus:ring-2 focus:ring-blue-500 outline-none w-64"
                >
            </div>
            
            <!-- Notifications -->
            <button class="relative p-2 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors">
                <i data-lucide="bell" class="w-5 h-5 text-gray-600 dark:text-gray-400"></i>
                <span class="absolute top-1 right-1 w-2 h-2 bg-red-500 rounded-full"></span>
            </button>
        </div>
    </header>
    
    <!-- Mobile Spacer -->
    <div class="lg:hidden h-16"></div>
    
    <!-- Page Content -->
    <main class="flex-1 p-4 lg:p-8">
