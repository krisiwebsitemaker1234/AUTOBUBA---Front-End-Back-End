<?php
// Optional: $active_page ('car', 'blog', 'about' or 'work') underlines that menu item.
require_once __DIR__ . '/site-user.php';
[$header_user, $header_counts] = getSiteUser($conn);
$active_page = $active_page ?? '';
?>
<header class="header site-header">
        <nav class="navbar navbar-expand-lg navbar-light bg-white">
            <div class="container">
                <a class="navbar-brand" href="./index.php">
                    <img src="img/logo zoom.png" alt="QUOLYWHEELS" class="img-fluid">
                </a>

                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav"
                    aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                    <span class="navbar-toggler-icon"></span>
                </button>

                <div class="collapse navbar-collapse" id="navbarNav">
                    <ul class="navbar-nav mx-auto">
                        <li class="nav-item">
                            <a class="nav-link <?= $active_page === 'car' ? ' underline' : '' ?>" href="car.php"
                                data-translate="Cars">Cars</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= $active_page === 'blog' ? ' underline' : '' ?>" href="blog.php"
                                data-translate="Blog">Blog</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= $active_page === 'about' ? ' underline' : '' ?>" href="about.php"
                                data-translate="About">About</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= $active_page === 'work' ? ' underline' : '' ?>" href="work.php"
                                data-translate="Work">Work</a>
                        </li>
                    </ul>

                    <!-- Language Dropdown -->
                    <div class="language-dropdown">
                        <div class="dropdown">
                            <button class="btn btn-outline-danger dropdown-toggle" type="button" id="languageDropdown" 
                                    data-bs-toggle="dropdown" aria-expanded="false">
                                <span class="flag-icon flag-icon-gb"></span>
                            </button>
                            <ul class="dropdown-menu" aria-labelledby="languageDropdown">
                                <li>
                                    <a class="dropdown-item language-option active" href="#" data-lang="en">
                                        <span class="flag-icon flag-icon-gb"></span>
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item language-option" href="#" data-lang="sq">
                                        <span class="flag-icon flag-icon-al"></span>
                                    </a>
                                </li>
                            </ul>
                        </div>
                    </div>

                    <div class="header-buttons">
                        <a href="book-test-drive.php" class="nav-link" data-bs-toggle="tooltip" title="Book Test Drive">
                            <i class="fa-solid fa-car-side"></i>
                        </a>
                        
                        <!-- Cart Button -->
                        <a id="cart" href="#" class="nav-link position-relative" data-bs-toggle="tooltip" title="Shopping Cart">
                            <i class="fa-solid fa-cart-shopping"></i>
                            <span class="cart-badge" id="cartBadge">0</span>
                        </a>
                        
                        <a href="report.php" class="nav-link" data-bs-toggle="tooltip" title="Report a problem">
                            <i class="fa-solid fa-flag"></i>
                        </a>

                        <!-- Enhanced User Dropdown -->
                        <?php if ($header_user): ?>
                            <?php
                            $header_name = $header_user['full_name'] ?: $header_user['username'];
                            $header_avatar = $header_user['profile_image'];
                            ?>
                            
                            <div class="user-dropdown">
                                <div class="dropdown">
                                    <button class="user-btn dropdown-toggle" type="button" id="userDropdown" 
                                            data-bs-toggle="dropdown" aria-expanded="false">
                                        <?php if ($header_avatar): ?>
                                            <img src="<?= htmlspecialchars($header_avatar) ?>" alt="Avatar">
                                        <?php else: ?>
                                            <i class="fa-solid fa-user-circle fs-5"></i>
                                        <?php endif; ?>
                                        <span class="d-none d-md-inline"><?= htmlspecialchars(explode(' ', $header_name)[0]) ?></span>
                                    </button>
                                    
                                    <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userDropdown">
                                        <!-- User Header -->
                                        <li class="dropdown-header">
                                            <div class="user-info">
                                                <?php if ($header_avatar): ?>
                                                    <img src="<?= htmlspecialchars($header_avatar) ?>" alt="Avatar" class="user-avatar">
                                                <?php else: ?>
                                                    <div class="user-avatar-placeholder">
                                                        <i class="fa-solid fa-user"></i>
                                                    </div>
                                                <?php endif; ?>
                                                <div class="user-details">
                                                    <h6><?= htmlspecialchars($header_name) ?></h6>
                                                    <small><?= htmlspecialchars($header_user['email']) ?></small>
                                                    <br>
                                                    <small class="badge rounded-4 bg-light text-dark mt-2"><?= ucfirst($header_user['role']) ?></small>
                                                </div>
                                            </div>
                                        </li>
                                        <li><hr class="dropdown-divider"></li>
                                        
                                        <!-- User Menu Items -->
                                        <li>
                                            <a class="dropdown-item" href="profile.php">
                                                <i class="fa-solid fa-user"></i>
                                                <span>My Profile</span>
                                            </a>
                                        </li>
                                        <li>
                                            <a class="dropdown-item" href="bookings.php">
                                                <i class="fa-solid fa-calendar-check"></i>
                                                <span>My Bookings</span>
                                                <?php if ($header_counts['bookings'] > 0): ?>
                                                    <span class="notification-badge"><?= $header_counts['bookings'] ?></span>
                                                <?php endif; ?>
                                            </a>
                                        </li>
                                        
                                        <?php if (in_array($header_user['role'], ['admin', 'manager', 'sales'])): ?>
                                            <li><hr class="dropdown-divider"></li>
                                            <li>
                                                <a class="dropdown-item" href="car-dashboard/index.php">
                                                    <i class="fa-solid fa-tachometer-alt"></i>
                                                    <span>Admin Dashboard</span>
                                                </a>
                                                <a class="dropdown-item" href="view_applications.php">
                                                    <i class="fas fa-briefcase"></i>
                                                    <span>View Job Applications</span>
                                                </a>
                                            </li>
                                        <?php endif; ?>
                                        
                                        <li><hr class="dropdown-divider"></li>
                                        <li>
                                            <a class="dropdown-item" href="settings.php">
                                                <i class="fa-solid fa-cog"></i>
                                                <span>Settings</span>
                                            </a>
                                        </li>
                                        <li>
                                            <a class="dropdown-item text-danger" href="logout.php">
                                                <i class="fa-solid fa-sign-out-alt"></i>
                                                <span>Logout</span>
                                            </a>
                                        </li>
                                    </ul>
                                </div>
                            </div>
                        <?php else: ?>
                            <a href="login.php" class="user-btn">
                                <i class="fa-solid fa-user"></i>
                                <span data-translate="Log In">Log In</span>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </nav>
    </header>
