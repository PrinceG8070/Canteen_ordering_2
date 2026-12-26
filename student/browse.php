<?php
/**
 * Student Browse Menu
 * College Canteen Ordering & Management System
 */

require_once __DIR__ . '/../includes/auth_helper.php';

// 1. Process Favorite Toggle via AJAX or POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_favorite'])) {
    $itemId = (int)$_POST['menu_item_id'];
    $userId = $_SESSION['user_id'] ?? 0;
    if ($userId > 0) {
        $stmt = $pdo->prepare("SELECT * FROM favorites WHERE user_id = ? AND menu_item_id = ?");
        $stmt->execute([$userId, $itemId]);
        if ($stmt->fetch()) {
            // Remove
            $stmtDel = $pdo->prepare("DELETE FROM favorites WHERE user_id = ? AND menu_item_id = ?");
            $stmtDel->execute([$userId, $itemId]);
            echo json_encode(['status' => 'removed']);
        } else {
            // Add
            $stmtAdd = $pdo->prepare("INSERT INTO favorites (user_id, menu_item_id) VALUES (?, ?)");
            $stmtAdd->execute([$userId, $itemId]);
            echo json_encode(['status' => 'added']);
        }
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Not logged in']);
    }
    exit();
}

$pageTitle = "Browse Menu";
require_once __DIR__ . '/../includes/header.php';
requireRole(['student', 'teacher']); // Allow both roles to access this template logic

$userId = $_SESSION['user_id'];

// Helper function to render a food card matching Phase 5 specifications
function renderFoodCard($item, $cartQty, $isSoldOut) {
    $badgesHtml = '';
    if ($item['is_veg']) {
        $badgesHtml .= '<span class="food-badge food-badge-veg">Veg</span>';
    } else {
        $badgesHtml .= '<span class="food-badge food-badge-nonveg">Non-Veg</span>';
    }
    if ($item['is_high_protein']) {
        $badgesHtml .= '<span class="food-badge food-badge-protein">High Protein</span>';
    }
    if ($item['is_low_cal']) {
        $badgesHtml .= '<span class="food-badge food-badge-cal">Low Cal</span>';
    }
    if ($item['rating'] >= 4.8) {
        $badgesHtml .= '<span class="food-badge food-badge-bestseller">Bestseller</span>';
    }
    if (isset($item['category_name']) && $item['category_name']) {
        $badgesHtml .= '<span class="food-badge food-badge-category">' . sanitize($item['category_name']) . '</span>';
    }

    $favoritedClass = $item['is_favorited'] ? ' favorited' : '';
    $starIcon = $item['is_favorited'] ? 'bi-star-fill text-warning' : 'bi-star';
    $baseUrl = BASE_URL;
    $imgPath = sanitize($item['image_path']);
    $name = sanitize($item['name']);
    $price = number_format($item['price'], 2);
    $desc = sanitize($item['description']);
    $rating = $item['rating'];
    $calories = $item['calories'];
    $prep = $item['prep_time'];
    $itemId = $item['id'];

    $soldOutOverlay = $isSoldOut ? '
        <div class="food-card-sold-out-overlay">
            <span>SOLD OUT</span>
        </div>' : '';

    $qtyControls = '
        <button class="btn-add-to-cart-gradient" onclick="buyNow(' . $itemId . ')" ' . ($isSoldOut ? 'disabled' : '') . ' aria-label="Add to cart">
            <i class="bi bi-cart-plus"></i>
        </button>';

    return '
    <div class="food-card">
        <button class="btn-favorite-circle' . $favoritedClass . '" onclick="toggleFavorite(this, ' . $itemId . ')" aria-label="Add to favorites">
            <i class="bi ' . $starIcon . '"></i>
        </button>

        <div class="food-card-img-container">
            <img src="' . getProductImageUrl($imgPath) . '" alt="' . $name . '" class="food-card-img" onload="this.classList.add(\'loaded\')" loading="lazy">
            ' . $soldOutOverlay . '
        </div>

        <div class="food-card-body">
            <div class="food-card-header">
                <h3 class="food-card-title">' . $name . '</h3>
                <span class="food-card-price">₹' . $price . '</span>
            </div>
            
            <p class="food-card-desc">' . $desc . '</p>

            <div class="food-card-badges">' . $badgesHtml . '</div>

            <div class="food-card-info-row">
                <div class="info-item text-warning">
                    <i class="bi bi-star-fill text-warning"></i>
                    <span>' . $rating . '</span>
                </div>
                <div class="info-item text-danger">
                    <i class="bi bi-fire"></i>
                    <span>' . $calories . ' Cal</span>
                </div>
                <div class="info-item">
                    <i class="bi bi-clock"></i>
                    <span>' . $prep . ' min</span>
                </div>
            </div>

            <div id="qty-container-' . $itemId . '" class="mt-auto w-100">' . $qtyControls . '</div>
        </div>
    </div>';
}

// 1. Process Favorite Toggle via AJAX or POST (Handled at the top of file)

// 2. Fetch filters and construct query
$search = trim($_GET['search'] ?? $_GET['m_search'] ?? '');
$category_filter = (int)($_GET['category'] ?? $_GET['m_category'] ?? 0);
$is_veg_filter = (isset($_GET['veg_only']) || isset($_GET['veg']) || isset($_GET['m_veg_only'])) ? 1 : 0;
$veg_only = $is_veg_filter;
$max_price = (float)($_GET['max_price'] ?? $_GET['m_max_price'] ?? 0);
$high_protein = (isset($_GET['high_protein']) || isset($_GET['m_high_protein'])) ? 1 : 0;
$low_cal = (isset($_GET['low_cal']) || isset($_GET['m_low_cal'])) ? 1 : 0;
$sort_filter = $_GET['sort'] ?? $_GET['m_sort'] ?? 'name';

// Helper function to build pagination URLs preserving active query filters
function getPaginationUrl($pageNum) {
    $params = $_GET;
    $params['page'] = $pageNum;
    return 'browse.php?' . http_build_query($params);
}

// Build WHERE clause fragments dynamically
$whereClause = "";
$whereParams = [];

if (!empty($search)) {
    $whereClause .= " AND (m.name LIKE ? OR m.ingredients LIKE ? OR c.name LIKE ?)";
    $searchWild = '%' . $search . '%';
    $whereParams[] = $searchWild;
    $whereParams[] = $searchWild;
    $whereParams[] = $searchWild;
}

if ($category_filter > 0) {
    $whereClause .= " AND m.category_id = ?";
    $whereParams[] = $category_filter;
}

if ($is_veg_filter) {
    $whereClause .= " AND m.is_veg = 1";
}

if ($max_price > 0) {
    $whereClause .= " AND m.price <= ?";
    $whereParams[] = $max_price;
}

if ($high_protein) {
    $whereClause .= " AND m.is_high_protein = 1";
}

if ($low_cal) {
    $whereClause .= " AND m.is_low_cal = 1";
}

try {
    // 1. Calculate matching rows for pagination count
    $countStmt = $pdo->prepare("
        SELECT COUNT(*) as total
        FROM menu_items m 
        LEFT JOIN categories c ON m.category_id = c.id 
        WHERE 1=1" . $whereClause
    );
    $countStmt->execute($whereParams);
    $totalItems = (int)$countStmt->fetch()['total'];

    // Define paging boundaries (9 items per page)
    $itemsPerPage = 9;
    $totalPages = ceil($totalItems / $itemsPerPage);
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    if ($page < 1) $page = 1;
    if ($totalPages > 0 && $page > $totalPages) $page = $totalPages;
    $offset = ($page - 1) * $itemsPerPage;

    // 2. Fetch page menu items
    $queryStr = "
        SELECT m.*, c.name AS category_name, 
               (SELECT COUNT(*) FROM favorites f WHERE f.user_id = ? AND f.menu_item_id = m.id) AS is_favorited
        FROM menu_items m 
        LEFT JOIN categories c ON m.category_id = c.id 
        WHERE 1=1" . $whereClause;

    $params = array_merge([$userId], $whereParams);

    // Handle dynamic sorting
    $orderBy = "m.is_available DESC";
    if ($sort_filter === 'price_low') {
        $orderBy .= ", m.price ASC";
    } elseif ($sort_filter === 'price_high') {
        $orderBy .= ", m.price DESC";
    } elseif ($sort_filter === 'rating') {
        $orderBy .= ", m.rating DESC";
    } elseif ($sort_filter === 'prep_time') {
        $orderBy .= ", m.prep_time ASC";
    } else {
        $orderBy .= ", m.name ASC";
    }
    $queryStr .= " ORDER BY " . $orderBy;

    // Append limit bounds safely
    $queryStr .= " LIMIT $itemsPerPage OFFSET $offset";

    $stmt = $pdo->prepare($queryStr);
    $stmt->execute($params);
    $foodItems = $stmt->fetchAll();

    // Fetch popular items today (highly rated)
    $popularStmt = $pdo->prepare("
        SELECT m.*, c.name AS category_name, 
               (SELECT COUNT(*) FROM favorites f WHERE f.user_id = ? AND f.menu_item_id = m.id) AS is_favorited
        FROM menu_items m 
        LEFT JOIN categories c ON m.category_id = c.id 
        WHERE m.is_available = 1 
        ORDER BY m.rating DESC 
        LIMIT 6
    ");
    $popularStmt->execute([$userId]);
    $popularToday = $popularStmt->fetchAll();

    // Fetch high protein items
    $proteinStmt = $pdo->prepare("
        SELECT m.*, c.name AS category_name, 
               (SELECT COUNT(*) FROM favorites f WHERE f.user_id = ? AND f.menu_item_id = m.id) AS is_favorited
        FROM menu_items m 
        LEFT JOIN categories c ON m.category_id = c.id 
        WHERE m.is_available = 1 AND m.is_high_protein = 1
        LIMIT 6
    ");
    $proteinStmt->execute([$userId]);
    $highProteinItems = $proteinStmt->fetchAll();

    // Fetch low calorie items
    $lowCalStmt = $pdo->prepare("
        SELECT m.*, c.name AS category_name, 
               (SELECT COUNT(*) FROM favorites f WHERE f.user_id = ? AND f.menu_item_id = m.id) AS is_favorited
        FROM menu_items m 
        LEFT JOIN categories c ON m.category_id = c.id 
        WHERE m.is_available = 1 AND m.is_low_cal = 1
        LIMIT 6
    ");
    $lowCalStmt->execute([$userId]);
    $lowCalItems = $lowCalStmt->fetchAll();
    
    // Fetch categories for search filter dropdown
    $categories = $pdo->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll();

    // Fetch system notifications/announcements (global + targeted) to prevent TypeError
    $annStmt = $pdo->prepare("SELECT * FROM notifications WHERE (user_id IS NULL OR user_id = ?) ORDER BY created_at DESC LIMIT 10");
    $annStmt->execute([$userId]);
    $announcements = $annStmt->fetchAll();
} catch (PDOException $e) {
    die("DB error: " . $e->getMessage());
}

// Check if this is an AJAX partial render request
if (isset($_GET['ajax']) && $_GET['ajax'] == 1) {
    // Render only the cards/grid items
    if (count($foodItems) === 0) {
        echo '
            <div class="col-12 text-center py-5 text-secondary">
                <i class="bi bi-search text-muted" style="font-size: 3rem;"></i>
                <h5 class="mt-3 fw-bold">No food items found</h5>
                <p class="small">Try resetting your filters or adjusting your keywords.</p>
            </div>';
    } else {
        foreach ($foodItems as $item) {
            $isSoldOut = !$item['is_available'];
            $cartQty = $_SESSION['cart'][$item['id']] ?? 0;
            echo renderFoodCard($item, $cartQty, $isSoldOut);
        }
    }
    exit();
}
?>

<?php require_once __DIR__ . '/../includes/navbar.php'; ?>

<div class="dominos-layout">
<!-- ═══════════ LEFT: MENU CONTENT ═══════════ -->
<div class="dominos-menu-col">
    <!-- Header banner noting priority boost if user is teacher -->
    <?php if ($_SESSION['user_role'] === 'teacher'): ?>
        <div class="alert alert-info border border-info rounded-3 mb-4 d-flex align-items-center gap-3" style="background: rgba(99, 102, 241, 0.1); border-color: rgba(99, 102, 241, 0.2);">
            <i class="bi bi-lightning-charge-fill text-warning fs-3 animate-pulse"></i>
            <div>
                <h6 class="mb-0 fw-bold text-white">Teacher Priority Mode Active</h6>
                <span class="small text-secondary">Your orders are automatically placed higher in the counter queue to minimize waiting time during teaching hours.</span>
            </div>
        </div>
    <?php endif; ?>

    <div class="yg-browse-header mb-4">
        <div>
            <h1 class="yg-page-title mb-1">Browse Menu</h1>
            <p class="yg-page-subtitle">Select and pre-schedule food items for direct counter pickup</p>
        </div>
    </div>

    <!-- Search & Filters Row (Desktop vs Mobile Responsive) -->
    <div class="yg-filter-bar mb-4">
        <form action="browse.php" method="GET" id="filter-form" class="w-100">
            <!-- 1. Desktop layout (Visible on screens >= 768px) -->
            <div class="d-none d-md-flex align-items-center justify-content-between flex-wrap gap-2 filter-bar-row">
                <!-- 1. Search Box -->
                <div class="flex-grow-1 min-w-200" style="flex: 2;">
                    <div class="yg-search-input-wrap">
                        <span class="yg-search-icon"><i class="bi bi-search"></i></span>
                        <input type="text" class="yg-search-input" id="search-input" name="search" value="<?php echo sanitize($search); ?>" placeholder="Search name or ingredients...">
                    </div>
                </div>

                <!-- 2. Category Dropdown -->
                <div class="min-w-130" style="flex: 1;">
                    <select class="yg-filter-select" id="cat-select" name="category">
                        <option value="0">Category</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo $cat['id']; ?>" <?php echo $category_filter === (int)$cat['id'] ? 'selected' : ''; ?>>
                                <?php echo sanitize($cat['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- 3. Budget Dropdown -->
                <div class="min-w-120" style="flex: 1;">
                    <select class="yg-filter-select" id="price-select" name="max_price">
                        <option value="0">Budget</option>
                        <option value="50" <?php echo $max_price === 50.0 ? 'selected' : ''; ?>>Under ₹50</option>
                        <option value="100" <?php echo $max_price === 100.0 ? 'selected' : ''; ?>>Under ₹100</option>
                        <option value="150" <?php echo $max_price === 150.0 ? 'selected' : ''; ?>>Under ₹150</option>
                        <option value="200" <?php echo $max_price === 200.0 ? 'selected' : ''; ?>>Under ₹200</option>
                        <option value="300" <?php echo $max_price === 300.0 ? 'selected' : ''; ?>>Under ₹300</option>
                    </select>
                </div>

                <!-- 4. Sort Dropdown -->
                <div class="min-w-130" style="flex: 1;">
                    <select class="yg-filter-select" id="sort-select" name="sort">
                        <option value="name" <?php echo $sort_filter === 'name' ? 'selected' : ''; ?>>Sort: A-Z</option>
                        <option value="price_low" <?php echo $sort_filter === 'price_low' ? 'selected' : ''; ?>>Price: Low-High</option>
                        <option value="price_high" <?php echo $sort_filter === 'price_high' ? 'selected' : ''; ?>>Price: High-Low</option>
                        <option value="rating" <?php echo $sort_filter === 'rating' ? 'selected' : ''; ?>>Best Rated</option>
                        <option value="prep_time" <?php echo $sort_filter === 'prep_time' ? 'selected' : ''; ?>>Fastest Prep</option>
                    </select>
                </div>

                <!-- 5. Veg Only Checkbox -->
                <div>
                    <input type="checkbox" class="btn-check" id="veg-switch" name="veg_only" value="1" <?php echo $is_veg_filter ? 'checked' : ''; ?>>
                    <label class="yg-filter-chip" for="veg-switch">
                        <i class="bi bi-flower1"></i> Veg
                    </label>
                </div>

                <!-- 6. High Protein Checkbox -->
                <div>
                    <input type="checkbox" class="btn-check" id="protein-switch" name="high_protein" value="1" <?php echo $high_protein ? 'checked' : ''; ?>>
                    <label class="yg-filter-chip" for="protein-switch">
                        <i class="bi bi-lightning-charge"></i> Protein
                    </label>
                </div>

                <!-- 7. Low Calories Checkbox -->
                <div>
                    <input type="checkbox" class="btn-check" id="lowcal-switch" name="low_cal" value="1" <?php echo $low_cal ? 'checked' : ''; ?>>
                    <label class="yg-filter-chip" for="lowcal-switch">
                        <i class="bi bi-fire"></i> Low Cal
                    </label>
                </div>

                <!-- 8. Apply Action -->
                <div class="min-w-80">
                    <button type="submit" class="yg-filter-apply">
                        Apply
                    </button>
                </div>

                <!-- 9. Reset Action -->
                <div>
                    <a href="browse.php" class="yg-filter-reset" title="Reset Filters">
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </a>
                </div>
            </div>

            <!-- 2. Mobile Layout (Visible on screens < 768px) -->
            <div class="d-flex d-md-none align-items-center gap-2 w-100">
                <div class="flex-grow-1">
                    <div class="yg-search-input-wrap">
                        <span class="yg-search-icon"><i class="bi bi-search"></i></span>
                        <input type="text" class="yg-search-input" id="m-search-input" name="m_search" value="<?php echo sanitize($search); ?>" placeholder="Search food items...">
                    </div>
                </div>
                <button type="button" class="btn btn-outline-primary px-3" onclick="toggleFilterDrawer(true)" style="border-radius: 12px;" aria-label="Filters">
                    <i class="bi bi-sliders2"></i>
                </button>
                <a href="browse.php" class="btn btn-outline-secondary px-3" style="border-radius: 12px;" title="Reset">
                    <i class="bi bi-arrow-counterclockwise"></i>
                </a>
            </div>

            <!-- 3. Mobile Filter Drawer / Bottom Sheet -->
            <div class="filter-drawer-backdrop" id="filter-drawer-backdrop" onclick="toggleFilterDrawer(false)"></div>
            <div class="filter-drawer text-start" id="filter-drawer">
                <div class="filter-drawer-header">
                    <h5 class="fw-bold mb-0 text-primary"><i class="bi bi-sliders2 me-2"></i>Filters</h5>
                    <button type="button" class="btn-close" onclick="toggleFilterDrawer(false)" aria-label="Close"></button>
                </div>
                <div class="filter-drawer-body">
                    <!-- Category -->
                    <div class="mb-4">
                        <label class="form-label text-secondary small fw-bold">Category</label>
                        <select class="form-select form-glass-input" id="m-cat-select" name="m_category" style="border-radius: 12px; height: 48px;">
                            <option value="0">All Categories</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>" <?php echo $category_filter === (int)$cat['id'] ? 'selected' : ''; ?>>
                                    <?php echo sanitize($cat['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Budget -->
                    <div class="mb-4">
                        <label class="form-label text-secondary small fw-bold">Budget Limit</label>
                        <select class="form-select form-glass-input" id="m-price-select" name="m_max_price" style="border-radius: 12px; height: 48px;">
                            <option value="0">Any Price</option>
                            <option value="50" <?php echo $max_price === 50.0 ? 'selected' : ''; ?>>Under ₹50</option>
                            <option value="100" <?php echo $max_price === 100.0 ? 'selected' : ''; ?>>Under ₹100</option>
                            <option value="150" <?php echo $max_price === 150.0 ? 'selected' : ''; ?>>Under ₹150</option>
                            <option value="200" <?php echo $max_price === 200.0 ? 'selected' : ''; ?>>Under ₹200</option>
                            <option value="300" <?php echo $max_price === 300.0 ? 'selected' : ''; ?>>Under ₹300</option>
                        </select>
                    </div>

                    <!-- Sort -->
                    <div class="mb-4">
                        <label class="form-label text-secondary small fw-bold">Sort By</label>
                        <select class="form-select form-glass-input" id="m-sort-select" name="m_sort" style="border-radius: 12px; height: 48px;">
                            <option value="name" <?php echo $sort_filter === 'name' ? 'selected' : ''; ?>>A-Z</option>
                            <option value="price_low" <?php echo $sort_filter === 'price_low' ? 'selected' : ''; ?>>Price: Low-High</option>
                            <option value="price_high" <?php echo $sort_filter === 'price_high' ? 'selected' : ''; ?>>Price: High-Low</option>
                            <option value="rating" <?php echo $sort_filter === 'rating' ? 'selected' : ''; ?>>Best Rated</option>
                            <option value="prep_time" <?php echo $sort_filter === 'prep_time' ? 'selected' : ''; ?>>Fastest Prep</option>
                        </select>
                    </div>

                    <!-- Diet preferences -->
                    <div class="mb-4">
                        <label class="form-label text-secondary small fw-bold d-block mb-2">Dietary Preferences</label>
                        <div class="d-flex flex-wrap gap-2">
                            <input type="checkbox" class="btn-check" id="m-veg-switch" name="m_veg_only" value="1" <?php echo $is_veg_filter ? 'checked' : ''; ?>>
                            <label class="btn btn-outline-success border" for="m-veg-switch" style="border-radius: 20px; font-size: 13px !important; min-height: auto !important; padding: 6px 16px !important;">
                                <i class="bi bi-flower1 me-1"></i> Veg Only
                            </label>

                            <input type="checkbox" class="btn-check" id="m-protein-switch" name="m_high_protein" value="1" <?php echo $high_protein ? 'checked' : ''; ?>>
                            <label class="btn btn-outline-warning border" for="m-protein-switch" style="border-radius: 20px; font-size: 13px !important; min-height: auto !important; padding: 6px 16px !important;">
                                <i class="bi bi-lightning-charge me-1"></i> High Protein
                            </label>

                            <input type="checkbox" class="btn-check" id="m-lowcal-switch" name="m_low_cal" value="1" <?php echo $low_cal ? 'checked' : ''; ?>>
                            <label class="btn btn-outline-danger border" for="m-lowcal-switch" style="border-radius: 20px; font-size: 13px !important; min-height: auto !important; padding: 6px 16px !important;">
                                <i class="bi bi-fire me-1"></i> Low Cal
                            </label>
                        </div>
                    </div>

                    <!-- Actions -->
                    <div class="mt-4 pt-3 border-top d-flex gap-2">
                        <button type="submit" class="btn btn-primary flex-grow-1" style="border-radius: 12px; height: 48px;">Apply Filters</button>
                        <button type="button" class="btn btn-outline-secondary" onclick="toggleFilterDrawer(false)" style="border-radius: 12px; height: 48px;">Close</button>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <!-- Food Menu Grid (CSS Grid Redesigned) -->
    <div class="menu-grid" id="food-menu-grid">
        <?php if (count($foodItems) === 0): ?>
            <div class="col-12 text-center py-5 text-secondary" style="grid-column: 1 / -1;">
                <i class="bi bi-search text-muted" style="font-size: 3rem;"></i>
                <h5 class="mt-3 fw-bold">No food items found</h5>
                <p class="small">Try resetting your filters or adjusting your keywords.</p>
            </div>
        <?php else: ?>
            <?php foreach ($foodItems as $item): ?>
                <?php 
                $isSoldOut = !$item['is_available'];
                $cartQty = $_SESSION['cart'][$item['id']] ?? 0;
                echo renderFoodCard($item, $cartQty, $isSoldOut);
                ?>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <!-- Pagination controls (Phase 1 Layout specification) -->
    <?php if ($totalPages > 1): ?>
        <nav aria-label="Menu navigation" class="d-flex justify-content-center mt-4 mb-5">
            <ul class="pagination pagination-custom gap-2">
                <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                    <a class="page-link" href="<?php echo $page <= 1 ? '#' : getPaginationUrl($page - 1); ?>" aria-label="Previous">
                        <span>&laquo; Prev</span>
                    </a>
                </li>
                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                    <li class="page-item <?php echo $page === $i ? 'active' : ''; ?>">
                        <a class="page-link" href="<?php echo getPaginationUrl($i); ?>"><?php echo $i; ?></a>
                    </li>
                <?php endfor; ?>
                <li class="page-item <?php echo $page >= $totalPages ? 'disabled' : ''; ?>">
                    <a class="page-link" href="<?php echo $page >= $totalPages ? '#' : getPaginationUrl($page + 1); ?>" aria-label="Next">
                        <span>Next &raquo;</span>
                    </a>
                </li>
            </ul>
        </nav>
    <?php endif; ?>

    <!-- Phase 4: Category Sections -->
    <div class="yg-category-sections mt-5">

        <!-- Section 1: Popular Today -->
        <?php if (count($popularToday) > 0): ?>
            <div class="yg-category-section">
                <div class="yg-category-header">
                    <span class="yg-category-badge yg-badge-fire">
                        <i class="bi bi-fire"></i> Trending
                    </span>
                    <div>
                        <h2 class="yg-category-title">Popular Today</h2>
                        <p class="yg-category-desc">Today's most ordered crowd-pleasers</p>
                    </div>
                </div>
                <div class="horizontal-scroll-container">
                    <?php foreach ($popularToday as $item): ?>
                        <?php
                        $isSoldOut = !$item['is_available'];
                        $cartQty = $_SESSION['cart'][$item['id']] ?? 0;
                        echo renderFoodCard($item, $cartQty, $isSoldOut);
                        ?>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- Section 2: High Protein -->
        <?php if (count($highProteinItems) > 0): ?>
            <div class="yg-category-section">
                <div class="yg-category-header">
                    <span class="yg-category-badge yg-badge-protein">
                        <i class="bi bi-lightning-charge-fill"></i> High Protein
                    </span>
                    <div>
                        <h2 class="yg-category-title">Power Picks</h2>
                        <p class="yg-category-desc">Fuel your day with high-protein options</p>
                    </div>
                </div>
                <div class="horizontal-scroll-container">
                    <?php foreach ($highProteinItems as $item): ?>
                        <?php
                        $isSoldOut = !$item['is_available'];
                        $cartQty = $_SESSION['cart'][$item['id']] ?? 0;
                        echo renderFoodCard($item, $cartQty, $isSoldOut);
                        ?>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- Section 3: Healthy Choices (Low Cal) -->
        <?php if (count($lowCalItems) > 0): ?>
            <div class="yg-category-section">
                <div class="yg-category-header">
                    <span class="yg-category-badge yg-badge-healthy">
                        <i class="bi bi-heart-pulse-fill"></i> Low Cal
                    </span>
                    <div>
                        <h2 class="yg-category-title">Healthy & Light</h2>
                        <p class="yg-category-desc">Guilt-free bites that keep you going</p>
                    </div>
                </div>
                <div class="horizontal-scroll-container">
                    <?php foreach ($lowCalItems as $item): ?>
                        <?php
                        $isSoldOut = !$item['is_available'];
                        $cartQty = $_SESSION['cart'][$item['id']] ?? 0;
                        echo renderFoodCard($item, $cartQty, $isSoldOut);
                        ?>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

    </div>
</div><!-- end dominos-menu-col -->

<!-- ═══════════ RIGHT: STICKY CART PANEL (DRAWER OVERLAY) ═══════════ -->
<div class="cart-sidebar-backdrop" id="dominos-cart-backdrop" onclick="toggleDominosCartDrawer(false)"></div>
<div class="dominos-cart-col">
    <div class="dominos-cart-panel" id="dominos-cart-panel">
        <!-- Header -->
        <div class="dcp-header d-flex justify-content-between align-items-center">
            <div class="dcp-header-title">
                <i class="bi bi-bag-heart-fill"></i>
                <span>Your Order</span>
            </div>
            <div class="d-flex align-items-center gap-2">
                <span class="dcp-item-count" id="dcp-item-count">0 items</span>
                <button type="button" class="btn-close btn-close-white" onclick="toggleDominosCartDrawer(false)" aria-label="Close"></button>
            </div>
        </div>

        <!-- Empty State -->
        <div class="dcp-empty" id="dcp-empty-state">
            <div class="dcp-empty-icon">
                <i class="bi bi-bag-x"></i>
            </div>
            <h6 class="dcp-empty-title">Your order is empty</h6>
            <p class="dcp-empty-sub">Add items from the menu to get started</p>
        </div>

        <!-- Items List -->
        <div class="dcp-items" id="dcp-items-list" style="display:none;">
            <!-- populated by JS -->
        </div>

        <!-- Totals & CTA (hidden when empty) -->
        <div class="dcp-footer" id="dcp-footer" style="display:none;">
            <div class="dcp-totals">
                <div class="dcp-total-row">
                    <span>Subtotal</span>
                    <span id="dcp-subtotal">₹0.00</span>
                </div>
                <div class="dcp-total-row dcp-gst-row">
                    <span>GST (5%)</span>
                    <span id="dcp-gst">₹0.00</span>
                </div>
                <div class="dcp-total-row dcp-grand-row">
                    <span>Total</span>
                    <span id="dcp-total">₹0.00</span>
                </div>
            </div>
            <a href="cart.php" class="dcp-checkout-btn">
                <i class="bi bi-bag-check"></i>
                Proceed to Checkout
            </a>
        </div>
    </div>
</div><!-- end dominos-cart-col -->

</div><!-- end dominos-layout -->

<!-- Modal: Canteen Announcements / Alerts -->
<div class="modal fade" id="announcementsModal" tabindex="-1" aria-labelledby="announcementsModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content card-glass">
            <div class="modal-header border-bottom border-secondary border-opacity-10">
                <h5 class="modal-title fw-bold text-primary" id="announcementsModalLabel"><i class="bi bi-bell me-2 text-primary"></i>Canteen Announcements</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body px-4">
                <?php if (count($announcements) === 0): ?>
                    <p class="text-secondary text-center my-4">No recent announcements or alerts.</p>
                <?php else: ?>
                    <div class="d-flex flex-column gap-3 py-2">
                        <?php foreach ($announcements as $ann): ?>
                            <div class="border-bottom border-secondary border-opacity-10 pb-2">
                                <span class="badge bg-primary mb-1"><?php echo ucfirst($ann['type']); ?></span>
                                <h6 class="fw-bold mb-1"><?php echo sanitize($ann['title']); ?></h6>
                                <p class="small text-secondary mb-1"><?php echo sanitize($ann['message']); ?></p>
                                <span class="text-muted" style="font-size: 0.75rem;"><i class="bi bi-clock me-1"></i><?php echo date('M d, Y h:i A', strtotime($ann['created_at'])); ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
            <div class="modal-footer border-top border-secondary border-opacity-10">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script src="<?php echo BASE_URL; ?>assets/js/cart.js"></script>
<script>
window.cartState = <?php echo json_encode($_SESSION['cart'] ?? new stdClass()); ?>;

// Helper to get CSRF token for this page
function getCsrfTokenFromPage() {
    return '<?php echo getCSRFToken(); ?>';
}
</script>
<script>
function toggleFavorite(btn, itemId) {
    const icon = btn.querySelector('i');

    // Check toggle status and apply pop effect
    btn.classList.add('pop');
    setTimeout(() => btn.classList.remove('pop'), 300);

    const formData = new FormData();
    formData.append('toggle_favorite', '1');
    formData.append('menu_item_id', itemId);
    formData.append('csrf_token', getCsrfTokenFromPage());

    fetch('browse.php', {
        method: 'POST',
        body: formData,
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(r => r.json())
    .then(data => {
        if (data.status === 'added') {
            btn.classList.add('favorited');
            icon.className = 'bi bi-star-fill text-warning';
            showToast('Favorite Added', 'Item added to favorites.', 'success');
        } else if (data.status === 'removed') {
            btn.classList.remove('favorited');
            icon.className = 'bi bi-star';
            showToast('Favorite Removed', 'Item removed from favorites.', 'info');
        }
    })
    .catch(err => console.error(err));
}

function toggleFilterDrawer(show) {
    const drawer = document.getElementById('filter-drawer');
    const backdrop = document.getElementById('filter-drawer-backdrop');
    if (drawer && backdrop) {
        if (show) {
            drawer.classList.add('show');
            backdrop.classList.add('show');
            document.body.style.overflow = 'hidden';
        } else {
            drawer.classList.remove('show');
            backdrop.classList.remove('show');
            document.body.style.overflow = '';
        }
    }
}

// Instant Search with Debounce and Filter Listeners
document.addEventListener('DOMContentLoaded', function() {
    const searchForm = document.getElementById('filter-form');
    if (!searchForm) return;

    searchForm.addEventListener('submit', function(e) {
        e.preventDefault();
        performSearch();
    });

    const searchInput = document.getElementById('search-input');
    const hiddenSearch = document.getElementById('hidden-search-input');
    const catSelect = document.getElementById('cat-select');
    const priceSelect = document.getElementById('price-select');
    const sortSelect = document.getElementById('sort-select');
    const vegSwitch = document.getElementById('veg-switch');
    const proteinSwitch = document.getElementById('protein-switch');
    const lowcalSwitch = document.getElementById('lowcal-switch');

    // Mobile inputs
    const mSearchInput = document.getElementById('m-search-input');
    const mCatSelect = document.getElementById('m-cat-select');
    const mPriceSelect = document.getElementById('m-price-select');
    const mSortSelect = document.getElementById('m-sort-select');
    const mVegSwitch = document.getElementById('m-veg-switch');
    const mProteinSwitch = document.getElementById('m-protein-switch');
    const mLowcalSwitch = document.getElementById('m-lowcal-switch');

    let debounceTimer;
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            if (hiddenSearch) hiddenSearch.value = searchInput.value;
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(performSearch, 300);
        });
    }

    let debounceTimerMobile;
    if (mSearchInput) {
        mSearchInput.addEventListener('input', function() {
            clearTimeout(debounceTimerMobile);
            debounceTimerMobile = setTimeout(performSearch, 300);
        });
    }

    [catSelect, priceSelect, sortSelect, vegSwitch, proteinSwitch, lowcalSwitch].forEach(element => {
        if (element) {
            element.addEventListener('change', performSearch);
        }
    });

    [mCatSelect, mPriceSelect, mSortSelect, mVegSwitch, mProteinSwitch, mLowcalSwitch].forEach(element => {
        if (element) {
            element.addEventListener('change', performSearch);
        }
    });

    function performSearch() {
        const params = new URLSearchParams();
        params.append('ajax', '1');

        let searchVal = '';
        let catVal = '0';
        let priceVal = '0';
        let sortVal = 'name';
        let vegVal = false;
        let proteinVal = false;
        let lowcalVal = false;

        if (window.innerWidth >= 768) {
            searchVal = searchInput ? searchInput.value.trim() : '';
            catVal = catSelect ? catSelect.value : '0';
            priceVal = priceSelect ? priceSelect.value : '0';
            sortVal = sortSelect ? sortSelect.value : 'name';
            vegVal = vegSwitch ? vegSwitch.checked : false;
            proteinVal = proteinSwitch ? proteinSwitch.checked : false;
            lowcalVal = lowcalSwitch ? lowcalSwitch.checked : false;
        } else {
            searchVal = mSearchInput ? mSearchInput.value.trim() : '';
            catVal = mCatSelect ? mCatSelect.value : '0';
            priceVal = mPriceSelect ? mPriceSelect.value : '0';
            sortVal = mSortSelect ? mSortSelect.value : 'name';
            vegVal = mVegSwitch ? mVegSwitch.checked : false;
            proteinVal = mProteinSwitch ? mProteinSwitch.checked : false;
            lowcalVal = mLowcalSwitch ? mLowcalSwitch.checked : false;
        }

        if (searchVal) params.append('search', searchVal);
        if (catVal !== '0') params.append('category', catVal);
        if (priceVal !== '0') params.append('max_price', priceVal);
        if (sortVal !== 'name') params.append('sort', sortVal);
        if (vegVal) params.append('veg_only', '1');
        if (proteinVal) params.append('high_protein', '1');
        if (lowcalVal) params.append('low_cal', '1');

        const grid = document.getElementById('food-menu-grid');
        if (grid) {
            // Skeleton Loader cards output
            grid.innerHTML = `
                <div class="food-card skeleton-card">
                    <div class="food-card-img-container"><div class="skeleton-box"></div></div>
                    <div class="food-card-body">
                        <div style="height:24px; width:70%; margin-bottom:10px;"><div class="skeleton-box"></div></div>
                        <div style="height:44px; width:100%; margin-bottom:10px;"><div class="skeleton-box"></div></div>
                        <div style="height:28px; width:50%; margin-bottom:10px;"><div class="skeleton-box"></div></div>
                        <div style="height:44px; width:100%; margin-top:auto;"><div class="skeleton-box"></div></div>
                    </div>
                </div>
                <div class="food-card skeleton-card">
                    <div class="food-card-img-container"><div class="skeleton-box"></div></div>
                    <div class="food-card-body">
                        <div style="height:24px; width:70%; margin-bottom:10px;"><div class="skeleton-box"></div></div>
                        <div style="height:44px; width:100%; margin-bottom:10px;"><div class="skeleton-box"></div></div>
                        <div style="height:28px; width:50%; margin-bottom:10px;"><div class="skeleton-box"></div></div>
                        <div style="height:44px; width:100%; margin-top:auto;"><div class="skeleton-box"></div></div>
                    </div>
                </div>
                <div class="food-card skeleton-card">
                    <div class="food-card-img-container"><div class="skeleton-box"></div></div>
                    <div class="food-card-body">
                        <div style="height:24px; width:70%; margin-bottom:10px;"><div class="skeleton-box"></div></div>
                        <div style="height:44px; width:100%; margin-bottom:10px;"><div class="skeleton-box"></div></div>
                        <div style="height:28px; width:50%; margin-bottom:10px;"><div class="skeleton-box"></div></div>
                        <div style="height:44px; width:100%; margin-top:auto;"><div class="skeleton-box"></div></div>
                    </div>
                </div>
            `;
        }

        fetch('browse.php?' + params.toString())
        .then(r => r.text())
        .then(html => {
            if (grid) {
                grid.innerHTML = html;
            }
        })
        .catch(err => {
            console.error('Search error:', err);
            showToast('Search Failed', 'Failed to retrieve food menu items.', 'danger');
        });
    }
});
</script>
<!-- Floating Cart Button -->
<button class="floating-cart-btn" id="floating-cart-btn" onclick="toggleDominosCartDrawer(true)" aria-label="View Cart">
    <i class="bi bi-cart3"></i>
    <span class="floating-cart-label">View Cart</span>
    <span class="floating-cart-badge" id="floating-cart-badge">0</span>
    <span class="floating-cart-total" id="floating-cart-total">₹0.00</span>
</button>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>



