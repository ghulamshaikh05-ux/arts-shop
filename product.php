<?php
require_once 'config.php';

$conn = getDBConnection();
$product_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

$stmt = $conn->prepare("SELECT * FROM products WHERE product_id = ? AND is_active = 1");
$stmt->bind_param("i", $product_id);
$stmt->execute();
$result = $stmt->get_result();

$product_not_found = ($result->num_rows == 0);
if (!$product_not_found) {
    $product = $result->fetch_assoc();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo $product_not_found ? 'Product Not Found' : htmlspecialchars($product['name']); ?> - Arts Stationery Shop</title>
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
            --text-light: #7F8C8D;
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
        }
        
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
            padding: 12px 24px;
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
        .btn-primary {
            background: var(--secondary);
            color: var(--white);
        }
        .btn-primary:hover { background: #C0392B; }
        
        /* Breadcrumb */
        .breadcrumb {
            max-width: 1200px;
            margin: 0 auto;
            padding: 16px 24px;
        }
        .breadcrumb a {
            color: var(--accent);
            text-decoration: none;
        }
        .breadcrumb span {
            color: var(--text-light);
            margin: 0 8px;
        }
        
        /* Product Detail */
        .product-detail {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 24px 48px;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 48px;
        }
        
        .product-image {
            background: var(--white);
            border-radius: 12px;
            height: 500px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 150px;
            color: var(--text-light);
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
        }
        
        .product-info {
            background: var(--white);
            padding: 32px;
            border-radius: 12px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
        }
        .product-code {
            font-size: 14px;
            color: var(--text-light);
            margin-bottom: 8px;
        }
        .product-name {
            font-size: 32px;
            color: var(--primary);
            margin-bottom: 8px;
        }
        .product-category {
            display: inline-block;
            background: var(--accent);
            color: var(--white);
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 13px;
            margin-bottom: 16px;
        }
        .product-price {
            font-size: 36px;
            color: var(--secondary);
            font-weight: 700;
            margin-bottom: 16px;
        }
        .product-stock {
            font-size: 16px;
            color: var(--success);
            margin-bottom: 16px;
        }
        .product-stock.low { color: var(--warning); }
        .product-stock.out { color: var(--secondary); }
        
        .product-description {
            color: var(--text-light);
            margin-bottom: 24px;
            line-height: 1.8;
        }
        
        .quantity-selector {
            display: flex;
            align-items: center;
            gap: 16px;
            margin-bottom: 24px;
        }
        .quantity-selector label {
            font-weight: 600;
        }
        .quantity-controls {
            display: flex;
            align-items: center;
            border: 2px solid var(--bg);
            border-radius: 6px;
        }
        .quantity-controls button {
            background: none;
            border: none;
            padding: 12px 16px;
            font-size: 18px;
            cursor: pointer;
        }
        .quantity-controls input {
            width: 60px;
            text-align: center;
            border: none;
            font-size: 18px;
            font-weight: 600;
        }
        .quantity-controls input:focus {
            outline: none;
        }
        
        .product-actions {
            display: flex;
            gap: 16px;
        }
        .product-actions .btn {
            flex: 1;
            text-align: center;
            font-size: 16px;
            padding: 14px 24px;
        }
        
        .product-meta {
            margin-top: 32px;
            padding-top: 24px;
            border-top: 2px solid var(--bg);
        }
        .product-meta p {
            margin-bottom: 8px;
            color: var(--text-light);
        }
        .product-meta strong {
            color: var(--primary);
        }
        
        @media (max-width: 768px) {
            .product-detail {
                grid-template-columns: 1fr;
            }
            .product-image {
                height: 300px;
                font-size: 80px;
            }
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <?php if ($product_not_found): ?>
    <!-- Product Not Found Error Page -->
    <main style="max-width: 600px; margin: 80px auto; padding: 48px 24px; text-align: center;">
        <i class="fas fa-exclamation-triangle" style="font-size: 80px; color: var(--secondary); margin-bottom: 24px;"></i>
        <h1 style="margin-bottom: 16px;">Product Not Found</h1>
        <p style="color: var(--text-light); margin-bottom: 32px; font-size: 18px;">Sorry, the product you're looking for doesn't exist or has been removed.</p>
        <div style="display: flex; gap: 16px; justify-content: center;">
            <a href="products.php" class="btn btn-outline" style="border-color: var(--primary); color: var(--primary);">Browse Products</a>
            <a href="index.php" class="btn btn-primary">Go to Home</a>
        </div>
    </main>
    <?php else: ?>
    
    <div class="breadcrumb">
        <a href="index.php">Home</a>
        <span>/</span>
        <a href="products.php">Products</a>
        <span>/</span>
        <a href="products.php?category=<?php echo urlencode($product['category']); ?>"><?php echo htmlspecialchars($product['category']); ?></a>
        <span>/</span>
        <?php echo htmlspecialchars($product['name']); ?>
    </div>
    
    <div class="product-detail">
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
                <i class="fas <?php echo $icon; ?>" style="font-size: 150px; color: var(--text-light);"></i>
            <?php endif; ?>
        </div>
        
        <div class="product-info">
            <div class="product-code">Product Code: #<?php echo $product['product_code']; ?></div>
            <h1 class="product-name"><?php echo htmlspecialchars($product['name']); ?></h1>
            <div class="product-category"><?php echo htmlspecialchars($product['category']); ?></div>
<div class="product-price">PKR <?php echo number_format($product['price'], 2); ?></div>
            <div class="product-stock <?php echo $product['stock_quantity'] < 10 ? 'low' : ''; ?> <?php echo $product['stock_quantity'] == 0 ? 'out' : ''; ?>">
                <?php echo $product['stock_quantity'] > 0 ? $product['stock_quantity'] . ' items in stock' : 'Out of stock'; ?>
            </div>
            
            <p class="product-description"><?php echo nl2br(htmlspecialchars($product['description'])); ?></p>
            
            <?php if ($product['stock_quantity'] > 0): ?>
            <div class="quantity-selector">
                <label>Quantity:</label>
                <div class="quantity-controls">
                    <button onclick="decreaseQty()">−</button>
                    <input type="number" id="quantity" value="1" min="1" max="<?php echo $product['stock_quantity']; ?>">
                    <button onclick="increaseQty()">+</button>
                </div>
            </div>
            
            <div class="product-actions">
                <button class="btn btn-outline" onclick="selectProduct(<?php echo $product['product_id']; ?>)">
                    <i class="fas fa-check"></i> Select
                </button>
            </div>
            <?php else: ?>
            <div class="product-actions">
                <button class="btn btn-primary" disabled style="opacity: 0.5; cursor: not-allowed;">
                    Out of Stock
                </button>
            </div>
            <?php endif; ?>
            
            <div class="product-meta">
                <p><strong>SKU:</strong> <?php echo $product['product_code']; ?></p>
                <p><strong>Category:</strong> <?php echo htmlspecialchars($product['category']); ?></p>
                <p><strong>Shipping:</strong> Standard delivery in 5-7 days | Express delivery in 1-2 days</p>
                <p><strong>7-Day Return:</strong> Easy return or replacement within 7 days</p>
            </div>
        </div>
    </div>
    
<script>
        function increaseQty() {
            const input = document.getElementById('quantity');
            const max = parseInt(input.max);
            if (parseInt(input.value) < max) {
                input.value = parseInt(input.value) + 1;
            }
        }
        
        function decreaseQty() {
            const input = document.getElementById('quantity');
            if (parseInt(input.value) > 1) {
                input.value = parseInt(input.value) - 1;
            }
        }
        
        function selectProduct(productId) {
            // Select goes directly to checkout (adds 1 to cart on checkout)
            window.location.href = 'checkout.php?selected_product_id=' + productId;
        }

        
        function updateCartCount() {
            fetch('ajax.php?action=getCartCount')
                .then(response => response.json())
                .then(data => {
                    document.querySelector('.cart-badge').textContent = data.count;
                });
        }
        
        document.addEventListener('DOMContentLoaded', updateCartCount);
    </script>
    <?php endif; ?>
</body>
</html>
<?php $conn->close(); ?>
