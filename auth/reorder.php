<?php
/**
 * Quick Reorder Processor
 * College Canteen Ordering & Management System
 */

require_once __DIR__ . '/../includes/auth_helper.php';

// Allow only student and teacher roles
if (!isLoggedIn() || !hasRole(['student', 'teacher'])) {
    header("Location: ../login.php");
    exit();
}

$orderId = (int)($_GET['order_id'] ?? 0);
if ($orderId <= 0) {
    header("Location: ../index.php");
    exit();
}

try {
    // 1. Fetch order ownership check
    $stmt = $pdo->prepare("SELECT user_id FROM orders WHERE id = ?");
    $stmt->execute([$orderId]);
    $order = $stmt->fetch();

    if (!$order || (int)$order['user_id'] !== (int)$_SESSION['user_id']) {
        die("Unauthorized access or order not found.");
    }

    // 2. Fetch order items joined with menu_items
    $stmtItems = $pdo->prepare("
        SELECT oi.menu_item_id, oi.quantity, m.name 
        FROM order_items oi
        JOIN menu_items m ON oi.menu_item_id = m.id
        WHERE oi.order_id = ?
    ");
    $stmtItems->execute([$orderId]);
    $items = $stmtItems->fetchAll();

    if (empty($items)) {
        die("No items found in this order.");
    }

    // Initialize cart if not set
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }

    $skippedItems = [];

    // 3. Add to cart checking availability and current stock limits
    foreach ($items as $item) {
        $itemId = $item['menu_item_id'];
        $qty = $item['quantity'];
        $itemName = $item['name'];
        
        $stmtStock = $pdo->prepare("SELECT remaining_quantity, is_available FROM menu_items WHERE id = ?");
        $stmtStock->execute([$itemId]);
        $food = $stmtStock->fetch();
        
        if ($food && $food['is_available'] && (int)$food['remaining_quantity'] > 0) {
            $finalQty = min($qty, (int)$food['remaining_quantity']);
            if ($finalQty > 0) {
                // Add to cart (accumulate if already in cart)
                $_SESSION['cart'][$itemId] = ($_SESSION['cart'][$itemId] ?? 0) + $finalQty;
            }
            if ($finalQty < $qty) {
                $skippedItems[] = "$itemName (Adjusted to $finalQty)";
            }
        } else {
            $skippedItems[] = $itemName;
        }
    }

    if (!empty($skippedItems)) {
        $_SESSION['reorder_skipped'] = $skippedItems;
    }

    // Redirect to cart
    $role = $_SESSION['user_role'];
    header("Location: ../" . $role . "/cart.php");
    exit();

} catch (PDOException $e) {
    error_log("Reorder error: " . $e->getMessage());
    die("Database error occurred while processing reorder.");
}
