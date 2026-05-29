<?php
// store_keeper_login.php - Store Keeper login page
require_once __DIR__ . '/config.php';
session_start();

// If already logged in as store keeper, redirect to dashboard
if (isset($_SESSION['store_keeper_logged_in']) && $_SESSION['store_keeper_logged_in'] === true) {
    header("Location: store_keeper_dashboard.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    if (empty($username) || empty($password)) {
        $error = "Please enter username and password";
    } else {
        $stmt = $db->prepare("SELECT * FROM store_keepers WHERE (username = ? OR email = ?) AND status = 'active'");
        $stmt->execute([$username, $username]);
        $store_keeper = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($store_keeper && password_verify($password, $store_keeper['password'])) {
            $_SESSION['store_keeper_id'] = $store_keeper['id'];
            $_SESSION['store_keeper_name'] = $store_keeper['full_name'];
            $_SESSION['store_keeper_email'] = $store_keeper['email'];
            $_SESSION['store_keeper_username'] = $store_keeper['username'];
            $_SESSION['store_keeper_logged_in'] = true;
            $_SESSION['user_type'] = 'store_keeper';
            
            header("Location: store_keeper_dashboard.php");
            exit();
        } else {
            $error = "Invalid username or password";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>🎓 Store Keeper Login - Gown Management System</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }
        .login-container {
            background: white;
            border-radius: 10px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.2);
            width: 100%;
            max-width: 450px;
            padding: 40px;
        }
        .brand { text-align: center; margin-bottom: 30px; }
        .brand h1 { color: #11998e; font-size: 28px; }
        .brand p { color: #666; font-size: 14px; margin-top: 5px; }
        h2 { text-align: center; color: #333; margin-bottom: 10px; }
        .form-group { margin-bottom: 20px; }
        label { display: block; margin-bottom: 8px; color: #555; font-weight: 500; }
        input { width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 5px; font-size: 16px; }
        button {
            width: 100%;
            padding: 12px;
            background: linear-gradient(135deg, #11998e, #38ef7d);
            color: white;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
        }
        button:hover { transform: translateY(-2px); opacity: 0.9; }
        .error { background: #f8d7da; color: #721c24; padding: 12px; border-radius: 5px; margin-bottom: 20px; }
        .back-link { text-align: center; margin-top: 20px; }
        .back-link a { color: #11998e; text-decoration: none; font-weight: bold; }
        .user-type { text-align: center; margin-top: 10px; font-size: 12px; color: #888; }
    </style>
</head>
<body>
<div class="login-container">
    <div class="brand">
        <h1>🎓 Store Keeper Login</h1>
        <p>Graduation Gowns Management System</p>
    </div>
    
    <?php if ($error): ?>
        <div class="error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    
    <form method="POST">
        <div class="form-group">
            <label>Username or Email</label>
            <input type="text" name="username" required placeholder="Enter your username or email">
        </div>
        <div class="form-group">
            <label>Password</label>
            <input type="password" name="password" required placeholder="Enter your password">
        </div>
        <button type="submit" name="login">Login</button>
    </form>
    
    <div class="back-link">
        <a href="login.php">← Back to Admin Login</a> | 
        <a href="customer_login.php">Customer Login</a>
    </div>
    <div class="user-type">Store Keeper Access Only</div>
</div>
</body>
</html>