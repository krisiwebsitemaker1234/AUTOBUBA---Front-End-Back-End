<?php
include_once 'config.php';

// Check if this is an AJAX request
$isAjax = isset($_POST['ajax']) && $_POST['ajax'] == '1';

if ($isAjax) {
    // Handle AJAX filter request
    $whereConditions = [];
    $params = [];
    $types = "";

    // Base query - exclude sold cars
    $baseQuery = "FROM vehicles WHERE status != 'Sold'";

    // Process search filter
    if (!empty($_POST['search'])) {
        $search = '%' . $_POST['search'] . '%';
        $whereConditions[] = "(make LIKE ? OR model LIKE ? OR CONCAT(make, ' ', model) LIKE ?)";
        $params[] = $search;
        $params[] = $search;
        $params[] = $search;
        $types .= "sss";
    }

    // Process price filter
    if (!empty($_POST['max_price'])) {
        $maxPrice = (int)$_POST['max_price'];
        $whereConditions[] = "price <= ?";
        $params[] = $maxPrice;
        $types .= "i";
    }

    // Process brand filter
    if (!empty($_POST['brands']) && is_array($_POST['brands'])) {
        $brandPlaceholders = str_repeat('?,', count($_POST['brands']) - 1) . '?';
        $whereConditions[] = "make IN ($brandPlaceholders)";
        foreach ($_POST['brands'] as $brand) {
            $params[] = $brand;
            $types .= "s";
        }
    }

    // Build WHERE clause
    $whereClause = "";
    if (!empty($whereConditions)) {
        $whereClause = " AND " . implode(" AND ", $whereConditions);
    }

    // Process sorting
    $orderBy = "ORDER BY id DESC"; // Default sorting
    if (!empty($_POST['sort'])) {
        switch ($_POST['sort']) {
            case 'price-low':
                $orderBy = "ORDER BY price ASC";
                break;
            case 'price-high':
                $orderBy = "ORDER BY price DESC";
                break;
            case 'newest':
                $orderBy = "ORDER BY year DESC";
                break;
            case 'oldest':
                $orderBy = "ORDER BY year ASC";
                break;
            default:
                $orderBy = "ORDER BY id DESC";
        }
    }

    // Process pagination - Maximum 25 cars per page
    $limit = isset($_POST['show']) ? min((int)$_POST['show'], 25) : 9;
    $page = isset($_POST['page']) ? (int)$_POST['page'] : 1;
    $offset = ($page - 1) * $limit;

    // Get total count for pagination
    $countQuery = "SELECT COUNT(*) as total " . $baseQuery . $whereClause;
    $countStmt = $conn->prepare($countQuery);
    if (!empty($params)) {
        $countStmt->bind_param($types, ...$params);
    }
    $countStmt->execute();
    $totalResult = $countStmt->get_result();
    $totalRows = $totalResult->fetch_assoc()['total'];
    $totalPages = ceil($totalRows / $limit);

    // Get vehicles with filters
    $vehicleQuery = "SELECT * " . $baseQuery . $whereClause . " " . $orderBy . " LIMIT ? OFFSET ?";
    $params[] = $limit;
    $params[] = $offset;
    $types .= "ii";

    $stmt = $conn->prepare($vehicleQuery);
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();

    // Generate HTML for cars
    $carsHtml = '';
    if ($result && $result->num_rows > 0) {
        while($row = $result->fetch_assoc()) {
            $badge_type = ($row['status'] == 'Reserved') ? 'For Rent' : 'For Sale';
            $price_display = ($row['status'] == 'Reserved') ? 
                '$'.number_format($row['price'], 2)." <span>/mo</span>" : 
                '$'.number_format($row['price'], 2);
            
            $car_type = ($row['status'] == 'Reserved') ? 'rent' : 'sale';
            
            // Check if car is not in stock (only rented cars)
            $isRented = ($row['status'] == 'Reserved' || $row['status'] == 'Rented');
            $notInStock = $isRented; // Only rented cars are not in stock
            
            // Handle image path properly
            $image_path = $row['image_path'];
            if (empty($image_path) || $image_path == 'img/cars/default.jpg' || !file_exists($image_path)) {
                $image_path = 'img/cars/car-1.jpg'; // fallback image
            }

            $carsHtml .= '
<div class="col-lg-6 col-md-12 mb-4 car-item">
    <div class="car__item h-100 ' . ($notInStock ? 'not-in-stock' : '') . '">
        <div class="car__item__pic">
            <img src="'.$image_path.'" 
                 alt="'.$row['make'].' '.$row['model'].'" 
                 class="img-fluid w-100"
                 style="height: 220px; object-fit: cover;"
                 onerror="this.src=\'img/cars/car-1.jpg\'">
            ' . ($notInStock ? '
            <div class="not-in-stock-overlay">
                <div class="not-in-stock-label">
                    <i class="fa fa-ban"></i>
                    <span>NOT IN STOCK</span>
                    <small>Currently Rented</small>
                </div>
            </div>
            ' : '') . '
            <div class="car__item__pic__overlay">
                <a href="car-details.php?id='.$row['id'].'" class="btn btn-primary view-more-btn">
                    <i class="fa fa-eye"></i> View Details
                </a>
            </div>
        </div>
        <div class="label-date">'.$row['year'].'</div>
        <div class="car__item__text">
            <div class="car__item__text__inner">
                <h5><a href="car-details.php?id='.$row['id'].'">'.$row['make'].' '.$row['model'].'</a></h5>
                <div class="car-specs">
                    <div class="car-spec">
                        <i class="fa fa-road"></i>
                        <span>'.number_format($row['mileage']).'</span>
                        <small data-translate="miles">miles</small>
                    </div>
                    <div class="car-spec">
                        <i class="fa fa-cog"></i>
                        <span data-translate="Auto">Auto</span>
                        <small data-translate="trans">trans</small>
                    </div>
                    <div class="car-spec">
                        <i class="fa fa-tachometer-alt"></i>
                        <span>'.($row['horsepower'] ?? '300').'</span>
                        <small data-translate="hp">hp</small>
                    </div>
                </div>
            </div>
            <div class="car__item__price">
                <div>
                    <span class="car-option '.strtolower($car_type).'" data-translate="'.$badge_type.'">'.$badge_type.'</span>
                    <h6 class="mt-2">'.$price_display.'</h6>
                </div>
                <div class="btn-group">
                    <a href="#" class="btn btn-outline-danger add-to-cart-btn ' . ($notInStock ? 'disabled' : '') . '" 
                       data-id="'.$row['id'].'"
                       data-name="'.$row['make'].' '.$row['model'].'" 
                       data-price="'.$row['price'].'"
                       data-img="'.$image_path.'"
                       data-type="'.$car_type.'"
                       ' . ($notInStock ? 'onclick="return false;" title="Not available"' : '') . '>
                        <i class="fa fa-cart-plus"></i> <span data-translate="Add to Cart">Add to Cart</span>
                    </a>';
            
            // Test Drive Button - Check if user is logged in and car is in stock
            if (isset($_SESSION['user_id']) && !$notInStock) {
                $carsHtml .= '<a href="book-test-drive.php?car_id='.$row['id'].'" class="btn btn-success test-drive-btn">
                                <i class="fa fa-car"></i> <span data-translate="Test Drive">Test Drive</span>
                              </a>';
            } else if (!$notInStock) {
                $carsHtml .= '<a href="login.php?redirect='.urlencode('book-test-drive.php?car_id='.$row['id']).'" class="btn btn-success test-drive-btn">
                                <i class="fa fa-car"></i> <span data-translate="Test Drive">Test Drive</span>
                              </a>';
            } else {
                $carsHtml .= '<a href="#" class="btn btn-secondary test-drive-btn disabled" onclick="return false;" title="Not available">
                                <i class="fa fa-ban"></i> <span data-translate="Unavailable">Unavailable</span>
                              </a>';
            }
            
            $carsHtml .= '
                </div>
            </div>
        </div>
    </div>
</div>';
        }
    } else {
        $carsHtml = '
        <div class="col-12 text-center py-5">
            <h4 data-translate="No vehicles found">No vehicles found</h4>
            <p>Please try different search criteria or check back later.</p>
            <button onclick="clearFilters()" class="btn btn-danger">Clear Filters</button>
        </div>';
    }

    // Generate enhanced pagination HTML
    $paginationHtml = '';
    if ($totalPages > 1) {
        $paginationHtml = '<div class="row mt-5"><div class="col-12"><nav aria-label="Car pagination" class="pagination-wrapper">';
        $paginationHtml .= '<ul class="pagination justify-content-center">';
        
        // First page button
        if ($page > 1) {
            $paginationHtml .= '<li class="page-item"><a class="page-link" href="#" onclick="changePage(1)" title="First page"><i class="fa fa-angle-double-left"></i></a></li>';
            $paginationHtml .= '<li class="page-item"><a class="page-link" href="#" onclick="changePage('.($page-1).')" title="Previous page"><i class="fa fa-angle-left"></i></a></li>';
        }
        
        // Page numbers with smart pagination
        $startPage = max(1, $page - 2);
        $endPage = min($totalPages, $page + 2);
        
        // Adjust if we're near the beginning or end
        if ($endPage - $startPage < 4) {
            if ($startPage == 1) {
                $endPage = min($totalPages, $startPage + 4);
            } else {
                $startPage = max(1, $endPage - 4);
            }
        }
        
        // Add ellipsis if needed at the beginning
        if ($startPage > 1) {
            $paginationHtml .= '<li class="page-item"><a class="page-link" href="#" onclick="changePage(1)">1</a></li>';
            if ($startPage > 2) {
                $paginationHtml .= '<li class="page-item disabled"><span class="page-link">...</span></li>';
            }
        }
        
        // Page numbers
        for ($i = $startPage; $i <= $endPage; $i++) {
            $active = $i == $page ? 'active' : '';
            $paginationHtml .= '<li class="page-item '.$active.'"><a class="page-link" href="#" onclick="changePage('.$i.')">'.$i.'</a></li>';
        }
        
        // Add ellipsis if needed at the end
        if ($endPage < $totalPages) {
            if ($endPage < $totalPages - 1) {
                $paginationHtml .= '<li class="page-item disabled"><span class="page-link">...</span></li>';
            }
            $paginationHtml .= '<li class="page-item"><a class="page-link" href="#" onclick="changePage('.$totalPages.')">'.$totalPages.'</a></li>';
        }
        
        // Next and last page buttons
        if ($page < $totalPages) {
            $paginationHtml .= '<li class="page-item"><a class="page-link" href="#" onclick="changePage('.($page+1).')" title="Next page"><i class="fa fa-angle-right"></i></a></li>';
            $paginationHtml .= '<li class="page-item"><a class="page-link" href="#" onclick="changePage('.$totalPages.')" title="Last page"><i class="fa fa-angle-double-right"></i></a></li>';
        }
        
        $paginationHtml .= '</ul>';
        
        // Add pagination info
        $paginationHtml .= '<div class="pagination-info text-center mt-3">';
        $paginationHtml .= '<small class="text-muted">Showing page '.$page.' of '.$totalPages.' ('.$totalRows.' total vehicles)</small>';
        $paginationHtml .= '</div>';
        
        $paginationHtml .= '</nav></div></div>';
    }

    // Return JSON response
    echo json_encode([
        'success' => true,
        'cars' => $carsHtml,
        'pagination' => $paginationHtml,
        'total' => $totalRows,
        'showing' => min($limit, $totalRows),
        'page' => $page,
        'totalPages' => $totalPages
    ]);
    exit;
}

// Initial page load - get all vehicles with 25 max per page, excluding sold cars
$result = $conn->query("SELECT * FROM vehicles WHERE status != 'Sold' ORDER BY id DESC LIMIT 25");

// Get distinct brands for filter
$brandsQuery = "SELECT make, COUNT(*) as count FROM vehicles GROUP BY make ORDER BY make";
$brandsResult = $conn->query($brandsQuery);
$brands = [];
if ($brandsResult && $brandsResult->num_rows > 0) {
    while ($brand = $brandsResult->fetch_assoc()) {
        $brands[$brand['make']] = $brand['count'];
    }
}

// Get price range
$priceRangeQuery = "SELECT MIN(price) as min_price, MAX(price) as max_price FROM vehicles";
$priceRangeResult = $conn->query($priceRangeQuery);
$priceRange = $priceRangeResult->fetch_assoc();
$minPrice = $priceRange['min_price'] ?? 0;
$maxPrice = $priceRange['max_price'] ?? 100000;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php
    $page_title = 'Cars';
    $page_css = 'car';
    include 'includes/head.php';
    ?>
</head>

<body>
    <!-- Loading Overlay -->
    <div class="loading-overlay" id="loadingOverlay">
        <div class="loading-spinner"></div>
    </div>

    <!-- Loading Screen -->
    <?php include 'includes/loading-screen.php'; ?>

    <!-- Header Section Begin -->
    <?php $active_page = 'car'; include 'includes/header.php'; ?>
    <!-- Header Section End -->

    <?php
    $banner_title = 'Car Listing';
    include 'includes/page-banner.php';
    ?>

    <!-- Car Section Begin -->
    <section class="car spad">
        <div class="container">
            <!-- Filter Form -->
            <div class="car-sidebar">
                <h2 class="widget-title mb-2 text-center" style="margin-bottom: 70px !important" data-translate="Search Inventory">Search Inventory</h2>
                
                <div class="sidebar-widget">
                    <div class="d-flex flex-wrap justify-content-between mb-3 align-items: stretch; row gx-3 gy-2">
                        <!-- Search Filter -->
                        <div class="flex-item item col-12 col-md-4" style="margin-right: 15px; width: 30% !important;">
                            <h4 class="widget-title mb-2" data-translate="Search Inventory">Search for any car</h4>
                            <div class="input-group">
                                <input type="text" class="form-control" id="searchInput" 
                                       placeholder="Search makes, models..."
                                       data-translate-placeholder="Search makes, models...">
                                <button class="btn btn-danger" type="button" onclick="applyFilters()">
                                    <i class="fas fa-search"></i>
                                </button>
                            </div>
                        </div>

                        <!-- Price Filter -->
                        <div class="flex-item col-12 col-md-4" style="min-width: 200px; width: 30%;">
                            <h4 class="widget-title mb-2" data-translate="Price Range">Price Range</h4>
                            <div class="price-range-wrap">
                                <div class="price-display">
                                    <span>$<span id="priceValue"><?= number_format($maxPrice) ?></span></span>
                                    <span>Max: $<?= number_format($maxPrice) ?></span>
                                </div>
                                <div class="range-slider">
                                    <input type="range" class="price-slider form-range" id="priceSlider"
                                           min="<?= $minPrice ?>" max="<?= $maxPrice ?>" step="1000"
                                           value="<?= $maxPrice ?>">
                                </div>
                            </div>
                        </div>
                        
                        <!-- Brand Filter -->
                        <div class="sidebar-widget item2 col-12 col-md-4" style="width: 35%;">
                            <h4 class="widget-title" data-translate="Car Brand">Car Brand</h4>
                            <div class="brand-filter">
                                <?php foreach($brands as $brand => $count): ?>
                                <div class="form-check">
                                    <input class="form-check-input brand-checkbox" type="checkbox" 
                                           id="brand<?= $brand ?>" value="<?= $brand ?>">
                                    <label class="form-check-label" for="brand<?= $brand ?>"><?= $brand ?></label>
                                    <span class="badge bg-danger"><?= $count ?></span>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Filter Button -->
                <button class="btn btn-danger w-100 py-3 mt-3" onclick="applyFilters()" data-translate="Apply Filters" style="margin-bottom: 50px !important;">
                    Apply Filters
                </button>
            </div>

            <!-- Login Prompt for Non-logged Users -->
            <?php if (!isset($_SESSION['user_id'])): ?>
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="alert alert-warning text-center">
                            <strong>Want to book a test drive?</strong> 
                            <a href="login.php" class="alert-link">Login</a> or 
                            <a href="register.php" class="alert-link">Register</a> to schedule your test drive appointment.
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Results Info -->
            <div class="results-info" id="resultsInfo">
                <div class="row align-items-center">
                    <div class="col-md-6">
                        <p class="mb-0">
                            Showing <span id="showingCount">25</span> of <span id="totalCount">0</span> vehicles
                        </p>
                    </div>
                    <div class="col-md-6 text-md-end">
                        <small class="text-muted">Page <span id="currentPage">1</span> of <span id="totalPages">1</span></small>
                    </div>
                </div>
            </div>

            <!-- Car Listing Content -->
            <div class="col-lg-9 col-md-8" style="width: 100% !important;">
                <!-- Updated Filter Section -->
                <div class="car__filter__option mb-4">
                    <div class="row g-3 align-items-center">
                        <div class="col-lg-6 col-md-6">
                            <div class="car__filter__option__item">
                                <h6 class="mb-2 font-weight-bold" data-translate="Show On Page">Show On Page</h6>
                                <div class="custom-select">
                                    <select id="showOnPage" class="form-select">
                                        <option value="9" data-translate="9 Cars">9 Cars</option>
                                        <option value="15" data-translate="15 Cars">15 Cars</option>
                                        <option value="20" data-translate="20 Cars">20 Cars</option>
                                        <option value="25" data-translate="25 Cars" selected>25 Cars</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6 col-md-6">
                            <div class="car__filter__option__item">
                                <h6 class="mb-2 font-weight-bold" data-translate="Sort By">Sort By</h6>
                                <div class="custom-select">
                                    <select id="sortBy" class="form-select">
                                        <option value="newest" data-translate="Newest First">Newest First</option>
                                        <option value="price-low" data-translate="Price: Lowest First">Price: Lowest First</option>
                                        <option value="price-high" data-translate="Price: Highest First">Price: Highest First</option>
                                        <option value="oldest" data-translate="Oldest First">Oldest First</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Car Grid -->
                <div class="row" id="carGrid">
                    <?php 
                    if ($result && $result->num_rows > 0):
                        while($row = $result->fetch_assoc()): 
                            $badge_type = ($row['status'] == 'Reserved') ? 'For Rent' : 'For Sale';
                            $price_display = ($row['status'] == 'Reserved') ? 
                                '$'.number_format($row['price'], 2)." <span>/mo</span>" : 
                                '$'.number_format($row['price'], 2);
                            
                            $car_type = ($row['status'] == 'Reserved') ? 'rent' : 'sale';
                            
                            // Check if car is not in stock (only rented cars)
                            $isRented = ($row['status'] == 'Reserved' || $row['status'] == 'Rented');
                            $notInStock = $isRented; // Only rented cars are not in stock
                            
                            // Handle image path properly
                            $image_path = $row['image_path'];
                            if (empty($image_path) || $image_path == 'img/cars/default.jpg' || !file_exists($image_path)) {
                                $image_path = 'img/cars/car-1.jpg'; // fallback image
                            }
                    ?>
<div class="col-lg-6 col-md-12 mb-4 car-item">
    <div class="car__item h-100 <?= $notInStock ? 'not-in-stock' : '' ?>">
        <div class="car__item__pic">
            <img src="<?= $image_path ?>" 
                 alt="<?= $row['make'].' '.$row['model'] ?>" 
                 class="img-fluid w-100"
                 style="height: 220px; object-fit: cover;"
                 onerror="this.src='img/cars/car-1.jpg'">
            <?php if ($notInStock): ?>
<div class="not-in-stock-overlay">
    <div class="not-in-stock-label">
        <i class="fa fa-ban"></i>
        <span>NOT IN STOCK</span>
        <small>Currently Rented</small>
    </div>
</div>
<?php endif; ?>
            <div class="car__item__pic__overlay">
                <a href="car-details.php?id=<?= $row['id'] ?>" class="btn btn-primary view-more-btn">
                    <i class="fa fa-eye"></i> View Details
                </a>
            </div>
        </div>
        <div class="label-date"><?= $row['year'] ?></div>
        <div class="car__item__text">
            <div class="car__item__text__inner">
                <h5><a href="car-details.php?id=<?= $row['id'] ?>"><?= $row['make'].' '.$row['model'] ?></a></h5>
                <div class="car-specs">
                    <div class="car-spec">
                        <i class="fa fa-road"></i>
                        <span><?= number_format($row['mileage']) ?></span>
                        <small data-translate="miles">miles</small>
                    </div>
                    <div class="car-spec">
                        <i class="fa fa-cog"></i>
                        <span data-translate="Auto">Auto</span>
                        <small data-translate="trans">trans</small>
                    </div>
                    <div class="car-spec">
                        <i class="fa fa-tachometer-alt"></i>
                        <span><?= $row['horsepower'] ?? '300' ?></span>
                        <small data-translate="hp">hp</small>
                    </div>
                </div>
            </div>
            <div class="car__item__price">
                <div>
                    <span class="car-option <?= strtolower($car_type) ?>" data-translate="<?= $badge_type ?>"><?= $badge_type ?></span>
                    <h6 class="mt-2"><?= $price_display ?></h6>
                </div>
                <div class="btn-group">
                    <a href="#" class="btn btn-outline-danger add-to-cart-btn <?= $notInStock ? 'disabled' : '' ?>" 
                       data-id="<?= $row['id'] ?>"
                       data-name="<?= $row['make'].' '.$row['model'] ?>" 
                       data-price="<?= $row['price'] ?>"
                       data-img="<?= $image_path ?>"
                       data-type="<?= $car_type ?>"
                       <?= $notInStock ? 'onclick="return false;" title="Not available"' : '' ?>>
                        <i class="fa fa-cart-plus"></i> <span data-translate="Add to Cart">Add to Cart</span>
                    </a>
                    
                    <!-- Test Drive Button - Check if user is logged in and car is in stock -->
                    <?php if (isset($_SESSION['user_id']) && !$notInStock): ?>
                        <a href="book-test-drive.php?car_id=<?= $row['id'] ?>" 
                           class="btn btn-success test-drive-btn"
                           title="Book Test Drive">
                            <i class="fa fa-car"></i> <span data-translate="Test Drive">Test Drive</span>
                        </a>
                    <?php elseif (!$notInStock): ?>
                        <a href="login.php?redirect=<?= urlencode('book-test-drive.php?car_id=' . $row['id']) ?>" 
                           class="btn btn-success test-drive-btn"
                           title="Login to Book Test Drive">
                            <i class="fa fa-car"></i> <span data-translate="Test Drive">Test Drive</span>
                        </a>
                    <?php else: ?>
                        <a href="#" class="btn btn-secondary test-drive-btn disabled" onclick="return false;" title="Not available">
                            <i class="fa fa-ban"></i> <span data-translate="Unavailable">Unavailable</span>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
                    <?php 
                        endwhile;
                    else: 
                    ?>
                    <div class="col-12 text-center py-5">
                        <h4 data-translate="No vehicles available">No vehicles available</h4>
                        <p>Please try different search criteria or check back later.</p>
                    </div>
                    <?php endif; ?>
                </div>
                
                <!-- Pagination -->
                <div id="paginationContainer">
                    <!-- Pagination will be inserted here by JavaScript -->
                </div>
            </div>
        </div>
    </section>
    <!-- Car Section End -->

    <!-- Footer Section Begin -->
<?php include 'includes/footer.php'; ?>
<!-- Footer Section End -->

    <?php $page_translations = 'js/pages/car/translations.js'; include 'includes/scripts.php'; ?>
    <script src="js/main.js"></script>
    <script src="js/loading.js"></script>

    <!-- Filter and AJAX Script -->
    <script src="js/pages/car/filters.js"></script>

    <!-- Loading screen functionality -->
    <script src="js/components/loading-fallback.js"></script>
</body>
</html>
