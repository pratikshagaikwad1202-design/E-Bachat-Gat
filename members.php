<?php
$page_title = 'Members';
require_once 'includes/auth_check.php';
require_once 'includes/db.php';

// Fetch all members
$stmt = $pdo->query("SELECT * FROM members ORDER BY created_at DESC");
$members = $stmt->fetchAll();

// Calculate statistics
$total_members = count($members);
$active_members = array_filter($members, fn($m) => $m['status'] === 'active');
$active_count = count($active_members);
?>
<?php require_once 'includes/header.php'; ?>
<?php require_once 'includes/sidebar.php'; ?>

<!-- Stats Cards -->
<div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
    <div class="bg-white dark:bg-gray-800 rounded-2xl p-6 card-hover border border-gray-100 dark:border-gray-700">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-sm text-gray-500 dark:text-gray-400">Total Members</p>
                <p class="text-2xl font-bold text-gray-800 dark:text-white"><?php echo $total_members; ?></p>
            </div>
            <div class="w-12 h-12 bg-blue-100 dark:bg-blue-900/30 rounded-xl flex items-center justify-center">
                <i data-lucide="users" class="w-6 h-6 text-blue-600 dark:text-blue-400"></i>
            </div>
        </div>
    </div>
    
    <div class="bg-white dark:bg-gray-800 rounded-2xl p-6 card-hover border border-gray-100 dark:border-gray-700">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-sm text-gray-500 dark:text-gray-400">Active Members</p>
                <p class="text-2xl font-bold text-green-600 dark:text-green-400"><?php echo $active_count; ?></p>
            </div>
            <div class="w-12 h-12 bg-green-100 dark:bg-green-900/30 rounded-xl flex items-center justify-center">
                <i data-lucide="user-check" class="w-6 h-6 text-green-600 dark:text-green-400"></i>
            </div>
        </div>
    </div>
    
    <div class="bg-white dark:bg-gray-800 rounded-2xl p-6 card-hover border border-gray-100 dark:border-gray-700">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-sm text-gray-500 dark:text-gray-400">New This Month</p>
                <p class="text-2xl font-bold text-purple-600 dark:text-purple-400">
                    <?php 
                    $this_month = array_filter($members, function($m) {
                        return date('Y-m', strtotime($m['created_at'])) === date('Y-m');
                    });
                    echo count($this_month);
                    ?>
                </p>
            </div>
            <div class="w-12 h-12 bg-purple-100 dark:bg-purple-900/30 rounded-xl flex items-center justify-center">
                <i data-lucide="user-plus" class="w-6 h-6 text-purple-600 dark:text-purple-400"></i>
            </div>
        </div>
    </div>
</div>

<!-- Members Table Card -->
<div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700 overflow-hidden">
    <!-- Header -->
    <div class="p-6 border-b border-gray-200 dark:border-gray-700 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <h3 class="text-lg font-semibold text-gray-800 dark:text-white">All Members</h3>
        <div class="flex gap-3">
            <div class="relative">
                <i data-lucide="search" class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
                <input 
                    type="text" 
                    id="searchInput"
                    placeholder="Search members..."
                    class="pl-10 pr-4 py-2 rounded-lg border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 text-sm focus:ring-2 focus:ring-blue-500 outline-none w-full sm:w-64"
                    onkeyup="searchMembers()"
                >
            </div>
            <a href="add_member.php" class="flex items-center gap-2 px-4 py-2 bg-gradient-to-r from-blue-500 to-green-500 text-white rounded-lg hover:shadow-lg transition-all text-sm font-medium">
                <i data-lucide="plus" class="w-4 h-4"></i>
                Add Member
            </a>
        </div>
    </div>
    
    <!-- Table -->
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50 dark:bg-gray-900/50">
                <tr>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Member</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Contact</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Join Date</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Status</th>
                    <th class="px-6 py-4 text-right text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody id="membersTableBody" class="divide-y divide-gray-200 dark:divide-gray-700">
                <?php foreach ($members as $member): ?>
                <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors member-row">
                    <td class="px-6 py-4">
                        <div class="flex items-center gap-3">
                            <!-- Thumbnail: 48x60px (maintains 4:5 passport ratio) -->
                            <?php if ($member['photo_path']): ?>
                            <img src="view_image.php?type=photo&id=<?php echo $member['id']; ?>" alt="<?php echo htmlspecialchars($member['name']); ?>" class="w-12 h-[60px] rounded object-cover border border-gray-200 dark:border-gray-600">
                            <?php else: ?>
                            <div class="w-12 h-[60px] rounded bg-gradient-to-br from-blue-500 to-green-500 flex items-center justify-center text-white font-semibold">
                                <?php echo strtoupper(substr($member['name'], 0, 1)); ?>
                            </div>
                            <?php endif; ?>
                            <div>
                                <p class="font-medium text-gray-800 dark:text-white"><?php echo htmlspecialchars($member['name']); ?></p>
                                <p class="text-sm text-gray-500 dark:text-gray-400">ID: <?php echo $member['id']; ?></p>
                            </div>
                        </div>
                    </td>
                    <td class="px-6 py-4">
                        <div class="text-sm">
                            <p class="text-gray-800 dark:text-white"><?php echo htmlspecialchars($member['mobile']); ?></p>
                            <?php if ($member['email']): ?>
                            <p class="text-gray-500 dark:text-gray-400"><?php echo htmlspecialchars($member['email']); ?></p>
                            <?php endif; ?>
                        </div>
                    </td>
                    <td class="px-6 py-4">
                        <span class="text-sm text-gray-600 dark:text-gray-300">
                            <?php echo date('M d, Y', strtotime($member['join_date'])); ?>
                        </span>
                    </td>
                    <td class="px-6 py-4">
                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium <?php echo $member['status'] === 'active' ? 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400' : 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-400'; ?>">
                            <?php echo ucfirst($member['status']); ?>
                        </span>
                    </td>
                    <td class="px-6 py-4 text-right">
                        <div class="flex items-center justify-end gap-2">
                            <a href="member_profile.php?id=<?php echo $member['id']; ?>" class="p-2 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 text-gray-600 dark:text-gray-400 transition-colors" title="View">
                                <i data-lucide="eye" class="w-4 h-4"></i>
                            </a>
                            <a href="edit_member.php?id=<?php echo $member['id']; ?>" class="p-2 rounded-lg hover:bg-blue-50 dark:hover:bg-blue-900/30 text-blue-600 dark:text-blue-400 transition-colors" title="Edit">
                                <i data-lucide="edit" class="w-4 h-4"></i>
                            </a>
                            <button onclick="confirmDelete(<?php echo $member['id']; ?>, '<?php echo addslashes($member['name']); ?>')" class="p-2 rounded-lg hover:bg-red-50 dark:hover:bg-red-900/30 text-red-600 dark:text-red-400 transition-colors" title="Delete">
                                <i data-lucide="trash-2" class="w-4 h-4"></i>
                            </button>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                
                <?php if (empty($members)): ?>
                <tr>
                    <td colspan="5" class="px-6 py-12 text-center">
                        <div class="flex flex-col items-center gap-3">
                            <div class="w-16 h-16 bg-gray-100 dark:bg-gray-800 rounded-full flex items-center justify-center">
                                <i data-lucide="users" class="w-8 h-8 text-gray-400"></i>
                            </div>
                            <p class="text-gray-500 dark:text-gray-400">No members found</p>
                            <a href="add_member.php" class="text-blue-600 hover:text-blue-700 font-medium">Add your first member</a>
                        </div>
                    </td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div id="deleteModal" class="fixed inset-0 bg-black/50 z-50 hidden items-center justify-center">
    <div class="bg-white dark:bg-gray-800 rounded-2xl p-6 max-w-sm mx-4 shadow-2xl">
        <div class="flex items-center gap-3 mb-4">
            <div class="w-12 h-12 bg-red-100 dark:bg-red-900/30 rounded-full flex items-center justify-center">
                <i data-lucide="alert-triangle" class="w-6 h-6 text-red-600 dark:text-red-400"></i>
            </div>
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white">Confirm Delete</h3>
        </div>
        <p class="text-gray-600 dark:text-gray-400 mb-6">Are you sure you want to delete member <span id="deleteMemberName" class="font-semibold"></span>? This action cannot be undone.</p>
        <div class="flex gap-3">
            <button onclick="closeDeleteModal()" class="flex-1 px-4 py-2 rounded-lg border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">Cancel</button>
            <a id="confirmDeleteBtn" href="#" class="flex-1 px-4 py-2 rounded-lg bg-red-600 text-white hover:bg-red-700 transition-colors text-center">Delete</a>
        </div>
    </div>
</div>

<script>
function searchMembers() {
    const input = document.getElementById('searchInput');
    const filter = input.value.toLowerCase();
    const rows = document.querySelectorAll('.member-row');
    
    rows.forEach(row => {
        const name = row.querySelector('td:first-child').textContent.toLowerCase();
        const mobile = row.querySelector('td:nth-child(2)').textContent.toLowerCase();
        
        if (name.includes(filter) || mobile.includes(filter)) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
}

function confirmDelete(id, name) {
    document.getElementById('deleteMemberName').textContent = name;
    document.getElementById('confirmDeleteBtn').href = 'backend/delete_member.php?id=' + id;
    document.getElementById('deleteModal').classList.remove('hidden');
    document.getElementById('deleteModal').classList.add('flex');
}

function closeDeleteModal() {
    document.getElementById('deleteModal').classList.add('hidden');
    document.getElementById('deleteModal').classList.remove('flex');
}

// Close modal on outside click
document.getElementById('deleteModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeDeleteModal();
    }
});
</script>

<?php require_once 'includes/footer.php'; ?>
