<?php
include 'db_connection.php';
$message = "";

// Handle Add Discount
if (isset($_POST['add_discount'])) {
    $description = mysqli_real_escape_string($conn, $_POST['description']);
    $min_order_amt = mysqli_real_escape_string($conn, $_POST['min_order_amt']);
    $discount_amt = mysqli_real_escape_string($conn, $_POST['discount_amt']);
    $active = isset($_POST['active']) ? 1 : 0;

    $sql = "INSERT INTO discounts (description, min_order_amt, discount_amt, active)
            VALUES ('$description', '$min_order_amt', '$discount_amt', '$active')";

    if (mysqli_query($conn, $sql)) {
        $message = "✅ Discount added successfully!";
    } else {
        $message = "❌ Error adding discount: " . mysqli_error($conn);
    }
}

// Handle Delete Discount
if (isset($_GET['delete_id'])) {
    $id = intval($_GET['delete_id']);
    $sql = "DELETE FROM discounts WHERE discount_id = $id";
    if (mysqli_query($conn, $sql)) {
        $message = "🗑️ Discount deleted successfully!";
    } else {
        $message = "❌ Error deleting discount: " . mysqli_error($conn);
    }
}

// Fetch Discounts
$result = mysqli_query($conn, "SELECT * FROM discounts ORDER BY discount_id DESC");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Manage Offers - Canteen Admin</title>
    <link rel="stylesheet" href="style.css">
    
</head>
<body>

<div class="container">
    <a href="index.php" class="btn back-btn">← Back to Dashboard</a>
    <h2>Manage Canteen Offers & Discounts</h2>

    <?php if ($message): ?>
        <div class="message"><?= $message; ?></div>
    <?php endif; ?>

    <div class="form-section">
        <h3>Add New Offer</h3>
        <form method="POST" action="">
            <label>Description:</label>
            <input type="text" name="description" placeholder="e.g., 10% off on orders above ₹500" required>

            <label>Minimum Order Amount (₹):</label>
            <input type="number" step="0.01" name="min_order_amt" required>

            <label>Discount Amount (₹):</label>
            <input type="number" step="0.01" name="discount_amt" required>

            <label><input type="checkbox" name="active" checked> Active</label>

            <input type="submit" name="add_discount" class="btn" value="Add Offer">
        </form>
    </div>

    <h3>Existing Offers</h3>
    <table>
        <tr>
            <th>ID</th>
            <th>Description</th>
            <th>Min. Order Amt (₹)</th>
            <th>Discount Amt (₹)</th>
            <th>Active</th>
            <th>Actions</th>
        </tr>
        <?php if (mysqli_num_rows($result) > 0): ?>
            <?php while ($row = mysqli_fetch_assoc($result)) { ?>
            <tr>
                <td><?= $row['discount_id']; ?></td>
                <td><?= htmlspecialchars($row['description']); ?></td>
                <td><?= number_format($row['min_order_amt'], 2); ?></td>
                <td><?= number_format($row['discount_amt'], 2); ?></td>
                <td><?= $row['active'] ? 'Yes' : 'No'; ?></td>
                <td class="action-btns">
                    <a href="edit_discount.php?id=<?= $row['discount_id']; ?>" class="btn edit-discount-btn">✏️ Edit</a>
                    <a href="discounts.php?delete_id=<?= $row['discount_id']; ?>" class="btn delete-discount-btn" onclick="return confirm('Are you sure you want to delete this offer?')">🗑️ Delete</a>
                </td>
            </tr>
            <?php } ?>
        <?php else: ?>
            <tr><td colspan="6">No offers found.</td></tr>
        <?php endif; ?>
    </table>
</div>

</body>
</html>