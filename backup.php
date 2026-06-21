<?php
$page_title = 'Backup';
require_once 'includes/auth_check.php';
require_once 'includes/db.php';

// Get database statistics
$tables = ['members', 'savings', 'loans', 'loan_payments', 'users'];
$stats = [];
foreach ($tables as $table) {
    $count = $pdo->query("SELECT COUNT(*) FROM $table")->fetchColumn();
    $stats[$table] = $count;
}
?>
<?php require_once 'includes/header.php'; ?>
<?php require_once 'includes/sidebar.php'; ?>

<div class="max-w-4xl mx-auto">
    <!-- Header -->
    <div class="mb-6">
        <h2 class="text-2xl font-bold text-gray-800 dark:text-white">Database Backup</h2>
        <p class="text-gray-500 dark:text-gray-400">Export and backup your SHG data</p>
    </div>
    
    <!-- Stats Grid -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-4 mb-6">
        <?php foreach ($stats as $table => $count): ?>
        <div class="bg-white dark:bg-gray-800 rounded-xl p-4 border border-gray-100 dark:border-gray-700 text-center">
            <p class="text-2xl font-bold text-blue-600 dark:text-blue-400"><?php echo $count; ?></p>
            <p class="text-sm text-gray-500 dark:text-gray-400 capitalize"><?php echo str_replace('_', ' ', $table); ?></p>
        </div>
        <?php endforeach; ?>
    </div>
    
    <!-- Backup Options -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <!-- SQL Backup -->
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700 p-6">
            <div class="flex items-center gap-4 mb-4">
                <div class="w-12 h-12 bg-blue-100 dark:bg-blue-900/30 rounded-xl flex items-center justify-center">
                    <i data-lucide="database" class="w-6 h-6 text-blue-600 dark:text-blue-400"></i>
                </div>
                <div>
                    <h3 class="font-semibold text-gray-800 dark:text-white">SQL Backup</h3>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Export complete database</p>
                </div>
            </div>
            
            <p class="text-sm text-gray-600 dark:text-gray-400 mb-4">
                Download a complete SQL dump of your database including all tables, records, and structure. This can be used to restore your data on any MySQL server.
            </p>
            
            <a href="backend/backup_db.php?type=sql" class="w-full py-3 px-4 bg-blue-500 text-white rounded-xl hover:bg-blue-600 transition-colors font-medium flex items-center justify-center gap-2">
                <i data-lucide="download" class="w-5 h-5"></i>
                Download SQL Backup
            </a>
        </div>
        
        <!-- CSV Export - Members -->
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700 p-6">
            <div class="flex items-center gap-4 mb-4">
                <div class="w-12 h-12 bg-green-100 dark:bg-green-900/30 rounded-xl flex items-center justify-center">
                    <i data-lucide="users" class="w-6 h-6 text-green-600 dark:text-green-400"></i>
                </div>
                <div>
                    <h3 class="font-semibold text-gray-800 dark:text-white">Export Members</h3>
                    <p class="text-sm text-gray-500 dark:text-gray-400">CSV format</p>
                </div>
            </div>
            
            <p class="text-sm text-gray-600 dark:text-gray-400 mb-4">
                Export member data in CSV format for use in Excel, Google Sheets, or other spreadsheet applications.
            </p>
            
            <a href="backend/backup_db.php?type=csv_members" class="w-full py-3 px-4 bg-green-500 text-white rounded-xl hover:bg-green-600 transition-colors font-medium flex items-center justify-center gap-2">
                <i data-lucide="file-spreadsheet" class="w-5 h-5"></i>
                Download CSV
            </a>
        </div>
        
        <!-- CSV Export - Savings -->
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700 p-6">
            <div class="flex items-center gap-4 mb-4">
                <div class="w-12 h-12 bg-purple-100 dark:bg-purple-900/30 rounded-xl flex items-center justify-center">
                    <i data-lucide="wallet" class="w-6 h-6 text-purple-600 dark:text-purple-400"></i>
                </div>
                <div>
                    <h3 class="font-semibold text-gray-800 dark:text-white">Export Savings</h3>
                    <p class="text-sm text-gray-500 dark:text-gray-400">CSV format</p>
                </div>
            </div>
            
            <p class="text-sm text-gray-600 dark:text-gray-400 mb-4">
                Export all savings records with member details for financial reporting and analysis.
            </p>
            
            <a href="backend/backup_db.php?type=csv_savings" class="w-full py-3 px-4 bg-purple-500 text-white rounded-xl hover:bg-purple-600 transition-colors font-medium flex items-center justify-center gap-2">
                <i data-lucide="file-spreadsheet" class="w-5 h-5"></i>
                Download CSV
            </a>
        </div>
        
        <!-- CSV Export - Loans -->
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700 p-6">
            <div class="flex items-center gap-4 mb-4">
                <div class="w-12 h-12 bg-yellow-100 dark:bg-yellow-900/30 rounded-xl flex items-center justify-center">
                    <i data-lucide="banknote" class="w-6 h-6 text-yellow-600 dark:text-yellow-400"></i>
                </div>
                <div>
                    <h3 class="font-semibold text-gray-800 dark:text-white">Export Loans</h3>
                    <p class="text-sm text-gray-500 dark:text-gray-400">CSV format</p>
                </div>
            </div>
            
            <p class="text-sm text-gray-600 dark:text-gray-400 mb-4">
                Export all loan records including applications, approvals, and payment history.
            </p>
            
            <a href="backend/backup_db.php?type=csv_loans" class="w-full py-3 px-4 bg-yellow-500 text-white rounded-xl hover:bg-yellow-600 transition-colors font-medium flex items-center justify-center gap-2">
                <i data-lucide="file-spreadsheet" class="w-5 h-5"></i>
                Download CSV
            </a>
        </div>
    </div>
    
    <!-- Backup Instructions -->
    <div class="mt-6 bg-blue-50 dark:bg-blue-900/20 rounded-2xl p-6">
        <h3 class="font-semibold text-gray-800 dark:text-white mb-4 flex items-center gap-2">
            <i data-lucide="info" class="w-5 h-5 text-blue-500"></i>
            Backup Instructions
        </h3>
        <ul class="space-y-2 text-sm text-gray-600 dark:text-gray-400">
            <li class="flex items-start gap-2">
                <i data-lucide="check-circle" class="w-4 h-4 text-green-500 mt-0.5 flex-shrink-0"></i>
                <span>Regular backups are recommended to prevent data loss.</span>
            </li>
            <li class="flex items-start gap-2">
                <i data-lucide="check-circle" class="w-4 h-4 text-green-500 mt-0.5 flex-shrink-0"></i>
                <span>SQL backups can be restored using phpMyAdmin or MySQL command line tools.</span>
            </li>
            <li class="flex items-start gap-2">
                <i data-lucide="check-circle" class="w-4 h-4 text-green-500 mt-0.5 flex-shrink-0"></i>
                <span>CSV files can be opened in Excel, Google Sheets, or any spreadsheet software.</span>
            </li>
            <li class="flex items-start gap-2">
                <i data-lucide="check-circle" class="w-4 h-4 text-green-500 mt-0.5 flex-shrink-0"></i>
                <span>Keep your backup files secure and store them in multiple locations.</span>
            </li>
        </ul>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
