<?php
$page_title = 'My Payment History';
require_once 'includes/auth_check.php';
require_once 'includes/db.php';

// Member only page
if ($_SESSION['role'] !== 'member') {
    header('Location: dashboard.php');
    exit;
}

$member_id = $_SESSION['member_id'];

// Get savings history
$savingsStmt = $pdo->prepare("SELECT * FROM savings WHERE member_id = ? ORDER BY year DESC, month DESC, created_at DESC");
$savingsStmt->execute([$member_id]);
$savings = $savingsStmt->fetchAll();

// Get loan payments with loan details
$loanPaymentsStmt = $pdo->prepare("SELECT lp.*, l.amount as loan_amount, l.purpose 
    FROM loan_payments lp 
    JOIN loans l ON lp.loan_id = l.id 
    WHERE l.member_id = ? 
    ORDER BY lp.payment_date DESC");
$loanPaymentsStmt->execute([$member_id]);
$loanPayments = $loanPaymentsStmt->fetchAll();

// Calculate totals
$totalSavings = array_sum(array_column($savings, 'amount'));
$totalLoanPaid = array_sum(array_column($loanPayments, 'amount'));

$error_message = $_SESSION['error_message'] ?? '';
$success_message = $_SESSION['success_message'] ?? '';
unset($_SESSION['error_message']);
unset($_SESSION['success_message']);
?>
<?php require_once 'includes/header.php'; ?>
<?php require_once 'includes/sidebar.php'; ?>

<div class="max-w-4xl mx-auto">
    <!-- Header -->
    <div class="mb-6">
        <h2 class="text-2xl font-bold text-gray-800 dark:text-white">My Payment History</h2>
        <p class="text-gray-500 dark:text-gray-400">Track all your savings and loan payments</p>
    </div>
    
    <!-- Stats Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
        <div class="bg-white dark:bg-gray-800 rounded-2xl p-5 border border-gray-100 dark:border-gray-700">
            <div class="flex items-center gap-3">
                <div class="w-12 h-12 bg-green-100 dark:bg-green-900/30 rounded-xl flex items-center justify-center">
                    <i data-lucide="wallet" class="w-6 h-6 text-green-600 dark:text-green-400"></i>
                </div>
                <div>
                    <p class="text-2xl font-bold text-gray-800 dark:text-white">₹<?php echo number_format($totalSavings, 0); ?></p>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Total Savings</p>
                </div>
            </div>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-2xl p-5 border border-gray-100 dark:border-gray-700">
            <div class="flex items-center gap-3">
                <div class="w-12 h-12 bg-blue-100 dark:bg-blue-900/30 rounded-xl flex items-center justify-center">
                    <i data-lucide="banknote" class="w-6 h-6 text-blue-600 dark:text-blue-400"></i>
                </div>
                <div>
                    <p class="text-2xl font-bold text-gray-800 dark:text-white">₹<?php echo number_format($totalLoanPaid, 0); ?></p>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Loan Repaid</p>
                </div>
            </div>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-2xl p-5 border border-gray-100 dark:border-gray-700">
            <div class="flex items-center gap-3">
                <div class="w-12 h-12 bg-purple-100 dark:bg-purple-900/30 rounded-xl flex items-center justify-center">
                    <i data-lucide="calendar" class="w-6 h-6 text-purple-600 dark:text-purple-400"></i>
                </div>
                <div>
                    <p class="text-2xl font-bold text-gray-800 dark:text-white"><?php echo count($savings); ?></p>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Savings Entries</p>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Savings History -->
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700 overflow-hidden mb-6">
        <div class="p-6 border-b border-gray-200 dark:border-gray-700">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white flex items-center gap-2">
                <i data-lucide="trending-up" class="w-5 h-5 text-green-500"></i>
                Savings History
            </h3>
        </div>
        <div class="divide-y divide-gray-200 dark:divide-gray-700 max-h-[300px] overflow-y-auto">
            <?php foreach ($savings as $saving): ?>
            <div class="p-4 flex items-center justify-between hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-lg bg-green-100 dark:bg-green-900/30 flex items-center justify-center">
                        <i data-lucide="plus" class="w-5 h-5 text-green-600 dark:text-green-400"></i>
                    </div>
                    <div>
                        <p class="font-medium text-gray-800 dark:text-white">
                            <?php echo date('F Y', mktime(0, 0, 0, $saving['month'], 1, $saving['year'])); ?>
                        </p>
                        <p class="text-sm text-gray-500 dark:text-gray-400">
                            <?php echo date('M d, Y', strtotime($saving['payment_date'])); ?>
                        </p>
                        <?php if ($saving['notes']): ?>
                        <p class="text-xs text-gray-400 dark:text-gray-500"><?php echo htmlspecialchars($saving['notes']); ?></p>
                        <?php endif; ?>
                    </div>
                </div>
                <span class="font-semibold text-green-600 dark:text-green-400">+₹<?php echo number_format($saving['amount'], 2); ?></span>
            </div>
            <?php endforeach; ?>
            
            <?php if (empty($savings)): ?>
            <div class="p-8 text-center text-gray-500 dark:text-gray-400">
                No savings entries yet
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Loan Payment History -->
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700 overflow-hidden">
        <div class="p-6 border-b border-gray-200 dark:border-gray-700">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white flex items-center gap-2">
                <i data-lucide="credit-card" class="w-5 h-5 text-blue-500"></i>
                Loan Payment History
            </h3>
        </div>
        <div class="divide-y divide-gray-200 dark:divide-gray-700 max-h-[300px] overflow-y-auto">
            <?php foreach ($loanPayments as $payment): ?>
            <div class="p-4 flex items-center justify-between hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-lg bg-blue-100 dark:bg-blue-900/30 flex items-center justify-center">
                        <i data-lucide="minus" class="w-5 h-5 text-blue-600 dark:text-blue-400"></i>
                    </div>
                    <div>
                        <p class="font-medium text-gray-800 dark:text-white">EMI Payment</p>
                        <p class="text-sm text-gray-500 dark:text-gray-400">
                            <?php echo date('M d, Y', strtotime($payment['payment_date'])); ?> • 
                            <span class="px-2 py-0.5 bg-blue-100 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400 rounded text-xs">
                                <?php echo ucfirst(str_replace('_', ' ', $payment['payment_method'] ?? 'cash')); ?>
                            </span>
                        </p>
                        <p class="text-xs text-gray-400 dark:text-gray-500">Loan: <?php echo htmlspecialchars($payment['purpose']); ?></p>
                        <?php if ($payment['transaction_id']): ?>
                        <p class="text-xs text-gray-400 dark:text-gray-500">ID: <?php echo htmlspecialchars($payment['transaction_id']); ?></p>
                        <?php endif; ?>
                    </div>
                </div>
                <span class="font-semibold text-blue-600 dark:text-blue-400">-₹<?php echo number_format($payment['amount'], 2); ?></span>
            </div>
            <?php endforeach; ?>
            
            <?php if (empty($loanPayments)): ?>
            <div class="p-8 text-center text-gray-500 dark:text-gray-400">
                No loan payments yet
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
