<?php
// store_keeper_profile.php - Store Keeper Profile Management
require_once __DIR__ . '/config.php';
session_start();

if (!isset($_SESSION['store_keeper_logged_in']) || $_SESSION['store_keeper_logged_in'] !== true) {
    header("Location: store_keeper_login.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();
$store_keeper_id = $_SESSION['store_keeper_id'];

// Fetch store keeper details
$stmt = $db->prepare("SELECT * FROM store_keepers WHERE id = ?");
$stmt->execute([$store_keeper_id]);
$store_keeper = $stmt->fetch(PDO::FETCH_ASSOC);

$error = '';
$success = '';

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $full_name = trim($_POST['full_name']);
    $phone = trim($_POST['phone']);
    $email = trim($_POST['email']);
    
    $errors = [];
    if (empty($full_name)) $errors[] = "Full name is required";
    if (empty($phone)) $errors[] = "Phone number is required";
    if (empty($email)) $errors[] = "Email is required";
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Invalid email format";
    
    // Check if email already exists for another user
    $check = $db->prepare("SELECT id FROM store_keepers WHERE email = ? AND id != ?");
    $check->execute([$email, $store_keeper_id]);
    if ($check->rowCount() > 0) {
        $errors[] = "Email already exists for another account";
    }
    
    if (empty($errors)) {
        $stmt = $db->prepare("UPDATE store_keepers SET full_name = ?, phone = ?, email = ? WHERE id = ?");
        if ($stmt->execute([$full_name, $phone, $email, $store_keeper_id])) {
            $_SESSION['store_keeper_name'] = $full_name;
            $_SESSION['store_keeper_email'] = $email;
            $success = "Profile updated successfully!";
            // Refresh data
            $stmt = $db->prepare("SELECT * FROM store_keepers WHERE id = ?");
            $stmt->execute([$store_keeper_id]);
            $store_keeper = $stmt->fetch(PDO::FETCH_ASSOC);
        } else {
            $error = "Failed to update profile.";
        }
    } else {
        $error = implode("<br>", $errors);
    }
}

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Verify current password
    if (!password_verify($current_password, $store_keeper['password'])) {
        $error = "Current password is incorrect.";
    } elseif (strlen($new_password) < 6) {
        $error = "New password must be at least 6 characters.";
    } elseif ($new_password !== $confirm_password) {
        $error = "New passwords do not match.";
    } else {
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        $stmt = $db->prepare("UPDATE store_keepers SET password = ? WHERE id = ?");
        if ($stmt->execute([$hashed_password, $store_keeper_id])) {
            $success = "Password changed successfully! Please login again.";
            // Logout and redirect to login
            session_destroy();
            header("refresh:3;url=store_keeper_login.php");
        } else {
            $error = "Failed to change password.";
        }
    }
}

// Get statistics for the store keeper (optional)
$stats = [];
$stats['total_checkouts'] = $db->prepare("SELECT COUNT(*) FROM rentals WHERE admin_id = ? AND rental_status = 'checked_out'");
$stats['total_checkouts']->execute([$store_keeper_id]);
$stats['total_checkouts'] = $stats['total_checkouts']->fetchColumn();

$stats['total_returns'] = $db->prepare("SELECT COUNT(*) FROM rentals WHERE admin_id = ? AND rental_status = 'returned'");
$stats['total_returns']->execute([$store_keeper_id]);
$stats['total_returns'] = $stats['total_returns']->fetchColumn();

$stats['last_activity'] = $db->prepare("SELECT MAX(created_at) as last FROM rentals WHERE admin_id = ?");
$stats['last_activity']->execute([$store_keeper_id]);
$stats['last_activity'] = $stats['last_activity']->fetchColumn();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>🎓 My Profile - Store Keeper</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f5f7fb; }
        
        .header {
            background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
            color: white;
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
        }
        .logo h2 { font-size: 24px; }
        .nav a { color: white; text-decoration: none; margin-left: 20px; padding: 8px 15px; border-radius: 5px; transition: 0.3s; }
        .nav a:hover { background: rgba(255,255,255,0.2); }
        .nav a.active { background: rgba(255,255,255,0.3); }
        .user-info { display: flex; align-items: center; gap: 20px; }
        .user-badge { background: rgba(255,255,255,0.2); padding: 8px 15px; border-radius: 20px; }
        .logout-btn { background: rgba(255,255,255,0.2); color: white; padding: 8px 20px; text-decoration: none; border-radius: 5px; }
        
        .container { max-width: 1200px; margin: 20px auto; padding: 0 20px; }
        
        .profile-wrapper {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 25px;
        }
        
        .card {
            background: white;
            border-radius: 10px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 25px;
        }
        
        .card-title {
            font-size: 20px;
            margin-bottom: 20px;
            color: #333;
            border-left: 4px solid #11998e;
            padding-left: 15px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        label {
            display: block;
            margin-bottom: 8px;
            color: #555;
            font-weight: 500;
        }
        
        input {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
            transition: border-color 0.3s;
        }
        
        input:focus {
            outline: none;
            border-color: #11998e;
        }
        
        input[readonly] {
            background: #f5f5f5;
            cursor: not-allowed;
        }
        
        .btn {
            padding: 12px 25px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            font-weight: bold;
            transition: 0.3s;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #11998e, #38ef7d);
            color: white;
        }
        
        .btn-danger {
            background: #dc3545;
            color: white;
        }
        
        .btn:hover {
            transform: translateY(-2px);
            opacity: 0.9;
        }
        
        .alert {
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
            margin-bottom: 25px;
        }
        
        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            text-align: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .stat-number {
            font-size: 32px;
            font-weight: bold;
            color: #11998e;
        }
        
        .stat-label {
            font-size: 13px;
            color: #666;
            margin-top: 5px;
        }
        
        .info-row {
            display: flex;
            padding: 12px 0;
            border-bottom: 1px solid #eee;
        }
        
        .info-label {
            width: 120px;
            font-weight: bold;
            color: #555;
        }
        
        .info-value {
            flex: 1;
            color: #333;
        }
        
        @media (max-width: 768px) {
            .header { flex-direction: column; gap: 10px; text-align: center; }
            .nav a { margin: 0 10px; display: inline-block; margin-top: 10px; }
            .profile-wrapper { grid-template-columns: 1fr; }
            .stats-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
<div class="header">
    <div class="logo"><h2>🎓 Store Keeper Panel</h2></div>
    <div class="nav">
        <a href="store_keeper_dashboard.php">Dashboard</a>
        <a href="store_keeper_gowns.php">Inventory</a>
        <a href="store_keeper_rentals.php">Rentals</a>
        <a href="store_keeper_profile.php" class="active">Profile</a>
    </div>
    <div class="user-info">
        <span class="user-badge">👋 <?= htmlspecialchars($_SESSION['store_keeper_name']) ?></span>
        <a href="logout.php" class="logout-btn" onclick="return confirm('Are you sure you want to logout?')">Logout</a>
    </div>
</div>

<div class="container">
    <?php if ($success): ?>
        <div class="alert alert-success"><?= $success ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-error"><?= $error ?></div>
    <?php endif; ?>
    
    <!-- Statistics Cards -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-number"><?= $stats['total_checkouts'] ?></div>
            <div class="stat-label">Total Checkouts</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?= $stats['total_returns'] ?></div>
            <div class="stat-label">Total Returns</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?= $stats['last_activity'] ? date('Y-m-d', strtotime($stats['last_activity'])) : 'N/A' ?></div>
            <div class="stat-label">Last Activity</div>
        </div>
    </div>
    
    <div class="profile-wrapper">
        <!-- Profile Information Card -->
        <div class="card">
            <div class="card-title">👤 Profile Information</div>
            
            <div class="info-row">
                <div class="info-label">Username:</div>
                <div class="info-value"><?= htmlspecialchars($store_keeper['username']) ?></div>
            </div>
            <div class="info-row">
                <div class="info-label">Full Name:</div>
                <div class="info-value"><?= htmlspecialchars($store_keeper['full_name']) ?></div>
            </div>
            <div class="info-row">
                <div class="info-label">Email:</div>
                <div class="info-value"><?= htmlspecialchars($store_keeper['email']) ?></div>
            </div>
            <div class="info-row">
                <div class="info-label">Phone:</div>
                <div class="info-value"><?= htmlspecialchars($store_keeper['phone'] ?? 'Not provided') ?></div>
            </div>
            <div class="info-row">
                <div class="info-label">Status:</div>
                <div class="info-value">
                    <span class="status status-<?= $store_keeper['status'] ?>">
                        <?= ucfirst($store_keeper['status']) ?>
                    </span>
                </div>
            </div>
            <div class="info-row">
                <div class="info-label">Member Since:</div>
                <div class="info-value"><?= date('F j, Y', strtotime($store_keeper['created_at'])) ?></div>
            </div>
        </div>
        
        <!-- Update Profile Form -->
        <div class="card">
            <div class="card-title">✏️ Update Profile</div>
            <form method="POST">
                <div class="form-group">
                    <label>Full Name *</label>
                    <input type="text" name="full_name" required 
                           value="<?= htmlspecialchars($store_keeper['full_name']) ?>">
                </div>
                <div class="form-group">
                    <label>Phone Number *</label>
                    <input type="text" name="phone" required 
                           value="<?= htmlspecialchars($store_keeper['phone'] ?? '') ?>"
                           placeholder="e.g., 0712345678">
                </div>
                <div class="form-group">
                    <label>Email Address *</label>
                    <input type="email" name="email" required 
                           value="<?= htmlspecialchars($store_keeper['email']) ?>">
                </div>
                <div class="form-group">
                    <label>Username (Cannot be changed)</label>
                    <input type="text" value="<?= htmlspecialchars($store_keeper['username']) ?>" readonly>
                </div>
                <button type="submit" name="update_profile" class="btn btn-primary">Update Profile</button>
            </form>
        </div>
        
        <!-- Change Password Card -->
        <div class="card">
            <div class="card-title">🔒 Change Password</div>
            <form method="POST">
                <div class="form-group">
                    <label>Current Password *</label>
                    <input type="password" name="current_password" required 
                           placeholder="Enter your current password">
                </div>
                <div class="form-group">
                    <label>New Password * (min 6 characters)</label>
                    <input type="password" name="new_password" required minlength="6"
                           placeholder="Enter new password">
                </div>
                <div class="form-group">
                    <label>Confirm New Password *</label>
                    <input type="password" name="confirm_password" required
                           placeholder="Confirm new password">
                </div>
                <button type="submit" name="change_password" class="btn btn-primary">Change Password</button>
            </form>
        </div>
        
        <!-- Account Info Card -->
        <div class="card">
            <div class="card-title">ℹ️ Account Information</div>
            <div class="info-row">
                <div class="info-label">Account ID:</div>
                <div class="info-value">#<?= $store_keeper['id'] ?></div>
            </div>
            <div class="info-row">
                <div class="info-label">Role:</div>
                <div class="info-value">Store Keeper</div>
            </div>
            <div class="info-row">
                <div class="info-label">Last Updated:</div>
                <div class="info-value"><?= date('F j, Y g:i A', strtotime($store_keeper['updated_at'])) ?></div>
            </div>
            <hr style="margin: 15px 0;">
            <div class="info-row">
                <div class="info-label">Quick Links:</div>
                <div class="info-value">
                    <a href="store_keeper_dashboard.php">Dashboard</a> | 
                    <a href="store_keeper_gowns.php">Inventory</a> | 
                    <a href="store_keeper_rentals.php">Rentals</a>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    .status {
        padding: 4px 12px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 500;
        display: inline-block;
    }
    .status-active { background: #d4edda; color: #155724; }
    .status-inactive { background: #f8d7da; color: #721c24; }
</style>

</body>
</html>