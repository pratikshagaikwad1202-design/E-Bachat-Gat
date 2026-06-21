<?php
$page_title = 'Member Profile';
require_once 'includes/auth_check.php';
require_once 'includes/db.php';

// Get member ID
$member_id = $_GET['id'] ?? ($_SESSION['member_id'] ?? 0);

if (!$member_id) {
    $_SESSION['error_message'] = 'Member ID is required';
    header('Location: members.php');
    exit;
}

// Check access permission
if ($_SESSION['role'] === 'member' && $_SESSION['member_id'] != $member_id) {
    $_SESSION['error_message'] = 'You can only view your own profile';
    header('Location: member_dashboard.php');
    exit;
}

// Fetch member data
$stmt = $pdo->prepare("SELECT * FROM members WHERE id = ?");
$stmt->execute([$member_id]);
$member = $stmt->fetch();

if (!$member) {
    $_SESSION['error_message'] = 'Member not found';
    header('Location: members.php');
    exit;
}

// Get savings summary
$savingsStmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) as total_savings, COUNT(*) as entries FROM savings WHERE member_id = ?");
$savingsStmt->execute([$member_id]);
$savings = $savingsStmt->fetch();

// Get loan summary
$loanStmt = $pdo->prepare("SELECT COUNT(*) as total_loans, SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_loans, SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as active_loans FROM loans WHERE member_id = ?");
$loanStmt->execute([$member_id]);
$loans = $loanStmt->fetch();

// Get recent savings
$recentSavingsStmt = $pdo->prepare("SELECT * FROM savings WHERE member_id = ? ORDER BY payment_date DESC LIMIT 5");
$recentSavingsStmt->execute([$member_id]);
$recentSavings = $recentSavingsStmt->fetchAll();

// Get recent loans
$recentLoansStmt = $pdo->prepare("SELECT * FROM loans WHERE member_id = ? ORDER BY applied_date DESC LIMIT 5");
$recentLoansStmt->execute([$member_id]);
$recentLoans = $recentLoansStmt->fetchAll();
?>
<?php require_once 'includes/header.php'; ?>
<?php require_once 'includes/sidebar.php'; ?>

<div class="max-w-6xl mx-auto">
    <!-- Header -->
    <div class="flex items-center justify-between mb-6">
        <div class="flex items-center gap-4">
            <a href="<?php echo $_SESSION['role'] === 'admin' ? 'members.php' : 'member_dashboard.php'; ?>" class="p-2 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 text-gray-600 dark:text-gray-400 transition-colors">
                <i data-lucide="arrow-left" class="w-5 h-5"></i>
            </a>
            <h2 class="text-2xl font-bold text-gray-800 dark:text-white">Member Profile</h2>
        </div>
        <?php if ($_SESSION['role'] === 'admin'): ?>
        <a href="edit_member.php?id=<?php echo $member_id; ?>" class="flex items-center gap-2 px-4 py-2 bg-blue-500 text-white rounded-lg hover:bg-blue-600 transition-colors">
            <i data-lucide="edit" class="w-4 h-4"></i>
            Edit Profile
        </a>
        <?php elseif ($_SESSION['role'] === 'member' && $member_id == $_SESSION['member_id']): ?>
        <a href="edit_profile.php" class="flex items-center gap-2 px-4 py-2 bg-blue-500 text-white rounded-lg hover:bg-blue-600 transition-colors">
            <i data-lucide="edit" class="w-4 h-4"></i>
            Edit My Profile
        </a>
        <?php endif; ?>
    </div>
    
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Profile Card -->
        <div class="lg:col-span-1">
            <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700 overflow-hidden">
                <!-- Cover Image -->
                <div class="h-32 bg-gradient-to-r from-blue-500 to-green-500"></div>
                
                <!-- Profile Info -->
                <div class="px-6 pb-6 -mt-16">
                    <div class="flex flex-col items-center">
                        <!-- Photo: 140x175px Passport size -->
                        <?php if ($member['photo_path']): ?>
                        <img src="view_image.php?type=photo&id=<?php echo $member_id; ?>" alt="<?php echo htmlspecialchars($member['name']); ?>" class="w-[140px] h-[175px] rounded-xl border-4 border-white dark:border-gray-800 object-cover shadow-xl">
                        <?php else: ?>
                        <div class="w-[140px] h-[175px] rounded-xl border-4 border-white dark:border-gray-800 bg-gradient-to-br from-blue-500 to-green-500 flex items-center justify-center text-white text-4xl font-bold shadow-xl">
                            <?php echo strtoupper(substr($member['name'], 0, 1)); ?>
                        </div>
                        <?php endif; ?>
                        
                        <h3 class="mt-4 text-xl font-bold text-gray-800 dark:text-white text-center"><?php echo htmlspecialchars($member['name']); ?></h3>
                        <p class="text-gray-500 dark:text-gray-400 text-sm">Member ID: <?php echo $member['id']; ?></p>
                        
                        <span class="mt-2 inline-flex items-center px-3 py-1 rounded-full text-sm font-medium <?php echo $member['status'] === 'active' ? 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400' : 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-400'; ?>">
                            <?php echo ucfirst($member['status']); ?>
                        </span>
                    </div>
                    
                    <!-- Contact Info -->
                    <div class="mt-6 space-y-3">
                        <div class="flex items-center gap-3 text-sm">
                            <div class="w-8 h-8 rounded-lg bg-blue-100 dark:bg-blue-900/30 flex items-center justify-center">
                                <i data-lucide="phone" class="w-4 h-4 text-blue-600 dark:text-blue-400"></i>
                            </div>
                            <span class="text-gray-700 dark:text-gray-300"><?php echo htmlspecialchars($member['mobile']); ?></span>
                        </div>
                        
                        <?php if ($member['email']): ?>
                        <div class="flex items-center gap-3 text-sm">
                            <div class="w-8 h-8 rounded-lg bg-purple-100 dark:bg-purple-900/30 flex items-center justify-center">
                                <i data-lucide="mail" class="w-4 h-4 text-purple-600 dark:text-purple-400"></i>
                            </div>
                            <span class="text-gray-700 dark:text-gray-300"><?php echo htmlspecialchars($member['email']); ?></span>
                        </div>
                        <?php endif; ?>
                        
                        <div class="flex items-center gap-3 text-sm">
                            <div class="w-8 h-8 rounded-lg bg-green-100 dark:bg-green-900/30 flex items-center justify-center">
                                <i data-lucide="calendar" class="w-4 h-4 text-green-600 dark:text-green-400"></i>
                            </div>
                            <span class="text-gray-700 dark:text-gray-300">Joined <?php echo date('M d, Y', strtotime($member['join_date'])); ?></span>
                        </div>
                        
                        <?php if ($member['address']): ?>
                        <div class="flex items-start gap-3 text-sm">
                            <div class="w-8 h-8 rounded-lg bg-orange-100 dark:bg-orange-900/30 flex items-center justify-center flex-shrink-0">
                                <i data-lucide="map-pin" class="w-4 h-4 text-orange-600 dark:text-orange-400"></i>
                            </div>
                            <span class="text-gray-700 dark:text-gray-300"><?php echo nl2br(htmlspecialchars($member['address'])); ?></span>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- QR Code -->
                    <div class="mt-6 pt-6 border-t border-gray-200 dark:border-gray-700">
                        <p class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-3 text-center">Member QR Code</p>
                        <div class="flex justify-center">
                            <img src="https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=EBACHAT-MEMBER-<?php echo $member['id']; ?>" alt="QR Code" class="rounded-lg">
                        </div>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-2 text-center">Scan to verify member</p>
                    </div>
                </div>
            </div>
            
            <!-- Signature Card -->
            <div class="mt-6 bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700 p-6">
                <p class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-3">Signature</p>
                <!-- Signature: 250x80px standard size -->
                <?php if ($member['signature_path']): ?>
                <div class="bg-gray-50 dark:bg-gray-900 rounded-lg border border-gray-200 dark:border-gray-700 p-3 flex justify-center">
                    <img src="view_image.php?type=signature&id=<?php echo $member_id; ?>" alt="Signature" class="w-[250px] h-[80px] object-contain">
                </div>
                <?php else: ?>
                <div class="bg-gray-50 dark:bg-gray-900 rounded-lg border border-gray-200 dark:border-gray-700 p-4 flex justify-center items-center" style="height: 80px;">
                    <p class="text-center text-gray-400 dark:text-gray-500 text-sm italic">No signature uploaded</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Stats & Activity -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Stats Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="bg-white dark:bg-gray-800 rounded-2xl p-6 card-hover border border-gray-100 dark:border-gray-700">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-500 dark:text-gray-400">Total Savings</p>
                            <p class="text-2xl font-bold text-green-600 dark:text-green-400">₹<?php echo number_format($savings['total_savings'], 2); ?></p>
                        </div>
                        <div class="w-12 h-12 bg-green-100 dark:bg-green-900/30 rounded-xl flex items-center justify-center">
                            <i data-lucide="wallet" class="w-6 h-6 text-green-600 dark:text-green-400"></i>
                        </div>
                    </div>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-2"><?php echo $savings['entries']; ?> saving entries</p>
                </div>
                
                <div class="bg-white dark:bg-gray-800 rounded-2xl p-6 card-hover border border-gray-100 dark:border-gray-700">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-500 dark:text-gray-400">Total Loans</p>
                            <p class="text-2xl font-bold text-blue-600 dark:text-blue-400"><?php echo $loans['total_loans']; ?></p>
                        </div>
                        <div class="w-12 h-12 bg-blue-100 dark:bg-blue-900/30 rounded-xl flex items-center justify-center">
                            <i data-lucide="banknote" class="w-6 h-6 text-blue-600 dark:text-blue-400"></i>
                        </div>
                    </div>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-2"><?php echo $loans['active_loans']; ?> active</p>
                </div>
                
                <div class="bg-white dark:bg-gray-800 rounded-2xl p-6 card-hover border border-gray-100 dark:border-gray-700">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-500 dark:text-gray-400">Pending</p>
                            <p class="text-2xl font-bold text-yellow-600 dark:text-yellow-400"><?php echo $loans['pending_loans']; ?></p>
                        </div>
                        <div class="w-12 h-12 bg-yellow-100 dark:bg-yellow-900/30 rounded-xl flex items-center justify-center">
                            <i data-lucide="clock" class="w-6 h-6 text-yellow-600 dark:text-yellow-400"></i>
                        </div>
                    </div>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-2">Loan applications</p>
                </div>
            </div>
            
            <!-- Recent Savings -->
            <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700 overflow-hidden">
                <div class="p-6 border-b border-gray-200 dark:border-gray-700 flex items-center justify-between">
                    <h3 class="text-lg font-semibold text-gray-800 dark:text-white flex items-center gap-2">
                        <i data-lucide="wallet" class="w-5 h-5 text-green-500"></i>
                        Recent Savings
                    </h3>
                    <?php if ($_SESSION['role'] === 'admin'): ?>
                    <a href="savings.php?member=<?php echo $member_id; ?>" class="text-sm text-blue-600 hover:text-blue-700 font-medium">View All</a>
                    <?php endif; ?>
                </div>
                <div class="divide-y divide-gray-200 dark:divide-gray-700">
                    <?php foreach ($recentSavings as $saving): ?>
                    <div class="p-4 flex items-center justify-between hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-lg bg-green-100 dark:bg-green-900/30 flex items-center justify-center">
                                <i data-lucide="arrow-down-left" class="w-5 h-5 text-green-600 dark:text-green-400"></i>
                            </div>
                            <div>
                                <p class="font-medium text-gray-800 dark:text-white">Savings Deposit</p>
                                <p class="text-sm text-gray-500 dark:text-gray-400"><?php echo date('M d, Y', strtotime($saving['payment_date'])); ?></p>
                            </div>
                        </div>
                        <span class="font-semibold text-green-600 dark:text-green-400">+₹<?php echo number_format($saving['amount'], 2); ?></span>
                    </div>
                    <?php endforeach; ?>
                    
                    <?php if (empty($recentSavings)): ?>
                    <div class="p-8 text-center text-gray-500 dark:text-gray-400">
                        No savings records found
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Recent Loans -->
            <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700 overflow-hidden">
                <div class="p-6 border-b border-gray-200 dark:border-gray-700 flex items-center justify-between">
                    <h3 class="text-lg font-semibold text-gray-800 dark:text-white flex items-center gap-2">
                        <i data-lucide="banknote" class="w-5 h-5 text-blue-500"></i>
                        Recent Loans
                    </h3>
                    <a href="loans.php?member=<?php echo $member_id; ?>" class="text-sm text-blue-600 hover:text-blue-700 font-medium">View All</a>
                </div>
                <div class="divide-y divide-gray-200 dark:divide-gray-700">
                    <?php foreach ($recentLoans as $loan): ?>
                    <div class="p-4 flex items-center justify-between hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-lg bg-blue-100 dark:bg-blue-900/30 flex items-center justify-center">
                                <i data-lucide="arrow-up-right" class="w-5 h-5 text-blue-600 dark:text-blue-400"></i>
                            </div>
                            <div>
                                <p class="font-medium text-gray-800 dark:text-white">₹<?php echo number_format($loan['amount'], 0); ?> Loan</p>
                                <p class="text-sm text-gray-500 dark:text-gray-400"><?php echo date('M d, Y', strtotime($loan['applied_date'])); ?></p>
                            </div>
                        </div>
                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium <?php 
                            echo match($loan['status']) {
                                'approved' => 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400',
                                'pending' => 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/30 dark:text-yellow-400',
                                'rejected' => 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-400',
                                'completed' => 'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-400',
                                default => 'bg-gray-100 text-gray-800'
                            };
                        ?>">
                            <?php echo ucfirst($loan['status']); ?>
                        </span>
                    </div>
                    <?php endforeach; ?>
                    
                    <?php if (empty($recentLoans)): ?>
                    <div class="p-8 text-center text-gray-500 dark:text-gray-400">
                        No loan records found
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
