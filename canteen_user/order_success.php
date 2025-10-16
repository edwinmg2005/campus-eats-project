<?php
// Include the Composer autoloader
require 'vendor/autoload.php';

// Use the necessary classes from the QR code library
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter; // <-- We need to add this class

include 'header.php'; // Includes session and DB connection

// Ensure user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Get the order ID from the URL and validate it
if (!isset($_GET['order_id'])) {
    echo "No order specified.";
    exit();
}
$order_id = (int)$_GET['order_id'];
$user_id = $_SESSION['user_id'];

// --- Fetch order details from the database ---
$stmt = mysqli_prepare($conn, "SELECT * FROM orders WHERE order_id = ? AND user_id = ?");
mysqli_stmt_bind_param($stmt, "ii", $order_id, $user_id);
mysqli_stmt_execute($stmt);
$order_result = mysqli_stmt_get_result($stmt);
$order = mysqli_fetch_assoc($order_result);

if (!$order) {
    echo "Order not found or you do not have permission to view it.";
    exit();
}

// Fetch items associated with the order
$stmt_items = mysqli_prepare($conn, "SELECT oi.*, i.name FROM order_items oi JOIN items i ON oi.item_id = i.item_id WHERE oi.order_id = ?");
mysqli_stmt_bind_param($stmt_items, "i", $order_id);
mysqli_stmt_execute($stmt_items);
$items_result = mysqli_stmt_get_result($stmt_items);


// --- Generate the QR Code (Corrected Compatible Syntax) ---
$validation_url = 'http://localhost/mini-canteen/campus_eats/canteen/validate.php?token=' . $order['qr_token'];

$qr_code = new QrCode($validation_url);
$qr_code->setSize(200);

// Create a writer instance
$writer = new PngWriter();

// Get the result from the writer
$result = $writer->write($qr_code);

// Get the data URI from the result object
$qr_code_data_uri = $result->getDataUri();
// --- End of corrected section ---


?>

<div class="order-success-container">
    <div class="printable-slip">
        <h2>✅ Order Placed Successfully!</h2>
        <p>Thank you for your order. Please present this slip with the QR code at the counter.</p>
        
        <div class="order-details">
            <h3>Order #<?= $order['order_id']; ?></h3>
            <p><strong>Date:</strong> <?= date("d M Y, h:i A", strtotime($order['order_time'])); ?></p>
        </div>

        <table class="slip-table">
            <thead>
                <tr>
                    <th>Item</th>
                    <th>Quantity</th>
                    <th>Price</th>
                    <th>Subtotal</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($item = mysqli_fetch_assoc($items_result)): ?>
                <tr>
                    <td><?= htmlspecialchars($item['name']); ?></td>
                    <td><?= $item['quantity']; ?></td>
                    <td>₹<?= number_format($item['price_per_item'], 2); ?></td>
                    <td>₹<?= number_format($item['price_per_item'] * $item['quantity'], 2); ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
            <tfoot>
                <tr class="total-row">
                    <td colspan="3"><strong>Grand Total</strong></td>
                    <td><strong>₹<?= number_format($order['total_amount'], 2); ?></strong></td>
                </tr>
            </tfoot>
        </table>

        <div class="qr-code-container">
            <p>Scan this code to validate your order:</p>
            <img src="<?= $qr_code_data_uri; ?>" alt="Order QR Code">
        </div>
    </div>

    <div class="actions">
        <button onclick="window.print()" class="btn-print">📄 Print Slip</button>
        <a href="index.php" class="btn-home">🏠 Back to Home</a>
    </div>
</div>

<?php include 'footer.php'; ?>