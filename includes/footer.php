    </main>
    
    <!-- Footer -->
    <footer class="px-4 lg:px-8 py-4 border-t border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800">
        <div class="flex flex-col sm:flex-row items-center justify-between gap-2 text-sm text-gray-500 dark:text-gray-400">
            <p>&copy; <?php echo date('Y'); ?> E-Bachat. All rights reserved.</p>
            <p>SHG Digital Management System</p>
        </div>
    </footer>
</div>

<script>
    // Initialize Lucide icons
    lucide.createIcons();
    
    // Sidebar toggle for mobile
    function toggleSidebar() {
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('sidebar-overlay');
        
        sidebar.classList.toggle('-translate-x-full');
        overlay.classList.toggle('hidden');
    }
    
    // Dark mode toggle
    function toggleDarkMode() {
        const html = document.documentElement;
        const isDark = html.classList.toggle('dark');
        
        // Save preference to session via AJAX
        fetch('backend/toggle_dark_mode.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'dark_mode=' + (isDark ? '1' : '0')
        });
    }
    
    // Check for saved dark mode preference
    if (localStorage.getItem('darkMode') === 'true' && !document.documentElement.classList.contains('dark')) {
        document.documentElement.classList.add('dark');
    }
    
    // Toast notification function
    function showToast(message, type = 'success') {
        const container = document.getElementById('toast-container');
        const toast = document.createElement('div');
        
        const colors = {
            success: 'bg-green-500',
            error: 'bg-red-500',
            warning: 'bg-yellow-500',
            info: 'bg-blue-500'
        };
        
        const icons = {
            success: 'check-circle',
            error: 'x-circle',
            warning: 'alert-triangle',
            info: 'info'
        };
        
        toast.className = `toast flex items-center gap-3 px-4 py-3 rounded-xl text-white shadow-lg ${colors[type]} min-w-[300px]`;
        toast.innerHTML = `
            <i data-lucide="${icons[type]}" class="w-5 h-5"></i>
            <span class="font-medium">${message}</span>
            <button onclick="this.parentElement.remove()" class="ml-auto">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        `;
        
        container.appendChild(toast);
        lucide.createIcons();
        
        // Auto remove after 5 seconds
        setTimeout(() => {
            toast.style.opacity = '0';
            toast.style.transform = 'translateX(100%)';
            setTimeout(() => toast.remove(), 300);
        }, 5000);
    }
    
    // Show PHP session messages as toasts
    <?php if (isset($_SESSION['success_message'])): ?>
    showToast('<?php echo addslashes($_SESSION['success_message']); ?>', 'success');
    <?php unset($_SESSION['success_message']); ?>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['error_message'])): ?>
    showToast('<?php echo addslashes($_SESSION['error_message']); ?>', 'error');
    <?php unset($_SESSION['error_message']); ?>
    <?php endif; ?>
    
    // Close sidebar on window resize to desktop
    window.addEventListener('resize', () => {
        if (window.innerWidth >= 1024) {
            document.getElementById('sidebar').classList.remove('-translate-x-full');
            document.getElementById('sidebar-overlay').classList.add('hidden');
        }
    });
</script>
</body>
</html>
