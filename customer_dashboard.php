<?php
// customer_dashboard.php - Customer home
require_once __DIR__ . '/config.php';
session_start();

// ERROR 1: Missing check if customer_logged_in session variable exists
if (!isset($_SESSION['customer_logged_in']) || $_SESSION['customer_logged_in'] !== true) {
    header("Location: customer_login.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();

// ERROR 2: Missing check if customer_code exists in session
if (!isset($_SESSION['customer_code']) || empty($_SESSION['customer_code'])) {
    // Handle missing customer code
    error_log("Customer code missing in session");
    $total_rentals = 0;
    $active_rentals = 0;
} else {
    $customer_code = $_SESSION['customer_code'];
    
    // ERROR 3: Fixed - removed extra spaces and ensured proper parameter binding
    $stmt = $db->prepare("SELECT COUNT(*) FROM rentals WHERE customer_code = ?");
    $stmt->execute([$customer_code]);
    $total_rentals = $stmt->fetchColumn();
    
    // ERROR 4: Fixed query - removed trailing spaces and ensured proper syntax
    $stmt = $db->prepare("SELECT COUNT(*) FROM rentals WHERE customer_code = ? AND rental_status IN ('reserved', 'checked_out')");
    $stmt->execute([$customer_code]);
    $active_rentals = $stmt->fetchColumn();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>🎓 Customer Dashboard - Gown Rental</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            background: url('gown.png') no-repeat center center fixed;
            background-size: cover;
            min-height: 100vh;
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
            background: rgba(0, 0, 0, 0.4);
            z-index: 0;
        }
        
        /* All content appears above the overlay */
        .header, .container {
            position: relative;
            z-index: 1;
        }
        
        .header { 
            background: linear-gradient(135deg, #667eea, #764ba2); 
            color: white; 
            padding: 15px 30px; 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
            flex-wrap: wrap; 
        }
        
        .nav a { color: white; text-decoration: none; margin-left: 20px; }
        
        .container { max-width: 1200px; margin: 30px auto; padding: 0 20px; }
        
        .welcome-card { 
            background: rgba(255, 255, 255, 0.95); 
            border-radius: 10px; 
            padding: 20px; 
            margin-bottom: 30px; 
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            backdrop-filter: blur(2px);
        }
        
        .stats { 
            display: flex; 
            gap: 20px; 
            margin-bottom: 30px; 
            flex-wrap: wrap; 
        }
        
        .stat-card { 
            background: rgba(255, 255, 255, 0.95); 
            border-radius: 10px; 
            padding: 20px; 
            flex: 1; 
            min-width: 200px; 
            text-align: center; 
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            backdrop-filter: blur(2px);
            transition: transform 0.3s;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
        }
        
        .stat-number { font-size: 32px; font-weight: bold; color: #667eea; }
        
        .btn { 
            display: inline-block; 
            padding: 10px 20px; 
            background: linear-gradient(135deg, #667eea, #764ba2); 
            color: white; 
            text-decoration: none; 
            border-radius: 5px; 
            margin-top: 10px; 
            transition: transform 0.3s;
        }
        
        .btn:hover {
            transform: translateY(-2px);
        }
        
        @media (max-width: 768px) { 
            .header { flex-direction: column; gap: 10px; text-align: center; } 
            .nav a { margin: 0 10px; } 
        }
    </style>
</head>
<body>
<div class="header">
    <!-- ERROR 5: Fixed text capitalization with graduation cap -->
    <h2>🎓 Graduation Gowns Ordering and Clearance</h2>
    <div class="nav">
        <a href="customer_dashboard.php">Dashboard</a>
        <a href="customer_gowns.php">Browse Gowns</a>
        <a href="customer_rentals.php">My Rentals</a>
        <a href="customer_profile.php">Profile</a>
        <a href="logout.php">Logout</a>
    </div>
</div>
<div class="container">
    <div class="welcome-card">
        <!-- ERROR 6: Added null coalescing to prevent undefined index error -->
        <h2>Welcome, <?= htmlspecialchars($_SESSION['customer_name'] ?? 'Customer') ?>!</h2>
        <p>Manage your gown rentals, browse our collection, and track your orders.</p>
    </div>
    <div class="stats">
        <!-- ERROR 7: Ensure variables are defined before use -->
        <div class="stat-card"><div class="stat-number"><?= $total_rentals ?? 0 ?></div><div>Total Rentals</div></div>
        <div class="stat-card"><div class="stat-number"><?= $active_rentals ?? 0 ?></div><div>Active Rentals</div></div>
        <div class="stat-card"><div class="stat-number"><a href="customer_gowns.php" class="btn" style="margin-top:0;">Browse Gowns</a></div><div>Book Now</div></div>
    </div>
</div>
</body>
</html>