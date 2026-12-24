<?php
include_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
    exit();
}

// Get user data
$user_id = $_SESSION['user_id'];
$user_stmt = $conn->prepare("SELECT full_name, email, phone FROM users WHERE id = ?");
$user_stmt->bind_param("i", $user_id);
$user_stmt->execute();
$user_data = $user_stmt->get_result()->fetch_assoc();
$user_stmt->close();

// Get pre-selected car if coming from index
$preselected_car = null;
if (isset($_GET['car_id'])) {
    $car_id = $_GET['car_id'];
    $car_stmt = $conn->prepare("SELECT id, make, model, year, price, image_path, status FROM vehicles WHERE id = ?");
    $car_stmt->bind_param("i", $car_id);
    $car_stmt->execute();
    $preselected_car = $car_stmt->get_result()->fetch_assoc();
    $car_stmt->close();
}

// Function to check if column exists in table
function columnExists($conn, $table, $column) {
    $result = $conn->query("SHOW COLUMNS FROM `$table` LIKE '$column'");
    return $result->num_rows > 0;
}

// Handle AJAX car search/filter request
if (isset($_POST['ajax']) && $_POST['ajax'] == '1') {
    header('Content-Type: application/json');
    
    try {
        $whereConditions = ["status != 'Sold'"]; // Exclude sold cars
        $params = [];
        $types = "";

        // Process search filter
        if (!empty($_POST['search'])) {
            $search = '%' . $_POST['search'] . '%';
            $whereConditions[] = "(make LIKE ? OR model LIKE ? OR CONCAT(make, ' ', model) LIKE ?)";
            $params[] = $search;
            $params[] = $search;
            $params[] = $search;
            $types .= "sss";
        }

        // Build WHERE clause
        $whereClause = "WHERE " . implode(" AND ", $whereConditions);

        // Get vehicles with filters - limit to 12 for search results
        $limit = 12;
        $vehicleQuery = "SELECT id, make, model, year, price, image_path, status FROM vehicles $whereClause ORDER BY 
                        CASE WHEN status = 'In Stock' THEN 1 ELSE 2 END, id DESC LIMIT ?";
        $params[] = $limit;
        $types .= "i";

        $stmt = $conn->prepare($vehicleQuery);
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $result = $stmt->get_result();

        $cars = [];
        if ($result && $result->num_rows > 0) {
            while($row = $result->fetch_assoc()) {
                // Check if car is not in stock
                $isRented = ($row['status'] == 'Reserved' || $row['status'] == 'Rented');
                $notInStock = $isRented;
                
                // Handle image path properly
                $image_path = $row['image_path'];
                if (empty($image_path) || !file_exists($image_path)) {
                    $image_path = 'img/car placeholder.webp';
                }

                $cars[] = [
                    'id' => $row['id'],
                    'make' => $row['make'],
                    'model' => $row['model'],
                    'year' => $row['year'],
                    'price' => $row['price'],
                    'image_path' => $image_path,
                    'status' => $row['status'],
                    'not_in_stock' => $notInStock
                ];
            }
        }

        echo json_encode([
            'success' => true,
            'cars' => $cars,
            'total' => count($cars)
        ]);
        exit;
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Error searching cars: ' . $e->getMessage()
        ]);
        exit;
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['ajax'])) {
    // Set content type for JSON response
    header('Content-Type: application/json');
    
    try {
        // Validate required fields (removed carColor from required fields)
        $required_fields = ['firstName', 'lastName', 'email', 'phone', 'carModel', 'location', 'preferredDate', 'timeSlot'];
        $missing_fields = [];
        
        foreach ($required_fields as $field) {
            if (empty($_POST[$field])) {
                $missing_fields[] = $field;
            }
        }
        
        if (!empty($missing_fields)) {
            echo json_encode([
                'success' => false,
                'message' => 'Missing required fields: ' . implode(', ', $missing_fields)
            ]);
            exit();
        }
        
        // Sanitize and validate input
        $first_name = trim($_POST['firstName']);
        $last_name = trim($_POST['lastName']);
        $email = filter_var(trim($_POST['email']), FILTER_VALIDATE_EMAIL);
        $phone = trim($_POST['phone']);
        $car_model = trim($_POST['carModel']);
        $car_color = 'Standard'; // Default color since we removed color selection
        $location = trim($_POST['location']);
        $preferred_date = $_POST['preferredDate'];
        $time_slot = $_POST['timeSlot'];
        $newsletter = isset($_POST['newsletter']) ? 1 : 0;
        
        // Validate email
        if (!$email) {
            echo json_encode([
                'success' => false,
                'message' => 'Invalid email address'
            ]);
            exit();
        }
        
        // Validate date (must be in the future)
        $booking_date = new DateTime($preferred_date);
        $today = new DateTime();
        if ($booking_date <= $today) {
            echo json_encode([
                'success' => false,
                'message' => 'Booking date must be in the future'
            ]);
            exit();
        }
        
        // Validate time slot
        $valid_time_slots = ['morning', 'afternoon', 'evening'];
        if (!in_array($time_slot, $valid_time_slots)) {
            echo json_encode([
                'success' => false,
                'message' => 'Invalid time slot'
            ]);
            exit();
        }
        
        // Handle file upload for driver's license
        $license_file = null;
        if (isset($_FILES['driverLicense']) && $_FILES['driverLicense']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = 'uploads/licenses/';
            
            // Create directory if it doesn't exist
            if (!file_exists($upload_dir)) {
                if (!mkdir($upload_dir, 0755, true)) {
                    echo json_encode([
                        'success' => false,
                        'message' => 'Failed to create upload directory'
                    ]);
                    exit();
                }
            }
            
            // Validate file type and size
            $allowed_types = ['image/jpeg', 'image/png', 'application/pdf'];
            $max_size = 5 * 1024 * 1024; // 5MB
            
            if (!in_array($_FILES['driverLicense']['type'], $allowed_types)) {
                echo json_encode([
                    'success' => false,
                    'message' => 'Invalid file type. Only JPG, PNG, and PDF files are allowed.'
                ]);
                exit();
            }
            
            if ($_FILES['driverLicense']['size'] > $max_size) {
                echo json_encode([
                    'success' => false,
                    'message' => 'File size too large. Maximum size is 5MB.'
                ]);
                exit();
            }
            
            $file_extension = pathinfo($_FILES['driverLicense']['name'], PATHINFO_EXTENSION);
            $license_file = $upload_dir . uniqid('license_') . '.' . $file_extension;
            
            if (!move_uploaded_file($_FILES['driverLicense']['tmp_name'], $license_file)) {
                echo json_encode([
                    'success' => false,
                    'message' => 'Failed to upload driver license file'
                ]);
                exit();
            }
        } else {
            // Driver's license is required
            echo json_encode([
                'success' => false,
                'message' => 'Driver license upload is required'
            ]);
            exit();
        }
        
        // Start transaction
        $conn->begin_transaction();
        
        try {
            // Insert booking into database
            $booking_stmt = $conn->prepare("
                INSERT INTO test_drive_bookings 
                (user_id, first_name, last_name, email, phone, car_model, car_color, location, preferred_date, time_slot, license_file, newsletter_subscription, status, created_at) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW())
            ");
            
            $booking_stmt->bind_param("issssssssssi", 
                $user_id, $first_name, $last_name, $email, $phone, 
                $car_model, $car_color, $location, $preferred_date, 
                $time_slot, $license_file, $newsletter
            );
            
            if (!$booking_stmt->execute()) {
                throw new Exception('Failed to create booking: ' . $booking_stmt->error);
            }
            
            $booking_id = $conn->insert_id;
            $booking_stmt->close();
            
            // Also insert into calendar_events table for calendar integration
            $event_title = "Test Drive - $car_model";
            $event_description = "Test drive appointment for $first_name $last_name\nCar: $car_model\nLocation: $location\nContact: $phone";
            
            // Convert time slot to specific time
            $event_time = '';
            switch($time_slot) {
                case 'morning':
                    $event_time = '09:00:00';
                    break;
                case 'afternoon':
                    $event_time = '14:00:00';
                    break;
                case 'evening':
                    $event_time = '17:00:00';
                    break;
                default:
                    $event_time = '10:00:00';
            }
            
            // Create proper datetime for calendar event
            $event_datetime = $preferred_date . ' ' . $event_time;
            $end_datetime = date('Y-m-d H:i:s', strtotime($event_datetime . ' +2 hours'));
            
            // Check which columns exist in calendar_events table and build query accordingly
            $has_start_time = columnExists($conn, 'calendar_events', 'start_time');
            $has_end_time = columnExists($conn, 'calendar_events', 'end_time');
            $has_event_date = columnExists($conn, 'calendar_events', 'event_date');
            $has_event_time = columnExists($conn, 'calendar_events', 'event_time');
            $has_related_id = columnExists($conn, 'calendar_events', 'related_id');
            $has_notes = columnExists($conn, 'calendar_events', 'notes');
            $has_description = columnExists($conn, 'calendar_events', 'description');
            
            // Build the calendar insert query based on available columns
            $calendar_columns = ['user_id', 'title', 'event_type'];
            $calendar_values = ['?', '?', '?'];
            $calendar_params = [$user_id, $event_title, 'test_drive'];
            $calendar_types = 'iss';
            
            if ($has_start_time) {
                $calendar_columns[] = 'start_time';
                $calendar_values[] = '?';
                $calendar_params[] = $event_datetime;
                $calendar_types .= 's';
            }
            
            if ($has_end_time) {
                $calendar_columns[] = 'end_time';
                $calendar_values[] = '?';
                $calendar_params[] = $end_datetime;
                $calendar_types .= 's';
            }
            
            if ($has_event_date && !$has_start_time) {
                $calendar_columns[] = 'event_date';
                $calendar_values[] = '?';
                $calendar_params[] = $preferred_date;
                $calendar_types .= 's';
            }
            
            if ($has_event_time && !$has_start_time) {
                $calendar_columns[] = 'event_time';
                $calendar_values[] = '?';
                $calendar_params[] = $event_time;
                $calendar_types .= 's';
            }
            
            if ($has_related_id) {
                $calendar_columns[] = 'related_id';
                $calendar_values[] = '?';
                $calendar_params[] = $booking_id;
                $calendar_types .= 'i';
            }
            
            if ($has_notes) {
                $calendar_columns[] = 'notes';
                $calendar_values[] = '?';
                $calendar_params[] = $event_description;
                $calendar_types .= 's';
            } elseif ($has_description) {
                $calendar_columns[] = 'description';
                $calendar_values[] = '?';
                $calendar_params[] = $event_description;
                $calendar_types .= 's';
            }
            
            $calendar_columns[] = 'created_at';
            $calendar_values[] = 'NOW()';
            
            $calendar_sql = "INSERT INTO calendar_events (" . implode(', ', $calendar_columns) . ") VALUES (" . implode(', ', $calendar_values) . ")";
            
            $calendar_stmt = $conn->prepare($calendar_sql);
            
            if (!empty($calendar_params)) {
                $calendar_stmt->bind_param($calendar_types, ...$calendar_params);
            }
            
            if (!$calendar_stmt->execute()) {
                throw new Exception('Failed to create calendar event: ' . $calendar_stmt->error);
            }
            
            $calendar_stmt->close();
            
            // Commit transaction
            $conn->commit();
            
            // Return success response
            echo json_encode([
                'success' => true,
                'message' => 'Test drive booking confirmed!',
                'booking_id' => $booking_id
            ]);
            
        } catch (Exception $e) {
            // Rollback transaction
            $conn->rollback();
            
            // Delete uploaded file if it exists
            if ($license_file && file_exists($license_file)) {
                unlink($license_file);
            }
            
            throw $e;
        }
        
    } catch (Exception $e) {
        error_log('Test drive booking error: ' . $e->getMessage());
        echo json_encode([
            'success' => false,
            'message' => 'An error occurred while processing your booking. Please try again.'
        ]);
    }
    
    exit();
}

// Get available vehicles for selection - limit to 6 initially, prioritize in-stock cars
$vehicles_query = "SELECT id, make, model, year, price, image_path, status FROM vehicles 
                   WHERE status != 'Sold' 
                   ORDER BY CASE WHEN status = 'In Stock' THEN 1 ELSE 2 END, id DESC 
                   LIMIT 9";
$vehicles_result = $conn->query($vehicles_query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php
    $page_title = 'Book a Test Drive';
    $page_css = 'book-test-drive';
    include 'includes/head.php';
    ?>
</head>
<body>
    <?php include 'includes/loading-screen.php'; ?>
    <?php $active_page = ''; include 'includes/header.php'; ?>
    <?php
    $banner_title = 'Book a Test Drive';
    $banner_text = 'Pick a car, choose a time and we will have it ready for you.';
    include 'includes/page-banner.php';
    ?>

    <main class="site-main page-book">
    <!-- Loading Overlay -->
    <div class="loading-overlay" id="loadingOverlay">
        <div class="loading-spinner"></div>
    </div>

    <div class="container">
        <!-- Error/Success Messages -->
        <div class="error-message" id="errorMessage">
            <i class="fas fa-exclamation-triangle"></i>
            <span id="errorText"></span>
        </div>
        
        <div class="success-message-inline" id="successMessageInline">
            <i class="fas fa-check-circle"></i>
            <span id="successText"></span>
        </div>
        
        <div class="booking-steps">
            <span id="step1" class="active">
                <i class="fas fa-car-side"></i>
                Car Selection
            </span>
            <span>›</span>
            <span id="step2">
                <i class="fas fa-calendar-alt"></i>
                Test Drive
            </span>
            <span>›</span>
            <span id="step3">
                <i class="fas fa-check-circle"></i>
                Confirmation
            </span>
        </div>

        <!-- Page 1: Car Selection -->
        <div id="page1" class="page active">
            <h2 class="section-title">
                <i class="fas fa-car-side"></i>
                Select Your Dream Car
            </h2>

            <!-- Search Section -->
            <div class="search-section">
                <h3 style="margin-bottom: 20px; color: #333; font-weight: 600;">
                    <i class="fas fa-search"></i>
                    Search for Your Perfect Car
                </h3>
                <div class="search-container">
                    <div class="search-input-group">
                        <input type="text" 
                               class="search-input" 
                               id="carSearchInput" 
                               placeholder="Search by make, model, or year (e.g., BMW, Mercedes, 2023)..."
                               autocomplete="off">
                        <button class="search-btn" id="searchBtn">
                            <i class="fas fa-search"></i>
                        </button>
                    </div>
                    <button class="clear-search-btn" id="clearSearchBtn">
                        <i class="fas fa-times"></i>
                        Clear Search
                    </button>
                </div>

                <!-- Search Results -->
                <div class="search-results" id="searchResults">
                    <div class="search-results-header">
                        <div class="search-results-count" id="searchResultsCount">
                            Found 0 cars
                        </div>
                        <button class="close-search-btn" id="closeSearchBtn">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                    <div class="car-cards" id="searchCarCards">
                        <!-- Search results will be populated here -->
                    </div>
                </div>
            </div>
            
            <?php if ($preselected_car): ?>
                <div class="selected-car-display">
                    <div class="selected-car-image" style="background-image: url('<?= $preselected_car['image_path'] ?: 'img/car placeholder.webp' ?>')"></div>
                    <div class="selected-car-details">
                        <h3>
                            <i class="fas fa-star"></i>
                            Pre-selected: <?= htmlspecialchars($preselected_car['make'] . ' ' . $preselected_car['model']) ?>
                        </h3>
                        <p><strong><i class="fas fa-calendar"></i> Year:</strong> <?= $preselected_car['year'] ?></p>
                        <p><strong><i class="fas fa-dollar-sign"></i> Price:</strong> $<?= number_format($preselected_car['price']) ?></p>
                        <?php 
                        $isPreselectedRented = ($preselected_car['status'] == 'Reserved' || $preselected_car['status'] == 'Rented');
                        if ($isPreselectedRented): ?>
                            <p style="color: #dc3545; font-weight: 600;">
                                <i class="fas fa-exclamation-triangle"></i>
                                This car is currently not in stock
                            </p>
                        <?php else: ?>
                            <p style="color: #28a745; font-weight: 600;">
                                <i class="fas fa-check-circle"></i>
                                This car is available for test drive
                            </p>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
            
            <div class="car-cards" id="carCards">
                <?php if ($vehicles_result->num_rows > 0): ?>
                    <?php while($vehicle = $vehicles_result->fetch_assoc()): ?>
                        <?php
                        // Check if car is not in stock
                        $isRented = ($vehicle['status'] == 'Reserved' || $vehicle['status'] == 'Rented');
                        $notInStock = $isRented;
                        
                        // Handle image path properly
                        $image_path = $vehicle['image_path'];
                        if (empty($image_path) || !file_exists($image_path)) {
                            $image_path = 'img/car placeholder.webp';
                        }
                        ?>
                        <div class="car-card <?= ($preselected_car && $vehicle['id'] == $preselected_car['id']) ? 'preselected selected' : '' ?> <?= $notInStock ? 'not-in-stock' : '' ?>" 
                             data-model="<?= htmlspecialchars($vehicle['make'] . ' ' . $vehicle['model']) ?>" 
                             data-id="<?= $vehicle['id'] ?>"
                             data-year="<?= $vehicle['year'] ?>"
                             data-price="<?= $vehicle['price'] ?>"
                             data-status="<?= $vehicle['status'] ?>"
                             data-available="<?= $notInStock ? 'false' : 'true' ?>">
                            <div class="car-image" style="background-image: url('<?= $image_path ?>')">
                                <?php if ($notInStock): ?>
                                    <div class="not-in-stock-overlay">
                                        <div class="not-in-stock-label">
                                            <i class="fa fa-ban"></i>
                                            <span>NOT IN STOCK</span>
                                            <small>Currently Rented</small>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="car-info">
                                <div class="car-model"><?= htmlspecialchars($vehicle['make'] . ' ' . $vehicle['model']) ?></div>
                                <div class="car-description">Experience the <?= $vehicle['year'] ?> <?= htmlspecialchars($vehicle['make'] . ' ' . $vehicle['model']) ?> with premium features</div>
                                <div class="car-specs">
                                    <div class="car-spec">
                                        <i class="fas fa-calendar"></i>
                                        <?= $vehicle['year'] ?>
                                    </div>
                                    <div class="car-spec">
                                        <i class="fas fa-cog"></i>
                                        Automatic
                                    </div>
                                    <div class="car-spec">
                                        <i class="fas fa-star"></i>
                                        <?= $notInStock ? 'Unavailable' : 'Available' ?>
                                    </div>
                                </div>
                                <div class="car-price">$<?= number_format($vehicle['price']) ?></div>
                                <?php if ($notInStock): ?>
                                    <div style="text-align: center; margin-top: 15px; padding: 10px; background: #fff3cd; border-radius: 8px; color: #856404; font-weight: 600;">
                                        <i class="fas fa-info-circle"></i>
                                        This car is currently not available for test drives
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <!-- Fallback cars if no vehicles in database -->
                    <div class="car-card" data-model="QUOLYWHEELS Sedan" data-available="true">
                        <div class="car-image" style="background-image: url('img/car placeholder.webp')"></div>
                        <div class="car-info">
                            <div class="car-model">No Cars</div>
                            <div class="car-description">Available at the moment</div>
                            <div class="car-specs">
                                <div class="car-spec">
                                    <i class="fas fa-bolt"></i>
                                    N/A HP
                                </div>
                                <div class="car-spec">
                                    <i class="fas fa-gas-pump"></i>
                                    N/A MPG
                                </div>
                                <div class="car-spec">
                                    <i class="fas fa-cog"></i>
                                    N/A
                                </div>
                            </div>
                            <div class="car-price">N/A</div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <div class="button-container">
                <button class="continue-button" id="continueToTestDrive">
                    <i class="fas fa-arrow-right"></i>
                    Continue to Test Drive
                </button>
            </div>
        </div>

        <!-- Page 2: Test Drive Scheduling -->
        <div id="page2" class="page">
            <div class="selected-car" id="selectedCarSummary"></div>
            
            <form id="testDriveForm" enctype="multipart/form-data">
                <div class="form-container">
                    <h2 class="section-title">
                        <i class="fas fa-calendar-check"></i>
                        Test Drive Information
                    </h2>
                    <div class="form-row">
                        <div class="form-group">
                            <label>
                                <i class="fas fa-user"></i>
                                First Name
                            </label>
                            <input type="text" id="firstName" name="firstName" value="<?= htmlspecialchars(explode(' ', $user_data['full_name'] ?? '')[0] ?? '') ?>" required>
                        </div>
                        <div class="form-group">
                            <label>
                                <i class="fas fa-user"></i>
                                Last Name
                            </label>
                            <input type="text" id="lastName" name="lastName" value="<?= htmlspecialchars(explode(' ', $user_data['full_name'] ?? '', 2)[1] ?? '') ?>" required>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>
                            <i class="fas fa-envelope"></i>
                            Email Address
                        </label>
                        <input type="email" id="email" name="email" value="<?= htmlspecialchars($user_data['email'] ?? '') ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label>
                            <i class="fas fa-phone"></i>
                            Phone Number
                        </label>
                        <input type="tel" id="phone" name="phone" value="<?= htmlspecialchars($user_data['phone'] ?? '') ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label>
                            <i class="fas fa-id-card"></i>
                            Upload Driver's License
                        </label>
                        <div class="file-upload" id="fileUpload">
                            <div class="file-upload-icon">
                                <i class="fas fa-cloud-upload-alt"></i>
                            </div>
                            <div class="file-upload-text">Drag and drop files here or click to browse</div>
                            <div class="file-upload-subtext">Supported formats: PDF, JPG, PNG (Max 5MB)</div>
                            <input type="file" class="file-upload-input" id="fileInput" name="driverLicense" accept=".pdf,.jpg,.jpeg,.png" required>
                        </div>
                        <div class="file-list" id="fileList"></div>
                    </div>
                    
                    <div class="form-group">
                        <label>
                            <i class="fas fa-map-marker-alt"></i>
                            Dealership Location
                        </label>
                        <select id="location" name="location" required>
                            <option value="">Select a location</option>
                            <option value="north">QUOLYWHEELS Test Drive</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>
                            <i class="fas fa-calendar-alt"></i>
                            Preferred Test Drive Date
                        </label>
                        <input type="date" id="dateInput" name="preferredDate" min="<?= date('Y-m-d', strtotime('+1 day')) ?>" required>
                    </div>

                    <div class="form-group">
                        <label>
                            <i class="fas fa-clock"></i>
                            Preferred Time Slot
                        </label>
                        <select id="timeSlot" name="timeSlot" required>
                            <option value="">Select a time slot</option>
                            <option value="morning">
                                <i class="fas fa-sun"></i>
                                Morning (9:00 AM - 12:00 PM)
                            </option>
                            <option value="afternoon">
                                <i class="fas fa-sun"></i>
                                Afternoon (12:00 PM - 5:00 PM)
                            </option>
                            <option value="evening">
                                <i class="fas fa-moon"></i>
                                Evening (5:00 PM - 8:00 PM)
                            </option>
                        </select>
                    </div>

                    <div class="checkbox-group">
                        <input type="checkbox" id="newsletter" name="newsletter" checked>
                        <label for="newsletter">
                            <i class="fas fa-envelope-open"></i>
                            Subscribe to our newsletter for special offers
                        </label>
                    </div>

                    <!-- Hidden fields for car selection -->
                    <input type="hidden" id="carModel" name="carModel">
                    <input type="hidden" id="carColor" name="carColor" value="Standard">
                    <input type="hidden" id="carId" name="carId">
                </div>
                
                <div class="button-container">
                    <button type="button" class="back-button" id="backToCarSelection">
                        <i class="fas fa-arrow-left"></i>
                        Back
                    </button>
                    <button type="submit" class="confirm-button" id="confirmButton">
                        <i class="fas fa-calendar-check"></i>
                        Schedule Test Drive
                    </button>
                </div>
            </form>
        </div>

        <!-- Success Message Modal -->
<div class="success-message" id="successMessage">
    <div class="success-content">
        <button class="modal-close" id="modalClose" aria-label="Close">
            <i class="fas fa-times"></i>
        </button>
        <div class="success-icon">
            <i class="fas fa-check"></i>
        </div>
        <div class="success-title">Test Drive Scheduled!</div>
        <div class="success-text" id="successText">
            Your appointment has been successfully scheduled and added to your calendar. We'll send a confirmation email to <strong id="confirmationEmail"></strong> with all the details.
            <br><br>
            Our team will contact you shortly to confirm your test drive.
            <br><br>
            You can view your booking in <strong>My Bookings</strong> section.
        </div>
        <div style="display: flex; gap: 15px; justify-content: center; margin-top: 30px; flex-wrap: wrap;">
            <button class="success-button" id="viewBookings">
                <i class="fas fa-calendar-alt"></i>
                View My Bookings
            </button>
            <button class="success-button" id="backToHome">
                <i class="fas fa-home"></i>
                Back to Home
            </button>
        </div>
    </div>
</div>
    </div>
    </main>

    <?php include 'includes/footer.php'; ?>

    <?php include 'includes/scripts.php'; ?>
    <script src="js/loading.js"></script>
    <script src="js/components/loading-fallback.js"></script>
    <script src="js/pages/book-test-drive.js"></script>
</body>
</html>
