<?php
include 'header_form.php'; // Use the header without a form

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php?redirect=my_orders');
    exit();
}
$user_id = $_SESSION['user_id'];

// Fetch all orders for this user
$query = "SELECT order_id, total_amount, order_time, is_scanned FROM orders WHERE user_id = ? ORDER BY order_time DESC";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$orders_result = mysqli_stmt_get_result($stmt);
?>

<div class="order-history-container">
    <h2>My Order History</h2>

    <?php if ($orders_result && mysqli_num_rows($orders_result) > 0): ?>
        <?php while ($order = mysqli_fetch_assoc($orders_result)): ?>
            <div class="order-card">
                <div class="order-card-header">
                    <h4>Order #<?= $order['order_id']; ?></h4>
                    <span><?= date("d M Y, h:i A", strtotime($order['order_time'])); ?></span>
                </div>
                <div class="order-card-footer">
                    <strong>Total: ₹<?= number_format($order['total_amount'], 2); ?></strong>
                    <span class="status-badge <?= $order['is_scanned'] ? 'status-delivered' : 'status-pending'; ?>">
                        <?= $order['is_scanned'] ? 'Completed' : 'Pending Pickup'; ?>
                    </span>
                    <a href="order_details.php?order_id=<?= $order['order_id']; ?>" class="btn-view-details">View Details</a>
                </div>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <p class="no-orders-message">You haven't placed any orders yet.</p>
        <a href="index.php#menu" class="btn-shopping">Start Shopping</a>
    <?php endif; ?>
</div>

<!-- NEW: Rating Modal (Pop-up) -->
<div id="rating-modal" class="modal-overlay">
    <div class="modal-content">
        <button class="modal-close" onclick="closeRatingModal()">&times;</button>
        <h3>Rate "<span id="modal-item-name"></span>"</h3>
        <form action="submit_rating.php" method="POST">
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

<?php 
mysqli_stmt_close($stmt);
mysqli_close($conn);
include 'footer.php'; 
?>