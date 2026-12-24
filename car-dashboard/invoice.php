<?php
require_once 'includes/config.php';
require_once 'includes/db.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';
requireAuth();

if (!isset($_GET['id'])) {
    header("Location: sales.php");
    exit;
}

// ADMIN ACCESS CONTROL - Only allow admin users
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    // Redirect non-admin users to a different page or show access denied
    header("Location: access-denied.php");
    exit();
}

$sale = [];
try {
    $stmt = $pdo->prepare("
        SELECT s.*, v.make, v.model, v.year, v.vin, 
               c.name AS customer_name, c.address, c.city, c.state, c.zip 
        FROM sales s
        JOIN vehicles v ON s.vehicle_id = v.id
        JOIN customers c ON s.customer_id = c.id
        WHERE s.id = ?
    ");
    $stmt->execute([$_GET['id']]);
    $sale = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    die("Error generating invoice");
}

if (!$sale) die("Invalid sale record");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice #<?= $sale['id'] ?> | <?= htmlspecialchars(SITE_NAME) ?></title>
    <link rel="icon" href="../img/logo zoom.png">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap">
    <link rel="stylesheet" href="assets/css/pages/invoice.css">
</head>
<body>
    <div class="invoice-wrapper">
        <div class="header-section">
            <div>
                <h1 style="font-size: 2.2em; margin: 0; color: #dc3545">INVOICE</h1>
                <p style="color: #6c757d; margin: 5px 0 0 2px">#<?= $sale['id'] ?></p>
            </div>
            <div class="company-info">
                <h2 style="margin: 0 0 5px 0; color: #212529"><?= htmlspecialchars(SITE_NAME) ?></h2>
                <p style="margin: 3px 0">123 Auto Mall Blvd</p>
                <p style="margin: 3px 0">New York, NY 10001</p>
                <p style="margin: 3px 0">Phone: (555) 123-4567</p>
            </div>
        </div>

        <div class="invoice-meta">
            <div class="bill-to">
                <h3 style="margin: 0 0 15px 0; color: #212529">Bill To:</h3>
                <div>
                    <strong style="font-size: 1.1em; color: #212529"><?= htmlspecialchars($sale['customer_name']) ?></strong>
                    <div class="customer-location">
                        <?= htmlspecialchars($sale['address'] ?? '') ?><br>
                        <?= htmlspecialchars($sale['city'] ?? '') ?>, 
                        <?= htmlspecialchars($sale['state'] ?? '') ?> 
                        <?= htmlspecialchars($sale['zip'] ?? '') ?>
                    </div>
                </div>
            </div>
            <div class="invoice-details">
                <div>
                    <div class="invoice-label">Invoice Date:</div>
                    <strong><?= date('M j, Y', strtotime($sale['sale_date'])) ?></strong>
                </div>
                <div style="margin-top: 10px">
                    <div class="invoice-label">Due Date:</div>
                    <strong><?= date('M j, Y', strtotime($sale['sale_date'] . '+7 days')) ?></strong>
                </div>
                <div style="margin-top: 10px">
                    <div class="invoice-label">Payment Method:</div>
                    <strong><?= ucfirst($sale['payment_method']) ?></strong>
                </div>
            </div>
        </div>

        <table class="details-table">
            <thead>
                <tr>
                    <th>Description</th>
                    <th>VIN</th>
                    <th>Price</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>
                        <strong style="color: #212529"><?= htmlspecialchars("{$sale['year']} {$sale['make']} {$sale['model']}") ?></strong>
                    </td>
                    <td style="color: #6c757d"><?= htmlspecialchars($sale['vin']) ?></td>
                    <td style="color: #dc3545; font-weight: bold">$<?= number_format($sale['sale_price'], 2) ?></td>
                </tr>
            </tbody>
        </table>

        <div class="total-section">
            <div class="total-amount">
                Total Due: $<?= number_format($sale['sale_price'], 2) ?>
            </div>
        </div>

        <div class="footer">
            <p style="margin: 0">Thank you for choosing <?= htmlspecialchars(SITE_NAME) ?>!</p>
            <p style="margin: 5px 0 0 0; font-size: 0.9em">
                Payment terms: Net 7 days | Late fee: 1.5% monthly interest
            </p>
        </div>

        <div class="no-print">
            <a href="#" onclick="window.print(); return false;" class="btn">Print Invoice</a>
            <a href="sales.php" class="btn btn-secondary">Back to Sales</a>
        </div>
    </div>
</body>
</html>