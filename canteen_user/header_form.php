
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include 'db_connection.php';

$cart_count = isset($_SESSION['cart']) ? count($_SESSION['cart']) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Campus Eats</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css" />
    <script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>
</head>
<body>

<header class="main-header">
    <div class="header-left">
        <a href="index.php" class="logo-link">
             <img src="image1.png" alt="Campus Eats Logo" class="logo-icon">

        </a>
        Campus Eats.....                                Hi,
        <?php if (isset($_SESSION['user_id'])): ?>
            <span class="user-greeting"> <?= htmlspecialchars($_SESSION['user_name'] ?? 'User'); ?>!</span>
        <?php endif; ?>
    </div>

    <div class="header-center-right">
        <nav class="main-nav">
            <ul>
                <li><a href="index.php">Home</a></li>
                <li><a href="index.php#menu">Menu</a></li>
                <li><a href="index.php#contact">Contact</a></li>
            </ul>
        </nav>
        <div class="header-right">
            <a href="cart.php" class="cart-icon-container">
                <img src="image.png" alt="Cart Icon" class="icon">
                <span class="cart-count"><?= $cart_count ?></span>
            </a>
            <?php if (isset($_SESSION['user_id'])): ?>
                <div class="user-actions">
                    <a href="my_orders.php" class="my-orders-link">My Orders</a>
                    <a href="logout.php" class="logout-link">Logout</a>
                </div>
            <?php else: ?>
                <a href="login.php">
                    <img src="https://via.placeholder.com/30/FFFFFF/000000?text=👤" alt="User Profile" class="profile-icon">
                </a>
            <?php endif; ?>
        </div>
    </div> </header>