<?php
/**
 * Admin Dashboard
 * College Canteen Ordering & Management System
 */

$pageTitle = "Admin Dashboard";
$loadCharts = true;
require_once __DIR__ . '/../includes/auth_helper.php';
requireRole('admin');
require_once __DIR__ . '/../includes/header.php';

// 1. Fetch Today's Metrics
try {
    // Today's Revenue (Completed Payments, Not Cancelled)
    $stmt = $pdo->prepare("SELECT SUM(total_price) AS revenue FROM orders WHERE DATE(created_at) = CURDATE() AND status != 'cancelled' AND payment_status = 'completed'");
    $stmt->execute();
    $todayRevenue = $stmt->fetch()['revenue'] ?? 0.00;

    // Today's Orders Count
    $stmt = $pdo->prepare("SELECT COUNT(*) AS count FROM orders WHERE DATE(created_at) = CURDATE()");
    $stmt->execute();
    $todayOrders = $stmt->fetch()['count'] ?? 0;

    // Active Orders (Placed, Accepted, Preparing, Ready)
    $stmt = $pdo->prepare("SELECT COUNT(*) AS count FROM orders WHERE status IN ('placed', 'accepted', 'preparing', 'ready')");
    $stmt->execute();
    $activeOrders = $stmt->fetch()['count'] ?? 0;

    // Completed Orders Today (Collected)
    $stmt = $pdo->prepare("SELECT COUNT(*) AS count FROM orders WHERE status = 'collected' AND DATE(created_at) = CURDATE()");
    $stmt->execute();
    $completedOrders = $stmt->fetch()['count'] ?? 0;

    // Cancelled Orders Today
    $stmt = $pdo->prepare("SELECT COUNT(*) AS count FROM orders WHERE status = 'cancelled' AND DATE(created_at) = CURDATE()");
    $stmt->execute();
    $cancelledOrders = $stmt->fetch()['count'] ?? 0;

    // Teachers Waiting
    $stmt = $pdo->prepare("SELECT COUNT(*) AS count FROM orders o JOIN users u ON o.user_id = u.user_id WHERE o.status IN ('placed', 'accepted', 'preparing', 'ready') AND u.role = 'TEACHER'");
    $stmt->execute();
    $teachersWaiting = $stmt->fetch()['count'] ?? 0;

    // Students Waiting
    $stmt = $pdo->prepare("SELECT COUNT(*) AS count FROM orders o JOIN users u ON o.user_id = u.user_id WHERE o.status IN ('placed', 'accepted', 'preparing', 'ready') AND u.role = 'STUDENT'");
    $stmt->execute();
    $studentsWaiting = $stmt->fetch()['count'] ?? 0;

    // Average Waiting Time (in minutes) for orders collected today
    $stmt = $pdo->prepare("SELECT AVG(TIMESTAMPDIFF(MINUTE, created_at, updated_at)) AS avg_wait FROM orders WHERE status = 'collected' AND DATE(created_at) = CURDATE()");
    $stmt->execute();
    $avgWait = round($stmt->fetch()['avg_wait'] ?? 0);

    // Today's Popular Item
    $stmt = $pdo->prepare("
        SELECT m.name, SUM(oi.quantity) AS qty 
        FROM order_items oi 
        JOIN menu_items m ON oi.menu_item_id = m.id 
        JOIN orders o ON oi.order_id = o.id 
        WHERE DATE(o.created_at) = CURDATE() AND o.status != 'cancelled'
        GROUP BY oi.menu_item_id 
        ORDER BY qty DESC 
        LIMIT 1
    ");
    $stmt->execute();
    $popItemData = $stmt->fetch();
    $popularItem = $popItemData ? $popItemData['name'] . " (" . $popItemData['qty'] . " sold)" : "None yet";

    // Low Stock Alerts
    $stmt = $pdo->prepare("SELECT COUNT(*) AS count FROM inventory WHERE current_stock <= low_stock_limit");
    $stmt->execute();
    $lowStockAlerts = $stmt->fetch()['count'] ?? 0;

    // 2. Fetch Daily Sales (last 7 days for Chart.js)
    $salesQuery = $pdo->query("
        SELECT DATE_FORMAT(created_at, '%b %d') as date, SUM(total_price) as total 
        FROM orders 
        WHERE status != 'cancelled' AND payment_status = 'completed' AND created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
        GROUP BY DATE(created_at)
        ORDER BY created_at ASC
    ");
    $salesChartDates = [];
    $salesChartTotals = [];
    while ($row = $salesQuery->fetch()) {
        $salesChartDates[] = $row['date'];
        $salesChartTotals[] = $row['total'];
    }

    // 3. Fetch Top 5 Selling Items (for Pie Chart)
    $topFoodQuery = $pdo->query("
        SELECT m.name, SUM(oi.quantity) as total_qty 
        FROM order_items oi 
        JOIN menu_items m ON oi.menu_item_id = m.id
        JOIN orders o ON oi.order_id = o.id
        WHERE o.status != 'cancelled'
        GROUP BY oi.menu_item_id 
        ORDER BY total_qty DESC 
        LIMIT 5
    ");
    $topFoodNames = [];
    $topFoodQtys = [];
    while ($row = $topFoodQuery->fetch()) {
        $topFoodNames[] = $row['name'];
        $topFoodQtys[] = $row['total_qty'];
    }

    // 4. Handle status updates from the queue panel
    if (isset($_GET['action']) && isset($_GET['order_id'])) {
        $ordId = (int)$_GET['order_id'];
        $action = $_GET['action'];
        $validStatuses = ['accepted', 'preparing', 'ready', 'collected', 'cancelled'];
        
        if (in_array($action, $validStatuses)) {
            $pdo->beginTransaction();
            
            // Get order details first
            $stmt = $pdo->prepare("SELECT user_id, token_number, status FROM orders WHERE id = ?");
            $stmt->execute([$ordId]);
            $orderObj = $stmt->fetch();
            
            if ($orderObj) {
                // Update Order Status
                $stmtUpdate = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
                $stmtUpdate->execute([$action, $ordId]);
                
                // Add system notification for user
                $notifyMsg = "Your order " . $orderObj['token_number'] . " is now " . ucfirst($action) . ".";
                if ($action === 'ready') {
                    $notifyMsg = "Your order " . $orderObj['token_number'] . " is ready! Please collect it at the counter.";
                }
                
                $stmtNotify = $pdo->prepare("INSERT INTO notifications (user_id, title, message, type) VALUES (?, ?, ?, 'order_status')");
                $stmtNotify->execute([$orderObj['user_id'], "Order " . ucfirst($action), $notifyMsg]);
                
                logAudit($pdo, $_SESSION['user_id'], "Updated order #{$ordId} status from {$orderObj['status']} to {$action}.");
                $pdo->commit();
                
                header("Location: dashboard.php?updated=1");
                exit();
            } else {
                $pdo->rollBack();
            }
        }
    }

    // 5. Fetch Active Queue List (Priority Sort)
    // Primary: pickup_time ASC (urgency)
    // Secondary: user's role = 'teacher' (Boost)
    // Tertiary: created_at ASC (FCFS)
    $queueStmt = $pdo->prepare("
        SELECT o.id, o.token_number, o.pickup_time, o.status, o.total_price, o.payment_method, o.payment_status, LOWER(u.role) AS role,
               u.name AS full_name, 
               COALESCE(t.college_id, s.college_id) AS username
        FROM orders o 
        JOIN users u ON o.user_id = u.user_id 
        LEFT JOIN teachers t ON u.user_id = t.user_id AND u.role = 'TEACHER'
        LEFT JOIN students s ON u.user_id = s.user_id AND u.role = 'STUDENT'
        WHERE o.status IN ('placed', 'accepted', 'preparing', 'ready')
        ORDER BY 
            o.pickup_time ASC, 
            CASE WHEN u.role = 'TEACHER' THEN 0 ELSE 1 END ASC, 
            o.created_at ASC
    ");
    $queueStmt->execute();
    $activeQueue = $queueStmt->fetchAll();

} catch (PDOException $e) {
    error_log("Admin Dashboard DB error: " . $e->getMessage());
    die("Error loading dashboard data.");
}
?>

<!-- Navbar -->
<?php require_once __DIR__ . '/../includes/navbar.php'; ?>

<div class="container yg-container my-5">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
        <div>
            <h2 class="text-primary mb-0" style="font-family: var(--font-heading);">Canteen Manager</h2>
            <p class="text-secondary small mb-0" style="font-family: var(--font-body);">Live stats and queue management dashboard</p>
        </div>
        <div class="d-flex gap-2">
            <a href="../display.php" target="_blank" class="yg-btn yg-btn-outline" style="padding: 8px 16px; font-size: 14px;"><i class="bi bi-tv me-2"></i>Open TV Monitor</a>
            <button onclick="window.location.reload();" class="yg-btn yg-btn-secondary" style="padding: 8px 16px; font-size: 14px;"><i class="bi bi-arrow-clockwise me-1"></i>Refresh Data</button>
        </div>
    </div>

    <!-- 1. KPI Cards Row -->
    <div class="row g-3 mb-4">
        <!-- Revenue Card -->
        <div class="col-md-3">
            <div class="card-glass p-4 text-center h-100" style="border-radius: var(--border-radius-lg);">
                <div class="text-secondary small fw-bold" style="text-transform: uppercase; font-family: var(--font-body); letter-spacing: 0.05em;">Today's Revenue</div>
                <h3 class="text-primary mt-2 fw-bold" style="font-family: var(--font-heading);">₹<?php echo number_format($todayRevenue, 2); ?></h3>
                <div class="small text-success" style="font-family: var(--font-body);"><i class="bi bi-cash-stack me-1"></i>Completed payments</div>
            </div>
        </div>
        <!-- Active Orders Card -->
        <div class="col-md-3">
            <div class="card-glass p-4 text-center h-100" style="border-radius: var(--border-radius-lg);">
                <div class="text-secondary small fw-bold" style="text-transform: uppercase; font-family: var(--font-body); letter-spacing: 0.05em;">Active In-Queue</div>
                <h3 class="text-warning mt-2 fw-bold" style="font-family: var(--font-heading);"><?php echo $activeOrders; ?> Orders</h3>
                <div class="small text-muted" style="font-family: var(--font-body);">T: <?php echo $teachersWaiting; ?> | S: <?php echo $studentsWaiting; ?> waiting</div>
            </div>
        </div>
        <!-- Average Wait Time Card -->
        <div class="col-md-3">
            <div class="card-glass p-4 text-center h-100" style="border-radius: var(--border-radius-lg);">
                <div class="text-secondary small fw-bold" style="text-transform: uppercase; font-family: var(--font-body); letter-spacing: 0.05em;">Average Wait Time</div>
                <h3 class="text-info mt-2 fw-bold" style="font-family: var(--font-heading);"><?php echo $avgWait; ?> Mins</h3>
                <div class="small text-muted" style="font-family: var(--font-body);">Today's collection time</div>
            </div>
        </div>
        <!-- Low Stock Alert Card -->
        <div class="col-md-3">
            <div class="card-glass p-4 text-center h-100" style="border-radius: var(--border-radius-lg);">
                <div class="text-secondary small fw-bold" style="text-transform: uppercase; font-family: var(--font-body); letter-spacing: 0.05em;">Low Stock Alerts</div>
                <h3 class="<?php echo $lowStockAlerts > 0 ? 'text-danger animate-pulse' : 'text-success'; ?> mt-2 fw-bold" style="font-family: var(--font-heading);"><?php echo $lowStockAlerts; ?> Items</h3>
                <div class="small text-muted" style="font-family: var(--font-body);">Needs inventory top-up</div>
            </div>
        </div>
    </div>

    <!-- 2. Charts & Analytics Row -->
    <div class="row g-4 mb-4">
        <div class="col-md-8">
            <div class="card-glass p-4" style="border-radius: var(--border-radius-lg);">
                <h5 class="text-primary mb-3 fw-bold" style="font-family: var(--font-heading);"><i class="bi bi-activity me-2"></i>Weekly Revenue Trend</h5>
                <div style="height: 300px; position: relative;">
                    <canvas id="revenueChart"></canvas>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card-glass p-4" style="border-radius: var(--border-radius-lg);">
                <h5 class="text-primary mb-3 fw-bold" style="font-family: var(--font-heading);"><i class="bi bi-pie-chart me-2"></i>Top Selling Food Items</h5>
                <div style="height: 300px; position: relative;">
                    <canvas id="popularFoodChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- 3. Live Active Queue Board -->
    <div class="row mb-5">
        <div class="col-12">
            <div class="card-glass p-4" style="border-radius: var(--border-radius-lg);">
                <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                    <h5 class="text-primary mb-0 fw-bold" style="font-family: var(--font-heading);"><i class="bi bi-clock me-2"></i>Active Kitchen Queue (Teacher Priority Applied)</h5>
                    <span class="yg-badge yg-badge-bestseller px-3 py-2 fw-bold" style="font-size: 12px; border-radius: 20px;"><?php echo count($activeQueue); ?> Active Orders</span>
                </div>
                                <div class="table-responsive">
                    <table class="table align-middle responsive-card-table" style="font-family: var(--font-body);">
                        <thead>
                            <tr style="font-family: var(--font-heading); font-weight: 700; color: var(--text-primary);">
                                <th>Token</th>
                                <th>Customer</th>
                                <th>Role</th>
                                <th>Pickup Slot</th>
                                <th>Status</th>
                                <th>Total Price</th>
                                <th>Payment</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($activeQueue) == 0): ?>
                                <tr>
                                    <td colspan="8" class="text-center py-5 text-secondary">
                                        <i class="bi bi-inbox-fill text-muted" style="font-size: 3rem;"></i>
                                        <p class="mb-0 mt-3 fw-bold">No active orders in the queue. Great job!</p>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($activeQueue as $ord): ?>
                                    <tr style="border-color: var(--border-glass) !important;">
                                        <td data-label="Token"><strong><?php echo sanitize($ord['token_number']); ?></strong></td>
                                        <td data-label="Customer"><?php echo sanitize($ord['username']); ?></td>
                                        <td data-label="Role">
                                            <span class="badge <?php echo $ord['role'] === 'teacher' ? 'bg-danger' : 'bg-secondary'; ?>" style="border-radius: 6px;">
                                                <?php echo ucfirst($ord['role']); ?>
                                            </span>
                                        </td>
                                        <td data-label="Pickup Slot"><?php echo date('h:i A', strtotime($ord['pickup_time'])); ?></td>
                                        <td data-label="Status">
                                            <span class="status-badge status-<?php echo $ord['status']; ?>">
                                                <?php echo ucfirst($ord['status']); ?>
                                            </span>
                                        </td>
                                        <td data-label="Total Price" class="fw-bold">₹<?php echo number_format($ord['total_price'], 2); ?></td>
                                        <td data-label="Payment">
                                            <span class="badge <?php echo $ord['payment_status'] === 'completed' ? 'bg-success' : 'bg-warning text-dark'; ?>" style="border-radius: 6px;">
                                                <?php echo ucfirst($ord['payment_status']); ?> (<?php echo strtoupper($ord['payment_method']); ?>)
                                            </span>
                                        </td>
                                        <td data-label="Actions" class="text-end">
                                            <div class="d-flex justify-content-end gap-2 align-items-center flex-wrap">
                                                <?php if ($ord['status'] === 'placed'): ?>
                                                    <a href="dashboard.php?action=accepted&order_id=<?php echo $ord['id']; ?>" class="yg-btn yg-btn-primary btn-sm py-1 px-3" style="font-size: 12px; border-radius: 8px;">Accept</a>
                                                <?php elseif ($ord['status'] === 'accepted'): ?>
                                                    <a href="dashboard.php?action=preparing&order_id=<?php echo $ord['id']; ?>" class="yg-btn yg-btn-secondary btn-sm py-1 px-3" style="font-size: 12px; border-radius: 8px; background: linear-gradient(135deg, var(--color-warm-yellow) 0%, var(--color-warm-orange) 100%) !important; color: #fff !important; border: none !important;">Prepare</a>
                                                <?php elseif ($ord['status'] === 'preparing'): ?>
                                                    <a href="dashboard.php?action=ready&order_id=<?php echo $ord['id']; ?>" class="yg-btn yg-btn-primary btn-sm py-1 px-3" style="font-size: 12px; border-radius: 8px;">Ready</a>
                                                <?php elseif ($ord['status'] === 'ready'): ?>
                                                    <a href="dashboard.php?action=collected&order_id=<?php echo $ord['id']; ?>" class="yg-btn yg-btn-outline btn-sm py-1 px-3" style="font-size: 12px; border-radius: 8px; color: var(--primary) !important; border-color: var(--primary) !important;">Complete</a>
                                                <?php endif; ?>

                                                <!-- Cancel button for non-collected -->
                                                <a href="dashboard.php?action=cancelled&order_id=<?php echo $ord['id']; ?>" class="yg-btn yg-btn-outline btn-sm py-1 px-3 border-danger" style="font-size: 12px; border-radius: 8px; color: #EF4444 !important;" onclick="return confirm('Cancel this order?');">Cancel</a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // 1. Weekly Revenue Line Chart
    const ctxRevenue = document.getElementById('revenueChart').getContext('2d');
    new Chart(ctxRevenue, {
        type: 'line',
        data: {
            labels: <?php echo json_encode($salesChartDates); ?>,
            datasets: [{
                label: 'Revenue (₹)',
                data: <?php echo json_encode($salesChartTotals); ?>,
                borderColor: '#4f46e5',
                backgroundColor: 'rgba(79, 70, 229, 0.1)',
                borderWidth: 3,
                fill: true,
                tension: 0.3,
                pointBackgroundColor: '#4f46e5',
                pointRadius: 4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: { color: 'rgba(148, 163, 184, 0.1)' }
                },
                x: {
                    grid: { display: false }
                }
            }
        }
    });

    // 2. Top Food Items Pie Chart
    const ctxFood = document.getElementById('popularFoodChart').getContext('2d');
    new Chart(ctxFood, {
        type: 'doughnut',
        data: {
            labels: <?php echo json_encode($topFoodNames); ?>,
            datasets: [{
                data: <?php echo json_encode($topFoodQtys); ?>,
                backgroundColor: [
                    '#4f46e5',
                    '#10b981',
                    '#f59e0b',
                    '#ef4444',
                    '#0ea5e9'
                ],
                borderWidth: 0
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: { boxWidth: 12, padding: 15 }
                }
            }
        }
    });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>