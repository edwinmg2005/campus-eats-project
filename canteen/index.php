<?php
include 'db_connection.php';

$search_query = "";
$sql = "SELECT * FROM items ORDER BY item_id DESC"; // Default query

// Handle search
if (isset($_GET['search']) && !empty($_GET['search'])) {
    $search_term = mysqli_real_escape_string($conn, $_GET['search']);
    $sql = "SELECT * FROM items WHERE name LIKE '%$search_term%' ORDER BY item_id DESC";
    $search_query = htmlspecialchars($search_term);
}

$result = mysqli_query($conn, $sql);
?>
<!DOCTYPE html>
<html>
<head>
    <title>Canteen Admin Dashboard</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="container">

    <h2>Canteen Food Management</h2>

   <form method="GET" action="" class="search-form">
    <div class="search-box">
        <input type="text" name="search" placeholder="Search for food items..." value="<?= $search_query; ?>">
        
        <?php if (!empty($search_query)): ?>
            <a href="index.php" class="clear-search-btn" title="Clear Search">×</a>
        <?php endif; ?>

    </div>
    <input type="submit" class="btn" value="Search">
</form>
</form>

    <table>
        <tr>
            <th>Image</th>
            <th>Name</th>
            <th>Price (₹)</th>
            <th>Qty Avail.</th>
            <th>Type</th>
            <th>Veg</th>
            <th>Special</th>
            <th>Actions</th>
        </tr>
        <?php if (mysqli_num_rows($result) > 0): ?>
            <?php while ($row = mysqli_fetch_assoc($result)) { ?>
            <tr>
                <td><img src="<?= htmlspecialchars($row['image_url']); ?>" alt="<?= htmlspecialchars($row['name']); ?>"></td>
                <td><?= htmlspecialchars($row['name']); ?></td>
                <td><?= number_format($row['price'], 2); ?></td>
                <td><?= $row['available']; ?></td>
                <td><?= htmlspecialchars($row['type']); ?></td>
                <td><?= $row['is_veg'] ? 'Yes' : 'No'; ?></td>
                <td><?= $row['special'] ? 'Yes' : 'No'; ?></td>
                <td>
                    <a href="edit_item.php?id=<?= $row['item_id']; ?>" class="btn edit-btn">Edit</a>
                    <a href="delete_item.php?id=<?= $row['item_id']; ?>" class="btn delete-btn" onclick="return confirm('Are you sure?')">Delete</a>
                </td>
            </tr>
            <?php } ?>
        <?php else: ?>
            <tr><td colspan="7">No items found.</td></tr>
        <?php endif; ?>
    </table>
</div>

<div class="fixed-bottom-bar">
    <a href="additem.php">➕ Add New Food Item</a>
    <a href="orders.php">📦 View Orders</a>
    <a href="discounts.php">💰 Manage Offers</a>
</div>

</body>
</html>