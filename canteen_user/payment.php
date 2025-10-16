<?php
// Include Composer autoloader for the QR code library
require 'vendor/autoload.php';

use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;

// Use the header file that does not contain a form
include 'header_form.php'; 

// Security Check: Redirect if user is not logged in or cart is empty
if (!isset($_SESSION['user_id']) || empty($_SESSION['cart'])) {
    header('Location: index.php');
    exit();
}

// --- IMPORTANT: Set your UPI details here ---
$payee_upi_id = 'edwinmg5002@oksbi'; // <-- REPLACE WITH YOUR UPI ID
$payee_name = 'Campus Eats';             // <-- REPLACE WITH YOUR CANTEEN'S NAME

$total_amount = $_POST['total_amount'] ?? 0;
if ($total_amount <= 0 && !isset($_POST['confirm_payment'])) {
    header('Location: cart.php');
    exit();
}

// --- Logic to save the order AFTER the user confirms payment ---
if (isset($_POST['confirm_payment'])) {
    $user_id = $_SESSION['user_id'];
    $cart_items = $_SESSION['cart'];
    $qr_token = bin2hex(random_bytes(16));
    $final_total_amount = $_POST['total_amount']; // Get amount from hidden field

    // Start a database transaction. This ensures all queries succeed or none do.
    mysqli_begin_transaction($conn);
    try {
        // 1. Insert into the main 'orders' table
        $discount_id = (int)$_POST['discount_id'] > 0 ? (int)$_POST['discount_id'] : null;
        $discount_applied = (float)$_POST['discount_applied'];

        $stmt_orders = mysqli_prepare($conn, "INSERT INTO orders (user_id, total_amount, discount_id, discount_applied, qr_token) VALUES (?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt_orders, "idids", $user_id, $final_total_amount, $discount_id, $discount_applied, $qr_token);
        mysqli_stmt_execute($stmt_orders);
        $order_id = mysqli_insert_id($conn);

        // 2. Prepare statements for inserting order items and updating stock
        $stmt_items = mysqli_prepare($conn, "INSERT INTO order_items (order_id, item_id, quantity, price_per_item) VALUES (?, ?, ?, ?)");
        
        // ### THIS IS THE NEW PART THAT DECREASES STOCK ###
        $stmt_update_stock = mysqli_prepare($conn, "UPDATE items SET available = available - ? WHERE item_id = ?");

        foreach ($cart_items as $item_id => $item) {
            // First, insert the item into the order_items table
            mysqli_stmt_bind_param($stmt_items, "iiid", $order_id, $item_id, $item['quantity'], $item['price']);
            mysqli_stmt_execute($stmt_items);
            
            // Second, decrease the stock for that item in the items table
            mysqli_stmt_bind_param($stmt_update_stock, "ii", $item['quantity'], $item_id);
            mysqli_stmt_execute($stmt_update_stock);
        }
        // ### END OF NEW PART ###

        // If all queries were successful, commit the changes to the database
        mysqli_commit($conn);

        // Clear the user's cart
        unset($_SESSION['cart']);

        // Redirect to the success page to get the final slip
        header("Location: order_success.php?order_id=" . $order_id);
        exit();

    } catch (mysqli_sql_exception $e) {
        // If any query failed, roll back all changes
        mysqli_rollback($conn);
        // You can log the error: error_log($e->getMessage());
        echo "Error placing order. Please try again.";
    }
}

// --- Generate the UPI QR Code ---
$upi_uri = "upi://pay?pa=" . urlencode($payee_upi_id) . "&pn=" . urlencode($payee_name) . "&am=" . $total_amount . "&cu=INR";
$qr_code = new QrCode($upi_uri);
$writer = new PngWriter();
$result = $writer->write($qr_code);
$qr_code_data_uri = $result->getDataUri();
?>

<div class="payment-container">
    <h2>Complete Your Payment</h2>
    <p>Scan the QR code below with any UPI app to pay.</p>
    
    <div class="payment-qr-code">
        <img src="<?= $qr_code_data_uri; ?>" alt="UPI Payment QR Code">
    </div>

    <h3>Total Amount: ₹<?= number_format($total_amount, 2); ?></h3>

    <div class="payment-confirmation">
        <p>After completing the payment, click the button below to generate your order slip.</p>
        <form action="payment.php" method="POST">
            <input type="hidden" name="total_amount" value="<?= $total_amount; ?>">
            <button type="submit" name="confirm_payment" class="btn-confirm-payment">I Have Paid, Get My Slip</button>
        </form>
    </div>
</div>

<?php include 'footer.php'; ?>