<?php
// Database Configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'arts_shop');

// Site Configuration
define('SITE_NAME', 'Arts Stationery Shop');
define('SITE_URL', 'http://localhost/eproject');
define('ADMIN_EMAIL', 'admin@artsshop.com');

// Session Configuration
session_start();

// Database Connection
function getDBConnection() {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }
    return $conn;
}

// Check if database exists, if not redirect to setup
$conn = @getDBConnection();
if (!$conn) {
    header('Location: setup.php');
    exit;
}

// Helper Functions
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function isEmployee() {
    return isset($_SESSION['role']) && ($_SESSION['role'] === 'employee' || $_SESSION['role'] === 'admin');
}

function isCustomer() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'customer';
}

function redirectIfNotLoggedIn() {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}

function redirectIfNotAdmin() {
    redirectIfNotLoggedIn();
    if (!isAdmin()) {
        header('Location: index.php');
        exit;
    }
}

function redirectIfNotEmployee() {
    redirectIfNotLoggedIn();
    if (!isEmployee()) {
        header('Location: index.php');
        exit;
    }
}

function sanitize($data) {
    global $conn;
    if (is_array($data)) {
        return array_map('sanitize', $data);
    }
    return htmlspecialchars(strip_tags(trim($data)), ENT_QUOTES, 'UTF-8');
}

function generateProductCode() {
    return rand(1000000, 9999999);
}

function generateOrderNumber() {
    return date('Ymd') . str_pad(rand(1, 99999999), 8, '0', STR_PAD_LEFT);
}

function getCategories() {
    return ['Greeting Cards', 'Handbags', 'Wallets', 'Dolls', 'Files', 'Beauty Products', 'Gift Items'];
}

function getDeliveryTypes() {
    return [
        'standard' => 'Standard Delivery (5-7 days) - Free',
        'express' => 'Express Delivery (1-2 days) - ₹150'
    ];
}

function getPaymentMethods() {
    return [
        'credit_card' => 'Credit Card',
        'cheque' => 'Cheque',
        'vpp' => 'VPP (Cash on Delivery)'
    ];
}
?>
