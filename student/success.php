<?php
/**
 * Order Success Page
 * College Canteen Ordering & Management System
 */

$pageTitle = "Order Successful";
require_once __DIR__ . '/../includes/header.php';
requireRole(['student', 'teacher']);

$userId = $_SESSION['user_id'];
$orderId = (int)($_GET['id'] ?? 0);

if ($orderId <= 0) {
    header("Location: browse.php");
    exit();
}

try {
    // Fetch order details and verify ownership
    $stmt = $pdo->prepare("
        SELECT o.*, u.role
        FROM orders o
        JOIN users u ON o.user_id = u.user_id
        WHERE o.id = ?
    ");
    $stmt->execute([$orderId]);
    $order = $stmt->fetch();

    if (!$order) {
        die("<div class='container text-center py-5'><h4>Order not found.</h4><a href='browse.php'>Back to Menu</a></div>");
    }

    if ((int)$order['user_id'] !== (int)$userId && $_SESSION['user_role'] !== 'admin') {
        die("<div class='container text-center py-5'><h4>Access Denied. You do not own this order.</h4><a href='browse.php'>Back to Menu</a></div>");
    }

    // Format Order ID: YG + Ymd + 4-digit padded order ID
    $formattedOrderId = 'YG' . date('Ymd', strtotime($order['created_at'])) . str_pad($order['id'], 4, '0', STR_PAD_LEFT);

} catch (PDOException $e) {
    error_log("Success page DB error: " . $e->getMessage());
    die("Error loading success data.");
}
?>

<?php require_once __DIR__ . '/../includes/navbar.php'; ?>

<div class="container py-5 d-flex justify-content-center">
    <div class="card-glass p-4 p-sm-5 text-center" style="max-width: 520px; width: 100%; border-radius: var(--border-radius-lg);">
        <div class="mb-4">
            <div class="d-inline-flex align-items-center justify-content-center bg-success text-white rounded-circle shadow-sm" style="width: 80px; height: 80px; font-size: 2.5rem; background: linear-gradient(135deg, #10B981 0%, #059669 100%) !important;">
                <i class="bi bi-check-lg"></i>
            </div>
            <h2 class="fw-bold text-success mt-3 mb-1">Order Confirmed</h2>
            <p class="text-secondary small">Your order has been received and sent to the kitchen.</p>
        </div>

        <!-- Order Summary Details Card -->
        <div class="bg-body-secondary bg-opacity-50 p-4 rounded-3 border text-start mb-4" style="background-color: var(--bg-secondary) !important; border-color: var(--border-color) !important; border-radius: 16px !important;">
            <div class="d-flex justify-content-between align-items-center mb-2.5 py-1 border-bottom border-opacity-10">
                <span class="text-secondary small fw-medium">Order ID</span>
                <span class="text-primary fw-bold"><?php echo $formattedOrderId; ?></span>
            </div>
            <div class="d-flex justify-content-between align-items-center mb-2.5 py-1 border-bottom border-opacity-10">
                <span class="text-secondary small fw-medium">Token Number</span>
                <span class="badge bg-success-subtle text-success-emphasis fs-6 px-3 py-1 fw-bold"><?php echo $order['token_number']; ?></span>
            </div>
            <div class="d-flex justify-content-between align-items-center mb-2.5 py-1 border-bottom border-opacity-10">
                <span class="text-secondary small fw-medium">Order Status</span>
                <span class="status-badge status-placed"><?php echo strtoupper($order['status']); ?></span>
            </div>
            <div class="d-flex justify-content-between align-items-center mb-2.5 py-1 border-bottom border-opacity-10">
                <span class="text-secondary small fw-medium">Pickup Time</span>
                <span class="text-secondary fw-semibold"><?php echo date('h:i A', strtotime($order['pickup_time'])); ?></span>
            </div>
            <div class="d-flex justify-content-between align-items-center mb-2.5 py-1 border-bottom border-opacity-10">
                <span class="text-secondary small fw-medium">Payment Option</span>
                <span class="text-secondary fw-semibold" style="text-transform: capitalize;"><?php echo $order['payment_method']; ?></span>
            </div>
            <div class="d-flex justify-content-between align-items-center pt-2">
                <span class="text-secondary small fw-medium">Total Paid</span>
                <span class="fs-5 fw-bold text-primary">₹<?php echo number_format($order['total_price'], 2); ?></span>
            </div>
        </div>

        <!-- Action Links -->
        <div class="d-flex flex-column gap-2 mb-2">
            <div class="row g-2">
                <div class="col-6">
                    <a href="receipt.php?id=<?php echo $order['id']; ?>" class="yg-btn yg-btn-outline w-100 justify-content-center gap-1.5 py-2.5" style="border-radius: 12px; font-size: 14px;">
                        <i class="bi bi-receipt"></i> View Receipt
                    </a>
                </div>
                <div class="col-6">
                    <a href="../reports/invoice.php?order_id=<?php echo $order['id']; ?>" class="yg-btn yg-btn-outline w-100 justify-content-center gap-1.5 py-2.5" target="_blank" style="border-radius: 12px; font-size: 14px;">
                        <i class="bi bi-file-earmark-pdf"></i> Download PDF
                    </a>
                </div>
            </div>
            
            <a href="track.php?id=<?php echo $order['id']; ?>" class="yg-btn yg-btn-primary w-100 justify-content-center gap-1.5 py-3" style="border-radius: 12px; font-size: 15px;">
                <i class="bi bi-geo-alt"></i> Track Order
            </a>

            <div class="row g-2 mt-1">
                <div class="col-6">
                    <a href="history.php" class="btn btn-outline-secondary w-100 py-2" style="border-radius: 12px; font-size: 14px;">
                        <i class="bi bi-journal-text me-1"></i> Order History
                    </a>
                </div>
                <div class="col-6">
                    <a href="browse.php" class="btn btn-primary w-100 py-2" style="border-radius: 12px; font-size: 14px;">
                        <i class="bi bi-search me-1"></i> Order More Food
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
