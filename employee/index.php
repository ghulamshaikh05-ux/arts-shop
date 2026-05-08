<?php
require_once '../config.php';
redirectIfNotEmployee();

$conn = getDBConnection();

// Get stats
$stats = [
    'pending' => 0,
    'processing' => 0,
    'shipped' => 0,
    'delivered' => 0
];

$result = $conn->query("SELECT order_status, COUNT(*) as cnt FROM orders GROUP BY order_status");
while ($row = $result->fetch_assoc()) {
    $stats[$row['order_status']] = $row['cnt'];
}

// Get pending orders
$result = $conn->query("SELECT o.*, u.full_name FROM orders o JOIN users u ON o.user_id = u.user_id WHERE o.order_status = 'pending' ORDER BY o.order_date DESC");
$pending_orders = [];
while ($row = $result->fetch_assoc()) {
    $pending_orders[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee Dashboard - Arts Stationery Shop</title>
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
        .btn-accent {
            background: var(--accent);
            color: white;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 24px;
            margin-bottom: 32px;
        }
        .stat-card {
            background: var(--white);
            padding: 24px;
            border-radius: 12px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            text-align: center;
        }
        .stat-card h3 {
            font-size: 14px;
            color: var(--text-light);
            margin-bottom: 8px;
        }
        .stat-card .value {
            font-size: 36px;
            font-weight: 700;
        }
        
        .card {
            background: var(--white);
            border-radius: 12px;
            padding: 24px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
        }
        .card-header {
            margin-bottom: 20px;
            padding-bottom: 12px;
            border-bottom: 2px solid var(--bg);
        }
        
        .order-list {
            list-style: none;
        }
        .order-item {
            padding: 16px;
            border: 1px solid var(--bg);
            border-radius: 8px;
            margin-bottom: 12px;
        }
        .order-header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 12px;
        }
        .order-number {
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
        
        .order-details {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
            margin-bottom: 12px;
            font-size: 14px;
        }
        
        .form-inline {
            display: flex;
            gap: 8px;
        }
        .form-inline select {
            padding: 8px 12px;
            border: 2px solid var(--bg);
            border-radius: 6px;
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
            <li><a href="index.php" class="active"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
            <li><a href="orders.php"><i class="fas fa-shopping-cart"></i> Orders</a></li>
            <li><a href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
        </ul>
    </aside>
    
    <main class="main">
        <div class="header">
            <h1>Employee Dashboard</h1>
            <span>Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?></span>
        </div>
        
        <div class="stats-grid">
            <div class="stat-card">
                <h3>Pending</h3>
                <div class="value" style="color: var(--warning);"><?php echo $stats['pending']; ?></div>
            </div>
            <div class="stat-card">
                <h3>Processing</h3>
                <div class="value" style="color: var(--accent);"><?php echo $stats['processing']; ?></div>
            </div>
            <div class="stat-card">
                <h3>Shipped</h3>
                <div class="value" style="color: var(--primary);"><?php echo $stats['shipped']; ?></div>
            </div>
            <div class="stat-card">
                <h3>Delivered</h3>
                <div class="value" style="color: var(--success);"><?php echo $stats['delivered']; ?></div>
            </div>
        </div>
        
        <div class="card">
            <div class="card-header">
                <h3>Pending Orders</h3>
            </div>
            
            <?php if (count($pending_orders) > 0): ?>
            <ul class="order-list">
                <?php foreach ($pending_orders as $order): ?>
                <li class="order-item">
                    <div class="order-header">
                        <div>
                            <div class="order-number">Order #<?php echo $order['order_number']; ?></div>
                            <div class="order-date"><?php echo date('d M Y, h:i A', strtotime($order['order_date'])); ?></div>
                        </div>
                        <span class="badge pending"><?php echo ucfirst($order['order_status']); ?></span>
                    </div>
                    
                    <div class="order-details">
                        <div><strong>Customer:</strong> <?php echo htmlspecialchars($order['full_name']); ?></div>
                        <div><strong>Amount:</strong> ₹<?php echo number_format($order['total_amount'], 2); ?></div>
                        <div><strong>Delivery:</strong> <?php echo ucfirst($order['delivery_type']); ?></div>
                        <div><strong>Payment:</strong> <?php echo ucwords(str_replace('_', ' ', $order['payment_method'])); ?></div>
                    </div>
                    
                    <form method="POST" action="orders.php" class="form-inline">
                        <input type="hidden" name="order_id" value="<?php echo $order['order_id']; ?>">
                        <select name="order_status">
                            <option value="processing">Start Processing</option>
                            <option value="shipped">Mark Shipped</option>
                            <option value="delivered">Mark Delivered</option>
                        </select>
                        <button type="submit" name="update_status" class="btn btn-accent">Update</button>
                    </form>
                </li>
                <?php endforeach; ?>
            </ul>
            <?php else: ?>
            <p style="color: var(--text-light);">No pending orders</p>
            <?php endif; ?>
        </div>
    </main>
</body>
</html>
<?php $conn->close(); ?>
