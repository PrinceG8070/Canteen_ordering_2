<?php
/**
 * Checkout Process Handler
 * College Canteen Ordering & Management System
 */

require_once __DIR__ . '/../includes/auth_helper.php';
require_once __DIR__ . '/../includes/inventory_helper.php';

// Access restrictions
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: cart.php");
    exit();
}

// Validate CSRF
if (!isset($_POST['csrf_token']) || !validateCSRFToken($_POST['csrf_token'])) {
    http_response_code(403);
    die("CSRF Token validation failed.");
}

// Validate and consume checkout double-submit token
$checkoutToken = $_POST['checkout_token'] ?? '';
if (empty($checkoutToken) || !isset($_SESSION['checkout_token']) || $checkoutToken !== $_SESSION['checkout_token']) {
    die("Error: This order has already been processed. Please check your Order History.");
}
unset($_SESSION['checkout_token']);

$userId = $_SESSION['user_id'];
$userRole = $_SESSION['user_role'];

if (empty($_SESSION['cart'])) {
    header("Location: browse.php");
    exit();
}

$pickup_time = $_POST['pickup_time'] ?? '';
$payment_method = $_POST['payment_method'] ?? 'cash';

if (empty($pickup_time)) {
    header("Location: cart.php?err=time");
    exit();
}

try {
    $pdo->beginTransaction();

    // 1. Verify Slot Capacity Limits
    $maxOrders = (int)getSystemSetting($pdo, 'max_orders_per_slot', DEFAULT_MAX_ORDERS_PER_SLOT);
    $stmtCheck = $pdo->prepare("SELECT COUNT(*) AS count FROM orders WHERE pickup_time = ? AND status != 'cancelled'");
    $stmtCheck->execute([$pickup_time]);
    $slotCount = $stmtCheck->fetch()['count'];

    if ($slotCount >= $maxOrders) {
        $pdo->rollBack();
        die("Error: Selected pickup slot is full. Please choose another time.");
    }

    // 2. Fetch cart items and calculate totals
    $placeholders = implode(',', array_fill(0, count($_SESSION['cart']), '?'));
    $stmt = $pdo->prepare("
        SELECT id, name, price, remaining_quantity, is_available 
        FROM menu_items 
        WHERE id IN ($placeholders)
    ");
    $stmt->execute(array_keys($_SESSION['cart']));
    $dbItems = $stmt->fetchAll();

    $subtotal = 0.00;
    $orderItemsData = [];

    foreach ($dbItems as $item) {
        $qty = $_SESSION['cart'][$item['id']];
        if (!$item['is_available'] || $qty > $item['remaining_quantity']) {
            $pdo->rollBack();
            die("Error: " . $item['name'] . " is currently out of stock or daily limit exceeded.");
        }
        $itemTotal = $item['price'] * $qty;
        $subtotal += $itemTotal;
        
        $orderItemsData[] = [
            'menu_item_id' => $item['id'],
            'quantity' => $qty,
            'price' => $item['price']
        ];
    }

    // Apply Coupon
    $discount = 0.00;
    $couponCode = $_SESSION['coupon_code'] ?? '';
    $couponId = null;
    if ($couponCode) {
        $stmtCoupon = $pdo->prepare("SELECT id, discount_percent FROM coupons WHERE code = ? AND expiry_date >= CURDATE() AND is_active = 1");
        $stmtCoupon->execute([$couponCode]);
        $cData = $stmtCoupon->fetch();
        if ($cData) {
            $couponId = (int)$cData['id'];
            
            // Verification: check if already used
            $stmtCheck = $pdo->prepare("SELECT COUNT(*) FROM coupon_usage WHERE user_id = ? AND coupon_id = ?");
            $stmtCheck->execute([$userId, $couponId]);
            if ($stmtCheck->fetchColumn() > 0) {
                $pdo->rollBack();
                die("Error: Coupon already used.");
            }
            
            $discountPct = (int)$cData['discount_percent'];
            $discount = ($subtotal * $discountPct) / 100;
        }
    }

    $taxable = $subtotal - $discount;
    $gst = ($taxable * 5) / 100;
    $total = $taxable + $gst;

    // 3. Process Wallet Payment if chosen
    $payment_status = 'pending';
    if ($payment_method === 'wallet') {
        $walletTable = ($userRole === 'teacher') ? 'teachers' : 'students';
        // Fetch current wallet balance
        $stmtWallet = $pdo->prepare("SELECT wallet_balance FROM $walletTable WHERE user_id = ? FOR UPDATE");
        $stmtWallet->execute([$userId]);
        $balance = $stmtWallet->fetch()['wallet_balance'] ?? 0.00;

        if ($balance < $total) {
            $pdo->rollBack();
            die("Error: Insufficient wallet balance.");
        }

        // Deduct wallet
        $stmtDeduct = $pdo->prepare("UPDATE $walletTable SET wallet_balance = wallet_balance - ? WHERE user_id = ?");
        $stmtDeduct->execute([$total, $userId]);
        $payment_status = 'completed';
    }

    // 4. Generate digital token number (Teacher starts with T, Student with S)
    $stmtCount = $pdo->prepare("SELECT COUNT(*) AS count FROM orders WHERE DATE(created_at) = CURDATE()");
    $stmtCount->execute();
    $dayCount = $stmtCount->fetch()['count'] ?? 0;
    
    $prefix = ($userRole === 'teacher') ? 'T' : 'S';
    $token_number = $prefix . str_pad($dayCount + 1, 3, '0', STR_PAD_LEFT);

    // Queue priority value: teachers get 0, students get 1
    $queue_priority = ($userRole === 'teacher') ? 0 : 1;

    // 5. Insert order
    $stmtOrder = $pdo->prepare("
        INSERT INTO orders (user_id, token_number, pickup_time, status, total_price, payment_method, payment_status, queue_priority) 
        VALUES (?, ?, ?, 'placed', ?, ?, ?, ?)
    ");
    $stmtOrder->execute([
        $userId, $token_number, $pickup_time, $total, $payment_method, $payment_status, $queue_priority
    ]);
    $orderId = $pdo->lastInsertId();

    // If coupon was applied, log its usage
    if ($couponId) {
        $stmtLogCoupon = $pdo->prepare("INSERT INTO coupon_usage (user_id, coupon_id) VALUES (?, ?)");
        $stmtLogCoupon->execute([$userId, $couponId]);
    }

    // 6. Insert order items
    $stmtItemInsert = $pdo->prepare("INSERT INTO order_items (order_id, menu_item_id, quantity, price) VALUES (?, ?, ?, ?)");
    foreach ($orderItemsData as $oi) {
        $stmtItemInsert->execute([$orderId, $oi['menu_item_id'], $oi['quantity'], $oi['price']]);
    }

    // 7. Reduce Inventory
    reduceInventoryForOrder($pdo, $orderId);

    // 8. Log in Audit logs
    logAudit($pdo, $userId, "Placed order ID #{$orderId} with Token: {$token_number}. Pay: {$payment_method}.");

    // Commit Transaction
    $pdo->commit();

    // Clear session cart
    unset($_SESSION['cart']);
    unset($_SESSION['coupon_code']);

    // Set success notification
    $_SESSION['order_success'] = $orderId;
    
    $rolePath = ($userRole === 'teacher') ? 'teacher' : 'student';
    header("Location: ../" . $rolePath . "/success.php?id=" . $orderId);
    exit();

} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Checkout error: " . $e->getMessage());
    die("Checkout Transaction Failed. Please contact administrator.");
}