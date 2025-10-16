<?php
session_start();
include 'db_connection.php'; // Make sure this file is present

// Initialize cart if it doesn't exist
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

if (isset($_POST['add_to_cart'])) {
    // Get item details from the form
    $item_id = (int)$_POST['item_id'];
    $item_name = $_POST['item_name'];
    $item_price = $_POST['item_price'];
    $quantity_to_add = (int)$_POST['quantity'];

    if ($quantity_to_add <= 0) {
        // Redirect if quantity is invalid
        header('Location: index.php?error=invalid_quantity#menu');
        exit();
    }

    // --- NEW: Server-side Stock Validation ---
    // 1. Get the current available stock from the database
    $stmt = $conn->prepare("SELECT available FROM items WHERE item_id = ?");
    $stmt->bind_param("i", $item_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $item_data = $result->fetch_assoc();
    $available_stock = $item_data['available'] ?? 0;
    $stmt->close();

    // 2. Check how many of this item are already in the cart
    $quantity_in_cart = $_SESSION['cart'][$item_id]['quantity'] ?? 0;
    
    // 3. Check if the requested quantity exceeds available stock
    if (($quantity_in_cart + $quantity_to_add) > $available_stock) {
        // If stock is insufficient, redirect back with an error message
        header('Location: index.php?error=nostock&stock=' . $available_stock . '#menu');
        exit();
    }
    // --- End of Stock Validation ---


    // If stock is sufficient, add the item to the cart
    if (isset($_SESSION['cart'][$item_id])) {
        // If it's already in the cart, just update the quantity
        $_SESSION['cart'][$item_id]['quantity'] += $quantity_to_add;
    } else {
        // If it's a new item, add it with all its details
        $_SESSION['cart'][$item_id] = [
            'name' => $item_name,
            'price' => $item_price,
            'quantity' => $quantity_to_add
        ];
    }
    
    // If AJAX request, return JSON
    if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
        echo json_encode([
            'success' => true,
            'cart_count' => count($_SESSION['cart'])
        ]);
        exit();
    } else {
        // Redirect back on success
        header('Location: index.php?status=added#menu');
        exit();
    }
}
?>