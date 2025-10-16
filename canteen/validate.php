<?php
// This should be the path to your connection file from within the admin folder
include 'db_connection.php'; 

$message = '';
$message_class = '';
$order_details = null;

// 1. Check if a token is provided in the URL
if (isset($_GET['token'])) {
    $token = $_GET['token'];

    // 2. Look for the order with this token
    $stmt = mysqli_prepare($conn, "SELECT * FROM orders WHERE qr_token = ?");
    mysqli_stmt_bind_param($stmt, "s", $token);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $order = mysqli_fetch_assoc($result);

    // 3. Decide what to do based on the result
    if ($order) {
        // Case A: The order exists. Now check if it's already been scanned.
        if ($order['is_scanned'] == 1) {
            $message = '⚠️ This order has already been validated.';
            $message_class = 'scanned';
            $order_details = $order;
        } else {
            // Case B: First time scanning. Update the database.
            $update_stmt = mysqli_prepare($conn, "UPDATE orders SET is_scanned = 1, scanned_at = NOW() WHERE order_id = ?");
            mysqli_stmt_bind_param($update_stmt, "i", $order['order_id']);
            mysqli_stmt_execute($update_stmt);

            $message = '✅ Success! Order Validated.';
            $message_class = 'success';
            $order_details = $order;
        }
    } else {
        // Case C: The token is not found in the database.
        $message = '❌ Invalid QR Code. Order not found.';
        $message_class = 'error';
    }
} else {
    $message = 'No order token provided. Please scan a QR code.';
    $message_class = 'error';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Validate Order</title>
    <style>
        body { font-family: Arial, sans-serif; background-color: #f0f2f5; margin: 0; padding: 20px; display: flex; justify-content: center; align-items: center; min-height: 100vh; }
        .container { background-color: white; padding: 40px; border-radius: 12px; box-shadow: 0 4px 20px rgba(0,0,0,0.1); text-align: center; max-width: 500px; width: 100%; }
        h1 { font-size: 2.5em; margin-top: 0; }
        .success { color: #28a745; }
        .scanned { color: #ffc107; }
        .error { color: #dc3545; }
        p { color: #555; font-size: 1.1em; }
        .order-info { margin-top: 30px; text-align: left; border-top: 1px solid #eee; padding-top: 20px; }
        .order-info strong { display: inline-block; width: 150px; }
    </style>
</head>
<body>
    <div class="container">
        <h1 class="<?= $message_class; ?>"><?= $message; ?></h1>
        
        <?php if ($order_details): ?>
            <div class="order-info">
                <p><strong>Order ID:</strong> #<?= $order_details['order_id']; ?></p>
                <p><strong>Total Amount:</strong> ₹<?= number_format($order_details['total_amount'], 2); ?></p>
                <p><strong>Order Time:</strong> <?= date("d M Y, h:i A", strtotime($order_details['order_time'])); ?></p>
                <?php if ($order_details['is_scanned']): ?>
                    <p><strong>Validated At:</strong> <?= date("d M Y, h:i A", strtotime($order_details['scanned_at'])); ?></p>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>