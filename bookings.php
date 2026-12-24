<?php
include_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
    exit();
}

$user_id = $_SESSION['user_id'];

// Get user data
$user_stmt = $conn->prepare("SELECT full_name, email FROM users WHERE id = ?");
$user_stmt->bind_param("i", $user_id);
$user_stmt->execute();
$user_data = $user_stmt->get_result()->fetch_assoc();
$user_stmt->close();

// Get user's bookings
$bookings_query = "
    SELECT 
        id,
        first_name,
        last_name,
        email,
        phone,
        car_model,
        car_color,
        location,
        preferred_date,
        time_slot,
        status,
        created_at,
        updated_at
    FROM test_drive_bookings 
    WHERE user_id = ? 
    ORDER BY preferred_date DESC, created_at DESC
";

$bookings_stmt = $conn->prepare($bookings_query);
$bookings_stmt->bind_param("i", $user_id);
$bookings_stmt->execute();
$bookings_result = $bookings_stmt->get_result();
$bookings = $bookings_result->fetch_all(MYSQLI_ASSOC);
$bookings_stmt->close();

// Get booking statistics
$stats_query = "
    SELECT 
        COUNT(*) as total_bookings,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_bookings,
        SUM(CASE WHEN status = 'confirmed' THEN 1 ELSE 0 END) as confirmed_bookings,
        SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_bookings,
        SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled_bookings
    FROM test_drive_bookings 
    WHERE user_id = ?
";

$stats_stmt = $conn->prepare($stats_query);
$stats_stmt->bind_param("i", $user_id);
$stats_stmt->execute();
$stats = $stats_stmt->get_result()->fetch_assoc();
$stats_stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php
    $page_title = 'My Bookings';
    $page_css = 'bookings';
    include 'includes/head.php';
    ?>
</head>
<body>
    <?php $active_page = ''; include 'includes/header.php'; ?>
    <?php
    $banner_title = 'My Bookings';
    $banner_text = 'View your test drive appointments and booking history';
    include 'includes/page-banner.php';
    ?>

    <main class="site-main page-bookings">
    <!-- Loading Overlay -->
    <div class="loading-overlay" id="loadingOverlay">
        <div class="loading-spinner"></div>
    </div>

    <div class="container">
        <!-- Contact Banner -->
        <div class="contact-banner">
            <h3><i class="fas fa-phone-alt"></i> Need to Make Changes?</h3>
            <p>To cancel or reschedule your test drive appointment, please contact our customer service team</p>
            <div class="contact-info">
                <div class="contact-item">
                    <i class="fas fa-phone"></i>
                    <span> +355 69 311 3209</span>
                </div>
                <div class="contact-item">
                    <i class="fas fa-envelope"></i>
                    <span>support@quolywheels.com</span>
                </div>
                <div class="contact-item">
                    <i class="fas fa-clock"></i>
                    <span>Mon-Sat 9AM-7PM</span>
                </div>
            </div>
        </div>

        <!-- Messages -->
        <div class="message success" id="successMessage">
            <i class="fas fa-check-circle"></i>
            <span id="successText"></span>
        </div>

        <div class="message error" id="errorMessage">
            <i class="fas fa-exclamation-triangle"></i>
            <span id="errorText"></span>
        </div>

        <!-- Statistics -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon total">
                    <i class="fas fa-calendar-alt"></i>
                </div>
                <div class="stat-number"><?= $stats['total_bookings'] ?></div>
                <div class="stat-label">Total Bookings</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon pending">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="stat-number"><?= $stats['pending_bookings'] ?></div>
                <div class="stat-label">Pending</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon confirmed">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="stat-number"><?= $stats['confirmed_bookings'] ?></div>
                <div class="stat-label">Confirmed</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon completed">
                    <i class="fas fa-flag-checkered"></i>
                </div>
                <div class="stat-number"><?= $stats['completed_bookings'] ?></div>
                <div class="stat-label">Completed</div>
            </div>
        </div>

        <!-- Bookings Section -->
        <div class="bookings-section">
            <div class="section-header">
                <h2 class="section-title">
                    <i class="fas fa-list"></i>
                    Your Bookings
                </h2>
                <a href="book-test-drive.php" class="book-new-btn">
                    <i class="fas fa-plus"></i>
                    Book New Test Drive
                </a>
            </div>

            <div class="bookings-grid">
                <?php if (empty($bookings)): ?>
                    <div class="empty-state">
                        <div class="empty-icon">
                            <i class="fas fa-calendar-times"></i>
                        </div>
                        <div class="empty-title">No Bookings Yet</div>
                        <div class="empty-text">
                            You haven't made any test drive bookings yet.<br>
                            Start by booking your first test drive to experience our amazing vehicles!
                        </div>
                        <a href="book-test-drive.php" class="book-new-btn">
                            <i class="fas fa-car"></i>
                            Book Your First Test Drive
                        </a>
                    </div>
                <?php else: ?>
                    <?php foreach ($bookings as $booking): ?>
                        <div class="booking-card <?= $booking['status'] ?>" data-booking-id="<?= $booking['id'] ?>">
                            <div class="booking-header">
                                <div class="booking-car">
                                    <div class="car-model">
                                        <i class="fas fa-car"></i>
                                        <?= htmlspecialchars($booking['car_model']) ?>
                                    </div>
                                    <div class="car-color">
                                        <i class="fas fa-palette"></i>
                                        <?= htmlspecialchars($booking['car_color']) ?>
                                    </div>
                                </div>
                                <div class="booking-status status-<?= $booking['status'] ?>">
                                    <?= ucfirst($booking['status']) ?>
                                </div>
                            </div>

                            <div class="booking-details">
                                <div class="detail-item">
                                    <i class="fas fa-calendar detail-icon"></i>
                                    <span><?= date('M j, Y', strtotime($booking['preferred_date'])) ?></span>
                                </div>
                                <div class="detail-item">
                                    <i class="fas fa-clock detail-icon"></i>
                                    <span><?= ucfirst($booking['time_slot']) ?></span>
                                </div>
                                <div class="detail-item">
                                    <i class="fas fa-map-marker-alt detail-icon"></i>
                                    <span><?= ucfirst(str_replace('_', ' ', $booking['location'])) ?></span>
                                </div>
                                <div class="detail-item">
                                    <i class="fas fa-phone detail-icon"></i>
                                    <span><?= htmlspecialchars($booking['phone']) ?></span>
                                </div>
                                <div class="detail-item">
                                    <i class="fas fa-plus detail-icon"></i>
                                    <span>Booked on <?= date('M j, Y', strtotime($booking['created_at'])) ?></span>
                                </div>
                                <?php if ($booking['updated_at'] && $booking['updated_at'] !== $booking['created_at']): ?>
                                <div class="detail-item">
                                    <i class="fas fa-edit detail-icon"></i>
                                    <span>Updated <?= date('M j, Y', strtotime($booking['updated_at'])) ?></span>
                                </div>
                                <?php endif; ?>
                            </div>

                            <?php 
                            $booking_date = new DateTime($booking['preferred_date']);
                            $today = new DateTime();
                            if (($booking['status'] === 'pending' || $booking['status'] === 'confirmed') && $booking_date > $today): ?>
                                <div class="change-notice">
                                    <i class="fas fa-info-circle"></i>
                                    <div class="change-notice-text">
                                        To cancel or reschedule this appointment, please call us at  +355 69 311 3209
                                    </div>
                                </div>
                            <?php endif; ?>

                            <div class="booking-actions">
                                <button class="action-btn btn-view" data-booking-id="<?= $booking['id'] ?>" data-action="view">
                                    <i class="fas fa-eye"></i>
                                    View Details
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Booking Details Modal -->
    <div class="modal-overlay" id="detailsModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-info-circle"></i> Booking Details</h3>
                <button class="modal-close" data-modal="detailsModal">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body" id="detailsModalBody">
                <!-- Content will be loaded here -->
            </div>
        </div>
    </div>
    </main>

    <?php include 'includes/footer.php'; ?>

    <?php include 'includes/scripts.php'; ?>
    <script src="js/pages/bookings.js"></script>
</body>
</html>
