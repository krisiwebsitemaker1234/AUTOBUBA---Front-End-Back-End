<?php defined('BASE_URL') or exit('No direct script access allowed'); ?>
<header class="top-nav">
    <div class="nav-container">
        <!-- Left-aligned controls -->
        <div class="nav-section left-controls">
            <!-- Sidebar Toggle for Mobile -->
            <button class="toggle-sidebar d-md-none" onclick="toggleSidebar()">
                <i class="fas fa-bars"></i>
            </button>
            
            <!-- Page Title with Time-Based Greeting -->
            <div class="page-title">
                <?php
                $current_hour = date('H');
                
                if ($current_hour >= 5 && $current_hour < 12) {
                    $greeting = "Good Morning";
                } elseif ($current_hour >= 12 && $current_hour < 18) {
                    $greeting = "Good Afternoon";
                } elseif ($current_hour >= 18 && $current_hour < 22) {
                    $greeting = "Good Evening";
                } else {
                    $greeting = "Good Night";
                }
                
                $username = htmlspecialchars($_SESSION['username'] ?? 'Guest');
                
                echo "<h1><span class=\"greeting-text\">{$greeting}<span class=\"comma-separator\">,</span></span> <span class=\"user-greeting\">{$username}</span></h1>";
                ?>
            </div>
        </div>

        <!-- Middle section - Status Indicators -->
        <div class="nav-section status-group">
            <div class="system-status">
                <div class="status-indicator online" title="System Online">
                    <i class="fas fa-server"></i>
                </div>
                <div class="status-indicator" id="db-status" title="Database Status">
                    <i class="fas fa-database"></i>
                </div>
                <div class="status-indicator" id="cpu-status" title="CPU Usage">
                    <i class="fas fa-microchip"></i>
                </div>
            </div>
        </div>

        <!-- Right-aligned controls -->
        <div class="nav-section controls-group">
            <!-- Date/Time -->
            <div class="datetime-display">
                <div class="time-container">
                    <span id="current-date"></span>
                    <span id="current-time"></span>
                </div>
            </div>
        
            <!-- User Info -->
            <div class="user" id="user-profile">
                <?php
                // Get avatar from session, which is populated from database during login
                $avatar = 'assets/img/user-icon.svg'; // Default
                
                if (isset($_SESSION['avatar']) && !empty($_SESSION['avatar'])) {
                    $avatar = $_SESSION['avatar'];
                } elseif (isset($_SESSION['user']) && !empty($_SESSION['user']['avatar'])) {
                    // Fallback to user array if direct avatar session variable not set
                    $avatar = $_SESSION['user']['avatar'];
                }
                
                // For admin users, make the avatar clickable to view/edit profile
                $isAdmin = (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') || 
                          (isset($_SESSION['user']['role']) && $_SESSION['user']['role'] === 'admin');
                
                if ($isAdmin) {
                    echo '<a href="settings.php" class="admin-avatar-link" title="View/Edit Profile">';
                }
                ?>
                <img src="<?= htmlspecialchars($avatar) ?>" 
                    alt="User Avatar"
                    class="user-avatar <?= $isAdmin ? 'admin-avatar' : '' ?>"
                    onerror="this.onerror=null; this.src='assets/img/user-icon.svg'">
                <?php if ($isAdmin) echo '</a>'; ?>
                
                <span class="username-text"><?= htmlspecialchars($_SESSION['username'] ?? $_SESSION['user']['username'] ?? 'Guest') ?></span>
            </div>
            
            <!-- Mobile Menu Button -->
            <button class="mobile-menu-btn d-md-none" onclick="toggleMobileMenu()">
                <i class="fas fa-ellipsis-v"></i>
            </button>
        </div>
    </div>
    
    <!-- Mobile Menu Dropdown -->
    <div class="mobile-menu" id="mobileMenu">
        <div class="mobile-menu-item">
            <div class="mobile-datetime">
                <span id="mobile-current-date"></span>
                <span id="mobile-current-time"></span>
            </div>
        </div>
        <div class="mobile-menu-item">
            <div class="mobile-status">
                <span>System Status</span>
                <div class="mobile-status-indicators">
                    <div class="mobile-status-item">
                        <i class="fas fa-server"></i>
                        <span>Server: Online</span>
                    </div>
                    <div class="mobile-status-item" id="mobile-db-status">
                        <i class="fas fa-database"></i>
                        <span>Database: Checking...</span>
                    </div>
                    <div class="mobile-status-item" id="mobile-cpu-status">
                        <i class="fas fa-microchip"></i>
                        <span>CPU: Checking...</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</header>

<script src="assets/js/components/topnav.js"></script>
