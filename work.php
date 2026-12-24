<?php
include_once 'config.php';

// Initialize variables
$success_message = '';
$error_message = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize and validate input
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $position = trim($_POST['position'] ?? '');
    $about_yourself = trim($_POST['about_yourself'] ?? '');
    
    // Validation
    $errors = [];
    
    if (empty($full_name)) {
        $errors[] = "Full name is required";
    }
    
    if (empty($email)) {
        $errors[] = "Email is required";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format";
    }
    
    if (empty($position)) {
        $errors[] = "Position is required";
    }
    
    if (empty($about_yourself)) {
        $errors[] = "Please tell us about yourself";
    }
    
    // Check if email already exists
    if (empty($errors)) {
        $check_email_stmt = $conn->prepare("SELECT id FROM job_applications WHERE email = ?");
        $check_email_stmt->bind_param("s", $email);
        $check_email_stmt->execute();
        $result = $check_email_stmt->get_result();
        
        if ($result->num_rows > 0) {
            $errors[] = "An application with this email already exists";
        }
        $check_email_stmt->close();
    }
    
    // If no errors, insert into database
    if (empty($errors)) {
        $stmt = $conn->prepare("INSERT INTO job_applications (full_name, email, position, about_yourself) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $full_name, $email, $position, $about_yourself);
        
        if ($stmt->execute()) {
            $success_message = "Your application has been submitted successfully! We will contact you soon.";
            // Clear form data
            $full_name = $email = $position = $about_yourself = '';
        } else {
            $error_message = "Error submitting application. Please try again.";
        }
        $stmt->close();
    } else {
        $error_message = implode("<br>", $errors);
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php
    $page_title = 'Work With Us';
    $page_css = 'work';
    include 'includes/head.php';
    ?>
</head>

<body>
    <?php include 'includes/loading-screen.php'; ?>
    <?php $active_page = 'work'; include 'includes/header.php'; ?>
    <?php
    $banner_title = 'Work With Us';
    include 'includes/page-banner.php';
    ?>

<!-- Contact Section Begin -->
<section class="contact spad">
    <div class="container">
        <div class="row">
            <div class="col-lg-6 col-md-6">
                <div class="contact__text">
                    <div class="section-title">
                        <h2 data-translate="Join Our Team">Join Our Team</h2>
                        <p data-translate="We're always looking for talented individuals to join our automotive family. Submit your application and let's drive forward together.">We're always looking for talented individuals to join our automotive family. Submit your application and let's drive forward together.</p>
                    </div>
                </div>
            </div>
            <div class="col-lg-6 col-md-6">
                <div class="contact__form">
                    <!-- Success/Error Messages -->
                    <?php if (!empty($success_message)): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="fa fa-check-circle me-2"></i>
                            <?= htmlspecialchars($success_message) ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close">
                                                            </button>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($error_message)): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="fa fa-exclamation-triangle me-2"></i>
                            <?= $error_message ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close">
                                                            </button>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="" id="jobApplicationForm">
                        <div class="row">
                            <div class="col-lg-6">
                                <input type="text" 
                                       name="full_name" 
                                       placeholder="Full Name" 
                                       data-translate="Full Name"
                                       value="<?= htmlspecialchars($full_name ?? '') ?>"
                                       required>
                            </div>
                            <div class="col-lg-6">
                                <input type="email" 
                                       name="email" 
                                       placeholder="Email" 
                                       data-translate="Email"
                                       value="<?= htmlspecialchars($email ?? '') ?>"
                                       required>
                            </div>
                        </div>
                        <input type="text" 
                               name="position" 
                               placeholder="Position Applying For" 
                               data-translate="Position Applying For"
                               value="<?= htmlspecialchars($position ?? '') ?>"
                               required>
                        <textarea name="about_yourself" 
                                  placeholder="Tell Us About Yourself" 
                                  data-translate="Tell Us About Yourself"
                                  required><?= htmlspecialchars($about_yourself ?? '') ?></textarea>
                        <button type="submit" class="site-btn" id="submitBtn" data-translate="Apply Now">
                            <span class="btn-text">Apply Now</span>
                            <span class="btn-loading" style="display: none;">
                                <i class="fa fa-spinner fa-spin"></i> Submitting...
                            </span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>
<!-- Contact Section End -->

    <?php include 'includes/footer.php'; ?>

    <?php $page_translations = 'js/pages/work/translations.js'; include 'includes/scripts.php'; ?>
    <script src="js/main.js"></script>
    <script src="js/loading.js"></script>
    <script src="js/components/loading-fallback.js"></script>
    <script src="js/pages/work/application-form.js"></script>
</body>
</html>
