<?php
/**
 * Student Favorites Page
 * College Canteen Ordering & Management System
 */

$pageTitle = "My Favorites";
require_once __DIR__ . '/../includes/header.php';
requireRole(['student', 'teacher']);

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

    // In favorites.php, we show a trash icon to remove from favorites instead of a star
    $qtyControls = '
        <button class="btn-add-to-cart-gradient" onclick="buyNow(' . $itemId . ')" ' . ($isSoldOut ? 'disabled' : '') . '>
            Buy
        </button>';

    return '
    <div class="food-card" id="fav-card-' . $itemId . '">
        <button class="btn-favorite-circle" onclick="removeFavorite(this, ' . $itemId . ')" title="Remove from Favorites">
            <i class="bi bi-trash text-danger" style="color: #EF4444 !important;"></i>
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

// Fetch favorites
try {
    $stmt = $pdo->prepare("
        SELECT m.*, c.name AS category_name, 1 AS is_favorited
        FROM favorites f 
        JOIN menu_items m ON f.menu_item_id = m.id 
        LEFT JOIN categories c ON m.category_id = c.id
        WHERE f.user_id = ?
        ORDER BY m.name ASC
    ");
    $stmt->execute([$userId]);
    $favorites = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Favorites DB Error: " . $e->getMessage());
    die("An error occurred while loading your favorites. Please try again.");
}
?>

<?php require_once __DIR__ . '/../includes/navbar.php'; ?>

<div class="menu-page-container pt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="menu-page-title">My Favorites</h1>
            <p class="text-secondary small mb-0">Your saved food items for quick access</p>
        </div>
        <a href="browse.php" class="btn-add-to-cart-gradient d-flex align-items-center justify-content-center gap-2" style="width: auto; padding: 0 24px;"><i class="bi bi-arrow-left me-1"></i>Back to Menu</a>
    </div>

    <!-- Favorites Grid (CSS Grid Redesigned) -->
    <div class="menu-grid" id="favorites-grid">
        <?php if (count($favorites) === 0): ?>
            <div class="col-12 text-center py-5 text-secondary" style="grid-column: 1 / -1;">
                <i class="bi bi-star text-muted" style="font-size: 3rem;"></i>
                <h5 class="mt-3 fw-bold">No favorites saved yet</h5>
                <p class="small mb-4">Tap the star icon on any food item in the browse menu to save it here!</p>
                <a href="browse.php" class="btn-add-to-cart-gradient d-flex align-items-center justify-content-center" style="width: 200px; margin: 0 auto;">Browse Menu</a>
            </div>
        <?php else: ?>
            <?php foreach ($favorites as $item): ?>
                <?php 
                $isSoldOut = !$item['is_available'];
                $cartQty = $_SESSION['cart'][$item['id']] ?? 0;
                echo renderFoodCard($item, $cartQty, $isSoldOut);
                ?>
            <?php endforeach; ?>
        <?php endif; ?>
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
function removeFavorite(btn, itemId) {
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
        if (data.status === 'removed') {
            showToast('Favorite Removed', 'Item removed from favorites.', 'info');
            // Remove card from UI with fade transition
            const card = document.getElementById('fav-card-' + itemId);
            if (card) {
                card.style.transition = 'opacity 0.3s ease';
                card.style.opacity = '0';
                setTimeout(() => {
                    card.remove();
                    // If no favorites left, reload page to show empty state
                    const grid = document.getElementById('favorites-grid');
                    if (grid && grid.querySelectorAll('.food-card').length === 0) {
                        window.location.reload();
                    }
                }, 300);
            }
        }
    })
    .catch(err => console.error(err));
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
