<?php
// Check database users
require_once 'config.php';

$conn = getDBConnection();

echo "<h2>Database Check</h2>";

// Check users table
$result = $conn->query("SHOW TABLES LIKE 'users'");
if ($result->num_rows == 0) {
    echo "Users table does NOT exist! Run setup.php first.<br>";
} else {
    echo "Users table exists.<br>";
    
    // Check users
    $users = $conn->query("SELECT user_id, username, email, role FROM users");
    echo "<h3>Users in database:</h3>";
    if ($users->num_rows > 0) {
        while ($user = $users->fetch_assoc()) {
            echo "- " . $user['email'] . " (" . $user['role'] . ")<br>";
        }
    } else {
        echo "No users found. Run setup.php to create default users.<br>";
    }
}

$conn->close();
?>
<br>
<a href="setup.php">Run Setup</a> | 
<a href="fix_admin.php">Fix Admin User</a> | 
<a href="login.php">Login</a>
