<?php
/**
 * Digital Receipt Page
 * College Canteen Ordering & Management System
 */

$pageTitle = "Order Receipt";
require_once __DIR__ . '/../includes/header.php';
requireRole(['student', 'teacher']);

use chillerlan\QRCode\QRCode;

$userId = $_SESSION['user_id'];
$orderId = (int)($_GET['id'] ?? 0);

if ($orderId <= 0) {
    header("Location: history.php");
    exit();
}

try {
    // 1. Fetch Order and Customer profile details
    $stmt = $pdo->prepare("
        SELECT o.*, u.name AS customer_name, u.email AS customer_email, u.role AS customer_role,
               COALESCE(s.college_id, t.college_id) AS college_id,
               COALESCE(s.department, t.department) AS department
        FROM orders o
        JOIN users u ON o.user_id = u.user_id
        LEFT JOIN students s ON u.user_id = s.user_id AND u.role = 'STUDENT'
        LEFT JOIN teachers t ON u.user_id = t.user_id AND u.role = 'TEACHER'
        WHERE o.id = ?
    ");
    $stmt->execute([$orderId]);
    $order = $stmt->fetch();

    if (!$order) {
        die("<div class='container text-center py-5'><h4>Receipt not found.</h4><a href='history.php'>Back to History</a></div>");
    }

    // Security: Only owner or admin can view
    if ((int)$order['user_id'] !== (int)$userId && $_SESSION['user_role'] !== 'admin') {
        die("<div class='container text-center py-5'><h4>Access Denied. You do not own this receipt.</h4><a href='history.php'>Back to History</a></div>");
    }

    // 2. Fetch Order Items
    $stmtItems = $pdo->prepare("
        SELECT oi.*, m.name AS item_name, m.is_veg
        FROM order_items oi
        JOIN menu_items m ON oi.menu_item_id = m.id
        WHERE oi.order_id = ?
    ");
    $stmtItems->execute([$orderId]);
    $items = $stmtItems->fetchAll();

    // 3. Mathematical Subtotal, Discount & Tax calculations
    $subtotal = 0.00;
    foreach ($items as $item) {
        $subtotal += $item['price'] * $item['quantity'];
    }
    
    $total = (float)$order['total_price'];
    $discount = $subtotal - ($total / 1.05);
    if ($discount < 0.01) {
        $discount = 0.00;
    }
    $taxable = $subtotal - $discount;
    $gst = $taxable * 0.05;

    // Format Order ID: YG + Ymd + 4-digit padded order ID
    $formattedOrderId = 'YG' . date('Ymd', strtotime($order['created_at'])) . str_pad($order['id'], 4, '0', STR_PAD_LEFT);

    // 4. Generate secure QR code data URI
    $qrData = json_encode([
        'token' => $order['token_number'],
        'order_id' => $order['id'],
        'total' => $order['total_price'],
        'pay_status' => $order['payment_status'],
        'signature' => hash_hmac('sha256', $order['token_number'] . '|' . $order['id'], 'canteen_secret_key')
    ]);
    
    $qrcode = new QRCode();
    $qrSvgURI = $qrcode->render($qrData);

} catch (PDOException $e) {
    error_log("Receipt page DB error: " . $e->getMessage());
    die("Error loading receipt details.");
}
?>

<?php require_once __DIR__ . '/../includes/navbar.php'; ?>

<!-- Print Styles -->
<style>
@media print {
    body * {
        visibility: hidden;
    }
    .print-area, .print-area * {
        visibility: visible;
    }
    .print-area {
        position: absolute;
        left: 0;
        top: 0;
        width: 100%;
        background: white !important;
        color: black !important;
        box-shadow: none !important;
        border: none !important;
        padding: 0 !important;
    }
    .no-print {
        display: none !important;
    }
}
</style>

<div class="container py-5 d-flex flex-column align-items-center">
    <div class="card-glass p-4 p-sm-5 print-area" style="max-width: 600px; width: 100%; border-radius: var(--border-radius-lg);">
        
        <!-- Canteen Branding Header -->
        <div class="text-center pb-3 border-bottom border-secondary border-opacity-10 mb-4">
            <h3 class="fw-bold text-primary mb-1">
                <img src="<?php echo BASE_URL; ?>assets/images/logo.png" alt="Logo" style="width: 32px; height: 32px; border-radius: 50%; vertical-align: middle;" class="me-1"> YummyGo
            </h3>
            <span class="text-secondary small fw-medium" style="letter-spacing: 0.05em;">YOUR FAVORITE SNACK STOP</span><br>
            <span class="text-muted small">Campus Canteen Receipt</span>
        </div>

        <!-- Order Metadata Grid -->
        <div class="row g-3 mb-4 text-start">
            <div class="col-6">
                <span class="text-secondary small d-block">Order ID</span>
                <strong class="text-primary"><?php echo $formattedOrderId; ?></strong>
            </div>
            <div class="col-6 text-end">
                <span class="text-secondary small d-block">Token Number</span>
                <span class="badge bg-success-subtle text-success-emphasis fw-bold fs-6 px-3"><?php echo $order['token_number']; ?></span>
            </div>
            <div class="col-6">
                <span class="text-secondary small d-block">Order Date & Time</span>
                <span class="text-secondary fw-semibold"><?php echo date('M d, Y h:i A', strtotime($order['created_at'])); ?></span>
            </div>
            <div class="col-6 text-end">
                <span class="text-secondary small d-block">Scheduled Pickup</span>
                <span class="text-secondary fw-semibold"><?php echo date('h:i A', strtotime($order['pickup_time'])); ?></span>
            </div>
        </div>

        <!-- Customer Metadata Grid -->
        <div class="bg-body-secondary bg-opacity-50 p-3 rounded-3 border mb-4 text-start" style="background-color: var(--bg-secondary) !important; border-color: var(--border-color) !important; border-radius: 12px !important;">
            <h6 class="fw-bold text-primary mb-2.5"><i class="bi bi-person-badge me-2"></i>Customer Info</h6>
            <div class="row g-2 small text-secondary">
                <div class="col-4 fw-medium">Name:</div>
                <div class="col-8 text-end text-primary fw-semibold"><?php echo htmlspecialchars($order['customer_name']); ?></div>
                
                <div class="col-4 fw-medium">College ID:</div>
                <div class="col-8 text-end text-primary fw-semibold"><?php echo htmlspecialchars($order['college_id']); ?></div>
                
                <div class="col-4 fw-medium">Role / Dept:</div>
                <div class="col-8 text-end text-primary fw-semibold" style="text-transform: capitalize;"><?php echo strtolower($order['customer_role']); ?> (<?php echo htmlspecialchars($order['department'] ?? 'General'); ?>)</div>
            </div>
        </div>

        <!-- Receipt Dotted Break -->
        <div class="text-center text-muted mb-3" style="letter-spacing: 0.5em; overflow: hidden; white-space: nowrap;">----------------------------------------------------------------</div>

        <!-- Items Table -->
        <div class="table-responsive mb-4 text-start">
            <table class="table table-borderless align-middle mb-0">
                <thead>
                    <tr class="border-bottom border-secondary border-opacity-10 text-secondary small fw-bold">
                        <th>Food Item</th>
                        <th class="text-center" style="width: 15%;">Qty</th>
                        <th class="text-end" style="width: 20%;">Price</th>
                        <th class="text-end" style="width: 25%;">Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $item): ?>
                        <tr class="border-bottom border-secondary border-opacity-5 small text-secondary">
                            <td>
                                <span class="<?php echo $item['is_veg'] ? 'badge-veg' : 'badge-nonveg'; ?> p-1 fs-9 me-1.5"></span>
                                <span class="fw-semibold"><?php echo htmlspecialchars($item['item_name']); ?></span>
                            </td>
                            <td class="text-center"><?php echo $item['quantity']; ?></td>
                            <td class="text-end">₹<?php echo number_format($item['price'], 2); ?></td>
                            <td class="text-end fw-semibold">₹<?php echo number_format($item['price'] * $item['quantity'], 2); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Totals Details Breakdown -->
        <div class="d-flex flex-column align-items-end text-start mb-4 small text-secondary">
            <div style="width: 100%; max-width: 280px;">
                <div class="d-flex justify-content-between py-1">
                    <span>Subtotal:</span>
                    <span>₹<?php echo number_format($subtotal, 2); ?></span>
                </div>
                <?php if ($discount > 0.01): ?>
                    <div class="d-flex justify-content-between py-1 text-danger">
                        <span>Discount:</span>
                        <span>-₹<?php echo number_format($discount, 2); ?></span>
                    </div>
                <?php endif; ?>
                <div class="d-flex justify-content-between py-1">
                    <span>GST (5%):</span>
                    <span>₹<?php echo number_format($gst, 2); ?></span>
                </div>
                <div class="d-flex justify-content-between border-top pt-2 fw-bold text-primary fs-5">
                    <span>Final Paid:</span>
                    <span>₹<?php echo number_format($total, 2); ?></span>
                </div>
            </div>
        </div>

        <!-- Receipt Dotted Break -->
        <div class="text-center text-muted mb-4" style="letter-spacing: 0.5em; overflow: hidden; white-space: nowrap;">----------------------------------------------------------------</div>

        <!-- QR Code & Final Validation -->
        <div class="d-flex flex-column align-items-center mb-4">
            <div class="p-3 bg-white rounded shadow-sm d-inline-block mb-3" style="border: 1px solid var(--border-color); border-radius: 16px !important;">
                <img src="<?php echo $qrSvgURI; ?>" alt="Verification QR Code" style="width: 140px; height: 140px;">
            </div>
            <p class="small text-muted text-center mb-1">Verify payment status & collect food using QR at the counter.</p>
            <span class="small text-secondary">Payment Method: <strong class="text-primary" style="text-transform: uppercase;"><?php echo $order['payment_method']; ?></strong> | Status: <strong class="text-success"><?php echo ucfirst($order['payment_status']); ?></strong></span>
        </div>

        <div class="text-center text-muted small border-top border-secondary border-opacity-10 pt-3">
            <p class="mb-0">Thank you for ordering with YummyGo. Enjoy your meal!</p>
        </div>

    </div>

    <!-- Actions Row -->
    <div class="d-flex gap-2 justify-content-center w-100 mt-4 no-print" style="max-width: 600px;">
        <button onclick="window.print()" class="yg-btn yg-btn-outline px-4 py-2.5 justify-content-center gap-1.5" style="border-radius: 12px; font-size: 14px; flex: 1;">
            <i class="bi bi-printer"></i> Print Receipt
        </button>
        <a href="../reports/invoice.php?order_id=<?php echo $order['id']; ?>" class="yg-btn yg-btn-outline px-4 py-2.5 justify-content-center gap-1.5" target="_blank" style="border-radius: 12px; font-size: 14px; flex: 1;">
            <i class="bi bi-file-earmark-pdf"></i> Download PDF
        </a>
        <a href="track.php?id=<?php echo $order['id']; ?>" class="yg-btn yg-btn-primary px-4 py-2.5 justify-content-center gap-1.5" style="border-radius: 12px; font-size: 14px; flex: 1;">
            <i class="bi bi-geo-alt"></i> Track Order
        </a>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
