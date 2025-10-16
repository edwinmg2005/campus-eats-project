
<?php
// Use the header that does NOT have a form to prevent nesting issues
include 'header_form.php';

$error_messages = []; // An array to hold any error messages

// --- Handle UPDATE item quantity with Stock Validation ---
if (isset($_POST['update_cart'])) {
    $item_ids_to_check = array_keys($_POST['quantities']);
    if (!empty($item_ids_to_check)) {
        $item_ids_string = implode(',', array_map('intval', $item_ids_to_check));
        $stock_query = "SELECT item_id, available, name FROM items WHERE item_id IN ($item_ids_string)";
        $stock_result = mysqli_query($conn, $stock_query);
        $available_stock = [];
        while ($row = mysqli_fetch_assoc($stock_result)) {
            $available_stock[$row['item_id']] = ['available' => $row['available'], 'name' => $row['name']];
        }

        foreach ($_POST['quantities'] as $item_id => $quantity) {
            $quantity = (int)$quantity;
            $stock = $available_stock[$item_id]['available'] ?? 0;

            if ($quantity <= 0) {
                unset($_SESSION['cart'][$item_id]);
                continue;
            }

            if ($quantity > $stock) {
                $_SESSION['cart'][$item_id]['quantity'] = $stock;
                $error_messages[] = "Only " . $stock . " of '" . htmlspecialchars($available_stock[$item_id]['name']) . "' are available. Your quantity has been adjusted.";
            } else {
                $_SESSION['cart'][$item_id]['quantity'] = $quantity;
            }
        }
    }
    $cart_updated = true;
}


// --- Handle REMOVE item from cart ---
if (isset($_GET['remove'])) {
    $item_id_to_remove = $_GET['remove'];
    if (isset($_SESSION['cart'][$item_id_to_remove])) {
        unset($_SESSION['cart'][$item_id_to_remove]);
    }
    header('Location: cart.php');
    exit();
}


// --- Display Cart ---
$cart_items = [];
$grand_total = 0;
// Fetch cart items and latest prices from DB
if (!empty($_SESSION['cart'])) {
    $item_ids = array_keys($_SESSION['cart']);
    if (!empty($item_ids)) {
        $item_ids_string = implode(',', array_map('intval', $item_ids));
        $query = "SELECT * FROM items WHERE item_id IN ($item_ids_string)";
        $result = mysqli_query($conn, $query);
        while ($row = mysqli_fetch_assoc($result)) {
            $item_id = $row['item_id'];
            // Use the quantity from the session
            $quantity = $_SESSION['cart'][$item_id]['quantity'];
            $subtotal = $row['price'] * $quantity;
            $grand_total += $subtotal;
            $cart_items[] = [ 'id' => $item_id, 'name' => $row['name'], 'price' => $row['price'], 'image_url' => $row['image_url'], 'quantity' => $quantity, 'subtotal' => $subtotal ];
        }
    }
}
?>

<div class="cart-container">
    <h2>Your Shopping Cart</h2>


    <!-- Cart updated message -->
    <?php if (!empty($cart_updated)): ?>
        <div class="cart-updated-message" style="background:#4caf50;color:#fff;padding:10px 20px;border-radius:6px;margin-bottom:15px;max-width:350px;">
            Cart updated
        </div>
    <?php endif; ?>

    <!-- NEW: Display error messages here -->
    <?php if (!empty($error_messages)): ?>
        <div class="error-message-cart">
            <?php foreach ($error_messages as $msg): ?>
                <p><?= $msg; ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>


    <?php if (empty($cart_items)): ?>
        <p class="cart-empty-message">Your cart is currently empty.</p>
        <a href="index.php#menu" class="btn-shopping">Continue Shopping</a>
    <?php else: ?>
    <form action="cart.php" method="POST">
            <table class="cart-table">
                <thead>
                    <tr>
                        <th colspan="2">Product</th>
                        <th>Price</th>
                        <th>Quantity</th>
                        <th>Subtotal</th>
                        <th>&nbsp;</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($cart_items as $item): ?>
                    <tr>
                        <td class="product-image"><img src="<?= htmlspecialchars($item['image_url']); ?>" alt="<?= htmlspecialchars($item['name']); ?>"></td>
                        <td class="product-name"><?= htmlspecialchars($item['name']); ?></td>
                        <td>₹<?= number_format($item['price'], 2); ?></td>
                        <td class="product-quantity"><input type="number" name="quantities[<?= $item['id']; ?>]" class="quantity-input" value="<?= $item['quantity']; ?>" min="1"></td>
                        <td>₹<?= number_format($item['subtotal'], 2); ?></td>
                        <td class="product-remove"><a href="cart.php?remove=<?= $item['id']; ?>" class="remove-link" title="Remove item">×</a></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <div class="cart-actions"><button type="submit" name="update_cart" class="btn-update">Update Cart</button></div>
        </form>
        </form>
        <div class="cart-summary">
            <h3>Cart Total: ₹<?= number_format($grand_total, 2); ?></h3>
            <a href="checkout.php" class="btn-checkout">Proceed to Checkout</a>
        </div>
    <?php endif; ?>
</div>

<?php include 'footer.php'; ?>