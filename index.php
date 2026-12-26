<?php
/**
 * Public Homepage & Portal Hub
 * College Canteen Ordering & Management System
 */

require_once __DIR__ . '/includes/auth_helper.php';
require_once __DIR__ . '/includes/db_connect.php';

// Fetch all categories
$stmtCategories = $pdo->query("SELECT * FROM categories ORDER BY id ASC");
$categoriesList = $stmtCategories->fetchAll();

// Fetch all menu items
$stmtItems = $pdo->query("SELECT m.*, c.name as category_name FROM menu_items m JOIN categories c ON m.category_id = c.id ORDER BY m.name ASC");
$menuItemsList = $stmtItems->fetchAll();

// Group menu items by category ID
$menuItemsByCategory = [];
foreach ($menuItemsList as $item) {
    $menuItemsByCategory[$item['category_id']][] = $item;
}

$categoryDescriptions = [
    1 => "Hot, delicious, and ready fast",
    2 => "Crispy, savory snacks for your quick breaks",
    3 => "Warm up with our fresh brews",
    4 => "Chilled drinks to keep you refreshed",
    5 => "Sweet treats to end your meals"
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <script>
        (function() {
            const savedTheme = localStorage.getItem('theme') || 'light';
            document.documentElement.setAttribute('data-theme', savedTheme);
        })();
    </script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>YummyGo - Your Favorite Snack Stop</title>
    <meta name="description" content="Skip the canteen queue. Order your favourite snacks and meals online with YummyGo – the smart college canteen ordering system.">
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Google Fonts: Poppins & Inter -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Core Custom Styles -->
    <link rel="stylesheet" href="assets/css/style.css?v=1.4">
    <link rel="stylesheet" href="assets/css/dark-mode.css?v=1.4">
</head>
<body>

    <!-- ====== HEADER / NAVIGATION (Phase 2) ====== -->
    <header class="yg-header sticky-top">
        <div class="container d-flex align-items-center justify-content-between">

            <!-- Left: Logo + Name + Tagline -->
            <a href="index.php" class="yg-brand text-decoration-none d-flex align-items-center gap-2 gap-sm-3">
                <img src="assets/images/logo.png" alt="YummyGo Logo" class="yg-logo">
                <div class="d-flex flex-column lh-1">
                    <span class="yg-brand-name">YummyGo</span>
                    <span class="yg-brand-tagline d-none d-sm-block">Your Favorite Snack Stop</span>
                </div>
            </a>

            <!-- Right: Theme toggle + CTA -->
            <div class="d-flex align-items-center gap-2 gap-sm-3">
                <!-- Cart icon (only visible for student/teacher if logged in) -->
                <?php if (isLoggedIn() && $_SESSION['user_role'] !== 'admin'): ?>
                    <?php
                    $cartCount = 0;
                    if (isset($_SESSION['cart'])) {
                        foreach ($_SESSION['cart'] as $qty) {
                            $cartCount += $qty;
                        }
                    }
                    ?>
                    <a href="<?php echo BASE_URL; ?><?php echo $_SESSION['user_role']; ?>/cart.php" class="position-relative p-2 text-secondary hover-primary me-1" aria-label="View shopping cart">
                        <i class="bi bi-cart3 text-secondary" style="font-size: 1.35rem;"></i>
                        <span id="cart-badge" class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger <?php echo $cartCount > 0 ? '' : 'd-none'; ?>">
                            <?php echo $cartCount; ?>
                        </span>
                    </a>
                <?php endif; ?>

                <?php
                $ctaUrl = 'login.php';
                $ctaLabel = 'Order Now';
                if (isLoggedIn()) {
                    if ($_SESSION['user_role'] === 'admin') { $ctaUrl = 'admin/dashboard.php'; $ctaLabel = 'Admin Panel'; }
                    elseif ($_SESSION['user_role'] === 'teacher') { $ctaUrl = 'teacher/browse.php'; $ctaLabel = 'Browse Menu'; }
                    else { $ctaUrl = 'student/browse.php'; $ctaLabel = 'Browse Menu'; }
                }
                ?>
                <a href="<?php echo $ctaUrl; ?>" class="btn-order-now-header d-flex align-items-center justify-content-center gap-2">
                    <i class="bi bi-bag-plus-fill"></i> <span class="d-none d-md-inline"><?php echo $ctaLabel; ?></span>
                </a>

                <!-- Theme Toggle Button -->
                <button id="theme-toggle" class="theme-toggle-btn" aria-label="Toggle Theme">
                    <i class="bi bi-moon-stars"></i>
                </button>
            </div>
        </div>
    </header>

    <!-- ====== HERO SECTION (Phase 3) ====== -->
    <section class="yg-hero">
        <div class="container yg-hero-inner">

            <!-- Left Column: Text Content -->
            <div class="yg-hero-text">
                <h1 class="yg-hero-heading" style="font-weight: 800; font-size: clamp(36px, 4.5vw, 56px); color: var(--text-primary);">
                    Pre-order Your<br>Campus Meals
                </h1>

                <p class="yg-hero-desc" style="color: var(--text-secondary); max-width: 500px; font-size: 16px; line-height: 1.6;">
                    Fresh, delicious snacks and hot beverages, ready when you are. Order now and pick up at your convenience!
                </p>

                <!-- CTA Buttons -->
                <div class="yg-hero-cta-group">
                    <a href="<?php echo $ctaUrl; ?>" class="yg-btn-primary" style="background: linear-gradient(135deg, var(--primary) 0%, var(--accent) 100%); font-weight: 600; border-radius: 8px;">
                        START ORDERING
                    </a>
                    <a href="<?php echo isLoggedIn() ? BASE_URL . $_SESSION['user_role'] . '/browse.php' : BASE_URL . 'login.php'; ?>" class="yg-btn-secondary" style="border: 1px solid var(--primary); color: var(--primary); font-weight: 600; border-radius: 8px; background: transparent;">
                        VIEW MENU
                    </a>
                </div>

                <!-- Statistics Section -->
                <div class="yg-trust-badges mt-4 d-flex justify-content-start gap-5">
                    <div class="yg-stat-item">
                        <div class="yg-stat-number" style="font-size: 32px; font-weight: 800; color: var(--primary); line-height: 1.1;">50+</div>
                        <div class="yg-stat-label" style="font-size: 13px; color: var(--text-secondary); text-transform: none; letter-spacing: normal; margin-top: 2px;">Menu Items</div>
                    </div>
                    <div class="yg-stat-item">
                        <div class="yg-stat-number" style="font-size: 32px; font-weight: 800; color: var(--primary); line-height: 1.1;">10 min</div>
                        <div class="yg-stat-label" style="font-size: 13px; color: var(--text-secondary); text-transform: none; letter-spacing: normal; margin-top: 2px;">Avg Prep Time</div>
                    </div>
                    <div class="yg-stat-item">
                        <div class="yg-stat-number" style="font-size: 32px; font-weight: 800; color: var(--primary); line-height: 1.1;">24/7</div>
                        <div class="yg-stat-label" style="font-size: 13px; color: var(--text-secondary); text-transform: none; letter-spacing: normal; margin-top: 2px;">Available</div>
                    </div>
                </div>
            </div>

            <!-- Right Column: Food Image -->
            <div class="yg-hero-image-col">
                <div class="yg-hero-image-wrapper">
                    <div class="yg-hero-image-ring"></div>
                    <img
                        src="assets/images/hero_food.png"
                        alt="Cheesy Maggi noodles in a bowl with a warm yellow/orange food background"
                        class="yg-hero-img"
                        loading="eager"
                        onerror="this.onerror=null;this.src='https://images.unsplash.com/photo-1612927601601-6638404737ce?auto=format&fit=crop&w=600&h=600&q=80';"
                    >
                    <!-- Floating Badge -->
                    <div class="yg-float-badge yg-float-badge-top">
                        <span>⭐ 4.9 Rating</span>
                    </div>
                    <div class="yg-float-badge yg-float-badge-bottom">
                        <i class="bi bi-bag-check-fill"></i> <span>500+ Orders Today</span>
                    </div>
                </div>
            </div>

        </div>
    </section>

    <!-- ====== MENU BROWSE SECTION (Phase 4) ====== -->
    <section id="menu-browse" class="yg-section">
        <div class="container">
            <div class="text-center mb-5">
                <span class="yg-category-badge mb-2">Our Menu</span>
                <h2 class="h1">Browse Canteen Offerings</h2>
                <p class="text-secondary">Search, filter, and pre-order your favorite campus meals instantly.</p>
            </div>

            <!-- Search and Filter Bar -->
            <div class="row justify-content-center mb-5">
                <div class="col-lg-8">
                    <!-- Search Input -->
                    <div class="position-relative mb-4">
                        <i class="bi bi-search position-absolute top-50 start-0 translate-middle-y ms-3 text-secondary" style="font-size: 1.2rem;"></i>
                        <input type="text" id="menu-search-input" class="yg-input ps-5" placeholder="Search your favorite food..." aria-label="Search food items">
                    </div>

                    <!-- Category Filter Buttons -->
                    <div class="d-flex flex-wrap justify-content-center gap-2" id="category-filter-buttons">
                        <button class="yg-btn yg-btn-outline active" data-filter="all">All</button>
                        <button class="yg-btn yg-btn-outline" data-filter="Maggi">Maggi</button>
                        <button class="yg-btn yg-btn-outline" data-filter="Snacks">Snacks</button>
                        <button class="yg-btn yg-btn-outline" data-filter="Beverages">Beverages</button>
                        <button class="yg-btn yg-btn-outline" data-filter="Desserts">Desserts</button>
                    </div>
                </div>
            </div>

            <!-- Categories and Products Grid -->
            <div class="yg-category-sections">
                <?php foreach ($categoriesList as $cat): ?>
                    <?php 
                    $catId = $cat['id'];
                    $catName = $cat['name'];
                    $items = $menuItemsByCategory[$catId] ?? [];
                    if (empty($items)) continue;
                    $desc = $categoryDescriptions[$catId] ?? '';
                    ?>
                    <div class="yg-category-section" data-category-name="<?php echo sanitize($catName); ?>" id="cat-section-<?php echo $catId; ?>">
                        <div class="yg-category-header mb-4">
                            <span class="yg-category-badge">
                                <?php echo sanitize($catName); ?>
                            </span>
                            <div class="ms-2">
                                <h3 class="yg-category-title mb-0"><?php echo sanitize($catName); ?></h3>
                                <p class="yg-category-desc text-secondary mb-0"><?php echo sanitize($desc); ?></p>
                            </div>
                        </div>

                        <!-- Product Grid -->
                        <div class="row g-4 product-grid">
                            <?php foreach ($items as $item): ?>
                                <?php 
                                $isBestseller = ($item['rating'] >= 4.8);
                                $isVeg = (int)$item['is_veg'] === 1;
                                $isSoldOut = (!(int)$item['is_available'] || (int)$item['remaining_quantity'] <= 0);
                                ?>
                                <div class="col-12 col-md-6 col-lg-4 product-card-col" data-product-name="<?php echo strtolower(sanitize($item['name'])); ?>">
                                    <div class="yg-card h-100 d-flex flex-column justify-content-between p-3 <?php echo $isSoldOut ? 'opacity-75' : ''; ?>">
                                        <div>
                                            <!-- Product Image System (Phase 6 placeholder/rendering) -->
                                            <div class="position-relative overflow-hidden rounded-4 mb-3" style="height: 200px;">
                                                <img 
                                                    src="<?php echo getProductImageUrl($item['image_path']); ?>" 
                                                    alt="<?php echo sanitize($item['name']); ?>"
                                                    class="w-100 h-100 object-fit-cover transition-smooth"
                                                    style="border-radius: 16px;"
                                                >
                                                <!-- Badges -->
                                                <div class="position-absolute top-0 start-0 m-2 d-flex flex-column gap-1" style="z-index: 3;">
                                                    <?php if ($isVeg): ?>
                                                        <span class="yg-badge yg-badge-veg"><i class="bi bi-dot" style="font-size: 1.5rem; line-height: 0.5;"></i> VEG</span>
                                                    <?php else: ?>
                                                        <span class="yg-badge yg-badge-nonveg"><i class="bi bi-dot" style="font-size: 1.5rem; line-height: 0.5;"></i> NON-VEG</span>
                                                    <?php endif; ?>
                                                </div>

                                                <?php if ($isBestseller && !$isSoldOut): ?>
                                                    <div class="position-absolute top-0 end-0 m-2" style="z-index: 3;">
                                                        <span class="yg-badge yg-badge-bestseller">⭐ BESTSELLER</span>
                                                    </div>
                                                <?php endif; ?>

                                                <?php if ($isSoldOut): ?>
                                                    <div class="position-absolute top-0 start-0 w-100 h-100 d-flex align-items-center justify-content-center" style="background: rgba(0,0,0,0.45); backdrop-filter: blur(4px); -webkit-backdrop-filter: blur(4px); z-index: 2;">
                                                        <span class="fw-bold text-white px-3 py-2 rounded-pill" style="background: var(--accent); font-size: 12px; letter-spacing: 0.08em;">SOLD OUT</span>
                                                    </div>
                                                <?php endif; ?>
                                            </div>

                                            <!-- Product Title & Meta -->
                                            <div class="d-flex align-items-start justify-content-between mb-2">
                                                <h4 class="fw-bold mb-0 text-truncate" style="font-size: 1.15rem; max-width: 75%;"><?php echo sanitize($item['name']); ?></h4>
                                                <span class="fw-bold text-primary" style="font-size: 1.25rem;">₹<?php echo number_format($item['price'], 2); ?></span>
                                            </div>

                                            <p class="text-secondary small mb-3 text-truncate-2" style="font-size: 0.9rem; min-height: 2.7rem;"><?php echo sanitize($item['description']); ?></p>
                                        </div>

                                        <!-- Card Footer: Time, Calories, and CTA -->
                                        <div>
                                            <div class="d-flex align-items-center justify-content-between mb-3 text-secondary small">
                                                <span><i class="bi bi-clock me-1"></i> <?php echo $item['prep_time']; ?> min</span>
                                                <span><i class="bi bi-fire me-1"></i> <?php echo $item['calories']; ?> kcal</span>
                                            </div>

                                            <?php if ($isSoldOut): ?>
                                                <button class="yg-btn yg-btn-outline w-100 justify-content-center" disabled style="cursor: not-allowed; opacity: 0.65;">
                                                    OUT OF STOCK
                                                </button>
                                            <?php else: ?>
                                                <?php 
                                                $orderUrl = isLoggedIn() ? BASE_URL . $_SESSION['user_role'] . '/browse.php' : 'login.php';
                                                ?>
                                                <a href="<?php echo $orderUrl; ?>" class="yg-btn yg-btn-primary w-100 justify-content-center">
                                                    ORDER NOW
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="py-5 bg-secondary-subtle">
        <div class="container py-4">
            <div class="row text-center mb-5">
                <div class="col-12">
                    <h2 class="text-primary">How the System Works</h2>
                    <p class="text-secondary">Simple, fast, and secure digital coordination</p>
                </div>
            </div>
            
            <div class="row g-4">
                <!-- Step 1 -->
                <div class="col-md-4">
                    <div class="card-glass p-4 h-100">
                        <div class="feature-icon bg-primary-light text-primary">
                            <i class="bi bi-phone"></i>
                        </div>
                        <h4 class="fw-bold mb-2">1. Browse & Order</h4>
                        <p class="text-secondary mb-0">Browse our real-time updated menu, filter by dietary tags, customize quantity, and pay via cash, card, or wallet.</p>
                    </div>
                </div>
                <!-- Step 2 -->
                <div class="col-md-4">
                    <div class="card-glass p-4 h-100">
                        <div class="feature-icon bg-success-light text-success" style="background-color: var(--success-light); color: var(--success);">
                            <i class="bi bi-clock-history"></i>
                        </div>
                        <h4 class="fw-bold mb-2">2. Select Pickup Slot</h4>
                        <p class="text-secondary mb-0">Select a convenient 15-minute slot. Default is set to current time + 30 minutes. Order limits ensure slot capacity is respected.</p>
                    </div>
                </div>
                <!-- Step 3 -->
                <div class="col-md-4">
                    <div class="card-glass p-4 h-100">
                        <div class="feature-icon bg-warning-light text-warning" style="background-color: var(--warning-light); color: var(--warning);">
                            <i class="bi bi-qr-code"></i>
                        </div>
                        <h4 class="fw-bold mb-2">3. Present Token & Collect</h4>
                        <p class="text-secondary mb-0">Receive a digital token along with a unique verification QR code. Bring it to the counter to collect your prepared meal.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Info Sections for Roles -->
    <section class="py-5">
        <div class="container py-3">
            <div class="row align-items-center g-5">
                <div class="col-lg-6">
                    <h3 class="fw-bold mb-3 text-primary">Designed for College Efficiency</h3>
                    <p class="text-secondary">Our system supports two client portals tailored to college schedules:</p>
                    <ul class="list-unstyled">
                        <li class="mb-3 d-flex align-items-start gap-2">
                            <i class="bi bi-check-circle-fill text-success" style="font-size: 1.25rem;"></i>
                            <div>
                                <strong>Teacher Priority:</strong> Auto-elevated priority placement in the kitchen queue ensures teachers can grab food and return to class on time.
                            </div>
                        </li>
                        <li class="mb-3 d-flex align-items-start gap-2">
                            <i class="bi bi-check-circle-fill text-success" style="font-size: 1.25rem;"></i>
                            <div>
                                <strong>Student Pre-Scheduling:</strong> Prevents peak rush periods by offering predefined intervals, keeping the kitchen load fully optimized.
                            </div>
                        </li>
                        <li class="mb-3 d-flex align-items-start gap-2">
                            <i class="bi bi-check-circle-fill text-success" style="font-size: 1.25rem;"></i>
                            <div>
                                <strong>Live Order Status Tracking:</strong> Automatic AJAX status updates let students know exactly when their meal shifts from placed to preparing and ready.
                            </div>
                        </li>
                    </ul>
                </div>
                <div class="col-lg-6">
                    <div class="card-glass p-4 text-center">
                        <div class="p-3">
                            <i class="bi bi-tv text-primary" style="font-size: 5rem;"></i>
                            <h4 class="mt-3 fw-bold">Live Counter Monitor</h4>
                            <p class="text-secondary small">Canteens can load our standalone TV display mode at the counter to show orders currently being served and orders coming up next.</p>
                            <a href="display.php" class="btn btn-outline-primary btn-sm">Open TV Screen Monitor</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer py-4 border-top mt-auto bg-body-tertiary">
        <div class="container text-center">
            <p class="text-secondary mb-0">&copy; <?php echo date('Y'); ?> College Canteen Ordering System. All rights reserved.</p>
            <p class="text-muted small mt-1">Built with Core PHP, Bootstrap 5, AJAX, and MySQL.</p>
        </div>
    </footer>

    <!-- Bootstrap 5 Bundle JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Core Helper JS -->
    <script src="assets/js/app.js?v=1.4"></script>

    <!-- Menu Live Search & Tab Filtering (Phase 4) -->
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const searchInput = document.getElementById('menu-search-input');
        const filterButtons = document.querySelectorAll('#category-filter-buttons button');
        const categorySections = document.querySelectorAll('.yg-category-section');

        function filterMenu() {
            const query = searchInput.value ? searchInput.value.toLowerCase().trim() : '';
            const activeBtn = document.querySelector('#category-filter-buttons button.active');
            const filterVal = activeBtn ? activeBtn.getAttribute('data-filter') : 'all';

            categorySections.forEach(section => {
                const categoryName = section.getAttribute('data-category-name');
                const cards = section.querySelectorAll('.product-card-col');
                let visibleCardsCount = 0;

                // Determine if category matches the active tab filter
                let categoryMatchesFilter = false;
                if (filterVal === 'all') {
                    categoryMatchesFilter = true;
                } else if (filterVal === 'Maggi' && categoryName === 'Maggi Specials') {
                    categoryMatchesFilter = true;
                } else if (filterVal === 'Snacks' && categoryName === 'Crunchy Bites') {
                    categoryMatchesFilter = true;
                } else if (filterVal === 'Beverages' && (categoryName === 'Hot Beverages' || categoryName === 'Cold Drinks')) {
                    categoryMatchesFilter = true;
                } else if (filterVal === 'Desserts' && categoryName === 'Desserts') {
                    categoryMatchesFilter = true;
                }

                cards.forEach(card => {
                    const productName = card.getAttribute('data-product-name');
                    const matchesQuery = productName.includes(query);

                    if (categoryMatchesFilter && matchesQuery) {
                        card.style.display = 'block';
                        visibleCardsCount++;
                    } else {
                        card.style.display = 'none';
                    }
                });

                // Show or hide the category wrapper depending on if it contains matching items
                if (visibleCardsCount > 0) {
                    section.style.display = 'block';
                } else {
                    section.style.display = 'none';
                }
            });
        }

        // Add Input Listener
        if (searchInput) {
            searchInput.addEventListener('input', filterMenu);
        }

        // Add Click Listeners to Filter Tabs
        filterButtons.forEach(btn => {
            btn.addEventListener('click', function() {
                filterButtons.forEach(b => {
                    b.classList.remove('active');
                    b.classList.add('yg-btn-outline');
                });
                
                this.classList.add('active');
                this.classList.remove('yg-btn-outline');
                
                filterMenu();
            });
        });

        // Initialize menu view
        filterMenu();
    });
    </script>
</body>
</html>
