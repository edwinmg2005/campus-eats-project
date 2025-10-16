<?php
include 'db_connection.php';
$error = "";

if (!isset($_GET['id'])) { die("No item ID provided!"); }
$id = intval($_GET['id']);

// Handle form submission for update
if (isset($_POST['update'])) {
    $name = $_POST['name'];
    $price = $_POST['price'];
    $available = $_POST['available'];
    $image_url = $_POST['image_url'];
    $type = $_POST['type'];
    $is_veg = isset($_POST['is_veg']) ? 1 : 0;
    $special = isset($_POST['special']) ? 1 : 0; // ## ADDED THIS LINE ##
    
    $sql = "UPDATE items SET name = ?, price = ?, available = ?, image_url = ?, type = ?, is_veg = ?, special = ? WHERE item_id = ?";
    $stmt = $conn->prepare($sql);
    // The type string "sdisssi" becomes "sdisssii" with the new integer for 'special' and 'item_id'
    $stmt->bind_param("sdisssii", $name, $price, $available, $image_url, $type, $is_veg, $special, $id);

    if ($stmt->execute()) {
        header("Location: index.php");
        exit();
    } else {
        $error = "Error: " . $stmt->error;
    }
    $stmt->close();
}

// Fetch the item to populate the form
$stmt = $conn->prepare("SELECT * FROM items WHERE item_id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$item = $result->fetch_assoc();
if (!$item) { die("Item not found!"); }
$stmt->close();
$conn->close();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Edit Item</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">
    <a href="index.php" class="btn back-btn">← Back</a>
    <h2>Edit Food Item</h2>
    
    <div class="form-section">
        <form method="POST">
            <label for="name">Item Name:</label>
            <input type="text" id="name" name="name" value="<?= htmlspecialchars($item['name']); ?>" required>

            <label for="type">Category:</label>
            <select id="type" name="type" required>
                <option value="Lunch" <?= ($item['type'] == 'Lunch') ? 'selected' : ''; ?>>Lunch</option>
                <option value="Drinks" <?= ($item['type'] == 'Drinks') ? 'selected' : ''; ?>>Drinks</option>
                <option value="Quick Bites" <?= ($item['type'] == 'Quick Bites') ? 'selected' : ''; ?>>Quick Bites</option>
                <option value="General" <?= ($item['type'] == 'General') ? 'selected' : ''; ?>>General</option>
            </select>

            <label for="price">Price (₹):</label>
            <input type="number" id="price" name="price" step="0.01" value="<?= $item['price']; ?>" required>

            <label for="available">Quantity Available:</label>
            <input type="number" id="available" name="available" value="<?= $item['available']; ?>" required>

            <label for="image_url">Image URL:</label>
            <input type="text" id="image_url" name="image_url" value="<?= htmlspecialchars($item['image_url']); ?>">

            <div>
                <input type="checkbox" id="is_veg" name="is_veg" value="1" <?= $item['is_veg'] ? 'checked' : ''; ?>>
                <label for="is_veg" class="checkbox-label">🌿 Vegetarian</label>
            </div>

            <div>
                <input type="checkbox" id="special" name="special" value="1" <?= $item['special'] ? 'checked' : ''; ?>>
                <label for="special" class="checkbox-label">⭐ Special Item</label>
            </div>

            <input type="submit" name="update" class="btn" value="Update Item">
        </form>
    </div>
</div>
</body>
</html>