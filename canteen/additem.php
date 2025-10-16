<?php
include 'db_connection.php'; // Use the central connection file
$message = "";

if (isset($_POST['submit'])) {
    // Sanitize and prepare data
    $name = $_POST['name'];
    $price = $_POST['price'];
    $available = $_POST['available'];
    $image_url = $_POST['image_url'];
    $type = $_POST['type'];
    $is_veg = isset($_POST['is_veg']) ? 1 : 0;
    $special = isset($_POST['special']) ? 1 : 0; // ## ADDED THIS LINE ##
    
    // SQL query with placeholders (?) for security
    $sql = "INSERT INTO items (name, price, available, image_url, type, is_veg, special) VALUES (?, ?, ?, ?, ?, ?, ?)";

    // Prepare, bind, and execute the statement
    $stmt = $conn->prepare($sql);
    // The type string "sdisss" becomes "sdisssi" with the new integer for 'special'
    $stmt->bind_param("sdisssi", $name, $price, $available, $image_url, $type, $is_veg, $special);

    if ($stmt->execute()) {
        header("Location: index.php");
        exit();
    } else {
        $message = "❌ Error: " . $stmt->error;
    }
    $stmt->close();
}
$conn->close();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Add Food Item - Canteen</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="container">
    <a href="index.php" class="btn back-btn">← Back</a>
    <h2>Add New Food Item</h2>

    <div class="form-section">
        <form method="POST" action="">
            <label for="name">Item Name:</label>
            <input type="text" id="name" name="name" required>
            
            <label for="type">Category:</label>
            <select id="type" name="type" required>
                <option value="Lunch">Lunch</option>
                <option value="Drinks">Drinks</option>
                <option value="Quick Bites">Quick Bites</option>
                <option value="General">General</option>
            </select>

            <label for="price">Price (₹):</label>
            <input type="number" id="price" step="0.01" name="price" required>

            <label for="available">Quantity Available:</label>
            <input type="number" id="available" name="available" required>

            <label for="image_url">Image URL:</label>
            <input type="text" id="image_url" name="image_url" placeholder="http://example.com/image.jpg">

            <div>
                <input type="checkbox" id="is_veg" name="is_veg" value="1">
                <label for="is_veg" class="checkbox-label">🌿 Vegetarian</label>
            </div>

            <div>
                <input type="checkbox" id="special" name="special" value="1">
                <label for="special" class="checkbox-label">⭐ Special Item</label>
            </div>

            <input type="submit" name="submit" class="btn" value="Add Item">
        </form>
    </div>
</div>

</body>
</html>