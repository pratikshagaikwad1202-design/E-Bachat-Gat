<?php
$page_title = 'Edit Profile';
require_once 'includes/auth_check.php';
require_once 'includes/db.php';

// Member only page
if ($_SESSION['role'] !== 'member') {
    header('Location: dashboard.php');
    exit;
}

$member_id = $_SESSION['member_id'];
$user_id = $_SESSION['user_id'];

// Get member details
$memberStmt = $pdo->prepare("SELECT * FROM members WHERE id = ?");
$memberStmt->execute([$member_id]);
$member = $memberStmt->fetch();

if (!$member) {
    $_SESSION['error_message'] = 'Member not found';
    header('Location: member_dashboard.php');
    exit;
}

$error_message = $_SESSION['error_message'] ?? '';
$success_message = $_SESSION['success_message'] ?? '';
unset($_SESSION['error_message']);
unset($_SESSION['success_message']);
?>
<?php require_once 'includes/header.php'; ?>
<?php require_once 'includes/sidebar.php'; ?>

<div class="max-w-2xl mx-auto">
    <!-- Header -->
    <div class="flex items-center gap-4 mb-6">
        <a href="member_profile.php" class="p-2 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 text-gray-600 dark:text-gray-400 transition-colors">
            <i data-lucide="arrow-left" class="w-5 h-5"></i>
        </a>
        <h2 class="text-2xl font-bold text-gray-800 dark:text-white">Edit Profile</h2>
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
    
    <!-- Profile Form -->
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700 overflow-hidden">
        <div class="p-6 border-b border-gray-200 dark:border-gray-700">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white">Personal Information</h3>
        </div>
        
        <form action="backend/update_profile.php" method="POST" enctype="multipart/form-data" class="p-6 space-y-5">
            <input type="hidden" name="member_id" value="<?php echo $member_id; ?>">
            
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Full Name</label>
                <input type="text" name="name" value="<?php echo htmlspecialchars($member['name']); ?>" required
                       class="w-full px-4 py-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 focus:ring-2 focus:ring-blue-500 outline-none">
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Mobile Number</label>
                <input type="tel" name="mobile" value="<?php echo htmlspecialchars($member['mobile']); ?>" required
                       class="w-full px-4 py-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 focus:ring-2 focus:ring-blue-500 outline-none">
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Email</label>
                <input type="email" name="email" value="<?php echo htmlspecialchars($member['email'] ?? ''); ?>"
                       class="w-full px-4 py-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 focus:ring-2 focus:ring-blue-500 outline-none">
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Address</label>
                <textarea name="address" rows="3"
                          class="w-full px-4 py-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 focus:ring-2 focus:ring-blue-500 outline-none resize-none"><?php echo htmlspecialchars($member['address'] ?? ''); ?></textarea>
            </div>
            
            <!-- Photo Upload -->
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Photo <span class="text-xs text-gray-400">(Passport size: 35x45mm ratio)</span></label>
                <?php if ($member['photo_path']): ?>
                <div class="mb-3 p-3 bg-gray-50 dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-700 inline-block">
                    <img src="view_image.php?type=photo&id=<?php echo $member_id; ?>" alt="Current Photo" class="w-[100px] h-[125px] object-cover rounded-lg shadow-sm">
                    <p class="text-xs text-gray-500 mt-2 text-center">Current Photo</p>
                </div>
                <?php else: ?>
                <div class="mb-3 p-3 bg-gray-50 dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-700 inline-block">
                    <div class="w-[100px] h-[125px] bg-gradient-to-br from-gray-200 to-gray-300 dark:from-gray-700 dark:to-gray-800 rounded-lg flex items-center justify-center">
                        <i data-lucide="user" class="w-8 h-8 text-gray-400"></i>
                    </div>
                    <p class="text-xs text-gray-500 mt-2 text-center">No photo uploaded</p>
                </div>
                <?php endif; ?>
                <input type="file" name="photo" accept="image/*"
                       class="w-full px-4 py-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 focus:ring-2 focus:ring-blue-500 outline-none">
                <p class="text-xs text-gray-500 mt-1">Upload new photo to replace (JPG, PNG, max 2MB)</p>
            </div>
            
            <!-- Signature Upload -->
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Signature <span class="text-xs text-gray-400">(Standard: 200x80px)</span></label>
                <?php if ($member['signature_path']): ?>
                <div class="mb-3 p-3 bg-gray-50 dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-700">
                    <img src="view_image.php?type=signature&id=<?php echo $member_id; ?>" alt="Current Signature" class="w-[200px] h-[60px] object-contain mx-auto">
                    <p class="text-xs text-gray-500 mt-2 text-center">Current Signature</p>
                </div>
                <?php else: ?>
                <div class="mb-3 p-3 bg-gray-50 dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-700" style="height: 80px;">
                    <p class="text-center text-gray-400 text-sm italic">No signature uploaded</p>
                </div>
                <?php endif; ?>
                <input type="file" name="signature" accept="image/*"
                       class="w-full px-4 py-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 focus:ring-2 focus:ring-blue-500 outline-none">
                <p class="text-xs text-gray-500 mt-1">Upload clear signature on white background (JPG, PNG, max 1MB)</p>
            </div>
            
            <div class="pt-4 border-t border-gray-200 dark:border-gray-700">
                <h4 class="text-sm font-semibold text-gray-800 dark:text-white mb-4">Change Password</h4>
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Current Password</label>
                        <input type="password" name="current_password" placeholder="Enter current password"
                               class="w-full px-4 py-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 focus:ring-2 focus:ring-blue-500 outline-none">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">New Password</label>
                        <input type="password" name="new_password" placeholder="Enter new password (min 6 chars)"
                               class="w-full px-4 py-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 focus:ring-2 focus:ring-blue-500 outline-none">
                    </div>
                </div>
            </div>
            
            <div class="flex gap-3 pt-4">
                <a href="member_profile.php" class="flex-1 py-3 text-center border border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-300 rounded-xl hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                    Cancel
                </a>
                <button type="submit" class="flex-1 py-3 bg-gradient-to-r from-blue-500 to-green-500 text-white rounded-xl hover:shadow-lg transition-all">
                    Save Changes
                </button>
            </div>
        </form>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
