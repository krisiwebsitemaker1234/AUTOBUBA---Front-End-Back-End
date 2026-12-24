<?php
require_once 'includes/config.php';

// If user is not logged in, redirect to login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

$user_role = $_SESSION['role'] ?? 'customer';
$user_name = $_SESSION['full_name'] ?? 'User';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php
    $page_title = 'Access Denied';
    $page_css = 'access-denied';
    include 'includes/head.php';
    ?>
</head>
<body class="access-denied-page">
    <div class="access-denied-container">
        <div class="access-icon">
            <i class="fas fa-shield-alt"></i>
        </div>
        
        <h1>Access Denied</h1>
        
        <div class="user-info">
            <p class="mb-1"><strong>Current User:</strong> <?= htmlspecialchars($user_name) ?></p>
            <p class="mb-0"><strong>Role:</strong> <span class="badge bg-secondary"><?= htmlspecialchars(ucfirst($user_role)) ?></span></p>
        </div>
        
        <p class="text-muted mb-4">
            Sorry, you don't have permission to access the admin dashboard. 
            This area is restricted to administrators only.
        </p>
        
        <div class="d-grid gap-2 d-md-flex justify-content-md-center">
            <a href="../index.php" class="btn btn-primary">
                <i class="fas fa-home me-2"></i>Back to Website
            </a>
            <a href="includes/logout.php" class="btn btn-outline-secondary">
                <i class="fas fa-sign-out-alt me-2"></i>Logout
            </a>
        </div>
        
        <div class="mt-4">
            <small class="text-muted">
                Need admin access? Contact your system administrator.
            </small>
        </div>
    </div>
</body>
</html>