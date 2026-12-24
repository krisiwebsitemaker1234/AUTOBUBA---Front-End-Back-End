<?php
require_once 'includes/config.php';
require_once 'includes/db.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';
requireAuth();

$year = isset($_GET['year']) ? intval($_GET['year']) : date('Y');
$month = isset($_GET['month']) ? intval($_GET['month']) : null;
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// ADMIN ACCESS CONTROL - Only allow admin users
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    // Redirect non-admin users to a different page or show access denied
    header("Location: access-denied.php");
    exit();
}

// Handle Add Sale submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_sale'])) {
    try {
        // Validate required fields
        $required = ['vehicle_id', 'customer_id', 'sale_date', 'sale_price'];
        foreach ($required as $field) {
            if (empty($_POST[$field])) {
                throw new Exception("Missing required field: $field");
            }
        }

        $data = [
            'vehicle_id' => (int)$_POST['vehicle_id'],
            'customer_id' => (int)$_POST['customer_id'],
            'sale_date' => $_POST['sale_date'],
            'sale_price' => (float)$_POST['sale_price'],
            'payment_method' => filter_var($_POST['payment_method'], FILTER_SANITIZE_STRING),
            'city' => filter_var($_POST['city'] ?? '', FILTER_SANITIZE_STRING),
            'state' => filter_var($_POST['state'] ?? '', FILTER_SANITIZE_STRING),
            'zip' => filter_var($_POST['zip'] ?? '', FILTER_SANITIZE_STRING)
        ];

        $pdo->beginTransaction();

        // Insert new sale
        $stmt = $pdo->prepare("INSERT INTO sales 
            (vehicle_id, customer_id, sale_date, sale_price, payment_method, city, state, zip)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $data['vehicle_id'],
            $data['customer_id'],
            $data['sale_date'],
            $data['sale_price'],
            $data['payment_method'],
            $data['city'],
            $data['state'],
            $data['zip']
        ]);

        // Update vehicle status to 'sold'
        $pdo->prepare("UPDATE vehicles SET status = 'sold' WHERE id = ?")
            ->execute([$data['vehicle_id']]);

        $pdo->commit();

        // Redirect to prevent form resubmission
        $_SESSION['success_message'] = 'Sale added successfully!';
        header('Location: all_sales.php');
        exit;

    } catch (Throwable $e) {
        $pdo->rollBack();
        $_SESSION['error_message'] = 'Error adding sale: ' . $e->getMessage();
        header('Location: all_sales.php');
        exit;
    }
}

// Handle AJAX edit requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_sale'])) {
    try {
        // Validate and sanitize input
        $required = ['sale_id', 'vehicle_id', 'customer_id', 'sale_date'];
        foreach ($required as $field) {
            if (empty($_POST[$field])) {
                throw new Exception("Missing required field: $field");
            }
        }

        $data = [
            'sale_id' => (int)$_POST['sale_id'],
            'vehicle_id' => (int)$_POST['vehicle_id'],
            'customer_id' => (int)$_POST['customer_id'],
            'sale_date' => $_POST['sale_date'],
            'sale_price' => (float)$_POST['sale_price'],
            'payment_method' => filter_var($_POST['payment_method'], FILTER_SANITIZE_STRING),
            'city' => filter_var($_POST['city'] ?? '', FILTER_SANITIZE_STRING),
            'state' => filter_var($_POST['state'] ?? '', FILTER_SANITIZE_STRING),
            'zip' => filter_var($_POST['zip'] ?? '', FILTER_SANITIZE_STRING)
        ];

        $pdo->beginTransaction();

        // Get original vehicle
        $stmt = $pdo->prepare("SELECT vehicle_id FROM sales WHERE id = ?");
        $stmt->execute([$data['sale_id']]);
        $original_vehicle_id = $stmt->fetchColumn();

        // Update sale
        $stmt = $pdo->prepare("UPDATE sales SET
            vehicle_id = ?,
            customer_id = ?,
            sale_date = ?,
            sale_price = ?,
            payment_method = ?,
            city = ?,
            state = ?,
            zip = ?
            WHERE id = ?");
        $stmt->execute([
            $data['vehicle_id'],
            $data['customer_id'],
            $data['sale_date'],
            $data['sale_price'],
            $data['payment_method'],
            $data['city'],
            $data['state'],
            $data['zip'],
            $data['sale_id']
        ]);

        // Update vehicle statuses
        if ($original_vehicle_id != $data['vehicle_id']) {
            $pdo->prepare("UPDATE vehicles SET status = 'available' WHERE id = ?")
                ->execute([$original_vehicle_id]);
            $pdo->prepare("UPDATE vehicles SET status = 'sold' WHERE id = ?")
                ->execute([$data['vehicle_id']]);
        }

        $pdo->commit();

        // Get updated sale data
        $stmt = $pdo->prepare("
            SELECT s.*, v.make, v.model, c.name AS customer_name 
            FROM sales s
            JOIN vehicles v ON s.vehicle_id = v.id
            JOIN customers c ON s.customer_id = c.id
            WHERE s.id = ?
        ");
        $stmt->execute([$data['sale_id']]);
        $updatedSale = $stmt->fetch(PDO::FETCH_ASSOC);

        // Send clean JSON response
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'sale' => $updatedSale,
            'vehicle' => $updatedSale['make'] . ' ' . $updatedSale['model']
        ]);
        exit;

    } catch (Throwable $e) {
        $pdo->rollBack();
        header('Content-Type: application/json');
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'error' => 'Server error: ' . $e->getMessage()
        ]);
        exit;
    }
}

// Handle delete sale requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_sale'])) {
    try {
        $sale_id = (int)$_POST['sale_id'];
        
        if (!$sale_id) {
            throw new Exception("Invalid sale ID");
        }

        $pdo->beginTransaction();

        // Get the vehicle ID before deleting the sale
        $stmt = $pdo->prepare("SELECT vehicle_id FROM sales WHERE id = ?");
        $stmt->execute([$sale_id]);
        $vehicle_id = $stmt->fetchColumn();

        if (!$vehicle_id) {
            throw new Exception("Sale not found");
        }

        // Delete the sale record
        $stmt = $pdo->prepare("DELETE FROM sales WHERE id = ?");
        $stmt->execute([$sale_id]);

        // Update vehicle status back to available
        $pdo->prepare("UPDATE vehicles SET status = 'available' WHERE id = ?")
            ->execute([$vehicle_id]);

        $pdo->commit();

        $_SESSION['success_message'] = 'Sale deleted successfully! Vehicle status updated to available.';
        header('Location: all_sales.php');
        exit;

    } catch (Throwable $e) {
        $pdo->rollBack();
        $_SESSION['error_message'] = 'Error deleting sale: ' . $e->getMessage();
        header('Location: all_sales.php');
        exit;
    }
}

try {
    $query = "
        SELECT s.*, v.make, v.model, c.name AS customer_name 
        FROM sales s
        JOIN vehicles v ON s.vehicle_id = v.id
        JOIN customers c ON s.customer_id = c.id
        WHERE YEAR(s.sale_date) = :year
    ";
    $params = [':year' => $year];

    if ($month) {
        $query .= " AND MONTH(s.sale_date) = :month";
        $params[':month'] = $month;
    }

    if (!empty($search)) {
        $query .= " AND (c.name LIKE :search OR v.make LIKE :search OR v.model LIKE :search)";
        $params[':search'] = "%$search%";
    }

    $query .= " ORDER BY s.sale_date DESC";
    $sales = getAll($query, $params);

    // Fetch vehicles and customers for modals
    $vehicles = $pdo->query("
        SELECT id, CONCAT(make, ' ', model) AS name, status 
        FROM vehicles 
        WHERE status != 'sold' OR id IN (SELECT vehicle_id FROM sales)
    ")->fetchAll();

    $customers = $pdo->query("SELECT id, name FROM customers")->fetchAll();

} catch (Exception $e) {
    error_log("Database error: " . $e->getMessage());
    $error_message = "Unable to load sales data.";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php
    $page_title = 'All Sales';
    $page_css = 'all-sales';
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
                        <h1><i class="fas fa-receipt"></i>All Sales</h1>
                        <p>Every sale on record</p>
                    </div>
                    <div class="page-actions">
                        <a href="sales.php" class="btn btn-outline-primary"><i class="fas fa-arrow-left me-2"></i>Back to Sales</a>
                        <button class="btn btn-primary" onclick="openModal('addSaleModal')"><i class="fas fa-plus me-2"></i>Add Sale</button>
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
                <form method="GET" class="row g-3 mb-4 filter-form">
                    <div class="col-md-4 col-sm-12">
                        <input type="text" name="search" class="form-control" 
                               placeholder="Search customers or vehicles" value="<?= htmlspecialchars($search) ?>">
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <select name="year" class="form-select">
                            <?php for ($y = date('Y'); $y >= 2000; $y--): ?>
                                <option value="<?= $y ?>" <?= $y == $year ? 'selected' : '' ?>><?= $y ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <select name="month" class="form-select">
                            <option value="">All Months</option>
                            <?php for ($m = 1; $m <= 12; $m++): ?>
                                <option value="<?= $m ?>" <?= $m == $month ? 'selected' : '' ?>>
                                    <?= date('F', mktime(0, 0, 0, $m, 1)) ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="col-md-2 col-sm-12">
                        <button type="submit" class="btn btn-danger w-100">Filter</button>
                    </div>
                </form>

                <!-- Sales Table -->
                <div class="card shadow">
                    <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
                        <h5 class="card-title mb-0">Sales Records</h5>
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
                        <?php if (empty($sales)): ?>
                            <div class="alert alert-info mb-0 m-3">No sales records found.</div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Date</th>
                                            <th>Customer</th>
                                            <th>Vehicle</th>
                                            <th>City</th>
                                            <th>State</th>
                                            <th>Zip</th>
                                            <th>Sale Price</th>
                                            <th>Payment</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($sales as $sale): ?>
                                        <tr data-id="<?= $sale['id'] ?>"> 
                                            <td><?= htmlspecialchars(date('M j, Y', strtotime($sale['sale_date']))) ?></td>
                                            <td><?= htmlspecialchars($sale['customer_name']) ?></td>
                                            <td><?= htmlspecialchars($sale['make'] . ' ' . $sale['model']) ?></td>
                                            <td><?= htmlspecialchars($sale['city'] ?? 'N/A') ?></td>
                                            <td><?= htmlspecialchars($sale['state'] ?? 'N/A') ?></td>
                                            <td><?= htmlspecialchars($sale['zip'] ?? 'N/A') ?></td>
                                            <td>$<?= number_format($sale['sale_price'], 2) ?></td>
                                            <td><?= ucfirst(htmlspecialchars($sale['payment_method'])) ?></td>
                                            <td>
                                                <div class="btn-group">
                                                    <a href="view-sale.php?id=<?= $sale['id'] ?>" class="btn btn-sm btn-outline-danger" title="View">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                    <button type="button" class="btn btn-sm btn-outline-primary" 
                                                        onclick="openEditModal(<?= htmlspecialchars(json_encode($sale)) ?>)" title="Edit">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    <form method="POST" action="all_sales.php" class="d-inline" onsubmit="return confirmDelete(event)">
                                                        <input type="hidden" name="sale_id" value="<?= $sale['id'] ?>">
                                                        <button type="submit" name="delete_sale" class="btn btn-sm btn-outline-danger" title="Delete">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </form>
                                                    <a href="invoice.php?id=<?= $sale['id'] ?>" class="btn btn-sm btn-outline-secondary" title="Print">
                                                        <i class="fas fa-print"></i>
                                                    </a>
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
                                Total: <?= count($sales) ?> sales
                            </div>
                            <div>
                                <button class="btn btn-sm btn-outline-danger" onclick="exportTableToCSV('sales_export.csv')">
                                    <i class="fas fa-download me-1"></i> Export to CSV
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Custom Add Sale Modal -->
            <div id="addSaleModal" class="custom-modal">
                <div class="custom-modal-content">
                    <div class="custom-modal-header">
                        <h5><i class="fas fa-plus me-2"></i>New Sale</h5>
                        <button class="custom-modal-close" onclick="closeModal('addSaleModal')">&times;</button>
                    </div>
                    <form method="POST" id="addSaleForm">
                        <div class="custom-modal-body">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Customer *</label>
                                    <select class="form-select" name="customer_id" required>
                                        <?php if (empty($customers)): ?>
                                            <option value="" disabled>No customers found</option>
                                        <?php else: ?>
                                            <option value="">Select Customer</option>
                                            <?php foreach ($customers as $c): ?>
                                                <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?></option>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </select>
                                </div>
                                
                                <div class="col-md-6">
                                    <label class="form-label">Vehicle *</label>
                                    <select class="form-select" name="vehicle_id" required>
                                        <?php 
                                        $available_vehicles = array_filter($vehicles, function($v) { 
                                            return $v['status'] !== 'sold'; 
                                        });
                                        ?>
                                        <?php if (empty($available_vehicles)): ?>
                                            <option value="" disabled>No available vehicles</option>
                                        <?php else: ?>
                                            <option value="">Select Vehicle</option>
                                            <?php foreach ($available_vehicles as $vehicle): ?>
                                                <option value="<?= $vehicle['id'] ?>">
                                                    <?= htmlspecialchars($vehicle['name']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </select>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label">Sale Date *</label>
                                    <input type="date" class="form-control" name="sale_date" 
                                           value="<?= date('Y-m-d') ?>" required>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label">Sale Price *</label>
                                    <div class="input-group">
                                        <span class="input-group-text">$</span>
                                        <input type="number" step="0.01" class="form-control" 
                                               name="sale_price" required>
                                    </div>
                                </div>

                                <div class="col-md-4">
                                    <label class="form-label">City *</label>
                                    <input type="text" class="form-control" name="city" required>
                                </div>

                                <div class="col-md-4">
                                    <label class="form-label">State *</label>
                                    <input type="text" class="form-control" name="state" required>
                                </div>

                                <div class="col-md-4">
                                    <label class="form-label">Zip *</label>
                                    <input type="text" class="form-control" name="zip" required>
                                </div>

                                <div class="col-12">
                                    <label class="form-label">Payment Method *</label>
                                    <select class="form-select" name="payment_method" required>
                                        <option value="">Select Payment Method</option>
                                        <option value="cash">Cash</option>
                                        <option value="credit">Credit Card</option>
                                        <option value="finance">Bank Finance</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="custom-modal-footer">
                            <button type="button" class="btn btn-secondary" onclick="closeModal('addSaleModal')">Close</button>
                            <button type="submit" name="add_sale" class="btn btn-danger">
                                <i class="fas fa-save me-2"></i>Save Sale
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Custom Edit Sale Modal -->
            <div id="editSaleModal" class="custom-modal">
                <div class="custom-modal-content">
                    <div class="custom-modal-header">
                        <h5><i class="fas fa-edit me-2"></i>Edit Sale</h5>
                        <button class="custom-modal-close" onclick="closeModal('editSaleModal')">&times;</button>
                    </div>
                    <form id="editSaleForm">
                        <div class="custom-modal-body">
                            <input type="hidden" name="edit_sale" value="1">
                            <input type="hidden" name="sale_id" id="edit_sale_id">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Customer *</label>
                                    <select class="form-select" name="customer_id" id="edit_customer_id" required>
                                        <?php foreach ($customers as $c): ?>
                                            <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="col-md-6">
                                    <label class="form-label">Vehicle *</label>
                                    <select class="form-select" name="vehicle_id" id="edit_vehicle_id" required>
                                        <?php foreach ($vehicles as $v): ?>
                                            <option value="<?= $v['id'] ?>" <?= $v['status'] === 'sold' ? 'data-sold="true"' : '' ?>>
                                                <?= htmlspecialchars($v['name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label">Sale Date *</label>
                                    <input type="date" class="form-control" name="sale_date" id="edit_sale_date" required>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label">Sale Price *</label>
                                    <div class="input-group">
                                        <span class="input-group-text">$</span>
                                        <input type="number" step="0.01" class="form-control" 
                                            name="sale_price" id="edit_sale_price" required>
                                    </div>
                                </div>

                                <div class="col-md-4">
                                    <label class="form-label">City</label>
                                    <input type="text" class="form-control" name="city" id="edit_city">
                                </div>

                                <div class="col-md-4">
                                    <label class="form-label">State</label>
                                    <input type="text" class="form-control" name="state" id="edit_state">
                                </div>

                                <div class="col-md-4">
                                    <label class="form-label">Zip</label>
                                    <input type="text" class="form-control" name="zip" id="edit_zip">
                                </div>

                                <div class="col-12">
                                    <label class="form-label">Payment Method *</label>
                                    <select class="form-select" name="payment_method" id="edit_payment_method" required>
                                        <option value="cash">Cash</option>
                                        <option value="credit">Credit Card</option>
                                        <option value="finance">Bank Finance</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="custom-modal-footer">
                            <button type="button" class="btn btn-secondary" onclick="closeModal('editSaleModal')">Close</button>
                            <button type="submit" class="btn btn-primary" id="editSubmitBtn">
                                <i class="fas fa-save me-2"></i>Update Sale
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <?php include 'includes/scripts.php'; ?>
    
    <script src="assets/js/pages/all-sales.js"></script>
</body>
</html>