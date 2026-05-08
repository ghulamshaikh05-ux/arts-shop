<?php
require_once '../config.php';
redirectIfNotAdmin();

$conn = getDBConnection();
$message = '';

// Handle add/edit product
if (isset($_POST['save_product'])) {
    $product_id = isset($_POST['product_id']) ? intval($_POST['product_id']) : 0;
    $name = sanitize($_POST['name']);
    $description = sanitize($_POST['description']);
    $category = sanitize($_POST['category']);
    $price = floatval($_POST['price']);
$stock_quantity = intval($_POST['stock_quantity']);
    
    $image_url = null;
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $allowed_types = ['image/jpeg', 'image/png', 'image/webp'];
        $max_size = 5 * 1024 * 1024; // 5MB
        
        if ($_FILES['image']['size'] > $max_size) {
            $message = 'Image too large. Max 5MB.';
        } elseif (!in_array($_FILES['image']['type'], $allowed_types)) {
            $message = 'Invalid image type. Only JPG, PNG, WebP allowed.';
        } else {
            // Use existing product_code when editing; otherwise generate a new one
            $product_code = $product_id > 0 ? (isset($edit_product['product_code']) ? $edit_product['product_code'] : generateProductCode()) : generateProductCode();
            $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
            $image_filename = strtolower($product_code . '_' . time() . '.' . $ext);
            $upload_path = '../img/' . $image_filename;
            
            if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
                $image_url = $image_filename;
                // Delete old image if editing and new uploaded
                if ($product_id > 0 && $edit_product['image_url'] && file_exists('../img/' . $edit_product['image_url'])) {
                    unlink('../img/' . $edit_product['image_url']);
                }
                $message = $product_id > 0 ? 'Product updated with new image!' : 'Product added with image!';
            } else {
                $message = 'Failed to upload image.';
            }
        }
    } elseif ($product_id > 0) {
        // Keep existing image for edit if no new upload
        $image_url = $edit_product['image_url'];
    }
    
    if ($product_id > 0) {
        $stmt = $conn->prepare("UPDATE products SET name = ?, description = ?, category = ?, price = ?, stock_quantity = ?, image_url = ? WHERE product_id = ?");
        $stmt->bind_param("sssdiss", $name, $description, $category, $price, $stock_quantity, $image_url, $product_id);
        $message = 'Product updated successfully!';
    } else {
        $product_code = (string) generateProductCode();
        $stmt = $conn->prepare("INSERT INTO products (product_code, name, description, category, price, stock_quantity, image_url) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssdiss", $product_code, $name, $description, $category, $price, $stock_quantity, $image_url);
        $message = 'Product added successfully!';
    }
    $stmt->execute();
}

// Handle delete product
if (isset($_GET['delete'])) {
    $product_id = intval($_GET['delete']);
    $stmt = $conn->prepare("UPDATE products SET is_active = 0 WHERE product_id = ?");
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $message = 'Product deleted successfully!';
}

// Get products
$filter = isset($_GET['filter']) ? $_GET['filter'] : '';
$where = "WHERE is_active = 1";
if ($filter == 'low') {
    $where .= " AND stock_quantity < 10";
}

$result = $conn->query("SELECT * FROM products $where ORDER BY product_id DESC");
$products = [];
while ($row = $result->fetch_assoc()) {
    $products[] = $row;
}

// Get product for editing
$edit_product = null;
if (isset($_GET['edit'])) {
    $product_id = intval($_GET['edit']);
    $stmt = $conn->prepare("SELECT * FROM products WHERE product_id = ?");
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $edit_product = $result->fetch_assoc();
}




?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Products - Arts Stationery Shop</title>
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
        }
        .message.success {
            background: #D4EDDA;
            color: #155724;
        }
        
        .content-grid {
            display: grid;
            grid-template-columns: 1fr 400px;
            gap: 24px;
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
        
        .actions {
            display: flex;
            gap: 8px;
        }
        .btn-sm {
            padding: 6px 12px;
            font-size: 12px;
        }
        
        @media (max-width: 1024px) {
            .content-grid { grid-template-columns: 1fr; }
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
            <li><a href="products.php" class="active"><i class="fas fa-box"></i> Products</a></li>
            <li><a href="orders.php"><i class="fas fa-shopping-cart"></i> Orders</a></li>
            <li><a href="customers.php"><i class="fas fa-users"></i> Customers</a></li>
            <li><a href="employees.php"><i class="fas fa-user-tie"></i> Employees</a></li>
            <li><a href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
        </ul>
    </aside>
    
    <main class="main">
        <div class="header">
            <h1>Manage Products</h1>
        </div>
        
        <?php if ($message): ?>
        <div class="message success"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <div class="content-grid">
            <div class="card">
                <div class="card-header">
                    <h3>All Products</h3>
                </div>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Image</th>
                            <th>Code</th>
                            <th>Name</th>
                            <th>Category</th>
                            <th>Price</th>
                            <th>Stock</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($products as $product): ?>
                        <tr>
                            <td>
                                <?php if ($product['image_url']): ?>
                                    <img src="../img/<?php echo htmlspecialchars($product['image_url']); ?>" width="50" style="border-radius: 4px;" onerror="this.outerHTML='<span style=\\'color:#7F8C8D;font-style:italic;\\'>No image</span>'">
                                <?php else: ?>
                                    <span style="color:#7F8C8D;font-style:italic;">No image</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo $product['product_code']; ?></td>
                            <td><?php echo htmlspecialchars($product['name']); ?></td>
                            <td><?php echo htmlspecialchars($product['category']); ?></td>
                            <td>₹<?php echo number_format($product['price'], 2); ?></td>
                            <td style="<?php echo $product['stock_quantity'] < 10 ? 'color: var(--warning); font-weight: 600;' : ''; ?>"><?php echo $product['stock_quantity']; ?></td>
                            <td>
                                <div class="actions">
                                    <a href="?edit=<?php echo $product['product_id']; ?>" class="btn btn-sm btn-accent">Edit</a>
                                    <a href="?delete=<?php echo $product['product_id']; ?>" class="btn btn-sm btn-outline" onclick="return confirm('Delete this product?')">Delete</a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <h3><?php echo $edit_product ? 'Edit Product' : 'Add New Product'; ?></h3>
                </div>
<form method="POST" enctype="multipart/form-data">
                    <?php if ($edit_product): ?>
                    <input type="hidden" name="product_id" value="<?php echo $edit_product['product_id']; ?>">
                    <?php endif; ?>
                    
                    <div class="form-group">
                        <label>Product Name</label>
                        <input type="text" name="name" value="<?php echo $edit_product ? htmlspecialchars($edit_product['name']) : ''; ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Description</label>
                        <textarea name="description" rows="3"><?php echo $edit_product ? htmlspecialchars($edit_product['description']) : ''; ?></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label>Category</label>
                        <select name="category" required>
                            <?php foreach (getCategories() as $cat): ?>
                            <option value="<?php echo $cat; ?>" <?php echo $edit_product && $edit_product['category'] == $cat ? 'selected' : ''; ?>><?php echo $cat; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Price (₹)</label>
                        <input type="number" name="price" step="0.01" value="<?php echo $edit_product ? $edit_product['price'] : ''; ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Stock Quantity</label>
                        <input type="number" name="stock_quantity" value="<?php echo $edit_product ? $edit_product['stock_quantity'] : ''; ?>" required>
                    </div>

                    <div class="form-group">
                        <label>Product Image <?php echo !$edit_product ? '(Required)' : '(Optional - leave blank to keep current)'; ?></label>
                        <input type="file" name="image" accept="image/jpeg,image/png,image/webp" <?php echo !$edit_product ? 'required' : ''; ?>>
                        <?php if ($edit_product && $edit_product['image_url']): ?>
                        <p style="margin-top: 8px; font-size: 14px; color: var(--text-light);">
                            Current: <img src="../img/<?php echo htmlspecialchars($edit_product['image_url']); ?>" width="100" style="vertical-align: middle;">
                        </p>
                        <?php endif; ?>
                    </div>
                    
                    <button type="submit" name="save_product" class="btn btn-primary" style="width: 100%;">

                        <?php echo $edit_product ? 'Update Product' : 'Add Product'; ?>
                    </button>
                    
                    <?php if ($edit_product): ?>
                    <a href="products.php" class="btn btn-outline" style="display: block; text-align: center; margin-top: 12px;">Cancel</a>
                    <?php endif; ?>
                </form>
            </div>
        </div>
    </main>
</body>
</html>
<?php $conn->close(); ?>
