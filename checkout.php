<?php
require_once 'config.php';
redirectIfNotLoggedIn();

// Ensure session is active for consistent cart/session_id usage
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
$session_id = session_id();

// If user selected a product (no add-to-cart), add it to cart before showing checkout.
// This enables “select to checkout” flow.
if (isset($_GET['selected_product_id'])) {
    $_GET['quantity'] = 1;
    $selected_product_id = intval($_GET['selected_product_id']);

    if ($selected_product_id > 0) {
        // Ensure session id exists
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        $session_id = session_id();

        $conn_tmp = getDBConnection();

        // Check stock
        $stmt = $conn_tmp->prepare("SELECT product_id, stock_quantity FROM products WHERE product_id = ? AND is_active = 1");
        $stmt->bind_param("i", $selected_product_id);
        $stmt->execute();
        $res = $stmt->get_result();

        if ($res->num_rows > 0) {
            $p = $res->fetch_assoc();
            if (intval($p['stock_quantity']) >= 1) {
                // Insert or update cart item
                $stmt = $conn_tmp->prepare("SELECT cart_id, quantity FROM cart WHERE session_id = ? AND product_id = ?");
                $stmt->bind_param("si", $session_id, $selected_product_id);
                $stmt->execute();
                $r2 = $stmt->get_result();

                if ($r2->num_rows > 0) {
                    $row = $r2->fetch_assoc();
                    $new_qty = intval($row['quantity']) + 1;
                    if ($new_qty <= intval($p['stock_quantity'])) {
                        $stmt = $conn_tmp->prepare("UPDATE cart SET quantity = ? WHERE cart_id = ?");
                        $stmt->bind_param("ii", $new_qty, $row['cart_id']);
                        $stmt->execute();
                    }
                } else {
                    $stmt = $conn_tmp->prepare("INSERT INTO cart (session_id, product_id, quantity) VALUES (?, ?, 1)");
                    $stmt->bind_param("si", $session_id, $selected_product_id);
                    $stmt->execute();
                }
            }
        }
        $conn_tmp->close();
    }

    // Redirect to clean URL (avoid re-adding on refresh)
    header('Location: checkout.php');
    exit;
}

$conn = getDBConnection();
$user_id = $_SESSION['user_id'];


// Get user info
$stmt = $conn->prepare("SELECT * FROM users WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

// Get cart items
$session_id = session_id();
$stmt = $conn->prepare("SELECT c.cart_id, c.product_id, c.quantity, p.name, p.price, p.product_code, p.stock_quantity
    FROM cart c JOIN products p ON c.product_id = p.product_id WHERE c.session_id = ?");
$stmt->bind_param("s", $session_id);
$stmt->execute();
$result = $stmt->get_result();

$cart_items = [];
$subtotal = 0;
while ($row = $result->fetch_assoc()) {
    // Recompute subtotal safely (prices from DB are numeric)
    $row['subtotal'] = (float)$row['price'] * (int)$row['quantity'];
    $cart_items[] = $row;
    $subtotal += $row['subtotal'];
}

if (count($cart_items) == 0) {
    header('Location: cart.php');
    exit;
}

// Normalize default totals UI based on delivery type (server will still compute real totals on submit)
$default_delivery_type = 'standard';
$default_delivery_charge = 0;
$total_preview = $subtotal + $default_delivery_charge;

// Handle form submission
$message = '';
if (isset($_POST['place_order'])) {
    $delivery_type = sanitize($_POST['delivery_type']);
    $delivery_address = sanitize($_POST['delivery_address']);
    $payment_method = sanitize($_POST['payment_method']);

    // Calculate totals
    $delivery_charge = ($delivery_type === 'express') ? 150 : 0;
    $total = $subtotal + $delivery_charge;

    // Ensure delivery method and totals are not inconsistent
    if ($delivery_type !== 'standard' && $delivery_type !== 'express') {
        $delivery_type = 'standard';
        $delivery_charge = 0;
        $total = $subtotal;
    }

    // Generate order number (matches generateOrderNumber() output: Ymd + 8 digits)
    $order_number = generateOrderNumber();

    // Insert order
    $stmt = $conn->prepare("INSERT INTO orders (order_number, user_id, delivery_type, delivery_address, payment_method, total_amount, payment_status, order_status) 
        VALUES (?, ?, ?, ?, ?, ?, 'pending', 'pending')");
    // types: string, int, string, string, string, double
    $stmt->bind_param("sisssd", $order_number, $user_id, $delivery_type, $delivery_address, $payment_method, $total);

    $stmt->execute();
    $order_id = $conn->insert_id;
    
    // Insert order items and update stock
    foreach ($cart_items as $item) {
        $stmt = $conn->prepare("INSERT INTO order_items (order_id, product_id, quantity, unit_price, subtotal) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("iiidd", $order_id, $item['product_id'], $item['quantity'], $item['price'], $item['subtotal']);
        $stmt->execute();
        
        // Decrease stock
        $stmt = $conn->prepare("UPDATE products SET stock_quantity = stock_quantity - ? WHERE product_id = ?");
        $stmt->bind_param("ii", $item['quantity'], $item['product_id']);
        $stmt->execute();
    }
    
    // Clear cart
    $stmt = $conn->prepare("DELETE FROM cart WHERE session_id = ?");
    $stmt->bind_param("s", $session_id);
    $stmt->execute();
    
    // Simulate payment processing for card/cheque
    if ($payment_method == 'credit_card' || $payment_method == 'cheque') {
        $stmt = $conn->prepare("UPDATE orders SET payment_status = 'paid' WHERE order_id = ?");
        $stmt->bind_param("i", $order_id);
        $stmt->execute();
    }
    
    // Insert delivery record
    $stmt = $conn->prepare("INSERT INTO delivery (order_id, delivery_status) VALUES (?, 'pending')");
    $stmt->bind_param("i", $order_id);
    $stmt->execute();
    
    header("Location: order_confirmation.php?order_id=$order_id");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - Arts Stationery Shop</title>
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
        }
        .header-inner {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 24px;
        }
        .logo {
            color: var(--white);
            font-size: 28px;
            font-weight: 700;
            font-family: 'Playfair Display', serif;
            text-decoration: none;
        }
        .logo span { color: var(--secondary); }
        
        .page-title {
            max-width: 1200px;
            margin: 32px auto 16px;
            padding: 0 24px;
        }
        
        .checkout-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 24px 48px;
            display: grid;
            grid-template-columns: 1fr 350px;
            gap: 32px;
        }
        
        .checkout-form {
            background: var(--white);
            border-radius: 12px;
            padding: 32px;
        }
        .form-section {
            margin-bottom: 32px;
        }
        .form-section h3 {
            margin-bottom: 20px;
            padding-bottom: 12px;
            border-bottom: 2px solid var(--bg);
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
        }
        .form-group input, .form-group textarea, .form-group select {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid var(--bg);
            border-radius: 6px;
            font-size: 14px;
            font-family: inherit;
        }
        .form-group input:focus, .form-group textarea:focus, .form-group select:focus {
            outline: none;
            border-color: var(--accent);
        }
        
        .radio-group {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        .radio-option {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 16px;
            border: 2px solid var(--bg);
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s;
        }
        .radio-option:hover {
            border-color: var(--accent);
        }
        .radio-option.selected {
            border-color: var(--accent);
            background: rgba(52, 152, 219, 0.1);
        }
        .radio-option input {
            width: auto;
        }
        .radio-option .option-content {
            flex: 1;
        }
        .radio-option .option-title {
            font-weight: 600;
        }
        .radio-option .option-desc {
            font-size: 13px;
            color: var(--text-light);
        }
        
        .order-summary {
            background: var(--white);
            border-radius: 12px;
            padding: 24px;
            height: fit-content;
        }
        .order-summary h3 { margin-bottom: 24px; }
        
        .summary-item {
            display: flex;
            justify-content: space-between;
            padding: 12px 0;
            border-bottom: 1px solid var(--bg);
        }
        .summary-item .item-name {
            color: var(--text-light);
        }
        .summary-item .item-price {
            font-weight: 600;
        }
        .summary-item.total {
            border-bottom: none;
            border-top: 2px solid var(--primary);
            margin-top: 12px;
            padding-top: 16px;
            font-size: 20px;
            font-weight: 700;
        }
        .summary-item.total .value { color: var(--secondary); }
        
        .place-order-btn {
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
        .place-order-btn:hover { background: #C0392B; }
        
        .secure-note {
            text-align: center;
            margin-top: 16px;
            font-size: 13px;
            color: var(--text-light);
        }
        
        .back-link {
            display: block;
            margin-bottom: 24px;
            color: var(--accent);
            text-decoration: none;
        }
        
        @media (max-width: 768px) {
            .checkout-container { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <header class="header">
        <div class="header-inner">
            <a href="index.php" class="logo">Arts <span>Shop</span></a>
        </div>
    </header>
    
    <div class="page-title">
        <h1>Checkout</h1>
    </div>
    
    <div class="checkout-container">
        <form method="POST" class="checkout-form">
            <a href="cart.php" class="back-link">← Back to Cart</a>
            
            <div class="form-section">
                <h3><i class="fas fa-map-marker-alt"></i> Delivery Information</h3>
                
                <div class="form-group">
                    <label>Delivery Type</label>
                    <div class="radio-group">
                        <label class="radio-option selected" onclick="selectDelivery('standard', this)">
                            <input type="radio" name="delivery_type" value="standard" checked>
                            <div class="option-content">
                                <div class="option-title">Standard Delivery</div>
                                <div class="option-desc">Delivered in 5-7 days - Free</div>
                            </div>
                        </label>
                        <label class="radio-option" onclick="selectDelivery('express', this)">
                            <input type="radio" name="delivery_type" value="express">
                            <div class="option-content">
                                <div class="option-title">Express Delivery</div>
                                <div class="option-desc">Delivered in 1-2 days - ₹150</div>
                            </div>
                        </label>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Delivery Address *</label>
                    <textarea name="delivery_address" rows="4" required placeholder="Enter your full delivery address"><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
                </div>
            </div>
            
            <div class="form-section">
                <h3><i class="fas fa-credit-card"></i> Payment Method</h3>
                
                <div class="form-group">
                    <div class="radio-group">
                        <label class="radio-option selected" onclick="selectPayment('credit_card', this)">
                            <input type="radio" name="payment_method" value="credit_card" checked>
                            <div class="option-content">
                                <div class="option-title">Credit Card</div>
                                <div class="option-desc">Pay securely with your credit card</div>
                            </div>
                        </label>
                        <label class="radio-option" onclick="selectPayment('cheque', this)">
                            <input type="radio" name="payment_method" value="cheque">
                            <div class="option-content">
                                <div class="option-title">Cheque</div>
                                <div class="option-desc">Pay via cheque (requires clearance)</div>
                            </div>
                        </label>
                        <label class="radio-option" onclick="selectPayment('vpp', this)">
                            <input type="radio" name="payment_method" value="vpp">
                            <div class="option-content">
                                <div class="option-title">VPP (Cash on Delivery)</div>
                                <div class="option-desc">Pay when you receive the order</div>
                            </div>
                        </label>
                    </div>
                </div>
            </div>
            
            <button type="submit" name="place_order" class="place-order-btn">Place Order</button>
            <p class="secure-note"><i class="fas fa-lock"></i> Secure checkout - Your payment information is safe</p>
        </form>
        
        <div class="order-summary">
            <h3>Order Summary</h3>
            <?php foreach ($cart_items as $item): ?>
            <div class="summary-item">
                <span class="item-name"><?php echo htmlspecialchars($item['name']); ?> x<?php echo $item['quantity']; ?></span>
                <span class="item-price">₹<?php echo number_format($item['subtotal'], 2); ?></span>
            </div>
            <?php endforeach; ?>
            <div class="summary-item" id="delivery-row">
                <span class="item-name">Shipping</span>
                <span class="item-price">Free</span>
            </div>
            <div class="summary-item total">
                <span>Total</span>
                <span class="value" id="total-amount">PKR <?php echo number_format($subtotal, 2); ?></span>
            </div>
        </div>
    </div>
    
    <script>
        let subtotal = <?php echo $subtotal; ?>;
        
        function selectDelivery(type, element) {
            document.querySelectorAll('[name="delivery_type"]').forEach(el => {
                el.closest('.radio-option').classList.remove('selected');
            });
            element.classList.add('selected');

            const deliveryRow = document.getElementById('delivery-row');
            const totalAmount = document.getElementById('total-amount');

            if (type === 'express') {
                deliveryRow.querySelector('.item-price').textContent = 'PKR 150.00';
                totalAmount.textContent = 'PKR ' + (subtotal + 150).toFixed(2);
            } else {
                deliveryRow.querySelector('.item-price').textContent = 'Free';
                totalAmount.textContent = 'PKR ' + subtotal.toFixed(2);
            }
        }

        
        function selectPayment(type, element) {
            document.querySelectorAll('[name="payment_method"]').forEach(el => {
                el.closest('.radio-option').classList.remove('selected');
            });
            element.classList.add('selected');
        }
    </script>
</body>
</html>
<?php $conn->close(); ?>
