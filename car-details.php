<?php
include_once 'config.php';

// Get car ID from URL parameter
$car_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Fetch car details
$car = [];
if ($car_id > 0) {
    $stmt = $conn->prepare("SELECT * FROM vehicles WHERE id = ?");
    $stmt->bind_param("i", $car_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $car = $result->fetch_assoc();
    $stmt->close();
}

if (empty($car)) {
    die("Car not found");
}

// UPDATED: Always show "Available" regardless of actual status
$status_text = 'Available';
$price_display = '$' . number_format($car['price'], 2);

// Handle image path
$image_path = $car['image_path'] ?? 'img/cars/default.jpg';
if (!file_exists($image_path)) {
    $image_path = 'img/cars/default.jpg';
}

// UPDATED: Fetch similar vehicles (same make) - only available vehicles
$similar_cars = [];
$stmt = $conn->prepare("SELECT * FROM vehicles WHERE make = ? AND id != ? AND status IN ('In Stock', 'Reserved') LIMIT 3");
$stmt->bind_param("si", $car['make'], $car_id);
$stmt->execute();
$similar_result = $stmt->get_result();
while ($row = $similar_result->fetch_assoc()) {
    $similar_cars[] = $row;
}
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php
    $page_title = trim(($car['make'] ?? '') . ' ' . ($car['model'] ?? ''));
    $page_css = 'car-details';
    include 'includes/head.php';
    ?>
</head>
<body>
    <?php $active_page = 'car'; include 'includes/header.php'; ?>
    <?php
    $banner_title = trim(($car['make'] ?? '') . ' ' . ($car['model'] ?? ''));
    $banner_crumbs = ['Cars' => 'car.php'];
    include 'includes/page-banner.php';
    ?>

    <main class="site-main page-car-details">
    <!-- Car Details Section -->
    <section class="car-details-section">
        <div class="container">
            <div class="row">
                <!-- Main Content -->
                <div class="col-lg-8">
                    <!-- Car Title with Status Tag -->
                    <div class="d-flex align-items-center flex-wrap">
                        <h1 class="car-title"><?= htmlspecialchars($car['make'] ?? '') ?> <?= htmlspecialchars($car['model'] ?? '') ?></h1>
                        <span class="status-tag">Available</span>
                    </div>
                    <p class="car-subtitle"><?= htmlspecialchars($car['year'] ?? '') ?> • <?= number_format($car['mileage'] ?? 0) ?> miles • <?= htmlspecialchars($car['horsepower'] ?? '') ?> HP</p>
                    
                    <!-- Main Image with Ribbon -->
                    <div class="car-image-container">
                        <div class="status-indicator">Available</div>
                        <img src="<?= $image_path ?>" class="car-main-image" alt="<?= htmlspecialchars($car['make'] ?? '') ?> <?= htmlspecialchars($car['model'] ?? '') ?>">
                    </div>
                    
                    <!-- Car Description -->
                    <div class="car-description-glass">
                        <h4>Description</h4>
                        <p><?= htmlspecialchars($car['description'] ?? 'No description available.') ?></p>
                    </div>
                    
                    <!-- Technical Specifications -->
                    <div class="spec-card mt-5">
                        <h2 class="spec-title">Vehicle Specifications</h2>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="spec-item">
                                    <span class="spec-label">Make</span>
                                    <span class="spec-value"><?= htmlspecialchars($car['make'] ?? 'N/A') ?></span>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="spec-item">
                                    <span class="spec-label">Model</span>
                                    <span class="spec-value"><?= htmlspecialchars($car['model'] ?? 'N/A') ?></span>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="spec-item">
                                    <span class="spec-label">Year</span>
                                    <span class="spec-value"><?= htmlspecialchars($car['year'] ?? 'N/A') ?></span>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="spec-item">
                                    <span class="spec-label">Mileage</span>
                                    <span class="spec-value"><?= number_format($car['mileage'] ?? 0) ?> miles</span>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="spec-item">
                                    <span class="spec-label">Horsepower</span>
                                    <span class="spec-value"><?= htmlspecialchars($car['horsepower'] ?? 'N/A') ?> HP</span>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="spec-item">
                                    <span class="spec-label">Transmission</span>
                                    <span class="spec-value">Automatic</span>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="spec-item">
                                    <span class="spec-label">Fuel Type</span>
                                    <span class="spec-value">Gasoline</span>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="spec-item">
                                    <span class="spec-label">Body Style</span>
                                    <span class="spec-value">Sedan</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Sidebar -->
                <div class="col-lg-4">
                    <!-- Price Card -->
                    <div class="price-card">
                        <div class="mb-4">
                            <div class="d-flex align-items-center justify-content-between">
                                <span class="price-label">Price</span>
                                <span class="badge bg-light text-dark px-3 py-2 rounded-pill">
                                    Available
                                </span>
                            </div>
                            <div class="price-value"><?= $price_display ?></div>
                        </div>
                        
                        
                        <div class="d-grid gap-3">
                            <a href="book-test-drive.php?car_id=<?= (int) $car['id'] ?>" class="btn btn-danger action-btn">
                                <i class="fas fa-car me-2"></i> Schedule Test Drive
                            </a>
                            
                            <button class="btn btn-outline-danger action-btn add-to-cart-btn"
                                    data-id="<?= $car['id'] ?>"
                                    data-name="<?= htmlspecialchars($car['make'] ?? '') . ' ' . htmlspecialchars($car['model'] ?? '') ?>"
                                    data-price="<?= $car['price'] ?>"
                                    data-img="<?= $image_path ?>"
                                    data-type="<?= strtolower($car['status'] ?? '') ?>">
                                <i class="fas fa-cart-plus me-2"></i> Add to Cart
                            </button>
                            
                            <button class="btn btn-outline-secondary action-btn" id="shareButton">
                                <i class="fas fa-share-alt me-2"></i> Share Vehicle
                            </button>
                        </div>
                    </div>
                    
                    <!-- Contact Card -->
                    <div class="spec-card">
                        <h3 class="spec-title">Contact Us</h3>
                        <div class="mb-4">
                            <div class="d-flex align-items-center contact-info-item">
                                <div class="contact-icon">
                                    <i class="fas fa-phone-alt"></i>
                                </div>
                                <span>+355 69 311 3209</span>
                            </div>
                            <div class="d-flex align-items-center contact-info-item">
                                <div class="contact-icon">
                                    <i class="fas fa-envelope"></i>
                                </div>
                                <span>quolywheels2025@gmail.com</span>
                            </div>
                            <div class="d-flex align-items-center contact-info-item">
                                <div class="contact-icon">
                                    <i class="fas fa-map-marker-alt"></i>
                                </div>
                                <span>123 Auto Street, Tirana, Albania</span>
                            </div>
                        </div>
                        
                        <form class="contact-form">
                            <div class="mb-3">
                                <input type="text" class="form-control" placeholder="Your Name">
                            </div>
                            <div class="mb-3">
                                <input type="email" class="form-control" placeholder="Your Email">
                            </div>
                            <div class="mb-3">
                                <input type="tel" class="form-control" placeholder="Your Phone">
                            </div>
                            <div class="mb-3">
                                <textarea class="form-control" rows="4" placeholder="Your Message"></textarea>
                            </div>
                            <div class="d-grid">
                                <button type="submit" class="btn btn-danger action-btn">Send Message</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            
            <!-- UPDATED: Similar Cars Section with "Available" badges -->
            <?php if (!empty($similar_cars)): ?>
            <div class="section-divider"></div>
            
            <div class="similar-cars-section">
                <h2 class="spec-title">Similar Vehicles</h2>
                <div class="row">
                    <?php foreach ($similar_cars as $similar): 
                        $similar_price = '$' . number_format($similar['price'], 2);
                        
                        $similar_img = $similar['image_path'] ?? 'img/cars/default.jpg';
                        if (!file_exists($similar_img)) {
                            $similar_img = 'img/cars/default.jpg';
                        }
                    ?>
                    <div class="col-md-4 mb-4">
                        <div class="similar-car-card">
                            <!-- UPDATED: Show "Available" instead of status-specific text -->
                            <div class="status-indicator" style="transform: rotate(45deg); top: 15px; right: -65px; padding: 5px 60px; font-size: 0.8rem;">
                                Available
                            </div>
                            <img src="<?= $similar_img ?>" class="similar-car-img" alt="<?= htmlspecialchars($similar['make'] ?? '') ?> <?= htmlspecialchars($similar['model'] ?? '') ?>">
                            <div class="similar-car-body">
                                <h3 class="similar-car-title"><?= htmlspecialchars($similar['year'] ?? '') ?> <?= htmlspecialchars($similar['make'] ?? '') ?> <?= htmlspecialchars($similar['model'] ?? '') ?></h3>
                                <div class="similar-car-price"><?= $similar_price ?></div>
                                <div class="similar-car-specs">
                                    <span><i class="fas fa-tachometer-alt me-1"></i> <?= number_format($similar['mileage'] ?? 0) ?> mi</span>
                                    <span><i class="fas fa-cog me-1"></i> Auto</span>
                                    <span><i class="fas fa-horse me-1"></i> <?= htmlspecialchars($similar['horsepower'] ?? 'N/A') ?> HP</span>
                                </div>
                                <div class="d-grid mt-auto">
                                    <a href="car-details.php?id=<?= $similar['id'] ?>" class="btn btn-outline-danger action-btn">View Details</a>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </section>

    </main>

    <?php include 'includes/footer.php'; ?>

    <?php include 'includes/scripts.php'; ?>
    <script>
        // Share functionality
        document.getElementById('shareButton').addEventListener('click', function() {
            if (navigator.share) {
                navigator.share({
                    title: '<?= htmlspecialchars($car['year'] ?? '') ?> <?= htmlspecialchars($car['make'] ?? '') ?> <?= htmlspecialchars($car['model'] ?? '') ?>',
                    text: 'Check out this <?= htmlspecialchars($car['year'] ?? '') ?> <?= htmlspecialchars($car['make'] ?? '') ?> <?= htmlspecialchars($car['model'] ?? '') ?> on QUOLYWHEELS!',
                    url: window.location.href
                })
                .catch(error => console.log('Error sharing:', error));
            } else {
                // Fallback for browsers that don't support Web Share API
                const url = window.location.href;
                const tempInput = document.createElement('input');
                document.body.appendChild(tempInput);
                tempInput.value = url;
                tempInput.select();
                document.execCommand('copy');
                document.body.removeChild(tempInput);
                
                alert('Link copied to clipboard!');
            }
        });
    </script>
</body>
</html>
