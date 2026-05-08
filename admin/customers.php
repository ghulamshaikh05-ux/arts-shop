<?php
require_once '../config.php';
redirectIfNotAdmin();

$conn = getDBConnection();

// Get customers
$result = $conn->query("SELECT * FROM users WHERE role = 'customer' ORDER BY created_at DESC");
$customers = [];
while ($row = $result->fetch_assoc()) {
    $customers[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customers - Arts Stationery Shop</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=Raleway:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        :root {
            --primary: #2C3E50;
            --secondary: #E74C3C;
            --accent: #3498DB;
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
            margin-bottom: 24px;
        }
        
        .card {
            background: var(--white);
            border-radius: 12px;
            padding: 24px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
        }
        
        .table {
            width: 100%;
            border-collapse: collapse;
        }
        .table th, .table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid var(--bg);
        }
        .table th {
            font-weight: 600;
            color: var(--text-light);
        }
        .table tr:last-child td { border-bottom: none; }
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
            <li><a href="orders.php"><i class="fas fa-shopping-cart"></i> Orders</a></li>
            <li><a href="customers.php" class="active"><i class="fas fa-users"></i> Customers</a></li>
            <li><a href="employees.php"><i class="fas fa-user-tie"></i> Employees</a></li>
            <li><a href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
        </ul>
    </aside>
    
    <main class="main">
        <div class="header">
            <h1>Customers (<?php echo count($customers); ?>)</h1>
        </div>
        
        <div class="card">
            <table class="table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Username</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Joined</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($customers as $customer): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($customer['full_name']); ?></td>
                        <td><?php echo htmlspecialchars($customer['username']); ?></td>
                        <td><?php echo htmlspecialchars($customer['email']); ?></td>
                        <td><?php echo htmlspecialchars($customer['phone'] ?? '-'); ?></td>
                        <td><?php echo date('d M Y', strtotime($customer['created_at'])); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            
            <?php if (count($customers) == 0): ?>
            <p style="text-align: center; color: var(--text-light); padding: 32px;">No customers found</p>
            <?php endif; ?>
        </div>
    </main>
</body>
</html>
<?php $conn->close(); ?>
