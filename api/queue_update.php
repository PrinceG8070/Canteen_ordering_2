<?php
/**
 * AJAX API: Live Queue Board Updates for TV Display
 * College Canteen Ordering & Management System
 */

header('Content-Type: application/json');

require_once __DIR__ . '/../includes/db_connect.php';

try {
    // 1. Fetch NOW SERVING (Ready orders)
    $stmtReady = $pdo->prepare("
        SELECT token_number 
        FROM orders 
        WHERE status = 'ready' 
        ORDER BY pickup_time ASC, queue_priority ASC
        LIMIT 6
    ");
    $stmtReady->execute();
    $nowServing = $stmtReady->fetchAll(PDO::FETCH_COLUMN);

    // 2. Fetch NEXT IN LINE (Preparing and Accepted orders)
    $stmtNext = $pdo->prepare("
        SELECT token_number 
        FROM orders 
        WHERE status IN ('accepted', 'preparing') 
        ORDER BY pickup_time ASC, queue_priority ASC, created_at ASC
        LIMIT 10
    ");
    $stmtNext->execute();
    $nextInLine = $stmtNext->fetchAll(PDO::FETCH_COLUMN);

    // 3. Calculate Average waiting time today
    $stmtWait = $pdo->prepare("SELECT AVG(TIMESTAMPDIFF(MINUTE, created_at, updated_at)) AS avg_wait FROM orders WHERE status = 'collected' AND DATE(created_at) = CURDATE()");
    $stmtWait->execute();
    $avgWait = round($stmtWait->fetch()['avg_wait'] ?? 8); // Default fallback to 8 mins if no collections yet
    if ($avgWait <= 0) $avgWait = 8; // Fallback

    echo json_encode([
        'success' => true,
        'now_serving' => $nowServing,
        'next_in_line' => $nextInLine,
        'avg_wait' => $avgWait
    ]);

} catch (PDOException $e) {
    error_log("Queue Update API Error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Unable to fetch queue information.']);
}
