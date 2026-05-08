<?php
require_once 'config.php';

header('Content-Type: application/json');

$action = isset($_GET['action']) ? $_GET['action'] : '';
$conn = getDBConnection();

session_start();

switch ($action) {
    case 'addToCart':
        $product_id = isset($_GET['product_id']) ? intval($_GET['product_id']) : 0;
        $quantity = isset($_GET['quantity']) ? intval($_GET['quantity']) : 1;
        
        if ($product_id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid product']);
            exit;
        }
        
        // Check if product exists and has stock
        $stmt = $conn->prepare("SELECT product_id, stock_quantity FROM products WHERE product_id = ? AND is_active = 1");
        $stmt->bind_param("i", $product_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows == 0) {
            echo json_encode(['success' => false, 'message' => 'Product not found']);
            exit;
        }
        
        $product = $result->fetch_assoc();
        if ($product['stock_quantity'] < $quantity) {
            echo json_encode(['success' => false, 'message' => 'Insufficient stock']);
            exit;
        }
        
        // Get or create session ID
        // Ensure sessions are started before using session_id()
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        $session_id = session_id();

        
        // Check if item already in cart
        $stmt = $conn->prepare("SELECT cart_id, quantity FROM cart WHERE session_id = ? AND product_id = ?");
        $stmt->bind_param("si", $session_id, $product_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $cart_item = $result->fetch_assoc();
            $new_quantity = $cart_item['quantity'] + $quantity;
            
            if ($new_quantity > $product['stock_quantity']) {
                echo json_encode(['success' => false, 'message' => 'Insufficient stock']);
                exit;
            }
            
            $stmt = $conn->prepare("UPDATE cart SET quantity = ? WHERE cart_id = ?");
            $stmt->bind_param("ii", $new_quantity, $cart_item['cart_id']);
            $stmt->execute();
        } else {
            $stmt = $conn->prepare("INSERT INTO cart (session_id, product_id, quantity) VALUES (?, ?, ?)");
            $stmt->bind_param("sii", $session_id, $product_id, $quantity);
            $stmt->execute();
        }
        
        echo json_encode(['success' => true, 'message' => 'Added to cart']);
        break;
        
    case 'getCartCount':
        $session_id = session_id();
        $stmt = $conn->prepare("SELECT SUM(quantity) as count FROM cart WHERE session_id = ?");
        $stmt->bind_param("s", $session_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        
        echo json_encode(['count' => intval($row['count'] ?: 0)]);
        break;
        
    case 'getCartItems':
        $session_id = session_id();
        $stmt = $conn->prepare("SELECT c.cart_id, c.product_id, c.quantity, p.name, p.price, p.product_code, p.image_url, p.stock_quantity
            FROM cart c 
            JOIN products p ON c.product_id = p.product_id 
            WHERE c.session_id = ?");
        $stmt->bind_param("s", $session_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $items = [];
        while ($row = $result->fetch_assoc()) {
            $items[] = $row;
        }
        
        echo json_encode(['items' => $items]);
        break;
        
    case 'updateCartQuantity':
        $cart_id = isset($_GET['cart_id']) ? intval($_GET['cart_id']) : 0;
        $quantity = isset($_GET['quantity']) ? intval($_GET['quantity']) : 0;
        
        if ($cart_id <= 0 || $quantity < 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
            exit;
        }
        
        $session_id = session_id();
        
        if ($quantity == 0) {
            $stmt = $conn->prepare("DELETE FROM cart WHERE cart_id = ? AND session_id = ?");
            $stmt->bind_param("is", $cart_id, $session_id);
            $stmt->execute();
        } else {
            // Check stock
            $stmt = $conn->prepare("SELECT p.stock_quantity FROM cart c JOIN products p ON c.product_id = p.product_id WHERE c.cart_id = ?");
            $stmt->bind_param("i", $cart_id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows == 0) {
                echo json_encode(['success' => false, 'message' => 'Cart item not found']);
                exit;
            }
            
            $product = $result->fetch_assoc();
            if ($quantity > $product['stock_quantity']) {
                echo json_encode(['success' => false, 'message' => 'Insufficient stock']);
                exit;
            }
            
            $stmt = $conn->prepare("UPDATE cart SET quantity = ? WHERE cart_id = ? AND session_id = ?");
            $stmt->bind_param("iis", $quantity, $cart_id, $session_id);
            $stmt->execute();
        }
        
        echo json_encode(['success' => true, 'message' => 'Cart updated']);
        break;
        
    case 'removeFromCart':
        $cart_id = isset($_GET['cart_id']) ? intval($_GET['cart_id']) : 0;
        
        if ($cart_id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid cart item']);
            exit;
        }
        
        $session_id = session_id();
        $stmt = $conn->prepare("DELETE FROM cart WHERE cart_id = ? AND session_id = ?");
        $stmt->bind_param("is", $cart_id, $session_id);
        $stmt->execute();
        
        echo json_encode(['success' => true, 'message' => 'Item removed']);
        break;
        
    case 'searchProducts':
        $search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
        
        $stmt = $conn->prepare("SELECT product_id, product_code, name, category, price, stock_quantity FROM products 
            WHERE is_active = 1 AND (name LIKE ? OR product_code LIKE ? OR category LIKE ?) 
            ORDER BY name ASC LIMIT 20");
        $search_term = "%$search%";
        $stmt->bind_param("sss", $search_term, $search_term, $search_term);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $products = [];
        while ($row = $result->fetch_assoc()) {
            $products[] = $row;
        }
        
        echo json_encode(['products' => $products]);
        break;
        
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
}

$conn->close();
?>
