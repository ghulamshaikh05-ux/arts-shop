<?php
require_once 'config.php';
redirectIfNotLoggedIn();

$conn = getDBConnection();
$user_id = $_SESSION['user_id'];

// Payment status update handler
if (isset($_POST['update_payment'])) {
    $order_id = intval($_POST['order_id']);
    $payment_status = sanitize($_POST['payment_status']);
    
    $stmt = $conn->prepare("UPDATE orders SET payment_status = ? WHERE order_id = ? AND user_id = ?");
    $stmt->bind_param("sii", $payment_status, $order_id, $user_id);
    $stmt->execute();
}

// Get all orders
$stmt = $conn->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY order_date DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$orders = [];
while ($row = $result->fetch_assoc()) {
    $orders[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Orders - Arts Stationery Shop</title>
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
        
        .nav { display: flex; gap: 24px; }
        .nav a {
            color: var(--white);
            text-decoration: none;
            font-weight: 500;
        }
        
        .main {
            max-width: 1200px;
            margin: 0 auto;
            padding: 32px 24px;
        }
        
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 32px;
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
            border: 2px solid var(--primary);
            color: var(--primary);
        }
        .btn-outline:hover { background: var(--primary); color: var(--white); }
        
        .orders-list {
            background: var(--white);
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
        }
        
        .order-card {
            padding: 24px;
            border-bottom: 1px solid var(--bg);
        }
        .order-card:last-child { border-bottom: none; }
        
        .order-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 16px;
        }
        .order-number {
            font-size: 20px;
            font-weight: 600;
        }
        .order-date {
            font-size: 14px;
            color: var(--text-light);
        }
        
        .order-status-badge {
            padding: 6px 16px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 600;
        }
        .order-status-badge.pending { background: #FEF3CD; color: #856404; }
        .order-status-badge.processing { background: #D1ECF1; color: #0C5460; }
        .order-status-badge.shipped { background: #CCE5FF; color: #004085; }
        .order-status-badge.delivered { background: #D4EDDA; color: #155724; }
        .order-status-badge.cancelled { background: #F8D7DA; color: #721C24; }
        
        .order-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 24px;
            margin-bottom: 16px;
        }
        .order-detail h4 {
            font-size: 14px;
            color: var(--text-light);
            margin-bottom: 4px;
        }
        
        .order-items {
            padding-top: 16px;
            border-top: 1px solid var(--bg);
        }
        .order-items h4 {
            margin-bottom: 12px;
        }
        
        .order-product {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
        }
        
        .order-total {
            display: flex;
            justify-content: space-between;
            padding-top: 12px;
            margin-top: 12px;
            border-top: 2px solid var(--primary);
            font-size: 18px;
            font-weight: 700;
        }
        .order-total .value { color: var(--secondary); }
        
        .order-actions {
            display: flex;
            gap: 12px;
            margin-top: 16px;
        }
        
        .payment-badge {
            padding: 4px 12px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 600;
        }
        .payment-badge.paid { background: #D4EDDA; color: #155724; }
        .payment-badge.pending { background: #FEF3CD; color: #856404; }
        .payment-badge.failed { background: #F8D7DA; color: #721C24; }
        
        .empty-state {
            text-align: center;
            padding: 64px 24px;
            background: var(--white);
            border-radius: 12px;
        }
        .empty-state i {
            font-size: 64px;
            color: var(--text-light);
            margin-bottom: 16px;
        }
        .empty-state h3 { margin-bottom: 8px; }
        .empty-state p { color: var(--text-light); margin-bottom: 24px; }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <main class="main">
        <div class="page-header">
            <h1>My Orders</h1>
            <a href="products.php" class="btn btn-outline">Continue Shopping</a>
        </div>
        
        <?php if (count($orders) > 0): ?>
        <div class="orders-list">
            <?php foreach ($orders as $order): 
            // Get order items
            $stmt = $conn->prepare("SELECT oi.*, p.name, p.product_code FROM order_items oi JOIN products p ON oi.product_id = p.product_id WHERE oi.order_id = ?");
            $stmt->bind_param("i", $order['order_id']);
            $stmt->execute();
            $result = $stmt->get_result();
            $order_items = [];
            while ($row = $result->fetch_assoc()) {
                $order_items[] = $row;
            }
            ?>
            <div class="order-card">
                <div class="order-header">
                    <div>
                        <div class="order-number">Order #<?php echo $order['order_number']; ?></div>
                        <div class="order-date"><?php echo date('d M Y, h:i A', strtotime($order['order_date'])); ?></div>
                    </div>
                    <div style="text-align: right;">
                        <div class="order-status-badge <?php echo $order['order_status']; ?>"><?php echo ucfirst($order['order_status']); ?></div>
                        <div class="payment-badge <?php echo $order['payment_status']; ?>" style="margin-top: 8px;"><?php echo ucfirst($order['payment_status']); ?></div>
                    </div>
                </div>
                
                <div class="order-details">
                    <div class="order-detail">
                        <h4>Delivery Type</h4>
                        <p><?php echo ucfirst($order['delivery_type']); ?></p>
                    </div>
                    <div class="order-detail">
                        <h4>Payment Method</h4>
                        <p><?php echo ucwords(str_replace('_', ' ', $order['payment_method'])); ?></p>
                    </div>
                </div>
                
                <div class="order-items">
                    <h4>Items</h4>
                    <?php foreach ($order_items as $item): ?>
                    <div class="order-product">
                        <span><?php echo htmlspecialchars($item['name']); ?> (#<?php echo $item['product_code']; ?>) x<?php echo $item['quantity']; ?></span>
                        <span>PKR <?php echo number_format($item['subtotal'], 2); ?></span>
                    </div>
                    <?php endforeach; ?>
                    
                    <div class="order-total">
                        <span>Total</span>
                        <span class="value">PKR <?php echo number_format($order['total_amount'], 2); ?></span>
                    </div>
                </div>
                
                <div class="order-actions">
                    <a href="order_details.php?order_id=<?php echo $order['order_id']; ?>" class="btn btn-outline">View Details</a>
                    <?php if ($order['order_status'] == 'delivered'): ?>
                    <a href="returns.php?order_id=<?php echo $order['order_id']; ?>" class="btn btn-outline">Request Return</a>
                    <?php endif; ?>
                    <form method="POST" style="display: inline;">
                        <input type="hidden" name="order_id" value="<?php echo $order['order_id']; ?>">
                        <select name="payment_status">
                            <option value="pending" <?php echo $order['payment_status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="paid" <?php echo $order['payment_status'] == 'paid' ? 'selected' : ''; ?>>Paid</option>
                            <option value="failed" <?php echo $order['payment_status'] == 'failed' ? 'selected' : ''; ?>>Failed</option>
                        </select>
                        <button type="submit" name="update_payment" class="btn btn-primary" style="padding: 8px 16px; font-size: 13px;">Update Payment</button>
                    </form>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="empty-state">
            <i class="fas fa-shopping-bag"></i>
            <h3>No orders yet</h3>
            <p>Start shopping to see your orders here!</p>
            <a href="products.php" class="btn btn-outline">Browse Products</a>
        </div>
        <?php endif; ?>
    </main>
    
    <?php include 'includes/footer.php'; ?>
</body>
</html>
<?php $conn->close(); ?>
