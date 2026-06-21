<?php
$page_title = 'Edit Member';
require_once 'includes/auth_check.php';
require_once 'includes/db.php';

// Get member ID
$member_id = $_GET['id'] ?? 0;

if (!$member_id) {
    $_SESSION['error_message'] = 'Member ID is required';
    header('Location: members.php');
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
?>
<?php require_once 'includes/header.php'; ?>
<?php require_once 'includes/sidebar.php'; ?>

<div class="max-w-4xl mx-auto">
    <!-- Header -->
    <div class="flex items-center gap-4 mb-6">
        <a href="members.php" class="p-2 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 text-gray-600 dark:text-gray-400 transition-colors">
            <i data-lucide="arrow-left" class="w-5 h-5"></i>
        </a>
        <h2 class="text-2xl font-bold text-gray-800 dark:text-white">Edit Member</h2>
    </div>
    
    <!-- Form Card -->
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700 overflow-hidden">
        <form action="backend/update_member.php" method="POST" enctype="multipart/form-data" class="p-6 lg:p-8 space-y-6">
            <input type="hidden" name="member_id" value="<?php echo $member['id']; ?>">
            
            <!-- Personal Information -->
            <div>
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4 flex items-center gap-2">
                    <i data-lucide="user" class="w-5 h-5 text-blue-500"></i>
                    Personal Information
                </h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Full Name <span class="text-red-500">*</span>
                        </label>
                        <input 
                            type="text" 
                            name="name" 
                            required
                            value="<?php echo htmlspecialchars($member['name']); ?>"
                            class="w-full px-4 py-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 focus:ring-2 focus:ring-blue-500 outline-none"
                            placeholder="Enter full name"
                        >
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Mobile Number <span class="text-red-500">*</span>
                        </label>
                        <input 
                            type="tel" 
                            name="mobile" 
                            required
                            pattern="[0-9]{10}"
                            value="<?php echo htmlspecialchars($member['mobile']); ?>"
                            class="w-full px-4 py-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 focus:ring-2 focus:ring-blue-500 outline-none"
                            placeholder="10 digit mobile number"
                        >
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Email Address
                        </label>
                        <input 
                            type="email" 
                            name="email"
                            value="<?php echo htmlspecialchars($member['email'] ?? ''); ?>"
                            class="w-full px-4 py-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 focus:ring-2 focus:ring-blue-500 outline-none"
                            placeholder="email@example.com"
                        >
                    </div>
                    
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Address
                        </label>
                        <textarea 
                            name="address" 
                            rows="3"
                            class="w-full px-4 py-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 focus:ring-2 focus:ring-blue-500 outline-none resize-none"
                            placeholder="Enter full address"
                        ><?php echo htmlspecialchars($member['address'] ?? ''); ?></textarea>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Join Date <span class="text-red-500">*</span>
                        </label>
                        <input 
                            type="date" 
                            name="join_date" 
                            required
                            value="<?php echo $member['join_date']; ?>"
                            class="w-full px-4 py-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 focus:ring-2 focus:ring-blue-500 outline-none"
                        >
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Status
                        </label>
                        <select 
                            name="status"
                            class="w-full px-4 py-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 focus:ring-2 focus:ring-blue-500 outline-none"
                        >
                            <option value="active" <?php echo $member['status'] === 'active' ? 'selected' : ''; ?>>Active</option>
                            <option value="inactive" <?php echo $member['status'] === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                        </select>
                    </div>
                </div>
            </div>
            
            <!-- Document Uploads -->
            <div class="pt-6 border-t border-gray-200 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4 flex items-center gap-2">
                    <i data-lucide="file-image" class="w-5 h-5 text-green-500"></i>
                    Documents
                </h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Photo
                        </label>
                        <div class="relative">
                            <input 
                                type="file" 
                                name="photo" 
                                id="photoInput"
                                accept="image/*"
                                onchange="previewImage(this, 'photoPreview')"
                                class="hidden"
                            >
                            <label for="photoInput" class="flex flex-col items-center justify-center w-full h-32 border-2 border-dashed border-gray-300 dark:border-gray-600 rounded-xl cursor-pointer hover:border-blue-500 dark:hover:border-blue-400 transition-colors bg-gray-50 dark:bg-gray-900 overflow-hidden">
                                <?php if ($member['photo_path']): ?>
                                <img id="photoPreview" src="<?php echo $member['photo_path']; ?>" class="w-full h-full object-cover rounded-xl" />
                                <div id="photoPlaceholder" class="hidden flex flex-col items-center">
                                    <i data-lucide="camera" class="w-8 h-8 text-gray-400 mb-2"></i>
                                    <span class="text-sm text-gray-500 dark:text-gray-400">Click to change photo</span>
                                </div>
                                <?php else: ?>
                                <img id="photoPreview" class="hidden w-full h-full object-cover rounded-xl" />
                                <div id="photoPlaceholder" class="flex flex-col items-center">
                                    <i data-lucide="camera" class="w-8 h-8 text-gray-400 mb-2"></i>
                                    <span class="text-sm text-gray-500 dark:text-gray-400">Click to upload photo</span>
                                </div>
                                <?php endif; ?>
                            </label>
                        </div>
                        <?php if ($member['photo_path']): ?>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Current: <?php echo basename($member['photo_path']); ?></p>
                        <?php endif; ?>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Signature
                        </label>
                        <div class="relative">
                            <input 
                                type="file" 
                                name="signature" 
                                id="signatureInput"
                                accept="image/*"
                                onchange="previewImage(this, 'signaturePreview')"
                                class="hidden"
                            >
                            <label for="signatureInput" class="flex flex-col items-center justify-center w-full h-32 border-2 border-dashed border-gray-300 dark:border-gray-600 rounded-xl cursor-pointer hover:border-blue-500 dark:hover:border-blue-400 transition-colors bg-gray-50 dark:bg-gray-900 overflow-hidden">
                                <?php if ($member['signature_path']): ?>
                                <img id="signaturePreview" src="<?php echo $member['signature_path']; ?>" class="w-full h-full object-cover rounded-xl" />
                                <div id="signaturePlaceholder" class="hidden flex flex-col items-center">
                                    <i data-lucide="pen-tool" class="w-8 h-8 text-gray-400 mb-2"></i>
                                    <span class="text-sm text-gray-500 dark:text-gray-400">Click to change signature</span>
                                </div>
                                <?php else: ?>
                                <img id="signaturePreview" class="hidden w-full h-full object-cover rounded-xl" />
                                <div id="signaturePlaceholder" class="flex flex-col items-center">
                                    <i data-lucide="pen-tool" class="w-8 h-8 text-gray-400 mb-2"></i>
                                    <span class="text-sm text-gray-500 dark:text-gray-400">Click to upload signature</span>
                                </div>
                                <?php endif; ?>
                            </label>
                        </div>
                        <?php if ($member['signature_path']): ?>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Current: <?php echo basename($member['signature_path']); ?></p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- Action Buttons -->
            <div class="pt-6 border-t border-gray-200 dark:border-gray-700 flex gap-4">
                <button type="submit" class="flex-1 sm:flex-none px-8 py-3 bg-gradient-to-r from-blue-500 to-green-500 text-white font-semibold rounded-xl hover:shadow-lg transition-all flex items-center justify-center gap-2">
                    <i data-lucide="save" class="w-5 h-5"></i>
                    Update Member
                </button>
                <a href="members.php" class="flex-1 sm:flex-none px-8 py-3 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 font-medium rounded-xl hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors flex items-center justify-center gap-2">
                    <i data-lucide="x" class="w-5 h-5"></i>
                    Cancel
                </a>
            </div>
        </form>
    </div>
</div>

<script>
function previewImage(input, previewId) {
    const preview = document.getElementById(previewId);
    const placeholder = document.getElementById(previewId.replace('Preview', 'Placeholder'));
    
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        
        reader.onload = function(e) {
            preview.src = e.target.result;
            preview.classList.remove('hidden');
            if (placeholder) placeholder.classList.add('hidden');
        }
        
        reader.readAsDataURL(input.files[0]);
    }
}
</script>

<?php require_once 'includes/footer.php'; ?>
