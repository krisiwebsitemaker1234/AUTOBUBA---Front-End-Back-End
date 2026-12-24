<?php
include_once 'config.php';

$message = '';
$message_type = '';
$token = isset($_GET['token']) ? $_GET['token'] : '';

if (empty($token)) {
    $message = "Invalid verification link. Please check your email for the correct verification link.";
    $message_type = 'error';
} else {
    // Check if token exists and is valid
    $stmt = $conn->prepare("SELECT id, email, full_name, email_verified, created_at FROM users WHERE verification_token = ?");
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        
        // Check if token is not expired (24 hours)
        $created_time = strtotime($user['created_at']);
        $current_time = time();
        $time_diff = $current_time - $created_time;
        
        if ($time_diff > 86400) { // 24 hours = 86400 seconds
            $message = "Verification link has expired. Please register again or request a new verification email.";
            $message_type = 'error';
        } elseif ($user['email_verified'] == 1) {
            $message = "Your email is already verified! You can now login to your account.";
            $message_type = 'success';
        } else {
            // Verify the email
            $update_stmt = $conn->prepare("UPDATE users SET email_verified = 1, verification_token = NULL, status = 'active' WHERE id = ?");
            $update_stmt->bind_param("i", $user['id']);
            
            if ($update_stmt->execute()) {
                $message = "Congratulations! Your email has been verified successfully. Welcome to QUOLYWHEELS!";
                $message_type = 'success';
            } else {
                $message = "Failed to verify email. Please try again or contact support.";
                $message_type = 'error';
            }
            $update_stmt->close();
        }
    } else {
        $message = "Invalid or expired verification token. Please check your email for the correct link.";
        $message_type = 'error';
    }
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php
    $page_title = 'Email Verification';
    $page_css = 'verify';
    include 'includes/head.php';
    ?>
</head>
<body>
    <?php $active_page = ''; include 'includes/header.php'; ?>
    <?php
    $banner_title = 'Email Verification';
    include 'includes/page-banner.php';
    ?>

    <main class="site-main page-verify">
        <div class="container">
        <div class="site-card site-card--narrow text-center">
            <div class="verify-icon <?= $message_type ?>">
                <i class="fas <?= $message_type === 'success' ? 'fa-check-circle' : 'fa-exclamation-triangle' ?>"></i>
            </div>
        <div class="verify-body">
            <div class="message <?= $message_type ?>">
                <?= htmlspecialchars($message) ?>
            </div>

            <div class="action-buttons">
                <?php if ($message_type === 'success'): ?>
                    <a href="login.php" class="btn btn-primary">
                        <i class="fas fa-sign-in-alt me-2"></i>
                        Login Now
                    </a>
                    <a href="index.php" class="btn btn-secondary">
                        <i class="fas fa-home me-2"></i>
                        Go to Homepage
                    </a>
                <?php else: ?>
                    <a href="login.php" class="btn btn-primary">
                        <i class="fas fa-user-plus me-2"></i>
                        Register Again
                    </a>
                    <a href="index.php" class="btn btn-secondary">
                        <i class="fas fa-home me-2"></i>
                        Go to Homepage
                    </a>
                <?php endif; ?>
            </div>

            <?php if ($message_type === 'error'): ?>
                <div class="resend-section">
                    <h4><i class="fas fa-info-circle me-2"></i>Need Help?</h4>
                    <p>If you're having trouble with email verification:</p>
                    <ul class="text-start">
                        <li>Check your spam/junk folder</li>
                        <li>Make sure you clicked the most recent verification link</li>
                        <li>Verification links expire after 24 hours</li>
                        <li>Contact our support team if the problem persists</li>
                    </ul>
                </div>
            <?php endif; ?>
        </div>
    </div>
        </div>
    </main>

    <?php include 'includes/footer.php'; ?>

    <?php include 'includes/scripts.php'; ?>
</body>
</html>
