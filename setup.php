<?php
$message = '';
$success = false;

if (isset($_POST['setup'])) {
    $conn = new mysqli('localhost', 'root', '');
    
    if ($conn->connect_error) {
        $message = "Connection failed: " . $conn->connect_error;
    } else {
        $sql = "CREATE DATABASE IF NOT EXISTS arts_shop";
        if ($conn->query($sql)) {
            $conn->close();
            $conn = new mysqli('localhost', 'root', '', 'arts_shop');
            
            $conn->query("CREATE TABLE IF NOT EXISTS users (
                user_id INT PRIMARY KEY AUTO_INCREMENT,
                username VARCHAR(50) UNIQUE NOT NULL,
                email VARCHAR(100) UNIQUE NOT NULL,
                password VARCHAR(255) NOT NULL,
                full_name VARCHAR(100) NOT NULL,
                phone VARCHAR(20),
                role ENUM('admin', 'employee', 'customer') DEFAULT 'customer',
                address TEXT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            )");
            
            $conn->query("CREATE TABLE IF NOT EXISTS products (
                product_id INT PRIMARY KEY AUTO_INCREMENT,
                product_code VARCHAR(7) UNIQUE NOT NULL,
                name VARCHAR(200) NOT NULL,
                description TEXT,
                category VARCHAR(50) NOT NULL,
                price DECIMAL(10,2) NOT NULL,
                stock_quantity INT DEFAULT 0,
                image_url VARCHAR(255),
                is_active TINYINT(1) DEFAULT 1,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            )");
            
            $conn->query("CREATE TABLE IF NOT EXISTS orders (
                order_id INT PRIMARY KEY AUTO_INCREMENT,
                order_number VARCHAR(16) UNIQUE NOT NULL,
                user_id INT NOT NULL,
                order_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                delivery_type ENUM('standard', 'express') DEFAULT 'standard',
                delivery_address TEXT NOT NULL,
                payment_method ENUM('credit_card', 'cheque', 'vpp') NOT NULL,
                payment_status ENUM('pending', 'paid', 'failed', 'refunded') DEFAULT 'pending',
                order_status ENUM('pending', 'processing', 'shipped', 'delivered', 'cancelled', 'return_requested', 'returned') DEFAULT 'pending',
                total_amount DECIMAL(10,2) NOT NULL,
                notes TEXT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(user_id)
            )");
            
            $conn->query("CREATE TABLE IF NOT EXISTS order_items (
                order_item_id INT PRIMARY KEY AUTO_INCREMENT,
                order_id INT NOT NULL,
                product_id INT NOT NULL,
                quantity INT NOT NULL,
                unit_price DECIMAL(10,2) NOT NULL,
                subtotal DECIMAL(10,2) NOT NULL,
                FOREIGN KEY (order_id) REFERENCES orders(order_id),
                FOREIGN KEY (product_id) REFERENCES products(product_id)
            )");
            
            $conn->query("CREATE TABLE IF NOT EXISTS delivery (
                delivery_id INT PRIMARY KEY AUTO_INCREMENT,
                order_id INT NOT NULL UNIQUE,
                delivery_status ENUM('pending', 'in_transit', 'delivered', 'returned') DEFAULT 'pending',
                delivery_date DATETIME,
                tracking_number VARCHAR(50),
                delivery_partner VARCHAR(100),
                notes TEXT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (order_id) REFERENCES orders(order_id)
            )");
            
            $conn->query("CREATE TABLE IF NOT EXISTS feedback (
                feedback_id INT PRIMARY KEY AUTO_INCREMENT,
                user_id INT NOT NULL,
                order_id INT NOT NULL,
                rating INT,
                comment TEXT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(user_id),
                FOREIGN KEY (order_id) REFERENCES orders(order_id)
            )");
            
            $conn->query("CREATE TABLE IF NOT EXISTS cart (
                cart_id INT PRIMARY KEY AUTO_INCREMENT,
                session_id VARCHAR(100) NOT NULL,
                product_id INT NOT NULL,
                quantity INT DEFAULT 1,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (product_id) REFERENCES products(product_id)
            )");
            
            $result = $conn->query("SELECT COUNT(*) as cnt FROM users WHERE username = 'admin'");
            $row = $result->fetch_assoc();
            
            if ($row['cnt'] == 0) {
                $password = password_hash('admin123', PASSWORD_DEFAULT);
                $stmt = $conn->prepare("INSERT INTO users (username, email, password, full_name, phone, role) VALUES (?, ?, ?, ?, ?, ?)");
                $username = 'admin';
                $email = 'admin@artsshop.com';
                $full_name = 'System Admin';
                $phone = '1234567890';
                $role = 'admin';
                $stmt->bind_param("ssssss", $username, $email, $password, $full_name, $phone, $role);
                $stmt->execute();
                
                $username = 'employee1';
                $email = 'employee@artsshop.com';
                $full_name = 'John Employee';
                $phone = '1234567891';
                $role = 'employee';
                $stmt->bind_param("ssssss", $username, $email, $password, $full_name, $phone, $role);
                $stmt->execute();
                
                $stmt = $conn->prepare("INSERT INTO products (product_code, name, description, category, price, stock_quantity) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("isssdi", $product_code, $name, $description, $category, $price, $stock_quantity);
                
                $products = [
                    [1000001, 'Premium Greeting Card Set', 'Beautiful handcrafted greeting cards for all occasions. Set of 20 cards with envelopes.', 'Greeting Cards', 499.00, 100],
                    [1000002, 'Leather Handbag', 'Genuine leather handbag with multiple compartments. Stylish and durable.', 'Handbags', 2499.00, 25],
                    [1000003, 'Designer Wallet', 'Premium leather wallet with card slots and coin pocket.', 'Wallets', 899.00, 50],
                    [1000004, 'Collectible Doll', 'Handmade collectible doll with traditional attire. Limited edition.', 'Dolls', 1599.00, 15],
                    [1000005, 'A4 File Folder', 'Durable A4 file folder with label holder. Set of 10.', 'Files', 299.00, 200],
                    [1000006, 'Luxury Beauty Kit', 'Complete beauty care set with skincare and makeup products.', 'Beauty Products', 1899.00, 30],
                    [1000007, 'Gift Wrapping Set', 'Premium gift wrapping paper and ribbons. Festival collection.', 'Gift Items', 349.00, 80],
                    [1000008, 'Art Supply Kit', 'Professional art supplies for drawing and painting.', 'Gift Items', 1299.00, 40],
                    [1000009, 'Organizer File', 'Multi-pocket organizer file with tabs.', 'Files', 449.00, 120],
                    [1010010, 'Perfume Gift Set', 'Designer perfume gift set for women.', 'Beauty Products', 2199.00, 20],
                    [1010011, 'Photo Album', 'Premium leather photo album with 100 pages.', 'Gift Items', 799.00, 35],
                    [1010012, 'Cosmetic Bag', 'Elegant cosmetic bag with mirror.', 'Beauty Products', 599.00, 45]
                ];
                
                foreach ($products as $p) {
                    $product_code = $p[0];
                    $name = $p[1];
                    $description = $p[2];
                    $category = $p[3];
                    $price = $p[4];
                    $stock_quantity = $p[5];
                    $stmt->execute();
                }
            }
            
            $success = true;
            $message = "Database setup completed successfully!";
        } else {
            $message = "Error creating database: " . $conn->error;
        }
        $conn->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Setup - Arts Stationery Shop</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=Raleway:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Raleway', sans-serif; background: linear-gradient(135deg, #2C3E50 0%, #3498DB 100%); min-height: 100vh; display: flex; justify-content: center; align-items: center; }
        .setup-container { background: white; padding: 48px; border-radius: 12px; box-shadow: 0 20px 60px rgba(0,0,0,0.3); max-width: 500px; width: 90%; }
        h1 { font-family: 'Playfair Display', serif; color: #2C3E50; margin-bottom: 16px; font-size: 32px; }
        .subtitle { color: #7F8C8D; margin-bottom: 32px; line-height: 1.6; }
        .btn { background: #E74C3C; color: white; padding: 16px 32px; border: none; border-radius: 8px; font-size: 16px; font-weight: 600; cursor: pointer; width: 100%; transition: all 0.3s; }
        .btn:hover { background: #C0392B; transform: translateY(-2px); }
        .message { padding: 16px; border-radius: 8px; margin-bottom: 24px; }
        .success { background: #D4EDDA; color: #155724; border: 1px solid #C3E6CB; }
        .error { background: #F8D7DA; color: #721C24; border: 1px solid #F5C6CB; }
    </style>
</head>
<body>
    <div class="setup-container">
        <h1>Arts Stationery Shop</h1>
        <p class="subtitle">Welcome to the Arts Online Shopping System. This wizard will set up the database and required tables.</p>
        
        <?php if ($message): ?>
        <div class="message <?php echo $success ? 'success' : 'error'; ?>">
            <?php echo $message; ?>
        </div>
        <?php endif; ?>
        
        <?php if (!$success): ?>
        <form method="POST">
            <button type="submit" name="setup" class="btn">Setup Database</button>
        </form>
        <?php else: ?>
        <a href="index.php" class="btn" style="display:block;text-align:center;text-decoration:none;">Go to Home Page</a>
        <?php endif; ?>
    </div>
</body>
</html>
