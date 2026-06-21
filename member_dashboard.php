<?php
$page_title = 'My Dashboard';
require_once 'includes/auth_check.php';

// Get member's own data
$member_id = $_SESSION['member_id'];

// Default/fallback data
$member = [
    'id' => $member_id,
    'name' => $_SESSION['username'] === 'sakshi' ? 'Sakshi Jaysingpure' : 'Member',
    'mobile' => '9876543210',
    'email' => 'sakshi@email.com',
    'status' => 'active',
    'join_date' => date('Y-m-d'),
    'photo_path' => null
];
$savings = ['total' => 15000, 'entries' => 12];
$loans = ['total' => 2, 'active' => 1, 'pending' => 0];
$totalLoanTaken = 25000;
$recentSavings = [
    ['id' => 1, 'amount' => 2000, 'month' => 5, 'year' => 2025, 'payment_date' => '2025-05-01'],
    ['id' => 2, 'amount' => 2000, 'month' => 4, 'year' => 2025, 'payment_date' => '2025-04-01'],
];
$myLoans = [
    [
        'id' => 3,
        'amount' => 10000,
        'purpose' => 'Personal Loan',
        'status' => 'approved',
        'interest_rate' => 12,
        'emi_amount' => 1200,
        'total_repayable' => 11200,
        'applied_date' => '2025-01-15'
    ]
];
$chartLabels = ['Jan', 'Feb', 'Mar', 'Apr', 'May'];
$chartData = [2000, 2000, 2000, 2000, 2000];

// Try to get real data from database
try {
    require_once 'includes/db.php';
    
    // Get member info
    $memberStmt = $pdo->prepare("SELECT * FROM members WHERE id = ?");
    $memberStmt->execute([$member_id]);
    $dbMember = $memberStmt->fetch();
    if ($dbMember) $member = $dbMember;
    
    // Get savings data
    $savingsStmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) as total, COUNT(*) as entries FROM savings WHERE member_id = ?");
    $savingsStmt->execute([$member_id]);
    $dbSavings = $savingsStmt->fetch();
    if ($dbSavings) $savings = $dbSavings;
    
    // Get loan data
    $loanStmt = $pdo->prepare("SELECT COUNT(*) as total, SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as active, SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending FROM loans WHERE member_id = ?");
    $loanStmt->execute([$member_id]);
    $dbLoans = $loanStmt->fetch();
    if ($dbLoans) $loans = $dbLoans;
    
    // Get total loan amount taken
    $totalLoanStmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM loans WHERE member_id = ? AND status IN ('approved', 'completed')");
    $totalLoanStmt->execute([$member_id]);
    $dbTotalLoan = $totalLoanStmt->fetchColumn();
    if ($dbTotalLoan !== false) $totalLoanTaken = $dbTotalLoan;
    
    // Get recent savings
    $recentStmt = $pdo->prepare("SELECT * FROM savings WHERE member_id = ? ORDER BY payment_date DESC LIMIT 5");
    $recentStmt->execute([$member_id]);
    $dbRecent = $recentStmt->fetchAll();
    if (!empty($dbRecent)) $recentSavings = $dbRecent;
    
    // Get my loans
    $myLoansStmt = $pdo->prepare("SELECT * FROM loans WHERE member_id = ? ORDER BY applied_date DESC LIMIT 5");
    $myLoansStmt->execute([$member_id]);
    $dbMyLoans = $myLoansStmt->fetchAll();
    if (!empty($dbMyLoans)) $myLoans = $dbMyLoans;
    
    // Get monthly savings for chart
    $monthlyStmt = $pdo->prepare("SELECT year, month, SUM(amount) as total FROM savings WHERE member_id = ? GROUP BY year, month ORDER BY year DESC, month DESC LIMIT 6");
    $monthlyStmt->execute([$member_id]);
    $monthlyData = $monthlyStmt->fetchAll();
    if (!empty($monthlyData)) {
        $chartLabels = [];
        $chartData = [];
        foreach (array_reverse($monthlyData) as $data) {
            $chartLabels[] = date('M Y', mktime(0, 0, 0, $data['month'], 1, $data['year']));
            $chartData[] = $data['total'];
        }
    }
} catch (Exception $e) {
    // Use fallback data
}

function getStatusColor($status) {
    return match($status) {
        'approved' => 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400',
        'pending' => 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/30 dark:text-yellow-400',
        'rejected' => 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-400',
        'completed' => 'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-400',
        default => 'bg-gray-100 text-gray-800'
    };
}
?>
<?php require_once 'includes/header.php'; ?>
<?php require_once 'includes/sidebar.php'; ?>

<!-- Welcome Banner -->
<div class="bg-gradient-to-r from-blue-500 to-green-500 rounded-2xl p-6 mb-6 text-white">
    <div class="flex items-center gap-4">
        <div class="w-16 h-16 rounded-2xl bg-white/20 flex items-center justify-center">
            <i data-lucide="user" class="w-8 h-8"></i>
        </div>
        <div>
            <h2 class="text-2xl font-bold">Welcome, <?php echo htmlspecialchars($member['name']); ?>!</h2>
            <p class="text-white/80">Member ID: <?php echo $member['id']; ?> • Joined <?php echo date('F Y', strtotime($member['join_date'])); ?></p>
        </div>
    </div>
</div>

<!-- Stats Cards -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <div class="bg-white dark:bg-gray-800 rounded-2xl p-6 card-hover border border-gray-100 dark:border-gray-700">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-sm text-gray-500 dark:text-gray-400">My Savings</p>
                <p class="text-2xl font-bold text-green-600 dark:text-green-400">₹<?php echo number_format($savings['total'], 0); ?></p>
            </div>
            <div class="w-12 h-12 bg-green-100 dark:bg-green-900/30 rounded-xl flex items-center justify-center">
                <i data-lucide="wallet" class="w-6 h-6 text-green-600 dark:text-green-400"></i>
            </div>
        </div>
        <p class="text-xs text-gray-500 dark:text-gray-400 mt-2"><?php echo $savings['entries']; ?> contributions</p>
    </div>
    
    <div class="bg-white dark:bg-gray-800 rounded-2xl p-6 card-hover border border-gray-100 dark:border-gray-700">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-sm text-gray-500 dark:text-gray-400">Loans Taken</p>
                <p class="text-2xl font-bold text-blue-600 dark:text-blue-400">₹<?php echo number_format($totalLoanTaken, 0); ?></p>
            </div>
            <div class="w-12 h-12 bg-blue-100 dark:bg-blue-900/30 rounded-xl flex items-center justify-center">
                <i data-lucide="banknote" class="w-6 h-6 text-blue-600 dark:text-blue-400"></i>
            </div>
        </div>
        <p class="text-xs text-gray-500 dark:text-gray-400 mt-2"><?php echo $loans['total']; ?> loan applications</p>
    </div>
    
    <div class="bg-white dark:bg-gray-800 rounded-2xl p-6 card-hover border border-gray-100 dark:border-gray-700">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-sm text-gray-500 dark:text-gray-400">Active Loans</p>
                <p class="text-2xl font-bold text-purple-600 dark:text-purple-400"><?php echo $loans['active']; ?></p>
            </div>
            <div class="w-12 h-12 bg-purple-100 dark:bg-purple-900/30 rounded-xl flex items-center justify-center">
                <i data-lucide="check-circle" class="w-6 h-6 text-purple-600 dark:text-purple-400"></i>
            </div>
        </div>
        <a href="loans.php" class="text-sm text-purple-600 hover:text-purple-700 mt-2 inline-block">View details →</a>
    </div>
    
    <div class="bg-white dark:bg-gray-800 rounded-2xl p-6 card-hover border border-gray-100 dark:border-gray-700">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-sm text-gray-500 dark:text-gray-400">Pending</p>
                <p class="text-2xl font-bold text-yellow-600 dark:text-yellow-400"><?php echo $loans['pending']; ?></p>
            </div>
            <div class="w-12 h-12 bg-yellow-100 dark:bg-yellow-900/30 rounded-xl flex items-center justify-center">
                <i data-lucide="clock" class="w-6 h-6 text-yellow-600 dark:text-yellow-400"></i>
            </div>
        </div>
        <p class="text-xs text-gray-500 dark:text-gray-400 mt-2">Awaiting approval</p>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <!-- Savings Chart -->
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700 p-6">
        <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">My Savings Trend</h3>
        <?php if (!empty($chartData)): ?>
        <div class="h-48 flex items-end justify-between gap-3">
            <?php foreach ($chartData as $i => $value): ?>
            <div class="flex-1 flex flex-col items-center gap-2 group">
                <?php 
                $max = max($chartData) ?: 1;
                $height = ($value / $max) * 100;
                ?>
                <div class="w-full bg-gradient-to-t from-green-500 to-green-400 rounded-t-lg transition-all group-hover:from-green-600 group-hover:to-green-500 relative" style="height: <?php echo max($height, 20); ?>px;">
                    <div class="absolute -top-8 left-1/2 -translate-x-1/2 bg-gray-800 text-white text-xs px-2 py-1 rounded opacity-0 group-hover:opacity-100 transition-opacity whitespace-nowrap">
                        ₹<?php echo number_format($value, 0); ?>
                    </div>
                </div>
                <span class="text-xs text-gray-500 dark:text-gray-400"><?php echo $chartLabels[$i]; ?></span>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="h-48 flex items-center justify-center text-gray-400">
            No savings data available
        </div>
        <?php endif; ?>
    </div>
    
    <!-- Quick Actions -->
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700 p-6">
        <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">Quick Actions</h3>
        <div class="space-y-3">
            <a href="member_profile.php" class="flex items-center gap-3 p-4 rounded-xl bg-blue-50 dark:bg-blue-900/20 hover:bg-blue-100 dark:hover:bg-blue-900/30 transition-colors">
                <div class="w-10 h-10 rounded-lg bg-blue-500 flex items-center justify-center">
                    <i data-lucide="user" class="w-5 h-5 text-white"></i>
                </div>
                <div>
                    <p class="font-medium text-gray-800 dark:text-white">View Profile</p>
                    <p class="text-sm text-gray-500 dark:text-gray-400">See your details & QR code</p>
                </div>
            </a>
            
            <a href="apply_loan.php" class="flex items-center gap-3 p-4 rounded-xl bg-green-50 dark:bg-green-900/20 hover:bg-green-100 dark:hover:bg-green-900/30 transition-colors">
                <div class="w-10 h-10 rounded-lg bg-green-500 flex items-center justify-center">
                    <i data-lucide="plus-circle" class="w-5 h-5 text-white"></i>
                </div>
                <div>
                    <p class="font-medium text-gray-800 dark:text-white">Apply for Loan</p>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Submit loan application</p>
                </div>
            </a>
            
            <a href="pay_loan.php" class="flex items-center gap-3 p-4 rounded-xl bg-purple-50 dark:bg-purple-900/20 hover:bg-purple-100 dark:hover:bg-purple-900/30 transition-colors">
                <div class="w-10 h-10 rounded-lg bg-purple-500 flex items-center justify-center">
                    <i data-lucide="credit-card" class="w-5 h-5 text-white"></i>
                </div>
                <div>
                    <p class="font-medium text-gray-800 dark:text-white">Pay Loan EMI</p>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Make your installment payments</p>
                </div>
            </a>
        </div>
    </div>
</div>

<!-- Recent Activity -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mt-6">
    <!-- Recent Savings -->
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700 overflow-hidden">
        <div class="p-6 border-b border-gray-200 dark:border-gray-700">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white">Recent Savings</h3>
        </div>
        <div class="divide-y divide-gray-200 dark:divide-gray-700">
            <?php foreach ($recentSavings as $saving): ?>
            <div class="p-4 flex items-center justify-between hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-lg bg-green-100 dark:bg-green-900/30 flex items-center justify-center">
                        <i data-lucide="wallet" class="w-5 h-5 text-green-600 dark:text-green-400"></i>
                    </div>
                    <div>
                        <p class="font-medium text-gray-800 dark:text-white"><?php echo date('F Y', mktime(0, 0, 0, $saving['month'], 1, $saving['year'])); ?></p>
                        <p class="text-sm text-gray-500 dark:text-gray-400"><?php echo date('M d, Y', strtotime($saving['payment_date'])); ?></p>
                    </div>
                </div>
                <span class="font-semibold text-green-600 dark:text-green-400">+₹<?php echo number_format($saving['amount'], 2); ?></span>
            </div>
            <?php endforeach; ?>
            
            <?php if (empty($recentSavings)): ?>
            <div class="p-8 text-center text-gray-500 dark:text-gray-400">
                No savings records yet
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- My Loans -->
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700 overflow-hidden">
        <div class="p-6 border-b border-gray-200 dark:border-gray-700 flex items-center justify-between">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white">My Loans</h3>
            <a href="loans.php" class="text-sm text-blue-600 hover:text-blue-700">View all</a>
        </div>
        <div class="divide-y divide-gray-200 dark:divide-gray-700">
            <?php foreach ($myLoans as $loan): ?>
            <div class="p-4 flex items-center justify-between hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors">
                <div>
                    <p class="font-medium text-gray-800 dark:text-white">₹<?php echo number_format($loan['amount'], 0); ?></p>
                    <p class="text-sm text-gray-500 dark:text-gray-400"><?php echo $loan['interest_rate']; ?>% • <?php echo $loan['duration_months']; ?> months</p>
                </div>
                <div class="text-right">
                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium <?php echo getStatusColor($loan['status']); ?>">
                        <?php echo ucfirst($loan['status']); ?>
                    </span>
                    <?php if ($loan['status'] === 'approved' && $loan['emi_amount']): ?>
                    <p class="text-xs text-green-600 dark:text-green-400 mt-1">EMI: ₹<?php echo number_format($loan['emi_amount'], 2); ?></p>
                    <a href="pay_loan.php" class="text-xs text-blue-600 hover:text-blue-700 mt-1 inline-block">Pay EMI →</a>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
            
            <?php if (empty($myLoans)): ?>
            <div class="p-8 text-center text-gray-500 dark:text-gray-400">
                No loan records yet
                <a href="apply_loan.php" class="block mt-2 text-blue-600 hover:text-blue-700">Apply for a loan</a>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
