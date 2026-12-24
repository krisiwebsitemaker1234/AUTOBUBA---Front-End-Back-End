    // Update date and time in real-time
    function updateDateTime() {
        const now = new Date();
        const dateElement = document.getElementById('current-date');
        const timeElement = document.getElementById('current-time');
        const mobileDateElement = document.getElementById('mobile-current-date');
        const mobileTimeElement = document.getElementById('mobile-current-time');
        
        const dateString = now.toLocaleDateString('en-US', { 
            weekday: 'short', 
            year: 'numeric', 
            month: 'short', 
            day: 'numeric' 
        });
        
        const timeString = now.toLocaleTimeString('en-US', {
            hour: '2-digit',
            minute: '2-digit'
        });
        
        if (dateElement && timeElement) {
            dateElement.textContent = dateString;
            timeElement.textContent = timeString;
        }
        
        if (mobileDateElement && mobileTimeElement) {
            mobileDateElement.textContent = dateString;
            mobileTimeElement.textContent = timeString;
        }
    }
    
    setInterval(updateDateTime, 1000);
    updateDateTime(); // Initial call

    // Toggle mobile menu
    function toggleMobileMenu() {
        const mobileMenu = document.getElementById('mobileMenu');
        if (mobileMenu) {
            mobileMenu.classList.toggle('show');
        }
    }
    
    // Toggle sidebar function (to be implemented by parent page)
    function toggleSidebar() {
        const sidebar = document.querySelector('.sidebar');
        if (sidebar) {
            sidebar.classList.toggle('show');
        }
        
        // Dispatch custom event for parent page to handle
        document.dispatchEvent(new CustomEvent('sidebarToggle'));
    }
    
    // Close mobile menu when clicking outside
    document.addEventListener('click', function(event) {
        const mobileMenu = document.getElementById('mobileMenu');
        const mobileMenuBtn = document.querySelector('.mobile-menu-btn');
        
        if (mobileMenu && mobileMenuBtn && 
            !mobileMenu.contains(event.target) && 
            !mobileMenuBtn.contains(event.target)) {
            mobileMenu.classList.remove('show');
        }
    });
    
    // Simulate system status checks with more realistic behavior
    function checkSystemStatus() {
        // Simulate DB status (95% chance of being online)
        const dbOnline = Math.random() > 0.05;
        const dbStatus = document.getElementById('db-status');
        const mobileDbStatus = document.getElementById('mobile-db-status');
        
        if (dbStatus) {
            dbStatus.classList.remove('online', 'offline', 'warning');
            dbStatus.classList.add(dbOnline ? 'online' : 'offline');
            dbStatus.title = dbOnline ? 'Database Online' : 'Database Offline';
        }
        
        if (mobileDbStatus) {
            mobileDbStatus.classList.remove('online', 'offline', 'warning');
            mobileDbStatus.classList.add(dbOnline ? 'online' : 'offline');
            mobileDbStatus.querySelector('span').textContent = dbOnline ? 'Database: Online' : 'Database: Offline';
        }
        
        // Simulate CPU status with more realistic fluctuations
        const cpuStatus = document.getElementById('cpu-status');
        const mobileCpuStatus = document.getElementById('mobile-cpu-status');

        if (cpuStatus) {
            const currentLoad = parseFloat(cpuStatus.title?.match(/[\d.]+/) || [50])[0];
            
            // Random walk algorithm for CPU load (more realistic fluctuations)
            let cpuLoad = currentLoad + (Math.random() * 6 - 3); // fluctuate by ±3%
            cpuLoad = Math.max(15, Math.min(90, cpuLoad)); // Keep between 15% and 90%
            
            cpuStatus.classList.remove('online', 'warning', 'offline');
            
            let statusClass = 'online';
            let statusText = 'Normal';
            
            if (cpuLoad < 65) {
                statusClass = 'online';
                statusText = 'Normal';
            } else if (cpuLoad < 80) {
                statusClass = 'warning';
                statusText = 'High';
            } else {
                statusClass = 'offline'; // This just makes it red, not "down"
                statusText = 'Very High';
            }
            
            cpuStatus.classList.add(statusClass);
            cpuStatus.title = `CPU Usage: ${cpuLoad.toFixed(1)}%`;
            
            if (mobileCpuStatus) {
                mobileCpuStatus.classList.remove('online', 'warning', 'offline');
                mobileCpuStatus.classList.add(statusClass);
                mobileCpuStatus.querySelector('span').textContent = `CPU: ${cpuLoad.toFixed(1)}% (${statusText})`;
            }
        }
    }
    
    // Check status immediately and every 30 seconds
    checkSystemStatus();
    setInterval(checkSystemStatus, 30000);
    
    // Add click handlers for status indicators
    document.addEventListener('DOMContentLoaded', function() {
        const statusIndicators = document.querySelectorAll('.status-indicator');
        statusIndicators.forEach(indicator => {
            indicator.addEventListener('click', function() {
                console.log('Status clicked:', this.title);
            });
        });
    });
