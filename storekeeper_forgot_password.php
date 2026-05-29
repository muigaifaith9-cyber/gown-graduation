<?php
// store_keeper_forgot_password.php - Store Keeper password reset request
require_once __DIR__ . '/config.php';
session_start();

$database = new Database();
$db = $database->getConnection();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset'])) {
    $email = trim($_POST['email']);
    
    if (empty($email)) {
        $error = "Please enter your email address";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format";
    } else {
        // Check if store keeper exists with this email
        $query = "SELECT id, username, full_name FROM store_keepers WHERE email = :email AND status = 'active'";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':email', $email);
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            $token = bin2hex(random_bytes(32));
            $expiry = date('Y-m-d H:i:s', strtotime('+1 hour'));
            
            // Add reset token columns if not exists
            $check_column = $db->query("SHOW COLUMNS FROM store_keepers LIKE 'reset_token'");
            if ($check_column->rowCount() == 0) {
                $db->exec("ALTER TABLE store_keepers ADD COLUMN reset_token VARCHAR(255) NULL");
                $db->exec("ALTER TABLE store_keepers ADD COLUMN reset_expiry DATETIME NULL");
            }
            
            $update_query = "UPDATE store_keepers SET reset_token = :token, reset_expiry = :expiry WHERE id = :id";
            $update_stmt = $db->prepare($update_query);
            $update_stmt->bindParam(':token', $token);
            $update_stmt->bindParam(':expiry', $expiry);
            $update_stmt->bindParam(':id', $user['id']);
            
            if ($update_stmt->execute()) {
                $reset_link = "http://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['SCRIPT_NAME']) . "/store_keeper_reset_password.php?token=" . $token;
                $success = "Password reset link has been generated.<br><br>
                            <strong>Demo Link (would be sent to your email):</strong><br>
                            <a href='$reset_link' target='_blank' style='color: #11998e;'>Click here to reset your password</a><br><br>
                            <small>Note: In production, this link would be sent to your email address.</small>";
            } else {
                $error = "Failed to generate reset link";
            }
        } else {
            // Don't reveal if email exists or not for security
            $success = "If an account exists with this email, you will receive a password reset link.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>🎓 Store Keeper - Forgot Password</title>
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
        .container {
            background: white;
            border-radius: 10px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.2);
            width: 100%;
            max-width: 450px;
            padding: 40px;
        }
        .brand { text-align: center; margin-bottom: 30px; }
        .brand h1 { color: #11998e; font-size: 28px; }
        h2 { text-align: center; color: #333; margin-bottom: 10px; }
        .subtitle { text-align: center; color: #666; margin-bottom: 30px; }
        .form-group { margin-bottom: 20px; }
        label { display: block; margin-bottom: 8px; color: #555; font-weight: 500; }
        input { width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 5px; font-size: 16px; }
        input:focus { outline: none; border-color: #11998e; }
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
        .error { background: #f8d7da; color: #721c24; padding: 12px; border-radius: 5px; margin-bottom: 20px; border-left: 4px solid #dc3545; }
        .success { background: #d4edda; color: #155724; padding: 12px; border-radius: 5px; margin-bottom: 20px; border-left: 4px solid #28a745; word-wrap: break-word; }
        .back-link { text-align: center; margin-top: 20px; }
        .back-link a { color: #11998e; text-decoration: none; font-weight: bold; }
        .back-link a:hover { text-decoration: underline; }
        @media (max-width: 520px) { .container { padding: 30px 20px; } }
    </style>
</head>
<body>
    <div class="container">
        <div class="brand">
            <h1>🎓 Store Keeper</h1>
        </div>
        <h2>Forgot Password</h2>
        <div class="subtitle">Enter your email to reset your password</div>
        
        <?php if ($error): ?>
            <div class="error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <div class="form-group">
                <label>Email Address</label>
                <input type="email" name="email" required placeholder="Enter your registered email">
            </div>
            <button type="submit" name="reset">Send Reset Link</button>
        </form>
        
        <div class="back-link">
            <a href="store_keeper_login.php">← Back to Login</a>
        </div>
    </div>
</body>
</html>