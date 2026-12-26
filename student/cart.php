<?php
/**
 * Student & Teacher Cart & Checkout View
 * College Canteen Ordering & Management System
 */

$pageTitle = "My Cart";
require_once __DIR__ . '/../includes/header.php';
requireRole(['student', 'teacher']);

$userId = $_SESSION['user_id'];
$userRole = $_SESSION['user_role'];

if (empty($_SESSION['checkout_token'])) {
    $_SESSION['checkout_token'] = bin2hex(random_bytes(16));
}

// Fetch user data for wallet check
try {
    $walletTable = ($userRole === 'teacher') ? 'teachers' : 'students';
    $stmt = $pdo->prepare("SELECT wallet_balance FROM $walletTable WHERE user_id = ?");
    $stmt->execute([$userId]);
    $userWallet = $stmt->fetch()['wallet_balance'] ?? 0.00;
} catch (PDOException $e) {
    $userWallet = 0.00;
}

// 1. Logic to calculate dynamic 15-minute pickup slots (Bounded 9:00 AM to 4:30 PM)
$maxOrders = (int)getSystemSetting($pdo, 'max_orders_per_slot', DEFAULT_MAX_ORDERS_PER_SLOT);
$interval = (int)getSystemSetting($pdo, 'pickup_interval_mins', DEFAULT_SLOT_INTERVAL_MINS);
$buffer = (int)getSystemSetting($pdo, 'prep_buffer_mins', DEFAULT_PREP_BUFFER_MINS);

$slots = [];
$now = new DateTime();
$start = clone $now;
$start->modify("+{$buffer} minutes");

// Align to next nearest interval (e.g. if minutes=23 and interval=15, round to 30)
$minutes = (int)$start->format('i');
$remainder = $minutes % $interval;
if ($remainder > 0) {
    $diff = $interval - $remainder;
    $start->modify("+{$diff} minutes");
}
$start->setTime((int)$start->format('H'), (int)$start->format('i'), 0);

// Align start to 9:00 AM if it is currently earlier
$nineAM = clone $now;
$nineAM->setTime(9, 0, 0);
if ($start < $nineAM) {
    $start = $nineAM;
}

$maxSlots = 16;
$slotsGenerated = 0;
$slotIndex = 0;

try {
    $stmtCheck = $pdo->prepare("SELECT COUNT(*) AS count FROM orders WHERE pickup_time = ? AND status != 'cancelled'");
    // Look ahead up to 96 intervals (24 hours) to find valid slots
    while ($slotsGenerated < $maxSlots && $slotIndex < 96) {
        $slotTime = clone $start;
        $slotTime->modify("+" . ($slotIndex * $interval) . " minutes");
        $slotIndex++;

        $timeString = $slotTime->format('H:i');
        // Slots allowed only between 09:00 and 16:30
        if ($timeString < '09:00' || $timeString > '16:30') {
            continue; 
        }

        $slotVal = $slotTime->format('Y-m-d H:i:s');
        
        // Show date if it is tomorrow
        $isTomorrow = $slotTime->format('Y-m-d') !== $now->format('Y-m-d');
        $slotDisplay = ($isTomorrow ? 'Tomorrow ' : '') . $slotTime->format('h:i A');

        $stmtCheck->execute([$slotVal]);
        $count = $stmtCheck->fetch()['count'];
        $isFull = $count >= $maxOrders;

        $slots[] = [
            'value' => $slotVal,
            'display' => $slotDisplay,
            'is_full' => $isFull,
            'orders' => $count
        ];
        $slotsGenerated++;
    }
} catch (PDOException $e) {
    error_log("Error generating slots: " . $e->getMessage());
}
?>

<?php require_once __DIR__ . '/../includes/navbar.php'; ?>

<div class="container yg-container my-5">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
        <div>
            <h2 class="text-primary mb-0">Shopping Cart</h2>
            <p class="text-secondary small mb-0">Review items, schedule collection, and verify payment</p>
        </div>
        <a href="browse.php" class="yg-btn yg-btn-outline" style="padding: 8px 16px; font-size: 14px;"><i class="bi bi-arrow-left me-1"></i>Back to Menu</a>
    </div>

    <div class="row g-4 mb-5">
        <!-- Cart Items Column -->
        <div class="col-lg-8" id="cart-items-list">
            <!-- Loaded dynamically via assets/js/cart.js -->
            <div class="text-center py-5">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
            </div>
        </div>

        <!-- Checkout Summary Column -->
        <div class="col-lg-4 d-none" id="billing-summary-card">
            <div class="card-glass p-4 sticky-top" style="top: 100px; border-radius: var(--border-radius-lg);">
                <h5 class="fw-bold text-primary mb-3">Order Checkout</h5>
                
                <!-- Coupon Code Section -->
                <div class="mb-4">
                    <label class="form-label text-secondary small fw-bold">Promo Coupon</label>
                    <div class="input-group">
                        <input type="text" class="yg-input form-glass-input" id="coupon-code" placeholder="WELCOME10" style="border-radius: 12px 0 0 12px; padding: 10px 14px;">
                        <button class="yg-btn yg-btn-primary" id="coupon-btn" type="button" style="border-radius: 0 12px 12px 0; padding: 12px 20px;">Apply</button>
                    </div>
                </div>

                <!-- Pickup Time Selection -->
                <form action="checkout_process.php" method="POST" id="checkout-form">
                    <!-- CSRF Token -->
                    <input type="hidden" name="csrf_token" value="<?php echo getCSRFToken(); ?>">
                    <!-- Checkout Double-Submit Prevention Token -->
                    <input type="hidden" name="checkout_token" value="<?php echo $_SESSION['checkout_token']; ?>">

                    <div class="mb-3">
                        <label for="pickup-time" class="form-label text-secondary small fw-bold">Select Pickup Time Slot</label>
                        <select class="yg-input form-glass-input" id="pickup-time" name="pickup_time" required style="padding: 12px 16px; border-radius: 12px;">
                            <?php foreach ($slots as $idx => $s): ?>
                                <option value="<?php echo $s['value']; ?>" <?php echo $s['is_full'] ? 'disabled' : ''; ?> <?php echo $idx === 0 ? 'selected' : ''; ?>>
                                    <?php echo $s['display']; ?> <?php echo $s['is_full'] ? '(Slot Full)' : ''; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Payment Method -->
                    <div class="mb-4">
                        <label class="form-label text-secondary small fw-bold">Payment Option</label>
                        <div class="d-flex flex-column gap-2">
                            <div class="form-check p-3 rounded border d-flex align-items-center gap-2" style="background: var(--bg-secondary); border-color: var(--border-color) !important; border-radius: 12px !important;">
                                <input class="form-check-input ms-0" type="radio" name="payment_method" id="pay-wallet" value="wallet" checked onclick="togglePayment(this.value)">
                                <label class="form-check-label text-secondary small ms-2 fw-semibold" for="pay-wallet">
                                    College Wallet (Balance: ₹<?php echo number_format($userWallet, 2); ?>)
                                </label>
                            </div>
                            <div class="form-check p-3 rounded border d-flex align-items-center gap-2" style="background: var(--bg-secondary); border-color: var(--border-color) !important; border-radius: 12px !important;">
                                <input class="form-check-input ms-0" type="radio" name="payment_method" id="pay-upi" value="upi" onclick="togglePayment(this.value)">
                                <label class="form-check-label text-secondary small ms-2 fw-semibold" for="pay-upi">UPI Payment</label>
                            </div>
                            <div class="form-check p-3 rounded border d-flex align-items-center gap-2" style="background: var(--bg-secondary); border-color: var(--border-color) !important; border-radius: 12px !important;">
                                <input class="form-check-input ms-0" type="radio" name="payment_method" id="pay-card" value="card" onclick="togglePayment(this.value)">
                                <label class="form-check-label text-secondary small ms-2 fw-semibold" for="pay-card">Credit / Debit Card</label>
                            </div>
                            <div class="form-check p-3 rounded border d-flex align-items-center gap-2" style="background: var(--bg-secondary); border-color: var(--border-color) !important; border-radius: 12px !important;">
                                <input class="form-check-input ms-0" type="radio" name="payment_method" id="pay-cash" value="cash" onclick="togglePayment(this.value)">
                                <label class="form-check-label text-secondary small ms-2 fw-semibold" for="pay-cash">Cash on Collection</label>
                            </div>
                        </div>
                    </div>

                    <!-- Bill details -->
                    <div class="border-top pt-3 text-secondary small mb-4">
                        <div class="d-flex justify-content-between mb-2">
                            <span>Subtotal</span>
                            <span id="bill-subtotal">₹0.00</span>
                        </div>
                        <div class="d-flex justify-content-between mb-2 text-danger">
                            <span>Coupon Discount</span>
                            <span id="bill-discount">-₹0.00</span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>GST (5%)</span>
                            <span id="bill-gst">₹0.00</span>
                        </div>
                        <div class="d-flex justify-content-between border-top pt-2 fw-bold text-primary fs-5">
                            <span>Total Payable</span>
                            <span id="bill-total">₹0.00</span>
                        </div>
                    </div>

                    <div id="wallet-warning" class="alert alert-danger d-none py-2 px-3 small">
                        <i class="bi bi-wallet2 me-1"></i> Insufficient wallet balance. Please pick another payment method or add funds.
                    </div>

                    <button type="submit" class="yg-btn yg-btn-primary w-100 justify-content-center py-3" id="place-order-btn" style="border-radius: 12px; font-size: 16px;">Confirm Order</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script src="<?php echo BASE_URL; ?>assets/js/cart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    loadCartDetails();
    
    <?php if (!empty($_SESSION['reorder_skipped'])): ?>
        <?php
        $skippedText = implode(', ', $_SESSION['reorder_skipped']);
        unset($_SESSION['reorder_skipped']);
        ?>
        setTimeout(() => {
            showToast('Reorder Notice', 'Unavailable items skipped: <?php echo htmlspecialchars($skippedText, ENT_QUOTES, 'UTF-8'); ?>', 'warning');
        }, 1200);
    <?php endif; ?>
    
    // Handle form submit wallet balance check and prevent double submissions
    document.getElementById('checkout-form').addEventListener('submit', function(e) {
        const pm = document.querySelector('input[name="payment_method"]:checked').value;
        const totalText = document.getElementById('bill-total').innerText.replace('₹', '');
        const total = parseFloat(totalText);
        const balance = <?php echo $userWallet; ?>;

        if (pm === 'wallet' && balance < total) {
            e.preventDefault();
            showToast('Checkout Failed', 'Insufficient wallet balance for this purchase.', 'danger');
            return;
        }

        // Disable button immediately to prevent double submissions
        const placeBtn = document.getElementById('place-order-btn');
        if (placeBtn) {
            placeBtn.disabled = true;
            placeBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Processing...';
        }
    });
});

function togglePayment(value) {
    const totalText = document.getElementById('bill-total').innerText.replace('₹', '');
    const total = parseFloat(totalText);
    const balance = <?php echo $userWallet; ?>;
    const warning = document.getElementById('wallet-warning');
    const placeBtn = document.getElementById('place-order-btn');

    if (value === 'wallet' && balance < total) {
        warning.classList.remove('d-none');
        placeBtn.disabled = true;
    } else {
        warning.classList.add('d-none');
        placeBtn.disabled = false;
    }
}

// Intercept cart loading to re-evaluate wallet capacity once prices load
const originalLoadCartDetails = loadCartDetails;
loadCartDetails = function() {
    originalLoadCartDetails();
    setTimeout(() => {
        const activeRadio = document.querySelector('input[name="payment_method"]:checked');
        if (activeRadio) togglePayment(activeRadio.value);
    }, 800);
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>