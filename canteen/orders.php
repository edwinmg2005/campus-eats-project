<?php
include 'db_connection.php';

// Determine the view type (default to 'detailed')
$view_type = isset($_GET['view']) ? $_GET['view'] : 'detailed';
$result = null;

// --- Start of Corrected and Refactored Code ---

if ($view_type === 'item_wise') {
    // This query for the item-wise summary is correct.
    $query = "
        SELECT
            i.name AS item_name,
            SUM(oi.quantity) AS total_quantity_ordered,
            SUM(oi.quantity * i.price) AS total_revenue_from_item
        FROM
            order_items oi
        JOIN
            items i ON oi.item_id = i.item_id
        GROUP BY
            i.item_id, i.name
        ORDER BY
            total_quantity_ordered DESC, item_name ASC
    ";
    $page_title = "Item-wise Order Summary";

} else {
    // For 'detailed' and 'pending' views, we use the same base query.
    $query = "
        SELECT
            o.order_id,
            o.user_id,
            i.name AS item_name,
            oi.quantity,
            o.total_amount,
            o.order_time
        FROM
            orders o
        JOIN
            order_items oi ON o.order_id = oi.order_id
        JOIN
            items i ON oi.item_id = i.item_id
    ";

    // Conditionally add the WHERE clause for the 'pending' view.
    if ($view_type === 'pending') {
        // THE FIX: WHERE clause now comes BEFORE ORDER BY.
        $query .= " WHERE o.is_scanned = 0";
        $page_title = "Canteen Orders (Pending)";
    } else {
        $page_title = "Canteen Orders (Detailed List)";
    }

    // Add the ORDER BY clause at the end for both views.
    $query .= " ORDER BY o.order_time DESC";
}

$result = mysqli_query($conn, $query);

// --- End of Corrected Code ---
?>

<!DOCTYPE html>
<html>
<head>
    <title><?= $page_title; ?></title>
    <link rel="stylesheet" href="style.css">
    
</head>
<body>

<div class="container">
    <a href="index.php" class="btn back-btn">← Back to Dashboard</a>

    <h2><?= $page_title; ?></h2>

    <table>
        <?php if ($view_type === 'detailed'): ?>
            <tr>
                <th>Order ID</th>
                <th>User ID</th>
                <th>Item</th>
                <th>Quantity</th>
                <th>Total Price (₹)</th>
                <th>Order Time</th>
            </tr>
            <?php if (mysqli_num_rows($result) > 0): ?>
                <?php while ($row = mysqli_fetch_assoc($result)) { ?>
                <tr>
                    <td><?= $row['order_id']; ?></td>
                    <td><?= $row['user_id']; ?></td>
                    <td><?= htmlspecialchars($row['item_name']); ?></td>
                    <td><?= $row['quantity']; ?></td>
                    <td><?= number_format($row['total_amount'], 2); ?></td>
                    <td><?= $row['order_time']; ?></td>
                </tr>
                <?php } ?>
            <?php else: ?>
                <tr><td colspan="6">No detailed orders found.</td></tr>
            <?php endif; ?>
<?php elseif ($view_type === 'pending'): ?>
            <tr>
                <th>Order ID</th>
                <th>User ID</th>
                <th>Item</th>
                <th>Quantity</th>
                <th>Total Price (₹)</th>
                <th>Order Time</th>
            </tr>
            <?php if (mysqli_num_rows($result) > 0): ?>
                <?php while ($row = mysqli_fetch_assoc($result)) { ?>
                <tr>
                    <td><?= $row['order_id']; ?></td>
                    <td><?= $row['user_id']; ?></td>
                    <td><?= htmlspecialchars($row['item_name']); ?></td>
                    <td><?= $row['quantity']; ?></td>
                    <td><?= number_format($row['total_amount'], 2); ?></td>
                    <td><?= $row['order_time']; ?></td>
                </tr>
                <?php } ?>
            <?php else: ?>
                <tr><td colspan="6">No pending orders found.</td></tr>
            <?php endif; ?>
        <?php else: /* view_type === 'item_wise' */ ?>
            <tr>
                <th>Item Name</th>
                <th>Total Quantity Ordered</th>
                <th>Total Revenue from Item (₹)</th>
            </tr>
            <?php if (mysqli_num_rows($result) > 0): ?>
                <?php while ($row = mysqli_fetch_assoc($result)) { ?>
                <tr>
                    <td><?= htmlspecialchars($row['item_name']); ?></td>
                    <td><?= $row['total_quantity_ordered']; ?></td>
                    <td><?= number_format($row['total_revenue_from_item'], 2); ?></td>
                </tr>
                <?php } ?>
            <?php else: ?>
                <tr><td colspan="3">No items have been ordered yet.</td></tr>
            <?php endif; ?>
        <?php endif; ?>
    </table>
</div>
<div class="fixed-bottom-bar">
    <a href="?view=detailed" class="<?= $view_type === 'detailed' ? 'active' : ''; ?>">Detailed Orders</a>
    <a href="?view=pending" class="<?= $view_type === 'pending' ? 'active' : ''; ?>">Pending Orders</a>
    <a href="?view=item_wise" class="<?= $view_type === 'item_wise' ? 'active' : ''; ?>">Item-wise Summary</a>
</div>

</body>
</html>