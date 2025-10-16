<?php
session_start();
include 'db_connection.php';

$cart_count = isset($_SESSION['cart']) ? count($_SESSION['cart']) : 0;
$search_term = $_GET['search'] ?? '';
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

    <nav class="main-nav">
        <ul>
            <li><a href="index.php">Home</a></li>
            <li><a href="index.php#menu">Menu</a></li>
            <li><a href="index.php#contact">Contact</a></li>
        </ul>
    </nav>
    
    <div class="header-right">
    <form method="GET" action="index.php#menu" id="filter-form" class="header-search-form">
        <div class="search-bar-container">
            <input type="text" name="search" placeholder="Search for food..." value="<?= htmlspecialchars($search_term); ?>">
            
            <?php if (!empty($search_term)): ?>
                <?php
                    // This makes sure your other filters are not cleared when you clear the search
                    $current_filter = $_GET['filter'] ?? 'all';
                    $clear_search_url = 'index.php?filter=' . urlencode($current_filter);
                ?>
                <a href="<?= $clear_search_url; ?>" class="clear-search-btn" title="Clear Search">❌</a>
            <?php endif; ?>
            
        </div>
        <a href="cart.php" class="cart-icon-container" id="cart-icon-anchor">
            <img src="image.png" alt="Cart Icon" class="icon">
            <span class="cart-count"><?= $cart_count ?></span>
            <!-- Cart popup message will be injected here -->
            <div id="cart-message-popup" style="display:none;"></div>
        </a>
    
    <?php if (isset($_SESSION['user_id'])): ?>
        <div class="user-actions">
            <a href="my_orders.php" class="my-orders-link">My Orders</a>
            <a href="logout.php" class="logout-link">Logout</a>
        </div>
    <?php else: ?>
        <a href="login.php" class="login-link">
            <img src="user.jpg" alt="User Profile" class="profile-icon">
            <span>Login</span>
        </a>
    <?php endif; ?>
</div>
</header>