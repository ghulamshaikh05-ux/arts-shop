<?php
// Quick fix script to add admin user
require_once 'config.php';

$conn = getDBConnection();

// Generate password hash for 'admin123'
$password = password_hash('admin123', PASSWORD_DEFAULT);

// Check if admin already exists
$check = $conn->prepare("SELECT user_id FROM users WHERE email = ?");
$email = 'admin@artsshop.com';
$check->bind_param("s", $email);
$check->execute();
$result = $check->get_result();

if ($result->num_rows > 0) {
    echo "Admin user already exists!<br>";
} else {
    // Insert admin user
    $stmt = $conn->prepare("INSERT INTO users (username, email, password, full_name, phone, role) VALUES (?, ?, ?, ?, ?, ?)");
    $username = 'admin';
    $full_name = 'System Admin';
    $phone = '1234567890';
    $role = 'admin';
    $stmt->bind_param("ssssss", $username, $email, $password, $full_name, $phone, $role);
    
    if ($stmt->execute()) {
        echo "Admin user created successfully!<br>";
        echo "Email: admin@artsshop.com<br>";
        echo "Password: admin123<br>";
    } else {
        echo "Error: " . $conn->error . "<br>";
    }
}

// Check if employee already exists
$email2 = 'employee@artsshop.com';
$check2 = $conn->prepare("SELECT user_id FROM users WHERE email = ?");
$check2->bind_param("s", $email2);
$check2->execute();
$result2 = $check2->get_result();

if ($result2->num_rows > 0) {
    echo "Employee user already exists!<br>";
} else {
    // Insert employee user
    $stmt2 = $conn->prepare("INSERT INTO users (username, email, password, full_name, phone, role) VALUES (?, ?, ?, ?, ?, ?)");
    $username2 = 'employee1';
    $password2 = password_hash('admin123', PASSWORD_DEFAULT);
    $full_name2 = 'John Employee';
    $phone2 = '1234567891';
    $role2 = 'employee';
    $stmt2->bind_param("ssssss", $username2, $email2, $password2, $full_name2, $phone2, $role2);
    
    if ($stmt2->execute()) {
        echo "Employee user created successfully!<br>";
        echo "Email: employee@artsshop.com<br>";
        echo "Password: admin123<br>";
    } else {
        echo "Error: " . $conn->error . "<br>";
    }
}

// Show all users
echo "<br>All users in database:<br>";
$users = $conn->query("SELECT user_id, username, email, role FROM users");
while ($user = $users->fetch_assoc()) {
    echo "- " . $user['email'] . " (" . $user['role'] . ")<br>";
}

$conn->close();
?>

<a href="login.php">Go to Login</a>
