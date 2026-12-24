<?php
require_once 'includes/config.php';
require_once 'includes/db.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';
requireAuth();

$user = currentUser();

// ADMIN ACCESS CONTROL - Only allow admin users
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: access-denied.php");
    exit();
}

// Helper function for safe sanitization
function safeSanitize($value) {
    if ($value === null || $value === '') {
        return '';
    }
    return htmlspecialchars(trim($value), ENT_QUOTES, 'UTF-8');
}

// Handle status updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $report_id = isset($_POST['report_id']) ? (int)$_POST['report_id'] : 0;
    $new_status = isset($_POST['status']) ? safeSanitize($_POST['status']) : '';
    $admin_notes = isset($_POST['admin_notes']) ? safeSanitize($_POST['admin_notes']) : '';
    
    if ($report_id > 0 && !empty($new_status)) {
        try {
            $update_stmt = $pdo->prepare("UPDATE reports SET status = ?, admin_notes = ?, updated_at = NOW() WHERE id = ?");
            
            if ($update_stmt->execute([$new_status, $admin_notes, $report_id])) {
                $success_message = "Report status updated successfully!";
            } else {
                $error_message = "Failed to update report status.";
            }
        } catch (Exception $e) {
            error_log("Error updating report: " . $e->getMessage());
            $error_message = "An error occurred while updating the report.";
        }
    } else {
        $error_message = "Invalid report data provided.";
    }
}

// Get filter parameters with null safety
$status_filter = isset($_GET['status']) ? safeSanitize($_GET['status']) : '';
$category_filter = isset($_GET['category']) ? safeSanitize($_GET['category']) : '';
$search = isset($_GET['search']) ? safeSanitize($_GET['search']) : '';

// Build query with null safety
$where_conditions = [];
$params = [];

if (!empty($status_filter)) {
    $where_conditions[] = "r.status = ?";
    $params[] = $status_filter;
}

if (!empty($category_filter)) {
    $where_conditions[] = "r.category = ?";
    $params[] = $category_filter;
}

if (!empty($search)) {
    $where_conditions[] = "(r.name LIKE ? OR r.email LIKE ? OR r.description LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
}

$where_clause = '';
if (!empty($where_conditions)) {
    $where_clause = 'WHERE ' . implode(' AND ', $where_conditions);
}

// Get reports with null safety
try {
    $query = "SELECT r.*, u.full_name as user_name 
              FROM reports r 
              LEFT JOIN users u ON r.user_id = u.id 
              $where_clause 
              ORDER BY r.created_at DESC";

    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $reports = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Ensure reports is always an array
    if (!$reports) {
        $reports = [];
    }
} catch (Exception $e) {
    error_log("Error fetching reports: " . $e->getMessage());
    $reports = [];
    $error_message = "Error loading reports. Please try again.";
}

// Get statistics with null safety
try {
    $stats_query = "SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as in_progress,
        SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) as resolved,
        SUM(CASE WHEN status = 'closed' THEN 1 ELSE 0 END) as closed
        FROM reports r";
    $stats_result = $pdo->query($stats_query);
    $stats = $stats_result->fetch(PDO::FETCH_ASSOC);
    
    // Ensure all stats have default values
    $stats = array_merge([
        'total' => 0,
        'pending' => 0,
        'in_progress' => 0,
        'resolved' => 0,
        'closed' => 0
    ], $stats ?: []);
} catch (Exception $e) {
    error_log("Error fetching stats: " . $e->getMessage());
    $stats = [
        'total' => 0,
        'pending' => 0,
        'in_progress' => 0,
        'resolved' => 0,
        'closed' => 0
    ];
}

// Get category distribution for pie chart
try {
    $category_query = "SELECT 
        category,
        COUNT(*) as count
        FROM reports 
        WHERE category IS NOT NULL AND category != ''
        GROUP BY category
        ORDER BY count DESC";
    $category_result = $pdo->query($category_query);
    $category_data = $category_result->fetchAll(PDO::FETCH_ASSOC);
    
    // Ensure category_data is always an array
    if (!$category_data) {
        $category_data = [];
    }
} catch (Exception $e) {
    error_log("Error fetching category data: " . $e->getMessage());
    $category_data = [];
}

// Process chart data for pie chart
$chart_labels = [];
$chart_values = [];
$chart_colors = [
    '#dc3545', '#3b82f6', '#10b981', '#f59e0b',
    '#8b5cf6', '#ef4444', '#06b6d4', '#84cc16'
];

foreach ($category_data as $index => $item) {
    $chart_labels[] = ucfirst($item['category'] ?? 'Unknown');
    $chart_values[] = (int)($item['count'] ?? 0);
}

// If no data, show a placeholder
if (empty($chart_labels)) {
    $chart_labels = ['No Data'];
    $chart_values = [1];
    $chart_colors = ['#e5e7eb'];
}

$currentMonth = date('F Y');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php
    $page_title = 'Reports Dashboard';
    $page_css = 'bug-reports';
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

            <!-- Dashboard Content -->
            <div class="content">
                <!-- Page Header -->
                <div class="page-header">
                    <div>
                        <h1><i class="fas fa-flag"></i>Reports Dashboard</h1>
                        <p>Manage and track problem reports from users</p>
                    </div>
                </div>

                <?php if (isset($success_message)): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle me-2"></i><?= safeSanitize($success_message) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if (isset($error_message)): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-circle me-2"></i><?= safeSanitize($error_message) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Stats Grid -->
                <div class="stats-grid">
                    <!-- Total Reports -->
                    <div class="stats-card">
                        <div class="stats-icon">
                            <i class="fas fa-clipboard-list"></i>
                        </div>
                        <div class="stats-info">
                            <div class="stats-label">Total Reports</div>
                            <div class="stats-value"><?= (int)$stats['total'] ?></div>
                            <div class="stats-subtext">All time</div>
                        </div>
                    </div>
                    
                    <!-- Pending Reports -->
                    <div class="stats-card">
                        <div class="stats-icon">
                            <i class="fas fa-clock"></i>
                        </div>
                        <div class="stats-info">
                            <div class="stats-label">Pending</div>
                            <div class="stats-value"><?= (int)$stats['pending'] ?></div>
                            <div class="stats-subtext">Need attention</div>
                        </div>
                    </div>
                    
                    <!-- In Progress -->
                    <div class="stats-card">
                        <div class="stats-icon">
                            <i class="fas fa-cog"></i>
                        </div>
                        <div class="stats-info">
                            <div class="stats-label">In Progress</div>
                            <div class="stats-value"><?= (int)$stats['in_progress'] ?></div>
                            <div class="stats-subtext">Being worked on</div>
                        </div>
                    </div>
                    
                    <!-- Resolved -->
                    <div class="stats-card">
                        <div class="stats-icon">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <div class="stats-info">
                            <div class="stats-label">Resolved</div>
                            <div class="stats-value"><?= (int)$stats['resolved'] ?></div>
                            <div class="stats-subtext">Completed</div>
                        </div>
                    </div>
                </div>

                <!-- Reports Chart - Pie Chart -->
                <div class="card mb-3">
                    <div class="card-header">
                        <h5><i class="fas fa-chart-pie"></i> Reports by Category</h5>
                        <div class="text-muted small">
                            Distribution overview
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <?php if (!empty($category_data)): ?>
                            <div class="chart-container">
                                <div class="chart-wrapper">
                                    <canvas id="reportsChart"></canvas>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="no-data-chart">
                                <i class="fas fa-chart-pie"></i>
                                <h6>No Report Data Available</h6>
                                <p class="text-muted mb-0">Reports will appear here once submitted</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Filters -->
                <div class="filter-section">
                    <form method="GET" class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label">Status</label>
                            <select name="status" class="form-select">
                                <option value="">All Statuses</option>
                                <option value="pending" <?= $status_filter === 'pending' ? 'selected' : '' ?>>Pending</option>
                                <option value="in_progress" <?= $status_filter === 'in_progress' ? 'selected' : '' ?>>In Progress</option>
                                <option value="resolved" <?= $status_filter === 'resolved' ? 'selected' : '' ?>>Resolved</option>
                                <option value="closed" <?= $status_filter === 'closed' ? 'selected' : '' ?>>Closed</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Category</label>
                            <select name="category" class="form-select">
                                <option value="">All Categories</option>
                                <option value="bug" <?= $category_filter === 'bug' ? 'selected' : '' ?>>Bug / Glitch</option>
                                <option value="ui" <?= $category_filter === 'ui' ? 'selected' : '' ?>>UI Issue</option>
                                <option value="performance" <?= $category_filter === 'performance' ? 'selected' : '' ?>>Performance</option>
                                <option value="feature" <?= $category_filter === 'feature' ? 'selected' : '' ?>>Feature Request</option>
                                <option value="account" <?= $category_filter === 'account' ? 'selected' : '' ?>>Account Issue</option>
                                <option value="payment" <?= $category_filter === 'payment' ? 'selected' : '' ?>>Payment Issue</option>
                                <option value="feedback" <?= $category_filter === 'feedback' ? 'selected' : '' ?>>Feedback</option>
                                <option value="other" <?= $category_filter === 'other' ? 'selected' : '' ?>>Other</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Search</label>
                            <input type="text" name="search" class="form-control" placeholder="Search by name, email, or description..." value="<?= $search ?>">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">&nbsp;</label>
                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-search me-1"></i>Filter
                                </button>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- Reports List -->
                <div class="reports-list">
                    <?php if (empty($reports)): ?>
                        <div class="text-center py-5">
                            <i class="fas fa-inbox fs-1 text-muted mb-3"></i>
                            <h4 class="text-muted">No reports found</h4>
                            <p class="text-muted">Try adjusting your filters or search criteria.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($reports as $report): ?>
                            <?php
                            // Null safety for report data
                            $report_id = (int)($report['id'] ?? 0);
                            $report_name = safeSanitize($report['name'] ?? 'Unknown');
                            $report_email = safeSanitize($report['email'] ?? 'No email');
                            $report_category = safeSanitize($report['category'] ?? 'other');
                            $report_status = safeSanitize($report['status'] ?? 'pending');
                            $report_priority = safeSanitize($report['priority'] ?? 'medium');
                            $report_description = safeSanitize($report['description'] ?? 'No description');
                            $report_admin_notes = safeSanitize($report['admin_notes'] ?? '');
                            $report_user_name = safeSanitize($report['user_name'] ?? '');
                            $report_created_at = $report['created_at'] ?? date('Y-m-d H:i:s');
                            ?>
                            <div class="card report-card priority-<?= $report_priority ?>">
                                <div class="card-header d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="mb-0">
                                            Report #<?= $report_id ?> - <?= $report_name ?>
                                            <?php if (!empty($report_user_name)): ?>
                                                <small class="text-muted">(User: <?= $report_user_name ?>)</small>
                                            <?php endif; ?>
                                        </h6>
                                        <small class="text-muted">
                                            <i class="fas fa-envelope me-1"></i><?= $report_email ?> |
                                            <i class="fas fa-calendar me-1"></i><?= date('M j, Y H:i', strtotime($report_created_at)) ?>
                                        </small>
                                    </div>
                                    <div class="d-flex gap-2">
                                        <span class="status-badge status-<?= $report_status ?>">
                                            <?= ucfirst(str_replace('_', ' ', $report_status)) ?>
                                        </span>
                                        <span class="badge bg-secondary"><?= ucfirst($report_category) ?></span>
                                        <span class="badge bg-<?= $report_priority === 'high' ? 'danger' : ($report_priority === 'medium' ? 'warning' : 'success') ?>">
                                            <?= ucfirst($report_priority) ?>
                                        </span>
                                    </div>
                                </div>
                                <div class="card-body">
                                    <p class="mb-3"><?= nl2br($report_description) ?></p>
                                    
                                    <?php if (!empty($report_admin_notes)): ?>
                                        <div class="alert alert-info">
                                            <strong>Admin Notes:</strong><br>
                                            <?= nl2br($report_admin_notes) ?>
                                        </div>
                                    <?php endif; ?>

                                    <!-- Update Status Form -->
                                    <form method="POST" class="row g-3">
                                        <input type="hidden" name="report_id" value="<?= $report_id ?>">
                                        <div class="col-md-3">
                                            <select name="status" class="form-select form-select-sm">
                                                <option value="pending" <?= $report_status === 'pending' ? 'selected' : '' ?>>Pending</option>
                                                <option value="in_progress" <?= $report_status === 'in_progress' ? 'selected' : '' ?>>In Progress</option>
                                                <option value="resolved" <?= $report_status === 'resolved' ? 'selected' : '' ?>>Resolved</option>
                                                <option value="closed" <?= $report_status === 'closed' ? 'selected' : '' ?>>Closed</option>
                                            </select>
                                        </div>
                                        <div class="col-md-6">
                                            <input type="text" name="admin_notes" class="form-control form-control-sm" 
                                                   placeholder="Add admin notes..." value="<?= $report_admin_notes ?>">
                                        </div>
                                        <div class="col-md-3">
                                            <button type="submit" name="update_status" class="btn btn-primary btn-sm">
                                                <i class="fas fa-save me-1"></i>Update
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- JavaScript Libraries -->
    <?php include 'includes/scripts.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@3.7.1/dist/chart.min.js"></script>
    
    <!-- Initialize Dashboard Charts -->
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Initialize Reports Pie Chart
        const reportsChartCanvas = document.getElementById('reportsChart');
        if (reportsChartCanvas) {
            const chartLabels = <?= json_encode($chart_labels) ?>;
            const chartValues = <?= json_encode($chart_values) ?>;
            const chartColors = <?= json_encode(array_slice($chart_colors, 0, count($chart_labels))) ?>;
            
            // Determine if we're on mobile
            const isMobile = window.innerWidth < 768;
            
            // Check if we have real data
            const hasData = chartLabels.length > 0 && chartLabels[0] !== 'No Data';
            
            window.reportsChart = new Chart(reportsChartCanvas, {
                type: 'doughnut',
                data: {
                    labels: chartLabels,
                    datasets: [{
                        data: chartValues,
                        backgroundColor: chartColors,
                        borderColor: chartColors.map(color => color + '80'),
                        borderWidth: 2,
                        hoverBorderWidth: 3,
                        hoverOffset: 10
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '60%',
                    plugins: {
                        legend: {
                            display: hasData,
                            position: isMobile ? 'bottom' : 'right',
                            align: 'center',
                            labels: {
                                boxWidth: isMobile ? 12 : 15,
                                padding: isMobile ? 10 : 15,
                                font: {
                                    size: isMobile ? 10 : 12,
                                    weight: '500'
                                },
                                usePointStyle: true,
                                pointStyle: 'circle',
                                generateLabels: function(chart) {
                                    const data = chart.data;
                                    if (data.labels.length && data.datasets.length) {
                                        return data.labels.map((label, i) => {
                                            const dataset = data.datasets[0];
                                            const value = dataset.data[i];
                                            const total = dataset.data.reduce((a, b) => a + b, 0);
                                            const percentage = total > 0 ? ((value / total) * 100).toFixed(1) : 0;
                                            
                                            return {
                                                text: `${label} (${percentage}%)`,
                                                fillStyle: dataset.backgroundColor[i],
                                                strokeStyle: dataset.borderColor[i],
                                                lineWidth: dataset.borderWidth,
                                                hidden: false,
                                                index: i
                                            };
                                        });
                                    }
                                    return [];
                                }
                            }
                        },
                        tooltip: {
                            enabled: hasData,
                            backgroundColor: 'rgba(255, 255, 255, 0.95)',
                            titleColor: '#1f2937',
                            bodyColor: '#4b5563',
                            borderColor: '#e5e7eb',
                            borderWidth: 1,
                            padding: isMobile ? 8 : 12,
                            cornerRadius: 8,
                            titleFont: {
                                size: isMobile ? 11 : 14,
                                weight: 'bold'
                            },
                            bodyFont: {
                                size: isMobile ? 10 : 13
                            },
                            callbacks: {
                                label: function(context) {
                                    const label = context.label || '';
                                    const value = context.raw;
                                    const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                    const percentage = total > 0 ? ((value / total) * 100).toFixed(1) : 0;
                                    return `${label}: ${value} reports (${percentage}%)`;
                                }
                            }
                        }
                    },
                    animation: {
                        animateRotate: true,
                        animateScale: true,
                        duration: 1000,
                        easing: 'easeOutQuart'
                    },
                    interaction: {
                        intersect: false,
                        mode: 'point'
                    }
                }
            });
            
            // Add center text for doughnut chart
            if (hasData) {
                const centerText = {
                    id: 'centerText',
                    beforeDatasetsDraw(chart, args, options) {
                        const { ctx, data } = chart;
                        ctx.save();
                        
                        const total = data.datasets[0].data.reduce((a, b) => a + b, 0);
                        const centerX = chart.getDatasetMeta(0).data[0].x;
                        const centerY = chart.getDatasetMeta(0).data[0].y;
                        
                        ctx.font = isMobile ? 'bold 16px Arial' : 'bold 20px Arial';
                        ctx.fillStyle = '#1f2937';
                        ctx.textAlign = 'center';
                        ctx.textBaseline = 'middle';
                        ctx.fillText(total, centerX, centerY - (isMobile ? 8 : 10));
                        
                        ctx.font = isMobile ? '10px Arial' : '12px Arial';
                        ctx.fillStyle = '#6b7280';
                        ctx.fillText('Total Reports', centerX, centerY + (isMobile ? 8 : 12));
                        
                        ctx.restore();
                    }
                };
                
                Chart.register(centerText);
            }
        }
        
        // Handle window resize for chart responsiveness
        window.addEventListener('resize', function() {
            if (window.reportsChart) {
                const isMobile = window.innerWidth < 768;
                
                // Update legend position based on screen size
                window.reportsChart.options.plugins.legend.position = isMobile ? 'bottom' : 'right';
                window.reportsChart.options.plugins.legend.labels.font.size = isMobile ? 10 : 12;
                window.reportsChart.options.plugins.legend.labels.padding = isMobile ? 10 : 15;
                window.reportsChart.options.plugins.legend.labels.boxWidth = isMobile ? 12 : 15;
                
                // Update tooltip font sizes
                window.reportsChart.options.plugins.tooltip.titleFont.size = isMobile ? 11 : 14;
                window.reportsChart.options.plugins.tooltip.bodyFont.size = isMobile ? 10 : 13;
                window.reportsChart.options.plugins.tooltip.padding = isMobile ? 8 : 12;
                
                window.reportsChart.update();
            }
        });
    });
    </script>
</body>
</html>