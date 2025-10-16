<?php
include 'header_form.php';

if (!isset($_SESSION['user_id']) || !isset($_GET['order_id'])) {
    header('Location: my_orders.php');
    exit();
}
$order_id = (int)$_GET['order_id'];
$user_id = $_SESSION['user_id'];

// Fetch order details (ensure this order belongs to the user)
$order_query = "SELECT * FROM orders WHERE order_id = ? AND user_id = ?";
$stmt = mysqli_prepare($conn, $order_query);
mysqli_stmt_bind_param($stmt, "ii", $order_id, $user_id);
mysqli_stmt_execute($stmt);
$order_result = mysqli_stmt_get_result($stmt);
$order = mysqli_fetch_assoc($order_result);
if (!$order) {
    echo '<div class="order-details-container"><p>Order not found or access denied.<br>Debug: order_id=' . htmlspecialchars($order_id) . ', user_id=' . htmlspecialchars($user_id) . '</p></div>';
    include 'footer.php';
    exit();
}
// Fetch items for this order
$items_query = "SELECT oi.item_id, i.name, oi.quantity, oi.price_per_item AS price FROM order_items oi JOIN items i ON oi.item_id = i.item_id WHERE oi.order_id = ?";
$items_stmt = mysqli_prepare($conn, $items_query);
mysqli_stmt_bind_param($items_stmt, "i", $order_id);
mysqli_stmt_execute($items_stmt);
$items_result = mysqli_stmt_get_result($items_stmt);
$debug_items_count = mysqli_num_rows($items_result);
$has_items = $debug_items_count > 0;
?>

<style>
/* General body and container styling */
body {
    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
    background-color: #f0f2f5;
    margin: 0;
    padding: 0;
}

/* Page container */
.order-details-container {
    max-width: 800px;
    margin: 40px auto;
    padding: 30px;
    background-color: #fff;
    border-radius: 12px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
    text-align: center;
}

.order-details-container h2 {
    color: #333;
    font-size: 2.2em;
    margin-bottom: 10px;
}

.order-details-container p {
    color: #555;
    font-size: 1em;
    margin: 5px 0;
}

/* Status badge */
.status-badge {
    padding: 6px 12px;
    border-radius: 20px;
    font-weight: bold;
    color: #fff;
    text-transform: uppercase;
    font-size: 0.85em;
}

.status-delivered {
    background-color: #28a745;
}

.status-pending {
    background-color: #ffc107;
}

/* Order table */
.order-items-table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 25px;
    background-color: #f9f9f9;
    border-radius: 8px;
    overflow: hidden;
}

.order-items-table th, 
.order-items-table td {
    padding: 15px;
    border: 1px solid #ddd;
    text-align: left;
    color: #444;
}

.order-items-table th {
    background-color: #e9ecef;
    font-weight: 600;
}

/* Rating button */
.btn-rate {
    background-color: #007bff;
    color: white;
    padding: 8px 16px;
    border: none;
    border-radius: 5px;
    font-size: 0.9em;
    cursor: pointer;
    transition: background-color 0.3s;
}

.btn-rate:hover {
    background-color: #0056b3;
}

/* Footer and buttons */
.order-details-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-top: 30px;
    padding-top: 20px;
    border-top: 2px solid #e9ecef;
}

.btn-back {
    display: inline-block;
    padding: 10px 22px;
    background: #2196f3;
    color: #fff;
    border-radius: 6px;
    text-decoration: none;
    font-weight: bold;
    transition: background-color 0.3s;
}

.btn-back:hover {
    background: #1e87db;
}

/* Modal styling */
.modal-overlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0, 0, 0, 0.6);
    display: none;
    justify-content: center;
    align-items: center;
    z-index: 1000;
}

.modal-content {
    background-color: #fff;
    padding: 30px 40px;
    border-radius: 12px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.2);
    position: relative;
    max-width: 450px;
    text-align: center;
}

.modal-close {
    position: absolute;
    top: 15px;
    right: 15px;
    font-size: 2em;
    border: none;
    background: none;
    cursor: pointer;
    color: #888;
}

.modal-close:hover {
    color: #333;
}

.modal-content h3 {
    margin-top: 0;
    color: #333;
}

.btn-submit-rating {
    background-color: #4CAF50;
    color: white;
    padding: 10px 20px;
    border: none;
    border-radius: 5px;
    font-size: 1em;
    cursor: pointer;
    transition: background-color 0.3s, transform 0.2s;
    margin-top: 20px;
}

.btn-submit-rating:hover {
    background-color: #45a049;
    transform: translateY(-2px);
}

/* Star rating within modal */
.star-rating {
    display: inline-block;
    font-size: 0;
    direction: rtl; /* For right-to-left star display */
}

.star-rating input {
    display: none;
}

.star-rating label {
    font-size: 2em;
    color: #ccc;
    cursor: pointer;
    transition: color 0.2s, transform 0.2s;
    display: inline-block;
}

.star-rating label:hover,
.star-rating label:hover ~ label,
.star-rating input:checked ~ label {
    color: gold;
    transform: scale(1.1);
}
</style>

<div class="order-details-container">
    <h2>Order #<?= $order_id ?> Details</h2>
    <p><strong>Date:</strong> <?= date("d M Y, h:i A", strtotime($order['order_time'])); ?></p>
    <p><strong>Status:</strong> <span class="status-badge <?= $order['is_scanned'] ? 'status-delivered' : 'status-pending'; ?>">
        <?= $order['is_scanned'] ? 'Completed' : 'Pending Pickup'; ?>
    </span></p>
    <?php if ($has_items): ?>
    <table class="order-items-table">
        <thead>
            <tr><th>Item</th><th>Quantity</th><th>Price</th><th>Subtotal</th><th>Rate</th></tr>
        </thead>
        <tbody>
        <?php mysqli_data_seek($items_result, 0); while ($item = mysqli_fetch_assoc($items_result)): ?>
            <tr>
                <td><?= htmlspecialchars($item['name']); ?></td>
                <td><?= $item['quantity']; ?></td>
                <td>₹<?= number_format($item['price'], 2); ?></td>
                <td>₹<?= number_format($item['price'] * $item['quantity'], 2); ?></td>
                <td>
                <?php if ($order['is_scanned']): ?>
                    <button class="btn-rate" onclick="openRatingModal(<?= $item['item_id']; ?>, '<?= htmlspecialchars(addslashes($item['name'])); ?>')">Rate</button>
                <?php else: ?>
                    <span class="text-muted">-</span>
                <?php endif; ?>
                </td>
            </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
    <?php else: ?>
        <div class="order-error-message">No items found for this order.</div>
    <?php endif; ?>
    <div class="order-details-footer">
        <strong>Total: ₹<?= number_format($order['total_amount'], 2); ?></strong>
        <a href="my_orders.php" class="btn-back">Back to Orders</a>
    </div>
</div>

<!-- Rating Modal (reuse from my_orders.php) -->
<div id="rating-modal" class="modal-overlay">
    <div class="modal-content">
        <button class="modal-close" onclick="closeRatingModal()">&times;</button>
        <h3>Rate "<span id="modal-item-name"></span>"</h3>
        <form action="submit_rating.php?order_id=<?= $order_id ?>" method="POST">
            <input type="hidden" name="item_id" id="modal-item-id">
            <div class="star-rating">
                <input type="radio" id="star5" name="rating" value="5" /><label for="star5" title="5 stars"></label>
                <input type="radio" id="star4" name="rating" value="4" /><label for="star4" title="4 stars"></label>
                <input type="radio" id="star3" name="rating" value="3" /><label for="star3" title="3 stars"></label>
                <input type="radio" id="star2" name="rating" value="2" /><label for="star2" title="2 stars"></label>
                <input type="radio" id="star1" name="rating" value="1" /><label for="star1" title="1 star"></label>
            </div>
            <button type="submit" class="btn-submit-rating">Submit Rating</button>
        </form>
    </div>
</div>
<script>
function openRatingModal(itemId, itemName) {
    document.getElementById('modal-item-id').value = itemId;
    document.getElementById('modal-item-name').textContent = itemName;
    document.getElementById('rating-modal').style.display = 'flex';
}
function closeRatingModal() {
    document.getElementById('rating-modal').style.display = 'none';
}
</script>
<?php include 'footer.php'; ?>