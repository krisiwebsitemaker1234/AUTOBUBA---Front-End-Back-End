<?php
include_once 'config.php';

// UPDATED: Get featured vehicles for homepage - EXCLUDE vehicles in active rentals/sales
$featured_query = "
    SELECT v.* FROM vehicles v 
    WHERE v.status IN ('In Stock', 'Reserved') 
    AND v.id NOT IN (
        SELECT DISTINCT vehicle_id FROM rentals 
        WHERE status IN ('active', 'pending', 'confirmed') 
        AND vehicle_id IS NOT NULL
    )
    AND v.id NOT IN (
        SELECT DISTINCT vehicle_id FROM sales 
        WHERE status IN ('active', 'pending', 'confirmed', 'processing') 
        AND vehicle_id IS NOT NULL
    )
    ORDER BY v.added_at DESC 
    LIMIT 9
";
$featured_vehicles = $conn->query($featured_query);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php
    $page_title = 'Home';
    $page_css = 'index';
    $extra_css = [
        'https://cdnjs.cloudflare.com/ajax/libs/noUiSlider/15.7.0/nouislider.min.css',
        'css/vendor/bootstrap.min.css',
        'css/vendor/elegant-icons.css',
        'css/vendor/nice-select.css',
        'css/vendor/magnific-popup.css',
        'css/vendor/jquery-ui.min.css',
        'css/vendor/owl.carousel.min.css',
        'css/vendor/slicknav.min.css',
    ];
    include 'includes/head.php';
    ?>
</head>

<body>
    <!-- Loading Screen -->
    <?php include 'includes/loading-screen.php'; ?>

    <!-- Header Section Begin -->
    <?php include 'includes/header.php'; ?>
    <!-- Header Section End -->

<!-- Hero Section Begin -->
<section class="hero spad set-bg" style="background-image: url('img/Breadcrumb_Img.jpg');">
    <div class="overlay"></div>
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-7 col-md-12 mb-5 mb-lg-0">
                <div class="hero__text">
                    <div class="hero__text__title">
                        <span data-translate="IT ALL STARTS WITH A DREAM" class="text-white">IT ALL STARTS WITH A DREAM</span>
                        <h2 class="mb-2 text-white"
                            data-translate="All of those cars were once just a dream in somebody's head. - Peter Gabriel">
                            All of those cars were once just a dream in somebody's head. - Peter Gabriel</h2>
                    </div>
                    <div class="d-flex flex-wrap">
                        <a href="Book a Test Drive.html" class="primary-btn mr-3 mb-3"><img src="img/wheel.png"
                                alt=""> <span data-translate="Test Drive">Test Drive</span></a>
                        <a href="#trustedName" class="primary-btn more-btn mb-3" data-translate="Learn More">Learn
                            More</a>
                    </div>
                </div>
            </div>

            <div class="col-lg-5 col-md-12">
                <div class="hero__tab shadow-lg rounded">
                    <ul class="nav nav-tabs" role="tablist">
                        <li class="nav-item">
                            <a class="nav-link active" data-toggle="tab" href="#tabs-1" role="tab"
                                data-translate="Car Rental">Car Rental</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" data-toggle="tab" href="#tabs-2" role="tab"
                                data-translate="Buy Car">Buy Car</a>
                        </li>
                    </ul>

                    <div class="tab-content bg-white p-4">
                        <!-- Car Rental Form -->
                        <div class="tab-pane active" id="tabs-1" role="tabpanel">
                            <div class="hero__tab__form">
                                <h2 class="mb-4" data-translate="Rent Your Dream Car">Rent Your Dream Car</h2>
                                <form id="rentalForm" action="search-results.php" method="GET">
                                    <input type="hidden" name="type" value="rent">
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <select class="form-control" name="year" id="rentYear">
                                                <option value="" data-translate="Select Year">Select Year</option>
                                                <?php for($y = date('Y'); $y >= 2015; $y--): ?>
                                                    <option value="<?= $y ?>"><?= $y ?></option>
                                                <?php endfor; ?>
                                            </select>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <select class="form-control" name="brand" id="rentBrand">
                                                <option value="" data-translate="Select Brand">Select Brand</option>
                                                <?php 
                                                // Get ALL brands (no status filter)
                                                $brands = $conn->query("SELECT DISTINCT make FROM vehicles");
                                                while($brand = $brands->fetch_assoc()):
                                                ?>
                                                    <option value="<?= $brand['make'] ?>">
                                                        <?= $brand['make'] ?>
                                                    </option>
                                                <?php endwhile; ?>
                                            </select>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <select class="form-control" name="model" id="rentModel">
                                                <option value="" data-translate="Select Model">Select Model</option>
                                            </select>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <select class="form-control" name="mileage" id="rentMileage">
                                                <option value="" data-translate="Select Mileage">Select Mileage</option>
                                                <option value="10000">Under 10,000</option>
                                                <option value="30000">Under 30,000</option>
                                                <option value="50000">Under 50,000</option>
                                                <option value="100000">Under 100,000</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="car-price">
                                        <p data-translate="Price Range:">Price Range:</p>
                                        <div class="price-range-wrap">
                                            <div class="price-range" id="rentPriceRange"></div>
                                            <div class="range-slider">
                                                <div class="price-input">
                                                    <input type="text" id="amount" readonly>
                                                    <input type="hidden" id="rentMinPrice" name="min_price" value="0">
                                                    <input type="hidden" id="rentMaxPrice" name="max_price" value="100000">
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <button type="submit" class="site-btn w-100 mt-3"
                                        data-translate="Search">Search</button>
                                </form>
                            </div>
                        </div>

                        <!-- Buy Car Form -->
                        <div class="tab-pane" id="tabs-2" role="tabpanel">
                            <div class="hero__tab__form">
                                <h2 class="mb-4" data-translate="Buy Your Dream Car">Buy Your Dream Car</h2>
                                <form id="buyForm" action="search-results.php" method="GET">
                                    <input type="hidden" name="type" value="buy">
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <select class="form-control" name="year" id="buyYear">
                                                <option value="" data-translate="Select Year">Select Year</option>
                                                <?php for($y = date('Y'); $y >= 2015; $y--): ?>
                                                    <option value="<?= $y ?>"><?= $y ?></option>
                                                <?php endfor; ?>
                                            </select>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <select class="form-control" name="brand" id="buyBrand">
                                                <option value="" data-translate="Select Brand">Select Brand</option>
                                                <?php 
                                                // Get ALL brands (no status filter)
                                                $brands = $conn->query("SELECT DISTINCT make FROM vehicles");
                                                while($brand = $brands->fetch_assoc()):
                                                ?>
                                                    <option value="<?= $brand['make'] ?>">
                                                        <?= $brand['make'] ?>
                                                    </option>
                                                <?php endwhile; ?>
                                            </select>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <select class="form-control" name="model" id="buyModel">
                                                <option value="" data-translate="Select Model">Select Model</option>
                                            </select>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <select class="form-control" name="mileage" id="buyMileage">
                                                <option value="" data-translate="Select Mileage">Select Mileage</option>
                                                <option value="10000">Under 10,000</option>
                                                <option value="30000">Under 30,000</option>
                                                <option value="50000">Under 50,000</option>
                                                <option value="100000">Under 100,000</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="car-price">
                                        <p data-translate="Price Range:">Price Range:</p>
                                        <div class="price-range-wrap">
                                            <div class="price-range" id="buyPriceRange"></div>
                                            <div class="range-slider">
                                                <div class="price-input">
                                                    <input type="text" id="buyAmount" readonly>
                                                    <input type="hidden" id="buyMinPrice" name="min_price" value="0">
                                                    <input type="hidden" id="buyMaxPrice" name="max_price" value="100000">
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <button type="submit" class="site-btn w-100 mt-3"
                                        data-translate="Search">Search</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Search Results Modal -->
<div id="searchModal" class="modal fade" tabindex="-1" aria-labelledby="searchModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="searchModalLabel" data-translate="Search Results">Search Results</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4" id="searchResults">
                    <!-- Search results will be loaded here -->
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" data-translate="Close">Close</button>
                <a href="car.php" class="btn btn-danger" data-translate="View All Cars">View All Cars</a>
            </div>
        </div>
    </div>
</div>

<!-- Hero Section End -->

    <!-- Services Section Begin -->
    <section class="services spad">
        <div class="container">
            <div class="row">
                <div class="col-12 text-center">
                    <div class="section-title">
                        <span data-translate="Our Services">Our Services</span>
                        <h2 data-translate="What We Offer">What We Offer</h2>
                        <p
                            data-translate="Well-maintained, clean, and sanitized cars, excellent customer service and fast & hassle-free rental process">
                            Well-maintained, clean, and sanitized cars, excellent customer service and fast &
                            hassle-free rental process</p>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-lg-4 col-md-6 mb-4">
                    <div class="services__item h-100 text-center p-4">
                        <img src="img/services/services-1.png" alt="" class="img-fluid mb-4">
                        <h5 data-translate="Renting Cars">Renting Cars</h5>
                        <p
                            data-translate="Need a reliable ride? We offer a seamless car rental experience with a wide range of vehicles to fit your needs.">
                            Need a reliable ride? We offer a seamless car rental experience with a wide range of
                            vehicles to fit your needs.</p>
                    </div>
                </div>

                <div class="col-lg-4 col-md-6 mb-4">
                    <div class="services__item h-100 text-center p-4">
                        <img src="img/services/services-2.png" alt="" class="img-fluid mb-4">
                        <h5 data-translate="Buying Cars">Buying Cars</h5>
                        <p
                            data-translate="Looking for your next car? We offer a hassle-free buying experience with a selection of high-quality vehicles.">
                            Looking for your next car? We offer a hassle-free buying experience with a selection of
                            vehicles to fit your needs.</p>
                    </div>
                </div>

                <div class="col-lg-4 col-md-6 mb-4">
                    <div class="services__item h-100 text-center p-4">
                        <img src="img/services/services-3.png" alt="" class="img-fluid mb-4">
                        <h5 data-translate="Quality Assurance">Quality Assurance</h5>
                        <p
                            data-translate="Well-maintained, clean, and reliable vehicles, ensuring a safe and comfortable drive every time.">
                            Well-maintained, clean, and reliable vehicles, ensuring a safe and comfortable drive every
                            time.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <!-- Services Section End -->

    <!-- Feature Section -->
    <section id="trustedName" class="feature spad">
        <div class="container">
            <div class="row align-items-center">
                <!-- Text Content Column -->
                <div class="col-lg-4 col-md-12 mb-4 "> <!-- Changed mb-5 to mb-4 -->
                    <div class="feature__text">
                        <div class="section-title text-left">
                            <span data-translate="Our Feature">Our Feature</span>
                            <h2 data-translate="We Are a Trusted Name In Auto">We Are a Trusted Name In Auto</h2>
                        </div>
                        <div class="feature__text__desc">
                            <p class="mb-3"
                                data-translate="As a trusted name in the automotive industry, we don't just meet expectations—we aim to exceed them. Our commitment to innovation, professionalism, and building lasting relationships has solidified our place as a leader in the field.">
                                As a trusted name in the automotive industry, we don't just meet expectations—we aim to
                                exceed them. Our commitment to innovation, professionalism, and building lasting
                                relationships has solidified our place as a leader in the field.
                            </p>
                        </div>
                        <div class="feature__text__btn mt-3"> <!-- Added mt-3 -->
                            <a href="about.php#testimonies" class="primary-btn partner-btn"
                                data-translate="Our Reviews">Our Reviews</a>
                        </div>
                    </div>
                </div>

                <!-- Feature Icons Column -->
                <div class="col-lg-8 col-md-12 pl-lg-4"> <!-- Added left padding on lg -->
                    <div class="row g-2"> <!-- Changed gutter to g-2 (smallest spacing) -->
                        <!-- Feature Items -->
                        <div class="col-4 col-sm-4 col-md-4 col-lg-4 px-1"> <!-- Added px-1 -->
                            <div class="feature__item text-center p-2"> <!-- Added p-2 -->
                                <div class="feature__item__icon mb-2"> <!-- Reduced mb-3 to mb-2 -->
                                    <img src="img/feature/feature-1.png" alt="Engine" class="img-fluid"
                                        style="max-height: 50px;">
                                </div>
                                <h6 class="mb-0" data-translate="Engine">Engine</h6> <!-- Removed bottom margin -->
                            </div>
                        </div>

                        <!-- Repeat for other 5 feature items with same structure -->
                        <div class="col-4 col-sm-4 col-md-4 col-lg-4 px-1">
                            <div class="feature__item text-center p-2">
                                <div class="feature__item__icon mb-2">
                                    <img src="img/feature/feature-2.png" alt="Turbo" class="img-fluid"
                                        style="max-height: 50px;">
                                </div>
                                <h6 class="mb-0" data-translate="Turbo">Turbo</h6>
                            </div>
                        </div>

                        <div class="col-4 col-sm-4 col-md-4 col-lg-4 px-1">
                            <div class="feature__item text-center p-2">
                                <div class="feature__item__icon mb-2">
                                    <img src="img/feature/feature-3.png" alt="Cooling" class="img-fluid"
                                        style="max-height: 50px;">
                                </div>
                                <h6 class="mb-0" data-translate="Cooling">Cooling</h6>
                            </div>
                        </div>

                        <div class="col-4 col-sm-4 col-md-4 col-lg-4 px-1">
                            <div class="feature__item text-center p-2">
                                <div class="feature__item__icon mb-2">
                                    <img src="img/feature/feature-4.png" alt="Suspension" class="img-fluid"
                                        style="max-height: 50px;">
                                </div>
                                <h6 class="mb-0" data-translate="Suspension">Suspension</h6>
                            </div>
                        </div>

                        <div class="col-4 col-sm-4 col-md-4 col-lg-4 px-1">
                            <div class="feature__item text-center p-2">
                                <div class="feature__item__icon mb-2">
                                    <img src="img/feature/feature-5.png" alt="Electrical" class="img-fluid"
                                        style="max-height: 50px;">
                                </div>
                                <h6 class="mb-0" data-translate="Electrical">Electrical</h6>
                            </div>
                        </div>

                        <div class="col-4 col-sm-4 col-md-4 col-lg-4 px-1">
                            <div class="feature__item text-center p-2">
                                <div class="feature__item__icon mb-2">
                                    <img src="img/feature/feature-6.png" alt="Brakes" class="img-fluid"
                                        style="max-height: 50px;">
                                </div>
                                <h6 class="mb-0" data-translate="Brakes">Brakes</h6>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

<!-- CAR LISTINGS -->
<section class="car spad">
    <div class="container">
        <div class="row">
            <div class="col-lg-12 text-center">
                <div class="section-title">
                    <span data-translate="Our Car">Our Car</span>
                    <h2 data-translate="Best Vehicle Offers">Best Vehicle Offers</h2>
                </div>
                <ul class="filter__controls">
                    <li data-filter="all" data-translate="Most Researched">Our Most Researched Vehicles</li>
                </ul>
            </div>
        </div>

        <!-- Login Prompt for Non-logged Users -->
        <?php if (!isset($_SESSION['user_id'])): ?>
            <div class="row mb-4">
                <div class="col-12">
                    <div class="alert alert-warning text-center">
                        <strong>Want to book a test drive?</strong> 
                        <a href="login.php" class="alert-link">Login</a> or 
                        <a href="login.php" class="alert-link">Register</a> to schedule your test drive appointment.
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <div class="row car-filter">
            <?php 
                // UPDATED: Get vehicles excluding those in active rentals/sales
                $sql = "
                    SELECT v.* FROM vehicles v 
                    WHERE v.status IN ('In Stock', 'Reserved') 
                    AND v.id NOT IN (
                        SELECT DISTINCT vehicle_id FROM rentals 
                        WHERE status IN ('active', 'pending', 'confirmed') 
                        AND vehicle_id IS NOT NULL
                    )
                    AND v.id NOT IN (
                        SELECT DISTINCT vehicle_id FROM sales 
                        WHERE status IN ('active', 'pending', 'confirmed', 'processing') 
                        AND vehicle_id IS NOT NULL
                    )
                    ORDER BY v.added_at DESC
                ";
                $result = $conn->query($sql);
                
                if ($result && $result->num_rows > 0):
                    while($row = $result->fetch_assoc()): 
                        // Show "Available" for all vehicles regardless of status
                        $badge_type = 'Available';
                        $price_display = '$'.number_format($row['price'], 2);
                        
                        // Determine filter classes
                        $filter_classes = ['all'];
                        
                        // Add "sale" class to recently added cars (within the last 30 days)
                        if (isset($row['added_at']) && $row['added_at']) {
                            try {
                                $added_date = new DateTime($row['added_at']);
                                $now = new DateTime();
                                $days_since_added = $now->diff($added_date)->days;
                                if ($days_since_added <= 30) {
                                    $filter_classes[] = 'sale';
                                }
                            } catch (Exception $e) {
                                // Handle date parsing error silently
                            }
                        }
                        
                        // Add "discount" class to cars with price less than average
                        if ($row['price'] < 30000) {
                            $filter_classes[] = 'discount';
                        }
                        
                        $filter_class = implode(' ', $filter_classes);
                        
                        // Handle image path
                        $image_path = $row['image_path'] ?? 'img/cars/car-1.jpg';
                        if (!$image_path || !file_exists($image_path)) {
                            $default_images = [
                                'img/cars/car-1.jpg',
                                'img/cars/car-2.jpg', 
                                'img/cars/car-3.jpg',
                                'img/cars/car-4.jpg'
                            ];
                            $image_path = $default_images[array_rand($default_images)];
                        }
                ?>
                    <div class="col-lg-3 col-md-4 col-sm-6 mix <?= $filter_class ?>">
                        <div class="car__item">
                            <div class="car__item__pic position-relative">
                                <img src="<?= htmlspecialchars($image_path) ?>" 
                                    alt="<?= htmlspecialchars($row['make'].' '.$row['model']) ?>" 
                                    class="img-fluid w-100"
                                    style="height: 180px; object-fit: cover;">
                                <span class="car-option-badge"><?= htmlspecialchars($badge_type) ?></span>
                            </div>
                            <div class="car__item__text">
                                <div class="car__item__text__inner">
                                    <span class="badge bg-light text-dark px-2 py-1 rounded-2 mb-2">
                                        <?= htmlspecialchars($row['year'] ?? 'N/A') ?>
                                    </span>
                                    <h5>
                                        <a href="car-details.php?id=<?= $row['id'] ?>">
                                            <?= htmlspecialchars($row['make'].' '.$row['model']) ?>
                                        </a>
                                    </h5>
                                    <div class="car-specs">
                                        <div class="car-spec">
                                            <span><?= number_format($row['mileage'] ?? 0) ?></span> mi
                                        </div>
                                        <div class="car-spec">Auto</div>
                                        <div class="car-spec">
                                            <span><?= htmlspecialchars($row['horsepower'] ?? 'N/A') ?></span> hp
                                        </div>
                                    </div>
                                </div>
                                <div class="car__item__price">
                                    <h6><?= $price_display ?></h6>
                                    <div class="d-flex justify-content-between align-items-center mt-3">
                                        <div class="car-actions d-flex gap-2">
                                            <!-- Add To Cart -->
                                            <button class="btn btn-sm btn-outline-danger add-to-cart-btn" 
                                                    title="Add to Cart"
                                                    data-id="<?= $row['id'] ?>"
                                                    data-name="<?= htmlspecialchars($row['make'].' '.$row['model']) ?>"
                                                    data-price="<?= $row['price'] ?>"
                                                    data-img="<?= htmlspecialchars($image_path) ?>"
                                                    data-type="purchase">
                                                <i class="fa fa-cart-plus"></i>
                                            </button>
                                            
                                            <!-- Test Drive Button -->
                                            <?php if (isset($_SESSION['user_id'])): ?>
                                                <a href="book-test-drive.php?car_id=<?= $row['id'] ?>" 
                                                   class="btn btn-sm btn-success test-drive-btn"
                                                   title="Book Test Drive">
                                                    <i class="fa fa-car"></i>
                                                </a>
                                            <?php else: ?>
                                                <a href="login.php?redirect=<?= urlencode('book-test-drive.php?car_id=' . $row['id']) ?>" 
                                                   class="btn btn-sm btn-success test-drive-btn"
                                                   title="Login to Book Test Drive">
                                                    <i class="fa fa-car"></i>
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <!-- View More Button -->
                                        <a href="car-details.php?id=<?= $row['id'] ?>" 
                                           class="btn btn-sm btn-light view-more">
                                            View More
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endwhile; else: ?>
                    <div class="col-12 text-center py-5">
                        <div class="alert alert-info">
                            <h4 data-translate="No vehicles available">No vehicles available</h4>
                            <p>Please check back later for new arrivals.</p>
                            <?php if (isset($_SESSION['user_id']) && in_array($_SESSION['role'] ?? '', ['admin', 'manager'])): ?>
                                <a href="car-dashboard/vehicles.php" class="btn btn-primary mt-2">Add Vehicles</a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>


   <!-- Chooseus Section Begin -->
<section id="chooseUs" class="py-5 mt-2 mb-6 position-relative">
    <div class="container">
        <div class="row">
            <div class="col-lg-6 col-md-12 mb-4 mb-lg-0">
                <div class="pe-lg-4">
                    <div class="mb-4">
                        <h2 class="display-5 fw-bold mb-3" data-translate="Why People Choose Us">Why People Choose Us</h2>
                        <p class="lead text-muted mb-4" data-translate="People choose us because we deliver unmatched quality, personalized service, and reliability that you can always count on.">
                            "People choose us because we deliver unmatched quality, personalized service, and
                            reliability that you can always count on."
                        </p>
                    </div>
                    <ul class="list-unstyled mb-4">
                        <li class="d-flex align-items-center mb-3">
                            <i class="fa fa-check-circle text-success me-3 fs-5"></i> 
                            <span class="text-dark" data-translate="Unmatched quality and attention to detail.">
                                Unmatched quality and attention to detail.
                            </span>
                        </li>
                        <li class="d-flex align-items-center mb-3">
                            <i class="fa fa-check-circle text-success me-3 fs-5"></i> 
                            <span class="text-dark" data-translate="Exceptional customer service tailored to your needs.">
                                Exceptional customer service tailored to your needs.
                            </span>
                        </li>
                        <li class="d-flex align-items-center mb-3">
                            <i class="fa fa-check-circle text-success me-3 fs-5"></i> 
                            <span class="text-dark" data-translate="Affordable solutions without compromising reliability.">
                                Affordable solutions without compromising reliability.
                            </span>
                        </li>
                        <li class="d-flex align-items-center mb-3">
                            <i class="fa fa-check-circle text-success me-3 fs-5"></i> 
                            <span class="text-dark" data-translate="A proven track record of trust and excellence.">
                                A proven track record of trust and excellence.
                            </span>
                        </li>
                    </ul>
                    <a href="about.php" class="btn btn-danger btn-lg px-4 py-2" data-translate="About Us">About Us</a>
                </div>
            </div>
            <div class="col-lg-6 col-md-12 d-none d-lg-block">
                <div class="position-relative h-100">
                    <img src="img/image.jpg" alt="Why Choose Us" class="img-fluid rounded shadow-lg w-100 h-100 object-fit-cover">
                </div>
            </div>
        </div>
    </div>
</section>
<!-- Chooseus Section End -->

<!-- Add extra bottom margin with a spacer div -->
<div class="mb-5 pb-5"></div>


<!-- Footer Section Begin -->
<?php include 'includes/footer.php'; ?>
<!-- Footer Section End -->

    <?php $page_translations = 'js/pages/index/translations.js'; include 'includes/scripts.php'; ?>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/noUiSlider/15.7.1/nouislider.min.js"></script>

<script src="js/pages/index/price-sliders.js"></script>

    <script src="js/components/loading-fallback.js"></script>

<script src="js/pages/index/car-filter.js"></script>

<script src="js/pages/index/search-form.js"></script>
<!-- Js Plugins -->
<script src="js/vendor/bootstrap.min.js"></script>
<script src="js/vendor/jquery.nice-select.min.js"></script>
<script src="js/vendor/jquery-ui.min.js"></script>
<script src="js/vendor/jquery.magnific-popup.min.js"></script>
<script src="js/vendor/mixitup.min.js"></script>
<script src="js/vendor/jquery.slicknav.js"></script>
<script src="js/vendor/owl.carousel.min.js"></script>
<script src="js/main.js"></script>
<script src="js/loading.js"></script>
<script src="js/hero.js"></script>

<script src="js/pages/index/search-modal.js"></script>

</body>
</html>
