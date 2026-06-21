<?php
$page_title = 'User Management';
require_once 'includes/auth_check.php';

// Admin only page
if ($_SESSION['role'] !== 'admin') {
    $_SESSION['error_message'] = 'Access denied. Admin only.';
    header('Location: dashboard.php');
    exit;
}

// Fallback users data (when DB not available)
$users = [
    [
        'id' => 1,
        'username' => 'admin',
        'role' => 'admin',
        'member_id' => null,
        'member_name' => null,
        'created_at' => date('Y-m-d H:i:s')
    ],
    [
        'id' => 4,
        'username' => 'sakshi',
        'role' => 'member',
        'member_id' => 1,
        'member_name' => 'Sakshi Jaysingpure',
        'created_at' => date('Y-m-d H:i:s')
    ]
];

$members = [
    ['id' => 1, 'name' => 'Sakshi Jaysingpure', 'mobile' => '9876543210']
];

// Count stats
$adminCount = count(array_filter($users, fn($u) => $u['role'] === 'admin'));
$memberCount = count(array_filter($users, fn($u) => $u['role'] === 'member'));

// Try to get real data from DB if available
try {
    require_once 'includes/db.php';
    $usersStmt = $pdo->query("SELECT u.*, m.name as member_name FROM users u LEFT JOIN members m ON u.member_id = m.id ORDER BY u.role, u.created_at DESC");
    $dbUsers = $usersStmt->fetchAll();
    if (!empty($dbUsers)) {
        $users = $dbUsers;
        $adminCount = count(array_filter($users, fn($u) => $u['role'] === 'admin'));
        $memberCount = count(array_filter($users, fn($u) => $u['role'] === 'member'));
    }
    
    $membersStmt = $pdo->query("SELECT id, name, mobile FROM members WHERE status = 'active' ORDER BY name");
    $dbMembers = $membersStmt->fetchAll();
    if (!empty($dbMembers)) {
        $members = $dbMembers;
    }
} catch (Exception $e) {
    // Use fallback data
}

// Session messages will be shown by footer as toast notifications
?>
<?php require_once 'includes/header.php'; ?>
<?php require_once 'includes/sidebar.php'; ?>

<div class="max-w-6xl mx-auto">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <h2 class="text-2xl font-bold text-gray-800 dark:text-white">User Management</h2>
            <p class="text-gray-500 dark:text-gray-400">Manage system users and permissions</p>
        </div>
        <button onclick="openAddModal()" class="px-4 py-2 bg-gradient-to-r from-blue-500 to-green-500 text-white rounded-xl hover:shadow-lg transition-all flex items-center gap-2">
            <i data-lucide="plus" class="w-5 h-5"></i>
            Add User
        </button>
    </div>
    
    <!-- Stats Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
        <div class="bg-white dark:bg-gray-800 rounded-2xl p-5 border border-gray-100 dark:border-gray-700">
            <div class="flex items-center gap-3">
                <div class="w-12 h-12 bg-blue-100 dark:bg-blue-900/30 rounded-xl flex items-center justify-center">
                    <i data-lucide="users" class="w-6 h-6 text-blue-600 dark:text-blue-400"></i>
                </div>
                <div>
                    <p class="text-2xl font-bold text-gray-800 dark:text-white"><?php echo count($users); ?></p>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Total Users</p>
                </div>
            </div>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-2xl p-5 border border-gray-100 dark:border-gray-700">
            <div class="flex items-center gap-3">
                <div class="w-12 h-12 bg-purple-100 dark:bg-purple-900/30 rounded-xl flex items-center justify-center">
                    <i data-lucide="shield" class="w-6 h-6 text-purple-600 dark:text-purple-400"></i>
                </div>
                <div>
                    <p class="text-2xl font-bold text-gray-800 dark:text-white"><?php echo $adminCount; ?></p>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Admins</p>
                </div>
            </div>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-2xl p-5 border border-gray-100 dark:border-gray-700">
            <div class="flex items-center gap-3">
                <div class="w-12 h-12 bg-green-100 dark:bg-green-900/30 rounded-xl flex items-center justify-center">
                    <i data-lucide="user" class="w-6 h-6 text-green-600 dark:text-green-400"></i>
                </div>
                <div>
                    <p class="text-2xl font-bold text-gray-800 dark:text-white"><?php echo $memberCount; ?></p>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Members</p>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Users Table -->
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700 overflow-hidden">
        <div class="p-6 border-b border-gray-200 dark:border-gray-700">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white">All Users</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50 dark:bg-gray-700/50">
                    <tr>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">User</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Role</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Linked Member</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Created</th>
                        <th class="px-6 py-4 text-center text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">View / Delete</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                    <?php foreach ($users as $user): ?>
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors">
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-full bg-gradient-to-br from-blue-500 to-green-500 flex items-center justify-center text-white font-semibold">
                                    <?php echo strtoupper(substr($user['username'], 0, 1)); ?>
                                </div>
                                <div>
                                    <p class="font-medium text-gray-800 dark:text-white"><?php echo htmlspecialchars($user['username']); ?></p>
                                    <p class="text-xs text-gray-500">ID: <?php echo $user['id']; ?></p>
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4">
                            <span class="px-3 py-1 rounded-full text-xs font-medium <?php echo $user['role'] === 'admin' ? 'bg-purple-100 text-purple-600 dark:bg-purple-900/30 dark:text-purple-400' : 'bg-green-100 text-green-600 dark:bg-green-900/30 dark:text-green-400'; ?>">
                                <?php echo ucfirst($user['role']); ?>
                            </span>
                        </td>
                        <td class="px-6 py-4">
                            <?php if ($user['member_name']): ?>
                            <span class="text-sm text-gray-700 dark:text-gray-300"><?php echo htmlspecialchars($user['member_name']); ?></span>
                            <?php else: ?>
                            <span class="text-sm text-gray-400 dark:text-gray-500">Not linked</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-6 py-4">
                            <span class="text-sm text-gray-500 dark:text-gray-400">
                                <?php echo date('M d, Y', strtotime($user['created_at'])); ?>
                            </span>
                        </td>
                        <td class="px-6 py-4 text-center">
                            <div class="flex items-center justify-center gap-2">
                                <a href="user_details.php?id=<?php echo $user['id']; ?>" 
                                   class="p-2 text-blue-500 hover:bg-blue-50 dark:hover:bg-blue-900/20 rounded-lg transition-colors" title="View Details">
                                    <i data-lucide="eye" class="w-4 h-4"></i>
                                </a>
                                <?php if ($user['id'] !== $_SESSION['user_id'] && $user['username'] !== 'admin'): ?>
                                <a href="backend/delete_user.php?id=<?php echo $user['id']; ?>" 
                                   onclick="return confirm('Delete user <?php echo $user['username']; ?>?')"
                                   class="p-2 text-red-500 hover:bg-red-50 dark:hover:bg-red-900/20 rounded-lg transition-colors" title="Delete">
                                    <i data-lucide="trash-2" class="w-4 h-4"></i>
                                </a>
                                <?php else: ?>
                                <span class="text-xs text-gray-400">Protected</span>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add User Modal -->
<div id="addModal" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 hidden items-center justify-center p-4">
    <div class="bg-white dark:bg-gray-800 rounded-2xl max-w-lg w-full max-h-[90vh] overflow-y-auto">
        <div class="p-6 border-b border-gray-200 dark:border-gray-700 flex items-center justify-between">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white">Add New User</h3>
            <button onclick="closeAddModal()" class="text-gray-500 hover:text-gray-700">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>
        <form action="backend/add_user.php" method="POST" class="p-6 space-y-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Username *</label>
                <input type="text" name="username" required placeholder="Enter username"
                       class="w-full px-4 py-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 focus:ring-2 focus:ring-blue-500 outline-none">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Password *</label>
                <input type="password" name="password" required placeholder="Enter password"
                       class="w-full px-4 py-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 focus:ring-2 focus:ring-blue-500 outline-none">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Role *</label>
                <select name="role" required onchange="toggleMemberSelect(this.value)"
                        class="w-full px-4 py-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 focus:ring-2 focus:ring-blue-500 outline-none">
                    <option value="member">Member</option>
                    <option value="admin">Admin</option>
                </select>
            </div>
            <div id="memberSelectDiv">
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Link to Member (Optional)</label>
                <select name="member_id"
                        class="w-full px-4 py-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 focus:ring-2 focus:ring-blue-500 outline-none">
                    <option value="">-- Select Member --</option>
                    <?php foreach ($members as $member): ?>
                    <option value="<?php echo $member['id']; ?>"><?php echo htmlspecialchars($member['name']); ?> (<?php echo $member['mobile']; ?>)</option>
                    <?php endforeach; ?>
                </select>
                <p class="text-xs text-gray-500 mt-1">Link this login to a member profile</p>
            </div>
            <div class="flex gap-3 pt-4">
                <button type="button" onclick="closeAddModal()" class="flex-1 py-3 border border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-300 rounded-xl hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                    Cancel
                </button>
                <button type="submit" class="flex-1 py-3 bg-gradient-to-r from-blue-500 to-green-500 text-white rounded-xl hover:shadow-lg transition-all">
                    Add User
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function openAddModal() {
    document.getElementById('addModal').classList.remove('hidden');
    document.getElementById('addModal').classList.add('flex');
}

function closeAddModal() {
    document.getElementById('addModal').classList.add('hidden');
    document.getElementById('addModal').classList.remove('flex');
}

function toggleMemberSelect(role) {
    const div = document.getElementById('memberSelectDiv');
    if (role === 'admin') {
        div.style.display = 'none';
    } else {
        div.style.display = 'block';
    }
}

document.getElementById('addModal').addEventListener('click', function(e) {
    if (e.target === this) closeAddModal();
});
</script>

<?php require_once 'includes/footer.php'; ?>
