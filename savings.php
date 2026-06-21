<?php
$page_title = 'Savings Entry';
require_once 'includes/auth_check.php';
require_once 'includes/db.php';

// Session messages will be shown by footer as toast notifications

// Get all active members for dropdown
$membersStmt = $pdo->query("SELECT id, name, mobile FROM members WHERE status = 'active' ORDER BY name");
$members = $membersStmt->fetchAll();

// Get today's date for default
$today = date('Y-m-d');
$current_month = date('m');
$current_year = date('Y');

// Get recent savings entries
$recentStmt = $pdo->query("SELECT s.*, m.name as member_name FROM savings s JOIN members m ON s.member_id = m.id ORDER BY s.created_at DESC LIMIT 10");
$recentSavings = $recentStmt->fetchAll();
?>
<?php require_once 'includes/header.php'; ?>
<?php require_once 'includes/sidebar.php'; ?>

<div class="max-w-6xl mx-auto">

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Savings Entry Form -->
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700 overflow-hidden">
        <div class="p-6 border-b border-gray-200 dark:border-gray-700">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white flex items-center gap-2">
                <i data-lucide="plus-circle" class="w-5 h-5 text-green-500"></i>
                Add Savings Entry
            </h3>
        </div>
        
        <form action="backend/add_saving.php" method="POST" class="p-6 space-y-5">
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                    Select Member <span class="text-red-500">*</span>
                </label>
                <select 
                    name="member_id" 
                    required
                    class="w-full px-4 py-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 focus:ring-2 focus:ring-blue-500 outline-none"
                >
                    <option value="">Choose a member...</option>
                    <?php foreach ($members as $member): ?>
                    <option value="<?php echo $member['id']; ?>">
                        <?php echo htmlspecialchars($member['name']); ?> (<?php echo $member['mobile']; ?>)
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                    Amount (₹) <span class="text-red-500">*</span>
                </label>
                <input 
                    type="number" 
                    name="amount" 
                    required
                    min="1"
                    step="0.01"
                    class="w-full px-4 py-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 focus:ring-2 focus:ring-blue-500 outline-none"
                    placeholder="Enter amount"
                >
            </div>
            
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Month <span class="text-red-500">*</span>
                    </label>
                    <select 
                        name="month" 
                        required
                        class="w-full px-4 py-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 focus:ring-2 focus:ring-blue-500 outline-none"
                    >
                        <?php for ($i = 1; $i <= 12; $i++): ?>
                        <option value="<?php echo $i; ?>" <?php echo $i == $current_month ? 'selected' : ''; ?>>
                            <?php echo date('F', mktime(0, 0, 0, $i, 1)); ?>
                        </option>
                        <?php endfor; ?>
                    </select>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Year <span class="text-red-500">*</span>
                    </label>
                    <select 
                        name="year" 
                        required
                        class="w-full px-4 py-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 focus:ring-2 focus:ring-blue-500 outline-none"
                    >
                        <?php for ($i = date('Y') - 2; $i <= date('Y') + 1; $i++): ?>
                        <option value="<?php echo $i; ?>" <?php echo $i == $current_year ? 'selected' : ''; ?>>
                            <?php echo $i; ?>
                        </option>
                        <?php endfor; ?>
                    </select>
                </div>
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
                    Notes (Optional)
                </label>
                <textarea 
                    name="notes" 
                    rows="2"
                    class="w-full px-4 py-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 focus:ring-2 focus:ring-blue-500 outline-none resize-none"
                    placeholder="Any additional notes..."
                ></textarea>
            </div>
            
            <button type="submit" class="w-full py-3 px-4 bg-gradient-to-r from-blue-500 to-green-500 text-white font-semibold rounded-xl hover:shadow-lg transition-all flex items-center justify-center gap-2">
                <i data-lucide="save" class="w-5 h-5"></i>
                Save Savings Entry
            </button>
        </form>
    </div>
    
    <!-- Recent Entries -->
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700 overflow-hidden">
        <div class="p-6 border-b border-gray-200 dark:border-gray-700 flex items-center justify-between">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white flex items-center gap-2">
                <i data-lucide="history" class="w-5 h-5 text-blue-500"></i>
                Recent Entries
            </h3>
            <a href="savings_report.php" class="text-sm text-blue-600 hover:text-blue-700 font-medium">View Report</a>
        </div>
        
        <div class="divide-y divide-gray-200 dark:divide-gray-700 max-h-[500px] overflow-y-auto">
            <?php foreach ($recentSavings as $saving): ?>
            <div class="p-4 flex items-center justify-between hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-lg bg-green-100 dark:bg-green-900/30 flex items-center justify-center">
                        <i data-lucide="wallet" class="w-5 h-5 text-green-600 dark:text-green-400"></i>
                    </div>
                    <div>
                        <p class="font-medium text-gray-800 dark:text-white"><?php echo htmlspecialchars($saving['member_name']); ?></p>
                        <p class="text-sm text-gray-500 dark:text-gray-400">
                            <?php echo date('F Y', mktime(0, 0, 0, $saving['month'], 1, $saving['year'])); ?> • 
                            <?php echo date('M d, Y', strtotime($saving['payment_date'])); ?>
                        </p>
                        <?php if ($saving['notes']): ?>
                        <p class="text-xs text-gray-400 dark:text-gray-500 mt-1"><?php echo htmlspecialchars($saving['notes']); ?></p>
                        <?php endif; ?>
                    </div>
                </div>
                <span class="font-semibold text-green-600 dark:text-green-400">+₹<?php echo number_format($saving['amount'], 2); ?></span>
            </div>
            <?php endforeach; ?>
            
            <?php if (empty($recentSavings)): ?>
            <div class="p-8 text-center">
                <div class="flex flex-col items-center gap-3">
                    <div class="w-16 h-16 bg-gray-100 dark:bg-gray-800 rounded-full flex items-center justify-center">
                        <i data-lucide="wallet" class="w-8 h-8 text-gray-400"></i>
                    </div>
                    <p class="text-gray-500 dark:text-gray-400">No savings entries yet</p>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
