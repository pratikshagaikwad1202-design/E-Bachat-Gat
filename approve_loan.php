<?php
$page_title = 'Approve Loans';
require_once 'includes/auth_check.php';
require_once 'includes/db.php';

// Admin only page
if ($_SESSION['role'] !== 'admin') {
    $_SESSION['error_message'] = 'Access denied. Admin only.';
    header('Location: dashboard.php');
    exit;
}

// Get pending loans
$pendingStmt = $pdo->query("SELECT l.*, m.name as member_name, m.mobile FROM loans l JOIN members m ON l.member_id = m.id WHERE l.status = 'pending' ORDER BY l.applied_date DESC");
$pendingLoans = $pendingStmt->fetchAll();

// Get approved/rejected loans history
$historyStmt = $pdo->query("SELECT l.*, m.name as member_name FROM loans l JOIN members m ON l.member_id = m.id WHERE l.status != 'pending' ORDER BY l.approved_date DESC LIMIT 20");
$historyLoans = $historyStmt->fetchAll();
?>
<?php require_once 'includes/header.php'; ?>
<?php require_once 'includes/sidebar.php'; ?>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <!-- Pending Loans -->
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700 overflow-hidden">
        <div class="p-6 border-b border-gray-200 dark:border-gray-700 flex items-center justify-between">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white flex items-center gap-2">
                <i data-lucide="clock" class="w-5 h-5 text-yellow-500"></i>
                Pending Applications
                <span class="ml-2 px-2 py-1 bg-yellow-100 dark:bg-yellow-900/30 text-yellow-800 dark:text-yellow-400 text-xs rounded-full"><?php echo count($pendingLoans); ?></span>
            </h3>
        </div>
        
        <div class="divide-y divide-gray-200 dark:divide-gray-700 max-h-[600px] overflow-y-auto">
            <?php foreach ($pendingLoans as $loan): ?>
            <div class="p-6 hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors">
                <div class="flex items-start justify-between mb-4">
                    <div>
                        <p class="font-semibold text-gray-800 dark:text-white"><?php echo htmlspecialchars($loan['member_name']); ?></p>
                        <p class="text-sm text-gray-500 dark:text-gray-400"><?php echo $loan['mobile']; ?></p>
                        <p class="text-xs text-gray-400 dark:text-gray-500 mt-1">
                            Applied: <?php echo date('M d, Y', strtotime($loan['applied_date'])); ?>
                        </p>
                    </div>
                    <span class="px-3 py-1 bg-yellow-100 dark:bg-yellow-900/30 text-yellow-800 dark:text-yellow-400 text-sm rounded-full">
                        Pending
                    </span>
                </div>
                
                <div class="grid grid-cols-3 gap-4 mb-4 p-4 bg-gray-50 dark:bg-gray-900/50 rounded-xl">
                    <div>
                        <p class="text-xs text-gray-500 dark:text-gray-400">Amount</p>
                        <p class="font-semibold text-gray-800 dark:text-white">₹<?php echo number_format($loan['amount'], 0); ?></p>
                    </div>
                    <div>
                        <p class="text-xs text-gray-500 dark:text-gray-400">Interest</p>
                        <p class="font-semibold text-gray-800 dark:text-white"><?php echo $loan['interest_rate']; ?>%</p>
                    </div>
                    <div>
                        <p class="text-xs text-gray-500 dark:text-gray-400">Duration</p>
                        <p class="font-semibold text-gray-800 dark:text-white"><?php echo $loan['duration_months']; ?> mo</p>
                    </div>
                </div>
                
                <div class="mb-4">
                    <p class="text-xs text-gray-500 dark:text-gray-400 mb-1">Purpose</p>
                    <p class="text-sm text-gray-700 dark:text-gray-300"><?php echo htmlspecialchars($loan['purpose']); ?></p>
                </div>
                
                <div class="flex gap-3">
                    <button onclick="approveLoan(<?php echo $loan['id']; ?>, <?php echo $loan['amount']; ?>, <?php echo $loan['interest_rate']; ?>, <?php echo $loan['duration_months']; ?>)" class="flex-1 py-2 bg-green-500 text-white rounded-lg hover:bg-green-600 transition-colors font-medium flex items-center justify-center gap-2">
                        <i data-lucide="check" class="w-4 h-4"></i>
                        Approve
                    </button>
                    <button onclick="rejectLoan(<?php echo $loan['id']; ?>)" class="flex-1 py-2 bg-red-500 text-white rounded-lg hover:bg-red-600 transition-colors font-medium flex items-center justify-center gap-2">
                        <i data-lucide="x" class="w-4 h-4"></i>
                        Reject
                    </button>
                </div>
            </div>
            <?php endforeach; ?>
            
            <?php if (empty($pendingLoans)): ?>
            <div class="p-12 text-center">
                <div class="flex flex-col items-center gap-3">
                    <div class="w-16 h-16 bg-green-100 dark:bg-green-900/30 rounded-full flex items-center justify-center">
                        <i data-lucide="check-circle" class="w-8 h-8 text-green-600 dark:text-green-400"></i>
                    </div>
                    <p class="text-gray-500 dark:text-gray-400">No pending loan applications</p>
                    <p class="text-sm text-gray-400 dark:text-gray-500">All caught up!</p>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- History -->
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700 overflow-hidden">
        <div class="p-6 border-b border-gray-200 dark:border-gray-700">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white flex items-center gap-2">
                <i data-lucide="history" class="w-5 h-5 text-blue-500"></i>
                Recent Decisions
            </h3>
        </div>
        
        <div class="divide-y divide-gray-200 dark:divide-gray-700 max-h-[600px] overflow-y-auto">
            <?php foreach ($historyLoans as $loan): ?>
            <div class="p-4 flex items-center justify-between hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-lg <?php echo $loan['status'] === 'approved' ? 'bg-green-100 dark:bg-green-900/30' : 'bg-red-100 dark:bg-red-900/30'; ?> flex items-center justify-center">
                        <i data-lucide="<?php echo $loan['status'] === 'approved' ? 'check' : 'x'; ?>" class="w-5 h-5 <?php echo $loan['status'] === 'approved' ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400'; ?>"></i>
                    </div>
                    <div>
                        <p class="font-medium text-gray-800 dark:text-white"><?php echo htmlspecialchars($loan['member_name']); ?></p>
                        <p class="text-sm text-gray-500 dark:text-gray-400">
                            ₹<?php echo number_format($loan['amount'], 0); ?> • 
                            <?php echo $loan['status'] === 'approved' ? 'Approved' : 'Rejected'; ?> on 
                            <?php echo date('M d', strtotime($loan['approved_date'])); ?>
                        </p>
                    </div>
                </div>
                <span class="px-2.5 py-1 rounded-full text-xs font-medium <?php echo $loan['status'] === 'approved' ? 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400' : 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-400'; ?>">
                    <?php echo ucfirst($loan['status']); ?>
                </span>
            </div>
            <?php endforeach; ?>
            
            <?php if (empty($historyLoans)): ?>
            <div class="p-8 text-center text-gray-500 dark:text-gray-400">
                No history available
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Approve Modal -->
<div id="approveModal" class="fixed inset-0 bg-black/50 z-50 hidden items-center justify-center p-4">
    <div class="bg-white dark:bg-gray-800 rounded-2xl max-w-md w-full shadow-2xl">
        <div class="p-6 border-b border-gray-200 dark:border-gray-700">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white">Approve Loan</h3>
        </div>
        <form action="backend/approve_loan.php" method="POST" class="p-6 space-y-4">
            <input type="hidden" name="loan_id" id="approveLoanId">
            <input type="hidden" name="action" value="approve">
            
            <div class="p-4 bg-green-50 dark:bg-green-900/20 rounded-xl">
                <p class="text-sm text-gray-600 dark:text-gray-400 mb-2">Loan Summary</p>
                <div class="grid grid-cols-2 gap-2 text-sm">
                    <div>
                        <span class="text-gray-500">Amount:</span>
                        <span class="font-medium text-gray-800 dark:text-white" id="summaryAmount"></span>
                    </div>
                    <div>
                        <span class="text-gray-500">Duration:</span>
                        <span class="font-medium text-gray-800 dark:text-white" id="summaryDuration"></span>
                    </div>
                </div>
            </div>
            
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Total Repayable</label>
                    <input type="number" name="total_repayable" id="totalRepayable" step="0.01" required
                        class="w-full px-4 py-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 focus:ring-2 focus:ring-blue-500 outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">EMI Amount</label>
                    <input type="number" name="emi_amount" id="emiAmount" step="0.01" required
                        class="w-full px-4 py-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 focus:ring-2 focus:ring-blue-500 outline-none">
                </div>
            </div>
            
            <div class="flex gap-3 pt-4">
                <button type="button" onclick="closeApproveModal()" class="flex-1 py-2 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">Cancel</button>
                <button type="submit" class="flex-1 py-2 bg-green-500 text-white rounded-lg hover:bg-green-600 transition-colors font-medium">Confirm Approval</button>
            </div>
        </form>
    </div>
</div>

<!-- Reject Modal -->
<div id="rejectModal" class="fixed inset-0 bg-black/50 z-50 hidden items-center justify-center p-4">
    <div class="bg-white dark:bg-gray-800 rounded-2xl max-w-md w-full shadow-2xl">
        <div class="p-6 border-b border-gray-200 dark:border-gray-700">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white">Reject Loan</h3>
        </div>
        <form action="backend/approve_loan.php" method="POST" class="p-6 space-y-4">
            <input type="hidden" name="loan_id" id="rejectLoanId">
            <input type="hidden" name="action" value="reject">
            
            <div class="p-4 bg-red-50 dark:bg-red-900/20 rounded-xl">
                <p class="text-sm text-red-600 dark:text-red-400">
                    Are you sure you want to reject this loan application? This action cannot be undone.
                </p>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Rejection Reason (Optional)</label>
                <textarea name="rejection_reason" rows="2"
                    class="w-full px-4 py-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 focus:ring-2 focus:ring-blue-500 outline-none resize-none"
                    placeholder="Reason for rejection..."></textarea>
            </div>
            
            <div class="flex gap-3 pt-4">
                <button type="button" onclick="closeRejectModal()" class="flex-1 py-2 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">Cancel</button>
                <button type="submit" class="flex-1 py-2 bg-red-500 text-white rounded-lg hover:bg-red-600 transition-colors font-medium">Confirm Rejection</button>
            </div>
        </form>
    </div>
</div>

<script>
function approveLoan(id, amount, interest, months) {
    document.getElementById('approveLoanId').value = id;
    document.getElementById('summaryAmount').textContent = '₹' + amount.toLocaleString();
    document.getElementById('summaryDuration').textContent = months + ' months';
    
    // Calculate default values
    const monthlyRate = interest / 12 / 100;
    const factor = Math.pow(1 + monthlyRate, months);
    const emi = amount * monthlyRate * factor / (factor - 1);
    const totalRepayable = emi * months;
    
    document.getElementById('emiAmount').value = emi.toFixed(2);
    document.getElementById('totalRepayable').value = totalRepayable.toFixed(2);
    
    const modal = document.getElementById('approveModal');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function closeApproveModal() {
    const modal = document.getElementById('approveModal');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}

function rejectLoan(id) {
    document.getElementById('rejectLoanId').value = id;
    
    const modal = document.getElementById('rejectModal');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function closeRejectModal() {
    const modal = document.getElementById('rejectModal');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}

// Close modals on outside click
document.getElementById('approveModal').addEventListener('click', function(e) {
    if (e.target === this) closeApproveModal();
});

document.getElementById('rejectModal').addEventListener('click', function(e) {
    if (e.target === this) closeRejectModal();
});
</script>

<?php require_once 'includes/footer.php'; ?>
