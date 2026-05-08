<?php
$isLoggedIn = isLoggedIn();
$userName = $isLoggedIn ? $_SESSION['full_name'] : '';
?>
<header class="header">
    <div class="header-inner">
        <a href="index.php" class="logo">Arts <span>Shop</span></a>
        
        <nav class="nav">
            <a href="index.php">Home</a>
            <a href="products.php">Products</a>
            <?php if ($isLoggedIn): ?>
            <a href="dashboard.php">My Account</a>
            <?php endif; ?>
        </nav>
        
        <div class="header-actions">
            <div class="cart-icon" onclick="location.href='cart.php'">
                <i class="fas fa-shopping-cart"></i>
                <span class="cart-badge">0</span>
            </div>
            
            <?php if ($isLoggedIn): ?>
            <div class="user-menu" style="position: relative;">
                <button class="btn btn-outline" onclick="toggleUserMenu()">
                    <i class="fas fa-user"></i> <?php echo htmlspecialchars($userName); ?>
                </button>
                <div id="userDropdown" style="display: none; position: absolute; top: 100%; right: 0; background: white; border-radius: 6px; box-shadow: 0 4px 12px rgba(0,0,0,0.15); min-width: 180px; z-index: 100;">
                    <a href="dashboard.php" style="display: block; padding: 12px 16px; color: #2C3E50; text-decoration: none;"><i class="fas fa-user"></i> My Account</a>
                    <a href="orders.php" style="display: block; padding: 12px 16px; color: #2C3E50; text-decoration: none;"><i class="fas fa-box"></i> My Orders</a>
                    <hr style="margin: 4px 0; border: none; border-top: 1px solid #eee;">
                    <a href="logout.php" style="display: block; padding: 12px 16px; color: #E74C3C; text-decoration: none;"><i class="fas fa-sign-out-alt"></i> Logout</a>
                </div>
            </div>
            <?php else: ?>
            <a href="login.php" class="btn btn-outline">Login</a>
            <a href="register.php" class="btn btn-primary">Register</a>
            <?php endif; ?>
        </div>
    </div>
</header>

<script>
function toggleUserMenu() {
    const dropdown = document.getElementById('userDropdown');
    dropdown.style.display = dropdown.style.display === 'none' ? 'block' : 'none';
}

// Close dropdown when clicking outside
document.addEventListener('click', function(e) {
    if (!e.target.closest('.user-menu')) {
        const dropdown = document.getElementById('userDropdown');
        if (dropdown) dropdown.style.display = 'none';
    }
});
</script>
