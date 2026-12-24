<?php
require_once 'includes/config.php';
require_once 'includes/db.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';
requireAuth();

// ADMIN ACCESS CONTROL - Only allow admin users
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: access-denied.php");
    exit();
}

// Handle Add Testimonial submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_testimonial'])) {
    try {
        // Validate required fields
        $required = ['name', 'message', 'rating'];
        foreach ($required as $field) {
            if (empty($_POST[$field])) {
                throw new Exception("Missing required field: $field");
            }
        }

        $data = [
            'name' => filter_var($_POST['name'], FILTER_SANITIZE_STRING),
            'position' => filter_var($_POST['position'] ?? '', FILTER_SANITIZE_STRING),
            'company' => filter_var($_POST['company'] ?? '', FILTER_SANITIZE_STRING),
            'message' => filter_var($_POST['message'], FILTER_SANITIZE_STRING),
            'rating' => (int)$_POST['rating'],
            'is_active' => isset($_POST['is_active']) ? 1 : 0
        ];

        // Validate rating
        if ($data['rating'] < 1 || $data['rating'] > 5) {
            throw new Exception("Rating must be between 1 and 5");
        }

        // Handle image upload
        $image_path = 'img/testimonial/default.png';
        if (isset($_FILES['testimonial_image']) && $_FILES['testimonial_image']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = 'img/testimonial/';
            
            // Create directory if it doesn't exist
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            
            // Validate file type and size
            $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            $max_size = 5 * 1024 * 1024; // 5MB
            
            if (!in_array($_FILES['testimonial_image']['type'], $allowed_types)) {
                throw new Exception('Invalid file type. Only JPG, PNG, GIF, and WebP files are allowed.');
            }
            
            if ($_FILES['testimonial_image']['size'] > $max_size) {
                throw new Exception('File size too large. Maximum size is 5MB.');
            }
            
            $file_extension = pathinfo($_FILES['testimonial_image']['name'], PATHINFO_EXTENSION);
            $image_path = $upload_dir . uniqid('testimonial_') . '.' . $file_extension;
            
            if (!move_uploaded_file($_FILES['testimonial_image']['tmp_name'], $image_path)) {
                throw new Exception('Failed to upload image file');
            }
        }

        // Insert testimonial into database
        $stmt = $pdo->prepare("INSERT INTO testimonials 
            (name, position, company, message, rating, image_path, is_active) 
            VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $data['name'],
            $data['position'],
            $data['company'],
            $data['message'],
            $data['rating'],
            $image_path,
            $data['is_active']
        ]);

        $_SESSION['success_message'] = 'Testimonial added successfully!';
        header('Location: testimonials.php');
        exit;

    } catch (Throwable $e) {
        // Delete uploaded file if it exists and there was an error
        if (isset($image_path) && $image_path !== 'img/testimonial/default.png' && file_exists($image_path)) {
            unlink($image_path);
        }
        $_SESSION['error_message'] = 'Error adding testimonial: ' . $e->getMessage();
        header('Location: testimonials.php');
        exit;
    }
}

// Handle AJAX edit requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_testimonial'])) {
    try {
        $required = ['testimonial_id', 'name', 'message', 'rating'];
        foreach ($required as $field) {
            if (empty($_POST[$field])) {
                throw new Exception("Missing required field: $field");
            }
        }

        $data = [
            'testimonial_id' => (int)$_POST['testimonial_id'],
            'name' => filter_var($_POST['name'], FILTER_SANITIZE_STRING),
            'position' => filter_var($_POST['position'] ?? '', FILTER_SANITIZE_STRING),
            'company' => filter_var($_POST['company'] ?? '', FILTER_SANITIZE_STRING),
            'message' => filter_var($_POST['message'], FILTER_SANITIZE_STRING),
            'rating' => (int)$_POST['rating'],
            'is_active' => isset($_POST['is_active']) ? 1 : 0
        ];

        // Validate rating
        if ($data['rating'] < 1 || $data['rating'] > 5) {
            throw new Exception("Rating must be between 1 and 5");
        }

        // Get current image path
        $stmt = $pdo->prepare("SELECT image_path FROM testimonials WHERE id = ?");
        $stmt->execute([$data['testimonial_id']]);
        $current_image = $stmt->fetchColumn();

        $image_path = $current_image;

        // Handle new image upload
        if (isset($_FILES['testimonial_image']) && $_FILES['testimonial_image']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = 'img/testimonial/';
            
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            
            $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            $max_size = 5 * 1024 * 1024;
            
            if (!in_array($_FILES['testimonial_image']['type'], $allowed_types)) {
                throw new Exception('Invalid file type. Only JPG, PNG, GIF, and WebP files are allowed.');
            }
            
            if ($_FILES['testimonial_image']['size'] > $max_size) {
                throw new Exception('File size too large. Maximum size is 5MB.');
            }
            
            $file_extension = pathinfo($_FILES['testimonial_image']['name'], PATHINFO_EXTENSION);
            $new_image_path = $upload_dir . uniqid('testimonial_') . '.' . $file_extension;
            
            if (move_uploaded_file($_FILES['testimonial_image']['tmp_name'], $new_image_path)) {
                // Delete old image if it's not the default
                if ($current_image && $current_image !== 'img/testimonial/default.png' && file_exists($current_image)) {
                    unlink($current_image);
                }
                $image_path = $new_image_path;
            }
        }

        // Update testimonial
        $stmt = $pdo->prepare("UPDATE testimonials SET
            name = ?, position = ?, company = ?, message = ?, rating = ?, image_path = ?, is_active = ?
            WHERE id = ?");
        $stmt->execute([
            $data['name'],
            $data['position'],
            $data['company'],
            $data['message'],
            $data['rating'],
            $image_path,
            $data['is_active'],
            $data['testimonial_id']
        ]);

        // Get updated testimonial data
        $stmt = $pdo->prepare("SELECT * FROM testimonials WHERE id = ?");
        $stmt->execute([$data['testimonial_id']]);
        $updatedTestimonial = $stmt->fetch(PDO::FETCH_ASSOC);

        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'testimonial' => $updatedTestimonial
        ]);
        exit;

    } catch (Throwable $e) {
        header('Content-Type: application/json');
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'error' => 'Server error: ' . $e->getMessage()
        ]);
        exit;
    }
}

// Handle delete testimonial requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_testimonial'])) {
    try {
        $testimonial_id = (int)$_POST['testimonial_id'];
        
        if (!$testimonial_id) {
            throw new Exception("Invalid testimonial ID");
        }

        // Get the image path before deleting
        $stmt = $pdo->prepare("SELECT image_path FROM testimonials WHERE id = ?");
        $stmt->execute([$testimonial_id]);
        $image_path = $stmt->fetchColumn();

        if (!$image_path) {
            throw new Exception("Testimonial not found");
        }

        // Delete the testimonial record
        $stmt = $pdo->prepare("DELETE FROM testimonials WHERE id = ?");
        $stmt->execute([$testimonial_id]);

        // Delete the image file if it's not the default
        if ($image_path && $image_path !== 'img/testimonial/default.png' && file_exists($image_path)) {
            unlink($image_path);
        }

        $_SESSION['success_message'] = 'Testimonial deleted successfully!';
        header('Location: testimonials.php');
        exit;

    } catch (Throwable $e) {
        $_SESSION['error_message'] = 'Error deleting testimonial: ' . $e->getMessage();
        header('Location: testimonials.php');
        exit;
    }
}

// Handle toggle active status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_status'])) {
    try {
        $testimonial_id = (int)$_POST['testimonial_id'];
        $new_status = (int)$_POST['new_status'];
        
        $stmt = $pdo->prepare("UPDATE testimonials SET is_active = ? WHERE id = ?");
        $stmt->execute([$new_status, $testimonial_id]);
        
        $_SESSION['success_message'] = 'Testimonial status updated successfully!';
        header('Location: testimonials.php');
        exit;
        
    } catch (Throwable $e) {
        $_SESSION['error_message'] = 'Error updating status: ' . $e->getMessage();
        header('Location: testimonials.php');
        exit;
    }
}

// Get filter parameters
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';

try {
    $query = "SELECT * FROM testimonials WHERE 1=1";
    $params = [];

    if (!empty($search)) {
        $query .= " AND (name LIKE ? OR company LIKE ? OR message LIKE ?)";
        $search_param = "%$search%";
        $params[] = $search_param;
        $params[] = $search_param;
        $params[] = $search_param;
    }

    if ($status_filter !== '') {
        $query .= " AND is_active = ?";
        $params[] = (int)$status_filter;
    }

    $query .= " ORDER BY created_at DESC";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $testimonials = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Exception $e) {
    error_log("Database error: " . $e->getMessage());
    $error_message = "Unable to load testimonials data.";
    $testimonials = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php
    $page_title = 'Testimonials Management';
    $page_css = 'testimonials';
    include 'includes/head.php';
    ?>
</head>
<body>
    <div class="dashboard">
        <?php include 'includes/sidebar.php'; ?>
        
        <div class="main-content">
            <?php include 'includes/topnav.php'; ?>

            <div class="content">
                <div class="page-header">
                    <div>
                        <h1><i class="fas fa-quote-right"></i>Testimonials Management</h1>
                        <p>Choose what customers say on the website</p>
                    </div>
                    <div class="page-actions">
                        <button class="btn btn-primary" onclick="openModal('addTestimonialModal')"><i class="fas fa-plus me-2"></i>Add Testimonial</button>
                    </div>
                </div>

                <!-- Messages -->
                <?php if (isset($_SESSION['success_message'])): ?>
                    <div class="alert alert-success alert-dismissible fade show">
                        <?= htmlspecialchars($_SESSION['success_message']) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php unset($_SESSION['success_message']); ?>
                <?php endif; ?>

                <?php if (isset($_SESSION['error_message'])): ?>
                    <div class="alert alert-danger alert-dismissible fade show">
                        <?= htmlspecialchars($_SESSION['error_message']) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php unset($_SESSION['error_message']); ?>
                <?php endif; ?>

                <!-- Filter Form -->
                <form method="GET" class="row g-3 mb-4">
                    <div class="col-md-6 col-sm-12">
                        <input type="text" name="search" class="form-control" 
                               placeholder="Search by name, company, or message" value="<?= htmlspecialchars($search) ?>">
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <select name="status" class="form-select">
                            <option value="">All Status</option>
                            <option value="1" <?= $status_filter === '1' ? 'selected' : '' ?>>Active</option>
                            <option value="0" <?= $status_filter === '0' ? 'selected' : '' ?>>Inactive</option>
                        </select>
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <button type="submit" class="btn btn-danger w-100">Filter</button>
                    </div>
                </form>

                <!-- Testimonials Table -->
                <div class="card shadow">
                    <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
                        <h5 class="card-title mb-0">Testimonials</h5>
                        <div class="d-flex gap-2 mt-2 mt-md-0">
                            <div class="input-group">
                                <input type="text" id="tableSearch" class="form-control" placeholder="Quick search...">
                                <button class="btn btn-outline-secondary" type="button">
                                    <i class="fas fa-search"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <?php if (empty($testimonials)): ?>
                            <div class="alert alert-info mb-0 m-3">No testimonials found.</div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Image</th>
                                            <th>Name</th>
                                            <th>Position</th>
                                            <th>Company</th>
                                            <th>Rating</th>
                                            <th>Message</th>
                                            <th>Status</th>
                                            <th>Created</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($testimonials as $testimonial): ?>
                                        <tr data-id="<?= $testimonial['id'] ?>">
                                            <td>
                                                <img src="<?= htmlspecialchars($testimonial['image_path']) ?>" 
                                                     alt="<?= htmlspecialchars($testimonial['name']) ?>" 
                                                     class="testimonial-image"
                                                     onerror="this.onerror=null; this.src='assets/img/user-icon.svg'">
                                            </td>
                                            <td><?= htmlspecialchars($testimonial['name']) ?></td>
                                            <td><?= htmlspecialchars($testimonial['position'] ?: 'N/A') ?></td>
                                            <td><?= htmlspecialchars($testimonial['company'] ?: 'N/A') ?></td>
                                            <td>
                                                <div class="rating-stars">
                                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                                        <i class="fas fa-star<?= $i <= $testimonial['rating'] ? '' : '-o' ?>"></i>
                                                    <?php endfor; ?>
                                                    <small class="text-muted">(<?= $testimonial['rating'] ?>)</small>
                                                </div>
                                            </td>
                                            <td>
                                                <div style="max-width: 200px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" 
                                                     title="<?= htmlspecialchars($testimonial['message']) ?>">
                                                    <?= htmlspecialchars(substr($testimonial['message'], 0, 50)) ?>...
                                                </div>
                                            </td>
                                            <td>
                                                <form method="POST" class="d-inline">
                                                    <input type="hidden" name="testimonial_id" value="<?= $testimonial['id'] ?>">
                                                    <input type="hidden" name="new_status" value="<?= $testimonial['is_active'] ? 0 : 1 ?>">
                                                    <button type="submit" name="toggle_status" 
                                                            class="btn btn-sm status-badge <?= $testimonial['is_active'] ? 'btn-success' : 'btn-secondary' ?>"
                                                            title="Click to toggle status">
                                                        <?= $testimonial['is_active'] ? 'Active' : 'Inactive' ?>
                                                    </button>
                                                </form>
                                            </td>
                                            <td><?= htmlspecialchars(date('M j, Y', strtotime($testimonial['created_at']))) ?></td>
                                            <td>
                                                <div class="btn-group">
                                                    <button type="button" class="btn btn-sm btn-outline-primary" 
                                                        onclick="openEditModal(<?= htmlspecialchars(json_encode($testimonial)) ?>)" title="Edit">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    <form method="POST" class="d-inline" onsubmit="return confirmDelete(event)">
                                                        <input type="hidden" name="testimonial_id" value="<?= $testimonial['id'] ?>">
                                                        <button type="submit" name="delete_testimonial" class="btn btn-sm btn-outline-danger" title="Delete">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="card-footer">
                        <div class="d-flex justify-content-between align-items-center flex-wrap">
                            <div class="text-muted small">
                                Total: <?= count($testimonials) ?> testimonials
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Add Testimonial Modal -->
            <div id="addTestimonialModal" class="custom-modal">
                <div class="custom-modal-content">
                    <div class="custom-modal-header">
                        <h5><i class="fas fa-plus me-2"></i>Add New Testimonial</h5>
                        <button class="custom-modal-close" onclick="closeModal('addTestimonialModal')">&times;</button>
                    </div>
                    <form method="POST" enctype="multipart/form-data" id="addTestimonialForm">
                        <div class="custom-modal-body">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Name *</label>
                                    <input type="text" class="form-control" name="name" required>
                                </div>
                                
                                <div class="col-md-6">
                                    <label class="form-label">Position</label>
                                    <input type="text" class="form-control" name="position" placeholder="e.g., CEO, Manager">
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label">Company</label>
                                    <input type="text" class="form-control" name="company" placeholder="Company name">
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label">Rating *</label>
                                    <select class="form-select" name="rating" required>
                                        <option value="">Select Rating</option>
                                        <option value="5">⭐⭐⭐⭐⭐ (5 stars)</option>
                                        <option value="4">⭐⭐⭐⭐ (4 stars)</option>
                                        <option value="3">⭐⭐⭐ (3 stars)</option>
                                        <option value="2">⭐⭐ (2 stars)</option>
                                        <option value="1">⭐ (1 star)</option>
                                    </select>
                                </div>

                                <div class="col-12">
                                    <label class="form-label">Message *</label>
                                    <textarea class="form-control" name="message" rows="4" required 
                                              placeholder="Enter the testimonial message..."></textarea>
                                </div>

                                <div class="col-12">
                                    <label class="form-label">Profile Image</label>
                                    <div class="file-upload-area" onclick="document.getElementById('add_image_input').click()">
                                        <i class="fas fa-cloud-upload-alt fa-2x text-muted mb-2"></i>
                                        <p class="mb-0">Click to upload image or drag and drop</p>
                                        <small class="text-muted">JPG, PNG, GIF, WebP (Max 5MB)</small>
                                    </div>
                                    <input type="file" id="add_image_input" name="testimonial_image" 
                                           accept="image/*" style="display: none;" onchange="previewImage(this, 'add_image_preview')">
                                    <img id="add_image_preview" class="image-preview" style="display: none;">
                                </div>

                                <div class="col-12">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="is_active" id="add_is_active" checked>
                                        <label class="form-check-label" for="add_is_active">
                                            Active (visible on website)
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="custom-modal-footer">
                            <button type="button" class="btn btn-secondary" onclick="closeModal('addTestimonialModal')">Close</button>
                            <button type="submit" name="add_testimonial" class="btn btn-danger">
                                <i class="fas fa-save me-2"></i>Save Testimonial
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Edit Testimonial Modal -->
            <div id="editTestimonialModal" class="custom-modal">
                <div class="custom-modal-content">
                    <div class="custom-modal-header">
                        <h5><i class="fas fa-edit me-2"></i>Edit Testimonial</h5>
                        <button class="custom-modal-close" onclick="closeModal('editTestimonialModal')">&times;</button>
                    </div>
                    <form id="editTestimonialForm" enctype="multipart/form-data">
                        <div class="custom-modal-body">
                            <input type="hidden" name="edit_testimonial" value="1">
                            <input type="hidden" name="testimonial_id" id="edit_testimonial_id">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Name *</label>
                                    <input type="text" class="form-control" name="name" id="edit_name" required>
                                </div>
                                
                                <div class="col-md-6">
                                    <label class="form-label">Position</label>
                                    <input type="text" class="form-control" name="position" id="edit_position">
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label">Company</label>
                                    <input type="text" class="form-control" name="company" id="edit_company">
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label">Rating *</label>
                                    <select class="form-select" name="rating" id="edit_rating" required>
                                        <option value="5">⭐⭐⭐⭐⭐ (5 stars)</option>
                                        <option value="4">⭐⭐⭐⭐ (4 stars)</option>
                                        <option value="3">⭐⭐⭐ (3 stars)</option>
                                        <option value="2">⭐⭐ (2 stars)</option>
                                        <option value="1">⭐ (1 star)</option>
                                    </select>
                                </div>

                                <div class="col-12">
                                    <label class="form-label">Message *</label>
                                    <textarea class="form-control" name="message" id="edit_message" rows="4" required></textarea>
                                </div>

                                <div class="col-12">
                                    <label class="form-label">Profile Image</label>
                                    <div class="file-upload-area" onclick="document.getElementById('edit_image_input').click()">
                                        <i class="fas fa-cloud-upload-alt fa-2x text-muted mb-2"></i>
                                        <p class="mb-0">Click to upload new image or drag and drop</p>
                                        <small class="text-muted">JPG, PNG, GIF, WebP (Max 5MB)</small>
                                    </div>
                                    <input type="file" id="edit_image_input" name="testimonial_image" 
                                           accept="image/*" style="display: none;" onchange="previewImage(this, 'edit_image_preview')">
                                    <img id="edit_image_preview" class="image-preview" style="display: none;">
                                    <div id="current_image_container" class="mt-2">
                                        <small class="text-muted">Current image:</small><br>
                                        <img id="current_image" class="image-preview">
                                    </div>
                                </div>

                                <div class="col-12">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="is_active" id="edit_is_active">
                                        <label class="form-check-label" for="edit_is_active">
                                            Active (visible on website)
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="custom-modal-footer">
                            <button type="button" class="btn btn-secondary" onclick="closeModal('editTestimonialModal')">Close</button>
                            <button type="submit" class="btn btn-primary" id="editSubmitBtn">
                                <i class="fas fa-save me-2"></i>Update Testimonial
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <?php include 'includes/scripts.php'; ?>
    
    <script src="assets/js/pages/testimonials.js"></script>
</body>
</html>
