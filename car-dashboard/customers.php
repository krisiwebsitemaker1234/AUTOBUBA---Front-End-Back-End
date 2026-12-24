<?php
require_once 'includes/config.php';
require_once 'includes/db.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';
requireAuth();

// Initialize messages
$success_message = '';
$error_message = '';

// ADMIN ACCESS CONTROL - Only allow admin users
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    // Redirect non-admin users to a different page or show access denied
    header("Location: access-denied.php");
    exit();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_customer'])) {
    try {
        $data = [
            'name' => trim($_POST['name']),
            'email' => trim($_POST['email']),
            'phone' => trim($_POST['phone'] ?? ''),
            'address' => trim($_POST['address'] ?? '')
        ];

        // Validation
        if (empty($data['name']) || empty($data['email'])) {
            throw new Exception("Name and email are required fields");
        }

        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            throw new Exception("Invalid email format");
        }

        // Insert customer
        $stmt = $pdo->prepare("
            INSERT INTO customers 
            (name, email, phone, address)
            VALUES (?, ?, ?, ?)
        ");
        $stmt->execute([
            $data['name'],
            $data['email'],
            $data['phone'],
            $data['address']
        ]);

        $success_message = "Customer added successfully!";
        // Refresh the page to show new customer
        header("Location: customers.php");
        exit();
    } catch (Exception $e) {
        $error_message = "Error: " . $e->getMessage();
    }
}

// Get customers data
try {
    $customers = getAll("SELECT * FROM customers ORDER BY name") ?: [];
} catch (Exception $e) {
    error_log("Database error: " . $e->getMessage());
    $error_message = "Unable to load customer data";
    $customers = [];
}


// Handle Customer Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_customer'])) {
    try {
        $customer_id = $_POST['customer_id'];
        $data = [
            'name' => trim($_POST['name']),
            'email' => trim($_POST['email']),
            'phone' => trim($_POST['phone'] ?? ''),
            'address' => trim($_POST['address'] ?? '')
        ];

        if (empty($data['name']) || empty($data['email'])) {
            throw new Exception("Name and email are required");
        }

        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            throw new Exception("Invalid email format");
        }

        $stmt = $pdo->prepare("
            UPDATE customers 
            SET name=?, email=?, phone=?, address=? 
            WHERE id=?
        ");
        $stmt->execute([
            $data['name'],
            $data['email'],
            $data['phone'],
            $data['address'],
            $customer_id
        ]);

        $success_message = "Customer updated!";
        header("Location: customers.php");
        exit();
    } catch (Exception $e) {
        $error_message = "Update error: " . $e->getMessage();
    }
}

// Handle Customer Delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_customer'])) {
    try {
        $customer_id = $_POST['customer_id'];
        $stmt = $pdo->prepare("DELETE FROM customers WHERE id = ?");
        $stmt->execute([$customer_id]);
        $success_message = "Customer deleted!";
        header("Location: customers.php");
        exit();
    } catch (Exception $e) {
        $error_message = "Delete error: " . $e->getMessage();
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <?php
    $page_title = 'Customer Management';
    $page_css = 'customers';
    include 'includes/head.php';
    ?>
</head>
<body>
    <div class="dashboard">
        <?php include 'includes/sidebar.php'; ?>
        
        <div class="main-content">
            <?php include 'includes/topnav.php'; ?>
            
            <div class="content">
                <div class="container-fluid p-0">
                    <div class="page-header">
                        <div>
                            <h1><i class="fas fa-users"></i>Customer Management</h1>
                            <p>Add and update your customers</p>
                        </div>
                        <div class="page-actions">
                            <a href="all_customers.php" class="btn btn-outline-primary"><i class="fas fa-users me-2"></i>View All Customers</a>
                            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addCustomerModal"><i class="fas fa-plus me-2"></i>Add Customer</button>
                        </div>
                    </div>

                    <?php if ($success_message): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <?= htmlspecialchars($success_message) ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($error_message): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <?= htmlspecialchars($error_message) ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    <?php endif; ?>

                    <div class="card">
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Name</th>
                                            <th>Contact</th>
                                            <th>Email</th>
                                            <th>Address</th>
                                            <th class="text-end">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($customers)): ?>
                                        <tr>
                                            <td colspan="5" class="text-center py-4">No customers found. Add your first customer to get started!</td>
                                        </tr>
                                        <?php else: ?>
                                            <?php foreach ($customers as $customer): ?>
                                            <tr>
                                                <td><strong><?= sanitize($customer['name']) ?></strong></td>
                                                <td><?= !empty($customer['phone']) ? formatPhoneNumber($customer['phone']) : 'N/A' ?></td>
                                                <td><?= sanitize($customer['email']) ?></td>
                                                <td><?= !empty($customer['address']) ? sanitize($customer['address']) : 'N/A' ?></td>
                                                <td class="text-end">
                                                    <button class="btn btn-sm btn-outline-primary edit-btn" 
                                                            data-bs-toggle="modal" 
                                                            data-bs-target="#editCustomerModal"
                                                            data-id="<?= $customer['id'] ?>"
                                                            data-name="<?= htmlspecialchars($customer['name']) ?>"
                                                            data-email="<?= htmlspecialchars($customer['email']) ?>"
                                                            data-phone="<?= htmlspecialchars($customer['phone'] ?? '') ?>"
                                                            data-address="<?= htmlspecialchars($customer['address'] ?? '') ?>">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    <form method="POST" class="d-inline">
                                                        <input type="hidden" name="customer_id" value="<?= $customer['id'] ?>">
                                                        <button type="submit" name="delete_customer" class="btn btn-sm btn-outline-danger" 
                                                                onclick="return confirm('Are you sure you want to delete this customer?');">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </form>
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
        </div>
    </div>

    <!-- Add Customer Modal -->
    <div class="modal fade" id="addCustomerModal" tabindex="-1" aria-labelledby="addCustomerModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title" id="addCustomerModalLabel">Add New Customer</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="name" class="form-label">Full Name *</label>
                            <input type="text" class="form-control" id="name" name="name" required>
                        </div>
                        <div class="mb-3">
                            <label for="email" class="form-label">Email *</label>
                            <input type="email" class="form-control" id="email" name="email" required>
                        </div>
                        <div class="mb-3">
                            <label for="phone" class="form-label">Phone</label>
                            <input type="tel" class="form-control" id="phone" name="phone">
                        </div>
                        <div class="mb-3">
                            <label for="address" class="form-label">Address</label>
                            <textarea class="form-control" id="address" name="address" rows="3"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" name="add_customer" class="btn btn-primary">Save Customer</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Customer Modal -->
    <div class="modal fade" id="editCustomerModal" tabindex="-1" aria-labelledby="editCustomerModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form method="POST">
                    <input type="hidden" name="customer_id" id="editCustomerId">
                    <div class="modal-header">
                        <h5 class="modal-title" id="editCustomerModalLabel">Edit Customer</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="editName" class="form-label">Full Name *</label>
                            <input type="text" class="form-control" id="editName" name="name" required>
                        </div>
                        <div class="mb-3">
                            <label for="editEmail" class="form-label">Email *</label>
                            <input type="email" class="form-control" id="editEmail" name="email" required>
                        </div>
                        <div class="mb-3">
                            <label for="editPhone" class="form-label">Phone</label>
                            <input type="tel" class="form-control" id="editPhone" name="phone">
                        </div>
                        <div class="mb-3">
                            <label for="editAddress" class="form-label">Address</label>
                            <textarea class="form-control" id="editAddress" name="address" rows="3"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" name="update_customer" class="btn btn-primary">Update Customer</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <?php include 'includes/scripts.php'; ?>
    <script src="assets/js/pages/customers.js"></script>
</body>
</html>