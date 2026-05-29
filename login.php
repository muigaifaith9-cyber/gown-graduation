<?php
// login.php - Combined login for Customers and Admins/Moderators
require_once __DIR__ . '/config.php';
session_start();

// If already logged in, redirect to appropriate dashboard
if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
    if ($_SESSION['user_type'] === 'admin') {
        header("Location: index.php");
    } else {
        header("Location: customer_dashboard.php");
    }
    exit();
}

$database = new Database();
$db = $database->getConnection();

$error = '';
$success = isset($_GET['registered']) ? 'Registration successful! Please login.' : '';
$success = isset($_GET['reset']) ? 'Password reset successful! Please login with your new password.' : $success;

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    
    $user_type = $_POST['user_type']; // 'customer' or 'admin'
    $username_or_email = trim($_POST['username_or_email']);
    $password = $_POST['password'];
    $remember = isset($_POST['remember']) ? true : false;
    
    if (empty($username_or_email) || empty($password)) {
        $error = "Please enter username/email and password";
    } else {
        try {
            if ($user_type === 'admin') {
                // Authenticate against admins table
                $query = "SELECT * FROM admins WHERE (username = :credential OR email = :credential) AND status = 'active'";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':credential', $username_or_email);
                $stmt->execute();
                
                if ($stmt->rowCount() > 0) {
                    $user = $stmt->fetch(PDO::FETCH_ASSOC);
                    if (password_verify($password, $user['password'])) {
                        $_SESSION['user_id'] = $user['id'];
                        $_SESSION['username'] = $user['username'];
                        $_SESSION['full_name'] = $user['full_name'];
                        $_SESSION['user_email'] = $user['email'];
                        $_SESSION['user_role'] = $user['role'];
                        $_SESSION['user_type'] = 'admin';
                        $_SESSION['logged_in'] = true;
                        
                        if ($remember) {
                            $token = bin2hex(random_bytes(32));
                            setcookie('remember_token', $token, time() + (86400 * 30), "/");
                            $update_query = "UPDATE admins SET remember_token = :token WHERE id = :id";
                            $update_stmt = $db->prepare($update_query);
                            $update_stmt->bindParam(':token', $token);
                            $update_stmt->bindParam(':id', $user['id']);
                            $update_stmt->execute();
                        }
                        
                        header("Location: index.php");
                        exit();
                    } else {
                        $error = "Invalid password!";
                    }
                } else {
                    $error = "Admin user not found or account inactive!";
                }
            } 
            else { // customer login (default, placed first in dropdown)
                $query = "SELECT * FROM customers WHERE email = :email AND status = 'active'";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':email', $username_or_email);
                $stmt->execute();
                
                if ($stmt->rowCount() > 0) {
                    $user = $stmt->fetch(PDO::FETCH_ASSOC);
                    if (isset($user['password']) && password_verify($password, $user['password'])) {
                        $_SESSION['customer_id'] = $user['id'];
                        $_SESSION['customer_name'] = $user['first_name'] . ' ' . $user['last_name'];
                        $_SESSION['customer_email'] = $user['email'];
                        $_SESSION['user_type'] = 'customer';
                        $_SESSION['logged_in'] = true;
                        
                        header("Location: customer_dashboard.php");
                        exit();
                    } else {
                        $error = "Invalid password!";
                    }
                } else {
                    $error = "Customer not found or account inactive!";
                }
            }
        } catch (PDOException $e) {
            $error = "Login failed: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>🎓 Login - Gown Management System</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            background: url('cap.png') no-repeat center center fixed;
            background-size: cover;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
            position: relative;
        }
        
        /* Dark overlay for better text readability */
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
        
        /* Glassmorphism effect for the container */
        .login-container {
            background: rgba(255, 255, 255, 0.2);
            backdrop-filter: blur(15px);
            border-radius: 20px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.2);
            width: 100%;
            max-width: 480px;
            padding: 40px;
            border: 1px solid rgba(255, 255, 255, 0.3);
            transition: transform 0.3s ease;
            position: relative;
            z-index: 1;
        }
        
        .login-container:hover {
            transform: translateY(-5px);
        }
        
        h2 {
            text-align: center;
            color: #fff;
            margin-bottom: 10px;
            font-size: 28px;
            text-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .subtitle {
            text-align: center;
            color: rgba(255, 255, 255, 0.9);
            margin-bottom: 30px;
            font-size: 14px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        label {
            display: block;
            margin-bottom: 8px;
            color: #fff;
            font-weight: 500;
            text-shadow: 0 1px 2px rgba(0,0,0,0.1);
        }
        
        input, select {
            width: 100%;
            padding: 12px;
            background: rgba(255, 255, 255, 0.25);
            border: 1px solid rgba(255, 255, 255, 0.4);
            border-radius: 12px;
            font-size: 16px;
            color: #fff;
            transition: all 0.3s ease;
            backdrop-filter: blur(5px);
        }
        
        input::placeholder {
            color: rgba(255, 255, 255, 0.7);
        }
        
        select option {
            background: rgba(0, 0, 0, 0.7);
            color: #fff;
        }
        
        input:focus, select:focus {
            outline: none;
            border-color: #fff;
            background: rgba(255, 255, 255, 0.35);
            box-shadow: 0 0 12px rgba(255, 255, 255, 0.3);
        }
        
        .checkbox-group {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 20px;
            color: #fff;
        }
        
        .checkbox-group label {
            margin-bottom: 0;
            margin-left: 8px;
            cursor: pointer;
            font-weight: normal;
        }
        
        .checkbox-group input {
            width: auto;
            cursor: pointer;
            accent-color: #667eea;
        }
        
        button {
            width: 100%;
            padding: 12px;
            background: rgba(255, 255, 255, 0.3);
            backdrop-filter: blur(5px);
            color: white;
            border: 1px solid rgba(255, 255, 255, 0.5);
            border-radius: 12px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s ease;
            text-shadow: 0 1px 2px rgba(0,0,0,0.2);
        }
        
        button:hover {
            background: rgba(255, 255, 255, 0.45);
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.2);
        }
        
        .error {
            background: rgba(248, 215, 218, 0.9);
            backdrop-filter: blur(4px);
            color: #721c24;
            padding: 12px;
            border-radius: 12px;
            margin-bottom: 20px;
            border-left: 4px solid #f5c6cb;
        }
        
        .success {
            background: rgba(212, 237, 218, 0.9);
            backdrop-filter: blur(4px);
            color: #155724;
            padding: 12px;
            border-radius: 12px;
            margin-bottom: 20px;
            border-left: 4px solid #c3e6cb;
        }
        
        .register-link {
            text-align: center;
            margin-top: 25px;
            padding-top: 20px;
            border-top: 1px solid rgba(255, 255, 255, 0.3);
        }
        
        .register-link a, .forgot-link a {
            color: #fff;
            text-decoration: none;
            font-weight: bold;
            text-shadow: 0 1px 2px rgba(0,0,0,0.2);
            transition: all 0.2s;
        }
        
        .register-link a:hover, .forgot-link a:hover {
            text-decoration: underline;
            color: #f0f0f0;
        }
        
        .forgot-link {
            text-align: right;
            margin-bottom: 20px;
        }
        
        .brand {
            text-align: center;
            margin-bottom: 20px;
        }
        
        .brand h1 {
            color: #fff;
            font-size: 28px;
            text-shadow: 0 2px 6px rgba(0,0,0,0.2);
            letter-spacing: 1px;
        }
        
        .role-selector {
            margin-bottom: 15px;
        }
        
        /* Responsive adjustments */
        @media (max-width: 520px) {
            .login-container {
                padding: 30px 20px;
                max-width: 95%;
            }
            h2 {
                font-size: 24px;
            }
            .brand h1 {
                font-size: 22px;
            }
        }
        
        /* Additional glassmorphism glow effect */
        .login-container::before {
            content: '';
            position: absolute;
            top: -2px;
            left: -2px;
            right: -2px;
            bottom: -2px;
            background: linear-gradient(45deg, rgba(255,255,255,0.3), rgba(255,255,255,0));
            border-radius: 22px;
            z-index: -1;
            pointer-events: none;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="brand">
            <h1>🎓 Gown Management System</h1>
        </div>
        <h2>Welcome Back</h2>
        <div class="subtitle">Login to access your account</div>
        
        <?php if ($error): ?>
            <div class="error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <div class="form-group role-selector">
                <label>Login as:</label>
                <select name="user_type" required>
                    <option value="customer" selected>👤 Customer</option>
                    <option value="admin">👑 Admin / Moderator</option>
                </select>
            </div>
            
            <div class="form-group">
                <label>Username or Email</label>
                <input type="text" name="username_or_email" required 
                       value="<?php echo isset($_POST['username_or_email']) ? htmlspecialchars($_POST['username_or_email']) : ''; ?>"
                       placeholder="Enter your username or email">
            </div>
            
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" required placeholder="Enter your password">
            </div>
            
            <div class="checkbox-group">
                <div>
                    <input type="checkbox" name="remember" id="remember">
                    <label for="remember">Remember me</label>
                </div>
                <div class="forgot-link">
                    <a href="forgot_password.php">Forgot Password?</a>
                </div>
            </div>
            
            <button type="submit" name="login">Login</button>
        </form>
        
        <div class="register-link">
            Don't have a customer account? <a href="customer_register.php">Register as Customer</a><br>
            <small style="font-size:12px; color: rgba(255,255,255,0.8);">Admin accounts can only be created by existing admins.</small>
        </div>
        
        <!-- Store Keeper Login Link -->
        <div style="text-align: center; margin-top: 15px;">
            <a href="store_keeper_login.php" style="color: #fff; text-decoration: none; font-size: 13px; opacity: 0.8;">🔑 Store Keeper Login</a>
        </div>
    </div>
</body>
</html>