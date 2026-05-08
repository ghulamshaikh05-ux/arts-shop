<?php
require_once 'config.php';
redirectIfNotLoggedIn();

$conn = getDBConnection();
$order_id = isset($_GET['order_id']) ? intval($_GET['order_id']) : 0;

$stmt = $conn->prepare("SELECT o.*, u.full_name, u.email FROM orders o JOIN users u ON o.user_id = u.user_id WHERE o.order_id = ? AND o.user_id = ?");
$stmt->bind_param("ii", $order_id, $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    header('Location: orders.php');
    exit;
}

$order = $result->fetch_assoc();

// Get order items
$stmt = $conn->prepare("SELECT oi.*, p.name, p.product_code FROM order_items oi JOIN products p ON oi.product_id = p.product_id WHERE oi.order_id = ?");
$stmt->bind_param("i", $order_id);
$stmt->execute();
$result = $stmt->get_result();

$order_items = [];
while ($row = $result->fetch_assoc()) {
    $order_items[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Confirmation - Arts Stationery Shop</title>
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
        
        .container {
            max-width: 800px;
            margin: 0 auto;
            padding: 48px 24px;
        }
        
        .confirmation-card {
            background: var(--white);
            border-radius: 12px;
            padding: 48px;
            text-align: center;
        }
        
        .success-icon {
            width: 80px;
            height: 80px;
            background: var(--success);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 40px;
            margin: 0 auto 24px;
        }
        
        .confirmation-card h1 {
            color: var(--success);
            margin-bottom: 8px;
        }
        
        .order-number {
            font-size: 24px;
            color: var(--primary);
            margin-bottom: 32px;
        }
        
        .order-details {
            text-align: left;
            margin-top: 32px;
            padding-top: 32px;
            border-top: 2px solid var(--bg);
        }
        
        .detail-row {
            display: flex;
            justify-content: space-between;
            padding: 12px 0;
            border-bottom: 1px solid var(--bg);
        }
        
        .order-items {
            margin-top: 24px;
        }
        
        .order-item {
            display: flex;
            justify-content: space-between;
            padding: 12px 0;
            border-bottom: 1px solid var(--bg);
        }
        
        .order-total {
            display: flex;
            justify-content: space-between;
            padding: 16px 0;
            font-size: 20px;
            font-weight: 700;
            margin-top: 12px;
        }
        
        .order-total .value { color: var(--secondary); }
        
        .status-badge {
            display: inline-block;
            padding: 6px 16px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 24px;
        }
        .status-badge.pending { background: #FEF3CD; color: #856404; }
        .status-badge.paid { background: #D4EDDA; color: #155724; }
        
        .actions {
            display: flex;
            gap: 16px;
            justify-content: center;
            margin-top: 32px;
        }
        
        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }
        .btn-primary {
            background: var(--secondary);
            color: white;
        }
        .btn-outline {
            background: transparent;
            border: 2px solid var(--primary);
            color: var(--primary);
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="confirmation-card">
            <div class="success-icon">
                <i class="fas fa-check"></i>
            </div>
            
            <h1>Thank You!</h1>
            <p>Your order has been placed successfully.</p>
            
            <div class="order-number">Order #<?php echo $order['order_number']; ?></div>
            
            <div class="status-badge <?php echo $order['payment_status']; ?>">
                <?php 
                $status_labels = [
                    'pending' => 'Payment Pending',
                    'paid' => 'Payment Received',
                    'failed' => 'Payment Failed'
                ];
                echo $status_labels[$order['payment_status']] ?? $order['payment_status']; 
                ?>
            </div>
            
            <div class="order-details">
                <div class="detail-row">
                    <span>Customer Name</span>
                    <span><?php echo htmlspecialchars($order['full_name']); ?></span>
                </div>
                <div class="detail-row">
                    <span>Email</span>
                    <span><?php echo htmlspecialchars($order['email']); ?></span>
                </div>
                <div class="detail-row">
                    <span>Order Date</span>
                    <span><?php echo date('d M Y, h:i A', strtotime($order['order_date'])); ?></span>
                </div>
                <div class="detail-row">
                    <span>Delivery Type</span>
                    <span><?php echo ucfirst($order['delivery_type']); ?></span>
                </div>
                <div class="detail-row">
                    <span>Payment Method</span>
                    <span><?php echo ucwords(str_replace('_', ' ', $order['payment_method'])); ?></span>
                </div>
                
                <div class="order-items">
                    <h4>Order Items</h4>
                    <?php foreach ($order_items as $item): ?>
                    <div class="order-item">
                        <span><?php echo htmlspecialchars($item['name']); ?> (#<?php echo $item['product_code']; ?>) x<?php echo $item['quantity']; ?></span>
                        <span>PKR <?php echo number_format($item['subtotal'], 2); ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
                
                <div class="order-total">
                    <span>Total</span>
                    <span class="value">PKR <?php echo number_format($order['total_amount'], 2); ?></span>
                </div>
            </div>
            
            <div class="actions">
                <a href="orders.php" class="btn btn-primary">View My Orders</a>
                <a href="index.php" class="btn btn-outline">Continue Shopping</a>
            </div>
        </div>
    </div>
</body>
</html>
<?php $conn->close(); ?>
