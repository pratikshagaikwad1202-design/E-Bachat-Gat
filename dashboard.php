<?php
$page_title = 'Dashboard';
require_once 'includes/auth_check.php';
require_once 'includes/db.php';

// Get statistics
$membersCount = $pdo->query("SELECT COUNT(*) FROM members WHERE status = 'active'")->fetchColumn();
$totalSavings = $pdo->query("SELECT COALESCE(SUM(amount), 0) FROM savings")->fetchColumn();
$totalLoans = $pdo->query("SELECT COALESCE(SUM(amount), 0) FROM loans WHERE status IN ('approved', 'completed')")->fetchColumn();
$pendingLoans = $pdo->query("SELECT COUNT(*) FROM loans WHERE status = 'pending'")->fetchColumn();

// Get recent members
$recentMembers = $pdo->query("SELECT * FROM members ORDER BY created_at DESC LIMIT 5")->fetchAll();

// Get recent savings
$recentSavings = $pdo->query("SELECT s.*, m.name as member_name FROM savings s JOIN members m ON s.member_id = m.id ORDER BY s.created_at DESC LIMIT 5")->fetchAll();

// Get pending loan applications
$pendingLoanApps = $pdo->query("SELECT l.*, m.name as member_name FROM loans l JOIN members m ON l.member_id = m.id WHERE l.status = 'pending' ORDER BY l.applied_date DESC LIMIT 5")->fetchAll();

// Get monthly savings data for chart
$monthlyData = $pdo->query("SELECT year, month, SUM(amount) as total FROM savings GROUP BY year, month ORDER BY year DESC, month DESC LIMIT 12")->fetchAll();
$chartLabels = [];
$chartData = [];
foreach (array_reverse($monthlyData) as $data) {
    $chartLabels[] = date('M Y', mktime(0, 0, 0, $data['month'], 1, $data['year']));
    $chartData[] = $data['total'];
}
?>
<?php require_once 'includes/header.php'; ?>
<?php require_once 'includes/sidebar.php'; ?>

<!-- Stats Cards -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <div class="bg-white dark:bg-gray-800 rounded-2xl p-6 card-hover border border-gray-100 dark:border-gray-700">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-sm text-gray-500 dark:text-gray-400">Total Members</p>
                <p class="text-2xl font-bold text-gray-800 dark:text-white"><?php echo $membersCount; ?></p>
            </div>
            <div class="w-12 h-12 bg-blue-100 dark:bg-blue-900/30 rounded-xl flex items-center justify-center">
                <i data-lucide="users" class="w-6 h-6 text-blue-600 dark:text-blue-400"></i>
            </div>
        </div>
        <a href="members.php" class="text-sm text-blue-600 hover:text-blue-700 mt-2 inline-block">View all →</a>
    </div>
    
    <div class="bg-white dark:bg-gray-800 rounded-2xl p-6 card-hover border border-gray-100 dark:border-gray-700">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-sm text-gray-500 dark:text-gray-400">Total Savings</p>
                <p class="text-2xl font-bold text-green-600 dark:text-green-400">₹<?php echo number_format($totalSavings, 0); ?></p>
            </div>
            <div class="w-12 h-12 bg-green-100 dark:bg-green-900/30 rounded-xl flex items-center justify-center">
                <i data-lucide="wallet" class="w-6 h-6 text-green-600 dark:text-green-400"></i>
            </div>
        </div>
        <a href="savings_report.php" class="text-sm text-green-600 hover:text-green-700 mt-2 inline-block">View report →</a>
    </div>
    
    <div class="bg-white dark:bg-gray-800 rounded-2xl p-6 card-hover border border-gray-100 dark:border-gray-700">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-sm text-gray-500 dark:text-gray-400">Loans Given</p>
                <p class="text-2xl font-bold text-purple-600 dark:text-purple-400">₹<?php echo number_format($totalLoans, 0); ?></p>
            </div>
            <div class="w-12 h-12 bg-purple-100 dark:bg-purple-900/30 rounded-xl flex items-center justify-center">
                <i data-lucide="banknote" class="w-6 h-6 text-purple-600 dark:text-purple-400"></i>
            </div>
        </div>
        <a href="loans.php" class="text-sm text-purple-600 hover:text-purple-700 mt-2 inline-block">View loans →</a>
    </div>
    
    <div class="bg-white dark:bg-gray-800 rounded-2xl p-6 card-hover border border-gray-100 dark:border-gray-700">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-sm text-gray-500 dark:text-gray-400">Pending Loans</p>
                <p class="text-2xl font-bold text-yellow-600 dark:text-yellow-400"><?php echo $pendingLoans; ?></p>
            </div>
            <div class="w-12 h-12 bg-yellow-100 dark:bg-yellow-900/30 rounded-xl flex items-center justify-center">
                <i data-lucide="clock" class="w-6 h-6 text-yellow-600 dark:text-yellow-400"></i>
            </div>
        </div>
        <a href="approve_loan.php" class="text-sm text-yellow-600 hover:text-yellow-700 mt-2 inline-block">Review →</a>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Chart Section -->
    <div class="lg:col-span-2 bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700 p-6">
        <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">Monthly Savings Trend</h3>
        <div class="h-64 flex items-end justify-between gap-2" id="savingsChart">
            <?php foreach ($chartData as $i => $value): ?>
            <div class="flex-1 flex flex-col items-center gap-2 group">
                <div class="relative w-full">
                    <?php 
                    $max = max($chartData) ?: 1;
                    $height = ($value / $max) * 100;
                    ?>
                    <div class="w-full bg-gradient-to-t from-blue-500 to-green-400 rounded-t-lg transition-all group-hover:from-blue-600 group-hover:to-green-500 relative" style="height: <?php echo $height; ?>px;">
                        <div class="absolute -top-8 left-1/2 -translate-x-1/2 bg-gray-800 text-white text-xs px-2 py-1 rounded opacity-0 group-hover:opacity-100 transition-opacity whitespace-nowrap">
                            ₹<?php echo number_format($value, 0); ?>
                        </div>
                    </div>
                </div>
                <span class="text-xs text-gray-500 dark:text-gray-400 rotate-0 sm:rotate-0" style="writing-mode: horizontal-tb;"><?php echo $chartLabels[$i]; ?></span>
            </div>
            <?php endforeach; ?>
            
            <?php if (empty($chartData)): ?>
            <div class="w-full h-full flex items-center justify-center text-gray-400">
                No savings data available
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Quick Actions -->
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700 p-6">
        <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">Quick Actions</h3>
        <div class="space-y-3">
            <a href="add_member.php" class="flex items-center gap-3 p-4 rounded-xl bg-blue-50 dark:bg-blue-900/20 hover:bg-blue-100 dark:hover:bg-blue-900/30 transition-colors">
                <div class="w-10 h-10 rounded-lg bg-blue-500 flex items-center justify-center">
                    <i data-lucide="user-plus" class="w-5 h-5 text-white"></i>
                </div>
                <div>
                    <p class="font-medium text-gray-800 dark:text-white">Add Member</p>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Register new member</p>
                </div>
            </a>
            
            <a href="savings.php" class="flex items-center gap-3 p-4 rounded-xl bg-green-50 dark:bg-green-900/20 hover:bg-green-100 dark:hover:bg-green-900/30 transition-colors">
                <div class="w-10 h-10 rounded-lg bg-green-500 flex items-center justify-center">
                    <i data-lucide="wallet" class="w-5 h-5 text-white"></i>
                </div>
                <div>
                    <p class="font-medium text-gray-800 dark:text-white">Add Savings</p>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Record monthly savings</p>
                </div>
            </a>
            
            <a href="approve_loan.php" class="flex items-center gap-3 p-4 rounded-xl bg-yellow-50 dark:bg-yellow-900/20 hover:bg-yellow-100 dark:hover:bg-yellow-900/30 transition-colors">
                <div class="w-10 h-10 rounded-lg bg-yellow-500 flex items-center justify-center">
                    <i data-lucide="check-circle" class="w-5 h-5 text-white"></i>
                </div>
                <div>
                    <p class="font-medium text-gray-800 dark:text-white">Approve Loans</p>
                    <p class="text-sm text-gray-500 dark:text-gray-400"><?php echo $pendingLoans; ?> pending approvals</p>
                </div>
            </a>
            
            <a href="backup.php" class="flex items-center gap-3 p-4 rounded-xl bg-purple-50 dark:bg-purple-900/20 hover:bg-purple-100 dark:hover:bg-purple-900/30 transition-colors">
                <div class="w-10 h-10 rounded-lg bg-purple-500 flex items-center justify-center">
                    <i data-lucide="download" class="w-5 h-5 text-white"></i>
                </div>
                <div>
                    <p class="font-medium text-gray-800 dark:text-white">Backup Data</p>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Export database</p>
                </div>
            </a>
        </div>
    </div>
</div>

<!-- Recent Activity -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mt-6">
    <!-- Recent Members -->
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700 overflow-hidden">
        <div class="p-6 border-b border-gray-200 dark:border-gray-700 flex items-center justify-between">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white">Recent Members</h3>
            <a href="members.php" class="text-sm text-blue-600 hover:text-blue-700">View all</a>
        </div>
        <div class="divide-y divide-gray-200 dark:divide-gray-700">
            <?php foreach ($recentMembers as $member): ?>
            <div class="p-4 flex items-center gap-3 hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors">
                <div class="w-10 h-10 rounded-full bg-gradient-to-br from-blue-500 to-green-500 flex items-center justify-center text-white font-semibold">
                    <?php echo strtoupper(substr($member['name'], 0, 1)); ?>
                </div>
                <div class="flex-1">
                    <p class="font-medium text-gray-800 dark:text-white"><?php echo htmlspecialchars($member['name']); ?></p>
                    <p class="text-sm text-gray-500 dark:text-gray-400"><?php echo $member['mobile']; ?></p>
                </div>
                <span class="text-xs text-gray-400 dark:text-gray-500"><?php echo date('M d', strtotime($member['created_at'])); ?></span>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    
    <!-- Recent Savings -->
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700 overflow-hidden">
        <div class="p-6 border-b border-gray-200 dark:border-gray-700 flex items-center justify-between">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white">Recent Savings</h3>
            <a href="savings.php" class="text-sm text-green-600 hover:text-green-700">View all</a>
        </div>
        <div class="divide-y divide-gray-200 dark:divide-gray-700">
            <?php foreach ($recentSavings as $saving): ?>
            <div class="p-4 flex items-center justify-between hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-lg bg-green-100 dark:bg-green-900/30 flex items-center justify-center">
                        <i data-lucide="arrow-down-left" class="w-5 h-5 text-green-600 dark:text-green-400"></i>
                    </div>
                    <div>
                        <p class="font-medium text-gray-800 dark:text-white"><?php echo htmlspecialchars($saving['member_name']); ?></p>
                        <p class="text-sm text-gray-500 dark:text-gray-400"><?php echo date('M d, Y', strtotime($saving['payment_date'])); ?></p>
                    </div>
                </div>
                <span class="font-semibold text-green-600 dark:text-green-400">+₹<?php echo number_format($saving['amount'], 2); ?></span>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    
    <!-- Pending Loans -->
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700 overflow-hidden">
        <div class="p-6 border-b border-gray-200 dark:border-gray-700 flex items-center justify-between">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white">Pending Loans</h3>
            <a href="approve_loan.php" class="text-sm text-yellow-600 hover:text-yellow-700">Review</a>
        </div>
        <div class="divide-y divide-gray-200 dark:divide-gray-700">
            <?php foreach ($pendingLoanApps as $loan): ?>
            <div class="p-4 flex items-center justify-between hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors">
                <div>
                    <p class="font-medium text-gray-800 dark:text-white"><?php echo htmlspecialchars($loan['member_name']); ?></p>
                    <p class="text-sm text-gray-500 dark:text-gray-400">₹<?php echo number_format($loan['amount'], 0); ?> • <?php echo $loan['duration_months']; ?> months</p>
                </div>
                <a href="approve_loan.php" class="px-3 py-1 bg-yellow-100 dark:bg-yellow-900/30 text-yellow-800 dark:text-yellow-400 text-sm rounded-lg hover:bg-yellow-200 dark:hover:bg-yellow-900/50 transition-colors">
                    Review
                </a>
            </div>
            <?php endforeach; ?>
            
            <?php if (empty($pendingLoanApps)): ?>
            <div class="p-8 text-center text-gray-500 dark:text-gray-400">
                No pending loan applications
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
