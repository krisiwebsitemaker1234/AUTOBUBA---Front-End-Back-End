<?php
include_once 'config.php';

require_once 'includes/site-user.php';
[$user_data] = getSiteUser($conn);

// Handle callback request form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'callback_request') {
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $message = trim($_POST['message'] ?? '');
    
    if (!empty($name) && !empty($phone)) {
        // Insert into callback_requests table (matching your DB schema)
        $email = $user_data ? $user_data['email'] : '';
        $service = 'General Inquiry'; // Default service
        
        $stmt = $conn->prepare("INSERT INTO callback_requests (name, email, phone, service, message, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
        $stmt->bind_param("sssss", $name, $email, $phone, $service, $message);
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Callback request submitted successfully!']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to submit request. Please try again.']);
        }
        exit;
    } else {
        echo json_encode(['success' => false, 'message' => 'Please fill in all required fields.']);
        exit;
    }
}

// Get testimonials (matching your DB schema)
$testimonials_query = "SELECT * FROM testimonials WHERE is_active = 1 ORDER BY created_at DESC LIMIT 6";
$testimonials_result = $conn->query($testimonials_query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php
    $page_title = 'About Us';
    $page_css = 'about';
    include 'includes/head.php';
    ?>
</head>

<body>
    <!-- Loading Screen -->
    <?php include 'includes/loading-screen.php'; ?>

    <!-- Header Section Begin -->
    <?php $active_page = 'about'; include 'includes/header.php'; ?>
    <!-- Header Section End -->

    <?php
    $banner_title = 'About QUOLYWHEELS';
    include 'includes/page-banner.php';
    ?>

    <!-- About Section -->
    <section class="about-section">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6">
                    <h2 class="mb-4" data-translate="our_story_title">Our Story</h2>
                    <p class="mb-4" data-translate="our_story_text">Founded recently in 2025, QUOLYWHEELS is leading to be one of the most trusted car dealers in the region. Our commitment to quality, transparency, and customer satisfaction has made us the preferred choice for thousands of satisfied customers.</p>
                    <p data-translate="our_mission_text">We believe that buying a car should be an exciting and stress-free experience. That's why we've built our business on the principles of honesty, integrity, and exceptional customer service.</p>
                </div>
                <div class="col-lg-6">
                    <img src="img/logo zoom.png" alt="QUOLYWHEELS Showroom" class="img-fluid">
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="about-section bg-light">
        <div class="container">
            <div class="row">
                <div class="col-lg-8 mx-auto text-center mb-5">
                    <h2 class="mb-4" data-translate="why_choose_title">Why Choose QUOLYWHEELS?</h2>
                    <p class="lead" data-translate="why_choose_subtitle">We offer more than just cars - we provide a complete automotive experience.</p>
                </div>
            </div>
            <div class="row">
                <div class="col-lg-4 mb-4">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fa-solid fa-shield-halved"></i>
                        </div>
                        <h4 class="mb-3" data-translate="quality_assurance">Quality Assurance</h4>
                        <p data-translate="quality_assurance_text">Every vehicle undergoes rigorous inspection to ensure the highest quality standards.</p>
                    </div>
                </div>
                <div class="col-lg-4 mb-4">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fa-solid fa-handshake"></i>
                        </div>
                        <h4 class="mb-3" data-translate="trusted_service">Trusted Service</h4>
                        <p data-translate="trusted_service_text">Over a decade of experience serving customers with honesty and transparency.</p>
                    </div>
                </div>
                <div class="col-lg-4 mb-4">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fa-solid fa-tools"></i>
                        </div>
                        <h4 class="mb-3" data-translate="after_sales">After-Sales Support</h4>
                        <p data-translate="after_sales_text">Comprehensive maintenance and support services for all our customers.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Stats Section -->
    <section class="stats-section">
        <div class="container">
            <div class="row">
                <div class="col-lg-3 col-md-6">
                    <div class="stat-card">
                        <div class="stat-number">5000+</div>
                        <h5 data-translate="happy_customers">Happy Customers</h5>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6">
                    <div class="stat-card">
                        <div class="stat-number">500+</div>
                        <h5 data-translate="cars_sold">Cars Sold Monthly</h5>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6">
                    <div class="stat-card">
                        <div class="stat-number">15+</div>
                        <h5 data-translate="years_experience">Years Experience</h5>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6">
                    <div class="stat-card">
                        <div class="stat-number">98%</div>
                        <h5 data-translate="satisfaction_rate">Satisfaction Rate</h5>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Testimonials Section -->
    <section class="about-section" id="testimonies">
        <div class="container">
            <div class="row">
                <div class="col-lg-8 mx-auto text-center mb-5">
                    <h2 class="mb-4" data-translate="customer_testimonials">What Our Customers Say</h2>
                    <p class="lead" data-translate="testimonials_subtitle">Don't just take our word for it - hear from our satisfied customers.</p>
                </div>
            </div>
            <div class="row">
                <?php if ($testimonials_result && $testimonials_result->num_rows > 0): ?>
                    <?php while ($testimonial = $testimonials_result->fetch_assoc()): ?>
                        <div class="col-lg-4 mb-4">
                            <div class="testimonial-card">
                                <div class="testimonial-rating">
                                    <?php for ($i = 0; $i < $testimonial['rating']; $i++): ?>
                                        <i class="fa-solid fa-star"></i>
                                    <?php endfor; ?>
                                </div>
                                <p class="mb-3">"<?= htmlspecialchars($testimonial['message']) ?>"</p>
                                <div class="d-flex align-items-center">
                                    <div class="user-avatar me-3" style="width: 40px; height: 40px; background: linear-gradient(135deg, #dc3545 0%, #c82333 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-weight: bold;">
                                        <?= strtoupper(substr($testimonial['name'], 0, 1)) ?>
                                    </div>
                                    <div>
                                        <h6 class="mb-0"><?= htmlspecialchars($testimonial['name']) ?></h6>
                                        <?php if ($testimonial['position'] && $testimonial['company']): ?>
                                            <small class="text-muted"><?= htmlspecialchars($testimonial['position']) ?> at <?= htmlspecialchars($testimonial['company']) ?></small>
                                        <?php else: ?>
                                            <small class="text-muted"><?= date('M Y', strtotime($testimonial['created_at'])) ?></small>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Callback Request Section -->
    <section class="callback-section" id="callback">
        <div class="container">
            <div class="row">
                <div class="col-lg-6">
                    <h2 class="mb-4" style="color:white;" data-translate="callback_title">Request a Callback</h2>
                    <p class="mb-4" style="color:white;" data-translate="callback_subtitle">Have questions? Our team is here to help. Request a callback and we'll get in touch with you shortly.</p>
                    <ul class="list-unstyled">
                        <li class="mb-2"><i class="fa-solid fa-check me-2"></i> <span data-translate="callback_benefit_1">Expert advice on car selection</span></li>
                        <li class="mb-2"><i class="fa-solid fa-check me-2"></i> <span data-translate="callback_benefit_2">Financing options discussion</span></li>
                        <li class="mb-2"><i class="fa-solid fa-check me-2"></i> <span data-translate="callback_benefit_3">Trade-in evaluation</span></li>
                        <li class="mb-2"><i class="fa-solid fa-check me-2"></i> <span data-translate="callback_benefit_4">Personalized recommendations</span></li>
                    </ul>
                </div>
                <div class="col-lg-6">
                    <div class="callback-form">
                        <form id="callbackForm">
                            <div class="mb-3">
                                <label for="name" class="form-label" data-translate="name_label">Full Name *</label>
                                <input type="text" class="form-control" id="name" name="name" required>
                            </div>
                            <div class="mb-3">
                                <label for="phone" class="form-label" data-translate="phone_label">Phone Number *</label>
                                <input type="tel" class="form-control" id="phone" name="phone" required>
                            </div>
                            <div class="mb-3">
                                <label for="message" class="form-label" data-translate="message_label">Message (Optional)</label>
                                <textarea class="form-control" id="message" name="message" rows="4" placeholder="Tell us how we can help you..."></textarea>
                            </div>
                            <button type="submit" class="btn btn-danger w-100" data-translate="request_callback">Request Callback</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer Section Begin -->
<?php include 'includes/footer.php'; ?>
<!-- Footer Section End -->

    <?php $page_translations = 'js/pages/about/translations.js'; include 'includes/scripts.php'; ?>
    <script src="js/main.js"></script>
    <script src="js/loading.js"></script>

    <!-- Callback Form Script -->
    <script src="js/pages/about/callback-form.js"></script>

    <!-- Loading screen functionality -->
    <script src="js/components/loading-fallback.js"></script>
</body>
</html>
