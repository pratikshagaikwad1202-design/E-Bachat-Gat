<?php
$page_title = 'Loan Payment';
require_once 'includes/auth_check.php';
require_once 'includes/db.php';

// Admin only page
if ($_SESSION['role'] !== 'admin') {
    $_SESSION['error_message'] = 'Access denied. Admin only.';
    header('Location: dashboard.php');
    exit;
}

// Get loan ID
$loan_id = $_GET['loan_id'] ?? 0;

if (!$loan_id) {
    $_SESSION['error_message'] = 'Loan ID is required';
    header('Location: loans.php');
    exit;
}

// Get loan details
$loanStmt = $pdo->prepare("SELECT l.*, m.name as member_name, m.mobile FROM loans l JOIN members m ON l.member_id = m.id WHERE l.id = ?");
$loanStmt->execute([$loan_id]);
$loan = $loanStmt->fetch();

if (!$loan) {
    $_SESSION['error_message'] = 'Loan not found';
    header('Location: loans.php');
    exit;
}

// Only approved loans can receive payments
if ($loan['status'] !== 'approved') {
    $_SESSION['error_message'] = 'Payments can only be made for approved loans';
    header('Location: loans.php');
    exit;
}

// Get payment history
$paymentsStmt = $pdo->prepare("SELECT * FROM loan_payments WHERE loan_id = ? ORDER BY payment_date DESC");
$paymentsStmt->execute([$loan_id]);
$payments = $paymentsStmt->fetchAll();

// Calculate totals
$total_paid = array_sum(array_column($payments, 'amount'));
$remaining = $loan['total_repayable'] - $total_paid;

$today = date('Y-m-d');
?>
<?php require_once 'includes/header.php'; ?>
<?php require_once 'includes/sidebar.php'; ?>

<div class="max-w-4xl mx-auto">
    <!-- Header -->
    <div class="flex items-center gap-4 mb-6">
        <a href="loans.php" class="p-2 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 text-gray-600 dark:text-gray-400 transition-colors">
            <i data-lucide="arrow-left" class="w-5 h-5"></i>
        </a>
        <h2 class="text-2xl font-bold text-gray-800 dark:text-white">Loan Payment</h2>
    </div>
    
    <!-- Loan Summary Card -->
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700 p-6 mb-6">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div>
                <p class="text-sm text-gray-500 dark:text-gray-400">Member</p>
                <p class="font-semibold text-gray-800 dark:text-white"><?php echo htmlspecialchars($loan['member_name']); ?></p>
                <p class="text-sm text-gray-500 dark:text-gray-400"><?php echo $loan['mobile']; ?></p>
            </div>
            <div>
                <p class="text-sm text-gray-500 dark:text-gray-400">Loan Amount</p>
                <p class="font-semibold text-gray-800 dark:text-white">₹<?php echo number_format($loan['amount'], 0); ?></p>
                <p class="text-sm text-gray-500 dark:text-gray-400"><?php echo $loan['interest_rate']; ?>% • <?php echo $loan['duration_months']; ?> months</p>
            </div>
            <div>
                <p class="text-sm text-gray-500 dark:text-gray-400">Total Repayable</p>
                <p class="font-semibold text-gray-800 dark:text-white">₹<?php echo number_format($loan['total_repayable'], 2); ?></p>
                <p class="text-sm text-gray-500 dark:text-gray-400">EMI: ₹<?php echo number_format($loan['emi_amount'], 2); ?></p>
            </div>
            <div>
                <p class="text-sm text-gray-500 dark:text-gray-400">Remaining</p>
                <p class="font-semibold <?php echo $remaining > 0 ? 'text-green-600 dark:text-green-400' : 'text-blue-600 dark:text-blue-400'; ?>">
                    ₹<?php echo number_format($remaining, 2); ?>
                </p>
                <p class="text-sm text-gray-500 dark:text-gray-400">
                    Paid: ₹<?php echo number_format($total_paid, 2); ?>
                </p>
            </div>
        </div>
        
        <!-- Progress Bar -->
        <div class="mt-6">
            <div class="flex justify-between text-sm mb-2">
                <span class="text-gray-500 dark:text-gray-400">Payment Progress</span>
                <span class="font-medium text-gray-800 dark:text-white">
                    <?php 
                    $progress = $loan['total_repayable'] > 0 ? ($total_paid / $loan['total_repayable']) * 100 : 0;
                    echo round($progress, 1); 
                    ?>%
                </span>
            </div>
            <div class="w-full h-3 bg-gray-200 dark:bg-gray-700 rounded-full overflow-hidden">
                <div class="h-full bg-gradient-to-r from-blue-500 to-green-500 rounded-full transition-all" style="width: <?php echo min($progress, 100); ?>%"></div>
            </div>
        </div>
    </div>
    
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Payment Form -->
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700 p-6">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4 flex items-center gap-2">
                <i data-lucide="plus-circle" class="w-5 h-5 text-green-500"></i>
                Record Payment
            </h3>
            
            <form action="backend/loan_payment.php" method="POST" class="space-y-4">
                <input type="hidden" name="loan_id" value="<?php echo $loan_id; ?>">
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Payment Amount (₹) <span class="text-red-500">*</span>
                    </label>
                    <input 
                        type="number" 
                        name="amount" 
                        required
                        min="1"
                        max="<?php echo $remaining; ?>"
                        step="0.01"
                        value="<?php echo $loan['emi_amount']; ?>"
                        class="w-full px-4 py-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 focus:ring-2 focus:ring-blue-500 outline-none"
                        placeholder="Enter payment amount"
                    >
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Maximum: ₹<?php echo number_format($remaining, 2); ?></p>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Payment Date <span class="text-red-500">*</span>
                    </label>
                    <input 
                        type="date" 
                        name="payment_date" 
                        required
                        value="<?php echo $today; ?>"
                        class="w-full px-4 py-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 focus:ring-2 focus:ring-blue-500 outline-none"
                    >
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Payment Type
                    </label>
                    <select 
                        name="payment_type"
                        class="w-full px-4 py-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 focus:ring-2 focus:ring-blue-500 outline-none"
                    >
                        <option value="emi">EMI Payment</option>
                        <option value="lump">Lump Sum Payment</option>
                    </select>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Notes (Optional)
                    </label>
                    <textarea 
                        name="notes" 
                        rows="2"
                        class="w-full px-4 py-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 focus:ring-2 focus:ring-blue-500 outline-none resize-none"
                        placeholder="Any additional notes..."
                    ></textarea>
                </div>
                
                <button 
                    type="submit" 
                    class="w-full py-3 px-4 bg-gradient-to-r from-blue-500 to-green-500 text-white font-semibold rounded-xl hover:shadow-lg transition-all flex items-center justify-center gap-2"
                    <?php echo $remaining <= 0 ? 'disabled' : ''; ?>
                >
                    <i data-lucide="save" class="w-5 h-5"></i>
                    Record Payment
                </button>
                
                <?php if ($remaining <= 0): ?>
                <p class="text-sm text-center text-green-600 dark:text-green-400">This loan has been fully paid!</p>
                <?php endif; ?>
            </form>
        </div>
        
        <!-- Payment History -->
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700 overflow-hidden">
            <div class="p-6 border-b border-gray-200 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white">Payment History</h3>
            </div>
            <div class="divide-y divide-gray-200 dark:divide-gray-700 max-h-[400px] overflow-y-auto">
                <?php foreach ($payments as $payment): ?>
                <div class="p-4 flex items-center justify-between hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-lg bg-green-100 dark:bg-green-900/30 flex items-center justify-center">
                            <i data-lucide="check" class="w-5 h-5 text-green-600 dark:text-green-400"></i>
                        </div>
                        <div>
                            <p class="font-medium text-gray-800 dark:text-white">₹<?php echo number_format($payment['amount'], 2); ?></p>
                            <p class="text-sm text-gray-500 dark:text-gray-400">
                                <?php echo date('M d, Y', strtotime($payment['payment_date'])); ?> • 
                                <?php echo ucfirst($payment['payment_type']); ?>
                            </p>
                            <?php if ($payment['notes']): ?>
                            <p class="text-xs text-gray-400 dark:text-gray-500"><?php echo htmlspecialchars($payment['notes']); ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
                
                <?php if (empty($payments)): ?>
                <div class="p-8 text-center text-gray-500 dark:text-gray-400">
                    No payments recorded yet
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
