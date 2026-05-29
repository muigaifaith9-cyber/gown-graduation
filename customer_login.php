<?php
// customer_login.php - Customer login page with back button
require_once __DIR__ . '/config.php';
session_start();

$database = new Database();
$db = $database->getConnection();

$error = '';
$success = isset($_GET['registered']) ? 'Registration successful! Please login.' : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    if (empty($email) || empty($password)) {
        $error = "Please enter email and password";
    } else {
        $stmt = $db->prepare("SELECT * FROM customers WHERE email = ? AND status = 'active'");
        $stmt->execute([$email]);
        $customer = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($customer && password_verify($password, $customer['password'])) {
            $_SESSION['customer_id'] = $customer['id'];
            $_SESSION['customer_name'] = $customer['first_name'] . ' ' . $customer['last_name'];
            $_SESSION['customer_email'] = $customer['email'];
            $_SESSION['customer_logged_in'] = true;
            header("Location: customer_dashboard.php");
            exit();
        } else {
            $error = "Invalid email or password";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>🎓 Customer Login - Gown Rental</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            background: url('gown.png') no-repeat center center fixed;
            background-size: cover;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
            position: relative;
        }
        
        /* Dark overlay for better readability */
        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            z-index: 0;
        }
        
        .login-container { 
            background: rgba(255, 255, 255, 0.95);
            border-radius: 10px; 
            box-shadow: 0 15px 35px rgba(0,0,0,0.2); 
            width: 100%; 
            max-width: 450px; 
            padding: 40px; 
            position: relative;
            z-index: 1;
            backdrop-filter: blur(2px);
        }
        
        .back-link { 
            display: inline-block; 
            margin-bottom: 20px; 
            color: #667eea; 
            text-decoration: none; 
            font-size: 14px; 
            font-weight: 500; 
        }
        
        .back-link:hover { text-decoration: underline; }
        
        h2 { text-align: center; color: #333; margin-bottom: 10px; }
        
        .subtitle { text-align: center; color: #666; margin-bottom: 30px; }
        
        .form-group { margin-bottom: 20px; }
        
        label { display: block; margin-bottom: 8px; color: #555; font-weight: 500; }
        
        input { 
            width: 100%; 
            padding: 12px; 
            border: 1px solid #ddd; 
            border-radius: 5px; 
            font-size: 16px; 
        }
        
        input:focus {
            outline: none;
            border-color: #667eea;
        }
        
        button { 
            width: 100%; 
            padding: 12px; 
            background: linear-gradient(135deg, #667eea, #764ba2); 
            color: white; 
            border: none; 
            border-radius: 5px; 
            font-size: 16px; 
            font-weight: bold; 
            cursor: pointer; 
            transition: transform 0.3s;
        }
        
        button:hover { 
            transform: translateY(-2px); 
            opacity: 0.9;
        }
        
        .error { 
            background: #f8d7da; 
            color: #721c24; 
            padding: 12px; 
            border-radius: 5px; 
            margin-bottom: 20px; 
        }
        
        .success { 
            background: #d4edda; 
            color: #155724; 
            padding: 12px; 
            border-radius: 5px; 
            margin-bottom: 20px; 
        }
        
        .register-link { 
            text-align: center; 
            margin-top: 20px; 
        }
        
        .register-link a { 
            color: #667eea; 
            text-decoration: none; 
            font-weight: bold; 
        }
        
        .register-link a:hover {
            text-decoration: underline;
        }
        
        .brand { 
            text-align: center; 
            margin-bottom: 20px; 
        }
        
        .brand h1 { 
            color: #667eea; 
            font-size: 24px; 
        }
        
        /* Store Keeper Login Link */
        .store-link {
            text-align: center;
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid #eee;
        }
        
        .store-link a {
            color: #888;
            text-decoration: none;
            font-size: 13px;
        }
        
        .store-link a:hover {
            color: #667eea;
        }
        
        @media (max-width: 520px) {
            .login-container {
                padding: 30px 20px;
                max-width: 95%;
            }
            .brand h1 {
                font-size: 20px;
            }
            h2 {
                font-size: 22px;
            }
        }
    </style>
</head>
<body>
<div class="login-container">
    <!-- Back Button to Admin Login -->
    <a href="login.php" class="back-link">← Back to Admin Login</a>
    
    <div class="brand"><h1>🎓 Graduation Gowns Ordering and Clearance</h1></div>
    <h2>Customer Login</h2>
    <div class="subtitle">Access your account</div>
    
    <?php if ($error): ?><div class="error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <?php if ($success): ?><div class="success"><?= htmlspecialchars($success) ?></div><?php endif; ?>
    
    <form method="POST">
        <div class="form-group"><label>Email</label><input type="email" name="email" required placeholder="your@email.com"></div>
        <div class="form-group"><label>Password</label><input type="password" name="password" required placeholder="••••••"></div>
        <button type="submit" name="login">Login</button>
    </form>
    
    <div class="register-link">Don't have an account? <a href="customer_register.php">Register here</a></div>
    <div class="register-link"><a href="login.php">Admin Login</a></div>
    
    <div class="store-link">
        <a href="store_keeper_login.php">🔑 Store Keeper Login</a>
    </div>
</div>
</body>
</html>