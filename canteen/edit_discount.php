<?php
include 'db_connection.php';

if (!isset($_GET['id'])) {
    die("No discount ID provided!");
}

$id = $_GET['id'];
$result = mysqli_query($conn, "SELECT * FROM discounts WHERE discount_id = $id");
$discount = mysqli_fetch_assoc($result);

if (!$discount) {
    die("Discount not found!");
}

if (isset($_POST['update'])) {
    $description = mysqli_real_escape_string($conn, $_POST['description']);
    $min_order_amt = mysqli_real_escape_string($conn, $_POST['min_order_amt']);
    $discount_amt = mysqli_real_escape_string($conn, $_POST['discount_amt']);
    $active = isset($_POST['active']) ? 1 : 0;

    $sql = "UPDATE discounts SET 
                description = '$description', 
                min_order_amt = '$min_order_amt', 
                discount_amt = '$discount_amt', 
                active = '$active'
            WHERE discount_id = $id";

    if (mysqli_query($conn, $sql)) {
        header("Location: discounts.php?updated=1"); // Redirect back to discounts page
        exit();
    } else {
        $error = "Error: " . mysqli_error($conn);
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Edit Offer</title>
    <link rel="stylesheet" href="style.css">

</head>
<body>
<div class="container">
    <a href="index.php" class="btn back-btn">← Back to Dashboard</a>
    <h2>Edit Offer</h2>
    <div class="form-section">
    <form method="POST">
        <label>Description:</label>
        <input type="text" name="description" value="<?= htmlspecialchars($discount['description']); ?>" required>

        <label>Minimum Order Amount (₹):</label>
        <input type="number" step="0.01" name="min_order_amt" value="<?= $discount['min_order_amt']; ?>" required>

        <label>Discount Amount (₹):</label>
        <input type="number" step="0.01" name="discount_amt" value="<?= $discount['discount_amt']; ?>" required>

        <label><input type="checkbox" name="active" <?= $discount['active'] ? 'checked' : ''; ?>> Active</label>

        <input type="submit" name="update" class="btn" value="Update Offer">
    </form>

    <?php if (isset($error)): ?>
        <div class="message" style="color:red;"><?= $error; ?></div>
    <?php endif; ?>
</div>
</div>
</body>
</html>