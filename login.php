<?php
include_once 'config.php';

// Redirect logged in users
if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

// CSRF token generation
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$error_message = '';
$success_message = '';

// Handle login POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error_message = "Invalid request. Please try again.";
    } else {
        $username_email = trim($_POST['username_email']);
        $password = $_POST['password'];

        if (empty($username_email) || empty($password)) {
            $error_message = "Please fill in all fields.";
        } else {
            // Query without email verification check
            $stmt = $conn->prepare("SELECT id, username, email, password, full_name, status, role FROM users WHERE (username = ? OR email = ?)");
            $stmt->bind_param("ss", $username_email, $username_email);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows === 1) {
                $user = $result->fetch_assoc();
                
                // Allow admins to login regardless of status, check status for regular users
                if ($user['role'] !== 'admin' && $user['status'] !== 'active') {
                    $error_message = "Your account is not active. Please contact support.";
                } elseif (password_verify($password, $user['password'])) {
                    session_regenerate_id(true);
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['email'] = $user['email'];
                    $_SESSION['full_name'] = $user['full_name'];
                    $_SESSION['role'] = $user['role'];

                    // Handle remember me
                    if (isset($_POST['remember_me'])) {
                        $remember_token = bin2hex(random_bytes(32));
                        $remember_stmt = $conn->prepare("UPDATE users SET remember_token = ? WHERE id = ?");
                        $remember_stmt->bind_param("si", $remember_token, $user['id']);
                        $remember_stmt->execute();
                        $remember_stmt->close();
                        
                        // Set cookie for 30 days
                        setcookie('remember_token', $remember_token, time() + (30 * 24 * 60 * 60), '/', '', false, true);
                    }

                    $update_stmt = $conn->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
                    $update_stmt->bind_param("i", $user['id']);
                    $update_stmt->execute();
                    $update_stmt->close();

                    header("Location: index.php");
                    exit();
                } else {
                    sleep(1);
                    $error_message = "Invalid username/email or password.";
                }
            } else {
                sleep(1);
                $error_message = "Invalid username/email or password.";
            }
            $stmt->close();
        }
    }
}

// Handle register POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error_message = "Invalid request. Please try again.";
    } else {
        $username = trim($_POST['reg_username']);
        $email = trim($_POST['reg_email']);
        $full_name = trim($_POST['reg_full_name']);
        $password = $_POST['reg_password'];
        $confirm_password = $_POST['reg_confirm_password'];
        $phone = trim($_POST['reg_phone']);

        if (empty($username) || empty($email) || empty($full_name) || empty($password)) {
            $error_message = "Please fill in all required fields.";
        } elseif ($password !== $confirm_password) {
            $error_message = "Passwords do not match.";
        } elseif (strlen($password) < 8 || !preg_match('/[A-Z]/', $password) || !preg_match('/[0-9]/', $password)) {
            $error_message = "Password must be at least 8 characters and contain a capital letter and a number.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error_message = "Please enter a valid email address.";
        } elseif (!preg_match('/@gmail\.com$/i', $email)) {
            $error_message = "Only Gmail addresses (@gmail.com) are allowed for registration.";
        } elseif (!preg_match('/^[a-zA-Z0-9_]{3,20}$/', $username)) {
            $error_message = "Username must be 3-20 characters and contain only letters, numbers, and underscores.";
        } else {
            $check_stmt = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
            $check_stmt->bind_param("ss", $username, $email);
            $check_stmt->execute();
            $check_result = $check_stmt->get_result();

            if ($check_result->num_rows > 0) {
                $error_message = "Username or email already exists.";
            } else {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);

                // Insert user without email verification requirements
                $insert_stmt = $conn->prepare("INSERT INTO users (username, email, password, full_name, phone, role, status, created_at) VALUES (?, ?, ?, ?, ?, 'customer', 'active', NOW())");
                $insert_stmt->bind_param("sssss", $username, $email, $hashed_password, $full_name, $phone);

                if ($insert_stmt->execute()) {
                    $success_message = "Registration successful! You can now login with your credentials.";
                } else {
                    $error_message = "Registration failed. Please try again.";
                }
                $insert_stmt->close();
            }
            $check_stmt->close();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php
    $page_title = 'Log In';
    $page_css = 'login';
    include 'includes/head.php';
    ?>
</head>
<body>
    <?php $active_page = ''; include 'includes/header.php'; ?>
    <?php
    $banner_title = 'Log In or Register';
    include 'includes/page-banner.php';
    ?>

    <main class="site-main page-login">
        <div class="container">
    <div class="login-container">
        <!-- Left Side -->
        <div class="login-left">
            
            <div class="content">
                <div class="car-icon">
                    <img src="img/image.jpg" alt="Car Icon" class="img-fluid">
                </div>
                <h2>Welcome to QUOLYWHEELS</h2>
                <p>Your trusted partner in finding the perfect vehicle. Join thousands of satisfied customers who have found their dream cars with us.</p>
                
                <div class="features">
                    <div class="feature-item mb-3">
                        <i class="fas fa-check-circle me-2"></i>
                        Premium Vehicle Selection
                    </div>
                    <div class="feature-item mb-3">
                        <i class="fas fa-check-circle me-2"></i>
                        Trusted by Thousands
                    </div>
                    <div class="feature-item">
                        <i class="fas fa-check-circle me-2"></i>
                        24/7 Customer Support
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Side -->
        <div class="login-right">
            <div class="form-container">

                <!-- Form Tabs -->
                <div class="form-tabs">
                    <button type="button" class="tab-btn active" onclick="switchTab('login')">Login</button>
                    <button type="button" class="tab-btn" onclick="switchTab('register')">Register</button>
                </div>

                <!-- Error/Success Messages -->
                <?php if (!empty($error_message)): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-circle me-2"></i>
                        <?= htmlspecialchars($error_message) ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($success_message)): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle me-2"></i>
                        <?= htmlspecialchars($success_message) ?>
                    </div>
                <?php endif; ?>

                <!-- Login Form -->
                <div id="login-form" class="form-tab active">
                    <form method="POST" action="">
                        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                        <div class="form-group">
                            <label for="username_email">Username or Email</label>
                            <div class="input-group">
                                <i class="fas fa-user input-icon"></i>
                                <input type="text" class="form-control" id="username_email" name="username_email" 
                                       placeholder="Enter your username or email" required>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="password">Password</label>
                            <div class="input-group">
                                <i class="fas fa-lock input-icon"></i>
                                <input type="password" class="form-control" id="password" name="password" 
                                       placeholder="Enter your password" required>
                                <button type="button" class="password-toggle" onclick="togglePassword('password')">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                        </div>

                        <div class="form-check">
                            <input type="checkbox" class="form-check-input" id="remember_me" name="remember_me">
                            <label class="form-check-label" for="remember_me">
                                Remember me for 30 days
                            </label>
                        </div>

                        <button type="submit" name="login" class="btn btn-primary">
                            <i class="fas fa-sign-in-alt me-2"></i>
                            Login to Your Account
                        </button>
                    </form>
                </div>

                <!-- Register Form -->
                <div id="register-form" class="form-tab">
                    <form method="POST" action="" id="registerForm">
                        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                        <div class="form-group">
                            <label for="reg_full_name">Full Name *</label>
                            <div class="input-group">
                                <i class="fas fa-user input-icon"></i>
                                <input type="text" class="form-control" id="reg_full_name" name="reg_full_name" 
                                       placeholder="Enter your full name" required>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="reg_username">Username *</label>
                            <div class="input-group">
                                <i class="fas fa-at input-icon"></i>
                                <input type="text" class="form-control" id="reg_username" name="reg_username" 
                                       placeholder="Choose a username" required pattern="[a-zA-Z0-9_]{3,20}">
                            </div>
                            <small class="form-text text-muted">3-20 characters, letters, numbers, and underscores only.</small>
                        </div>

                        <div class="form-group">
                            <label for="reg_email">Gmail Address *</label>
                            <div class="input-group">
                                <i class="fas fa-envelope input-icon"></i>
                                <input type="email" class="form-control" id="reg_email" name="reg_email" 
                                       placeholder="yourname@gmail.com" required pattern=".*@gmail\.com$">
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="reg_phone">Phone Number</label>
                            <div class="input-group">
                                <i class="fas fa-phone input-icon"></i>
                                <input type="tel" class="form-control" id="reg_phone" name="reg_phone" 
                                       placeholder="Enter your phone number">
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="reg_password">Password *</label>
                            <div class="input-group">
                                <i class="fas fa-lock input-icon"></i>
                                <input type="password" class="form-control" id="reg_password" name="reg_password" 
                                       placeholder="Create a password" required minlength="8">
                                <button type="button" class="password-toggle" onclick="togglePassword('reg_password')">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                            <small class="form-text text-muted">8+ characters with uppercase letter and number</small>
                        </div>

                        <div class="form-group">
                            <label for="reg_confirm_password">Confirm Password *</label>
                            <div class="input-group">
                                <i class="fas fa-lock input-icon"></i>
                                <input type="password" class="form-control" id="reg_confirm_password" name="reg_confirm_password" 
                                       placeholder="Confirm your password" required>
                                <button type="button" class="password-toggle" onclick="togglePassword('reg_confirm_password')">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                        </div>

                        <button type="submit" name="register" class="btn btn-primary">
                            <i class="fas fa-user-plus me-2"></i>
                            Create Your Account
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
        </div>
    </main>

    <?php include 'includes/footer.php'; ?>

    <?php include 'includes/scripts.php'; ?>
    <script src="js/pages/login.js"></script>
</body>
</html>
