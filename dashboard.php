<?php
require_once 'config.php';
redirectIfNotLoggedIn();

if (isAdmin() || isEmployee()) {
    header('Location: admin/');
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

// Get recent orders
$stmt = $conn->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY order_date DESC LIMIT 5");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$recent_orders = [];
while ($row = $result->fetch_assoc()) {
    $recent_orders[] = $row;
}

// Get order stats
$stmt = $conn->prepare("SELECT 
    COUNT(*) as total_orders,
    SUM(CASE WHEN order_status = 'delivered' THEN 1 ELSE 0 END) as delivered,
    SUM(CASE WHEN order_status = 'pending' THEN 1 ELSE 0 END) as pending
    FROM orders WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$stats = $result->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Account - Arts Stationery Shop</title>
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
        
        .header-actions { display: flex; gap: 16px; align-items: center; }
        .user-menu {
            position: relative;
        }
        .user-menu button {
            background: none;
            border: none;
            color: var(--white);
            cursor: pointer;
            font-size: 14px;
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
        
        .main {
            max-width: 1200px;
            margin: 0 auto;
            padding: 32px 24px;
        }
        
        .welcome-section {
            margin-bottom: 32px;
        }
        .welcome-section h1 {
            font-size: 32px;
            margin-bottom: 8px;
        }
        .welcome-section p { color: var(--text-light); }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 24px;
            margin-bottom: 32px;
        }
        .stat-card {
            background: var(--white);
            padding: 24px;
            border-radius: 12px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
        }
        .stat-card h3 {
            font-size: 14px;
            color: var(--text-light);
            margin-bottom: 8px;
        }
        .stat-card .value {
            font-size: 32px;
            font-weight: 700;
            color: var(--primary);
        }
        .stat-card .value.success { color: var(--success); }
        .stat-card .value.warning { color: var(--warning); }
        
        .dashboard-grid {
            display: grid;
            grid-template-columns: 1fr 300px;
            gap: 32px;
        }
        
        .card {
            background: var(--white);
            border-radius: 12px;
            padding: 24px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
        }
        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 12px;
            border-bottom: 2px solid var(--bg);
        }
        .card-header h3 { font-size: 20px; }
        .card-header a {
            color: var(--accent);
            text-decoration: none;
            font-size: 14px;
        }
        
        .order-list {
            list-style: none;
        }
        .order-item {
            padding: 16px 0;
            border-bottom: 1px solid var(--bg);
        }
        .order-item:last-child { border-bottom: none; }
        .order-item .order-number {
            font-weight: 600;
            margin-bottom: 4px;
        }
        .order-item .order-date {
            font-size: 13px;
            color: var(--text-light);
            margin-bottom: 8px;
        }
        .order-status {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        .order-status.pending { background: #FEF3CD; color: #856404; }
        .order-status.processing { background: #D1ECF1; color: #0C5460; }
        .order-status.shipped { background: #CCE5FF; color: #004085; }
        .order-status.delivered { background: #D4EDDA; color: #155724; }
        .order-status.cancelled { background: #F8D7DA; color: #721C24; }
        
        .quick-links {
            list-style: none;
        }
        .quick-links li { margin-bottom: 12px; }
        .quick-links a {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 16px;
            background: var(--bg);
            border-radius: 8px;
            color: var(--primary);
            text-decoration: none;
            transition: all 0.3s;
        }
        .quick-links a:hover {
            background: var(--accent);
            color: var(--white);
        }
        .quick-links a i {
            width: 20px;
        }
        
        @media (max-width: 768px) {
            .dashboard-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <main class="main">
        <div class="welcome-section">
            <h1>Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?>!</h1>
            <p>Manage your account and track your orders</p>
        </div>
        
        <div class="stats-grid">
            <div class="stat-card">
                <h3>Total Orders</h3>
                <div class="value"><?php echo $stats['total_orders']; ?></div>
            </div>
            <div class="stat-card">
                <h3>Delivered</h3>
                <div class="value success"><?php echo $stats['delivered']; ?></div>
            </div>
            <div class="stat-card">
                <h3>Pending</h3>
                <div class="value warning"><?php echo $stats['pending']; ?></div>
            </div>
        </div>
        
        <div class="dashboard-grid">
            <div class="main-content">
                <div class="card">
                    <div class="card-header">
                        <h3>Recent Orders</h3>
                        <a href="orders.php">View All →</a>
                    </div>
                    <?php if (count($recent_orders) > 0): ?>
                    <ul class="order-list">
                        <?php foreach ($recent_orders as $order): ?>
                        <li class="order-item">
                            <div class="order-number">Order #<?php echo $order['order_number']; ?></div>
                            <div class="order-date"><?php echo date('d M Y, h:i A', strtotime($order['order_date'])); ?></div>
                            <div class="order-status <?php echo $order['order_status']; ?>"><?php echo ucfirst($order['order_status']); ?></div>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                    <?php else: ?>
                    <p style="color: var(--text-light);">No orders yet. <a href="products.php">Start shopping!</a></p>
                    <?php endif; ?>
                </div>
            </div>
            
            <aside class="sidebar">
                <div class="card">
                    <div class="card-header">
                        <h3>Quick Links</h3>
                    </div>
                    <ul class="quick-links">
                        <li><a href="orders.php"><i class="fas fa-box"></i> My Orders</a></li>
                        <li><a href="profile.php"><i class="fas fa-user"></i> Edit Profile</a></li>
                        <li><a href="addresses.php"><i class="fas fa-map-marker"></i> My Addresses</a></li>
                        <li><a href="returns.php"><i class="fas fa-exchange-alt"></i> Returns & Replacement</a></li>
                        <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
                    </ul>
                </div>
            </aside>
        </div>
    </main>
    
    <?php include 'includes/footer.php'; ?>
</body>
</html>
<?php $conn->close(); ?>
