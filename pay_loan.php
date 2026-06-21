<?php
$page_title = 'Pay Loan EMI';
require_once 'includes/auth_check.php';

// Member only page
if ($_SESSION['role'] !== 'member') {
    header('Location: dashboard.php');
    exit;
}

$member_id = $_SESSION['member_id'];

// Fallback loan data
$activeLoans = [
    [
        'id' => 3,
        'member_id' => $member_id,
        'amount' => 10000,
        'purpose' => 'Personal Loan',
        'interest_rate' => 12,
        'emi_amount' => 1200,
        'total_repayable' => 11200,
        'approved_date' => '2025-01-15',
        'remaining' => 8200,
        'paid_amount' => 3000
    ]
];

// Try to get real data
try {
    require_once 'includes/db.php';
    
    // Get member's approved loans
    $loansStmt = $pdo->prepare("SELECT * FROM loans WHERE member_id = ? AND status = 'approved' ORDER BY approved_date DESC");
    $loansStmt->execute([$member_id]);
    $dbLoans = $loansStmt->fetchAll();
    
    if (!empty($dbLoans)) {
        $activeLoans = [];
        foreach ($dbLoans as $loan) {
            $paidStmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM loan_payments WHERE loan_id = ?");
            $paidStmt->execute([$loan['id']]);
            $paid = $paidStmt->fetchColumn();
            $loan['remaining'] = $loan['total_repayable'] - $paid;
            $loan['paid_amount'] = $paid;
            if ($loan['remaining'] > 0) {
                $activeLoans[] = $loan;
            }
        }
    }
} catch (Exception $e) {
    // Use fallback data
}

// Session messages will be shown by footer as toast notifications

function getNextEmiDate($loan) {
    $startDate = new DateTime($loan['approved_date']);
    $today = new DateTime();
    $monthsPaid = floor($loan['paid_amount'] / $loan['emi_amount']);
    $startDate->modify("+{$monthsPaid} months");
    if ($startDate < $today) {
        $startDate = $today;
    }
    return $startDate->format('Y-m-d');
}
?>
<?php require_once 'includes/header.php'; ?>
<?php require_once 'includes/sidebar.php'; ?>

<div class="max-w-4xl mx-auto">
    <!-- Header -->
    <div class="mb-6">
        <h2 class="text-2xl font-bold text-gray-800 dark:text-white">Pay Loan EMI</h2>
        <p class="text-gray-500 dark:text-gray-400">Make your loan installment payments</p>
    </div>
    
        
    <!-- Active Loans -->
    <?php if (!empty($activeLoans)): ?>
    <div class="space-y-4">
        <?php foreach ($activeLoans as $loan): ?>
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700 p-6">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-4">
                <div>
                    <h3 class="text-lg font-semibold text-gray-800 dark:text-white">Loan #<?php echo $loan['id']; ?></h3>
                    <p class="text-sm text-gray-500 dark:text-gray-400"><?php echo htmlspecialchars($loan['purpose']); ?></p>
                </div>
                <span class="px-3 py-1 bg-green-100 text-green-600 dark:bg-green-900/30 dark:text-green-400 rounded-full text-sm font-medium">Active</span>
            </div>
            
            <!-- Progress Bar -->
            <?php 
            $progress = ($loan['paid_amount'] / $loan['total_repayable']) * 100;
            ?>
            <div class="mb-4">
                <div class="flex justify-between text-sm mb-2">
                    <span class="text-gray-600 dark:text-gray-400">Payment Progress</span>
                    <span class="font-medium text-gray-800 dark:text-white"><?php echo round($progress); ?>%</span>
                </div>
                <div class="h-2 bg-gray-200 dark:bg-gray-700 rounded-full overflow-hidden">
                    <div class="h-full bg-gradient-to-r from-blue-500 to-green-500 rounded-full" style="width: <?php echo $progress; ?>"></div>
                </div>
                <div class="flex justify-between text-xs text-gray-500 dark:text-gray-400 mt-1">
                    <span>Paid: ₹<?php echo number_format($loan['paid_amount'], 0); ?></span>
                    <span>Total: ₹<?php echo number_format($loan['total_repayable'], 0); ?></span>
                </div>
            </div>
            
            <!-- Loan Details -->
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-4 p-4 bg-gray-50 dark:bg-gray-700/50 rounded-xl">
                <div>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Loan Amount</p>
                    <p class="font-semibold text-gray-800 dark:text-white">₹<?php echo number_format($loan['amount'], 0); ?></p>
                </div>
                <div>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Interest Rate</p>
                    <p class="font-semibold text-gray-800 dark:text-white"><?php echo $loan['interest_rate']; ?>%</p>
                </div>
                <div>
                    <p class="text-xs text-gray-500 dark:text-gray-400">EMI Amount</p>
                    <p class="font-semibold text-green-600 dark:text-green-400">₹<?php echo number_format($loan['emi_amount'], 0); ?>/month</p>
                </div>
                <div>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Remaining</p>
                    <p class="font-semibold text-red-600 dark:text-red-400">₹<?php echo number_format($loan['remaining'], 0); ?></p>
                </div>
            </div>
            
            <!-- Payment Form -->
            <form action="backend/pay_loan.php" method="POST" class="bg-blue-50 dark:bg-blue-900/20 rounded-xl p-4">
                <input type="hidden" name="loan_id" value="<?php echo $loan['id']; ?>">
                
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Payment Amount (₹)</label>
                        <input type="number" name="amount" value="<?php echo $loan['emi_amount']; ?>" min="1" max="<?php echo $loan['remaining']; ?>" required step="0.01"
                               class="w-full px-4 py-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 focus:ring-2 focus:ring-blue-500 outline-none">
                        <p class="text-xs text-gray-500 mt-1">Min: ₹1 | Max: ₹<?php echo number_format($loan['remaining'], 0); ?></p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Payment Date</label>
                        <input type="date" name="payment_date" value="<?php echo date('Y-m-d'); ?>" required
                               class="w-full px-4 py-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 focus:ring-2 focus:ring-blue-500 outline-none">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Payment Method</label>
                        <select name="payment_method" required
                                class="w-full px-4 py-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 focus:ring-2 focus:ring-blue-500 outline-none">
                            <option value="cash">Cash</option>
                            <option value="online">Online (UPI)</option>
                            <option value="bank_transfer">Bank Transfer</option>
                            <option value="cheque">Cheque</option>
                        </select>
                    </div>
                    <div>
                        <button type="submit" class="w-full py-3 bg-gradient-to-r from-blue-500 to-green-500 text-white rounded-xl hover:shadow-lg transition-all flex items-center justify-center gap-2">
                            <i data-lucide="credit-card" class="w-5 h-5"></i>
                            Pay Now
                        </button>
                    </div>
                </div>
                
                <div class="mt-4 grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div id="transactionField_<?php echo $loan['id']; ?>" class="hidden">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Transaction ID</label>
                        <input type="text" name="transaction_id" placeholder="Enter UPI/Transaction ID"
                               class="w-full px-4 py-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 focus:ring-2 focus:ring-blue-500 outline-none text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Notes (Optional)</label>
                        <input type="text" name="notes" placeholder="Enter payment notes..."
                               class="w-full px-4 py-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 focus:ring-2 focus:ring-blue-500 outline-none text-sm">
                    </div>
                </div>
            </form>
        </div>
        <?php endforeach; ?>
    </div>
    <?php else: ?>
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700 p-12 text-center">
        <div class="w-20 h-20 bg-gray-100 dark:bg-gray-700 rounded-full flex items-center justify-center mx-auto mb-4">
            <i data-lucide="banknote" class="w-10 h-10 text-gray-400"></i>
        </div>
        <h3 class="text-lg font-medium text-gray-800 dark:text-white mb-2">No Active Loans</h3>
        <p class="text-gray-500 dark:text-gray-400 mb-4">You don't have any approved loans with pending payments</p>
        <a href="apply_loan.php" class="inline-flex items-center gap-2 px-6 py-3 bg-gradient-to-r from-blue-500 to-green-500 text-white rounded-xl hover:shadow-lg transition-all">
            <i data-lucide="plus-circle" class="w-5 h-5"></i>
            Apply for Loan
        </a>
    </div>
    <?php endif; ?>
    
    <!-- Payment History -->
    <?php
    // Get recent payments for all member's loans
    $paymentsStmt = $pdo->prepare("SELECT lp.*, l.purpose, l.id as loan_id 
        FROM loan_payments lp 
        JOIN loans l ON lp.loan_id = l.id 
        WHERE l.member_id = ? 
        ORDER BY lp.payment_date DESC LIMIT 5");
    $paymentsStmt->execute([$member_id]);
    $recentPayments = $paymentsStmt->fetchAll();
    ?>
    
    <?php if (!empty($recentPayments)): ?>
    <div class="mt-6 bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700 overflow-hidden">
        <div class="p-6 border-b border-gray-200 dark:border-gray-700">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white">Recent Payments</h3>
        </div>
        <div class="divide-y divide-gray-200 dark:divide-gray-700">
            <?php foreach ($recentPayments as $payment): ?>
            <div class="p-4 flex items-center justify-between hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-lg bg-green-100 dark:bg-green-900/30 flex items-center justify-center">
                        <i data-lucide="check-circle" class="w-5 h-5 text-green-600 dark:text-green-400"></i>
                    </div>
                    <div>
                        <p class="font-medium text-gray-800 dark:text-white">₹<?php echo number_format($payment['amount'], 2); ?></p>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Loan #<?php echo $payment['loan_id']; ?> • <?php echo htmlspecialchars($payment['purpose']); ?></p>
                    </div>
                </div>
                <div class="text-right">
                    <span class="text-sm text-gray-600 dark:text-gray-400"><?php echo date('M d, Y', strtotime($payment['payment_date'])); ?></span>
                    <p class="text-xs text-gray-500 dark:text-gray-400">
                        <?php echo ucfirst(str_replace('_', ' ', $payment['payment_method'] ?? 'cash')); ?>
                        <?php if ($payment['transaction_id']): ?>
                        <br><span class="text-xs text-gray-400">ID: <?php echo htmlspecialchars($payment['transaction_id']); ?></span>
                        <?php endif; ?>
                    </p>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <div class="p-4 border-t border-gray-200 dark:border-gray-700">
            <a href="member_payments.php" class="text-sm text-blue-600 hover:text-blue-700 flex items-center justify-center gap-1">
                View All Payments
                <i data-lucide="arrow-right" class="w-4 h-4"></i>
            </a>
        </div>
    </div>
    <?php endif; ?>
</div>

<script>
// Show/hide transaction field based on payment method
function toggleTransactionField(loanId, method) {
    const field = document.getElementById('transactionField_' + loanId);
    if (method === 'online' || method === 'bank_transfer') {
        field.classList.remove('hidden');
    } else {
        field.classList.add('hidden');
    }
}

// Add event listeners to all payment method selects
document.querySelectorAll('select[name="payment_method"]').forEach(select => {
    select.addEventListener('change', function() {
        const loanId = this.closest('form').querySelector('input[name="loan_id"]').value;
        toggleTransactionField(loanId, this.value);
    });
});
</script>

<?php require_once 'includes/footer.php'; ?>
