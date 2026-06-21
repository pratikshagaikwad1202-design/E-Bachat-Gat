<?php
$page_title = 'Meetings';
require_once 'includes/auth_check.php';
require_once 'includes/db.php';

// Session messages will be shown by footer as toast notifications

// Get all meetings
$stmt = $pdo->query("SELECT m.*, u.username as created_by_name FROM meetings m LEFT JOIN users u ON m.created_by = u.id ORDER BY m.meeting_date DESC");
$meetings = $stmt->fetchAll();

// Get all active members for attendance
$membersStmt = $pdo->query("SELECT id, name, mobile FROM members WHERE status = 'active' ORDER BY name");
$members = $membersStmt->fetchAll();

$totalMembers = count($members);
?>
<?php require_once 'includes/header.php'; ?>
<?php require_once 'includes/sidebar.php'; ?>

<div class="max-w-6xl mx-auto">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <h2 class="text-2xl font-bold text-gray-800 dark:text-white">SHG Meetings</h2>
            <p class="text-gray-500 dark:text-gray-400">Schedule and track meeting attendance</p>
        </div>
        <button onclick="openAddModal()" class="px-4 py-2 bg-gradient-to-r from-blue-500 to-green-500 text-white rounded-xl hover:shadow-lg transition-all flex items-center gap-2">
            <i data-lucide="plus" class="w-5 h-5"></i>
            Schedule Meeting
        </button>
    </div>
    
    <!-- Stats Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
        <div class="bg-white dark:bg-gray-800 rounded-2xl p-5 border border-gray-100 dark:border-gray-700">
            <div class="flex items-center gap-3">
                <div class="w-12 h-12 bg-blue-100 dark:bg-blue-900/30 rounded-xl flex items-center justify-center">
                    <i data-lucide="calendar" class="w-6 h-6 text-blue-600 dark:text-blue-400"></i>
                </div>
                <div>
                    <p class="text-2xl font-bold text-gray-800 dark:text-white"><?php echo count($meetings); ?></p>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Total Meetings</p>
                </div>
            </div>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-2xl p-5 border border-gray-100 dark:border-gray-700">
            <div class="flex items-center gap-3">
                <div class="w-12 h-12 bg-green-100 dark:bg-green-900/30 rounded-xl flex items-center justify-center">
                    <i data-lucide="users" class="w-6 h-6 text-green-600 dark:text-green-400"></i>
                </div>
                <div>
                    <p class="text-2xl font-bold text-gray-800 dark:text-white"><?php echo $totalMembers; ?></p>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Active Members</p>
                </div>
            </div>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-2xl p-5 border border-gray-100 dark:border-gray-700">
            <div class="flex items-center gap-3">
                <div class="w-12 h-12 bg-purple-100 dark:bg-purple-900/30 rounded-xl flex items-center justify-center">
                    <i data-lucide="check-circle" class="w-6 h-6 text-purple-600 dark:text-purple-400"></i>
                </div>
                <div>
                    <p class="text-2xl font-bold text-gray-800 dark:text-white">
                        <?php 
                        $avgAttendance = 0;
                        if (count($meetings) > 0) {
                            $totalPresent = array_sum(array_column($meetings, 'present_count'));
                            $totalAttended = count($meetings) * $totalMembers;
                            $avgAttendance = $totalAttended > 0 ? round(($totalPresent / $totalAttended) * 100) : 0;
                        }
                        echo $avgAttendance . '%';
                        ?>
                    </p>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Avg Attendance</p>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Meetings List -->
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700 overflow-hidden">
        <div class="p-6 border-b border-gray-200 dark:border-gray-700">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white">Meeting History</h3>
        </div>
        <div class="divide-y divide-gray-200 dark:divide-gray-700">
            <?php foreach ($meetings as $meeting): ?>
            <div class="p-6 hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors">
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                    <div class="flex items-start gap-4">
                        <div class="w-14 h-14 bg-gradient-to-br from-blue-500 to-green-500 rounded-2xl flex items-center justify-center text-white font-bold text-lg">
                            <?php echo date('d', strtotime($meeting['meeting_date'])); ?>
                        </div>
                        <div>
                            <h4 class="font-semibold text-gray-800 dark:text-white text-lg">
                                <?php echo htmlspecialchars($meeting['topic'] ?? 'Monthly Meeting'); ?>
                            </h4>
                            <p class="text-sm text-gray-500 dark:text-gray-400">
                                <?php echo date('F Y', strtotime($meeting['meeting_date'])); ?> • 
                                <?php echo date('h:i A', strtotime($meeting['meeting_time'])); ?> • 
                                <?php echo htmlspecialchars($meeting['location']); ?>
                            </p>
                            <p class="text-xs text-gray-400 dark:text-gray-500 mt-1">
                                Created by <?php echo htmlspecialchars($meeting['created_by_name'] ?? 'Admin'); ?>
                            </p>
                        </div>
                    </div>
                    
                    <div class="flex items-center gap-4">
                        <!-- Attendance Bar -->
                        <div class="text-right">
                            <p class="text-sm font-medium text-gray-700 dark:text-gray-300">
                                <?php echo $meeting['present_count']; ?>/<?php echo $totalMembers; ?> Present
                            </p>
                            <div class="w-32 h-2 bg-gray-200 dark:bg-gray-700 rounded-full mt-1 overflow-hidden">
                                <?php 
                                $percent = $totalMembers > 0 ? ($meeting['present_count'] / $totalMembers) * 100 : 0;
                                $color = $percent >= 80 ? 'bg-green-500' : ($percent >= 60 ? 'bg-yellow-500' : 'bg-red-500');
                                ?>
                                <div class="h-full <?php echo $color; ?> rounded-full" style="width: <?php echo $percent; ?>%"></div>
                            </div>
                        </div>
                        
                        <div class="flex gap-2">
                            <a href="meeting_attendance.php?meeting_id=<?php echo $meeting['id']; ?>" 
                               class="px-3 py-2 bg-blue-100 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400 rounded-lg hover:bg-blue-200 dark:hover:bg-blue-900/50 transition-colors flex items-center gap-1">
                                <i data-lucide="clipboard-check" class="w-4 h-4"></i>
                                Attendance
                            </a>
                            <button onclick="viewNotes('<?php echo htmlspecialchars(addslashes($meeting['notes'] ?? 'No notes')); ?>')"
                                    class="px-3 py-2 bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-400 rounded-lg hover:bg-gray-200 dark:hover:bg-gray-600 transition-colors">
                                <i data-lucide="file-text" class="w-4 h-4"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
            
            <?php if (empty($meetings)): ?>
            <div class="p-12 text-center">
                <div class="w-20 h-20 bg-gray-100 dark:bg-gray-700 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i data-lucide="calendar-x" class="w-10 h-10 text-gray-400"></i>
                </div>
                <h3 class="text-lg font-medium text-gray-800 dark:text-white mb-2">No meetings scheduled</h3>
                <p class="text-gray-500 dark:text-gray-400 mb-4">Start by scheduling your first SHG meeting</p>
                <button onclick="openAddModal()" class="px-4 py-2 bg-blue-500 text-white rounded-lg hover:bg-blue-600 transition-colors">
                    Schedule Meeting
                </button>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Add Meeting Modal -->
<div id="addModal" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 hidden items-center justify-center p-4">
    <div class="bg-white dark:bg-gray-800 rounded-2xl max-w-lg w-full max-h-[90vh] overflow-y-auto">
        <div class="p-6 border-b border-gray-200 dark:border-gray-700 flex items-center justify-between">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white">Schedule New Meeting</h3>
            <button onclick="closeAddModal()" class="text-gray-500 hover:text-gray-700">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>
        <form action="backend/add_meeting.php" method="POST" class="p-6 space-y-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Meeting Date *</label>
                <input type="date" name="meeting_date" required 
                       value="<?php echo date('Y-m-d'); ?>"
                       class="w-full px-4 py-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 focus:ring-2 focus:ring-blue-500 outline-none">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Meeting Time</label>
                <input type="time" name="meeting_time" value="10:00"
                       class="w-full px-4 py-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 focus:ring-2 focus:ring-blue-500 outline-none">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Location</label>
                <input type="text" name="location" value="Group Center" placeholder="Meeting location"
                       class="w-full px-4 py-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 focus:ring-2 focus:ring-blue-500 outline-none">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Topic/Agenda</label>
                <input type="text" name="topic" placeholder="Monthly savings meeting"
                       class="w-full px-4 py-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 focus:ring-2 focus:ring-blue-500 outline-none">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Meeting Notes</label>
                <textarea name="notes" rows="3" placeholder="Agenda items, decisions, etc."
                          class="w-full px-4 py-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 focus:ring-2 focus:ring-blue-500 outline-none resize-none"></textarea>
            </div>
            <div class="flex gap-3 pt-4">
                <button type="button" onclick="closeAddModal()" class="flex-1 py-3 border border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-300 rounded-xl hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                    Cancel
                </button>
                <button type="submit" class="flex-1 py-3 bg-gradient-to-r from-blue-500 to-green-500 text-white rounded-xl hover:shadow-lg transition-all">
                    Schedule Meeting
                </button>
            </div>
        </form>
    </div>
</div>

<!-- View Notes Modal -->
<div id="notesModal" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 hidden items-center justify-center p-4">
    <div class="bg-white dark:bg-gray-800 rounded-2xl max-w-lg w-full">
        <div class="p-6 border-b border-gray-200 dark:border-gray-700 flex items-center justify-between">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white">Meeting Notes</h3>
            <button onclick="closeNotesModal()" class="text-gray-500 hover:text-gray-700">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>
        <div class="p-6">
            <p id="notesContent" class="text-gray-700 dark:text-gray-300 whitespace-pre-wrap"></p>
        </div>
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

function viewNotes(notes) {
    document.getElementById('notesContent').textContent = notes;
    document.getElementById('notesModal').classList.remove('hidden');
    document.getElementById('notesModal').classList.add('flex');
}

function closeNotesModal() {
    document.getElementById('notesModal').classList.add('hidden');
    document.getElementById('notesModal').classList.remove('flex');
}

// Close modals on outside click
document.getElementById('addModal').addEventListener('click', function(e) {
    if (e.target === this) closeAddModal();
});
document.getElementById('notesModal').addEventListener('click', function(e) {
    if (e.target === this) closeNotesModal();
});
</script>

<?php require_once 'includes/footer.php'; ?>
