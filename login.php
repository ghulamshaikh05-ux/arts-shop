<?php
require_once 'config.php';

if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}

$conn = getDBConnection();
$error = '';

if (isset($_POST['login'])) {
    $email = sanitize($_POST['email']);
    $password = $_POST['password'];
    
    $stmt = $conn->prepare("SELECT user_id, username, email, password, full_name, role FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        
        if (password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role'] = $user['role'];
            
            // Redirect based on role
            if ($user['role'] == 'admin') {
                header('Location: admin/');
            } elseif ($user['role'] == 'employee') {
                header('Location: employee/');
            } else {
                header('Location: dashboard.php');
            }
            exit;
        } else {
            $error = 'Invalid password';
        }
    } else {
        $error = 'Email not found';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Arts Stationery Shop</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=Raleway:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        :root {
            --primary: #2C3E50;
            --secondary: #E74C3C;
            --accent: #3498DB;
            --success: #27AE60;
            --bg: #ECF0F1;
            --white: #FFFFFF;
        }
        body {
            font-family: 'Raleway', sans-serif;
            background: linear-gradient(135deg, #2C3E50 0%, #3498DB 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }
        h1, h2, h3 { font-family: 'Playfair Display', serif; }
        
        .login-container {
            background: var(--white);
            padding: 48px;
            border-radius: 12px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            max-width: 450px;
            width: 100%;
        }
        
        .logo {
            text-align: center;
            margin-bottom: 32px;
        }
        .logo a {
            font-size: 36px;
            font-weight: 700;
            font-family: 'Playfair Display', serif;
            color: var(--primary);
            text-decoration: none;
        }
        .logo span { color: var(--secondary); }
        
        .login-container h2 {
            text-align: center;
            margin-bottom: 8px;
        }
        .subtitle {
            text-align: center;
            color: #7F8C8D;
            margin-bottom: 32px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
        }
        .form-group input {
            width: 100%;
            padding: 14px 16px;
            border: 2px solid var(--bg);
            border-radius: 8px;
            font-size: 14px;
            font-family: inherit;
            transition: border-color 0.3s;
        }
        .form-group input:focus {
            outline: none;
            border-color: var(--accent);
        }
        
        .options {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
            font-size: 14px;
        }
        .remember-me {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .forgot-password {
            color: var(--accent);
            text-decoration: none;
        }
        
        .btn {
            width: 100%;
            padding: 14px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }
        .btn-primary {
            background: var(--secondary);
            color: white;
        }
        .btn-primary:hover {
            background: #C0392B;
        }
        
        .error {
            background: #FDECE9;
            color: #721C24;
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
            border: 1px solid #F5C6CB;
        }
        
        .divider {
            display: flex;
            align-items: center;
            margin: 24px 0;
        }
        .divider::before, .divider::after {
            content: '';
            flex: 1;
            height: 1px;
            background: var(--bg);
        }
        .divider span {
            padding: 0 16px;
            color: #7F8C8D;
            font-size: 14px;
        }
        
        .register-link {
            text-align: center;
            margin-top: 24px;
            color: #7F8C8D;
        }
        .register-link a {
            color: var(--accent);
            text-decoration: none;
            font-weight: 600;
        }
        
        .demo-accounts {
            margin-top: 24px;
            padding: 16px;
            background: var(--bg);
            border-radius: 8px;
            font-size: 13px;
        }
        .demo-accounts h4 {
            margin-bottom: 8px;
            font-size: 14px;
        }
        .demo-accounts p {
            margin-bottom: 4px;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="logo">
            <a href="index.php">Arts <span>Shop</span></a>
        </div>
        
        <h2>Welcome Back</h2>
        <p class="subtitle">Login to your account</p>
        
        <?php if ($error): ?>
        <div class="error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" placeholder="Enter your email" required>
            </div>
            
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" placeholder="Enter your password" required>
            </div>
            
            <div class="options">
                <label class="remember-me">
                    <input type="checkbox" name="remember"> Remember me
                </label>
                <a href="forgot_password.php" class="forgot-password">Forgot password?</a>
            </div>
            
            <button type="submit" name="login" class="btn btn-primary">Login</button>
        </form>
        
        <div class="register-link">
            Don't have an account? <a href="register.php">Register now</a>
        </div>
        
        <div class="demo-accounts">
            <h4>Demo Accounts:</h4>
            <p><strong>Admin:</strong> admin@artsshop.com / admin123</p>
            <p><strong>Employee:</strong> employee@artsshop.com / admin123</p>
            <p><strong>Customer:</strong> Register a new account</p>
        </div>
    </div>
</body>
</html>
<?php $conn->close(); ?>
