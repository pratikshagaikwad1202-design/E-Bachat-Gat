<?php
$page_title = 'Loans';
require_once 'includes/auth_check.php';
require_once 'includes/db.php';

// Get filter parameters
$filter_status = $_GET['status'] ?? '';

// Build query based on role
if ($_SESSION['role'] === 'admin') {
    $query = "SELECT l.*, m.name as member_name, m.mobile FROM loans l JOIN members m ON l.member_id = m.id WHERE 1=1";
    $params = [];
} else {
    $query = "SELECT l.*, m.name as member_name, m.mobile FROM loans l JOIN members m ON l.member_id = m.id WHERE l.member_id = ?";
    $params = [$_SESSION['member_id']];
}

if ($filter_status) {
    $query .= " AND l.status = ?";
    $params[] = $filter_status;
}

$query .= " ORDER BY l.applied_date DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$loans = $stmt->fetchAll();

// Calculate statistics
$total_loans = count($loans);
$pending_loans = count(array_filter($loans, fn($l) => $l['status'] === 'pending'));
$approved_loans = count(array_filter($loans, fn($l) => $l['status'] === 'approved'));
$total_amount = array_sum(array_column($loans, 'amount'));

// Get status badge colors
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

<!-- Stats Cards -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <div class="bg-white dark:bg-gray-800 rounded-2xl p-6 card-hover border border-gray-100 dark:border-gray-700">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-sm text-gray-500 dark:text-gray-400">Total Loans</p>
                <p class="text-2xl font-bold text-gray-800 dark:text-white"><?php echo $total_loans; ?></p>
            </div>
            <div class="w-12 h-12 bg-blue-100 dark:bg-blue-900/30 rounded-xl flex items-center justify-center">
                <i data-lucide="banknote" class="w-6 h-6 text-blue-600 dark:text-blue-400"></i>
            </div>
        </div>
    </div>
    
    <div class="bg-white dark:bg-gray-800 rounded-2xl p-6 card-hover border border-gray-100 dark:border-gray-700">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-sm text-gray-500 dark:text-gray-400">Total Amount</p>
                <p class="text-2xl font-bold text-blue-600 dark:text-blue-400">₹<?php echo number_format($total_amount, 0); ?></p>
            </div>
            <div class="w-12 h-12 bg-green-100 dark:bg-green-900/30 rounded-xl flex items-center justify-center">
                <i data-lucide="wallet" class="w-6 h-6 text-green-600 dark:text-green-400"></i>
            </div>
        </div>
    </div>
    
    <div class="bg-white dark:bg-gray-800 rounded-2xl p-6 card-hover border border-gray-100 dark:border-gray-700">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-sm text-gray-500 dark:text-gray-400">Pending</p>
                <p class="text-2xl font-bold text-yellow-600 dark:text-yellow-400"><?php echo $pending_loans; ?></p>
            </div>
            <div class="w-12 h-12 bg-yellow-100 dark:bg-yellow-900/30 rounded-xl flex items-center justify-center">
                <i data-lucide="clock" class="w-6 h-6 text-yellow-600 dark:text-yellow-400"></i>
            </div>
        </div>
    </div>
    
    <div class="bg-white dark:bg-gray-800 rounded-2xl p-6 card-hover border border-gray-100 dark:border-gray-700">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-sm text-gray-500 dark:text-gray-400">Approved</p>
                <p class="text-2xl font-bold text-green-600 dark:text-green-400"><?php echo $approved_loans; ?></p>
            </div>
            <div class="w-12 h-12 bg-green-100 dark:bg-green-900/30 rounded-xl flex items-center justify-center">
                <i data-lucide="check-circle" class="w-6 h-6 text-green-600 dark:text-green-400"></i>
            </div>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700 p-6 mb-6">
    <form method="GET" class="flex flex-wrap gap-4 items-end">
        <div>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Status</label>
            <select name="status" class="px-4 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 focus:ring-2 focus:ring-blue-500 outline-none">
                <option value="">All Status</option>
                <option value="pending" <?php echo $filter_status === 'pending' ? 'selected' : ''; ?>>Pending</option>
                <option value="approved" <?php echo $filter_status === 'approved' ? 'selected' : ''; ?>>Approved</option>
                <option value="rejected" <?php echo $filter_status === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                <option value="completed" <?php echo $filter_status === 'completed' ? 'selected' : ''; ?>>Completed</option>
            </select>
        </div>
        
        <div class="flex gap-2">
            <button type="submit" class="px-4 py-2.5 bg-blue-500 text-white rounded-xl hover:bg-blue-600 transition-colors font-medium">
                Filter
            </button>
            <a href="loans.php" class="px-4 py-2.5 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 rounded-xl hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                Clear
            </a>
        </div>
    </form>
</div>

<!-- Loans Table -->
<div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700 overflow-hidden">
    <div class="p-6 border-b border-gray-200 dark:border-gray-700 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <h3 class="text-lg font-semibold text-gray-800 dark:text-white">Loan Records</h3>
        <a href="apply_loan.php" class="flex items-center gap-2 px-4 py-2 bg-gradient-to-r from-blue-500 to-green-500 text-white rounded-lg hover:shadow-lg transition-all text-sm font-medium">
            <i data-lucide="plus" class="w-4 h-4"></i>
            Apply Loan
        </a>
    </div>
    
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50 dark:bg-gray-900/50">
                <tr>
                    <?php if ($_SESSION['role'] === 'admin'): ?>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Member</th>
                    <?php endif; ?>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Loan Details</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Applied</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Status</th>
                    <th class="px-6 py-4 text-right text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                <?php foreach ($loans as $loan): ?>
                <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors">
                    <?php if ($_SESSION['role'] === 'admin'): ?>
                    <td class="px-6 py-4">
                        <p class="font-medium text-gray-800 dark:text-white"><?php echo htmlspecialchars($loan['member_name']); ?></p>
                        <p class="text-sm text-gray-500 dark:text-gray-400"><?php echo $loan['mobile']; ?></p>
                    </td>
                    <?php endif; ?>
                    
                    <td class="px-6 py-4">
                        <p class="font-semibold text-gray-800 dark:text-white">₹<?php echo number_format($loan['amount'], 0); ?></p>
                        <p class="text-sm text-gray-500 dark:text-gray-400">
                            <?php echo $loan['interest_rate']; ?>% for <?php echo $loan['duration_months']; ?> months
                        </p>
                        <?php if ($loan['status'] === 'approved' && $loan['emi_amount']): ?>
                        <p class="text-sm text-green-600 dark:text-green-400 mt-1">
                            EMI: ₹<?php echo number_format($loan['emi_amount'], 2); ?>/month
                        </p>
                        <?php endif; ?>
                    </td>
                    
                    <td class="px-6 py-4">
                        <span class="text-sm text-gray-600 dark:text-gray-300">
                            <?php echo date('M d, Y', strtotime($loan['applied_date'])); ?>
                        </span>
                    </td>
                    
                    <td class="px-6 py-4">
                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium <?php echo getStatusColor($loan['status']); ?>">
                            <?php echo ucfirst($loan['status']); ?>
                        </span>
                        <?php if ($loan['status'] === 'approved' && $loan['approved_date']): ?>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                            Approved: <?php echo date('M d, Y', strtotime($loan['approved_date'])); ?>
                        </p>
                        <?php endif; ?>
                    </td>
                    
                    <td class="px-6 py-4 text-right">
                        <div class="flex items-center justify-end gap-2">
                            <button onclick="viewLoanDetails(<?php echo htmlspecialchars(json_encode($loan)); ?>)" class="p-2 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 text-gray-600 dark:text-gray-400 transition-colors" title="View">
                                <i data-lucide="eye" class="w-4 h-4"></i>
                            </button>
                            
                            <?php if ($_SESSION['role'] === 'admin' && $loan['status'] === 'approved'): ?>
                            <a href="loan_payment.php?loan_id=<?php echo $loan['id']; ?>" class="p-2 rounded-lg hover:bg-green-50 dark:hover:bg-green-900/30 text-green-600 dark:text-green-400 transition-colors" title="Add Payment">
                                <i data-lucide="plus-circle" class="w-4 h-4"></i>
                            </a>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                
                <?php if (empty($loans)): ?>
                <tr>
                    <td colspan="<?php echo $_SESSION['role'] === 'admin' ? 5 : 4; ?>" class="px-6 py-12 text-center">
                        <div class="flex flex-col items-center gap-3">
                            <div class="w-16 h-16 bg-gray-100 dark:bg-gray-800 rounded-full flex items-center justify-center">
                                <i data-lucide="banknote" class="w-8 h-8 text-gray-400"></i>
                            </div>
                            <p class="text-gray-500 dark:text-gray-400">No loan records found</p>
                            <a href="apply_loan.php" class="text-blue-600 hover:text-blue-700 font-medium">Apply for a loan</a>
                        </div>
                    </td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Loan Details Modal -->
<div id="loanModal" class="fixed inset-0 bg-black/50 z-50 hidden items-center justify-center p-4">
    <div class="bg-white dark:bg-gray-800 rounded-2xl max-w-lg w-full shadow-2xl max-h-[90vh] overflow-y-auto">
        <div class="p-6 border-b border-gray-200 dark:border-gray-700 flex items-center justify-between">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white">Loan Details</h3>
            <button onclick="closeLoanModal()" class="p-2 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors">
                <i data-lucide="x" class="w-5 h-5 text-gray-600 dark:text-gray-400"></i>
            </button>
        </div>
        <div class="p-6 space-y-4" id="loanModalContent">
            <!-- Content populated by JS -->
        </div>
    </div>
</div>

<script>
function viewLoanDetails(loan) {
    const modal = document.getElementById('loanModal');
    const content = document.getElementById('loanModalContent');
    
    const statusColors = {
        'approved': 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400',
        'pending': 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/30 dark:text-yellow-400',
        'rejected': 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-400',
        'completed': 'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-400'
    };
    
    content.innerHTML = `
        <div class="grid grid-cols-2 gap-4">
            <div class="p-4 bg-gray-50 dark:bg-gray-900/50 rounded-xl">
                <p class="text-sm text-gray-500 dark:text-gray-400">Loan Amount</p>
                <p class="text-xl font-bold text-gray-800 dark:text-white">₹${parseFloat(loan.amount).toLocaleString()}</p>
            </div>
            <div class="p-4 bg-gray-50 dark:bg-gray-900/50 rounded-xl">
                <p class="text-sm text-gray-500 dark:text-gray-400">Interest Rate</p>
                <p class="text-xl font-bold text-gray-800 dark:text-white">${loan.interest_rate}%</p>
            </div>
        </div>
        
        <div class="grid grid-cols-2 gap-4">
            <div class="p-4 bg-gray-50 dark:bg-gray-900/50 rounded-xl">
                <p class="text-sm text-gray-500 dark:text-gray-400">Duration</p>
                <p class="text-lg font-semibold text-gray-800 dark:text-white">${loan.duration_months} Months</p>
            </div>
            <div class="p-4 bg-gray-50 dark:bg-gray-900/50 rounded-xl">
                <p class="text-sm text-gray-500 dark:text-gray-400">Status</p>
                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium ${statusColors[loan.status] || 'bg-gray-100 text-gray-800'}">
                    ${loan.status.charAt(0).toUpperCase() + loan.status.slice(1)}
                </span>
            </div>
        </div>
        
        ${loan.status === 'approved' ? `
        <div class="grid grid-cols-2 gap-4">
            <div class="p-4 bg-green-50 dark:bg-green-900/20 rounded-xl">
                <p class="text-sm text-gray-500 dark:text-gray-400">Monthly EMI</p>
                <p class="text-lg font-semibold text-green-600 dark:text-green-400">₹${parseFloat(loan.emi_amount || 0).toLocaleString(undefined, {minimumFractionDigits: 2})}</p>
            </div>
            <div class="p-4 bg-blue-50 dark:bg-blue-900/20 rounded-xl">
                <p class="text-sm text-gray-500 dark:text-gray-400">Total Repayable</p>
                <p class="text-lg font-semibold text-blue-600 dark:text-blue-400">₹${parseFloat(loan.total_repayable || 0).toLocaleString(undefined, {minimumFractionDigits: 2})}</p>
            </div>
        </div>
        ` : ''}
        
        <div class="p-4 bg-gray-50 dark:bg-gray-900/50 rounded-xl">
            <p class="text-sm text-gray-500 dark:text-gray-400 mb-2">Purpose</p>
            <p class="text-gray-800 dark:text-white">${loan.purpose || 'No purpose specified'}</p>
        </div>
        
        <div class="flex gap-4 text-sm text-gray-500 dark:text-gray-400">
            <div>
                <span class="font-medium">Applied:</span> ${new Date(loan.applied_date).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' })}
            </div>
            ${loan.approved_date ? `
            <div>
                <span class="font-medium">Approved:</span> ${new Date(loan.approved_date).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' })}
            </div>
            ` : ''}
        </div>
    `;
    
    modal.classList.remove('hidden');
    modal.classList.add('flex');
    lucide.createIcons();
}

function closeLoanModal() {
    const modal = document.getElementById('loanModal');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}

// Close modal on outside click
document.getElementById('loanModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeLoanModal();
    }
});
</script>

<?php require_once 'includes/footer.php'; ?>
