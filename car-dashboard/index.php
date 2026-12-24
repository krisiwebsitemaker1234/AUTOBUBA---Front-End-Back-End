<?php
require_once 'includes/config.php';
require_once 'includes/db.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';
requireAuth();

$user = currentUser();

// ADMIN ACCESS CONTROL - Only allow admin users
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    // Redirect non-admin users to a different page or show access denied
    header("Location: access-denied.php");
    exit();
}

// Get dashboard data (only for admin users)
$stats = getDashboardStats();
$transactions = getRecentTransactions(5);
$topModels = getTopModels(5);
$newArrivals = getNewArrivals(5); 
$dueRentals = getDueRentals();
$salesChartData = getSalesChartData();

// Current month and year
$currentMonth = date('F Y');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php
    $page_title = 'Admin Dashboard';
    $page_css = 'index';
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
                        <h1><i class="fas fa-tachometer-alt"></i>Admin Dashboard</h1>
                        <p>Welcome back, <?= !empty($user['name']) ? sanitize($user['name']) : $user['full_name'] ?>!</p>
                    </div>
                </div>


                <!-- Stats Grid - Mobile First Design -->
                <div class="stats-grid">
                    <!-- Total Vehicles -->
                    <div class="stats-card">
                        <div class="stats-icon">
                            <i class="fas fa-car"></i>
                        </div>
                        <div class="stats-info">
                            <div class="stats-label">Total Vehicles</div>
                            <div class="stats-value"><?= $stats['vehicles']['total'] ?></div>
                            <div class="stats-subtext"><?= $stats['vehicles']['available'] ?> available</div>
                        </div>
                    </div>
                    
                    <!-- Monthly Revenue -->
                    <div class="stats-card">
                        <div class="stats-icon">
                            <i class="fas fa-dollar-sign"></i>
                        </div>
                        <div class="stats-info">
                            <div class="stats-label">Monthly Revenue</div>
                            <div class="stats-value">$<?= number_format($stats['sales']['monthly_revenue'] ?? 0, 2) ?></div>
                            <div class="stats-subtext"><?= $currentMonth ?></div>
                        </div>
                    </div>
                    
                    <!-- Active Rentals -->
                    <div class="stats-card">
                        <div class="stats-icon">
                            <i class="fas fa-calendar-check"></i>
                        </div>
                        <div class="stats-info">
                            <div class="stats-label">Active Rentals</div>
                            <div class="stats-value"><?= $stats['rentals']['active'] ?></div>
                            <div class="stats-subtext"><?= $stats['rentals']['due_today'] ?> due today</div>
                        </div>
                    </div>
                    
                    <!-- Total Customers -->
                    <div class="stats-card">
                        <div class="stats-icon">
                            <i class="fas fa-users"></i>
                        </div>
                        <div class="stats-info">
                            <div class="stats-label">Total Customers</div>
                            <div class="stats-value"><?= $stats['customers']['total'] ?></div>
                            <div class="stats-subtext">Potential buyers</div>
                        </div>
                    </div>
                </div>

                <!-- Sales Performance Chart -->
                <div class="card mb-3">
                    <div class="card-header">
                        <h5><i class="fas fa-chart-line"></i> Sales Performance</h5>
                        <div class="dropdown">
                            <button class="btn btn-sm btn-outline-primary dropdown-toggle" type="button" 
                                    id="chartPeriodDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                                Last 6 Months
                            </button>
                            <ul class="dropdown-menu" aria-labelledby="chartPeriodDropdown">
                                <li><a class="dropdown-item" href="#" data-period="3">Last 3 Months</a></li>
                                <li><a class="dropdown-item" href="#" data-period="6">Last 6 Months</a></li>
                                <li><a class="dropdown-item" href="#" data-period="12">This Year</a></li>
                            </ul>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <div class="chart-container">
                            <canvas id="salesChart"></canvas>
                        </div>
                    </div>
                </div>

                <!-- Tables Grid - Mobile First (stacked) -->
                <div class="tables-grid">
                    <!-- Top Models Section -->
                    <div class="card">
                        <div class="card-header">
                            <h5><i class="fas fa-trophy"></i> Top Models</h5>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover table-sm mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th>#</th>
                                            <th>Model</th>
                                            <th>Sales</th>
                                            <th style="width: 35%">Progress</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($topModels as $index => $model): ?>
                                        <tr>
                                            <td><?= $index + 1 ?></td>
                                            <td>
                                                <strong><?= sanitize($model['make']) ?></strong>
                                                <div class="text-muted small"><?= sanitize($model['model']) ?></div>
                                            </td>
                                            <td><?= $model['sales_count'] ?> <small class="text-muted">(<?= $model['percentage'] ?>%)</small></td>
                                            <td>
                                                <div class="progress">
                                                    <div class="progress-bar" 
                                                        style="width: <?= $model['percentage'] ?>%"></div>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- New Arrivals Section -->
                    <div class="card">
                        <div class="card-header">
                            <h5><i class="fas fa-star"></i> New Arrivals</h5>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover table-sm mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Vehicle</th>
                                            <th>Details</th>
                                            <th>Price</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($newArrivals as $vehicle): ?>
                                        <tr>
                                            <td>
                                                <strong><?= sanitize($vehicle['make']) ?> <?= sanitize($vehicle['model']) ?></strong>
                                                <div class="text-muted small">
                                                    <?= $vehicle['year'] ?> | <?= number_format($vehicle['mileage']) ?> mi
                                                </div>
                                            </td>
                                            <td>
                                                <span class="badge bg-secondary"><?= sanitize($vehicle['color']) ?></span>
                                                <div class="text-muted small">VIN: <?= sanitize($vehicle['vin']) ?></div>
                                            </td>
                                            <td>$<?= number_format($vehicle['price'], 2) ?></td>
                                            <td>
                                                <?php 
                                                $statusClass = [
                                                    'available' => 'bg-success',
                                                    'sold' => 'bg-danger',
                                                    'rented' => 'bg-info',
                                                    'maintenance' => 'bg-warning'
                                                ];
                                                ?>
                                                <span class="badge <?= $statusClass[$vehicle['status']] ?? 'bg-secondary' ?>">
                                                    <?= ucfirst($vehicle['status']) ?>
                                                </span>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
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
        // Initialize Sales Chart with responsive options
        const salesChartCanvas = document.getElementById('salesChart');
        if (salesChartCanvas) {
            const salesChartData = <?= json_encode($salesChartData) ?>;
            window.salesChartData = salesChartData; // Make it globally accessible
            
            // Create a function to filter data based on period
            window.filterChartData = function(data, months) {
                // If we have less data than requested months, return all data
                if (data.length <= months) return data;
                
                // Otherwise return the last X months
                return data.slice(-months);
            }
            
            // Initial data (last 6 months by default)
            let filteredData = filterChartData(salesChartData, 6);
            
            // Determine if we're on mobile
            const isMobile = window.innerWidth < 768;
            
            window.salesChart = new Chart(salesChartCanvas, {
                type: 'line',
                data: {
                    labels: filteredData.map(item => item.month),
                    datasets: [
                        {
                            label: 'Sales Count',
                            data: filteredData.map(item => item.sales),
                            borderColor: '#dc3545',
                            backgroundColor: 'rgba(220, 53, 69, 0.1)',
                            tension: 0.4,
                            fill: true,
                            borderWidth: isMobile ? 1.5 : 2,
                            pointBackgroundColor: '#ffffff',
                            pointBorderColor: '#dc3545',
                            pointBorderWidth: isMobile ? 1.5 : 2,
                            pointRadius: isMobile ? 3 : 4,
                            pointHoverRadius: isMobile ? 4 : 6
                        },
                        {
                            label: 'Revenue ($)',
                            data: filteredData.map(item => item.revenue),
                            borderColor: '#3b82f6',
                            backgroundColor: 'rgba(59, 130, 246, 0.1)',
                            tension: 0.4,
                            fill: true,
                            borderWidth: isMobile ? 1.5 : 2,
                            pointBackgroundColor: '#ffffff',
                            pointBorderColor: '#3b82f6',
                            pointBorderWidth: isMobile ? 1.5 : 2,
                            pointRadius: isMobile ? 3 : 4,
                            pointHoverRadius: isMobile ? 4 : 6
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'top',
                            align: 'end',
                            labels: {
                                boxWidth: isMobile ? 8 : 10,
                                usePointStyle: true,
                                pointStyle: 'circle',
                                padding: isMobile ? 8 : 10,
                                font: {
                                    size: isMobile ? 8 : 10,
                                    weight: '600'
                                }
                            }
                        },
                        tooltip: {
                            mode: 'index',
                            intersect: false,
                            backgroundColor: 'rgba(255, 255, 255, 0.95)',
                            titleColor: '#1f2937',
                            bodyColor: '#4b5563',
                            borderColor: '#e5e7eb',
                            borderWidth: 1,
                            padding: isMobile ? 8 : 12,
                            cornerRadius: 8,
                            titleFont: {
                                size: isMobile ? 10 : 13,
                                weight: 'bold'
                            },
                            bodyFont: {
                                size: isMobile ? 9 : 12
                            },
                            callbacks: {
                                label: function(context) {
                                    let label = context.dataset.label || '';
                                    if (label) {
                                        label += ': ';
                                    }
                                    if (context.datasetIndex === 1) {
                                        label += '$' + Number(context.raw).toLocaleString();
                                    } else {
                                        label += context.raw;
                                    }
                                    return label;
                                }
                            }
                        }
                    },
                    scales: {
                        x: {
                            grid: {
                                display: false
                            },
                            ticks: {
                                font: {
                                    size: isMobile ? 8 : 10
                                },
                                maxRotation: isMobile ? 45 : 0,
                                minRotation: isMobile ? 45 : 0
                            }
                        },
                        y: {
                            type: 'linear',
                            display: true,
                            position: 'left',
                            grid: {
                                drawBorder: false,
                                lineWidth: 1
                            },
                            ticks: {
                                font: {
                                    size: isMobile ? 8 : 10
                                }
                            },
                            min: 0
                        }
                    }
                }
            });
        }

        // Add event listeners for chart period dropdown
        const chartPeriodDropdown = document.getElementById('chartPeriodDropdown');
        const chartPeriodOptions = document.querySelectorAll('[data-period]');

        if (chartPeriodOptions.length > 0) {
            chartPeriodOptions.forEach(option => {
                option.addEventListener('click', function(e) {
                    e.preventDefault();
                    const period = parseInt(this.getAttribute('data-period'));
                    chartPeriodDropdown.textContent = this.textContent;
                    
                    // Update chart data based on selected period
                    if (window.salesChart) {
                        // Filter data based on selected period
                        const filteredData = filterChartData(window.salesChartData, period);
                        
                        // Update chart data
                        window.salesChart.data.labels = filteredData.map(item => item.month);
                        window.salesChart.data.datasets[0].data = filteredData.map(item => item.sales);
                        window.salesChart.data.datasets[1].data = filteredData.map(item => item.revenue);
                        
                        // Update the chart
                        window.salesChart.update();
                    }
                });
            });
        }
        
        // Handle window resize for chart responsiveness
        window.addEventListener('resize', function() {
            if (window.salesChart) {
                const isMobile = window.innerWidth < 768;
                
                // Update chart options based on screen size
                window.salesChart.options.plugins.legend.labels.font.size = isMobile ? 8 : 10;
                window.salesChart.options.plugins.tooltip.titleFont.size = isMobile ? 10 : 13;
                window.salesChart.options.plugins.tooltip.bodyFont.size = isMobile ? 9 : 12;
                window.salesChart.options.scales.x.ticks.font.size = isMobile ? 8 : 10;
                window.salesChart.options.scales.y.ticks.font.size = isMobile ? 8 : 10;
                window.salesChart.options.scales.x.ticks.maxRotation = isMobile ? 45 : 0;
                
                window.salesChart.update();
            }
        });
    });
    </script>
</body>
</html>
