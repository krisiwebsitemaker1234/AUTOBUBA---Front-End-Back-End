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

if (!isset($_GET['id'])) {
    header("Location: sales.php");
    exit;
}

$sale = [];
try {
    $stmt = $pdo->prepare("
        SELECT s.*, v.make, v.model, v.year, c.name AS customer_name, c.email, c.phone 
        FROM sales s
        JOIN vehicles v ON s.vehicle_id = v.id
        JOIN customers c ON s.customer_id = c.id
        WHERE s.id = ?
    ");
    $stmt->execute([$_GET['id']]);
    $sale = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    error_log("Error fetching sale: " . $e->getMessage());
    header("Location: sales.php?error=SaleNotFound");
    exit;
}

if (!$sale) {
    header("Location: sales.php?error=SaleNotFound");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php
    $page_title = 'Sale Details';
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
                        <h1><i class="fas fa-receipt"></i>Sale Details</h1>
                        <p>Sale #<?= (int) $sale['id'] ?></p>
                    </div>
                    <div class="page-actions">
                        <a href="sales.php" class="btn btn-outline-primary"><i class="fas fa-arrow-left me-2"></i>Back to Sales</a>
                        <a href="invoice.php?id=<?= (int) $sale['id'] ?>" class="btn btn-primary"><i class="fas fa-file-invoice me-2"></i>View Invoice</a>
                    </div>
                </div>

                <div class="card">
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-3">Date</dt>
                        <dd class="col-sm-9"><?= date('M j, Y', strtotime($sale['sale_date'])) ?></dd>

                        <dt class="col-sm-3">Customer</dt>
                        <dd class="col-sm-9">
                            <?= htmlspecialchars($sale['customer_name']) ?><br>
                            <small class="text-muted"><?= htmlspecialchars($sale['email']) ?><br>
                            <?= htmlspecialchars($sale['phone']) ?></small>
                        </dd>

                        <dt class="col-sm-3">Vehicle</dt>
                        <dd class="col-sm-9">
                            <?= htmlspecialchars("{$sale['year']} {$sale['make']} {$sale['model']}") ?>
                        </dd>

                        <dt class="col-sm-3">Sale Price</dt>
                        <dd class="col-sm-9">$<?= number_format($sale['sale_price'], 2) ?></dd>

                        <dt class="col-sm-3">Payment Method</dt>
                        <dd class="col-sm-9"><?= ucfirst($sale['payment_method']) ?></dd>
                    </dl>
                </div>
                </div>
            </div>
        </div>
    </div>

    <?php include 'includes/scripts.php'; ?>
</body>
</html>