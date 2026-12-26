<?php
/**
 * Invoice PDF Generator using DomPDF
 * College Canteen Ordering & Management System
 */

require_once __DIR__ . '/../includes/auth_helper.php';

use Dompdf\Dompdf;
use Dompdf\Options;

// Restrict access
if (!isLoggedIn()) {
    die("Unauthorized access. Please login first.");
}

$orderId = (int)($_GET['order_id'] ?? 0);
if ($orderId <= 0) {
    die("Invalid order ID.");
}

try {
    // 1. Fetch Order and Customer details
    $stmt = $pdo->prepare("
        SELECT o.*, u.role,
               u.name AS full_name, 
               COALESCE(t.college_id, s.college_id) AS college_id,
               COALESCE(t.department, s.department) AS department,
               u.email AS email
        FROM orders o 
        JOIN users u ON o.user_id = u.user_id 
        LEFT JOIN teachers t ON o.user_id = t.user_id AND u.role = 'TEACHER'
        LEFT JOIN students s ON o.user_id = s.user_id AND u.role = 'STUDENT'
        WHERE o.id = ?
    ");
    $stmt->execute([$orderId]);
    $order = $stmt->fetch();

    if (!$order) {
        die("Order not found.");
    }

    // Security: Only order owner or admin can download invoice
    if ($_SESSION['user_role'] !== 'admin' && (int)$order['user_id'] !== (int)$_SESSION['user_id']) {
        die("Access Denied. You do not own this order receipt.");
    }

    // 2. Fetch Order Items
    $stmtItems = $pdo->prepare("
        SELECT oi.*, m.name 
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

    // 4. Compile HTML Template for DomPDF
    $html = '
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <title>Invoice - ' . $order['token_number'] . '</title>
        <style>
            body { font-family: "Helvetica Neue", Helvetica, Arial, sans-serif; color: #333; line-height: 1.4; }
            .invoice-box { max-width: 800px; margin: auto; padding: 30px; border: 1px solid #eee; font-size: 14px; }
            .header { width: 100%; border-bottom: 2px solid #ff5722; padding-bottom: 15px; margin-bottom: 20px; }
            .header td { vertical-align: middle; }
            .canteen-title { font-size: 24px; font-weight: bold; color: #ff5722; }
            .canteen-sub { font-size: 11px; color: #6b7280; text-transform: uppercase; letter-spacing: 1px; font-weight: bold; }
            .token-block { font-size: 26px; font-weight: bold; color: #10b981; }
            .details-table { width: 100%; margin-bottom: 25px; }
            .details-table td { padding: 4px 0; vertical-align: top; }
            .items-table { width: 100%; border-collapse: collapse; margin-bottom: 25px; }
            .items-table th { background-color: #f3f4f6; color: #374151; font-weight: bold; text-align: left; padding: 10px; border: 1px solid #e5e7eb; font-size: 12px; }
            .items-table td { padding: 10px; border: 1px solid #e5e7eb; }
            .totals-block { width: 100%; text-align: right; margin-top: 10px; }
            .totals-block td { padding: 4px; }
            .fw-bold { font-weight: bold; }
            .text-right { text-align: right; }
            .text-center { text-align: center; }
            .footer-msg { text-align: center; font-size: 11px; color: #6b7280; margin-top: 40px; border-top: 1px solid #e5e7eb; padding-top: 15px; }
        </style>
    </head>
    <body>
        <div class="invoice-box">
            <!-- Header section -->
            <table class="header">
                <tr>
                    <td>
                        <span class="canteen-title">YummyGo</span><br>
                        <span class="canteen-sub">YOUR FAVORITE SNACK STOP</span>
                    </td>
                    <td class="text-right">
                        <span class="token-block">TOKEN: ' . $order['token_number'] . '</span><br>
                        <span style="font-size: 12px; font-weight: bold; color: #374151;">Slot: ' . date('h:i A', strtotime($order['pickup_time'])) . '</span>
                    </td>
                </tr>
            </table>

            <!-- Customer & Invoice Details -->
            <table class="details-table">
                <tr>
                    <td width="50%">
                        <strong style="color: #ff5722;">Customer Information:</strong><br>
                        <span>Name: ' . htmlspecialchars($order['full_name']) . '</span><br>
                        <span>College ID: ' . htmlspecialchars($order['college_id']) . '</span><br>
                        <span style="text-transform: capitalize;">Role / Dept: ' . strtolower($order['role']) . ' (' . htmlspecialchars($order['department'] ?? 'General') . ')</span>
                    </td>
                    <td width="50%" class="text-right">
                        <strong style="color: #ff5722;">Invoice Details:</strong><br>
                        <span>Order ID: ' . $formattedOrderId . '</span><br>
                        <span>Order Date: ' . date('M d, Y h:i A', strtotime($order['created_at'])) . '</span><br>
                        <span>Payment: ' . strtoupper($order['payment_method']) . ' (' . ucfirst($order['payment_status']) . ')</span>
                    </td>
                </tr>
            </table>

            <!-- Items list -->
            <table class="items-table">
                <thead>
                    <tr>
                        <th>Food Item</th>
                        <th width="15%" class="text-right">Price</th>
                        <th width="10%" class="text-center">Qty</th>
                        <th width="20%" class="text-right">Total</th>
                    </tr>
                </thead>
                <tbody>';
                
                foreach ($items as $item) {
                    $itemTotal = $item['price'] * $item['quantity'];
                    $html .= '
                    <tr>
                        <td>' . htmlspecialchars($item['name']) . '</td>
                        <td class="text-right">₹' . number_format($item['price'], 2) . '</td>
                        <td class="text-center">' . $item['quantity'] . '</td>
                        <td class="text-right">₹' . number_format($itemTotal, 2) . '</td>
                    </tr>';
                }

                $html .= '
                </tbody>
            </table>

            <!-- Totals block -->
            <table class="totals-block" align="right" style="width: 50%;">
                <tr>
                    <td>Subtotal:</td>
                    <td width="40%">₹' . number_format($subtotal, 2) . '</td>
                </tr>';
                
                if ($discount > 0.01) {
                    $html .= '
                    <tr style="color: #ef4444;">
                        <td>Discount:</td>
                        <td>-₹' . number_format($discount, 2) . '</td>
                    </tr>';
                }

                $html .= '
                <tr>
                    <td>GST (5%):</td>
                    <td>₹' . number_format($gst, 2) . '</td>
                </tr>
                <tr class="fw-bold" style="font-size: 16px; color: #ff5722;">
                    <td>Total Paid:</td>
                    <td>₹' . number_format($total, 2) . '</td>
                </tr>
            </table>

            <div style="clear: both;"></div>

            <div class="footer-msg">
                <p>Thank you for ordering with YummyGo. Please enjoy your meal!</p>
                <p>Digital Token validation security signature is verified on server database records.</p>
            </div>
        </div>
    </body>
    </html>';

    // 5. Initialize DomPDF and render PDF
    $options = new Options();
    $options->set('isHtml5ParserEnabled', true);
    $dompdf = new Dompdf($options);
    $dompdf->loadHtml($html);
    $dompdf->setPaper('A4', 'portrait');
    $dompdf->render();

    // Stream PDF directly to browser
    $dompdf->stream("invoice_" . $order['token_number'] . ".pdf", ["Attachment" => false]);
    exit();

} catch (Exception $e) {
    error_log("DomPDF invoice error: " . $e->getMessage());
    die("Critical Error: Failed to generate PDF invoice. " . $e->getMessage());
}