<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include 'db_connection.php';

// Handle rating submission (POST) BEFORE any output
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['item_id'], $_POST['rating'])) {
    if (!isset($_SESSION['user_id'])) {
        header('Location: my_orders.php');
        exit();
    }
    
    $user_id = $_SESSION['user_id'];
    $order_id = (int)$_GET['order_id'];
    $item_id = (int)$_POST['item_id'];
    $rating = (int)$_POST['rating'];

    if ($rating >= 1 && $rating <= 5) {
        $stmt = $conn->prepare("INSERT INTO ratings (user_id, item_id, rating) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE rating = VALUES(rating)");
        
        if (!$stmt) {
            die('Prepare failed: ' . $conn->error);
        }
        
        $stmt->bind_param("iii", $user_id, $item_id, $rating);
        $stmt->execute();
        $stmt->close();

        $update_stmt = $conn->prepare("UPDATE items SET average_rating = (SELECT AVG(rating) FROM ratings WHERE item_id = ?), rating_count = (SELECT COUNT(rating) FROM ratings WHERE item_id = ?) WHERE item_id = ?");
        if ($update_stmt) {
            $update_stmt->bind_param("iii", $item_id, $item_id, $item_id);
            $update_stmt->execute();
            $update_stmt->close();
        }

        header('Location: submit_rating.php?order_id=' . $order_id . '&rated=1');
        exit();
    }
}

// Existing logic to display the page content
if (!isset($_SESSION['user_id']) || !isset($_GET['order_id'])) {
    header('Location: my_orders.php');
    exit();
}
$user_id = $_SESSION['user_id'];
$order_id = (int)$_GET['order_id'];

$order_query = "SELECT * FROM orders WHERE order_id = ? AND user_id = ?";
$stmt = $conn->prepare($order_query);
$stmt->bind_param("ii", $order_id, $user_id);
$stmt->execute();
$order_result = $stmt->get_result();
$order = $order_result->fetch_assoc();
$stmt->close();
if (!$order) {
    echo '<div style="padding:2em;">Order not found or access denied.</div>';
    exit();
}

$items_query = "SELECT oi.item_id, i.name, oi.quantity, oi.price_per_item AS price FROM order_items oi JOIN items i ON oi.item_id = i.item_id WHERE oi.order_id = ?";
$items_stmt = $conn->prepare($items_query);
$items_stmt->bind_param("i", $order_id);
$items_stmt->execute();
$items_result = $items_stmt->get_result();

include 'header_form.php';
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

/* Star rating section */
.star-rating {
    display: inline-block;
    font-size: 0; /* Hides whitespace */
}

.star-rating input {
    display: none;
}

.star-rating label {
    font-size: 2em;
    color: #ccc;
    cursor: pointer;
    transition: color 0.2s, transform 0.2s;
}

.star-rating label:hover,
.star-rating label:hover ~ label,
.star-rating input:checked ~ label {
    color: gold;
    transform: scale(1.1);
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
    margin-left: 10px;
}

.btn-submit-rating:hover {
    background-color: #45a049;
    transform: translateY(-2px);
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
</style>

<div class="order-details-container">
    <h2>Order #<?= $order_id ?> Items & Ratings</h2>
    <p><strong>Date:</strong> <?= date("d M Y, h:i A", strtotime($order['order_time'])); ?></p>
    <p><strong>Status:</strong> <span class="status-badge <?= $order['is_scanned'] ? 'status-delivered' : 'status-pending'; ?>">
        <?= $order['is_scanned'] ? 'Completed' : 'Pending Pickup'; ?>
    </span></p>
    <table class="order-items-table">
        <thead>
            <tr><th>Item</th><th>Quantity</th><th>Price</th><th>Subtotal</th><th>Rate</th></tr>
        </thead>
        <tbody>
        <?php while ($item = $items_result->fetch_assoc()): ?>
            <tr>
                <td><?= htmlspecialchars($item['name']); ?></td>
                <td><?= $item['quantity']; ?></td>
                <td>₹<?= number_format($item['price'], 2); ?></td>
                <td>₹<?= number_format($item['price'] * $item['quantity'], 2); ?></td>
                <td>
                <?php if ($order['is_scanned']): ?>
                    <?php
                    // Check if user has already rated this item
                    $has_rated_query = "SELECT rating FROM ratings WHERE user_id = ? AND item_id = ?";
                    $has_rated_stmt = $conn->prepare($has_rated_query);
                    $has_rated_stmt->bind_param("ii", $user_id, $item['item_id']);
                    $has_rated_stmt->execute();
                    $has_rated_result = $has_rated_stmt->get_result();
                    $user_rating = $has_rated_result->fetch_assoc();
                    $has_rated_stmt->close();
                    ?>
                    <?php if ($user_rating): ?>
                        <span style="color:#28a745; font-weight: bold;">Rated: <?= htmlspecialchars($user_rating['rating']); ?>/5</span>
                    <?php else: ?>
                        <form action="submit_rating.php?order_id=<?= $order_id ?>" method="POST" style="display:inline-block;">
                            <input type="hidden" name="item_id" value="<?= $item['item_id']; ?>">
                            <div class="star-rating">
                                <input type="radio" id="star5-<?= $item['item_id']; ?>" name="rating" value="5" /><label for="star5-<?= $item['item_id']; ?>" title="5 stars"></label>
                                <input type="radio" id="star4-<?= $item['item_id']; ?>" name="rating" value="4" /><label for="star4-<?= $item['item_id']; ?>" title="4 stars"></label>
                                <input type="radio" id="star3-<?= $item['item_id']; ?>" name="rating" value="3" /><label for="star3-<?= $item['item_id']; ?>" title="3 stars"></label>
                                <input type="radio" id="star2-<?= $item['item_id']; ?>" name="rating" value="2" /><label for="star2-<?= $item['item_id']; ?>" title="2 stars"></label>
                                <input type="radio" id="star1-<?= $item['item_id']; ?>" name="rating" value="1" /><label for="star1-<?= $item['item_id']; ?>" title="1 star"></label>
                            </div>
                            <button type="submit" class="btn-submit-rating">Submit</button>
                        </form>
                    <?php endif; ?>
                <?php else: ?>
                    <span style="color:#888;">-</span>
                <?php endif; ?>
                </td>
            </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
    <div class="order-details-footer">
        <strong>Total: ₹<?= number_format($order['total_amount'], 2); ?></strong>
        <a href="my_orders.php" class="btn-back">Back to Orders</a>
    </div>
</div>
<?php 
$items_stmt->close();
mysqli_close($conn);
include 'footer.php'; 
?>