<?php
require_once 'config.php';

$page = isset($_GET['page']) ? $_GET['page'] : 'home';
$conn = getDBConnection();

// Get products for homepage
$products = [];
if ($page == 'home') {
    $result = $conn->query("SELECT * FROM products WHERE is_active = 1 ORDER BY created_at DESC LIMIT 8");
    while ($row = $result->fetch_assoc()) {
        $products[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Arts Stationery Shop - Online Shopping</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=Raleway:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        :root {
            --primary: #2C3E50;
            --secondary: #E74C3C;
            --accent: #3498DB;
            --success: #27AE60;
            --warning: #F39C12;
            --bg: #ECF0F1;
            --white: #FFFFFF;
            --text: #2C3E50;
            --text-light: #7F8C8D;
        }
        body {
            font-family: 'Raleway', sans-serif;
            background: var(--bg);
            color: var(--text);
            line-height: 1.6;
        }
        h1, h2, h3, h4 {
            font-family: 'Playfair Display', serif;
        }
        /* Header */
        .header {
            background: var(--primary);
            padding: 16px 0;
            position: sticky;
            top: 0;
            z-index: 1000;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .header-inner {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .logo {
            color: var(--white);
            font-size: 28px;
            font-weight: 700;
            font-family: 'Playfair Display', serif;
            text-decoration: none;
        }
        .logo span {
            color: var(--secondary);
        }
        .nav {
            display: flex;
            gap: 32px;
        }
        .nav a {
            color: var(--white);
            text-decoration: none;
            font-weight: 500;
            transition: color 0.3s;
        }
        .nav a:hover {
            color: var(--secondary);
        }
        .header-actions {
            display: flex;
            gap: 16px;
            align-items: center;
        }
        .cart-icon {
            position: relative;
            color: var(--white);
            font-size: 20px;
            cursor: pointer;
        }
        .cart-badge {
            position: absolute;
            top: -8px;
            right: -8px;
            background: var(--secondary);
            color: white;
            font-size: 12px;
            width: 18px;
            height: 18px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
        }
        .btn-outline {
            background: transparent;
            border: 2px solid var(--white);
            color: var(--white);
        }
        .btn-outline:hover {
            background: var(--white);
            color: var(--primary);
        }
        .btn-primary {
            background: var(--secondary);
            color: var(--white);
        }
        .btn-primary:hover {
            background: #C0392B;
        }
        .btn-accent {
            background: var(--accent);
            color: var(--white);
        }
        /* Hero Section */
        .hero {
            background: linear-gradient(135deg, rgba(44,62,80,0.9), rgba(52,152,219,0.7)), url('images/hero-bg.jpg');
            background-size: cover;
            background-position: center;
            padding: 100px 24px;
            text-align: center;
            color: var(--white);
        }
        .hero h1 {
            font-size: 48px;
            margin-bottom: 16px;
        }
        .hero p {
            font-size: 20px;
            margin-bottom: 32px;
            opacity: 0.9;
        }
        /* Categories */
        .categories {
            max-width: 1200px;
            margin: 0 auto;
            padding: 48px 24px;
        }
        .section-title {
            text-align: center;
            margin-bottom: 40px;
        }
        .section-title h2 {
            font-size: 36px;
            color: var(--primary);
            margin-bottom: 8px;
        }
        .section-title p {
            color: var(--text-light);
        }
        .category-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 24px;
        }
        .category-card {
            background: var(--white);
            padding: 24px;
            border-radius: 12px;
            text-align: center;
            transition: all 0.3s;
            cursor: pointer;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
        }
        .category-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        }
        .category-card i {
            font-size: 36px;
            color: var(--accent);
            margin-bottom: 12px;
        }
        .category-card h4 {
            color: var(--primary);
        }
        /* Products */
        .products {
            background: var(--white);
            padding: 48px 24px;
        }
        .products-inner {
            max-width: 1200px;
            margin: 0 auto;
        }
        .product-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 24px;
        }
        .product-card {
            background: var(--bg);
            border-radius: 12px;
            overflow: hidden;
            transition: all 0.3s;
        }
        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.15);
        }
        .product-image {
            height: 200px;
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 64px;
            color: var(--text-light);
        }
        .product-image img {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: 12px 12px 0 0;
        }
        .product-info {
            padding: 20px;
        }
        .product-code {
            font-size: 12px;
            color: var(--text-light);
            margin-bottom: 4px;
        }
        .product-name {
            font-size: 18px;
            color: var(--primary);
            margin-bottom: 8px;
            font-weight: 600;
        }
        .product-category {
            font-size: 12px;
            color: var(--accent);
            margin-bottom: 8px;
        }
        .product-price {
            font-size: 24px;
            color: var(--secondary);
            font-weight: 700;
            margin-bottom: 16px;
        }
        .product-stock {
            font-size: 14px;
            color: var(--success);
            margin-bottom: 12px;
        }
        .product-stock.low {
            color: var(--warning);
        }
        .product-stock.out {
            color: var(--secondary);
        }
        .product-actions {
            display: flex;
            gap: 8px;
        }
        .product-actions .btn {
            flex: 1;
            text-align: center;
        }
        /* Footer */
        .footer {
            background: var(--primary);
            color: var(--white);
            padding: 48px 24px 24px;
        }
        .footer-inner {
            max-width: 1200px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 40px;
        }
        .footer h4 {
            margin-bottom: 20px;
            font-size: 20px;
        }
        .footer p, .footer a {
            color: rgba(255,255,255,0.8);
            text-decoration: none;
            display: block;
            margin-bottom: 8px;
            transition: color 0.3s;
        }
        .footer a:hover {
            color: var(--secondary);
        }
        .footer-bottom {
            max-width: 1200px;
            margin: 40px auto 0;
            padding-top: 24px;
            border-top: 1px solid rgba(255,255,255,0.1);
            text-align: center;
            color: rgba(255,255,255,0.6);
        }
        /* Notifications */
        .notification {
            position: fixed;
            top: 80px;
            right: 24px;
            padding: 16px 24px;
            border-radius: 8px;
            color: white;
            font-weight: 500;
            z-index: 1001;
            animation: slideIn 0.3s ease;
        }
        .notification.success {
            background: var(--success);
        }
        .notification.error {
            background: var(--secondary);
        }
        @keyframes slideIn {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        /* Responsive */
        @media (max-width: 768px) {
            .header-inner {
                flex-wrap: wrap;
            }
            .nav {
                display: none;
            }
            .hero h1 {
                font-size: 32px;
            }
            .hero p {
                font-size: 16px;
            }
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <?php if ($page == 'home'): ?>
    <!-- Hero Section -->
    <section class="hero">
        <h1>Welcome to Arts Stationery Shop</h1>
        <p>Your one-stop destination for premium gift items, greeting cards, handbags, wallets, dolls, files & beauty products</p>
        <a href="#products" class="btn btn-primary" style="font-size: 18px; padding: 14px 36px;">Shop Now</a>
    </section>
    
    <!-- Categories -->
    <section class="categories">
        <div class="section-title">
            <h2>Shop by Category</h2>
            <p>Explore our wide range of products</p>
        </div>
        <div class="category-grid">
            <div class="category-card" onclick="location.href='products.php?category=Greeting Cards'">
                <i class="fas fa-envelope"></i>
                <h4>Greeting Cards</h4>
            </div>
            <div class="category-card" onclick="location.href='products.php?category=Handbags'">
                <i class="fas fa-shopping-bag"></i>
                <h4>Handbags</h4>
            </div>
            <div class="category-card" onclick="location.href='products.php?category=Wallets'">
                <i class="fas fa-wallet"></i>
                <h4>Wallets</h4>
            </div>
            <div class="category-card" onclick="location.href='products.php?category=Dolls'">
                <i class="fas fa-doll"></i>
                <h4>Dolls</h4>
            </div>
            <div class="category-card" onclick="location.href='products.php?category=Files'">
                <i class="fas fa-folder"></i>
                <h4>Files</h4>
            </div>
            <div class="category-card" onclick="location.href='products.php?category=Beauty Products'">
                <i class="fas fa-spa"></i>
                <h4>Beauty</h4>
            </div>
            <div class="category-card" onclick="location.href='products.php?category=Gift Items'">
                <i class="fas fa-gift"></i>
                <h4>Gift Items</h4>
            </div>
        </div>
    </section>
    
    <!-- Products -->
    <section class="products" id="products">
        <div class="products-inner">
            <div class="section-title">
                <h2>Featured Products</h2>
                <p>Handpicked items just for you</p>
            </div>
<?php if (count($products) > 0): ?>
            <div class="product-grid">
                <?php foreach ($products as $product): ?>
                <div class="product-card">
                    <div class="product-image">
                        <?php 
                        $icons = [
                            'Greeting Cards' => 'fa-envelope',
                            'Handbags' => 'fa-shopping-bag',
                            'Wallets' => 'fa-wallet',
                            'Dolls' => 'fa-doll',
                            'Files' => 'fa-folder',
                            'Beauty Products' => 'fa-spa',
                            'Gift Items' => 'fa-gift'
                        ];
                        $icon = $icons[$product['category']] ?? 'fa-box';
                        if ($product['image_url']): 
                        ?>
                            <img src="img/<?php echo htmlspecialchars($product['image_url']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" onerror="this.nextElementSibling.style.display='flex'; this.style.display='none';">
                            <i class="fas <?php echo $icon; ?>" style="display: none; width: 100%; height: 100%; align-items: center; justify-content: center;"></i>
                        <?php else: ?>
                            <i class="fas <?php echo $icon; ?>"></i>
                        <?php endif; ?>
                    </div>
                    <div class="product-info">
                        <div class="product-code">#<?php echo $product['product_code']; ?></div>
                        <h4 class="product-name"><?php echo htmlspecialchars($product['name']); ?></h4>
                        <div class="product-category"><?php echo htmlspecialchars($product['category']); ?></div>
<div class="product-price">PKR <?php echo number_format($product['price'], 2); ?></div>
                        <div class="product-stock <?php echo $product['stock_quantity'] < 10 ? 'low' : ''; ?> <?php echo $product['stock_quantity'] == 0 ? 'out' : ''; ?>">
                            <?php echo $product['stock_quantity'] > 0 ? $product['stock_quantity'] . ' in stock' : 'Out of stock'; ?>
                        </div>
                        <div class="product-actions">
                            <button class="btn btn-outline" onclick="viewProduct(<?php echo $product['product_id']; ?>)">View</button>
                            <button class="btn btn-primary" onclick="selectProduct(<?php echo $product['product_id']; ?>)" <?php echo $product['stock_quantity'] == 0 ? 'disabled' : ''; ?>>Select</button>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <div style="text-align: center; margin-top: 40px;">
                <a href="products.php" class="btn btn-accent" style="padding: 14px 36px; font-size: 16px;">View All Products</a>
            </div>
            <?php else: ?>
            <div class="empty-state" style="text-align: center; padding: 64px 24px;">
                <i class="fas fa-box-open" style="font-size: 64px; color: var(--text-light); margin-bottom: 16px;"></i>
                <h3 style="margin-bottom: 8px;">No Products Available</h3>
                <p style="color: var(--text-light); margin-bottom: 24px;">We don't have any products available at the moment. Please check back later!</p>
                <a href="products.php" class="btn btn-accent" style="padding: 14px 36px; font-size: 16px;">Browse All Products</a>
            </div>
            <?php endif; ?>
        </div>
    </section>
    <?php endif; ?>
    
    <?php include 'includes/footer.php'; ?>
    
    <script>
        function selectProduct(productId) {
            // Selecting goes straight to checkout (does not add to cart)
            window.location.href = 'checkout.php?selected_product_id=' + productId;
        }
        
        function viewProduct(productId) {
            window.location.href = 'product.php?id=' + productId;
        }
        
        function updateCartCount() {
            fetch('ajax.php?action=getCartCount')
                .then(response => response.json())
                .then(data => {
                    document.querySelector('.cart-badge').textContent = data.count;
                });
        }
        
        function showNotification(message, type) {
            const notification = document.createElement('div');
            notification.className = 'notification ' + type;
            notification.textContent = message;
            document.body.appendChild(notification);
            setTimeout(() => notification.remove(), 3000);
        }
        
        // Initialize cart count on page load
        document.addEventListener('DOMContentLoaded', updateCartCount);
    </script>
</body>
</html>
<?php $conn->close(); ?>
