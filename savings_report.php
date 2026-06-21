<?php
$page_title = 'Savings Report';
require_once 'includes/auth_check.php';
require_once 'includes/db.php';

// Get filter parameters
$filter_member = $_GET['member'] ?? '';
$filter_month = $_GET['month'] ?? '';
$filter_year = $_GET['year'] ?? date('Y');

// Build query
$query = "SELECT s.*, m.name as member_name, m.mobile FROM savings s JOIN members m ON s.member_id = m.id WHERE 1=1";
$params = [];

if ($filter_member) {
    $query .= " AND s.member_id = ?";
    $params[] = $filter_member;
}

if ($filter_month) {
    $query .= " AND s.month = ?";
    $params[] = $filter_month;
}

if ($filter_year) {
    $query .= " AND s.year = ?";
    $params[] = $filter_year;
}

$query .= " ORDER BY s.year DESC, s.month DESC, s.payment_date DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$savings = $stmt->fetchAll();

// Calculate totals
$total_amount = array_sum(array_column($savings, 'amount'));
$total_entries = count($savings);

// Get members for dropdown
$membersStmt = $pdo->query("SELECT id, name FROM members WHERE status = 'active' ORDER BY name");
$members = $membersStmt->fetchAll();

// Get summary by month
$summaryStmt = $pdo->query("SELECT year, month, COUNT(*) as entries, SUM(amount) as total FROM savings GROUP BY year, month ORDER BY year DESC, month DESC LIMIT 12");
$monthlySummary = $summaryStmt->fetchAll();
?>
<?php require_once 'includes/header.php'; ?>
<?php require_once 'includes/sidebar.php'; ?>

<!-- Stats Cards -->
<div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
    <div class="bg-white dark:bg-gray-800 rounded-2xl p-6 card-hover border border-gray-100 dark:border-gray-700">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-sm text-gray-500 dark:text-gray-400">Total Savings</p>
                <p class="text-2xl font-bold text-green-600 dark:text-green-400">₹<?php echo number_format($total_amount, 2); ?></p>
            </div>
            <div class="w-12 h-12 bg-green-100 dark:bg-green-900/30 rounded-xl flex items-center justify-center">
                <i data-lucide="wallet" class="w-6 h-6 text-green-600 dark:text-green-400"></i>
            </div>
        </div>
    </div>
    
    <div class="bg-white dark:bg-gray-800 rounded-2xl p-6 card-hover border border-gray-100 dark:border-gray-700">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-sm text-gray-500 dark:text-gray-400">Total Entries</p>
                <p class="text-2xl font-bold text-blue-600 dark:text-blue-400"><?php echo $total_entries; ?></p>
            </div>
            <div class="w-12 h-12 bg-blue-100 dark:bg-blue-900/30 rounded-xl flex items-center justify-center">
                <i data-lucide="file-text" class="w-6 h-6 text-blue-600 dark:text-blue-400"></i>
            </div>
        </div>
    </div>
    
    <div class="bg-white dark:bg-gray-800 rounded-2xl p-6 card-hover border border-gray-100 dark:border-gray-700">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-sm text-gray-500 dark:text-gray-400">Average per Entry</p>
                <p class="text-2xl font-bold text-purple-600 dark:text-purple-400">
                    ₹<?php echo $total_entries > 0 ? number_format($total_amount / $total_entries, 2) : '0.00'; ?>
                </p>
            </div>
            <div class="w-12 h-12 bg-purple-100 dark:bg-purple-900/30 rounded-xl flex items-center justify-center">
                <i data-lucide="calculator" class="w-6 h-6 text-purple-600 dark:text-purple-400"></i>
            </div>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700 p-6 mb-6">
    <form method="GET" class="grid grid-cols-1 sm:grid-cols-4 gap-4 items-end">
        <div>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Member</label>
            <select name="member" class="w-full px-4 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 focus:ring-2 focus:ring-blue-500 outline-none">
                <option value="">All Members</option>
                <?php foreach ($members as $member): ?>
                <option value="<?php echo $member['id']; ?>" <?php echo $filter_member == $member['id'] ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($member['name']); ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Month</label>
            <select name="month" class="w-full px-4 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 focus:ring-2 focus:ring-blue-500 outline-none">
                <option value="">All Months</option>
                <?php for ($i = 1; $i <= 12; $i++): ?>
                <option value="<?php echo $i; ?>" <?php echo $filter_month == $i ? 'selected' : ''; ?>>
                    <?php echo date('F', mktime(0, 0, 0, $i, 1)); ?>
                </option>
                <?php endfor; ?>
            </select>
        </div>
        
        <div>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Year</label>
            <select name="year" class="w-full px-4 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 focus:ring-2 focus:ring-blue-500 outline-none">
                <?php for ($i = date('Y') - 2; $i <= date('Y') + 1; $i++): ?>
                <option value="<?php echo $i; ?>" <?php echo $filter_year == $i ? 'selected' : ''; ?>>
                    <?php echo $i; ?>
                </option>
                <?php endfor; ?>
            </select>
        </div>
        
        <div class="flex gap-2">
            <button type="submit" class="flex-1 px-4 py-2.5 bg-blue-500 text-white rounded-xl hover:bg-blue-600 transition-colors font-medium">
                Filter
            </button>
            <a href="savings_report.php" class="px-4 py-2.5 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 rounded-xl hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                Clear
            </a>
        </div>
    </form>
</div>

<!-- Monthly Summary -->
<?php if (empty($filter_member) && !empty($monthlySummary)): ?>
<div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700 overflow-hidden mb-6">
    <div class="p-6 border-b border-gray-200 dark:border-gray-700">
        <h3 class="text-lg font-semibold text-gray-800 dark:text-white">Monthly Summary</h3>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50 dark:bg-gray-900/50">
                <tr>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Month</th>
                    <th class="px-6 py-4 text-right text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Entries</th>
                    <th class="px-6 py-4 text-right text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Total Amount</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                <?php foreach ($monthlySummary as $summary): ?>
                <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                    <td class="px-6 py-4 font-medium text-gray-800 dark:text-white">
                        <?php echo date('F Y', mktime(0, 0, 0, $summary['month'], 1, $summary['year'])); ?>
                    </td>
                    <td class="px-6 py-4 text-right text-gray-600 dark:text-gray-300">
                        <?php echo $summary['entries']; ?>
                    </td>
                    <td class="px-6 py-4 text-right font-semibold text-green-600 dark:text-green-400">
                        ₹<?php echo number_format($summary['total'], 2); ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<!-- Detailed Report -->
<div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700 overflow-hidden" id="savingsReport">
    <div class="p-6 border-b border-gray-200 dark:border-gray-700 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <h3 class="text-lg font-semibold text-gray-800 dark:text-white">Savings Report</h3>
        <button onclick="downloadPDF()" class="flex items-center gap-2 px-4 py-2 bg-red-500 text-white rounded-lg hover:bg-red-600 transition-colors text-sm font-medium">
            <i data-lucide="file-down" class="w-4 h-4"></i>
            Download PDF
        </button>
    </div>
    
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50 dark:bg-gray-900/50">
                <tr>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Member</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Period</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Payment Date</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Notes</th>
                    <th class="px-6 py-4 text-right text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Amount</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                <?php foreach ($savings as $saving): ?>
                <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors">
                    <td class="px-6 py-4">
                        <p class="font-medium text-gray-800 dark:text-white"><?php echo htmlspecialchars($saving['member_name']); ?></p>
                        <p class="text-sm text-gray-500 dark:text-gray-400"><?php echo $saving['mobile']; ?></p>
                    </td>
                    <td class="px-6 py-4 text-gray-600 dark:text-gray-300">
                        <?php echo date('F Y', mktime(0, 0, 0, $saving['month'], 1, $saving['year'])); ?>
                    </td>
                    <td class="px-6 py-4 text-gray-600 dark:text-gray-300">
                        <?php echo date('M d, Y', strtotime($saving['payment_date'])); ?>
                    </td>
                    <td class="px-6 py-4 text-gray-600 dark:text-gray-300">
                        <?php echo $saving['notes'] ? htmlspecialchars($saving['notes']) : '-'; ?>
                    </td>
                    <td class="px-6 py-4 text-right font-semibold text-green-600 dark:text-green-400">
                        ₹<?php echo number_format($saving['amount'], 2); ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                
                <?php if (empty($savings)): ?>
                <tr>
                    <td colspan="5" class="px-6 py-12 text-center text-gray-500 dark:text-gray-400">
                        No savings records found for the selected filters
                    </td>
                </tr>
                <?php endif; ?>
            </tbody>
            <tfoot class="bg-gray-50 dark:bg-gray-900/50 font-semibold">
                <tr>
                    <td colspan="4" class="px-6 py-4 text-right text-gray-800 dark:text-white">Total:</td>
                    <td class="px-6 py-4 text-right text-green-600 dark:text-green-400">₹<?php echo number_format($total_amount, 2); ?></td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>

<script>
function downloadPDF() {
    const element = document.getElementById('savingsReport');
    const opt = {
        margin: 1,
        filename: 'savings-report-<?php echo date('Y-m-d'); ?>.pdf',
        image: { type: 'jpeg', quality: 0.98 },
        html2canvas: { scale: 2 },
        jsPDF: { unit: 'in', format: 'letter', orientation: 'portrait' }
    };
    
    // Show loading
    showToast('Generating PDF...', 'info');
    
    html2pdf().set(opt).from(element).save().then(() => {
        showToast('PDF downloaded successfully!', 'success');
    }).catch(() => {
        showToast('Failed to generate PDF', 'error');
    });
}
</script>

<?php require_once 'includes/footer.php'; ?>
