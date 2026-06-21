<?php
$page_title = 'My Meetings';
require_once 'includes/auth_check.php';
require_once 'includes/db.php';

// Member only page
if ($_SESSION['role'] !== 'member') {
    header('Location: dashboard.php');
    exit;
}

$member_id = $_SESSION['member_id'];

// Get member's attendance records with meeting details
$attendanceStmt = $pdo->prepare("SELECT ma.*, m.meeting_date, m.meeting_time, m.location, m.topic, m.notes 
    FROM meeting_attendance ma 
    JOIN meetings m ON ma.meeting_id = m.id 
    WHERE ma.member_id = ? 
    ORDER BY m.meeting_date DESC");
$attendanceStmt->execute([$member_id]);
$attendance = $attendanceStmt->fetchAll();

// Calculate stats
$totalMeetings = count($attendance);
$presentCount = count(array_filter($attendance, fn($a) => $a['status'] === 'present'));
$absentCount = $totalMeetings - $presentCount;
$attendanceRate = $totalMeetings > 0 ? round(($presentCount / $totalMeetings) * 100) : 0;

$error_message = $_SESSION['error_message'] ?? '';
$success_message = $_SESSION['success_message'] ?? '';
unset($_SESSION['error_message']);
unset($_SESSION['success_message']);
?>
<?php require_once 'includes/header.php'; ?>
<?php require_once 'includes/sidebar.php'; ?>

<div class="max-w-4xl mx-auto">
    <!-- Header -->
    <div class="mb-6">
        <h2 class="text-2xl font-bold text-gray-800 dark:text-white">My Meeting Attendance</h2>
        <p class="text-gray-500 dark:text-gray-400">Track your SHG meeting participation</p>
    </div>
    
    <!-- Stats Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-4 gap-4 mb-6">
        <div class="bg-white dark:bg-gray-800 rounded-2xl p-5 border border-gray-100 dark:border-gray-700 text-center">
            <p class="text-3xl font-bold text-blue-600 dark:text-blue-400"><?php echo $totalMeetings; ?></p>
            <p class="text-sm text-gray-500 dark:text-gray-400">Total Meetings</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-2xl p-5 border border-gray-100 dark:border-gray-700 text-center">
            <p class="text-3xl font-bold text-green-600 dark:text-green-400"><?php echo $presentCount; ?></p>
            <p class="text-sm text-gray-500 dark:text-gray-400">Present</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-2xl p-5 border border-gray-100 dark:border-gray-700 text-center">
            <p class="text-3xl font-bold text-red-600 dark:text-red-400"><?php echo $absentCount; ?></p>
            <p class="text-sm text-gray-500 dark:text-gray-400">Absent</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-2xl p-5 border border-gray-100 dark:border-gray-700 text-center">
            <p class="text-3xl font-bold text-purple-600 dark:text-purple-400"><?php echo $attendanceRate; ?>%</p>
            <p class="text-sm text-gray-500 dark:text-gray-400">Attendance Rate</p>
        </div>
    </div>
    
    <!-- Attendance History -->
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700 overflow-hidden">
        <div class="p-6 border-b border-gray-200 dark:border-gray-700">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white">Meeting History</h3>
        </div>
        <div class="divide-y divide-gray-200 dark:divide-gray-700">
            <?php foreach ($attendance as $record): ?>
            <div class="p-4 flex items-center justify-between hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors">
                <div class="flex items-center gap-4">
                    <div class="w-12 h-12 rounded-xl flex items-center justify-center <?php echo $record['status'] === 'present' ? 'bg-green-100 dark:bg-green-900/30' : 'bg-red-100 dark:bg-red-900/30'; ?>">
                        <i data-lucide="<?php echo $record['status'] === 'present' ? 'check' : 'x'; ?>" class="w-6 h-6 <?php echo $record['status'] === 'present' ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400'; ?>"></i>
                    </div>
                    <div>
                        <h4 class="font-medium text-gray-800 dark:text-white"><?php echo htmlspecialchars($record['topic'] ?? 'Monthly Meeting'); ?></h4>
                        <p class="text-sm text-gray-500 dark:text-gray-400">
                            <?php echo date('d M Y', strtotime($record['meeting_date'])); ?> • 
                            <?php echo date('h:i A', strtotime($record['meeting_time'])); ?> • 
                            <?php echo htmlspecialchars($record['location']); ?>
                        </p>
                        <?php if ($record['notes']): ?>
                        <p class="text-xs text-gray-400 dark:text-gray-500 mt-1"><?php echo htmlspecialchars($record['notes']); ?></p>
                        <?php endif; ?>
                    </div>
                </div>
                <span class="px-3 py-1 rounded-full text-xs font-medium <?php echo $record['status'] === 'present' ? 'bg-green-100 text-green-600 dark:bg-green-900/30 dark:text-green-400' : 'bg-red-100 text-red-600 dark:bg-red-900/30 dark:text-red-400'; ?>">
                    <?php echo ucfirst($record['status']); ?>
                </span>
            </div>
            <?php endforeach; ?>
            
            <?php if (empty($attendance)): ?>
            <div class="p-12 text-center">
                <div class="w-20 h-20 bg-gray-100 dark:bg-gray-700 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i data-lucide="calendar-x" class="w-10 h-10 text-gray-400"></i>
                </div>
                <h3 class="text-lg font-medium text-gray-800 dark:text-white mb-2">No meeting records</h3>
                <p class="text-gray-500 dark:text-gray-400">Your attendance will appear here once meetings are scheduled</p>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
