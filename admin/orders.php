<?php
require_once '../config.php';
redirectIfNotAdmin();

$conn = getDBConnection();
$message = '';

// Update order status
if (isset($_POST['update_status'])) {
    $order_id = intval($_POST['order_id']);
    $order_status = sanitize($_POST['order_status']);
    
    $stmt = $conn->prepare("UPDATE orders SET order_status = ? WHERE order_id = ?");
    $stmt->bind_param("si", $order_status, $order_id);
    $stmt->execute();
    $message = 'Order status updated!';
}

// Update payment status
if (isset($_POST['update_payment'])) {
    $order_id = intval($_POST['order_id']);
    $payment_status = sanitize($_POST['payment_status']);
    
    $stmt = $conn->prepare("UPDATE orders SET payment_status = ? WHERE order_id = ?");
    $stmt->bind_param("si", $payment_status, $order_id);
    $stmt->execute();
    $message = 'Payment status updated!';
}

// Get all orders
$filter = isset($_GET['filter']) ? $_GET['filter'] : '';
$where = "1=1";
if ($filter) {
    $where .= " AND order_status = '$filter'";
}

$result = $conn->query("SELECT o.*, u.full_name, u.email FROM orders o JOIN users u ON o.user_id = u.user_id WHERE $where ORDER BY o.order_date DESC");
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
    <title>Manage Orders - Arts Stationery Shop</title>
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
        
        .sidebar {
            width: 280px;
            background: var(--primary);
            min-height: 100vh;
            position: fixed;
            padding: 24px 0;
        }
        .sidebar-logo {
            padding: 0 24px 32px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            margin-bottom: 24px;
        }
        .sidebar-logo a {
            font-size: 28px;
            font-weight: 700;
            font-family: 'Playfair Display', serif;
            color: var(--white);
            text-decoration: none;
        }
        .sidebar-logo span { color: var(--secondary); }
        
        .sidebar-menu {
            list-style: none;
        }
        .sidebar-menu li { margin-bottom: 4px; }
        .sidebar-menu a {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 24px;
            color: rgba(255,255,255,0.8);
            text-decoration: none;
            transition: all 0.3s;
        }
        .sidebar-menu a:hover, .sidebar-menu a.active {
            background: rgba(255,255,255,0.1);
            color: var(--white);
        }
        
        .main {
            margin-left: 280px;
            padding: 24px;
        }
        
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
        }
        
        .filters {
            display: flex;
            gap: 12px;
        }
        .filters a {
            padding: 8px 16px;
            background: var(--white);
            border-radius: 20px;
            text-decoration: none;
            color: var(--primary);
            font-size: 14px;
        }
        .filters a.active {
            background: var(--accent);
            color: white;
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
        .btn-primary {
            background: var(--secondary);
            color: white;
        }
        .btn-accent {
            background: var(--accent);
            color: white;
        }
        .btn-outline {
            background: transparent;
            border: 2px solid var(--primary);
            color: var(--primary);
        }
        
        .message {
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
            background: #D4EDDA;
            color: #155724;
        }
        
        .card {
            background: var(--white);
            border-radius: 12px;
            padding: 24px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            margin-bottom: 24px;
        }
        
        .order-card {
            border: 1px solid var(--bg);
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 16px;
        }
        .order-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 16px;
        }
        .order-number {
            font-size: 18px;
            font-weight: 600;
        }
        .order-date {
            font-size: 13px;
            color: var(--text-light);
        }
        
        .badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        .badge.pending { background: #FEF3CD; color: #856404; }
        .badge.processing { background: #D1ECF1; color: #0C5460; }
        .badge.shipped { background: #CCE5FF; color: #004085; }
        .badge.delivered { background: #D4EDDA; color: #155724; }
        .badge.cancelled { background: #F8D7DA; color: #721C24; }
        .badge.paid { background: #D4EDDA; color: #155724; }
        
        .order-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 16px;
            margin-bottom: 16px;
        }
        .order-detail h4 {
            font-size: 12px;
            color: var(--text-light);
            margin-bottom: 4px;
        }
        
        .order-items {
            padding-top: 16px;
            border-top: 1px solid var(--bg);
            margin-bottom: 16px;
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
            border-top: 2px solid var(--primary);
            font-weight: 700;
        }
        .order-total .value { color: var(--secondary); }
        
        .form-inline {
            display: flex;
            gap: 8px;
            align-items: center;
        }
        .form-inline select {
            padding: 8px 12px;
            border: 2px solid var(--bg);
            border-radius: 6px;
            font-size: 14px;
        }
        .form-inline button {
            padding: 8px 16px;
        }
    </style>
</head>
<body>
    <aside class="sidebar">
        <div class="sidebar-logo">
            <a href="../index.php">Arts <span>Shop</span></a>
        </div>
        <ul class="sidebar-menu">
            <li><a href="index.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
            <li><a href="products.php"><i class="fas fa-box"></i> Products</a></li>
            <li><a href="orders.php" class="active"><i class="fas fa-shopping-cart"></i> Orders</a></li>
            <li><a href="customers.php"><i class="fas fa-users"></i> Customers</a></li>
            <li><a href="employees.php"><i class="fas fa-user-tie"></i> Employees</a></li>
            <li><a href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
        </ul>
    </aside>
    
    <main class="main">
        <div class="header">
            <h1>Manage Orders</h1>
            <div class="filters">
                <a href="orders.php" class="<?php echo !$filter ? 'active' : ''; ?>">All</a>
                <a href="orders.php?filter=pending" class="<?php echo $filter == 'pending' ? 'active' : ''; ?>">Pending</a>
                <a href="orders.php?filter=processing" class="<?php echo $filter == 'processing' ? 'active' : ''; ?>">Processing</a>
                <a href="orders.php?filter=shipped" class="<?php echo $filter == 'shipped' ? 'active' : ''; ?>">Shipped</a>
                <a href="orders.php?filter=delivered" class="<?php echo $filter == 'delivered' ? 'active' : ''; ?>">Delivered</a>
            </div>
        </div>
        
        <?php if ($message): ?>
        <div class="message"><?php echo $message; ?></div>
        <?php endif; ?>
        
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
        <div class="card">
            <div class="order-card">
                <div class="order-header">
                    <div>
                        <div class="order-number">Order #<?php echo $order['order_number']; ?></div>
                        <div class="order-date"><?php echo date('d M Y, h:i A', strtotime($order['order_date'])); ?></div>
                    </div>
                    <div style="text-align: right;">
                        <span class="badge <?php echo $order['order_status']; ?>"><?php echo ucfirst($order['order_status']); ?></span>
                        <span class="badge <?php echo $order['payment_status']; ?>" style="margin-left: 8px;"><?php echo ucfirst($order['payment_status']); ?></span>
                    </div>
                </div>
                
                <div class="order-details">
                    <div class="order-detail">
                        <h4>Customer</h4>
                        <p><?php echo htmlspecialchars($order['full_name']); ?></p>
                    </div>
                    <div class="order-detail">
                        <h4>Email</h4>
                        <p><?php echo htmlspecialchars($order['email']); ?></p>
                    </div>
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
                        <span><?php echo htmlspecialchars($item['name']); ?> x<?php echo $item['quantity']; ?></span>
                        <span>₹<?php echo number_format($item['subtotal'], 2); ?></span>
                    </div>
                    <?php endforeach; ?>
                    
                    <div class="order-total">
                        <span>Total</span>
                        <span class="value">₹<?php echo number_format($order['total_amount'], 2); ?></span>
                    </div>
                </div>
                
                <form method="POST" class="form-inline">
                    <input type="hidden" name="order_id" value="<?php echo $order['order_id']; ?>">
                    <select name="order_status">
                        <option value="pending" <?php echo $order['order_status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="processing" <?php echo $order['order_status'] == 'processing' ? 'selected' : ''; ?>>Processing</option>
                        <option value="shipped" <?php echo $order['order_status'] == 'shipped' ? 'selected' : ''; ?>>Shipped</option>
                        <option value="delivered" <?php echo $order['order_status'] == 'delivered' ? 'selected' : ''; ?>>Delivered</option>
                        <option value="cancelled" <?php echo $order['order_status'] == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                    </select>
                    <button type="submit" name="update_status" class="btn btn-accent btn-sm">Update Status</button>
                    
                    <?php if ($order['payment_method'] != 'vpp'): ?>
                    <select name="payment_status">
                        <option value="pending" <?php echo $order['payment_status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="paid" <?php echo $order['payment_status'] == 'paid' ? 'selected' : ''; ?>>Paid</option>
                        <option value="failed" <?php echo $order['payment_status'] == 'failed' ? 'selected' : ''; ?>>Failed</option>
                    </select>
                    <button type="submit" name="update_payment" class="btn btn-primary btn-sm">Update Payment</button>
                    <?php endif; ?>
                </form>
            </div>
        </div>
        <?php endforeach; ?>
        
        <?php if (count($orders) == 0): ?>
        <div class="card">
            <p style="text-align: center; color: var(--text-light);">No orders found</p>
        </div>
        <?php endif; ?>
    </main>
</body>
</html>
<?php $conn->close(); ?>
