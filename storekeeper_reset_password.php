<?php
// store_keeper_reset_password.php - Reset store keeper password
require_once __DIR__ . '/config.php';
session_start();

$database = new Database();
$db = $database->getConnection();

$error = '';
$success = '';
$token = isset($_GET['token']) ? $_GET['token'] : '';

// Verify token
if (empty($token)) {
    $error = "Invalid reset link. Please request a new password reset.";
} else {
    // Check if token exists and not expired
    $query = "SELECT id, username, full_name, email FROM store_keepers 
              WHERE reset_token = :token AND reset_expiry > NOW() AND status = 'active'";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':token', $token);
    $stmt->execute();
    
    if ($stmt->rowCount() == 0) {
        $error = "Invalid or expired reset link. Please request a new password reset.";
    } else {
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Process password reset
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_password'])) {
            $password = $_POST['password'];
            $confirm_password = $_POST['confirm_password'];
            
            if (strlen($password) < 6) {
                $error = "Password must be at least 6 characters long.";
            } elseif ($password !== $confirm_password) {
                $error = "Passwords do not match.";
            } else {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                
                $update_query = "UPDATE store_keepers 
                                 SET password = :password, 
                                     reset_token = NULL, 
                                     reset_expiry = NULL 
                                 WHERE id = :id";
                $update_stmt = $db->prepare($update_query);
                $update_stmt->bindParam(':password', $hashed_password);
                $update_stmt->bindParam(':id', $user['id']);
                
                if ($update_stmt->execute()) {
                    $success = "Password reset successful! You can now login with your new password.";
                    // Clear token variable to prevent reuse
                    $token = '';
                } else {
                    $error = "Failed to reset password. Please try again.";
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>🎓 Reset Password - Store Keeper</title>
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
        .success { background: #d4edda; color: #155724; padding: 12px; border-radius: 5px; margin-bottom: 20px; border-left: 4px solid #28a745; }
        .back-link { text-align: center; margin-top: 20px; }
        .back-link a { color: #11998e; text-decoration: none; font-weight: bold; }
        .info-box {
            background: #e7f3ff;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            font-size: 14px;
            border-left: 4px solid #11998e;
        }
        @media (max-width: 520px) { .container { padding: 30px 20px; } }
    </style>
</head>
<body>
    <div class="container">
        <div class="brand">
            <h1>🎓 Store Keeper</h1>
        </div>
        
        <?php if ($success): ?>
            <div class="success"><?php echo $success; ?></div>
            <div class="back-link">
                <a href="store_keeper_login.php">← Proceed to Login</a>
            </div>
        <?php elseif ($error): ?>
            <div class="error"><?php echo $error; ?></div>
            <div class="back-link">
                <a href="store_keeper_forgot_password.php">Request New Reset Link</a><br>
                <a href="store_keeper_login.php">← Back to Login</a>
            </div>
        <?php else: ?>
            <h2>Reset Password</h2>
            <div class="subtitle">Create a new password for your account</div>
            
            <div class="info-box">
                <strong>👤 Account:</strong> <?php echo htmlspecialchars($user['full_name']); ?><br>
                <strong>📧 Email:</strong> <?php echo htmlspecialchars($user['email']); ?>
            </div>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label>New Password (min 6 characters)</label>
                    <input type="password" name="password" required minlength="6">
                </div>
                <div class="form-group">
                    <label>Confirm New Password</label>
                    <input type="password" name="confirm_password" required>
                </div>
                <button type="submit" name="reset_password">Reset Password</button>
            </form>
            
            <div class="back-link">
                <a href="store_keeper_login.php">← Back to Login</a>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>