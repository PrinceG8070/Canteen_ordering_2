<?php
/**
 * Cart AJAX Actions Handler API
 * College Canteen Ordering & Management System
 */

// Return JSON headers
header('Content-Type: application/json');

require_once __DIR__ . '/../includes/auth_helper.php';

// Allow only student and teacher roles
if (!isLoggedIn() || !hasRole(['student', 'teacher'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized access.']);
    exit();
}

// Validate CSRF token
if (empty($_POST['csrf_token']) || !validateCSRFToken($_POST['csrf_token'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'CSRF token validation failed.']);
    exit();
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';

if (empty($action)) {
    echo json_encode(['success' => false, 'message' => 'No action specified.']);
    exit();
}

// Ensure cart array exists in session
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

/**
 * Calculates the current total price of the cart including discount and GST.
 * @param PDO $pdo
 * @return float
 */
function getCartTotal($pdo) {
    $subtotal = 0.00;
    if (!empty($_SESSION['cart'])) {
        $placeholders = implode(',', array_fill(0, count($_SESSION['cart']), '?'));
        $stmt = $pdo->prepare("SELECT id, price FROM menu_items WHERE id IN ($placeholders)");
        $stmt->execute(array_keys($_SESSION['cart']));
        $dbItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $prices = [];
        foreach ($dbItems as $item) {
            $prices[$item['id']] = (float)$item['price'];
        }
        
        foreach ($_SESSION['cart'] as $itemId => $qty) {
            if (isset($prices[$itemId])) {
                $subtotal += $prices[$itemId] * $qty;
            }
        }
    }
    
    // Coupon Code Handling
    $discount = 0.00;
    $couponCode = $_SESSION['coupon_code'] ?? '';
    if ($couponCode) {
        $stmt = $pdo->prepare("SELECT discount_percent FROM coupons WHERE code = ? AND expiry_date >= CURDATE() AND is_active = 1");
        $stmt->execute([$couponCode]);
        $cData = $stmt->fetch();
        if ($cData) {
            $discountPct = (int)$cData['discount_percent'];
            $discount = ($subtotal * $discountPct) / 100;
        } else {
            unset($_SESSION['coupon_code']);
        }
    }
    
    $taxable = $subtotal - $discount;
    $gst = ($taxable * 5) / 100;
    return (float)($taxable + $gst);
}

try {
    switch ($action) {
        case 'add':
            $itemId = (int)($_POST['item_id'] ?? 0);
            $quantity = (int)($_POST['quantity'] ?? 1);
            
            if ($itemId <= 0 || $quantity <= 0) {
                echo json_encode(['success' => false, 'message' => 'Invalid parameters.']);
                exit();
            }

            // Check availability and stock
            $stmt = $pdo->prepare("SELECT remaining_quantity, is_available, name FROM menu_items WHERE id = ?");
            $stmt->execute([$itemId]);
            $item = $stmt->fetch();

            if (!$item || !$item['is_available']) {
                echo json_encode(['success' => false, 'message' => 'Food item is currently sold out.']);
                exit();
            }

            // Calculate current total quantity in cart
            $currentCartQty = $_SESSION['cart'][$itemId] ?? 0;
            $newQty = $currentCartQty + $quantity;

            if ($newQty > $item['remaining_quantity']) {
                echo json_encode([
                    'success' => false, 
                    'message' => "Only {$item['remaining_quantity']} servings of {$item['name']} are left."
                ]);
                exit();
            }

            $_SESSION['cart'][$itemId] = $newQty;
            $totalItems = array_sum($_SESSION['cart']);
            echo json_encode([
                'success' => true, 
                'message' => "Added {$item['name']} to cart.", 
                'cart_count' => $totalItems,
                'total' => getCartTotal($pdo),
                'cart' => $_SESSION['cart']
            ]);
            break;
 
        case 'update':
            $itemId = (int)($_POST['item_id'] ?? 0);
            $quantity = (int)($_POST['quantity'] ?? 0);
 
            if ($itemId <= 0 || $quantity < 0) {
                echo json_encode(['success' => false, 'message' => 'Invalid parameters.']);
                exit();
            }
 
            if ($quantity === 0) {
                unset($_SESSION['cart'][$itemId]);
                $msg = "Item removed.";
            } else {
                // Check stock
                $stmt = $pdo->prepare("SELECT remaining_quantity, name FROM menu_items WHERE id = ?");
                $stmt->execute([$itemId]);
                $item = $stmt->fetch();
 
                if ($quantity > $item['remaining_quantity']) {
                    echo json_encode([
                        'success' => false, 
                        'message' => "Only {$item['remaining_quantity']} servings of {$item['name']} are available."
                    ]);
                    exit();
                }
                $_SESSION['cart'][$itemId] = $quantity;
                $msg = "Quantity updated.";
            }
 
            $totalItems = array_sum($_SESSION['cart']);
            echo json_encode([
                'success' => true, 
                'message' => $msg, 
                'cart_count' => $totalItems,
                'total' => getCartTotal($pdo),
                'cart' => $_SESSION['cart']
            ]);
            break;
 
        case 'remove':
            $itemId = (int)($_POST['item_id'] ?? 0);
            if (isset($_SESSION['cart'][$itemId])) {
                unset($_SESSION['cart'][$itemId]);
            }
            $totalItems = array_sum($_SESSION['cart']);
            echo json_encode([
                'success' => true, 
                'message' => 'Item removed from cart.', 
                'cart_count' => $totalItems,
                'total' => getCartTotal($pdo),
                'cart' => $_SESSION['cart']
            ]);
            break;
 
        case 'clear':
            $_SESSION['cart'] = [];
            echo json_encode([
                'success' => true, 
                'message' => 'Cart cleared.', 
                'cart_count' => 0,
                'total' => 0.00,
                'cart' => []
            ]);
            break;

        case 'get':
            // Fetch detailed cart info
            $cartItems = [];
            $subtotal = 0.00;
            
            if (!empty($_SESSION['cart'])) {
                // Prepare IN clause placeholders
                $placeholders = implode(',', array_fill(0, count($_SESSION['cart']), '?'));
                $stmt = $pdo->prepare("
                    SELECT m.*, c.name AS category_name 
                    FROM menu_items m
                    LEFT JOIN categories c ON m.category_id = c.id
                    WHERE m.id IN ($placeholders)
                ");
                $stmt->execute(array_keys($_SESSION['cart']));
                $dbItems = $stmt->fetchAll();

                foreach ($dbItems as $item) {
                    $qty = $_SESSION['cart'][$item['id']];
                    $itemTotal = $item['price'] * $qty;
                    $subtotal += $itemTotal;
                    
                    $cartItems[] = [
                        'id' => $item['id'],
                        'name' => $item['name'],
                        'price' => (float)$item['price'],
                        'quantity' => $qty,
                        'total' => $itemTotal,
                        'image_path' => $item['image_path'],
                        'prep_time' => $item['prep_time']
                    ];
                }
            }

            // Coupon Code Handling
            $discount = 0.00;
            $couponCode = $_SESSION['coupon_code'] ?? '';
            $discountPct = 0;

            if ($couponCode) {
                $stmt = $pdo->prepare("SELECT discount_percent FROM coupons WHERE code = ? AND expiry_date >= CURDATE() AND is_active = 1");
                $stmt->execute([$couponCode]);
                $cData = $stmt->fetch();
                if ($cData) {
                    $discountPct = (int)$cData['discount_percent'];
                    $discount = ($subtotal * $discountPct) / 100;
                } else {
                    unset($_SESSION['coupon_code']); // Expired or inactive
                }
            }

            $taxable = $subtotal - $discount;
            $gst = ($taxable * 5) / 100;
            $total = $taxable + $gst;

            echo json_encode([
                'success' => true,
                'items' => $cartItems,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'discount_percent' => $discountPct,
                'coupon_code' => $couponCode,
                'gst' => $gst,
                'total' => $total,
                'cart_count' => array_sum($_SESSION['cart'])
            ]);
            break;

        case 'apply_coupon':
            $code = strtoupper(trim($_POST['coupon_code'] ?? ''));
            if (empty($code)) {
                echo json_encode(['success' => false, 'message' => 'Please enter coupon code.']);
                exit();
            }

            $stmt = $pdo->prepare("SELECT * FROM coupons WHERE code = ? AND expiry_date >= CURDATE() AND is_active = 1");
            $stmt->execute([$code]);
            $coupon = $stmt->fetch();

            if ($coupon) {
                // Check if user already used it in a placed order
                $stmtCheck = $pdo->prepare("SELECT COUNT(*) FROM coupon_usage WHERE user_id = ? AND coupon_id = ?");
                $stmtCheck->execute([$_SESSION['user_id'], $coupon['id']]);
                if ($stmtCheck->fetchColumn() > 0) {
                    echo json_encode(['success' => false, 'message' => 'You have already used this coupon code.']);
                    exit();
                }

                $_SESSION['coupon_code'] = $code;
                echo json_encode(['success' => true, 'message' => 'Coupon code applied successfully!']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Invalid or expired coupon code.']);
            }
            break;

        case 'remove_coupon':
            unset($_SESSION['coupon_code']);
            echo json_encode(['success' => true, 'message' => 'Coupon code removed.']);
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action.']);
            break;
    }
} catch (Exception $e) {
    error_log("Cart API Error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'An error occurred while processing your request.']);
}
