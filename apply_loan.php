<?php
$page_title = 'Apply for Loan';
require_once 'includes/auth_check.php';
require_once 'includes/db.php';

// Get members for admin selection, or use current member for member role
if ($_SESSION['role'] === 'admin') {
    $membersStmt = $pdo->query("SELECT id, name, mobile FROM members WHERE status = 'active' ORDER BY name");
    $members = $membersStmt->fetchAll();
} else {
    // For member role, get their own data
    $memberStmt = $pdo->prepare("SELECT id, name, mobile FROM members WHERE id = ?");
    $memberStmt->execute([$_SESSION['member_id']]);
    $member = $memberStmt->fetch();
}

$today = date('Y-m-d');
?>
<?php require_once 'includes/header.php'; ?>
<?php require_once 'includes/sidebar.php'; ?>

<div class="max-w-2xl mx-auto">
    <!-- Header -->
    <div class="flex items-center gap-4 mb-6">
        <a href="<?php echo $_SESSION['role'] === 'admin' ? 'loans.php' : 'member_dashboard.php'; ?>" class="p-2 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 text-gray-600 dark:text-gray-400 transition-colors">
            <i data-lucide="arrow-left" class="w-5 h-5"></i>
        </a>
        <h2 class="text-2xl font-bold text-gray-800 dark:text-white">Apply for Loan</h2>
    </div>
    
    <!-- Loan Application Form -->
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700 overflow-hidden">
        <form action="backend/apply_loan.php" method="POST" class="p-6 lg:p-8 space-y-6">
            
            <!-- Member Selection -->
            <?php if ($_SESSION['role'] === 'admin'): ?>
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
                    <?php foreach ($members as $m): ?>
                    <option value="<?php echo $m['id']; ?>">
                        <?php echo htmlspecialchars($m['name']); ?> (<?php echo $m['mobile']; ?>)
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php else: ?>
            <input type="hidden" name="member_id" value="<?php echo $_SESSION['member_id']; ?>">
            <div class="p-4 bg-blue-50 dark:bg-blue-900/20 rounded-xl">
                <p class="text-sm text-gray-600 dark:text-gray-400">Applying as:</p>
                <p class="font-semibold text-gray-800 dark:text-white"><?php echo htmlspecialchars($member['name']); ?></p>
                <p class="text-sm text-gray-500 dark:text-gray-400"><?php echo $member['mobile']; ?></p>
            </div>
            <?php endif; ?>
            
            <!-- Loan Amount -->
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                    Loan Amount (₹) <span class="text-red-500">*</span>
                </label>
                <input 
                    type="number" 
                    name="amount" 
                    id="loanAmount"
                    required
                    min="1000"
                    step="100"
                    class="w-full px-4 py-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 focus:ring-2 focus:ring-blue-500 outline-none"
                    placeholder="Enter loan amount"
                    oninput="calculateEMI()"
                >
            </div>
            
            <!-- Interest Rate & Duration -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Interest Rate (% per year) <span class="text-red-500">*</span>
                    </label>
                    <input 
                        type="number" 
                        name="interest_rate" 
                        id="interestRate"
                        required
                        min="1"
                        max="36"
                        step="0.5"
                        value="12"
                        class="w-full px-4 py-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 focus:ring-2 focus:ring-blue-500 outline-none"
                        oninput="calculateEMI()"
                    >
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Duration (Months) <span class="text-red-500">*</span>
                    </label>
                    <select 
                        name="duration_months" 
                        id="durationMonths"
                        required
                        class="w-full px-4 py-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 focus:ring-2 focus:ring-blue-500 outline-none"
                        onchange="calculateEMI()"
                    >
                        <?php for ($i = 3; $i <= 36; $i += 3): ?>
                        <option value="<?php echo $i; ?>" <?php echo $i == 12 ? 'selected' : ''; ?>><?php echo $i; ?> Months</option>
                        <?php endfor; ?>
                    </select>
                </div>
            </div>
            
            <!-- EMI Calculator Preview -->
            <div class="p-4 bg-gray-50 dark:bg-gray-900/50 rounded-xl">
                <h4 class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-3">Loan Summary</h4>
                <div class="grid grid-cols-2 gap-4 text-sm">
                    <div>
                        <p class="text-gray-500 dark:text-gray-400">Total Repayable:</p>
                        <p class="font-semibold text-gray-800 dark:text-white text-lg" id="totalRepayable">₹0.00</p>
                    </div>
                    <div>
                        <p class="text-gray-500 dark:text-gray-400">Monthly EMI:</p>
                        <p class="font-semibold text-gray-800 dark:text-white text-lg" id="emiAmount">₹0.00</p>
                    </div>
                    <div>
                        <p class="text-gray-500 dark:text-gray-400">Interest Amount:</p>
                        <p class="font-semibold text-gray-600 dark:text-gray-400" id="interestAmount">₹0.00</p>
                    </div>
                    <div>
                        <p class="text-gray-500 dark:text-gray-400">Total Duration:</p>
                        <p class="font-semibold text-gray-600 dark:text-gray-400" id="totalDuration">12 Months</p>
                    </div>
                </div>
            </div>
            
            <!-- Purpose -->
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                    Loan Purpose <span class="text-red-500">*</span>
                </label>
                <textarea 
                    name="purpose" 
                    rows="3"
                    required
                    class="w-full px-4 py-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 focus:ring-2 focus:ring-blue-500 outline-none resize-none"
                    placeholder="Describe the purpose of this loan..."
                ></textarea>
            </div>
            
            <!-- Applied Date -->
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                    Application Date <span class="text-red-500">*</span>
                </label>
                <input 
                    type="date" 
                    name="applied_date" 
                    required
                    value="<?php echo $today; ?>"
                    class="w-full px-4 py-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 focus:ring-2 focus:ring-blue-500 outline-none"
                >
            </div>
            
            <!-- Submit Button -->
            <div class="pt-4 border-t border-gray-200 dark:border-gray-700">
                <button type="submit" class="w-full py-3 px-4 bg-gradient-to-r from-blue-500 to-green-500 text-white font-semibold rounded-xl hover:shadow-lg transition-all flex items-center justify-center gap-2">
                    <i data-lucide="send" class="w-5 h-5"></i>
                    Submit Loan Application
                </button>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-3 text-center">
                    Your loan application will be reviewed by the admin. You'll be notified once approved.
                </p>
            </div>
        </form>
    </div>
</div>

<script>
function calculateEMI() {
    const amount = parseFloat(document.getElementById('loanAmount').value) || 0;
    const annualRate = parseFloat(document.getElementById('interestRate').value) || 0;
    const months = parseInt(document.getElementById('durationMonths').value) || 12;
    
    const monthlyRate = annualRate / 12 / 100;
    
    // Calculate EMI using formula: EMI = P * r * (1+r)^n / ((1+r)^n - 1)
    let emi = 0;
    let totalRepayable = 0;
    let interestAmount = 0;
    
    if (amount > 0 && annualRate > 0) {
        const factor = Math.pow(1 + monthlyRate, months);
        emi = amount * monthlyRate * factor / (factor - 1);
        totalRepayable = emi * months;
        interestAmount = totalRepayable - amount;
    } else if (amount > 0) {
        emi = amount / months;
        totalRepayable = amount;
        interestAmount = 0;
    }
    
    // Update display
    document.getElementById('emiAmount').textContent = '₹' + emi.toFixed(2);
    document.getElementById('totalRepayable').textContent = '₹' + totalRepayable.toFixed(2);
    document.getElementById('interestAmount').textContent = '₹' + interestAmount.toFixed(2);
    document.getElementById('totalDuration').textContent = months + ' Months';
}

// Calculate on page load
calculateEMI();
</script>

<?php require_once 'includes/footer.php'; ?>
