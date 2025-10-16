<?php
// Use the header file that does not have a form
include 'header_form.php'; 

// Security checks for login and empty cart
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php?redirect=checkout');
    exit();
}
if (empty($_SESSION['cart'])) {
    header('Location: index.php');
    exit();
}

// --- Logic to calculate cart subtotal ---
$cart_items_display = [];
$subtotal_display = 0; // Renamed from grand_total_display
if (!empty($_SESSION['cart'])) {
    $item_ids = array_keys($_SESSION['cart']);
    if (!empty($item_ids)) {
        $item_ids_string = implode(',', array_map('intval', $item_ids));
        $query = "SELECT * FROM items WHERE item_id IN ($item_ids_string)";
        $result = mysqli_query($conn, $query);
        while ($row = mysqli_fetch_assoc($result)) {
            $item_id = $row['item_id'];
            $quantity = $_SESSION['cart'][$item_id]['quantity'];
            $item_subtotal = $row['price'] * $quantity;
            $subtotal_display += $item_subtotal;
            $cart_items_display[] = [ 'name' => $row['name'], 'quantity' => $quantity, 'subtotal' => $item_subtotal ];
        }
    }
}

// --- NEW: Fetch available and applicable discounts ---
$applicable_discounts = [];
$discounts_query = "SELECT * FROM discounts WHERE active = 1 AND min_order_amt <= ?";
$stmt = mysqli_prepare($conn, $discounts_query);
mysqli_stmt_bind_param($stmt, "d", $subtotal_display);
mysqli_stmt_execute($stmt);
$discounts_result = mysqli_stmt_get_result($stmt);
while ($discount = mysqli_fetch_assoc($discounts_result)) {
    $applicable_discounts[] = $discount;
}
mysqli_stmt_close($stmt);
?>

<div class="checkout-container">
    <h2>Checkout Summary</h2>
    <div class="order-summary">
        <h3>Your Order</h3>
        <table class="summary-table">
            <?php foreach ($cart_items_display as $item): ?>
            <tr>
                <td><?= htmlspecialchars($item['name']); ?> (x<?= $item['quantity']; ?>)</td>
                <td>₹<?= number_format($item['subtotal'], 2); ?></td>
            </tr>
            <?php endforeach; ?>
            
            <!-- Price breakdown rows -->
            <tr class="subtotal-row">
                <td><strong>Subtotal</strong></td>
                <td id="subtotal-amount"><strong>₹<?= number_format($subtotal_display, 2); ?></strong></td>
            </tr>
            <tr class="discount-row">
                <td>Discount</td>
                <td id="discount-amount">- ₹0.00</td>
            </tr>
            <tr class="total-row">
                <td><strong>Grand Total</strong></td>
                <td id="grand-total-amount"><strong>₹<?= number_format($subtotal_display, 2); ?></strong></td>
            </tr>
        </table>
    </div>

    <!-- NEW: Discount Selection Section -->
    <?php if (!empty($applicable_discounts)): ?>
    <div class="discount-section">
        <h4>🎉 Apply a Discount</h4>
        <div class="discount-options">
            <label>
                <input type="radio" name="discount" value="0" data-amount="0" checked> No Discount
            </label>
            <?php foreach ($applicable_discounts as $discount): ?>
            <label>
                <input type="radio" name="discount" value="<?= $discount['discount_id']; ?>" data-amount="<?= $discount['discount_amt']; ?>">
                <?= htmlspecialchars($discount['description']); ?> (-₹<?= number_format($discount['discount_amt'], 2); ?>)
            </label>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <div class="confirm-action">
        <form action="payment.php" method="POST" id="payment-form">
            <!-- Hidden inputs to send final data to payment.php -->
            <input type="hidden" name="total_amount" id="final-total-input" value="<?= $subtotal_display; ?>">
            <input type="hidden" name="discount_id" id="discount-id-input" value="0">
            <input type="hidden" name="discount_applied" id="discount-applied-input" value="0.00">
            <button type="submit" name="proceed_to_payment" class="btn-confirm-order">Proceed to Payment</button>
        </form>
    </div>
</div>

<!-- NEW: JavaScript to handle real-time price updates -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const subtotal = <?= $subtotal_display; ?>;
    const discountRadios = document.querySelectorAll('input[name="discount"]');
    
    discountRadios.forEach(radio => {
        radio.addEventListener('change', function() {
            const discountAmount = parseFloat(this.dataset.amount);
            const discountId = this.value;
            const newTotal = subtotal - discountAmount;
            
            // Update the displayed amounts
            document.getElementById('discount-amount').textContent = `- ₹${discountAmount.toFixed(2)}`;
            document.getElementById('grand-total-amount').innerHTML = `<strong>₹${newTotal.toFixed(2)}</strong>`;
            
            // Update the hidden form fields
            document.getElementById('final-total-input').value = newTotal.toFixed(2);
            document.getElementById('discount-id-input').value = discountId;
            document.getElementById('discount-applied-input').value = discountAmount.toFixed(2);
        });
    });
});
</script>

<?php include 'footer.php'; ?>