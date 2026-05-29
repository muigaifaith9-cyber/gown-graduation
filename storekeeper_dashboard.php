<?php
// store_keeper_dashboard.php - Store Keeper Dashboard
require_once __DIR__ . '/config.php';
session_start();

if (!isset($_SESSION['store_keeper_logged_in']) || $_SESSION['store_keeper_logged_in'] !== true) {
    header("Location: store_keeper_login.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();
$store_keeper_name = $_SESSION['store_keeper_name'];

// Get dashboard statistics
try {
    // Total gowns in inventory
    $stmt = $db->query("SELECT COUNT(*) as total, SUM(quantity_available) as available FROM gowns WHERE status = 'available'");
    $gown_stats = $stmt->fetch(PDO::FETCH_ASSOC);
    $total_gowns = $gown_stats['total'];
    $available_gowns = $gown_stats['available'] ?? 0;
    
    // Active rentals (checked out)
    $stmt = $db->query("SELECT COUNT(*) as total FROM rentals WHERE rental_status = 'checked_out'");
    $checked_out = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Due today rentals
    $stmt = $db->prepare("SELECT COUNT(*) as total FROM rentals WHERE expected_return_date = CURDATE() AND rental_status = 'checked_out'");
    $stmt->execute();
    $due_today = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Overdue rentals
    $stmt = $db->prepare("SELECT COUNT(*) as total FROM rentals WHERE expected_return_date < CURDATE() AND rental_status = 'checked_out'");
    $stmt->execute();
    $overdue = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Low stock items (quantity <= 3)
    $stmt = $db->query("SELECT COUNT(*) as total FROM gowns WHERE quantity_available <= 3 AND quantity_available > 0");
    $low_stock = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Recent rental activities
    $stmt = $db->query("SELECT r.*, c.first_name, c.last_name, c.phone, g.gown_name 
                        FROM rentals r 
                        JOIN customers c ON r.customer_id = c.id 
                        JOIN rental_items ri ON r.id = ri.rental_id 
                        JOIN gowns g ON ri.gown_id = g.id 
                        WHERE r.rental_status IN ('checked_out', 'reserved')
                        ORDER BY r.rental_date DESC LIMIT 10");
    $recent_activities = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    $error = "Error loading dashboard: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>🎓 Store Keeper Dashboard - Gown Management</title>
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
        .user-info { display: flex; align-items: center; gap: 20px; }
        .user-badge { background: rgba(255,255,255,0.2); padding: 8px 15px; border-radius: 20px; }
        .logout-btn { background: rgba(255,255,255,0.2); color: white; padding: 8px 20px; text-decoration: none; border-radius: 5px; }
        
        .container { max-width: 1400px; margin: 20px auto; padding: 0 20px; }
        
        .welcome-card {
            background: linear-gradient(135deg, #11998e, #38ef7d);
            color: white;
            border-radius: 10px;
            padding: 25px;
            margin-bottom: 30px;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            text-align: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            transition: transform 0.3s;
        }
        .stat-card:hover { transform: translateY(-5px); }
        .stat-number { font-size: 36px; font-weight: bold; color: #11998e; }
        .stat-label { font-size: 14px; color: #666; margin-top: 5px; }
        
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 30px;
        }
        .action-btn {
            background: white;
            padding: 20px;
            text-align: center;
            text-decoration: none;
            border-radius: 10px;
            color: #333;
            font-weight: bold;
            transition: 0.3s;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        .action-btn:hover { transform: translateY(-3px); box-shadow: 0 5px 20px rgba(0,0,0,0.1); }
        .action-icon { font-size: 40px; display: block; margin-bottom: 10px; }
        
        .table-section {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        .section-title {
            font-size: 18px;
            font-weight: bold;
            margin-bottom: 15px;
            color: #333;
            border-left: 4px solid #11998e;
            padding-left: 15px;
        }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #eee; }
        th { background: #f8f9fa; color: #555; }
        tr:hover { background: #f8f9fa; }
        .status {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            display: inline-block;
        }
        .status-checked_out { background: #cce5ff; color: #004085; }
        .status-reserved { background: #fff3cd; color: #856404; }
        .status-returned { background: #d4edda; color: #155724; }
        .badge-warning { background: #ffc107; color: #333; padding: 4px 8px; border-radius: 4px; font-size: 11px; }
        .btn-sm { padding: 5px 10px; font-size: 12px; background: #11998e; color: white; text-decoration: none; border-radius: 3px; }
        
        @media (max-width: 768px) {
            .header { flex-direction: column; gap: 10px; text-align: center; }
            .nav a { margin: 0 5px; display: inline-block; margin-top: 10px; }
            th, td { font-size: 12px; padding: 8px; }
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
        <a href="store_keeper_profile.php">Profile</a>
    </div>
    <div class="user-info">
        <span class="user-badge">👋 Welcome, <?= htmlspecialchars($store_keeper_name) ?></span>
        <a href="logout.php" class="logout-btn">Logout</a>
    </div>
</div>

<div class="container">
    <!-- Welcome Card -->
    <div class="welcome-card">
        <h2>Store Keeper Dashboard</h2>
        <p>Manage gown inventory, process checkouts and returns, track rentals.</p>
    </div>
    
    <!-- Statistics -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-number"><?= $total_gowns ?></div>
            <div class="stat-label">Total Gowns</div>
            <small>Available: <?= $available_gowns ?></small>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?= $checked_out ?></div>
            <div class="stat-label">Checked Out</div>
            <small>Currently rented</small>
        </div>
        <div class="stat-card">
            <div class="stat-number" style="color: #e74c3c;"><?= $due_today ?></div>
            <div class="stat-label">Due Today</div>
            <small>Expected returns</small>
        </div>
        <div class="stat-card">
            <div class="stat-number" style="color: #e67e22;"><?= $overdue ?></div>
            <div class="stat-label">Overdue</div>
            <small>Past return date</small>
        </div>
        <div class="stat-card">
            <div class="stat-number" style="color: #e67e22;"><?= $low_stock ?></div>
            <div class="stat-label">Low Stock</div>
            <small>≤ 3 items left</small>
        </div>
    </div>
    
    <!-- Quick Actions -->
    <div class="quick-actions">
        <a href="store_keeper_gowns.php" class="action-btn">
            <span class="action-icon">👗</span>
            Manage Inventory
        </a>
        <a href="store_keeper_rentals.php?action=checkout" class="action-btn">
            <span class="action-icon">📤</span>
            Check Out Gown
        </a>
        <a href="store_keeper_rentals.php?action=return" class="action-btn">
            <span class="action-icon">📥</span>
            Process Return
        </a>
        <a href="store_keeper_rentals.php?filter=overdue" class="action-btn">
            <span class="action-icon">⚠️</span>
            View Overdue
        </a>
    </div>
    
    <!-- Recent Activities -->
    <div class="table-section">
        <div class="section-title">📋 Recent Rental Activities</div>
        <table>
            <thead>
                <tr><th>Rental #</th><th>Customer</th><th>Gown</th><th>Rental Date</th><th>Return Date</th><th>Status</th><th>Action</th></tr>
            </thead>
            <tbody>
                <?php foreach ($recent_activities as $activity): ?>
                <tr>
                    <td><?= htmlspecialchars($activity['rental_number']) ?></td>
                    <td><?= htmlspecialchars($activity['first_name'] . ' ' . $activity['last_name']) ?></td>
                    <td><?= htmlspecialchars($activity['gown_name']) ?></td>
                    <td><?= date('Y-m-d', strtotime($activity['rental_date'])) ?></td>
                    <td><?= $activity['expected_return_date'] ?></td>
                    <td><span class="status status-<?= $activity['rental_status'] ?>"><?= ucfirst(str_replace('_', ' ', $activity['rental_status'])) ?></span></td>
                    <td><a href="store_keeper_rentals.php?view=<?= $activity['id'] ?>" class="btn-sm">View</a></td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($recent_activities)): ?>
                    <tr><td colspan="7" style="text-align: center;">No recent activities</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
</body>
</html>