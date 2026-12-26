<?php
/**
 * Teacher Dashboard
 * College Canteen Ordering & Management System
 */

$pageTitle = "Teacher Dashboard";
require_once __DIR__ . '/../includes/auth_helper.php';
requireRole('teacher');
require_once __DIR__ . '/../includes/header.php';

$userId = $_SESSION['user_id'];
$error = '';
$success = '';

// 1. Process Problem Report / Feedback Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate CSRF
    if (!isset($_POST['csrf_token']) || !validateCSRFToken($_POST['csrf_token'])) {
        die("CSRF Token validation failed.");
    }

    if (isset($_POST['action'])) {
        $action = $_POST['action'];

        // Report problem
        if ($action === 'report_problem') {
            $title = trim($_POST['title'] ?? '');
            $desc = trim($_POST['description'] ?? '');
            $order_id = !empty($_POST['order_id']) ? (int)$_POST['order_id'] : null;

            if (empty($title) || empty($desc)) {
                $error = "Please fill in all problem report fields.";
            } else {
                try {
                    $stmt = $pdo->prepare("INSERT INTO problems_reported (user_id, order_id, title, description) VALUES (?, ?, ?, ?)");
                    $stmt->execute([$userId, $order_id, $title, $desc]);
                    $success = "Problem reported successfully. The admin will review it.";
                    logAudit($pdo, $userId, "Reported issue: " . $title);
                } catch (PDOException $e) {
                    $error = "Failed to submit report.";
                }
            }
        }
        
        // Recharge Wallet (Credits system)
        elseif ($action === 'recharge_wallet') {
            $amount = (float)($_POST['recharge_amount'] ?? 0);
            if ($amount <= 0 || $amount > 5000) {
                $error = "Please enter a valid recharge amount between ₹10 and ₹5,000.";
            } else {
                try {
                    $stmt = $pdo->prepare("UPDATE teachers SET wallet_balance = wallet_balance + ? WHERE user_id = ?");
                    $stmt->execute([$amount, $userId]);
                    $success = "Successfully recharged ₹" . number_format($amount, 2) . " into your wallet!";
                    logAudit($pdo, $userId, "Recharged wallet with credits: ₹" . $amount);
                } catch (PDOException $e) {
                    $error = "Failed to recharge wallet.";
                }
            }
        }
        
        // Submit Food Review
        elseif ($action === 'submit_review') {
            $menu_item_id = (int)$_POST['menu_item_id'];
            $rating = (int)$_POST['rating'];
            $review = trim($_POST['review'] ?? '');

            if ($menu_item_id <= 0 || $rating < 1 || $rating > 5) {
                $error = "Please choose a food item and select a valid rating (1-5).";
            } else {
                try {
                    $stmt = $pdo->prepare("INSERT INTO ratings_reviews (user_id, menu_item_id, rating, review) VALUES (?, ?, ?, ?)");
                    $stmt->execute([$userId, $menu_item_id, $rating, $review]);
                    
                    // Recalculate average rating for menu item
                    $stmtCalc = $pdo->prepare("UPDATE menu_items SET rating = (SELECT AVG(rating) FROM ratings_reviews WHERE menu_item_id = ?) WHERE id = ?");
                    $stmtCalc->execute([$menu_item_id, $menu_item_id]);

                    $success = "Thank you for your feedback! Review submitted.";
                    logAudit($pdo, $userId, "Reviewed menu item ID: " . $menu_item_id);
                } catch (PDOException $e) {
                    $error = "You have already reviewed this item or a database error occurred.";
                }
            }
        }
    }
}

// 2. Fetch User & Dashboard Datasets
try {
    // User wallet
    $stmt = $pdo->prepare("SELECT wallet_balance FROM teachers WHERE user_id = ?");
    $stmt->execute([$userId]);
    $userWallet = $stmt->fetch()['wallet_balance'] ?? 0.00;

    // Active orders
    $stmt = $pdo->prepare("SELECT id, token_number, pickup_time, status, total_price FROM orders WHERE user_id = ? AND status IN ('placed', 'accepted', 'preparing', 'ready') ORDER BY pickup_time ASC");
    $stmt->execute([$userId]);
    $activeOrders = $stmt->fetchAll();

    // Past orders (last 5)
    $stmt = $pdo->prepare("SELECT id, token_number, total_price, status, created_at FROM orders WHERE user_id = ? AND status IN ('collected', 'cancelled') ORDER BY created_at DESC LIMIT 5");
    $stmt->execute([$userId]);
    $pastOrders = $stmt->fetchAll();

    // Favorites list
    $stmt = $pdo->prepare("SELECT m.id, m.name, m.price, m.image_path, m.is_available FROM favorites f JOIN menu_items m ON f.menu_item_id = m.id WHERE f.user_id = ?");
    $stmt->execute([$userId]);
    $favorites = $stmt->fetchAll();

    // System notifications (global + teacher targeted)
    $stmt = $pdo->prepare("SELECT * FROM notifications WHERE (user_id IS NULL OR user_id = ?) ORDER BY created_at DESC LIMIT 5");
    $stmt->execute([$userId]);
    $notifications = $stmt->fetchAll();

    // Fetch all menu items for the review dropdown
    $menuItems = $pdo->query("SELECT id, name FROM menu_items ORDER BY name ASC")->fetchAll();

} catch (PDOException $e) {
    die("DB error: " . $e->getMessage());
}
?>

<?php require_once __DIR__ . '/../includes/navbar.php'; ?>

<div class="container px-4">
    <!-- Welcome banner (Teacher theme is slightly distinct, highlighting Priority Boost) -->
    <div class="row g-4 mb-4">
        <div class="col-12">
            <div class="card-glass p-4 bg-primary text-white" style="background: linear-gradient(135deg, #1e1b4b 0%, var(--primary) 100%);">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                    <div>
                        <h2 class="fw-bold mb-1">Hello, Professor <?php echo sanitize($_SESSION['username']); ?>!</h2>
                        <p class="mb-0 text-white-50"><i class="bi bi-lightning-charge text-warning me-1"></i>Teacher Priority Queue is Active. Your orders skip student lines for faster pickup.</p>
                    </div>
                    <div class="bg-white bg-opacity-10 p-3 rounded border border-white border-opacity-15 text-center d-flex flex-column align-items-center justify-content-center">
                        <span class="small text-white-50 uppercase d-block">Wallet Balance</span>
                        <div class="d-flex align-items-center gap-2 mt-1">
                            <h3 class="mb-0 fw-bold">₹<?php echo number_format($userWallet, 2); ?></h3>
                            <button class="btn btn-sm btn-link text-white p-0 text-decoration-none" data-bs-toggle="modal" data-bs-target="#rechargeModal" title="Add Credits" style="font-size: 16px; line-height: 1;"><i class="bi bi-plus-circle-fill"></i></button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i> <?php echo sanitize($error); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i> <?php echo sanitize($success); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <!-- Main grid layout -->
    <div class="row g-4 mb-5">
        
        <!-- Active & Past Orders Column -->
        <div class="col-lg-8">
            <!-- 1. Active Orders Tracker -->
            <div class="card-glass p-4 mb-4">
                <h5 class="fw-bold text-primary mb-3"><i class="bi bi-geo-alt me-2"></i>Active Orders Tracking</h5>
                <?php if (count($activeOrders) === 0): ?>
                    <div class="text-center py-4 text-secondary">
                        <p class="mb-0">No active orders. <a href="browse.php">Browse Menu to place an order</a></p>
                    </div>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($activeOrders as $ord): ?>
                            <div class="list-group-item d-flex justify-content-between align-items-center py-3 flex-wrap gap-2 px-0 bg-transparent">
                                <div>
                                    <h6 class="mb-1 fw-bold">Token: <?php echo $ord['token_number']; ?></h6>
                                    <span class="small text-secondary">Pickup: <?php echo date('h:i A', strtotime($ord['pickup_time'])); ?> | Total: ₹<?php echo number_format($ord['total_price'], 2); ?></span>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="status-badge status-<?php echo $ord['status']; ?>">
                                        <?php echo ucfirst($ord['status']); ?>
                                    </span>
                                    <a href="track.php?id=<?php echo $ord['id']; ?>" class="btn btn-sm btn-outline-primary">Track Live</a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- 2. Past Orders (History & Reorder) -->
            <div class="card-glass p-4">
                <h5 class="fw-bold text-primary mb-3"><i class="bi bi-clock-history me-2"></i>Meal History & Quick Reorder</h5>
                <?php if (count($pastOrders) === 0): ?>
                    <div class="text-center py-4 text-secondary">
                        <p class="mb-0">No previous orders found.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table align-middle responsive-card-table">
                            <thead>
                                <tr>
                                    <th>Token</th>
                                    <th>Date</th>
                                    <th>Total Paid</th>
                                    <th>Status</th>
                                    <th class="text-end">Reorder</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($pastOrders as $ord): ?>
                                    <tr>
                                        <td data-label="Token"><strong><?php echo $ord['token_number']; ?></strong></td>
                                        <td data-label="Date"><?php echo date('M d, Y h:i A', strtotime($ord['created_at'])); ?></td>
                                        <td data-label="Total Paid">₹<?php echo number_format($ord['total_price'], 2); ?></td>
                                        <td data-label="Status">
                                            <span class="status-badge status-<?php echo $ord['status']; ?>">
                                                <?php echo ucfirst($ord['status']); ?>
                                            </span>
                                        </td>
                                        <td data-label="Reorder" class="text-end">
                                            <a href="../auth/reorder.php?order_id=<?php echo $ord['id']; ?>" class="btn btn-sm btn-primary py-1"><i class="bi bi-arrow-repeat me-1"></i>Reorder</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Sidebar Actions: Favorites, Announcements, Review & Support -->
        <div class="col-lg-4">
            
            <!-- Favorites List Card -->
            <div class="card-glass p-4 mb-4">
                <h5 class="fw-bold text-primary mb-3"><i class="bi bi-star-fill text-warning me-2"></i>My Favorites</h5>
                <?php if (count($favorites) === 0): ?>
                    <p class="small text-secondary">No favorites saved yet. Star items on the Browse Menu to save them here!</p>
                <?php else: ?>
                    <div class="d-flex flex-column gap-3">
                        <?php foreach ($favorites as $fav): ?>
                            <div class="d-flex align-items-center justify-content-between">
                                <div class="d-flex align-items-center gap-2">
                                    <img src="../uploads/<?php echo sanitize($fav['image_path']); ?>" alt="food" style="width: 40px; height: 40px; object-fit: cover; border-radius: 6px;">
                                    <div>
                                        <span class="small fw-bold d-block"><?php echo sanitize($fav['name']); ?></span>
                                        <span class="text-success small fw-bold">₹<?php echo number_format($fav['price'], 2); ?></span>
                                    </div>
                                </div>
                                <button class="btn btn-sm btn-outline-primary" 
                                        onclick="addToCart(<?php echo $fav['id']; ?>, 1)" 
                                        <?php echo !$fav['is_available'] ? 'disabled' : ''; ?>>
                                    Add
                                </button>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Notifications / Broadcasts -->
            <div class="card-glass p-4 mb-4">
                <h5 class="fw-bold text-primary mb-3"><i class="bi bi-bell me-2"></i>Announcements</h5>
                <?php if (count($notifications) === 0): ?>
                    <p class="small text-secondary">No recent announcements from canteen management.</p>
                <?php else: ?>
                    <div class="d-flex flex-column gap-2.5">
                        <?php foreach ($notifications as $n): ?>
                            <div class="border-bottom pb-2">
                                <strong class="small d-block text-primary"><?php echo sanitize($n['title']); ?></strong>
                                <span class="small text-secondary" style="font-size: 0.8rem;"><?php echo sanitize($n['message']); ?></span>
                                <span class="d-block text-muted mt-1" style="font-size: 0.65rem;"><?php echo date('M d h:i A', strtotime($n['created_at'])); ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Action buttons: Rate Food / File Support -->
            <div class="card-glass p-4">
                <h5 class="fw-bold text-primary mb-3"><i class="bi bi-chat-left-text me-2"></i>Feedback & Help</h5>
                <div class="d-flex flex-column gap-2">
                    <button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#reviewModal">
                        <i class="bi bi-star me-2"></i>Rate & Review Food
                    </button>
                    <button class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#problemModal">
                        <i class="bi bi-exclamation-octagon me-2"></i>Report a Problem
                    </button>
                </div>
            </div>

        </div>
    </div>
</div>

<!-- Modal: Rate & Review Food -->
<div class="modal fade" id="reviewModal" tabindex="-1" aria-labelledby="reviewModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="dashboard.php" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo getCSRFToken(); ?>">
                <input type="hidden" name="action" value="submit_review">

                <div class="modal-header">
                    <h5 class="modal-title fw-bold" id="reviewModalLabel">Rate Food Item</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body px-4">
                    <div class="mb-3">
                        <label for="review-food" class="form-label text-secondary small fw-bold">Select Food Item</label>
                        <select class="form-select form-glass-input" id="review-food" name="menu_item_id" required>
                            <option value="">Select food...</option>
                            <?php foreach ($menuItems as $m): ?>
                                <option value="<?php echo $m['id']; ?>"><?php echo sanitize($m['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="review-rating" class="form-label text-secondary small fw-bold">Rating (Stars)</label>
                        <select class="form-select form-glass-input" id="review-rating" name="rating" required>
                            <option value="5">5 - Excellent</option>
                            <option value="4">4 - Good</option>
                            <option value="3">3 - Average</option>
                            <option value="2">2 - Poor</option>
                            <option value="1">1 - Terrible</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="review-text" class="form-label text-secondary small fw-bold">Review Comment</label>
                        <textarea class="form-control form-glass-input" id="review-text" name="review" rows="3" required placeholder="Write your thoughts..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">Submit Review</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Report a Problem -->
<div class="modal fade" id="problemModal" tabindex="-1" aria-labelledby="problemModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="dashboard.php" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo getCSRFToken(); ?>">
                <input type="hidden" name="action" value="report_problem">

                <div class="modal-header">
                    <h5 class="modal-title fw-bold" id="problemModalLabel">Report Problem</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body px-4">
                    <div class="mb-3">
                        <label for="prob-title" class="form-label text-secondary small fw-bold">Title (Short Summary)</label>
                        <input type="text" class="form-control form-glass-input" id="prob-title" name="title" required placeholder="e.g., Payment failed but debited">
                    </div>
                    <div class="mb-3">
                        <label for="prob-order" class="form-label text-secondary small fw-bold">Linked Order ID (Optional)</label>
                        <input type="number" class="form-control form-glass-input" id="prob-order" name="order_id" placeholder="e.g., 42">
                    </div>
                    <div class="mb-3">
                        <label for="prob-desc" class="form-label text-secondary small fw-bold">Description Details</label>
                        <textarea class="form-control form-glass-input" id="prob-desc" name="description" rows="4" required placeholder="Explain the problem in detail..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-danger">Submit Report</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Cart script integration for quick favorites buy -->
<script src="<?php echo BASE_URL; ?>assets/js/cart.js"></script>

<!-- Recharge Modal -->
<div class="modal fade" id="rechargeModal" tabindex="-1" aria-labelledby="rechargeModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content yg-modal-content border-0 card-glass" style="border-radius: var(--border-radius-lg);">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold text-primary" id="rechargeModalLabel"><i class="bi bi-wallet2 me-2"></i>Add Wallet Credits</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo getCSRFToken(); ?>">
                <input type="hidden" name="action" value="recharge_wallet">
                <div class="modal-body py-4">
                    <p class="small text-secondary mb-3">Simulate adding digital currency credits into your professor account.</p>
                    <div class="mb-3">
                        <label for="recharge_amount" class="form-label text-secondary small fw-bold">Select or Enter Amount (₹)</label>
                        <div class="d-flex gap-2 mb-3">
                            <button type="button" class="yg-btn yg-btn-outline py-2 flex-grow-1" onclick="document.getElementById('recharge_amount').value = 100">₹100</button>
                            <button type="button" class="yg-btn yg-btn-outline py-2 flex-grow-1" onclick="document.getElementById('recharge_amount').value = 200">₹200</button>
                            <button type="button" class="yg-btn yg-btn-outline py-2 flex-grow-1" onclick="document.getElementById('recharge_amount').value = 500">₹500</button>
                        </div>
                        <input type="number" class="yg-input w-100" id="recharge_amount" name="recharge_amount" min="10" max="5000" required placeholder="Enter custom amount (e.g. 150)" style="border-radius: 12px;">
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="yg-btn yg-btn-outline" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="yg-btn yg-btn-primary">Add Credits</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>