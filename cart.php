<?php
require_once 'config.php';
$conn = getDBConnection();

$session_id = session_id();

// Get cart items
$stmt = $conn->prepare("SELECT c.cart_id, c.product_id, c.quantity, p.name, p.price, p.product_code, p.stock_quantity
    FROM cart c JOIN products p ON c.product_id = p.product_id WHERE c.session_id = ?");
$stmt->bind_param("s", $session_id);
$stmt->execute();
$result = $stmt->get_result();

$cart_items = [];
$total = 0;
while ($row = $result->fetch_assoc()) {
    $row['subtotal'] = $row['price'] * $row['quantity'];
    $cart_items[] = $row;
    $total += $row['subtotal'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shopping Cart - Arts Stationery Shop</title>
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
        
        .header-actions { display: flex; gap: 16px; align-items: center; }
        .cart-icon {
            position: relative;
            color: var(--white);
            font-size: 20px;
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
        
        .page-title {
            max-width: 1200px;
            margin: 32px auto 16px;
            padding: 0 24px;
        }
        .page-title h1 { font-size: 32px; }
        
        .cart-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 24px 48px;
            display: grid;
            grid-template-columns: 1fr 350px;
            gap: 32px;
        }
        
        .cart-items {
            background: var(--white);
            border-radius: 12px;
            overflow: hidden;
        }
        .cart-header {
            background: var(--primary);
            color: var(--white);
            padding: 16px 24px;
            display: grid;
            grid-template-columns: 2fr 1fr 1fr 1fr 50px;
            gap: 16px;
            font-weight: 600;
        }
        .cart-item {
            padding: 24px;
            display: grid;
            grid-template-columns: 2fr 1fr 1fr 1fr 50px;
            gap: 16px;
            align-items: center;
            border-bottom: 1px solid var(--bg);
        }
        .cart-item:last-child { border-bottom: none; }
        
        .item-info h4 { margin-bottom: 4px; }
        .item-info .item-code { font-size: 12px; color: var(--text-light); }
        
        .item-price { font-weight: 600; }
        
        .quantity-controls {
            display: flex;
            align-items: center;
            border: 2px solid var(--bg);
            border-radius: 6px;
            width: fit-content;
        }
        .quantity-controls button {
            background: none;
            border: none;
            padding: 8px 12px;
            cursor: pointer;
        }
        .quantity-controls input {
            width: 40px;
            text-align: center;
            border: none;
        }
        .quantity-controls input:focus { outline: none; }
        
        .item-subtotal { font-weight: 700; color: var(--secondary); }
        
        .remove-btn {
            background: none;
            border: none;
            color: var(--secondary);
            cursor: pointer;
            font-size: 18px;
        }
        
        .cart-summary {
            background: var(--white);
            border-radius: 12px;
            padding: 24px;
            height: fit-content;
        }
        .cart-summary h3 { margin-bottom: 24px; }
        
        .summary-row {
            display: flex;
            justify-content: space-between;
            padding: 12px 0;
            border-bottom: 1px solid var(--bg);
        }
        .summary-row.total {
            border-bottom: none;
            border-top: 2px solid var(--primary);
            margin-top: 12px;
            padding-top: 16px;
            font-size: 20px;
            font-weight: 700;
        }
        .summary-row.total .value { color: var(--secondary); }
        
        .checkout-btn {
            width: 100%;
            padding: 16px;
            background: var(--secondary);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            margin-top: 24px;
            transition: background 0.3s;
        }
        .checkout-btn:hover { background: #C0392B; }
        .checkout-btn:disabled { background: #ccc; cursor: not-allowed; }
        
        .continue-shopping {
            display: block;
            text-align: center;
            margin-top: 16px;
            color: var(--accent);
            text-decoration: none;
        }
        
        .empty-cart {
            text-align: center;
            padding: 64px 24px;
        }
        .empty-cart i {
            font-size: 64px;
            color: var(--text-light);
            margin-bottom: 16px;
        }
        .empty-cart h3 {
            margin-bottom: 8px;
        }
        .empty-cart p {
            color: var(--text-light);
            margin-bottom: 24px;
        }
        
        @media (max-width: 768px) {
            .cart-container { grid-template-columns: 1fr; }
            .cart-header { display: none; }
            .cart-item {
                grid-template-columns: 1fr;
                gap: 12px;
            }
        }
    </style>
</head>
<body>
    <header class="header">
        <div class="header-inner">
            <a href="index.php" class="logo">Arts <span>Shop</span></a>
            <div class="header-actions">
                <div class="cart-icon">
                    <i class="fas fa-shopping-cart"></i>
                </div>
            </div>
        </div>
    </header>
    
    <div class="page-title">
        <h1>Shopping Cart</h1>
    </div>
    
    <?php if (count($cart_items) > 0): ?>
    <div class="cart-container">
        <div class="cart-items">
            <div class="cart-header">
                <div>Product</div>
                <div>Price</div>
                <div>Quantity</div>
                <div>Subtotal</div>
                <div></div>
            </div>
            <?php foreach ($cart_items as $item): ?>
            <div class="cart-item">
                <div class="item-info">
                    <h4><?php echo htmlspecialchars($item['name']); ?></h4>
                    <div class="item-code">#<?php echo $item['product_code']; ?></div>
                </div>
<div class="item-price">PKR <?php echo number_format($item['price'], 2); ?></div>
                <div class="quantity-controls">
                    <button onclick="updateQuantity(<?php echo $item['cart_id']; ?>, <?php echo $item['quantity'] - 1; ?>)">−</button>
                    <input type="number" value="<?php echo $item['quantity']; ?>" readonly>
                    <button onclick="updateQuantity(<?php echo $item['cart_id']; ?>, <?php echo $item['quantity'] + 1; ?>)">+</button>
                </div>
                <div class="item-subtotal">PKR <?php echo number_format($item['subtotal'], 2); ?></div>
                <button class="remove-btn" onclick="removeItem(<?php echo $item['cart_id']; ?>)">
                    <i class="fas fa-trash"></i>
                </button>
            </div>
            <?php endforeach; ?>
        </div>
        
        <div class="cart-summary">
            <h3>Order Summary</h3>
            <div class="summary-row">
                <span>Subtotal</span>
                <span>₹<?php echo number_format($total, 2); ?></span>
            </div>
            <div class="summary-row">
                <span>Shipping</span>
                <span>Free</span>
            </div>
            <div class="summary-row total">
                <span>Total</span>
                <span class="value">₹<?php echo number_format($total, 2); ?></span>
            </div>
            <a href="checkout.php"><button class="checkout-btn">Proceed to Checkout</button></a>
            <a href="products.php" class="continue-shopping">Continue Shopping</a>
        </div>
    </div>
    <?php else: ?>
    <div class="cart-container">
        <div class="empty-cart">
            <i class="fas fa-shopping-cart"></i>
            <h3>Your cart is empty</h3>
            <p>Looks like you haven't added any items to your cart yet.</p>
            <a href="products.php" class="btn btn-primary" style="display:inline-block;padding:12px 24px;text-decoration:none;color:white;background:var(--secondary);border-radius:6px;">Start Shopping</a>
        </div>
    </div>
    <?php endif; ?>
    
    <script>
        function updateQuantity(cartId, quantity) {
            if (quantity < 0) return;
            fetch('ajax.php?action=updateCartQuantity&cart_id=' + cartId + '&quantity=' + quantity)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        alert(data.message);
                    }
                });
        }
        
        function removeItem(cartId) {
            if (confirm('Remove this item from cart?')) {
                fetch('ajax.php?action=removeFromCart&cart_id=' + cartId)
                    .then(response => response.json())
                    .then(data => {
                        location.reload();
                    });
            }
        }
    </script>
</body>
</html>
<?php $conn->close(); ?>
