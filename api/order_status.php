<?php
/**
 * AJAX API: Get Live Order Status & Wait Time
 * College Canteen Ordering & Management System
 */

header('Content-Type: application/json');

require_once __DIR__ . '/../includes/auth_helper.php';

// Only logged in clients can query
if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
    exit();
}

$orderId = (int)($_GET['id'] ?? 0);
if ($orderId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid order ID.']);
    exit();
}

try {
    // 1. Fetch Order status & details
    $stmt = $pdo->prepare("SELECT id, user_id, status, pickup_time, queue_priority, created_at FROM orders WHERE id = ?");
    $stmt->execute([$orderId]);
    $order = $stmt->fetch();

    if (!$order) {
        echo json_encode(['success' => false, 'message' => 'Order not found.']);
        exit();
    }

    // Security check: Customer can only query their own order, Admin can query any
    if ($_SESSION['user_role'] !== 'admin' && (int)$order['user_id'] !== (int)$_SESSION['user_id']) {
        echo json_encode(['success' => false, 'message' => 'Forbidden.']);
        exit();
    }

    // 2. Calculate dynamic remaining wait time
    $stmtWait = $pdo->prepare("
        SELECT SUM(m.prep_time * oi.quantity) AS wait_time 
        FROM orders o
        JOIN order_items oi ON oi.order_id = o.id
        JOIN menu_items m ON oi.menu_item_id = m.id
        WHERE o.status IN ('placed', 'accepted', 'preparing')
          AND (
              o.pickup_time < :pickup_time
              OR (o.pickup_time = :pickup_time AND o.queue_priority < :priority)
              OR (o.pickup_time = :pickup_time AND o.queue_priority = :priority AND o.created_at < :created_at)
          )
    ");
    
    $stmtWait->execute([
        'pickup_time' => $order['pickup_time'],
        'priority' => $order['queue_priority'],
        'created_at' => $order['created_at']
    ]);
    $waitingAhead = (int)$stmtWait->fetch()['wait_time'];
    
    // Add current order's prep time
    $stmtCurrentPrep = $pdo->prepare("
        SELECT SUM(m.prep_time * oi.quantity) AS prep_time 
        FROM order_items oi 
        JOIN menu_items m ON oi.menu_item_id = m.id 
        WHERE oi.order_id = ?
    ");
    $stmtCurrentPrep->execute([$orderId]);
    $currentPrep = (int)$stmtCurrentPrep->fetch()['prep_time'];
    
    $estWaitTime = $waitingAhead + $currentPrep;

    echo json_encode([
        'success' => true,
        'status' => $order['status'],
        'wait_time' => $estWaitTime
    ]);

} catch (PDOException $e) {
    error_log("Order Status API Error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Unable to fetch order status.']);
}
