<?php
session_start();
require_once 'includes/config.php'; 
require_once 'includes/db.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';
require_once 'includes/settings-functions.php';
requireAuth();

$user = currentUser();

// Check if user is admin
$isAdmin = (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') || 
          (isset($_SESSION['user']['role']) && $_SESSION['user']['role'] === 'admin') ||
          (isset($user['role']) && $user['role'] === 'admin');

// ADMIN ACCESS CONTROL - Only allow admin users
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    // Redirect non-admin users to a different page or show access denied
    header("Location: access-denied.php");
    exit();
}

// Handle form submissions
$success_message = '';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_profile'])) {
        // Update profile information (full name and timezone)
        $fullName = trim($_POST['full_name']);
        $timezone = trim($_POST['timezone']);
        
        // Validate timezone
        $europeTimezones = DateTimeZone::listIdentifiers(DateTimeZone::EUROPE);
        if (!in_array($timezone, $europeTimezones)) {
            $error_message = "Invalid timezone selected";
        } else {
            try {
                $result = query(
                    "UPDATE users SET full_name = ?, timezone = ? WHERE id = ?",
                    [$fullName, $timezone, $user['id']]
                );
                
                if ($result) {
                    $success_message = "Profile updated successfully!";
                    $user = currentUser(); // Refresh user data
                } else {
                    $error_message = "Failed to update profile";
                }
            } catch (Exception $e) {
                $error_message = 'Error: ' . $e->getMessage();
            }
        }
    } elseif (isset($_POST['update_avatar_url']) && $isAdmin) {
        // Update avatar URL (for admin users)
        $avatar_url = trim($_POST['avatar_url']);
        
        // Validate URL format
        if (!empty($avatar_url) && !filter_var($avatar_url, FILTER_VALIDATE_URL)) {
            $error_message = "Invalid avatar URL format";
        } else {
            // Update user avatar URL in database
            $result = updateUserAvatarUrl($user['id'], $avatar_url);
            if ($result['success']) {
                // Update session variables
                $_SESSION['avatar'] = $avatar_url;
                if (isset($_SESSION['user'])) {
                    $_SESSION['user']['avatar'] = $avatar_url;
                }
                
                $success_message = "Avatar URL updated successfully!";
                $user = currentUser();
            } else {
                $error_message = $result['message'] ?? "Failed to update avatar URL";
            }
        }
    } elseif (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
        // Handle avatar upload
        $result = updateUserAvatar($user['id'], $_FILES['avatar']);
        if ($result['success']) {
            $success_message = "Avatar updated successfully!";
            $user = currentUser();
        } else {
            $error_message = $result['message'];
        }
    } elseif (isset($_POST['remove_avatar'])) {
        // Remove avatar
        $result = removeUserAvatar($user['id']);
        if ($result['success']) {
            $success_message = "Avatar removed successfully!";
            $user = currentUser();
        } else {
            $error_message = $result['message'];
        }
    }
}

// Function to update user avatar URL (for admin users)
function updateUserAvatarUrl($userId, $avatarUrl) {
    try {
        $result = query(
            "UPDATE users SET avatar = ? WHERE id = ?",
            [$avatarUrl, $userId]
        );
        
        if ($result) {
            return ['success' => true];
        } else {
            return ['success' => false, 'message' => 'Database update failed'];
        }
    } catch (Exception $e) {
        return ['success' => false, 'message' => 'Error: ' . $e->getMessage()];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php
    $page_title = 'My Profile';
    $page_css = 'settings';
    include 'includes/head.php';
    ?>
</head>
<body>
    <div class="dashboard">
        <!-- Sidebar -->
        <?php include 'includes/sidebar.php'; ?>

        <!-- Main Content -->
        <div class="main-content">
            <!-- Top Navigation -->
            <?php include 'includes/topnav.php'; ?>

            <!-- Content -->
            <div class="content">
                <!-- Page Header -->
                <div class="page-header">
                    <div>
                        <h1><i class="fas fa-user"></i>My Profile</h1>
                        <p>View and manage your account information
                            <?php if ($isAdmin): ?><span class="admin-badge">Admin</span><?php endif; ?></p>
                    </div>
                </div>

                <?php if (!empty($success_message)): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle me-2"></i> <?= $success_message ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
                <?php endif; ?>

                <?php if (!empty($error_message)): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-circle me-2"></i> <?= $error_message ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
                <?php endif; ?>

                <!-- Profile Layout -->
                <div class="profile-container">
                    <div class="row">
                        <!-- Left Column - Profile Information -->
                        <div class="col-lg-8">
                            <!-- Basic Profile Information -->
                            <div class="profile-card">
                                <div class="profile-card-header">
                                    <i class="fas fa-user-circle"></i>
                                    <h4>Profile Information</h4>
                                </div>
                                
                                <form action="" method="POST" enctype="multipart/form-data">
                                    <div class="row">
                                        <div class="col-md-4 mb-4 mb-md-0">
                                            <div class="d-flex flex-column align-items-center">
                                                <div class="avatar-container <?= $isAdmin ? 'admin-avatar-container' : '' ?>">
                                                    <?php if (!empty($user['avatar'])): ?>
                                                        <img src="<?= $user['avatar'] ?>" alt="Profile">
                                                    <?php else: ?>
                                                        <?= substr($user['full_name'] ?? 'U', 0, 1) ?>
                                                    <?php endif; ?>
                                                    <div class="avatar-overlay">
                                                        <i class="fas fa-camera"></i> Change
                                                    </div>
                                                </div>
                                                <input type="file" id="avatar-upload" name="avatar" class="d-none" accept="image/*">
                                                <button type="button" class="btn btn-sm btn-outline-danger mt-2" id="remove-avatar-btn">
                                                    <i class="fas fa-trash-alt me-1"></i> Remove
                                                </button>
                                                <input type="hidden" name="remove_avatar" id="remove_avatar" value="0">
                                                
                                                <?php if ($isAdmin): ?>
                                                <div class="mt-3 text-center">
                                                    <span class="info-badge info-badge-success">
                                                        <i class="fas fa-user-shield"></i> Admin account
                                                    </span>
                                                </div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        <div class="col-md-8">
                                            <div class="mb-3">
                                                <label for="full_name" class="form-label">Full Name</label>
                                                <input type="text" class="form-control" id="full_name" name="full_name" value="<?= htmlspecialchars($user['full_name'] ?? '') ?>" required>
                                            </div>
                                            
                                            <div class="user-info-item">
                                                <div class="user-info-label">Username:</div>
                                                <div class="user-info-value"><?= htmlspecialchars($user['username'] ?? '') ?></div>
                                            </div>
                                            
                                            <div class="user-info-item">
                                                <div class="user-info-label">Role:</div>
                                                <div class="user-info-value">
                                                    <span class="info-badge info-badge-primary">
                                                        <?= htmlspecialchars(ucfirst($user['role'] ?? '')) ?>
                                                    </span>
                                                </div>
                                            </div>

                                            <div class="mb-3">
                                    <label for="timezone" class="form-label">Timezone</label>
                                    <select class="form-select" id="timezone" name="timezone" required>
                                        <?php
                                        $europeTimezones = DateTimeZone::listIdentifiers(DateTimeZone::EUROPE);
                                        foreach ($europeTimezones as $tz) {
                                            $selected = ($tz === ($user['timezone'] ?? 'UTC')) ? 'selected' : '';
                                            echo "<option value=\"$tz\" $selected>$tz</option>";
                                        }
                                        ?>
                                    </select>
                                </div>
                                            
                                            <div class="divider"></div>
                                            
                                            <div class="text-end">
                                                <button type="submit" name="update_profile" class="btn btn-primary">
                                                    <i class="fas fa-save me-1"></i> Save Changes
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </form>
                            </div>
                            
                            <!-- Account Information -->
                            <div class="profile-card">
                                <div class="profile-card-header">
                                    <i class="fas fa-info-circle"></i>
                                    <h4>Account Information</h4>
                                </div>
                                
                                <ul class="account-info-list">
                                    <li>
                                        <span class="info-label">Account Created</span>
                                        <span class="info-value">
                                            <?php 
                                            if (isset($user['created_at'])) {
                                                $created = new DateTime($user['created_at']);
                                                echo $created->format('F j, Y');
                                            } else {
                                                echo 'Not available';
                                            }
                                            ?>
                                        </span>
                                    </li>
                                    <li>
                                        <span class="info-label">Last Login</span>
                                        <span class="info-value">
                                            <?php 
                                            if (isset($user['last_login'])) {
                                                $lastLogin = new DateTime($user['last_login']);
                                                echo $lastLogin->format('F j, Y - g:i A');
                                            } else {
                                                echo 'Not available';
                                            }
                                            ?>
                                        </span>
                                    </li>
                                </ul>
                                
                                <div class="timezone-display mt-3">
                                    <i class="fas fa-clock"></i> Current time in your timezone: 
                                    <strong>
                                        <?php 
                                        $date = new DateTime();
                                        $date->setTimezone(new DateTimeZone($user['timezone'] ?? 'UTC'));
                                        echo $date->format('F j, Y - g:i A');
                                        ?>
                                    </strong>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Right Column - Admin Settings -->
                        <div class="col-lg-4">
                            <?php if ($isAdmin): ?>
                            <!-- Admin Settings Card -->
                            <div class="profile-card">
                                <div class="profile-card-header">
                                    <i class="fas fa-user-shield"></i>
                                    <h4>Admin Settings</h4>
                                </div>
                                
                                <div class="alert alert-info">
                                    <i class="fas fa-info-circle me-2"></i> These settings are only available to administrators.
                                </div>
                                
                                <!-- Admin Avatar URL Form -->
                                <form action="" method="POST">
                                    <div class="mb-4">
                                        <h5><i class="fas fa-image me-2"></i>Avatar URL Settings</h5>
                                        <p class="text-muted small">As an admin, you can directly set your avatar from a URL instead of uploading a file.</p>
                                        
                                        <div class="mb-3">
                                            <label for="avatar_url" class="form-label">Avatar URL</label>
                                            <input type="url" class="form-control" id="avatar_url" name="avatar_url" 
                                                   value="<?= htmlspecialchars($user['avatar'] ?? '') ?>"
                                                   placeholder="https://example.com/avatar.png"
                                                   oninput="previewAvatar(this.value)">
                                            <small class="text-muted">Enter a valid URL to an image</small>
                                        </div>
                                        
                                        <div class="avatar-preview">
                                            <img id="avatar-preview-img" 
                                                 src="<?= htmlspecialchars($user['avatar'] ?? 'img/user-icon.png') ?>" 
                                                 alt="Avatar Preview" 
                                                 onerror="this.src='img/user-icon.png'">
                                        </div>
                                        
                                        <!-- Predefined avatar options -->
                                        <div class="mt-3">
                                            <label class="form-label">Quick Select Avatars</label>
                                            <div class="avatar-options">
                                                <img src="https://cdn-icons-png.flaticon.com/512/2206/2206368.png" class="avatar-option" onclick="selectAvatar(this.src)" alt="Avatar 1">
                                                <img src="https://cdn-icons-png.flaticon.com/512/219/219969.png" class="avatar-option" onclick="selectAvatar(this.src)" alt="Avatar 2">
                                                <img src="https://cdn-icons-png.flaticon.com/512/219/219986.png" class="avatar-option" onclick="selectAvatar(this.src)" alt="Avatar 3">
                                                <img src="https://cdn-icons-png.flaticon.com/512/147/147144.png" class="avatar-option" onclick="selectAvatar(this.src)" alt="Avatar 4">
                                                <img src="https://cdn-icons-png.flaticon.com/512/3135/3135715.png" class="avatar-option" onclick="selectAvatar(this.src)" alt="Avatar 5">
                                                <img src="https://cdn-icons-png.flaticon.com/512/4333/4333609.png" class="avatar-option" onclick="selectAvatar(this.src)" alt="Avatar 6">
                                            </div>
                                        </div>
                                        
                                        <div class="text-end mt-3">
                                            <button type="submit" name="update_avatar_url" class="btn btn-success">
                                                <i class="fas fa-save me-1"></i> Update Avatar URL
                                            </button>
                                        </div>
                                    </div>
                                </form>
                                
                                <div class="admin-section">
                                    <h5><i class="fas fa-users-cog me-2"></i>Admin Privileges</h5>
                                    <ul class="list-group">
                                        <li class="list-group-item d-flex justify-content-between align-items-center">
                                            User Management
                                            <span class="badge bg-success rounded-pill"><i class="fas fa-check"></i></span>
                                        </li>
                                        <li class="list-group-item d-flex justify-content-between align-items-center">
                                            System Settings
                                            <span class="badge bg-success rounded-pill"><i class="fas fa-check"></i></span>
                                        </li>
                                        <li class="list-group-item d-flex justify-content-between align-items-center">
                                            Reports Access
                                            <span class="badge bg-success rounded-pill"><i class="fas fa-check"></i></span>
                                        </li>
                                        <li class="list-group-item d-flex justify-content-between align-items-center">
                                            Financial Data
                                            <span class="badge bg-success rounded-pill"><i class="fas fa-check"></i></span>
                                        </li>
                                    </ul>
                                </div>
                            </div>
                            <?php else: ?>
                            <!-- Regular User Card -->
                            <div class="profile-card">
                                <div class="profile-card-header">
                                    <i class="fas fa-info-circle"></i>
                                    <h4>Account Status</h4>
                                </div>
                                
                                <div class="text-center py-4">
                                    <div class="mb-3">
                                        <i class="fas fa-user-check text-success" style="font-size: 3rem;"></i>
                                    </div>
                                    <h5>Your account is active</h5>
                                    <p class="text-muted">You have access to all standard user features</p>
                                </div>
                                
                                <div class="divider"></div>
                                
                                <div class="user-info-item">
                                    <div class="user-info-label">Account Type:</div>
                                    <div class="user-info-value">
                                        <span class="info-badge info-badge-primary">
                                            <?= htmlspecialchars(ucfirst($user['role'] ?? 'User')) ?>
                                        </span>
                                    </div>
                                </div>
                                
                                <div class="user-info-item">
                                    <div class="user-info-label">Status:</div>
                                    <div class="user-info-value">
                                        <span class="info-badge info-badge-success">Active</span>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Help Card -->
                            <div class="profile-card">
                                <div class="profile-card-header">
                                    <i class="fas fa-question-circle"></i>
                                    <h4>Need Help?</h4>
                                </div>
                                
                                <p>If you need assistance with your account or have questions, please contact your administrator.</p>
                                
                                <div class="d-grid gap-2">
                                    <a href="mailto:admin@example.com" class="btn btn-outline-primary">
                                        <i class="fas fa-envelope me-2"></i> Contact Admin
                                    </a>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- JavaScript Libraries -->
    <?php include 'includes/scripts.php'; ?>
    
    <script src="assets/js/pages/settings.js"></script>
</body>
</html>