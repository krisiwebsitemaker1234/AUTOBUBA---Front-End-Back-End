<?php
include_once 'config.php';

// Initialize variables
$user_data = null;
$success_message = '';
$error_message = '';

// Helper function for input sanitization
if (!function_exists('sanitize_input')) {
    function sanitize_input($data) {
        global $conn;
        if (!isset($conn)) {
            return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
        }
        return mysqli_real_escape_string($conn, trim(htmlspecialchars($data, ENT_QUOTES, 'UTF-8')));
    }
}

// Get user data if logged in
if (isset($_SESSION['user_id'])) {
    try {
        $user_stmt = $conn->prepare("SELECT full_name, email, profile_image, role FROM users WHERE id = ? AND is_active = 1");
        $user_stmt->bind_param("i", $_SESSION['user_id']);
        $user_stmt->execute();
        $user_result = $user_stmt->get_result();
        
        if ($user_result && $user_result->num_rows > 0) {
            $user_data = $user_result->fetch_assoc();
        }
        $user_stmt->close();
    } catch (Exception $e) {
        error_log("Error fetching user data: " . $e->getMessage());
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Validate and sanitize input
        $name = sanitize_input($_POST['name'] ?? '');
        $email = sanitize_input($_POST['email'] ?? '');
        $category = sanitize_input($_POST['category'] ?? '');
        $description = sanitize_input($_POST['description'] ?? '');
        
        // Validation
        $errors = [];
        
        if (empty($name) || strlen($name) < 2) {
            $errors[] = "Name must be at least 2 characters long.";
        }
        
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = "Please provide a valid email address.";
        }
        
        if (empty($category)) {
            $errors[] = "Please select a problem category.";
        }
        
        if (empty($description) || strlen($description) < 10) {
            $errors[] = "Description must be at least 10 characters long.";
        }
        
        if (empty($errors)) {
            // Insert report into database
            $user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
            
            $insert_stmt = $conn->prepare("
                INSERT INTO reports (user_id, name, email, category, description, status, priority, created_at) 
                VALUES (?, ?, ?, ?, ?, 'pending', 'medium', NOW())
            ");
            
            $insert_stmt->bind_param("issss", $user_id, $name, $email, $category, $description);
            
            if ($insert_stmt->execute()) {
                $report_id = $conn->insert_id;
                $success_message = "Thank you for your report! Your report ID is #$report_id. We'll review it and get back to you soon.";
                
                // Clear form data
                $_POST = [];
                
            } else {
                throw new Exception("Failed to save report: " . $conn->error);
            }
            
            $insert_stmt->close();
            
        } else {
            $error_message = implode('<br>', $errors);
        }
        
    } catch (Exception $e) {
        error_log("Error processing report: " . $e->getMessage());
        $error_message = "An error occurred while processing your report. Please try again.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php
    $page_title = 'Report a Problem';
    $page_css = 'report';
    include 'includes/head.php';
    ?>
</head>

<body>
    <?php $active_page = ''; include 'includes/header.php'; ?>
    <?php
    $banner_title = 'Report a Problem';
    $banner_text = 'Tell us what went wrong and we will help you fix it.';
    include 'includes/page-banner.php';
    ?>

    <main class="site-main page-report">
        <div class="container">
            <div class="report-container site-card site-card--narrow">
                <?php if (!empty($success_message)): ?>
                    <div class="success-message">
                        <i class="fa fa-check-circle"></i>
                        <?= htmlspecialchars($success_message) ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($error_message)): ?>
                    <div class="error-message">
                        <i class="fa fa-exclamation-circle"></i>
                        <?= $error_message ?>
                    </div>
                <?php endif; ?>

                <h2 class="site-card__title"><i class="fa-solid fa-flag"></i>Describe the problem</h2>

                <form class="report-form" method="POST" action="" id="reportForm">
                    <div class="form-group">
                        <label for="name">Your Name *</label>
                        <input type="text" id="name" name="name" placeholder="John Doe" required 
                               value="<?= isset($_POST['name']) ? htmlspecialchars($_POST['name']) : (isset($user_data['full_name']) ? htmlspecialchars($user_data['full_name']) : '') ?>">
                        <div class="error-text">Please enter your full name</div>
                    </div>

                    <div class="form-group">
                        <label for="email">Email Address *</label>
                        <input type="email" id="email" name="email" placeholder="you@example.com" required
                               value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : (isset($user_data['email']) ? htmlspecialchars($user_data['email']) : '') ?>">
                        <div class="error-text">Please enter a valid email address</div>
                    </div>

                    <div class="form-group">
                        <label for="category">Problem Category *</label>
                        <select id="category" name="category" required>
                            <option value="">-- Select a category --</option>
                            <option value="bug" <?= (isset($_POST['category']) && $_POST['category'] === 'bug') ? 'selected' : '' ?>>Bug / Glitch</option>
                            <option value="ui" <?= (isset($_POST['category']) && $_POST['category'] === 'ui') ? 'selected' : '' ?>>UI Issue</option>
                            <option value="performance" <?= (isset($_POST['category']) && $_POST['category'] === 'performance') ? 'selected' : '' ?>>Performance Issue</option>
                            <option value="feature" <?= (isset($_POST['category']) && $_POST['category'] === 'feature') ? 'selected' : '' ?>>Feature Request</option>
                            <option value="account" <?= (isset($_POST['category']) && $_POST['category'] === 'account') ? 'selected' : '' ?>>Account Issue</option>
                            <option value="payment" <?= (isset($_POST['category']) && $_POST['category'] === 'payment') ? 'selected' : '' ?>>Payment Issue</option>
                            <option value="feedback" <?= (isset($_POST['category']) && $_POST['category'] === 'feedback') ? 'selected' : '' ?>>General Feedback</option>
                            <option value="other" <?= (isset($_POST['category']) && $_POST['category'] === 'other') ? 'selected' : '' ?>>Other</option>
                        </select>
                        <div class="error-text">Please select a problem category</div>
                    </div>

                    <div class="form-group">
                        <label for="description">Describe the issue *</label>
                        <textarea id="description" name="description" placeholder="Please provide detailed information about the problem you're experiencing. Include steps to reproduce the issue if applicable..." rows="6" required><?= isset($_POST['description']) ? htmlspecialchars($_POST['description']) : '' ?></textarea>
                        <div class="error-text">Please provide a detailed description (minimum 10 characters)</div>
                    </div>

                    <button type="submit" class="btn btn-danger submit-btn" id="submitBtn">
                        <i class="fa fa-paper-plane"></i>
                        <span>Submit Report</span>
                    </button>
                </form>
            </div>
        </div>
    </main>

    <?php include 'includes/footer.php'; ?>

    <?php include 'includes/scripts.php'; ?>
    <script src="js/pages/report.js"></script>
</body>
</html>
