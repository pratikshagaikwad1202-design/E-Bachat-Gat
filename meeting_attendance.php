<?php
$page_title = 'Meeting Attendance';
require_once 'includes/auth_check.php';
require_once 'includes/db.php';

$meeting_id = $_GET['meeting_id'] ?? 0;

if (!$meeting_id) {
    $_SESSION['error_message'] = 'Meeting ID is required';
    header('Location: meetings.php');
    exit;
}

// Get meeting details
$meetingStmt = $pdo->prepare("SELECT * FROM meetings WHERE id = ?");
$meetingStmt->execute([$meeting_id]);
$meeting = $meetingStmt->fetch();

if (!$meeting) {
    $_SESSION['error_message'] = 'Meeting not found';
    header('Location: meetings.php');
    exit;
}

// Get all active members
$membersStmt = $pdo->query("SELECT id, name, mobile FROM members WHERE status = 'active' ORDER BY name");
$members = $membersStmt->fetchAll();

// Get existing attendance records
$attendanceStmt = $pdo->prepare("SELECT * FROM meeting_attendance WHERE meeting_id = ?");
$attendanceStmt->execute([$meeting_id]);
$attendance = $attendanceStmt->fetchAll(PDO::FETCH_KEY_PAIR);

$presentCount = count(array_filter($attendance, fn($a) => $a === 'present'));
$totalMembers = count($members);
?>
<?php require_once 'includes/header.php'; ?>
<?php require_once 'includes/sidebar.php'; ?>

<div class="max-w-4xl mx-auto">
    <!-- Header -->
    <div class="flex items-center gap-4 mb-6">
        <a href="meetings.php" class="p-2 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 text-gray-600 dark:text-gray-400 transition-colors">
            <i data-lucide="arrow-left" class="w-5 h-5"></i>
        </a>
        <div>
            <h2 class="text-2xl font-bold text-gray-800 dark:text-white">Meeting Attendance</h2>
            <p class="text-gray-500 dark:text-gray-400"><?php echo date('d M Y', strtotime($meeting['meeting_date'])); ?> • <?php echo htmlspecialchars($meeting['topic'] ?? 'Monthly Meeting'); ?></p>
        </div>
    </div>
    
    <!-- Progress Card -->
    <div class="bg-white dark:bg-gray-800 rounded-2xl p-6 border border-gray-100 dark:border-gray-700 mb-6">
        <div class="flex items-center justify-between mb-4">
            <div>
                <p class="text-sm text-gray-500 dark:text-gray-400">Attendance Progress</p>
                <p class="text-2xl font-bold text-gray-800 dark:text-white">
                    <?php echo $presentCount; ?>/<?php echo $totalMembers; ?> Members Present
                </p>
            </div>
            <div class="text-right">
                <p class="text-3xl font-bold text-blue-600 dark:text-blue-400">
                    <?php echo $totalMembers > 0 ? round(($presentCount / $totalMembers) * 100) : 0; ?>%
                </p>
            </div>
        </div>
        <div class="w-full h-4 bg-gray-200 dark:bg-gray-700 rounded-full overflow-hidden">
            <div class="h-full bg-gradient-to-r from-blue-500 to-green-500 rounded-full transition-all" 
                 style="width: <?php echo $totalMembers > 0 ? ($presentCount / $totalMembers) * 100 : 0; ?>%"></div>
        </div>
    </div>
    
    <!-- Attendance Form -->
    <form action="backend/save_attendance.php" method="POST" class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700 overflow-hidden">
        <div class="p-6 border-b border-gray-200 dark:border-gray-700 flex items-center justify-between">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white">Mark Attendance</h3>
            <div class="flex gap-2">
                <button type="button" onclick="markAllPresent()" class="px-3 py-1.5 text-sm bg-green-100 dark:bg-green-900/30 text-green-600 dark:text-green-400 rounded-lg hover:bg-green-200 transition-colors">
                    Mark All Present
                </button>
                <button type="button" onclick="markAllAbsent()" class="px-3 py-1.5 text-sm bg-red-100 dark:bg-red-900/30 text-red-600 dark:text-red-400 rounded-lg hover:bg-red-200 transition-colors">
                    Mark All Absent
                </button>
            </div>
        </div>
        
        <input type="hidden" name="meeting_id" value="<?php echo $meeting_id; ?>">
        
        <div class="divide-y divide-gray-200 dark:divide-gray-700">
            <?php foreach ($members as $index => $member): 
                $currentStatus = $attendance[$member['id']] ?? '';
            ?>
            <div class="p-4 flex items-center justify-between hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors">
                <div class="flex items-center gap-4">
                    <span class="w-8 h-8 bg-gray-100 dark:bg-gray-700 rounded-full flex items-center justify-center text-sm font-medium text-gray-600 dark:text-gray-400">
                        <?php echo $index + 1; ?>
                    </span>
                    <div>
                        <p class="font-medium text-gray-800 dark:text-white"><?php echo htmlspecialchars($member['name']); ?></p>
                        <p class="text-sm text-gray-500 dark:text-gray-400"><?php echo $member['mobile']; ?></p>
                    </div>
                </div>
                
                <div class="flex items-center gap-3">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="radio" name="attendance[<?php echo $member['id']; ?>]" value="present" 
                               <?php echo $currentStatus === 'present' ? 'checked' : ''; ?>
                               class="w-4 h-4 text-green-500 focus:ring-green-500">
                        <span class="text-sm text-green-600 dark:text-green-400 font-medium">Present</span>
                    </label>
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="radio" name="attendance[<?php echo $member['id']; ?>]" value="absent" 
                               <?php echo $currentStatus === 'absent' ? 'checked' : ''; ?>
                               class="w-4 h-4 text-red-500 focus:ring-red-500">
                        <span class="text-sm text-red-600 dark:text-red-400 font-medium">Absent</span>
                    </label>
                    <?php if ($currentStatus): ?>
                    <span class="text-xs px-2 py-1 rounded-full <?php echo $currentStatus === 'present' ? 'bg-green-100 text-green-600' : 'bg-red-100 text-red-600'; ?>">
                        Saved
                    </span>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        
        <div class="p-6 border-t border-gray-200 dark:border-gray-700">
            <button type="submit" class="w-full py-3 bg-gradient-to-r from-blue-500 to-green-500 text-white font-semibold rounded-xl hover:shadow-lg transition-all flex items-center justify-center gap-2">
                <i data-lucide="save" class="w-5 h-5"></i>
                Save Attendance
            </button>
        </div>
    </form>
</div>

<script>
function markAllPresent() {
    document.querySelectorAll('input[type="radio"][value="present"]').forEach(radio => {
        radio.checked = true;
    });
}

function markAllAbsent() {
    document.querySelectorAll('input[type="radio"][value="absent"]').forEach(radio => {
        radio.checked = true;
    });
}
</script>

<?php require_once 'includes/footer.php'; ?>
