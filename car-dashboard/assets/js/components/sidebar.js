document.addEventListener('DOMContentLoaded', function() {
    // Get sidebar elements
    const sidebar = document.querySelector('.sidebar');
    const mainContent = document.querySelector('.main-content');
    const toggleSidebarBtns = document.querySelectorAll('.toggle-sidebar');
    const collapseSidebarBtn = document.getElementById('collapse-sidebar');

    // Remove the overlay element completely
    const sidebarOverlay = document.querySelector('.sidebar-overlay');
    if (sidebarOverlay) {
        sidebarOverlay.parentNode.removeChild(sidebarOverlay);
    }

    // Function to toggle sidebar on mobile
    function toggleSidebar() {
        sidebar.classList.toggle('active');

        // Toggle body scroll lock
        if (sidebar.classList.contains('active')) {
            document.body.classList.add('sidebar-open');
        } else {
            document.body.classList.remove('sidebar-open');
        }
    }

    // Function to collapse sidebar on desktop
    function collapseSidebar() {
        sidebar.classList.toggle('collapsed');
        mainContent.classList.toggle('expanded');

        // Save state to localStorage
        localStorage.setItem('sidebarCollapsed', sidebar.classList.contains('collapsed'));

        // Update button title
        if (collapseSidebarBtn) {
            const isCollapsed = sidebar.classList.contains('collapsed');
            collapseSidebarBtn.title = isCollapsed ? 'Expand Sidebar' : 'Collapse Sidebar';
        }
    }

    // Add click event to all mobile toggle buttons
    toggleSidebarBtns.forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            toggleSidebar();
        });
    });

    // Add click event to desktop collapse button
    if (collapseSidebarBtn) {
        collapseSidebarBtn.addEventListener('click', function(e) {
            e.preventDefault();
            collapseSidebar();
        });
    }

    // Close sidebar when clicking outside of it (mobile only)
    document.addEventListener('click', function(e) {
        // Only on mobile
        if (window.innerWidth <= 767.98) {
            // Check if sidebar is open and click is outside sidebar
            if (sidebar.classList.contains('active') && 
                !sidebar.contains(e.target) && 
                !Array.from(toggleSidebarBtns).some(btn => btn.contains(e.target))) {
                toggleSidebar();
            }
        }
    });

    // Close sidebar when pressing escape key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && sidebar.classList.contains('active')) {
            toggleSidebar();
        }
    });

    // Handle window resize
    window.addEventListener('resize', function() {
        if (window.innerWidth > 767.98 && sidebar.classList.contains('active')) {
            sidebar.classList.remove('active');
            document.body.classList.remove('sidebar-open');
        }
    });

    // Check localStorage for saved sidebar state (desktop only)
    if (window.innerWidth >= 768) {
        const sidebarCollapsed = localStorage.getItem('sidebarCollapsed') === 'true';
        if (sidebarCollapsed) {
            sidebar.classList.add('collapsed');
            mainContent.classList.add('expanded');
            if (collapseSidebarBtn) {
                collapseSidebarBtn.title = 'Expand Sidebar';
            }
        }
    }

    // Keyboard shortcut for sidebar collapse (Ctrl/Cmd + B) - desktop only
    document.addEventListener('keydown', function(e) {
        if ((e.ctrlKey || e.metaKey) && e.key === 'b' && window.innerWidth >= 768) {
            e.preventDefault();
            collapseSidebar();
        }
    });
});
