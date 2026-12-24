<?php
require_once 'includes/config.php';
require_once 'includes/db.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';
requireAuth();

// ADMIN ACCESS CONTROL - Only allow admin users
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    // Redirect non-admin users to a different page or show access denied
    header("Location: access-denied.php");
    exit();
}

// Initialize variables
$filter_name = $_GET['name'] ?? '';
$filter_email = $_GET['email'] ?? '';
$filter_phone = $_GET['phone'] ?? '';
$filter_address = $_GET['address'] ?? '';


// Build filter query
$where = [];
$params = [];

if (!empty($filter_name)) {
    $where[] = "name LIKE ?";
    $params[] = "%$filter_name%";
}

if (!empty($filter_email)) {
    $where[] = "email LIKE ?";
    $params[] = "%$filter_email%";
}

if (!empty($filter_phone)) {
    $where[] = "phone LIKE ?";
    $params[] = "%$filter_phone%";
}

if (!empty($filter_address)) {
    $where[] = "address LIKE ?";
    $params[] = "%$filter_address%";
}

$query = "SELECT * FROM customers";
if (!empty($where)) {
    $query .= " WHERE " . implode(" AND ", $where);
}
$query .= " ORDER BY name";

try {
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $customers = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    $error_message = "Unable to load customer data";
    $customers = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <?php
    $page_title = 'Customer Directory';
    $page_css = 'all-customers';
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
                        <h1><i class="fas fa-users"></i>Customer Directory</h1>
                        <p>Search and view every customer</p>
                    </div>
                    <div class="page-actions">
                        <a href="customers.php" class="btn btn-primary"><i class="fas fa-user-plus me-2"></i>Manage Customers</a>
                    </div>
                </div>

                <!-- Filter Form -->
                <div class="card mb-4">
                    <div class="card-body">
                        <h5 class="card-title mb-3"><i class="fas fa-filter"></i> Filter Customers</h5>
                        <form method="GET" class="row g-3">
                            <div class="col-md-3 col-sm-6">
                                <label class="form-label">Name</label>
                                <input type="text" class="form-control" name="name" placeholder="Search by name" 
                                    value="<?= htmlspecialchars($filter_name) ?>">
                            </div>
                            <div class="col-md-3 col-sm-6">
                                <label class="form-label">Email</label>
                                <input type="email" class="form-control" name="email" placeholder="Search by email" 
                                    value="<?= htmlspecialchars($filter_email) ?>">
                            </div>
                            <div class="col-md-3 col-sm-6">
                                <label class="form-label">Phone</label>
                                <input type="tel" class="form-control" name="phone" placeholder="Search by phone" 
                                    value="<?= htmlspecialchars($filter_phone) ?>">
                            </div>
                            <div class="col-md-3 col-sm-6">
                                <label class="form-label">Address</label>
                                <input type="text" class="form-control" name="address" placeholder="Search by address" 
                                    value="<?= htmlspecialchars($filter_address) ?>">
                            </div>
                            <div class="col-12">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-search"></i> Search
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Customer Table -->
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title mb-3"><i class="fas fa-users"></i> Customer List</h5>
                        <?php if (count($customers) > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Name</th>
                                            <th class="d-none d-md-table-cell">Contact</th>
                                            <th class="d-none d-sm-table-cell">Email</th>
                                            <th class="d-none d-lg-table-cell">Address</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($customers as $customer): ?>
                                        <tr>
                                            <td>
                                                <strong><?= sanitize($customer['name']) ?></strong>
                                                <div class="d-md-none small text-muted">
                                                    <?= !empty($customer['phone']) ? formatPhoneNumber($customer['phone']) : '' ?>
                                                </div>
                                            </td>
                                            <td class="d-none d-md-table-cell">
                                                <?= !empty($customer['phone']) ? formatPhoneNumber($customer['phone']) : 'N/A' ?>
                                            </td>
                                            <td class="d-none d-sm-table-cell"><?= sanitize($customer['email']) ?></td>
                                            <td class="d-none d-lg-table-cell">
                                                <?= !empty($customer['address']) ? sanitize($customer['address']) : 'N/A' ?>
                                            </td>
                                            <td>
                                                <a href="customers.php?edit=<?= $customer['id'] ?>" 
                                                class="btn btn-sm btn-outline-primary">
                                                    <i class="fas fa-edit"></i> <span class="d-none d-sm-inline">Edit</span>
                                                </a>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle"></i> No customers found matching your criteria.
                            </div>
                        <?php endif; ?>
                        <div class="mt-3">
                            <small class="text-muted">Showing <?= count($customers) ?> customer(s)</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php include 'includes/scripts.php'; ?>
</body>
</html>
