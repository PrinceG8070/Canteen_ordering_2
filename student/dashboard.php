<?php
/**
 * Student Dashboard - REDESIGNED v2.0
 * College Canteen Ordering & Management System
 *
 * New Layout:
 * 1. Order Status Bar (Sticky) - Live status of current orders
 * 2. Food Schedule Widget - Pickup times available
 * 3. Browse Menu Grid - Direct menu access
 * 4. Active Orders Section - In-progress orders
 * 5. Wallet & Quick Actions - Balance + recharge
 */

$pageTitle = "Dashboard";
require_once __DIR__ . '/../includes/auth_helper.php';
requireRole('student');
require_once __DIR__ . '/../includes/header.php';

$userId = $_SESSION['user_id'];
$error = '';
$success = '';

// Handle POST actions (wallet recharge, problem report, review)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !validateCSRFToken($_POST['csrf_token'])) {
        die("CSRF Token validation failed.");
    }

    if (isset($_POST['action'])) {
        $action = $_POST['action'];

        // Recharge Wallet
        if ($action === 'recharge_wallet') {
            $amount = (float)($_POST['recharge_amount'] ?? 0);
            if ($amount <= 0 || $amount > 5000) {
                $error = "Please enter a valid amount between ₹10 and ₹5,000.";
            } else {
                try {
                    $stmt = $pdo->prepare("UPDATE students SET wallet_balance = wallet_balance + ? WHERE user_id = ?");
                    $stmt->execute([$amount, $userId]);
                    $success = "Successfully recharged ₹" . number_format($amount, 2) . "!";
                    logAudit($pdo, $userId, "Wallet recharged: ₹" . $amount);
                } catch (PDOException $e) {
                    $error = "Failed to recharge wallet.";
                }
            }
        }

        // Submit Review
        elseif ($action === 'submit_review') {
            $menu_item_id = (int)$_POST['menu_item_id'];
            $rating = (int)$_POST['rating'];
            $review = trim($_POST['review'] ?? '');

            if ($menu_item_id <= 0 || $rating < 1 || $rating > 5) {
                $error = "Please choose a food item and rating.";
            } else {
                try {
                    $stmt = $pdo->prepare("INSERT INTO ratings_reviews (user_id, menu_item_id, rating, review) VALUES (?, ?, ?, ?)");
                    $stmt->execute([$userId, $menu_item_id, $rating, $review]);

                    $stmtCalc = $pdo->prepare("UPDATE menu_items SET rating = (SELECT AVG(rating) FROM ratings_reviews WHERE menu_item_id = ?) WHERE id = ?");
                    $stmtCalc->execute([$menu_item_id, $menu_item_id]);

                    $success = "Thank you for your review!";
                    logAudit($pdo, $userId, "Reviewed item ID: " . $menu_item_id);
                } catch (PDOException $e) {
                    $error = "Review submission failed.";
                }
            }
        }
    }
}

// Fetch Dashboard Data
try {
    // Wallet balance
    $stmt = $pdo->prepare("SELECT wallet_balance FROM students WHERE user_id = ?");
    $stmt->execute([$userId]);
    $userWallet = $stmt->fetch()['wallet_balance'] ?? 0.00;

    // Active orders (for status bar)
    $stmt = $pdo->prepare("
        SELECT id, token_number, status, total_price, pickup_time
        FROM orders
        WHERE user_id = ? AND status IN ('placed', 'accepted', 'preparing', 'ready')
        ORDER BY created_at DESC LIMIT 1
    ");
    $stmt->execute([$userId]);
    $currentOrder = $stmt->fetch();

    // All active orders (for order list)
    $stmt = $pdo->prepare("
        SELECT id, token_number, pickup_time, status, total_price
        FROM orders
        WHERE user_id = ? AND status IN ('placed', 'accepted', 'preparing', 'ready')
        ORDER BY pickup_time ASC
    ");
    $stmt->execute([$userId]);
    $activeOrders = $stmt->fetchAll();

    // Menu items (for grid display)
    $stmt = $pdo->prepare("
        SELECT m.*, c.name AS category_name,
               (SELECT COUNT(*) FROM favorites f WHERE f.user_id = ? AND f.menu_item_id = m.id) AS is_favorited
        FROM menu_items m
        LEFT JOIN categories c ON m.category_id = c.id
        WHERE m.is_available = 1
        ORDER BY m.rating DESC, m.name ASC
        LIMIT 12
    ");
    $stmt->execute([$userId]);
    $menuItems = $stmt->fetchAll();

    // Menu items for review dropdown
    $allMenuItems = $pdo->query("SELECT id, name FROM menu_items ORDER BY name ASC")->fetchAll();

} catch (PDOException $e) {
    error_log("Dashboard DB Error: " . $e->getMessage());
    die("An error occurred while loading your dashboard. Please try again.");
}

// Helper function to get status badge
function getStatusBadge($status) {
    $badges = [
        'placed' => ['color' => '#FF5722', 'icon' => '📋', 'label' => 'Placed'],
        'accepted' => ['color' => '#FF5722', 'icon' => '✓', 'label' => 'Accepted'],
        'preparing' => ['color' => '#FF5722', 'icon' => '🔥', 'label' => 'Preparing'],
        'ready' => ['color' => '#4CAF50', 'icon' => '🎁', 'label' => 'Ready'],
        'collected' => ['color' => '#9C27B0', 'icon' => '📦', 'label' => 'Collected'],
    ];
    return $badges[$status] ?? ['color' => '#757575', 'icon' => '?', 'label' => ucfirst($status)];
}
?>

<?php require_once __DIR__ . '/../includes/navbar.php'; ?>

<link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/dashboard-redesign.css">

<div class="dashboard-container">
    <!-- ═══════════ 1. ORDER STATUS BAR (STICKY) ═══════════ -->
    <?php if ($currentOrder): ?>
        <div class="order-status-bar-sticky">
            <div class="container px-3">
                <div class="status-bar-content">
                    <div class="status-info">
                        <div class="status-label">Your Order</div>
                        <div class="status-token">#<?php echo $currentOrder['token_number']; ?></div>
                    </div>

                    <div class="status-progress">
                        <?php
                            $statusData = getStatusBadge($currentOrder['status']);
                            echo $statusData['icon'];
                        ?>
                        <div class="status-text">
                            <div class="status-title"><?php echo $statusData['label']; ?></div>
                            <div class="status-time">Pickup: <?php echo date('g:i A', strtotime($currentOrder['pickup_time'])); ?></div>
                        </div>
                    </div>

                    <div class="status-action">
                        <a href="<?php echo BASE_URL; ?>student/track.php?id=<?php echo $currentOrder['id']; ?>" class="btn-track-order">
                            <i class="bi bi-geo-alt"></i> Track
                        </a>
                    </div>
                </div>
            </div>
        </div>
    <?php else: ?>
        <div class="order-status-bar-empty">
            <div class="container px-3">
                <div class="status-empty-content">
                    <i class="bi bi-bag-x"></i>
                    <span>No active orders. Start ordering now!</span>
                    <a href="<?php echo BASE_URL; ?>student/browse.php" class="btn-start-order">Browse Menu</a>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- ═══════════ 2. FOOD SCHEDULE WIDGET ═══════════ -->
    <div class="container px-3 mt-4">
        <div class="food-schedule-widget">
            <div class="schedule-header">
                <h3 class="schedule-title">
                    <i class="bi bi-clock-history"></i> Food Schedule
                </h3>
                <span class="schedule-badge">Today</span>
            </div>

            <div class="schedule-slots">
                <div class="slot">
                    <div class="slot-time">🌅 Breakfast</div>
                    <div class="slot-hours">9:00 - 10:00 AM</div>
                </div>
                <div class="slot">
                    <div class="slot-time">☀️ Mid-Morning</div>
                    <div class="slot-hours">10:30 - 11:30 AM</div>
                </div>
                <div class="slot active">
                    <div class="slot-time">🍽️ Lunch</div>
                    <div class="slot-hours">12:00 - 2:00 PM</div>
                </div>
                <div class="slot">
                    <div class="slot-time">☕ Snacks</div>
                    <div class="slot-hours">3:00 - 5:00 PM</div>
                </div>
            </div>

            <div class="schedule-cta">
                <a href="<?php echo BASE_URL; ?>student/browse.php" class="btn-browse-menu">
                    <i class="bi bi-search"></i> Browse Available Items
                </a>
            </div>
        </div>
    </div>

    <!-- ═══════════ 3. QUICK STATS ═══════════ -->
    <div class="container px-3 mt-4">
        <div class="quick-stats-row">
            <div class="stat-card wallet">
                <div class="stat-icon">💳</div>
                <div class="stat-content">
                    <div class="stat-label">Wallet Balance</div>
                    <div class="stat-value">₹<?php echo number_format($userWallet, 2); ?></div>
                </div>
                <button class="stat-action" data-bs-toggle="modal" data-bs-target="#rechargeModal">
                    <i class="bi bi-plus-circle"></i>
                </button>
            </div>

            <div class="stat-card orders">
                <div class="stat-icon">📦</div>
                <div class="stat-content">
                    <div class="stat-label">Active Orders</div>
                    <div class="stat-value"><?php echo count($activeOrders); ?></div>
                </div>
                <a href="<?php echo BASE_URL; ?>student/history.php" class="stat-action">
                    <i class="bi bi-arrow-right"></i>
                </a>
            </div>

            <div class="stat-card favorites">
                <div class="stat-icon">⭐</div>
                <div class="stat-content">
                    <div class="stat-label">Favorites</div>
                    <div class="stat-value">View All</div>
                </div>
                <a href="<?php echo BASE_URL; ?>student/favorites.php" class="stat-action">
                    <i class="bi bi-arrow-right"></i>
                </a>
            </div>
        </div>
    </div>

    <!-- ═══════════ 4. MENU GRID ═══════════ -->
    <div class="container px-3 mt-4">
        <div class="menu-section-header">
            <h2 class="menu-section-title">
                <i class="bi bi-egg-fried"></i> Featured Menu
            </h2>
            <a href="<?php echo BASE_URL; ?>student/browse.php" class="view-all-link">View All Menu →</a>
        </div>

        <div class="menu-grid-dashboard">
            <?php if (count($menuItems) === 0): ?>
                <div class="no-items-message">
                    <i class="bi bi-inbox"></i>
                    <p>No items available right now. Check back soon!</p>
                </div>
            <?php else: ?>
                <?php foreach ($menuItems as $item): ?>
                    <div class="menu-item-card">
                        <div class="item-image-container">
                            <img src="<?php echo getProductImageUrl($item['image_path']); ?>"
                                 alt="<?php echo sanitize($item['name']); ?>"
                                 class="item-image">
                            <?php if (!$item['is_available']): ?>
                                <div class="sold-out-overlay">SOLD OUT</div>
                            <?php endif; ?>
                            <button class="favorite-btn <?php echo $item['is_favorited'] ? 'favorited' : ''; ?>"
                                    onclick="toggleFavorite(this, <?php echo $item['id']; ?>)"
                                    aria-label="Add to favorites">
                                <i class="bi <?php echo $item['is_favorited'] ? 'bi-star-fill' : 'bi-star'; ?>"></i>
                            </button>
                        </div>

                        <div class="item-content">
                            <h4 class="item-name"><?php echo sanitize($item['name']); ?></h4>
                            <p class="item-category"><?php echo sanitize($item['category_name']); ?></p>

                            <div class="item-meta">
                                <span class="item-rating">
                                    <i class="bi bi-star-fill text-warning"></i> <?php echo $item['rating']; ?>
                                </span>
                                <span class="item-time">
                                    <i class="bi bi-clock"></i> <?php echo $item['prep_time']; ?> min
                                </span>
                            </div>

                            <div class="item-footer">
                                <div class="item-price">₹<?php echo number_format($item['price'], 2); ?></div>
                                <button class="btn-add-item" onclick="addToCart(<?php echo $item['id']; ?>)"
                                        <?php echo !$item['is_available'] ? 'disabled' : ''; ?>>
                                    <i class="bi bi-cart-plus"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- ═══════════ 5. ACTIVE ORDERS ═══════════ -->
    <?php if (count($activeOrders) > 0): ?>
        <div class="container px-3 mt-4 mb-4">
            <h2 class="section-title">
                <i class="bi bi-hourglass-split"></i> In-Progress Orders
            </h2>

            <div class="active-orders-list">
                <?php foreach ($activeOrders as $order): ?>
                    <?php $badge = getStatusBadge($order['status']); ?>
                    <div class="order-card">
                        <div class="order-header">
                            <div>
                                <div class="order-token"><?php echo $order['token_number']; ?></div>
                                <div class="order-time">Pickup: <?php echo date('g:i A', strtotime($order['pickup_time'])); ?></div>
                            </div>
                            <span class="status-badge" style="background-color: <?php echo $badge['color']; ?>40; color: <?php echo $badge['color']; ?>;">
                                <?php echo $badge['icon']; ?> <?php echo $badge['label']; ?>
                            </span>
                        </div>
                        <div class="order-footer">
                            <div class="order-total">₹<?php echo number_format($order['total_price'], 2); ?></div>
                            <div class="order-actions">
                                <a href="<?php echo BASE_URL; ?>student/track.php?id=<?php echo $order['id']; ?>" class="btn-small">Track</a>
                                <a href="<?php echo BASE_URL; ?>student/receipt.php?id=<?php echo $order['id']; ?>" class="btn-small">Receipt</a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

</div>

<!-- ═══════════ MODALS ═══════════ -->

<!-- Wallet Recharge Modal -->
<div class="modal fade" id="rechargeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Recharge Wallet</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?php echo getCSRFToken(); ?>">
                    <input type="hidden" name="action" value="recharge_wallet">

                    <div class="mb-3">
                        <label class="form-label">Amount (₹)</label>
                        <input type="number" name="recharge_amount" class="form-control"
                               placeholder="Enter amount" min="10" max="5000" step="10" required>
                        <small class="form-text">Min: ₹10, Max: ₹5,000</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Recharge Now</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Review Modal -->
<div class="modal fade" id="reviewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Rate & Review</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?php echo getCSRFToken(); ?>">
                    <input type="hidden" name="action" value="submit_review">

                    <div class="mb-3">
                        <label class="form-label">Food Item</label>
                        <select name="menu_item_id" class="form-select" required>
                            <option value="">Select a food item...</option>
                            <?php foreach ($allMenuItems as $item): ?>
                                <option value="<?php echo $item['id']; ?>"><?php echo sanitize($item['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Rating</label>
                        <div class="rating-input">
                            <?php for ($i = 5; $i >= 1; $i--): ?>
                                <input type="radio" name="rating" value="<?php echo $i; ?>" id="star<?php echo $i; ?>">
                                <label for="star<?php echo $i; ?>"><i class="bi bi-star-fill"></i></label>
                            <?php endfor; ?>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Your Review</label>
                        <textarea name="review" class="form-control" rows="3" placeholder="Share your feedback..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Submit Review</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Success/Error Messages -->
<?php if ($error): ?>
    <div class="alert alert-danger alert-dismissible fade show position-fixed bottom-0 end-0 m-3" role="alert">
        <?php echo $error; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if ($success): ?>
    <div class="alert alert-success alert-dismissible fade show position-fixed bottom-0 end-0 m-3" role="alert">
        <?php echo $success; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<script src="<?php echo BASE_URL; ?>assets/js/cart.js"></script>
<script>
window.cartState = <?php echo json_encode($_SESSION['cart'] ?? []); ?>;

function getCsrfTokenFromPage() {
    return '<?php echo getCSRFToken(); ?>';
}

function toggleFavorite(btn, itemId) {
    const icon = btn.querySelector('i');
    const formData = new FormData();
    formData.append('toggle_favorite', '1');
    formData.append('menu_item_id', itemId);
    formData.append('csrf_token', getCsrfTokenFromPage());

    fetch('browse.php', {
        method: 'POST',
        body: formData,
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(r => r.json())
    .then(data => {
        if (data.status === 'added') {
            btn.classList.add('favorited');
            icon.className = 'bi bi-star-fill';
            showToast('Added', 'Item added to favorites', 'success');
        } else if (data.status === 'removed') {
            btn.classList.remove('favorited');
            icon.className = 'bi bi-star';
            showToast('Removed', 'Item removed from favorites', 'info');
        }
    })
    .catch(err => console.error(err));
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
