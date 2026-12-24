<?php
include_once 'config.php';

// Blog posts data
$blog_posts = [
    [
        'id' => 1,
        'title' => 'Top 10 Electric Vehicles to Watch in 2025',
        'slug' => 'top-10-electric-vehicles-2025',
        'author' => 'Sarah Johnson',
        'date' => 'Jan 15, 2025',
        'comments' => 12,
        'image' => 'https://images.unsplash.com/photo-1560958089-b8a1929cea89?q=80&w=2071&auto=format&fit=crop&ixlib=rb-4.1.0&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D',
        'excerpt' => 'Discover the most anticipated electric vehicles launching this year, from luxury sedans to affordable SUVs that will revolutionize the automotive industry.',
        'category' => 'Electric Vehicles'
    ],
    [
        'id' => 2,
        'title' => 'Essential Car Maintenance Tips for Winter',
        'slug' => 'car-maintenance-tips-winter',
        'author' => 'Mike Rodriguez',
        'date' => 'Jan 12, 2025',
        'comments' => 8,
        'image' => 'https://images.pexels.com/photos/14472323/pexels-photo-14472323.jpeg?auto=compress&cs=tinysrgb&w=1260&h=750&dpr=2',
        'excerpt' => 'Keep your vehicle running smoothly during cold months with these expert maintenance tips and winter driving safety guidelines.',
        'category' => 'Maintenance'
    ],
    [
        'id' => 3,
        'title' => 'Hybrid vs Electric: Which is Right for You?',
        'slug' => 'hybrid-vs-electric-comparison',
        'author' => 'Emma Chen',
        'date' => 'Jan 10, 2025',
        'comments' => 15,
        'image' => 'https://images.pexels.com/photos/12353734/pexels-photo-12353734.jpeg?auto=compress&cs=tinysrgb&w=1260&h=750&dpr=2',
        'excerpt' => 'Compare the benefits and drawbacks of hybrid and electric vehicles to make an informed decision for your next car purchase.',
        'category' => 'Buying Guide'
    ],
    [
        'id' => 4,
        'title' => 'The Future of Autonomous Driving Technology',
        'slug' => 'future-autonomous-driving',
        'author' => 'David Park',
        'date' => 'Jan 8, 2025',
        'comments' => 22,
        'image' => 'https://images.pexels.com/photos/17791131/pexels-photo-17791131/free-photo-of-steering-wheel-in-a-car.jpeg?auto=compress&cs=tinysrgb&w=1260&h=750&dpr=2',
        'excerpt' => 'Explore the latest developments in self-driving technology and what it means for the future of transportation.',
        'category' => 'Technology'
    ],
    [
        'id' => 5,
        'title' => 'Best Family SUVs Under $50,000',
        'slug' => 'best-family-suvs-under-50k',
        'author' => 'Lisa Thompson',
        'date' => 'Jan 5, 2025',
        'comments' => 18,
        'image' => 'https://images.pexels.com/photos/9598104/pexels-photo-9598104.jpeg?auto=compress&cs=tinysrgb&w=1260&h=750&dpr=2',
        'excerpt' => 'Find the perfect family SUV that combines safety, comfort, and value without breaking the bank.',
        'category' => 'Reviews'
    ],
    [
        'id' => 6,
        'title' => 'How to Increase Your Car\'s Resale Value',
        'slug' => 'increase-car-resale-value',
        'author' => 'Robert Wilson',
        'date' => 'Jan 3, 2025',
        'comments' => 9,
        'image' => 'https://images.pexels.com/photos/5800943/pexels-photo-5800943.jpeg?auto=compress&cs=tinysrgb&w=1260&h=750&dpr=2',
        'excerpt' => 'Learn proven strategies to maintain and enhance your vehicle\'s value for when it\'s time to sell or trade in.',
        'category' => 'Tips'
    ]
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php
    $page_title = 'Blog';
    $page_css = 'blog';
    include 'includes/head.php';
    ?>
</head>

<body>
    <?php include 'includes/loading-screen.php'; ?>
    <?php $active_page = 'blog'; include 'includes/header.php'; ?>
    <?php
    $banner_title = 'Blog';
    include 'includes/page-banner.php';
    ?>

    <!-- Blog Section -->
    <section class="blog spad">
        <div class="container">
            <div class="row">
                <div class="col-lg-9">
                    <div class="row">
                        <?php foreach($blog_posts as $post): ?>
                        <div class="col-lg-6 col-md-6 col-sm-12">
                            <div class="blog__item">
                                <div class="blog__item__pic">
                                    <img src="<?= $post['image'] ?>" alt="<?= htmlspecialchars($post['title']) ?>">
                                    <ul>
                                        <li><i class="fa fa-calendar"></i> <?= $post['date'] ?></li>
                                    </ul>
                                </div>
                                <div class="blog__item__text">
                                    <h5><a href="blog-post.php?slug=<?= $post['slug'] ?>"><?= htmlspecialchars($post['title']) ?></a></h5>
                                    <p><?= htmlspecialchars($post['excerpt']) ?></p>
                                    <div class="blog__item__meta">
                                        <span class="blog__category"><?= $post['category'] ?></span>
                                        <a href="blog-post.php?slug=<?= $post['slug'] ?>" class="blog__read-more">
                                            Read More <i class="fa fa-arrow-right"></i>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    
                </div>
                <div class="col-lg-3 col-md-6 col-sm-9">
                    <div class="blog__sidebar">
                        
                        <div class="blog__sidebar__feature">
                            <h4 data-translate="Featured Articles">Featured Articles</h4>
                            <div class="blog__sidebar__feature__item">
                                <h6><a href="blog-post.php?slug=top-10-electric-vehicles-2025">Top 10 Electric Vehicles to Watch in 2025</a></h6>
                                <ul>
                                    <li><i class="fa fa-calendar"></i> Jan 15, 2025</li>
                                </ul>
                            </div>
                            <div class="blog__sidebar__feature__item">
                                <h6><a href="blog-post.php?slug=car-maintenance-tips-winter">Essential Car Maintenance Tips for Winter</a></h6>
                                <ul>
                                    <li><i class="fa fa-calendar"></i> Jan 12, 2025</li>
                                </ul>
                            </div>
                            <div class="blog__sidebar__feature__item">
                                <h6><a href="blog-post.php?slug=hybrid-vs-electric-comparison">Hybrid vs Electric: Which is Right for You?</a></h6>
                                <ul>
                                    <li><i class="fa fa-calendar"></i> Jan 10, 2025</li>
                                </ul>
                            </div>
                        </div>
                        <div class="blog__sidebar__categories">
                            <h4 data-translate="Categories">Categories</h4>
                            <ul>
                                <li><a href="#" data-translate="Electric Vehicles">Electric Vehicles</a></li>
                                <li><a href="#" data-translate="Maintenance">Maintenance</a></li>
                                <li><a href="#" data-translate="Buying Guide">Buying Guide</a></li>
                                <li><a href="#" data-translate="Technology">Technology</a></li>
                                <li><a href="#" data-translate="Reviews">Reviews</a></li>
                                <li><a href="#" data-translate="Tips">Tips</a></li>
                            </ul>
                        </div>
                        <div class="blog__sidebar__tag">
                            <h4 data-translate="Popular Tags">Popular Tags</h4>
                            <a href="#" data-translate="Electric Cars">Electric Cars</a>
                            <a href="#" data-translate="BMW">BMW</a>
                            <a href="#" data-translate="Tesla">Tesla</a>
                            <a href="#" data-translate="Maintenance">Maintenance</a>
                            <a href="#" data-translate="SUV">SUV</a>
                            <a href="#" data-translate="Hybrid">Hybrid</a>
                            <a href="#" data-translate="Autonomous">Autonomous</a>
                            <a href="#" data-translate="Safety">Safety</a>
                        </div>
                        
                    </div>
                </div>
            </div>
        </div>
    </section>

    <?php include 'includes/footer.php'; ?>

    <?php $page_translations = 'js/pages/blog/translations.js'; include 'includes/scripts.php'; ?>
    <script src="js/main.js"></script>
    <script src="js/loading.js"></script>
    <script src="js/components/loading-fallback.js"></script>
</body>
</html>
