<?php
// index.php - Main Dashboard for Gown Management System
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/session.php';

// Require login to access this page
SessionManager::requireLogin();

// Get current user info
$current_user = SessionManager::getCurrentUser();

$database = new Database();
$db = $database->getConnection();

// Get dashboard statistics
try {
    // Total gowns
    $stmt = $db->query("SELECT COUNT(*) as total FROM gowns");
    $total_gowns = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Available gowns
    $stmt = $db->query("SELECT COUNT(*) as total FROM gowns WHERE status = 'available' AND quantity_available > 0");
    $available_gowns = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Rented gowns
    $stmt = $db->query("SELECT COUNT(*) as total FROM gowns WHERE status = 'rented'");
    $rented_gowns = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Total customers
    $stmt = $db->query("SELECT COUNT(*) as total FROM customers");
    $total_customers = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Active rentals
    $stmt = $db->query("SELECT COUNT(*) as total FROM rentals WHERE rental_status IN ('reserved', 'checked_out', 'extended')");
    $active_rentals = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Total revenue
    $stmt = $db->query("SELECT SUM(amount) as total FROM payments WHERE status = 'completed'");
    $total_revenue = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    $total_revenue = $total_revenue ? $total_revenue : 0;
    
    // Monthly revenue (current month)
    $stmt = $db->query("SELECT SUM(amount) as total FROM payments WHERE status = 'completed' AND MONTH(payment_date) = MONTH(CURDATE()) AND YEAR(payment_date) = YEAR(CURDATE())");
    $monthly_revenue = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    $monthly_revenue = $monthly_revenue ? $monthly_revenue : 0;
    
    // Recent rentals
    $stmt = $db->query("SELECT r.*, CONCAT(c.first_name, ' ', c.last_name) as customer_name, c.phone 
                        FROM rentals r 
                        JOIN customers c ON r.customer_id = c.id 
                        ORDER BY r.created_at DESC LIMIT 5");
    $recent_rentals = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Low stock gowns (quantity <= 2)
    $stmt = $db->query("SELECT g.*, gc.category_name 
                        FROM gowns g 
                        JOIN gown_categories gc ON g.category_id = gc.id 
                        WHERE g.quantity_available <= 2 AND g.status = 'available'
                        ORDER BY g.quantity_available ASC LIMIT 5");
    $low_stock_gowns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Overdue rentals
    $stmt = $db->query("SELECT r.*, CONCAT(c.first_name, ' ', c.last_name) as customer_name, c.phone, c.email
                        FROM rentals r 
                        JOIN customers c ON r.customer_id = c.id 
                        WHERE r.expected_return_date < CURDATE() AND r.rental_status NOT IN ('returned', 'cancelled')
                        ORDER BY r.expected_return_date ASC LIMIT 5");
    $overdue_rentals = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    $error = "Error loading dashboard: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>🎓 Dashboard - Gown Management System</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            background: #f5f7fb;
        }
        
        /* Header Styles */
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            position: sticky;
            top: 0;
            z-index: 1000;
        }
        
        .logo h2 {
            font-size: 24px;
        }
        
        .logo span {
            font-size: 14px;
            opacity: 0.9;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 20px;
        }
        
        .welcome-badge {
            background: rgba(255,255,255,0.2);
            padding: 8px 15px;
            border-radius: 20px;
            font-size: 14px;
        }
        
        .logout-btn {
            background: rgba(255,255,255,0.2);
            color: white;
            padding: 8px 20px;
            text-decoration: none;
            border-radius: 5px;
            transition: all 0.3s;
        }
        
        .logout-btn:hover {
            background: rgba(255,255,255,0.3);
            transform: translateY(-2px);
        }
        
        /* Container */
        .container {
            max-width: 1400px;
            margin: 20px auto;
            padding: 0 20px;
        }
        
        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            transition: transform 0.3s;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        
        .stat-icon {
            font-size: 40px;
            margin-bottom: 10px;
        }
        
        .stat-title {
            color: #666;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .stat-value {
            font-size: 32px;
            font-weight: bold;
            color: #333;
            margin: 10px 0;
        }
        
        .stat-change {
            font-size: 12px;
            color: #4CAF50;
        }
        
        /* Navigation */
        .nav-section {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .nav-title {
            font-size: 20px;
            margin-bottom: 15px;
            color: #333;
            border-left: 4px solid #667eea;
            padding-left: 15px;
        }
        
        .nav-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
        }
        
        .nav-btn {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            padding: 15px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            text-decoration: none;
            border-radius: 8px;
            transition: all 0.3s;
            font-weight: 500;
        }
        
        .nav-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(102,126,234,0.4);
        }
        
        /* Tables */
        .table-section {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        
        .section-title {
            font-size: 18px;
            font-weight: bold;
            color: #333;
        }
        
        .view-all {
            color: #667eea;
            text-decoration: none;
            font-size: 14px;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }
        
        th {
            background: #f8f9fa;
            color: #555;
            font-weight: 600;
        }
        
        tr:hover {
            background: #f8f9fa;
        }
        
        .status {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
            display: inline-block;
        }
        
        .status-active, .status-available, .status-completed, .status-paid {
            background: #d4edda;
            color: #155724;
        }
        
        .status-inactive, .status-maintenance, .status-cancelled {
            background: #f8d7da;
            color: #721c24;
        }
        
        .status-pending, .status-reserved, .status-processing {
            background: #fff3cd;
            color: #856404;
        }
        
        .status-overdue {
            background: #f8d7da;
            color: #721c24;
        }
        
        .badge {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 11px;
            font-weight: bold;
        }
        
        .badge-warning {
            background: #ffc107;
            color: #333;
        }
        
        /* Alert */
        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        
        .alert-warning {
            background: #fff3cd;
            color: #856404;
            border: 1px solid #ffeeba;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .header {
                flex-direction: column;
                gap: 10px;
                text-align: center;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            table {
                font-size: 12px;
            }
            
            th, td {
                padding: 8px;
            }
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="logo">
            <h2>🎓 Graduation Gown Ordering and Clearance</h2>
            <span>Rental Management Dashboard</span>
        </div>
        <div class="user-info">
            <span class="welcome-badge">
                Welcome, <?php echo htmlspecialchars($current_user['full_name']); ?> 
                (<?php echo htmlspecialchars($current_user['role']); ?>)
            </span>
            <a href="logout.php" class="logout-btn" onclick="return confirm('Are you sure you want to logout?')">Logout</a>
        </div>
    </div>
    
    <div class="container">
        <?php if (isset($error)): ?>
            <div class="alert alert-warning"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <!-- Statistics Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">🎓</div>
                <div class="stat-title">Total Gowns</div>
                <div class="stat-value"><?php echo $total_gowns; ?></div>
                <div class="stat-change">Available: <?php echo $available_gowns; ?> | Rented: <?php echo $rented_gowns; ?></div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">👥</div>
                <div class="stat-title">Total Customers</div>
                <div class="stat-value"><?php echo $total_customers; ?></div>
                <div class="stat-change">Active customers</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">📅</div>
                <div class="stat-title">Active Rentals</div>
                <div class="stat-value"><?php echo $active_rentals; ?></div>
                <div class="stat-change">Currently rented out</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">💰</div>
                <div class="stat-title">Total Revenue</div>
                <div class="stat-value">KSh <?php echo number_format($total_revenue, 2); ?></div>
                <div class="stat-change">This month: KSh <?php echo number_format($monthly_revenue, 2); ?></div>
            </div>
        </div>
        
        <!-- Navigation Menu -->
        <div class="nav-section">
            <div class="nav-title">Quick Navigation</div>
            <div class="nav-grid">
                <a href="customers.php" class="nav-btn">👥 Manage Customers</a>
                <a href="gowns.php" class="nav-btn">🎓 Manage Gowns</a>
                <a href="rentals.php" class="nav-btn">📋 Manage Rentals</a>
                <a href="payments.php" class="nav-btn">💰 Manage Payments</a>
                <a href="categories.php" class="nav-btn">📁 Categories</a>
                <a href="reports.php" class="nav-btn">📊 Reports</a>
            </div>
        </div>
        
        <!-- Overdue Rentals Alert -->
        <?php if (count($overdue_rentals) > 0): ?>
        <div class="table-section">
            <div class="section-header">
                <div class="section-title">⚠️ Overdue Rentals</div>
                <a href="rentals.php?filter=overdue" class="view-all">View All →</a>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>Rental #</th>
                        <th>Customer</th>
                        <th>Expected Return</th>
                        <th>Days Overdue</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($overdue_rentals as $rental): 
                        $days_overdue = (new DateTime($rental['expected_return_date']))->diff(new DateTime())->days;
                    ?>
                    <tr>
                        <td><?php echo htmlspecialchars($rental['rental_number']); ?></td>
                        <td><?php echo htmlspecialchars($rental['customer_name']); ?></td>
                        <td><?php echo date('Y-m-d', strtotime($rental['expected_return_date'])); ?></td>
                        <td><span class="badge badge-warning"><?php echo $days_overdue; ?> days</span></td>
                        <td><span class="status status-overdue">Overdue</span></td>
                        <td><a href="rentals.php?action=view&id=<?php echo $rental['id']; ?>">View</a></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
        
        <!-- Recent Rentals -->
        <div class="table-section">
            <div class="section-header">
                <div class="section-title">📋 Recent Rentals</div>
                <a href="rentals.php" class="view-all">View All Rentals →</a>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>Rental #</th>
                        <th>Customer</th>
                        <th>Rental Date</th>
                        <th>Expected Return</th>
                        <th>Total Amount</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recent_rentals as $rental): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($rental['rental_number']); ?></td>
                        <td><?php echo htmlspecialchars($rental['customer_name']); ?></td>
                        <td><?php echo date('Y-m-d', strtotime($rental['rental_date'])); ?></td>
                        <td><?php echo date('Y-m-d', strtotime($rental['expected_return_date'])); ?></td>
                        <td>KSh <?php echo number_format($rental['total_amount'], 2); ?></td>
                        <td>
                            <span class="status status-<?php echo $rental['rental_status']; ?>">
                                <?php echo ucfirst($rental['rental_status']); ?>
                            </span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    
                    <?php if (count($recent_rentals) == 0): ?>
                    <tr>
                        <td colspan="6" style="text-align: center;">No rentals found</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Low Stock Alert -->
        <?php if (count($low_stock_gowns) > 0): ?>
        <div class="table-section">
            <div class="section-header">
                <div class="section-title">⚠️ Low Stock Alert</div>
                <a href="gowns.php?filter=lowstock" class="view-all">View All Gowns →</a>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>Gown Code</th>
                        <th>Gown Name</th>
                        <th>Category</th>
                        <th>Available</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($low_stock_gowns as $gown): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($gown['gown_code']); ?></td>
                        <td><?php echo htmlspecialchars($gown['gown_name']); ?></td>
                        <td><?php echo htmlspecialchars($gown['category_name']); ?></td>
                        <td>
                            <span class="badge badge-warning"><?php echo $gown['quantity_available']; ?> left</span>
                        </td>
                        <td><?php echo ucfirst($gown['status']); ?></td>
                        <td><a href="gowns.php?action=edit&id=<?php echo $gown['id']; ?>">Restock</a></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
        
        <!-- Quick Stats Footer -->
        <div class="stats-grid" style="margin-top: 20px;">
            <div class="stat-card">
                <div class="stat-icon">🏷️</div>
                <div class="stat-title">Categories</div>
                <div class="stat-value">
                    <?php
                    $stmt = $db->query("SELECT COUNT(*) as total FROM gown_categories WHERE status = 'active'");
                    $total_categories = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
                    echo $total_categories;
                    ?>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">💳</div>
                <div class="stat-title">Pending Payments</div>
                <div class="stat-value">
                    <?php
                    $stmt = $db->query("SELECT COUNT(*) as total FROM payments WHERE status = 'pending'");
                    $pending_payments = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
                    echo $pending_payments;
                    ?>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">🔄</div>
                <div class="stat-title">Return Rate</div>
                <div class="stat-value">
                    <?php
                    $stmt = $db->query("SELECT 
                        (SELECT COUNT(*) FROM rentals WHERE rental_status = 'returned') as returned,
                        (SELECT COUNT(*) FROM rentals) as total");
                    $rates = $stmt->fetch(PDO::FETCH_ASSOC);
                    $return_rate = $rates['total'] > 0 ? round(($rates['returned'] / $rates['total']) * 100) : 0;
                    echo $return_rate . "%";
                    ?>
                </div>
                <div class="stat-change">Returned rentals</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">⭐</div>
                <div class="stat-title">System Status</div>
                <div class="stat-value">Online</div>
                <div class="stat-change">Last updated: <?php echo date('Y-m-d H:i'); ?></div>
            </div>
        </div>
    </div>
</body>
</html>