<?php
require_once 'config.php';

$conn = getDBConnection();
$category = isset($_GET['category']) ? sanitize($_GET['category']) : '';
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';

// Get categories
$categories = getCategories();

// Get products
$where = "WHERE is_active = 1";
$params = [];
if ($category) {
    $where .= " AND category = ?";
    $params[] = $category;
}
if ($search) {
    $where .= " AND (name LIKE ? OR product_code LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$sql = "SELECT * FROM products $where ORDER BY created_at DESC";
$stmt = $conn->prepare($sql);
if ($params) {
    $types = str_repeat('s', count($params));
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

$products = [];
while ($row = $result->fetch_assoc()) {
    $products[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Products - Arts Stationery Shop</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=Raleway:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        :root {
            --primary: #2C3E50;
            --secondary: #E74C3C;
            --accent: #3498DB;
            --success: #27AE60;
            --warning: #F39C12;
            --bg: #ECF0F1;
            --white: #FFFFFF;
        }
        body {
            font-family: 'Raleway', sans-serif;
            background: var(--bg);
            color: var(--primary);
            line-height: 1.6;
        }
        h1, h2, h3, h4 { font-family: 'Playfair Display', serif; }
        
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
        .logo span { color: var(--secondary); }
        
        .nav { display: flex; gap: 32px; }
        .nav a {
            color: var(--white);
            text-decoration: none;
            font-weight: 500;
            transition: color 0.3s;
        }
        .nav a:hover { color: var(--secondary); }
        
        .header-actions { display: flex; gap: 16px; align-items: center; }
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
        .btn-outline:hover { background: var(--white); color: var(--primary); }
        .btn-primary {
            background: var(--secondary);
            color: var(--white);
        }
        .btn-primary:hover { background: #C0392B; }
        
        /* Main Layout */
        .main {
            max-width: 1200px;
            margin: 0 auto;
            padding: 32px 24px;
            display: grid;
            grid-template-columns: 250px 1fr;
            gap: 32px;
        }
        
        /* Sidebar */
        .sidebar {
            background: var(--white);
            padding: 24px;
            border-radius: 12px;
            height: fit-content;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
        }
        .sidebar h3 {
            margin-bottom: 16px;
            padding-bottom: 12px;
            border-bottom: 2px solid var(--bg);
        }
        .search-box {
            margin-bottom: 24px;
        }
        .search-box input {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid var(--bg);
            border-radius: 6px;
            font-size: 14px;
            font-family: inherit;
            transition: border-color 0.3s;
        }
        .search-box input:focus {
            outline: none;
            border-color: var(--accent);
        }
        .category-list {
            list-style: none;
        }
        .category-list li {
            margin-bottom: 8px;
        }
        .category-list a {
            display: block;
            padding: 10px 16px;
            color: var(--primary);
            text-decoration: none;
            border-radius: 6px;
            transition: all 0.3s;
        }
        .category-list a:hover, .category-list a.active {
            background: var(--accent);
            color: var(--white);
        }
        
        /* Products */
        .products-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
        }
        .products-header h2 {
            font-size: 28px;
        }
        .product-count {
            color: var(--text-light);
        }
        
        .product-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
            gap: 24px;
        }
        .product-card {
            background: var(--white);
            border-radius: 12px;
            overflow: hidden;
            transition: all 0.3s;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
        }
        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.15);
        }
        .product-image {
            height: 180px;
            background: linear-gradient(135deg, #ddd, #eee);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 56px;
            color: var(--text-light);
        }
        .product-info {
            padding: 16px;
        }
        .product-code {
            font-size: 12px;
            color: var(--text-light);
            margin-bottom: 4px;
        }
        .product-name {
            font-size: 16px;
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
            font-size: 20px;
            color: var(--secondary);
            font-weight: 700;
            margin-bottom: 8px;
        }
        .product-stock {
            font-size: 14px;
            color: var(--success);
            margin-bottom: 12px;
        }
        .product-stock.low { color: var(--warning); }
        .product-stock.out { color: var(--secondary); }
        
        .product-actions {
            display: flex;
            gap: 8px;
        }
        .product-actions .btn {
            flex: 1;
            text-align: center;
            font-size: 13px;
            padding: 8px 12px;
        }
        
.no-products {
            text-align: center;
            padding: 64px 24px;
            color: var(--text-light);
            background: var(--white);
            border-radius: 12px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
        }
        .no-products i {
            font-size: 64px;
            margin-bottom: 16px;
            color: var(--accent);
        }
        .no-products h3 {
            font-size: 24px;
            color: var(--primary);
            margin-bottom: 8px;
        }
        .no-products p {
            font-size: 16px;
            margin-bottom: 24px;
        }
        .no-products .btn-outline {
            background: transparent;
            border: 2px solid var(--primary);
            color: var(--primary);
        }
        .no-products .btn-outline:hover {
            background: var(--primary);
            color: var(--white);
        }
        
        /* Footer */
        .footer {
            background: var(--primary);
            color: var(--white);
            padding: 48px 24px 24px;
            margin-top: 48px;
        }
        .footer-inner {
            max-width: 1200px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 40px;
        }
        .footer h4 { margin-bottom: 20px; font-size: 20px; }
        .footer p, .footer a {
            color: rgba(255,255,255,0.8);
            text-decoration: none;
            display: block;
            margin-bottom: 8px;
        }
        .footer-bottom {
            max-width: 1200px;
            margin: 40px auto 0;
            padding-top: 24px;
            border-top: 1px solid rgba(255,255,255,0.1);
            text-align: center;
            color: rgba(255,255,255,0.6);
        }
        
        @media (max-width: 768px) {
            .main { grid-template-columns: 1fr; }
            .sidebar { display: none; }
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <main class="main">
        <aside class="sidebar">
            <div class="search-box">
                <form method="GET">
                    <input type="text" name="search" placeholder="Search products..." value="<?php echo htmlspecialchars($search); ?>">
                    <?php if ($category): ?>
                    <input type="hidden" name="category" value="<?php echo htmlspecialchars($category); ?>">
                    <?php endif; ?>
                </form>
            </div>
            
            <h3>Categories</h3>
            <ul class="category-list">
                <li><a href="products.php" class="<?php echo !$category ? 'active' : ''; ?>">All Products</a></li>
                <?php foreach ($categories as $cat): ?>
                <li><a href="products.php?category=<?php echo urlencode($cat); ?>" class="<?php echo $category == $cat ? 'active' : ''; ?>"><?php echo htmlspecialchars($cat); ?></a></li>
                <?php endforeach; ?>
            </ul>
        </aside>
        
        <section class="products-section">
            <div class="products-header">
                <h2><?php echo $category ? htmlspecialchars($category) : 'All Products'; ?></h2>
                <span class="product-count"><?php echo count($products); ?> products found</span>
            </div>
            
            <?php if (count($products) > 0): ?>
            <div class="product-grid">
                <?php foreach ($products as $product): ?>
                <div class="product-card">
                    <div class="product-image">
                        <?php if ($product['image_url']): ?>
                            <img src="img/<?php echo htmlspecialchars($product['image_url']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" style="width:100%; height:100%; object-fit:cover;">
                        <?php else: ?>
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
                            ?>
                            <i class="fas <?php echo $icon; ?>" style="font-size: 56px; color: var(--text-light);"></i>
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
<?php else: ?>
            <div class="no-products">
                <i class="fas fa-search"></i>
                <h3>No products found</h3>
                <p>Try adjusting your search or category filter</p>
                <div style="margin-top: 24px; display: flex; gap: 16px; justify-content: center;">
                    <a href="products.php" class="btn btn-outline" style="border-color: var(--primary); color: var(--primary);">Clear Filters</a>
                    <a href="index.php" class="btn btn-primary">Go to Home</a>
                </div>
            </div>
            <?php endif; ?>
        </section>
    </main>
    
    <?php include 'includes/footer.php'; ?>
    
    <script>

        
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
        
        document.addEventListener('DOMContentLoaded', updateCartCount);
        
        // Auto-submit search on enter
        document.querySelector('.search-box input').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                this.form.submit();
            }
        });
    </script>
</body>
</html>
<?php $conn->close(); ?>
