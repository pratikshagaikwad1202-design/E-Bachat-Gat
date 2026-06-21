<?php
$page_title = 'User Details';
require_once 'includes/auth_check.php';
require_once 'includes/db.php';

// Admin only page
if ($_SESSION['role'] !== 'admin') {
    $_SESSION['error_message'] = 'Access denied. Admin only.';
    header('Location: dashboard.php');
    exit;
}

$user_id = $_GET['id'] ?? 0;
if (!$user_id) {
    header('Location: users.php');
    exit;
}

// Get user details with member info
$userStmt = $pdo->prepare("SELECT u.*, m.name as member_name, m.photo_path, m.signature_path FROM users u LEFT JOIN members m ON u.member_id = m.id WHERE u.id = ?");
$userStmt->execute([$user_id]);
$user = $userStmt->fetch();

if (!$user) {
    $_SESSION['error_message'] = 'User not found';
    header('Location: users.php');
    exit;
}

$member_id = $user['member_id'];

// Get financial data if linked to member
$savingsTotal = 0;
$savingsCount = 0;
$loansTotal = 0;
$loansCount = 0;
$activeLoans = 0;
$totalPaid = 0;
$pendingLoans = [];

if ($member_id) {
    // Savings data
    $savingsStmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) as total, COUNT(*) as count FROM savings WHERE member_id = ?");
    $savingsStmt->execute([$member_id]);
    $savingsData = $savingsStmt->fetch();
    $savingsTotal = $savingsData['total'];
    $savingsCount = $savingsData['count'];
    
    // Loans data
    $loansStmt = $pdo->prepare("SELECT * FROM loans WHERE member_id = ? ORDER BY created_at DESC");
    $loansStmt->execute([$member_id]);
    $loans = $loansStmt->fetchAll();
    $loansCount = count($loans);
    
    foreach ($loans as $loan) {
        $loansTotal += $loan['amount'];
        if ($loan['status'] === 'approved') {
            $activeLoans++;
            // Calculate remaining
            $paidStmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM loan_payments WHERE loan_id = ?");
            $paidStmt->execute([$loan['id']]);
            $paid = $paidStmt->fetchColumn();
            $loan['paid'] = $paid;
            $loan['remaining'] = $loan['total_repayable'] - $paid;
            $totalPaid += $paid;
            if ($loan['remaining'] > 0) {
                $pendingLoans[] = $loan;
            }
        }
    }
    
    // Recent savings
    $recentSavingsStmt = $pdo->prepare("SELECT * FROM savings WHERE member_id = ? ORDER BY payment_date DESC LIMIT 5");
    $recentSavingsStmt->execute([$member_id]);
    $recentSavings = $recentSavingsStmt->fetchAll();
    
    // Recent loan payments
    $recentPaymentsStmt = $pdo->prepare("SELECT lp.*, l.purpose FROM loan_payments lp JOIN loans l ON lp.loan_id = l.id WHERE l.member_id = ? ORDER BY lp.payment_date DESC LIMIT 5");
    $recentPaymentsStmt->execute([$member_id]);
    $recentPayments = $recentPaymentsStmt->fetchAll();
}

$error_message = $_SESSION['error_message'] ?? '';
$success_message = $_SESSION['success_message'] ?? '';
unset($_SESSION['error_message']);
unset($_SESSION['success_message']);
?>
<?php require_once 'includes/header.php'; ?>
<?php require_once 'includes/sidebar.php'; ?>

<div class="max-w-6xl mx-auto">
    <!-- Back Button & Header -->
    <div class="flex items-center gap-4 mb-6">
        <a href="users.php" class="p-2 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 text-gray-600 dark:text-gray-400 transition-colors">
            <i data-lucide="arrow-left" class="w-5 h-5"></i>
        </a>
        <div>
            <h2 class="text-2xl font-bold text-gray-800 dark:text-white">User Details</h2>
            <p class="text-gray-500 dark:text-gray-400"><?php echo htmlspecialchars($user['username']); ?> - <?php echo ucfirst($user['role']); ?></p>
        </div>
    </div>
    
    <!-- Messages -->
    <?php if ($error_message): ?>
    <div class="mb-6 p-4 bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 rounded-xl flex items-center gap-3">
        <i data-lucide="alert-circle" class="w-5 h-5 text-red-500 flex-shrink-0"></i>
        <p class="text-sm text-red-700 dark:text-red-400"><?php echo htmlspecialchars($error_message); ?></p>
    </div>
    <?php endif; ?>
    
    <?php if ($success_message): ?>
    <div class="mb-6 p-4 bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 rounded-xl flex items-center gap-3">
        <i data-lucide="check-circle" class="w-5 h-5 text-green-500 flex-shrink-0"></i>
        <p class="text-sm text-green-700 dark:text-green-400"><?php echo htmlspecialchars($success_message); ?></p>
    </div>
    <?php endif; ?>
    
    <!-- User Info Card -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
        <!-- User Info -->
        <div class="lg:col-span-2 bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700 p-6">
            <div class="flex items-start gap-4">
                <div class="w-16 h-16 rounded-full bg-gradient-to-br from-blue-500 to-green-500 flex items-center justify-center text-white text-2xl font-bold">
                    <?php echo strtoupper(substr($user['username'], 0, 1)); ?>
                </div>
                <div class="flex-1">
                    <div class="flex items-center gap-3 mb-2">
                        <h3 class="text-xl font-bold text-gray-800 dark:text-white"><?php echo htmlspecialchars($user['username']); ?></h3>
                        <span class="px-3 py-1 rounded-full text-xs font-medium <?php echo $user['role'] === 'admin' ? 'bg-purple-100 text-purple-600 dark:bg-purple-900/30 dark:text-purple-400' : 'bg-green-100 text-green-600 dark:bg-green-900/30 dark:text-green-400'; ?>">
                            <?php echo ucfirst($user['role']); ?>
                        </span>
                    </div>
                    <p class="text-gray-500 dark:text-gray-400">User ID: <?php echo $user['id']; ?> • Created: <?php echo date('M d, Y', strtotime($user['created_at'])); ?></p>
                    <?php if ($user['member_name']): ?>
                    <p class="text-sm text-gray-600 dark:text-gray-300 mt-2">
                        <i data-lucide="link" class="w-4 h-4 inline"></i> 
                        Linked to Member: <a href="member_profile.php?id=<?php echo $member_id; ?>" class="text-blue-600 hover:underline"><?php echo htmlspecialchars($user['member_name']); ?></a>
                    </p>
                    <?php endif; ?>
                </div>
                <div class="flex gap-2">
                    <?php if ($user['id'] !== $_SESSION['user_id'] && $user['username'] !== 'admin'): ?>
                    <a href="backend/delete_user.php?id=<?php echo $user['id']; ?>" 
                       onclick="return confirm('Delete this user?')"
                       class="px-4 py-2 bg-red-500 text-white rounded-lg hover:bg-red-600 transition-colors flex items-center gap-2">
                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                        Delete User
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Member Photo & Signature -->
        <?php if ($member_id): ?>
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700 p-6">
            <div class="flex flex-col items-center">
                <!-- Photo: 120x150px (Passport size ratio 4:5) -->
                <?php if ($user['photo_path']): ?>
                <div class="relative">
                    <img src="view_image.php?type=photo&id=<?php echo $member_id; ?>" alt="<?php echo htmlspecialchars($user['member_name']); ?>" class="w-[120px] h-[150px] rounded-lg object-cover border-2 border-gray-200 dark:border-gray-600 shadow-lg mb-3">
                    <span class="absolute -bottom-1 -right-1 w-6 h-6 bg-green-500 rounded-full border-2 border-white flex items-center justify-center">
                        <i data-lucide="check" class="w-3 h-3 text-white"></i>
                    </span>
                </div>
                <?php else: ?>
                <div class="w-[120px] h-[150px] rounded-lg bg-gradient-to-br from-blue-500 to-green-500 flex items-center justify-center text-white text-4xl font-bold shadow-lg mb-3">
                    <?php echo strtoupper(substr($user['member_name'], 0, 1)); ?>
                </div>
                <?php endif; ?>
                <h4 class="font-semibold text-gray-800 dark:text-white text-center text-sm"><?php echo htmlspecialchars($user['member_name']); ?></h4>
                <p class="text-xs text-gray-500 dark:text-gray-400 mb-3">Member ID: <?php echo $member_id; ?></p>
                
                <!-- Signature: 200x80px standard bank signature size -->
                <div class="w-full border-t border-gray-200 dark:border-gray-700 pt-3">
                    <p class="text-xs font-medium text-gray-500 dark:text-gray-400 mb-2 text-center">Signature</p>
                    <?php if ($user['signature_path']): ?>
                    <div class="bg-gray-50 dark:bg-gray-900 rounded border border-gray-200 dark:border-gray-700 p-2 flex justify-center">
                        <img src="view_image.php?type=signature&id=<?php echo $member_id; ?>" alt="Signature" class="w-[200px] h-[60px] object-contain">
                    </div>
                    <?php else: ?>
                    <div class="bg-gray-50 dark:bg-gray-900 rounded border border-gray-200 dark:border-gray-700 p-4 flex justify-center items-center" style="height: 60px;">
                        <p class="text-center text-gray-400 dark:text-gray-500 text-xs italic">No signature uploaded</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
    
    <?php if ($member_id): ?>
    <!-- Financial Stats -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="bg-white dark:bg-gray-800 rounded-2xl p-5 border border-gray-100 dark:border-gray-700">
            <div class="flex items-center gap-3">
                <div class="w-12 h-12 bg-green-100 dark:bg-green-900/30 rounded-xl flex items-center justify-center">
                    <i data-lucide="wallet" class="w-6 h-6 text-green-600 dark:text-green-400"></i>
                </div>
                <div>
                    <p class="text-2xl font-bold text-gray-800 dark:text-white">₹<?php echo number_format($savingsTotal, 0); ?></p>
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
                    <p class="text-2xl font-bold text-gray-800 dark:text-white">₹<?php echo number_format($loansTotal, 0); ?></p>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Total Loans Taken</p>
                </div>
            </div>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-2xl p-5 border border-gray-100 dark:border-gray-700">
            <div class="flex items-center gap-3">
                <div class="w-12 h-12 bg-purple-100 dark:bg-purple-900/30 rounded-xl flex items-center justify-center">
                    <i data-lucide="check-circle" class="w-6 h-6 text-purple-600 dark:text-purple-400"></i>
                </div>
                <div>
                    <p class="text-2xl font-bold text-gray-800 dark:text-white">₹<?php echo number_format($totalPaid, 0); ?></p>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Total Repaid</p>
                </div>
            </div>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-2xl p-5 border border-gray-100 dark:border-gray-700">
            <div class="flex items-center gap-3">
                <div class="w-12 h-12 bg-orange-100 dark:bg-orange-900/30 rounded-xl flex items-center justify-center">
                    <i data-lucide="clock" class="w-6 h-6 text-orange-600 dark:text-orange-400"></i>
                </div>
                <div>
                    <p class="text-2xl font-bold text-gray-800 dark:text-white"><?php echo $activeLoans; ?></p>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Active Loans</p>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Active Loans with Installment Tracking -->
    <?php if (!empty($pendingLoans)): ?>
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700 overflow-hidden mb-6">
        <div class="p-6 border-b border-gray-200 dark:border-gray-700">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white flex items-center gap-2">
                <i data-lucide="credit-card" class="w-5 h-5 text-blue-500"></i>
                Active Loans & Installments
            </h3>
        </div>
        <div class="divide-y divide-gray-200 dark:divide-gray-700">
            <?php foreach ($pendingLoans as $loan): ?>
            <?php $progress = ($loan['paid'] / $loan['total_repayable']) * 100; ?>
            <div class="p-6">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-4">
                    <div>
                        <h4 class="font-semibold text-gray-800 dark:text-white">Loan #<?php echo $loan['id']; ?></h4>
                        <p class="text-sm text-gray-500 dark:text-gray-400"><?php echo htmlspecialchars($loan['purpose']); ?></p>
                    </div>
                    <div class="text-right md:text-left">
                        <p class="text-sm text-gray-500 dark:text-gray-400">EMI: <span class="font-semibold text-green-600 dark:text-green-400">₹<?php echo number_format($loan['emi_amount'], 0); ?>/month</span></p>
                    </div>
                </div>
                
                <!-- Progress Bar -->
                <div class="mb-4">
                    <div class="flex justify-between text-sm mb-2">
                        <span class="text-gray-600 dark:text-gray-400">Payment Progress</span>
                        <span class="font-medium text-gray-800 dark:text-white"><?php echo round($progress); ?>%</span>
                    </div>
                    <div class="h-3 bg-gray-200 dark:bg-gray-700 rounded-full overflow-hidden">
                        <div class="h-full bg-gradient-to-r from-blue-500 to-green-500 rounded-full" style="width: <?php echo $progress; ?>%"></div>
                    </div>
                    <div class="flex justify-between text-xs text-gray-500 dark:text-gray-400 mt-2">
                        <span>Paid: ₹<?php echo number_format($loan['paid'], 0); ?></span>
                        <span>Remaining: ₹<?php echo number_format($loan['remaining'], 0); ?></span>
                        <span>Total: ₹<?php echo number_format($loan['total_repayable'], 0); ?></span>
                    </div>
                </div>
                
                <!-- Installment Payment Form for Admin -->
                <form action="backend/admin_pay_loan.php" method="POST" class="bg-blue-50 dark:bg-blue-900/20 rounded-xl p-4">
                    <input type="hidden" name="loan_id" value="<?php echo $loan['id']; ?>">
                    <input type="hidden" name="user_id" value="<?php echo $user_id; ?>">
                    <div class="grid grid-cols-1 md:grid-cols-5 gap-4 items-end">
                        <div>
                            <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Amount (₹)</label>
                            <input type="number" name="amount" value="<?php echo $loan['emi_amount']; ?>" min="1" max="<?php echo $loan['remaining']; ?>" required step="0.01"
                                   class="w-full px-3 py-2 rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 focus:ring-2 focus:ring-blue-500 outline-none text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Payment Date</label>
                            <input type="date" name="payment_date" value="<?php echo date('Y-m-d'); ?>" required
                                   class="w-full px-3 py-2 rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 focus:ring-2 focus:ring-blue-500 outline-none text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Method</label>
                            <select name="payment_method" required
                                    class="w-full px-3 py-2 rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 focus:ring-2 focus:ring-blue-500 outline-none text-sm">
                                <option value="cash">Cash</option>
                                <option value="online">Online/UPI</option>
                                <option value="bank_transfer">Bank Transfer</option>
                                <option value="cheque">Cheque</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Transaction ID</label>
                            <input type="text" name="transaction_id" placeholder="Optional"
                                   class="w-full px-3 py-2 rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 focus:ring-2 focus:ring-blue-500 outline-none text-sm">
                        </div>
                        <div>
                            <button type="submit" class="w-full py-2 bg-gradient-to-r from-blue-500 to-green-500 text-white rounded-lg hover:shadow-lg transition-all flex items-center justify-center gap-1 text-sm">
                                <i data-lucide="credit-card" class="w-4 h-4"></i>
                                Record Payment
                            </button>
                        </div>
                    </div>
                </form>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Recent Activity Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Recent Savings -->
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700 overflow-hidden">
            <div class="p-6 border-b border-gray-200 dark:border-gray-700 flex items-center justify-between">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white">Recent Savings</h3>
                <a href="savings_report.php?member_id=<?php echo $member_id; ?>" class="text-sm text-blue-600 hover:text-blue-700">View All</a>
            </div>
            <div class="divide-y divide-gray-200 dark:divide-gray-700 max-h-[300px] overflow-y-auto">
                <?php foreach ($recentSavings as $saving): ?>
                <div class="p-4 flex items-center justify-between">
                    <div>
                        <p class="font-medium text-gray-800 dark:text-white"><?php echo date('F Y', mktime(0, 0, 0, $saving['month'], 1, $saving['year'])); ?></p>
                        <p class="text-sm text-gray-500 dark:text-gray-400"><?php echo date('M d, Y', strtotime($saving['payment_date'])); ?></p>
                    </div>
                    <span class="font-semibold text-green-600 dark:text-green-400">+₹<?php echo number_format($saving['amount'], 2); ?></span>
                </div>
                <?php endforeach; ?>
                <?php if (empty($recentSavings)): ?>
                <div class="p-8 text-center text-gray-500 dark:text-gray-400">No savings records</div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Recent Loan Payments -->
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700 overflow-hidden">
            <div class="p-6 border-b border-gray-200 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white">Recent Loan Payments</h3>
            </div>
            <div class="divide-y divide-gray-200 dark:divide-gray-700 max-h-[300px] overflow-y-auto">
                <?php foreach ($recentPayments as $payment): ?>
                <div class="p-4 flex items-center justify-between">
                    <div>
                        <p class="font-medium text-gray-800 dark:text-white">₹<?php echo number_format($payment['amount'], 2); ?></p>
                        <p class="text-sm text-gray-500 dark:text-gray-400"><?php echo date('M d, Y', strtotime($payment['payment_date'])); ?></p>
                        <p class="text-xs text-gray-400 dark:text-gray-500"><?php echo ucfirst(str_replace('_', ' ', $payment['payment_method'] ?? 'cash')); ?>
                            <?php if ($payment['transaction_id']): ?> • ID: <?php echo htmlspecialchars($payment['transaction_id']); ?><?php endif; ?></p>
                    </div>
                    <span class="px-2 py-1 bg-blue-100 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400 rounded text-xs"><?php echo htmlspecialchars($payment['purpose']); ?></span>
                </div>
                <?php endforeach; ?>
                <?php if (empty($recentPayments)): ?>
                <div class="p-8 text-center text-gray-500 dark:text-gray-400">No loan payments</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <?php else: ?>
    <!-- Not Linked to Member -->
    <div class="bg-yellow-50 dark:bg-yellow-900/20 border border-yellow-200 dark:border-yellow-800 rounded-2xl p-8 text-center">
        <div class="w-16 h-16 bg-yellow-100 dark:bg-yellow-900/30 rounded-full flex items-center justify-center mx-auto mb-4">
            <i data-lucide="link" class="w-8 h-8 text-yellow-600 dark:text-yellow-400"></i>
        </div>
        <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-2">Not Linked to Member</h3>
        <p class="text-gray-500 dark:text-gray-400 mb-4">This user account is not linked to any member profile.</p>
        <form action="backend/link_user_member.php" method="POST" class="max-w-md mx-auto">
            <input type="hidden" name="user_id" value="<?php echo $user_id; ?>">
            <select name="member_id" required class="w-full px-4 py-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 mb-4">
                <option value="">-- Select Member to Link --</option>
                <?php 
                $unlinkedStmt = $pdo->query("SELECT m.id, m.name, m.mobile FROM members m LEFT JOIN users u ON m.id = u.member_id WHERE u.id IS NULL AND m.status = 'active'");
                $unlinkedMembers = $unlinkedStmt->fetchAll();
                foreach ($unlinkedMembers as $m): 
                ?>
                <option value="<?php echo $m['id']; ?>"><?php echo htmlspecialchars($m['name']); ?> (<?php echo $m['mobile']; ?>)</option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="px-6 py-3 bg-gradient-to-r from-blue-500 to-green-500 text-white rounded-xl hover:shadow-lg transition-all">
                Link to Member
            </button>
        </form>
    </div>
    <?php endif; ?>
</div>

<?php require_once 'includes/footer.php'; ?>
