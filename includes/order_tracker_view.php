<?php
/**
 * Shared Order Tracker View Component
 * College Canteen Ordering & Management System
 */

// Safety check
if (count(get_included_files()) === 1) {
    http_response_code(403);
    exit('Direct access not permitted.');
}

require_once __DIR__ . '/auth_helper.php';
require_once __DIR__ . '/inventory_helper.php';

use chillerlan\QRCode\QRCode;

$orderId = (int)($_GET['id'] ?? 0);
if ($orderId <= 0) {
    echo "
    <div class='container py-5 d-flex justify-content-center'>
        <div class='card-glass p-5 text-center' style='max-width: 480px; width: 100%;'>
            <i class='bi bi-exclamation-triangle text-warning' style='font-size: 3rem;'></i>
            <h3 class='fw-bold text-primary mt-3 mb-2'>Invalid Order ID</h3>
            <p class='text-secondary small mb-4'>The tracking link is broken or the requested order ID is invalid. Please check your order history.</p>
            <a href='dashboard.php' class='btn btn-primary w-100' style='border-radius: 12px;'>Back to Dashboard</a>
        </div>
    </div>";
    return;
}

try {
    // 1. Fetch Order Details
    $stmt = $pdo->prepare("
        SELECT o.*, u.role, 
               u.email AS email, 
               COALESCE(s.college_id, t.college_id) AS username,
               u.name AS full_name
         FROM orders o 
         JOIN users u ON o.user_id = u.user_id 
         LEFT JOIN students s ON u.user_id = s.user_id AND u.role = 'STUDENT'
         LEFT JOIN teachers t ON u.user_id = t.user_id AND u.role = 'TEACHER'
         WHERE o.id = ?
    ");
    $stmt->execute([$orderId]);
    $order = $stmt->fetch();

    if (!$order) {
        echo "
        <div class='container py-5 d-flex justify-content-center'>
            <div class='card-glass p-5 text-center' style='max-width: 480px; width: 100%;'>
                <i class='bi bi-question-circle text-danger' style='font-size: 3rem;'></i>
                <h3 class='fw-bold text-primary mt-3 mb-2'>Order Not Found</h3>
                <p class='text-secondary small mb-4'>We couldn't find any order matching this ID. It may have been deleted or archived.</p>
                <a href='dashboard.php' class='btn btn-primary w-100' style='border-radius: 12px;'>Back to Dashboard</a>
            </div>
        </div>";
        return;
    }

    // Security: Only order owner or admin can track
    if ($_SESSION['user_role'] !== 'admin' && (int)$order['user_id'] !== (int)$_SESSION['user_id']) {
        echo "<div class='container text-center py-5'><h4>Access Denied.</h4><a href='dashboard.php'>Back to Dashboard</a></div>";
        return;
    }

    // 2. Handle order cancellation by user (Only allowed if status is 'placed')
    if (isset($_POST['cancel_order']) && $order['status'] === 'placed') {
        // Validate CSRF
        if (!isset($_POST['csrf_token']) || !validateCSRFToken($_POST['csrf_token'])) {
            die("CSRF Token validation failed.");
        }

        $reason = sanitize($_POST['cancel_reason'] ?? 'Cancelled by customer');
        
        $pdo->beginTransaction();
        
        // Update order status
        $stmtCancel = $pdo->prepare("UPDATE orders SET status = 'cancelled', cancellation_reason = ? WHERE id = ?");
        $stmtCancel->execute([$reason, $orderId]);
        
        // Refund Wallet if paid via wallet
        if ($order['payment_method'] === 'wallet' && $order['payment_status'] === 'completed') {
            $walletTable = ($order['role'] === 'teacher') ? 'teachers' : 'students';
            $stmtRefund = $pdo->prepare("UPDATE $walletTable SET wallet_balance = wallet_balance + ? WHERE user_id = ?");
            $stmtRefund->execute([$order['total_price'], $order['user_id']]);
            
            $stmtPayStatus = $pdo->prepare("UPDATE orders SET payment_status = 'refunded' WHERE id = ?");
            $stmtPayStatus->execute([$orderId]);
        }
        
        // Refund inventory items
        refundInventoryForOrder($pdo, $orderId);
        
        // Log Audit
        logAudit($pdo, $_SESSION['user_id'], "Cancelled order #{$orderId}. Refunded inventory & wallet if applicable.");
        
        $pdo->commit();
        
        header("Location: track.php?id=" . $orderId . "&cancelled=1");
        exit();
    }

    // 3. Calculate Estimated Waiting Time (Minutes)
    // Sum prep_time of active orders ahead in the priority queue
    // Priority order: pickup_time ASC, user_priority ASC, created_at ASC
    $stmtWait = $pdo->prepare("
        SELECT SUM(m.prep_time * oi.quantity) AS wait_time
        FROM orders o
        JOIN order_items oi ON oi.order_id = o.id
        JOIN menu_items m ON oi.menu_item_id = m.id
        JOIN users u ON o.user_id = u.user_id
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
    
    // Add current order's preparation time
    $stmtCurrentPrep = $pdo->prepare("
        SELECT SUM(m.prep_time * oi.quantity) AS prep_time 
        FROM order_items oi 
        JOIN menu_items m ON oi.menu_item_id = m.id 
        WHERE oi.order_id = ?
    ");
    $stmtCurrentPrep->execute([$orderId]);
    $currentPrep = (int)$stmtCurrentPrep->fetch()['prep_time'];
    
    $estWaitTime = $waitingAhead + $currentPrep;

    // 4. Fetch Order Items
    $stmtItems = $pdo->prepare("
        SELECT oi.*, m.name, m.image_path, m.is_veg 
        FROM order_items oi 
        JOIN menu_items m ON oi.menu_item_id = m.id 
        WHERE oi.order_id = ?
    ");
    $stmtItems->execute([$orderId]);
    $orderItems = $stmtItems->fetchAll();

    // 5. Generate secure QR code data URI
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
    error_log("Tracking page DB error: " . $e->getMessage());
    die("Error loading tracking data.");
}
?>

<div class="container py-2">
    <div class="row justify-content-center">
        <!-- 1. Live Tracking Progress Tracker -->
        <div class="col-md-8 mb-4">
            <div class="card-glass p-4 mb-4">
                <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
                    <div>
                        <h4 class="mb-0 text-primary fw-bold">Live Order Status</h4>
                        <span class="small text-secondary">Token Number: <strong><?php echo $order['token_number']; ?></strong></span>
                    </div>
                    <span class="status-badge status-<?php echo $order['status']; ?>" id="live-status-badge">
                        <?php echo ucfirst($order['status']); ?>
                    </span>
                </div>

                <!-- Status Progress Nodes (Phase 8 Redesign) -->
                <div class="yg-timeline-container d-flex justify-content-between align-items-center position-relative my-4 px-2" style="z-index: 1;">
                    <!-- Line connector background -->
                    <div class="yg-timeline-line-bg"></div>
                    <!-- Line connector active progress bar -->
                    <div id="progress-bar-line" class="yg-timeline-line-active" style="width: 0%;"></div>

                    <!-- Step Placed -->
                    <div class="text-center yg-timeline-step active" id="step-placed">
                        <div class="yg-timeline-node active">
                            <i class="bi bi-file-earmark-check"></i>
                        </div>
                        <span class="yg-timeline-label d-block">Ordered</span>
                    </div>
                    <!-- Step Accepted -->
                    <div class="text-center yg-timeline-step" id="step-accepted">
                        <div class="yg-timeline-node" id="node-accepted">
                            <i class="bi bi-check-lg"></i>
                        </div>
                        <span class="yg-timeline-label d-block">Accepted</span>
                    </div>
                    <!-- Step Preparing -->
                    <div class="text-center yg-timeline-step" id="step-preparing">
                        <div class="yg-timeline-node" id="node-preparing">
                            <i class="bi bi-fire"></i>
                        </div>
                        <span class="yg-timeline-label d-block">Preparing</span>
                    </div>
                    <!-- Step Ready -->
                    <div class="text-center yg-timeline-step" id="step-ready">
                        <div class="yg-timeline-node" id="node-ready">
                            <i class="bi bi-gift"></i>
                        </div>
                        <span class="yg-timeline-label d-block">Ready</span>
                    </div>
                    <!-- Step Collected -->
                    <div class="text-center yg-timeline-step" id="step-collected">
                        <div class="yg-timeline-node" id="node-collected">
                            <i class="bi bi-bag-check"></i>
                        </div>
                        <span class="yg-timeline-label d-block">Collected</span>
                    </div>
                </div>

                <?php if ($order['status'] === 'cancelled'): ?>
                    <div class="alert alert-danger mt-4 border border-danger rounded-3" style="background: rgba(239, 68, 68, 0.1); border-color: rgba(239, 68, 68, 0.2) !important;">
                        <h6 class="fw-bold mb-1" style="color: #EF4444 !important;"><i class="bi bi-x-circle-fill me-2"></i>Order Cancelled</h6>
                        <span class="small text-secondary">Reason: <?php echo sanitize($order['cancellation_reason']); ?></span>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Order Details summary -->
            <div class="card-glass p-4" style="border-radius: var(--border-radius-lg);">
                <h5 class="fw-bold text-primary mb-3"><i class="bi bi-receipt me-2"></i>Order Summary</h5>
                <div class="mb-3">
                    <?php foreach ($orderItems as $item): ?>
                        <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                            <div class="d-flex align-items-center gap-2">
                                <span class="<?php echo $item['is_veg'] ? 'badge-veg' : 'badge-nonveg'; ?> p-1 fs-9"></span>
                                <span class="fw-bold"><?php echo sanitize($item['name']); ?></span>
                                <span class="text-muted small">x <?php echo $item['quantity']; ?></span>
                            </div>
                            <span class="fw-bold text-secondary">₹<?php echo number_format($item['price'] * $item['quantity'], 2); ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="d-flex justify-content-between fw-bold text-primary fs-5 pt-2 mb-3">
                    <span>Amount Paid</span>
                    <span>₹<?php echo number_format($order['total_price'], 2); ?></span>
                </div>
                
                <div class="small text-secondary mb-3">
                    <div>Payment Method: <strong class="text-primary"><?php echo strtoupper($order['payment_method']); ?></strong></div>
                    <div>Payment Status: <strong class="text-success"><?php echo ucfirst($order['payment_status']); ?></strong></div>
                </div>

                <!-- Cancel Order section -->
                <?php if ($order['status'] === 'placed'): ?>
                    <div class="border-top pt-3 text-center">
                        <button class="yg-btn yg-btn-outline w-100 justify-content-center" data-bs-toggle="collapse" data-bs-target="#cancelCollapse">
                            Cancel Order (Allowed before preparation starts)
                        </button>
                        
                        <div class="collapse mt-3" id="cancelCollapse">
                            <form action="" method="POST" class="card card-body form-glass-input text-start p-3" style="border-radius: 12px; border: 1px solid var(--border-glass);">
                                <input type="hidden" name="csrf_token" value="<?php echo getCSRFToken(); ?>">
                                <div class="mb-3">
                                    <label class="form-label text-secondary small fw-bold">Reason for Cancellation</label>
                                    <input type="text" class="yg-input form-glass-input" name="cancel_reason" required placeholder="Change of mind, wrong slot, etc." style="border-radius: 8px;">
                                </div>
                                <button type="submit" name="cancel_order" class="yg-btn yg-btn-danger w-100 justify-content-center py-2" style="border-radius: 8px;">Confirm Cancellation</button>
                            </form>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- 2. Digital Token Column -->
        <div class="col-md-4">
            <div class="card-glass p-4 text-center sticky-top" style="top: 100px; border-radius: var(--border-radius-lg);">
                <div class="border-bottom pb-3 mb-3">
                    <span class="text-secondary small fw-bold" style="text-transform: uppercase; letter-spacing: 0.05em;">Digital Receipt Token</span>
                    <h1 class="display-3 fw-bold text-primary my-2" id="token-display" style="font-family: var(--font-heading);"><?php echo $order['token_number']; ?></h1>
                    <span class="badge bg-secondary-subtle text-secondary-emphasis" style="padding: 6px 12px; border-radius: 20px;">Pickup at <?php echo date('h:i A', strtotime($order['pickup_time'])); ?></span>
                </div>

                <!-- QR Code Rendering -->
                <div class="p-3 bg-white rounded shadow-sm d-inline-block mb-3" style="border: 1px solid var(--border-color); border-radius: 16px !important;">
                    <img src="<?php echo $qrSvgURI; ?>" alt="Verification QR Code" style="width: 180px; height: 180px;">
                </div>
                <p class="small text-muted mb-4">Show this QR code at the counter to verify payment and collect your food.</p>

                <!-- Dynamic Estimated Wait time -->
                <div class="p-3 rounded text-white text-center" style="background: linear-gradient(135deg, var(--color-warm-yellow) 0%, var(--color-warm-orange) 100%); box-shadow: 0 4px 15px rgba(255, 152, 0, 0.25); border-radius: 16px !important;">
                    <div class="small text-white-50 mb-1" style="font-family: var(--font-body); font-size: 11px; text-transform: uppercase; letter-spacing: 0.05em;">Est. Waiting Time</div>
                    <div class="fs-4 fw-bold" id="wait-time-display" style="font-family: var(--font-heading);"><?php echo $estWaitTime; ?> Minutes</div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Dynamic wizard state mapping function (Phase 8 Redesign)
    function updateTrackerUI(status) {
        const pLine = document.getElementById('progress-bar-line');
        const nodeAccepted = document.getElementById('node-accepted');
        const nodePreparing = document.getElementById('node-preparing');
        const nodeReady = document.getElementById('node-ready');
        const nodeCollected = document.getElementById('node-collected');

        const stepAccepted = document.getElementById('step-accepted');
        const stepPreparing = document.getElementById('step-preparing');
        const stepReady = document.getElementById('step-ready');
        const stepCollected = document.getElementById('step-collected');

        // Reset all nodes
        [nodeAccepted, nodePreparing, nodeReady, nodeCollected].forEach(node => {
            node.classList.remove('active');
        });
        [stepAccepted, stepPreparing, stepReady, stepCollected].forEach(step => {
            step.classList.remove('active');
        });

        if (status === 'placed') {
            pLine.style.width = '0%';
        } else if (status === 'accepted') {
            pLine.style.width = '25%';
            nodeAccepted.classList.add('active');
            stepAccepted.classList.add('active');
        } else if (status === 'preparing') {
            pLine.style.width = '50%';
            nodeAccepted.classList.add('active');
            stepAccepted.classList.add('active');
            nodePreparing.classList.add('active');
            stepPreparing.classList.add('active');
        } else if (status === 'ready') {
            pLine.style.width = '75%';
            nodeAccepted.classList.add('active');
            stepAccepted.classList.add('active');
            nodePreparing.classList.add('active');
            stepPreparing.classList.add('active');
            nodeReady.classList.add('active');
            stepReady.classList.add('active');
        } else if (status === 'collected') {
            pLine.style.width = '100%';
            nodeAccepted.classList.add('active');
            stepAccepted.classList.add('active');
            nodePreparing.classList.add('active');
            stepPreparing.classList.add('active');
            nodeReady.classList.add('active');
            stepReady.classList.add('active');
            nodeCollected.classList.add('active');
            stepCollected.classList.add('active');
        }
    }

    // Set initial progress bar state
    const currentStatus = '<?php echo $order['status']; ?>';
    updateTrackerUI(currentStatus);

    // Dynamic polling checker
    if (currentStatus !== 'collected' && currentStatus !== 'cancelled') {
        const intervalId = setInterval(function() {
            fetch('../api/order_status.php?id=<?php echo $orderId; ?>')
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    // Update Status Badge text
                    const badge = document.getElementById('live-status-badge');
                    badge.innerText = data.status.charAt(0).toUpperCase() + data.status.slice(1);
                    badge.className = 'status-badge status-' + data.status;

                    // Update Wait Time text
                    document.getElementById('wait-time-display').innerText = data.wait_time + ' Minutes';

                    // Update visual node trackers
                    updateTrackerUI(data.status);

                    // Reload page if collected or cancelled to trigger alerts/forms states
                    if (data.status === 'collected' || data.status === 'cancelled') {
                        clearInterval(intervalId);
                        setTimeout(() => { window.location.reload(); }, 1500);
                    }
                }
            })
            .catch(err => console.error(err));
        }, 5000); // Check every 5 seconds
    }
});
</script>