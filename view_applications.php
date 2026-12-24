<?php
include_once 'config.php';

// Check if user is admin or manager
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'] ?? '', ['admin', 'manager'])) {
    header('Location: login.php');
    exit();
}

// Handle status updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $application_id = (int)$_POST['application_id'];
    $new_status = $_POST['status'];
    $notes = trim($_POST['notes'] ?? '');
    
    $update_stmt = $conn->prepare("UPDATE job_applications SET status = ?, notes = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
    $update_stmt->bind_param("ssi", $new_status, $notes, $application_id);
    
    if ($update_stmt->execute()) {
        $success_message = "Application status updated successfully!";
    } else {
        $error_message = "Error updating application status.";
    }
    $update_stmt->close();
}

// Get all applications with pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 10;
$offset = ($page - 1) * $per_page;

// Filter by status if provided
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$where_clause = '';
$params = [];

if ($status_filter && in_array($status_filter, ['pending', 'reviewed', 'interviewed', 'hired', 'rejected'])) {
    $where_clause = 'WHERE status = ?';
    $params[] = $status_filter;
}

// Get total count
$count_query = "SELECT COUNT(*) as total FROM job_applications $where_clause";
$count_stmt = $conn->prepare($count_query);
if (!empty($params)) {
    $count_stmt->bind_param("s", $params[0]);
}
$count_stmt->execute();
$total_applications = $count_stmt->get_result()->fetch_assoc()['total'];
$count_stmt->close();

// Get applications
$applications_query = "SELECT * FROM job_applications $where_clause ORDER BY application_date DESC LIMIT ? OFFSET ?";
$applications_stmt = $conn->prepare($applications_query);

if (!empty($params)) {
    $applications_stmt->bind_param("sii", $params[0], $per_page, $offset);
} else {
    $applications_stmt->bind_param("ii", $per_page, $offset);
}

$applications_stmt->execute();
$applications_result = $applications_stmt->get_result();
$applications_stmt->close();

$total_pages = ceil($total_applications / $per_page);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php
    $page_title = 'Job Applications';
    $page_css = 'view-applications';
    include 'includes/head.php';
    ?>
</head>

<body>
    <?php $active_page = ''; include 'includes/header.php'; ?>
    <?php
    $banner_title = 'Job Applications';
    include 'includes/page-banner.php';
    ?>

    <main class="site-main page-applications">
        <div class="container">
            <!-- Success/Error Messages -->
            <?php if (isset($success_message)): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle me-2"></i>
                    <?= htmlspecialchars($success_message) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <?php if (isset($error_message)): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    <?= htmlspecialchars($error_message) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <!-- Statistics Cards -->
            <div class="row mb-4">
                <?php
                // Get statistics
                $stats_query = "SELECT 
                    COUNT(*) as total,
                    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
                    SUM(CASE WHEN status = 'reviewed' THEN 1 ELSE 0 END) as reviewed,
                    SUM(CASE WHEN status = 'interviewed' THEN 1 ELSE 0 END) as interviewed,
                    SUM(CASE WHEN status = 'hired' THEN 1 ELSE 0 END) as hired,
                    SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected
                    FROM job_applications";
                $stats_result = $conn->query($stats_query);
                $stats = $stats_result->fetch_assoc();
                ?>
                <div class="col-md-2 mb-3">
                    <div class="stats-card">
                        <div class="stats-number"><?= $stats['total'] ?></div>
                        <div class="stats-label">Total</div>
                    </div>
                </div>
                <div class="col-md-2 mb-3">
                    <div class="stats-card">
                        <div class="stats-number"><?= $stats['pending'] ?></div>
                        <div class="stats-label">Pending</div>
                    </div>
                </div>
                <div class="col-md-2 mb-3">
                    <div class="stats-card">
                        <div class="stats-number"><?= $stats['reviewed'] ?></div>
                        <div class="stats-label">Reviewed</div>
                    </div>
                </div>
                <div class="col-md-2 mb-3">
                    <div class="stats-card">
                        <div class="stats-number"><?= $stats['interviewed'] ?></div>
                        <div class="stats-label">Interviewed</div>
                    </div>
                </div>
                <div class="col-md-2 mb-3">
                    <div class="stats-card">
                        <div class="stats-number"><?= $stats['hired'] ?></div>
                        <div class="stats-label">Hired</div>
                    </div>
                </div>
                <div class="col-md-2 mb-3">
                    <div class="stats-card">
                        <div class="stats-number"><?= $stats['rejected'] ?></div>
                        <div class="stats-label">Rejected</div>
                    </div>
                </div>
            </div>

            <!-- Filter Card -->
            <div class="card filter-card">
                <div class="card-body">
                    <form method="GET" class="row g-3 align-items-end">
                        <div class="col-md-4">
                            <label for="status" class="form-label">
                                <i class="fas fa-filter me-2"></i>Filter by Status:
                            </label>
                            <select name="status" id="status" class="form-select">
                                <option value="">All Applications</option>
                                <option value="pending" <?= $status_filter === 'pending' ? 'selected' : '' ?>>Pending</option>
                                <option value="reviewed" <?= $status_filter === 'reviewed' ? 'selected' : '' ?>>Reviewed</option>
                                <option value="interviewed" <?= $status_filter === 'interviewed' ? 'selected' : '' ?>>Interviewed</option>
                                <option value="hired" <?= $status_filter === 'hired' ? 'selected' : '' ?>>Hired</option>
                                <option value="rejected" <?= $status_filter === 'rejected' ? 'selected' : '' ?>>Rejected</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-danger w-100">
                                <i class="fas fa-search me-2"></i>Filter
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Applications Table -->
            <div class="card">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-custom mb-0">
                            <thead>
                                <tr>
                                    <th><i class="fas fa-hashtag me-2"></i>ID</th>
                                    <th><i class="fas fa-user me-2"></i>Name</th>
                                    <th><i class="fas fa-envelope me-2"></i>Email</th>
                                    <th><i class="fas fa-briefcase me-2"></i>Position</th>
                                    <th><i class="fas fa-calendar me-2"></i>Applied</th>
                                    <th><i class="fas fa-flag me-2"></i>Status</th>
                                    <th><i class="fas fa-cogs me-2"></i>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($applications_result && $applications_result->num_rows > 0): ?>
                                    <?php while ($app = $applications_result->fetch_assoc()): ?>
                                        <tr>
                                            <td><strong>#<?= $app['id'] ?></strong></td>
                                            <td><?= htmlspecialchars($app['full_name']) ?></td>
                                            <td><?= htmlspecialchars($app['email']) ?></td>
                                            <td><?= htmlspecialchars($app['position']) ?></td>
                                            <td><?= date('M j, Y', strtotime($app['application_date'])) ?></td>
                                            <td>
                                                <span class="badge status-<?= $app['status'] ?> status-badge">
                                                    <?= ucfirst($app['status']) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <button class="btn btn-sm btn-primary me-1" data-bs-toggle="modal" data-bs-target="#viewModal<?= $app['id'] ?>">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                                <button class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#updateModal<?= $app['id'] ?>">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                            </td>
                                        </tr>

                                        <!-- View Modal -->
                                        <div class="modal fade" id="viewModal<?= $app['id'] ?>" tabindex="-1" aria-labelledby="viewModalLabel<?= $app['id'] ?>" aria-hidden="true">
                                            <div class="modal-dialog modal-lg">
                                                <div class="modal-content">
                                                    <div class="modal-header">
                                                        <h5 class="modal-title" id="viewModalLabel<?= $app['id'] ?>">
                                                            <i class="fas fa-user-circle me-2"></i>
                                                            Application Details - <?= htmlspecialchars($app['full_name']) ?>
                                                        </h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                    </div>
                                                    <div class="modal-body">
                                                        <div class="row mb-3">
                                                            <div class="col-md-6">
                                                                <strong><i class="fas fa-user me-2 text-primary"></i>Full Name:</strong><br>
                                                                <span class="ms-4"><?= htmlspecialchars($app['full_name']) ?></span>
                                                            </div>
                                                            <div class="col-md-6">
                                                                <strong><i class="fas fa-envelope me-2 text-primary"></i>Email:</strong><br>
                                                                <span class="ms-4"><?= htmlspecialchars($app['email']) ?></span>
                                                            </div>
                                                        </div>
                                                        <div class="row mb-3">
                                                            <div class="col-md-6">
                                                                <strong><i class="fas fa-briefcase me-2 text-primary"></i>Position:</strong><br>
                                                                <span class="ms-4"><?= htmlspecialchars($app['position']) ?></span>
                                                            </div>
                                                            <div class="col-md-6">
                                                                <strong><i class="fas fa-flag me-2 text-primary"></i>Status:</strong><br>
                                                                <span class="ms-4">
                                                                    <span class="badge status-<?= $app['status'] ?> status-badge">
                                                                        <?= ucfirst($app['status']) ?>
                                                                    </span>
                                                                </span>
                                                            </div>
                                                        </div>
                                                        <div class="mb-3">
                                                            <strong><i class="fas fa-user-edit me-2 text-primary"></i>About Themselves:</strong><br>
                                                            <div class="ms-4 mt-2 p-3 bg-light rounded">
                                                                <?= nl2br(htmlspecialchars($app['about_yourself'])) ?>
                                                            </div>
                                                        </div>
                                                        
                                                        <?php if (!empty($app['notes'])): ?>
                                                            <div class="mb-3">
                                                                <strong><i class="fas fa-sticky-note me-2 text-warning"></i>Admin Notes:</strong><br>
                                                                <div class="ms-4 mt-2 p-3 bg-warning bg-opacity-10 rounded border-start border-warning border-3">
                                                                    <?= nl2br(htmlspecialchars($app['notes'])) ?>
                                                                </div>
                                                            </div>
                                                        <?php endif; ?>
                                                        
                                                        <div class="border-top pt-3">
                                                            <small class="text-muted">
                                                                <i class="fas fa-calendar-plus me-2"></i>Applied: <?= date('F j, Y \a\t g:i A', strtotime($app['application_date'])) ?><br>
                                                                <i class="fas fa-calendar-check me-2"></i>Last Updated: <?= date('F j, Y \a\t g:i A', strtotime($app['updated_at'])) ?>
                                                            </small>
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                                                            <i class="fas fa-times me-2"></i>Close
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Update Modal -->
                                        <div class="modal fade" id="updateModal<?= $app['id'] ?>" tabindex="-1" aria-labelledby="updateModalLabel<?= $app['id'] ?>" aria-hidden="true">
                                            <div class="modal-dialog">
                                                <div class="modal-content">
                                                    <form method="POST">
                                                        <div class="modal-header">
                                                            <h5 class="modal-title" id="updateModalLabel<?= $app['id'] ?>">
                                                                <i class="fas fa-edit me-2"></i>Update Application Status
                                                            </h5>
                                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                        </div>
                                                        <div class="modal-body">
                                                            <input type="hidden" name="application_id" value="<?= $app['id'] ?>">
                                                            
                                                            <div class="mb-3">
                                                                <label class="form-label"><i class="fas fa-user me-2"></i>Applicant:</label>
                                                                <div class="p-2 bg-light rounded">
                                                                    <strong><?= htmlspecialchars($app['full_name']) ?></strong> - <?= htmlspecialchars($app['position']) ?>
                                                                </div>
                                                            </div>
                                                            
                                                            <div class="mb-3">
                                                                <label for="status<?= $app['id'] ?>" class="form-label">
                                                                    <i class="fas fa-flag me-2"></i>Status:
                                                                </label>
                                                                <select class="form-select" name="status" id="status<?= $app['id'] ?>" required>
                                                                    <option value="pending" <?= $app['status'] === 'pending' ? 'selected' : '' ?>>Pending</option>
                                                                    <option value="reviewed" <?= $app['status'] === 'reviewed' ? 'selected' : '' ?>>Reviewed</option>
                                                                    <option value="interviewed" <?= $app['status'] === 'interviewed' ? 'selected' : '' ?>>Interviewed</option>
                                                                    <option value="hired" <?= $app['status'] === 'hired' ? 'selected' : '' ?>>Hired</option>
                                                                    <option value="rejected" <?= $app['status'] === 'rejected' ? 'selected' : '' ?>>Rejected</option>
                                                                </select>
                                                            </div>
                                                            
                                                            <div class="mb-3">
                                                                <label for="notes<?= $app['id'] ?>" class="form-label">
                                                                    <i class="fas fa-sticky-note me-2"></i>Admin Notes:
                                                                </label>
                                                                <textarea class="form-control" name="notes" id="notes<?= $app['id'] ?>" rows="3" placeholder="Add any notes about this application..."><?= htmlspecialchars($app['notes'] ?? '') ?></textarea>
                                                            </div>
                                                        </div>
                                                        <div class="modal-footer">
                                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                                                                <i class="fas fa-times me-2"></i>Cancel
                                                            </button>
                                                            <button type="submit" name="update_status" class="btn btn-primary">
                                                                <i class="fas fa-save me-2"></i>Update Status
                                                            </button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="7" class="text-center py-5">
                                            <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                                            <h5 class="text-muted">No applications found</h5>
                                            <p class="text-muted">
                                                <?php if ($status_filter): ?>
                                                    No applications with status "<?= ucfirst($status_filter) ?>" found.
                                                <?php else: ?>
                                                    No job applications have been submitted yet.
                                                <?php endif; ?>
                                            </p>
                                            <a href="work.php" class="btn btn-outline-danger">
                                                <i class="fas fa-plus me-2"></i>View Job Application Form
                                            </a>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
                <nav aria-label="Applications pagination" class="mt-4">
                    <ul class="pagination">
                        <?php if ($page > 1): ?>
                            <li class="page-item">
                                <a class="page-link" href="?page=<?= $page - 1 ?><?= $status_filter ? '&status=' . $status_filter : '' ?>">
                                    <i class="fas fa-chevron-left"></i> Previous
                                </a>
                            </li>
                        <?php endif; ?>
                        
                        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                            <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                                <a class="page-link" href="?page=<?= $i ?><?= $status_filter ? '&status=' . $status_filter : '' ?>"><?= $i ?></a>
                            </li>
                        <?php endfor; ?>
                        
                        <?php if ($page < $total_pages): ?>
                            <li class="page-item">
                                <a class="page-link" href="?page=<?= $page + 1 ?><?= $status_filter ? '&status=' . $status_filter : '' ?>">
                                    Next <i class="fas fa-chevron-right"></i>
                                </a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </nav>
            <?php endif; ?>
        </div>
    </main>

    <?php include 'includes/footer.php'; ?>

    <?php include 'includes/scripts.php'; ?>
    <script src="js/pages/view-applications.js"></script>
</body>
</html>
