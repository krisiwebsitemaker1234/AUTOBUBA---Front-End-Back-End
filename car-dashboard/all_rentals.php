<?php

require_once 'includes/config.php';
require_once 'includes/db.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';
requireAuth();

// Enable strict error reporting
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ob_start();


// ADMIN ACCESS CONTROL - Only allow admin users
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    // Redirect non-admin users to a different page or show access denied
    header("Location: access-denied.php");
    exit();
}

// Initialize messages
$success_message = '';
$error_message = '';

// Handle Add Rental submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_rental'])) {
    try {
        $required = ['vehicle_id', 'customer_id', 'start_date', 'end_date', 'daily_rate'];
        foreach ($required as $field) {
            if (empty($_POST[$field])) {
                throw new Exception("Missing required field: $field");
            }
        }

        $data = [
            'vehicle_id' => (int)$_POST['vehicle_id'],
            'customer_id' => (int)$_POST['customer_id'],
            'start_date' => $_POST['start_date'],
            'end_date' => $_POST['end_date'],
            'daily_rate' => (float)$_POST['daily_rate'],
            'status' => $_POST['status'] ?? 'Active'
        ];

        // Calculate total
        $days = (strtotime($data['end_date']) - strtotime($data['start_date'])) / 86400;
        $data['total'] = $days * $data['daily_rate'];

        $pdo->beginTransaction();

        // Insert rental
        $stmt = $pdo->prepare("INSERT INTO rentals 
            (vehicle_id, customer_id, user_id, daily_rate, total, start_date, end_date, status)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $data['vehicle_id'],
            $data['customer_id'],
            $_SESSION['user_id'],
            $data['daily_rate'],
            $data['total'],
            $data['start_date'],
            $data['end_date'],
            $data['status']
        ]);

        // Update vehicle status
        $pdo->prepare("UPDATE vehicles SET status = 'Rented' WHERE id = ?")
            ->execute([$data['vehicle_id']]);

        $pdo->commit();

        $_SESSION['success_message'] = 'Rental added successfully!';
        header('Location: all_rentals.php');
        exit;

    } catch (Throwable $e) {
        $pdo->rollBack();
        $_SESSION['error_message'] = 'Error adding rental: ' . $e->getMessage();
        header('Location: all_rentals.php');
        exit;
    }
}

// Handle Delete Rental
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_rental'])) {
    try {
        if (empty($_POST['rental_id'])) {
            throw new Exception("Missing rental ID");
        }

        $rental_id = (int)$_POST['rental_id'];

        $pdo->beginTransaction();

        // Get rental details
        $stmt = $pdo->prepare("SELECT vehicle_id FROM rentals WHERE id = ?");
        $stmt->execute([$rental_id]);
        $vehicle_id = $stmt->fetchColumn();

        // Delete rental
        $pdo->prepare("DELETE FROM rentals WHERE id = ?")->execute([$rental_id]);

        // Update vehicle status if needed
        $pdo->prepare("UPDATE vehicles SET status = 'In Stock' WHERE id = ?")
            ->execute([$vehicle_id]);

        $pdo->commit();

        $_SESSION['success_message'] = 'Rental deleted successfully!';
        header('Location: all_rentals.php');
        exit;

    } catch (Throwable $e) {
        $pdo->rollBack();
        $_SESSION['error_message'] = 'Error deleting rental: ' . $e->getMessage();
        header('Location: all_rentals.php');
        exit;
    }
}

// Handle Edit Rental (AJAX)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_rental'])) {
    try {
        $required = ['rental_id', 'vehicle_id', 'customer_id', 'start_date', 'end_date', 'daily_rate'];
        foreach ($required as $field) {
            if (empty($_POST[$field])) {
                throw new Exception("Missing required field: $field");
            }
        }

        $data = [
            'rental_id' => (int)$_POST['rental_id'],
            'vehicle_id' => (int)$_POST['vehicle_id'],
            'customer_id' => (int)$_POST['customer_id'],
            'start_date' => $_POST['start_date'],
            'end_date' => $_POST['end_date'],
            'daily_rate' => (float)$_POST['daily_rate'],
            'status' => $_POST['status']
        ];

        // Calculate new total
        $days = (strtotime($data['end_date']) - strtotime($data['start_date'])) / 86400;
        $data['total'] = $days * $data['daily_rate'];

        $pdo->beginTransaction();

        // Get original vehicle ID
        $stmt = $pdo->prepare("SELECT vehicle_id FROM rentals WHERE id = ?");
        $stmt->execute([$data['rental_id']]);
        $original_vehicle_id = $stmt->fetchColumn();

        // Update rental
        $stmt = $pdo->prepare("UPDATE rentals SET
            vehicle_id = ?,
            customer_id = ?,
            start_date = ?,
            end_date = ?,
            daily_rate = ?,
            total = ?,
            status = ?
            WHERE id = ?");
        $stmt->execute([
            $data['vehicle_id'],
            $data['customer_id'],
            $data['start_date'],
            $data['end_date'],
            $data['daily_rate'],
            $data['total'],
            $data['status'],
            $data['rental_id']
        ]);

        // Update vehicle statuses if changed
        if ($original_vehicle_id != $data['vehicle_id']) {
            $pdo->prepare("UPDATE vehicles SET status = 'In Stock' WHERE id = ?")
                ->execute([$original_vehicle_id]);
            $pdo->prepare("UPDATE vehicles SET status = 'Rented' WHERE id = ?")
                ->execute([$data['vehicle_id']]);
        }

        $pdo->commit();

        // Return updated data
        $stmt = $pdo->prepare("
            SELECT r.*, v.make, v.model, c.name AS customer_name 
            FROM rentals r
            JOIN vehicles v ON r.vehicle_id = v.id
            JOIN customers c ON r.customer_id = c.id
            WHERE r.id = ?
        ");
        $stmt->execute([$data['rental_id']]);
        $updatedRental = $stmt->fetch(PDO::FETCH_ASSOC);

        ob_end_clean();
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'rental' => $updatedRental
        ]);
        exit;

    } catch (Throwable $e) {
        $pdo->rollBack();
        ob_end_clean();
        header('Content-Type: application/json');
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'error' => 'Error updating rental: ' . $e->getMessage()
        ]);
        exit;
    }
}

try {
    // Fetch ALL rentals without date filter
    $rentals = $pdo->query("
        SELECT r.*, v.make, v.model, c.name AS customer_name 
        FROM rentals r
        JOIN vehicles v ON r.vehicle_id = v.id
        JOIN customers c ON r.customer_id = c.id
        ORDER BY r.start_date DESC
    ")->fetchAll();

    // Fetch available vehicles
    $vehicles = $pdo->query("
        SELECT id, CONCAT(make, ' ', model) AS name 
        FROM vehicles 
        WHERE status = 'In Stock'
    ")->fetchAll();

    // Fetch all customers
    $customers = $pdo->query("SELECT id, name FROM customers")->fetchAll();

    // Fetch all vehicles for edit modal
    $all_vehicles = $pdo->query("
        SELECT id, CONCAT(make, ' ', model) AS name, status 
        FROM vehicles
    ")->fetchAll();

} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    $error_message = "Unable to load data. Please try again later.";
}

ob_end_flush();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php
    $page_title = 'All Rentals';
    $page_css = 'all-rentals';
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
                    <h1><i class="fas fa-car-side"></i>All Rentals</h1>
                    <p>Every rental on record</p>
                </div>
                <div class="page-actions">
                    <a href="rentals.php" class="btn btn-outline-primary"><i class="fas fa-clock me-2"></i>View Recent Rentals</a>
                    <button class="btn btn-primary" onclick="openModal('addRentalModal')"><i class="fas fa-plus me-2"></i>Add Rental</button>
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
            
            <!-- Rentals Table -->
            <div class="card shadow">
                <div class="card-body">
                    <?php if (empty($rentals)): ?>
                        <div class="alert alert-info mb-0">
                            <i class="fas fa-info-circle me-2"></i>No rental records found.
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th>Period</th>
                                        <th class="d-none d-md-table-cell">Customer</th>
                                        <th class="d-none d-lg-table-cell">Vehicle</th>
                                        <th class="d-none d-lg-table-cell">Daily Rate</th>
                                        <th class="d-none d-md-table-cell">Total</th>
                                        <th class="d-none d-sm-table-cell">Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($rentals as $rental): ?>
                                    <tr data-id="<?= $rental['id'] ?>">
                                        <td>
                                            <div class="fw-bold">
                                                <?= date('M j', strtotime($rental['start_date'])) ?> - 
                                                <?= date('M j, Y', strtotime($rental['end_date'])) ?>
                                            </div>
                                            <!-- Show customer on mobile -->
                                            <div class="d-md-none small text-muted mt-1">
                                                <i class="fas fa-user me-1"></i><?= htmlspecialchars($rental['customer_name']) ?>
                                            </div>
                                            <!-- Show vehicle on mobile -->
                                            <div class="d-lg-none small text-muted">
                                                <i class="fas fa-car me-1"></i><?= htmlspecialchars($rental['make'] . ' ' . $rental['model']) ?>
                                            </div>
                                        </td>
                                        <td class="d-none d-md-table-cell"><?= htmlspecialchars($rental['customer_name']) ?></td>
                                        <td class="d-none d-lg-table-cell"><?= htmlspecialchars($rental['make'] . ' ' . $rental['model']) ?></td>
                                        <td class="d-none d-lg-table-cell">$<?= number_format($rental['daily_rate'], 2) ?></td>
                                        <td class="d-none d-md-table-cell">
                                            <span class="fw-bold">$<?= number_format($rental['total'], 2) ?></span>
                                        </td>
                                        <td class="d-none d-sm-table-cell">
                                            <span class="badge bg-<?= 
                                                match($rental['status']) {
                                                    'Active' => 'success',
                                                    'Reserved' => 'warning',
                                                    'Completed' => 'secondary',
                                                    'Canceled' => 'danger'
                                                }
                                            ?>">
                                                <?= $rental['status'] ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="btn-group">
                                                <button type="button" class="btn btn-sm btn-outline-primary" 
                                                    onclick="openEditRentalModal(<?= htmlspecialchars(json_encode($rental)) ?>)"
                                                    title="Edit">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <form method="POST" class="d-inline" onsubmit="return confirm('Are you sure?')">
                                                    <input type="hidden" name="rental_id" value="<?= $rental['id'] ?>">
                                                    <button type="submit" name="delete_rental" class="btn btn-sm btn-outline-danger" title="Delete">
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
            </div>
        </div>

        <!-- Custom Add Rental Modal -->
        <div id="addRentalModal" class="custom-modal">
            <div class="custom-modal-content">
                <div class="custom-modal-header">
                    <h5><i class="fas fa-car-side me-2"></i> New Rental</h5>
                    <button class="custom-modal-close" onclick="closeModal('addRentalModal')">&times;</button>
                </div>
                <form method="POST">
                    <div class="custom-modal-body">
                        <div class="row g-3">
                            <!-- Customer Selection -->
                            <div class="col-md-6">
                                <label class="form-label">Customer</label>
                                <select class="form-select" name="customer_id" required>
                                    <?php if (!empty($customers)): ?>
                                        <option value="">Select Customer</option>
                                        <?php foreach ($customers as $customer): ?>
                                            <option value="<?= $customer['id'] ?>">
                                                <?= htmlspecialchars($customer['name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <option value="" disabled>No customers found</option>
                                    <?php endif; ?>
                                </select>
                            </div>

                            <!-- Vehicle Selection -->
                            <div class="col-md-6">
                                <label class="form-label">Vehicle</label>
                                <select class="form-select" name="vehicle_id" required>
                                    <?php if (!empty($vehicles)): ?>
                                        <option value="">Select Vehicle</option>
                                        <?php foreach ($vehicles as $vehicle): ?>
                                            <option value="<?= $vehicle['id'] ?>">
                                                <?= htmlspecialchars($vehicle['name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <option value="" disabled>No available vehicles</option>
                                    <?php endif; ?>
                                </select>
                            </div>

                            <!-- Dates -->
                            <div class="col-md-6">
                                <label class="form-label">Start Date</label>
                                <input type="date" class="form-control" name="start_date" 
                                    min="<?= date('Y-m-d') ?>" required>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">End Date</label>
                                <input type="date" class="form-control" name="end_date" 
                                    min="<?= date('Y-m-d', strtotime('+1 day')) ?>" required>
                            </div>

                            <!-- Rate & Status -->
                            <div class="col-md-6">
                                <label class="form-label">Daily Rate</label>
                                <div class="input-group">
                                    <span class="input-group-text">$</span>
                                    <input type="number" step="0.01" class="form-control" 
                                        name="daily_rate" required>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Status</label>
                                <select class="form-select" name="status">
                                    <option value="Active" selected>Active</option>
                                    <option value="Reserved">Reserved</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="custom-modal-footer">
                        <button type="button" class="btn btn-secondary" onclick="closeModal('addRentalModal')">Close</button>
                        <button type="submit" name="add_rental" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i> Save Rental
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Custom Edit Rental Modal -->
        <div id="editRentalModal" class="custom-modal">
            <div class="custom-modal-content">
                <div class="custom-modal-header">
                    <h5><i class="fas fa-edit me-2"></i> Edit Rental</h5>
                    <button class="custom-modal-close" onclick="closeModal('editRentalModal')">&times;</button>
                </div>
                <form id="editRentalForm">
                    <div class="custom-modal-body">
                        <input type="hidden" name="edit_rental" value="1">
                        <input type="hidden" name="rental_id" id="edit_rental_id">
                        
                        <div class="row g-3">
                            <!-- Customer -->
                            <div class="col-md-6">
                                <label class="form-label">Customer</label>
                                <select class="form-select" name="customer_id" id="edit_rental_customer" required>
                                    <?php foreach ($customers as $c): ?>
                                        <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <!-- Vehicle (Include available + current vehicle) -->
                            <div class="col-md-6">
                                <label class="form-label">Vehicle</label>
                                <select class="form-select" name="vehicle_id" id="edit_rental_vehicle" required>
                                    <?php foreach ($all_vehicles as $v): ?>
                                        <option value="<?= $v['id'] ?>" 
                                            <?= $v['status'] === 'Rented' ? 'data-rented="true"' : '' ?>>
                                            <?= htmlspecialchars($v['name']) ?> 
                                            (<?= $v['status'] ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <!-- Dates -->
                            <div class="col-md-6">
                                <label class="form-label">Start Date</label>
                                <input type="date" class="form-control" name="start_date" id="edit_rental_start" required>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">End Date</label>
                                <input type="date" class="form-control" name="end_date" id="edit_rental_end" required>
                            </div>

                            <!-- Rate & Status -->
                            <div class="col-md-6">
                                <label class="form-label">Daily Rate</label>
                                <div class="input-group">
                                    <span class="input-group-text">$</span>
                                    <input type="number" step="0.01" class="form-control" 
                                        name="daily_rate" id="edit_rental_rate" required>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Status</label>
                                <select class="form-select" name="status" id="edit_rental_status">
                                    <option value="Active">Active</option>
                                    <option value="Reserved">Reserved</option>
                                    <option value="Completed">Completed</option>
                                    <option value="Canceled">Canceled</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="custom-modal-footer">
                        <button type="button" class="btn btn-secondary" onclick="closeModal('editRentalModal')">Close</button>
                        <button type="submit" class="btn btn-primary" id="editRentalSubmitBtn">
                            <i class="fas fa-save me-2"></i> Update Rental
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    </div>

    <?php include 'includes/scripts.php'; ?>
    <script src="assets/js/pages/all-rentals.js"></script>
</body>
</html>
