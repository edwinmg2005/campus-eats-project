<?php
// Add these two lines at the VERY TOP to show any hidden errors
error_reporting(E_ALL);
ini_set('display_errors', 1);

include 'header.php'; // Includes the DB connection and the opening <form> tag

// Show popup if redirected from rating
if (isset($_GET['rating_added']) && $_GET['rating_added'] == '1') {
    echo "<script>alert('Rating added');</script>";
}


// --- NEW: Add this block to display stock error messages ---
if (isset($_GET['error']) && $_GET['error'] === 'nostock') {
    $stock_available = isset($_GET['stock']) ? (int)$_GET['stock'] : 'some';
    echo "<div class='error-message'>Could not add item. Only " . $stock_available . " left in stock.</div>";
}
if (isset($_GET['error']) && $_GET['error'] === 'invalid_quantity') {
    echo "<div class='error-message'>Please enter a valid quantity.</div>";
}

// Fetch Special for hero
$specials_query = "SELECT * FROM items WHERE special = 1 AND available > 0 LIMIT 5";
$specials_result = mysqli_query($conn, $specials_query);

// Fetch discount offers
$offers_query = "SELECT * FROM discounts WHERE active = 1 ORDER BY min_order_amt ASC LIMIT 3";
$offers_result = mysqli_query($conn, $offers_query);

// Main Filtering Logic
$selected_filter = $_GET['filter'] ?? 'all';

$sql = "SELECT * FROM items WHERE available > 0";
$conditions = [];
$params = [];
$types = '';

if (!empty($search_term)) {
    $conditions[] = "name LIKE ?";
    $params[] = "%" . $search_term . "%";
    $types .= 's';
}

if ($selected_filter !== 'all') {
    $filter_parts = explode('_', $selected_filter, 2);
    if (count($filter_parts) === 2) {
        $filter_key = $filter_parts[0];
        $filter_value = $filter_parts[1];

        if ($filter_key === 'type') { $conditions[] = "type = ?"; $params[] = $filter_value; $types .= 's'; } 
        elseif ($filter_key === 'special') { $conditions[] = "special = 1"; } 
        elseif ($filter_key === 'veg') { $conditions[] = "is_veg = 1"; }
    }
}

if (!empty($conditions)) { $sql .= " AND " . implode(' AND ', $conditions); }
$sql .= " ORDER BY name ASC";

$stmt = $conn->prepare($sql);
if (!empty($params)) { $stmt->bind_param($types, ...$params); }
$stmt->execute();
$items_result = $stmt->get_result();
?>

<section class="hero-slider-section">
    <div class="swiper hero-swiper">
        <div class="swiper-wrapper">
            <div class="swiper-slide">
                <div class="hero-video-container">
                    <video playsinline autoplay muted loop class="hero-video-bg"><source src="Untitled-1.mp4" type="video/mp4"></video>
                    
                </div>
            </div>
            <?php if ($specials_result): while ($item = mysqli_fetch_assoc($specials_result)): ?>
            <div class="swiper-slide special-item-slide">
                <div class="special-content">
                    <div class="item-details">
                        <span class="delicias">Today's Special</span>
                        <h3 class="item-name"><?= htmlspecialchars($item['name']); ?></h3>
                        <p class="item-description"><?= htmlspecialchars($item['description'] ?? ''); ?></p>
                    </div>
                    <div class="item-image-container"><img src="<?= htmlspecialchars($item['image_url']); ?>" alt="<?= htmlspecialchars($item['name']); ?>" class="item-image"></div>
                    <div class="price-sticker"><span>Only</span><span class="price">₹<?= number_format($item['price'], 2); ?></span></div>
                </div>
            </div>
            <?php endwhile; endif; ?>
<?php if ($offers_result): while ($offer = mysqli_fetch_assoc($offers_result)): ?>
    <div class="swiper-slide offer-slide-generic">
        <div class="offer-content">
            <h4 class="offer-title">Special Offer!</h4>
            <h2 class="offer-name"><?= htmlspecialchars($offer['description']); ?></h2>
            <h3 class="offer-amount">Flat ₹<?= number_format($offer['discount_amt'], 0); ?> OFF</h3>
            <p class="offer-minimum">For minimum order of ₹<?= number_format($offer['min_order_amt'], 0); ?></p>
            <a href="#menu" class="offer-button">Shop Now</a>
        </div>
    </div>
<?php endwhile; endif; ?>
            
        </div> 
        <div class="swiper-pagination"></div><div class="swiper-button-prev"></div><div class="swiper-button-next"></div>
    </div>
</section>

<section class="filter-controls">
    <div class="filter-buttons">
        <input type="radio" name="filter" value="all" id="filter_all" onchange="this.form.submit();" <?= (!isset($_GET['filter']) || $_GET['filter'] == 'all') ? 'checked' : ''; ?>>
        <label for="filter_all" class="category-item"><span class="category-icon">🍽️</span> All</label>
        <input type="radio" name="filter" value="type_Lunch" id="filter_lunch" onchange="this.form.submit();" <?= (isset($_GET['filter']) && $_GET['filter'] == 'type_Lunch') ? 'checked' : ''; ?>>
        <label for="filter_lunch" class="category-item"><span class="category-icon category-red">🍱</span> Lunch</label>
        <input type="radio" name="filter" value="special_1" id="filter_specials" onchange="this.form.submit();" <?= (isset($_GET['filter']) && $_GET['filter'] == 'special_1') ? 'checked' : ''; ?>>
        <label for="filter_specials" class="category-item"><span class="category-icon category-yellow">⭐</span> Specials</label>
        <input type="radio" name="filter" value="type_Drinks" id="filter_drinks" onchange="this.form.submit();" <?= (isset($_GET['filter']) && $_GET['filter'] == 'type_Drinks') ? 'checked' : ''; ?>>
        <label for="filter_drinks" class="category-item"><span class="category-icon category-blue">🍷</span> Drinks</label>
        <input type="radio" name="filter" value="veg_1" id="filter_veg" onchange="this.form.submit();" <?= (isset($_GET['filter']) && $_GET['filter'] == 'veg_1') ? 'checked' : ''; ?>>
        <label for="filter_veg" class="category-item"><span class="category-icon category-green">🌿</span> Veg Options</label>
        <input type="radio" name="filter" value="type_Quick Bites" id="filter_quick" onchange="this.form.submit();" <?= (isset($_GET['filter']) && $_GET['filter'] == 'type_Quick Bites') ? 'checked' : ''; ?>>
        <label for="filter_quick" class="category-item"><span class="category-icon category-orange">🍔</span> Quick Bites</label>
    </div>
</section>
</form> <section id="menu" class="menu-section">
    <h2 class="section-title">Available Items</h2>
    <div class="product-grid">
        <?php if ($items_result && $items_result->num_rows > 0): ?>
            <?php while ($item = $items_result->fetch_assoc()): ?>
                <div class="product-card">
                    <div class="product-image-container"><img src="<?= htmlspecialchars($item['image_url']); ?>" alt="<?= htmlspecialchars($item['name']); ?>"><?php if ($item['special']): ?><span class="tag new-tag">Special!</span><?php endif; ?></div>
                    <div class="product-info">
                        <h3 class="product-name"><?= htmlspecialchars($item['name']); ?></h3>
                        <div class="product-rating">
                            <span class="stars" style="--rating: <?= $item['average_rating']; ?>;"></span>
                            <span class="rating-count">(<?= $item['rating_count']; ?>)</span>
                            <?php if ($item['rating_count'] > 0): ?>
                                <span class="user-rating-label">Avg: <?= number_format($item['average_rating'], 1); ?>/5</span>
                            <?php endif; ?>
                        </div>
                        <p class="product-description"><?= htmlspecialchars($item['description'] ?? 'A delicious menu item.'); ?></p>
                        <div class="product-price"><span class="current-price">₹<?= number_format($item['price'], 2); ?></span></div>
                        <form class="add-to-cart-form" action="cart_handler.php" method="POST" data-item-id="<?= $item['item_id']; ?>">
                            <input type="hidden" name="item_id" value="<?= $item['item_id']; ?>">
                            <input type="hidden" name="item_name" value="<?= htmlspecialchars($item['name']); ?>">
                            <input type="hidden" name="item_price" value="<?= $item['price']; ?>">
                            <div class="add-to-cart-action">
                                <input type="number" name="quantity" class="quantity-input" value="1" min="1" max="<?= $item['available']; ?>">
                                <button type="submit" name="add_to_cart" class="order-now-btn">Add to Cart</button>
                            </div>
                        </form>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <p class="no-items-found">No items match your selected filters.</p>
        <?php endif; ?>
    </div>
</section>




<script>
    const swiper = new Swiper('.hero-swiper', { loop: true, autoplay: { delay: 4000, disableOnInteraction: false }, pagination: { el: '.swiper-pagination', clickable: true }, navigation: { nextEl: '.swiper-button-next', prevEl: '.swiper-button-prev' }, });

    // AJAX Add to Cart
        document.querySelectorAll('.add-to-cart-form').forEach(function(form) {
            form.addEventListener('submit', function(e) {
                e.preventDefault();
                const formData = new FormData(form);
                // Ensure add_to_cart is always sent
                if (!formData.has('add_to_cart')) {
                    formData.append('add_to_cart', '1');
                }
                fetch('cart_handler.php', {
                    method: 'POST',
                    body: formData,
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                })
                .then(res => res.json())
                .then(data => {
                    if(data.success) {
                        showCartMessage('Added to cart!');
                        // Update cart count in header
                        const cartCount = document.querySelector('.cart-count');
                        if(cartCount) cartCount.textContent = data.cart_count;
                    } else {
                        showCartMessage('Could not add to cart.');
                    }
                })
                .catch(() => showCartMessage('Error adding to cart.'));
            });
        });

        function showCartMessage(msg) {
            let msgDiv = document.getElementById('cart-message-popup');
            if (!msgDiv) return;
            msgDiv.textContent = msg;
            msgDiv.style.display = 'block';
            msgDiv.style.opacity = '1';
            setTimeout(() => {
                msgDiv.style.opacity = '0';
                setTimeout(() => { msgDiv.style.display = 'none'; }, 300);
            }, 1800);
        }
</script>

<?php
$stmt->close();
mysqli_close($conn);
include 'footer.php';
?>