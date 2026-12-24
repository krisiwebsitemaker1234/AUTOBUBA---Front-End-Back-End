<?php
defined('BASE_URL') or exit('No direct script access allowed');

// To add a menu item, add one line here.
// file => [label, icon, other pages that belong to the same menu item]
$sidebar_items = [
    'index.php'        => ['Dashboard',    'fas fa-tachometer-alt', []],
    'vehicles.php'     => ['Inventory',    'fas fa-car',            ['all_vehicles.php']],
    'sales.php'        => ['Sales',        'fas fa-receipt',        ['all_sales.php', 'view-sale.php']],
    'rentals.php'      => ['Rentals',      'fas fa-car-side',       ['all_rentals.php']],
    'customers.php'    => ['Customers',    'fas fa-users',          ['all_customers.php']],
    'bug-reports.php'  => ['Reports',      'fas fa-flag',           []],
    'callbacks.php'    => ['Callbacks',    'fas fa-phone-alt',      []],
    'testimonials.php' => ['Testimonials', 'fas fa-user-tie',       []],
    'calendar.php'     => ['Calendar',     'fas fa-calendar',       ['all_events.php']],
    'settings.php'     => ['Profile',      'fas fa-user',           []],
];
$sidebar_current = basename($_SERVER['SCRIPT_NAME']);
?>
<aside class="sidebar">
    <div class="logo">
        <i class="fas fa-car"></i>
        <span>QUOLYWHEELS</span>
    </div>
    <nav class="menu">
        <ul>
            <?php foreach ($sidebar_items as $sidebar_file => [$sidebar_label, $sidebar_icon, $sidebar_children]): ?>
            <li class="<?= $sidebar_current === $sidebar_file || in_array($sidebar_current, $sidebar_children, true) ? 'active' : '' ?>">
                <a href="<?= $sidebar_file ?>"><i class="<?= $sidebar_icon ?>"></i> <span><?= $sidebar_label ?></span></a>
            </li>
            <?php endforeach; ?>
        </ul>
    </nav>
    <div class="sidebar-footer">
        <div class="logout">
            <a href="includes/logout.php"><i class="fas fa-sign-out-alt"></i><span>Logout</span></a>
        </div>
        <!-- Desktop Sidebar Toggle Button -->
        <div class="sidebar-collapse">
            <button id="collapse-sidebar" title="Collapse Sidebar">
                <i class="fas fa-chevron-left"></i>
            </button>
        </div>
    </div>
</aside>

<!-- Mobile overlay -->
<div class="sidebar-overlay"></div>

<script src="assets/js/components/sidebar.js"></script>
