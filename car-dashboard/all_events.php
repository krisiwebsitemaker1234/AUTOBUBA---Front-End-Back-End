<?php
session_start();
require_once 'includes/config.php';
require_once 'includes/db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

// ADMIN ACCESS CONTROL - Only allow admin users
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    // Redirect non-admin users to a different page or show access denied
    header("Location: access-denied.php");
    exit();
}

// Get user info
$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if (!$user) {
    session_destroy();
    header('Location: ../login.php');
    exit();
}

// Delete an event (same rule as calendar.php: only your own events)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_event'])) {
    header('Content-Type: application/json');
    $stmt = $pdo->prepare("DELETE FROM calendar_events WHERE id = ? AND user_id = ?");
    $stmt->execute([intval($_POST['event_id'] ?? 0), $user_id]);
    $deleted = $stmt->rowCount() > 0;
    echo json_encode(['success' => $deleted, 'message' => $deleted ? 'Event deleted' : 'Event not found']);
    exit();
}

// Handle search and filters
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$type_filter = isset($_GET['type']) ? $_GET['type'] : '';
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';

// Build query
// An event counts as completed once its end time has passed
$query = "SELECT e.*, u.username as created_by_name,
          IF(e.end_time >= NOW(), 'scheduled', 'completed') as status
          FROM calendar_events e
          LEFT JOIN users u ON e.user_id = u.id WHERE 1=1";
$params = [];

if (!empty($search)) {
    $query .= " AND (e.title LIKE ? OR e.notes LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if (!empty($status_filter)) {
    $query .= " AND IF(e.end_time >= NOW(), 'scheduled', 'completed') = ?";
    $params[] = $status_filter;
}

if (!empty($type_filter)) {
    $query .= " AND e.event_type = ?";
    $params[] = $type_filter;
}

if (!empty($date_from)) {
    $query .= " AND DATE(e.start_time) >= ?";
    $params[] = $date_from;
}

if (!empty($date_to)) {
    $query .= " AND DATE(e.start_time) <= ?";
    $params[] = $date_to;
}

$query .= " ORDER BY e.start_time DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$events = $stmt->fetchAll();

// Get stats
$stats_query = "SELECT 
    COUNT(*) as total_events,
    COALESCE(SUM(end_time >= NOW()), 0) as scheduled,
    COALESCE(SUM(end_time < NOW()), 0) as completed
    FROM calendar_events";
$stats_stmt = $pdo->prepare($stats_query);
$stats_stmt->execute();
$stats = $stats_stmt->fetch();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <?php
    $page_title = 'Events';
    $page_css = 'all-events';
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
                    <h1><i class="fas fa-calendar-alt"></i>Events</h1>
                    <p>Manage and track all events</p>
                </div>
                <div class="page-actions">
                    <button class="btn btn-outline-primary" onclick="window.print()"><i class="fas fa-print me-2"></i>Print</button>
                    <a href="calendar.php" class="btn btn-primary"><i class="fas fa-plus me-2"></i>Add Event</a>
                </div>
            </div>

            <!-- Stats Cards -->
            <div class="row mb-4">
                <div class="col-lg-4 col-md-4 col-sm-6">
                    <div class="stats-card">
                        <div class="stat-number"><?= number_format($stats['total_events']) ?></div>
                        <div class="stat-label">Total Events</div>
                    </div>
                </div>
                <div class="col-lg-4 col-md-4 col-sm-6">
                    <div class="stats-card">
                        <div class="stat-number"><?= number_format($stats['scheduled']) ?></div>
                        <div class="stat-label">Scheduled</div>
                    </div>
                </div>
                <div class="col-lg-4 col-md-4 col-sm-6">
                    <div class="stats-card">
                        <div class="stat-number"><?= number_format($stats['completed']) ?></div>
                        <div class="stat-label">Completed</div>
                    </div>
                </div>
            </div>
            
            <!-- Filters -->
            <div class="filter-card">
                <form method="GET" class="filter-form">
                    <div class="row g-3">
                        <div class="col-lg-3 col-md-6">
                            <label class="form-label">Search</label>
                            <input type="text" class="form-control" name="search" 
                                   value="<?= htmlspecialchars($search) ?>" 
                                   placeholder="Search events...">
                        </div>
                        <div class="col-lg-2 col-md-6">
                            <label class="form-label">Status</label>
                            <select class="form-select" name="status">
                                <option value="">All Status</option>
                                <option value="scheduled" <?= $status_filter === 'scheduled' ? 'selected' : '' ?>>Scheduled</option>
                                <option value="completed" <?= $status_filter === 'completed' ? 'selected' : '' ?>>Completed</option>
                            </select>
                        </div>
                        <div class="col-lg-2 col-md-6">
                            <label class="form-label">Type</label>
                            <select class="form-select" name="type">
                                <option value="">All Types</option>
                                <option value="test_drive" <?= $type_filter === 'test_drive' ? 'selected' : '' ?>>Test drive</option>
                                <option value="service" <?= $type_filter === 'service' ? 'selected' : '' ?>>Service</option>
                                <option value="follow_up" <?= $type_filter === 'follow_up' ? 'selected' : '' ?>>Follow up</option>
                            </select>
                        </div>
                        <div class="col-lg-2 col-md-6">
                            <label class="form-label">From Date</label>
                            <input type="date" class="form-control" name="date_from" 
                                   value="<?= htmlspecialchars($date_from) ?>">
                        </div>
                        <div class="col-lg-2 col-md-6">
                            <label class="form-label">To Date</label>
                            <input type="date" class="form-control" name="date_to" 
                                   value="<?= htmlspecialchars($date_to) ?>">
                        </div>
                        <div class="col-12">
                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-search me-1"></i>Filter
                                </button>
                                <a href="all_events.php" class="btn btn-outline-secondary">
                                    <i class="fas fa-times me-1"></i>Clear
                                </a>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
            
            <!-- Events Table -->
            <div class="events-table">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Event</th>
                                <th class="d-none d-md-table-cell">Type</th>
                                <th>Date & Time</th>
                                <th>Status</th>
                                <th class="d-none d-md-table-cell">Created By</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($events)): ?>
                                <tr>
                                    <td colspan="6" class="text-center">
                                        <div class="empty-state">
                                            <i class="fas fa-calendar-times"></i>
                                            <h5>No Events Found</h5>
                                            <p>No events match your current filters.</p>
                                            <a href="calendar.php" class="btn btn-primary">
                                                <i class="fas fa-plus me-2"></i>Add First Event
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($events as $event): ?>
                                    <tr>
                                        <td>
                                            <div>
                                                <strong><?= htmlspecialchars($event['title']) ?></strong>
                                                <?php if (!empty($event['notes'])): ?>
                                                    <br><small class="text-muted"><?= htmlspecialchars(substr($event['notes'], 0, 50)) ?><?= strlen($event['notes']) > 50 ? '...' : '' ?></small>
                                                <?php endif; ?>
                                                <!-- Show type on mobile -->
                                                <div class="d-md-none mt-1">
                                                    <span class="type-badge type-<?= $event['event_type'] ?>">
                                                        <?= ucfirst(str_replace('_', ' ', $event['event_type'])) ?>
                                                    </span>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="d-none d-md-table-cell">
                                            <span class="type-badge type-<?= $event['event_type'] ?>">
                                                <?= ucfirst(str_replace('_', ' ', $event['event_type'])) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div>
                                                <strong><?= date('M j, Y', strtotime($event['start_time'])) ?></strong>
                                                <br><small class="text-muted"><?= date('g:i A', strtotime($event['start_time'])) ?></small>
                                                <?php if ($event['end_time']): ?>
                                                    <br><small class="text-muted">to <?= date('g:i A', strtotime($event['end_time'])) ?></small>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="status-badge status-<?= $event['status'] ?>">
                                                <?= ucfirst($event['status']) ?>
                                            </span>
                                        </td>
                                        <td class="d-none d-md-table-cell">
                                            <?= htmlspecialchars($event['created_by_name'] ?: 'Unknown') ?>
                                        </td>
                                        <td>
                                            <div class="btn-group-mobile">
                                                <a href="calendar.php" 
                                                   class="btn btn-outline-primary btn-action" title="Open calendar">
                                                    <i class="fas fa-calendar"></i>
                                                </a>
                                                <?php if ((int) $event['user_id'] === (int) $user_id): ?>
                                                <button class="btn btn-outline-danger btn-action" 
                                                        onclick="deleteEvent(<?= $event['id'] ?>)" title="Delete">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    </div>

    <?php include 'includes/scripts.php'; ?>
    <script src="assets/js/pages/all-events.js"></script>
</body>
</html>
