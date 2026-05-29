<?php
// customer_rentals.php - List customer's rentals
require_once __DIR__ . '/config.php';
session_start();
if (!isset($_SESSION['customer_logged_in'])) {
    header("Location: customer_login.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();
$customer_id = $_SESSION['customer_id'];

$stmt = $db->prepare("SELECT r.*, GROUP_CONCAT(g.gown_name SEPARATOR ', ') as gowns 
                      FROM rentals r 
                      LEFT JOIN rental_items ri ON r.id = ri.rental_id 
                      LEFT JOIN gowns g ON ri.gown_id = g.id 
                      WHERE r.customer_id = ? 
                      GROUP BY r.id 
                      ORDER BY r.id DESC");
$stmt->execute([$customer_id]);
$rentals = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>🎓 My Rentals - Gown Rental</title>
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
        
        /* Header and container appear above overlay */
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
        
        .nav a { 
            color: white; 
            text-decoration: none; 
            margin-left: 20px;
            transition: opacity 0.3s;
        }
        
        .nav a:hover {
            opacity: 0.8;
        }
        
        .container { 
            max-width: 1200px; 
            margin: 30px auto; 
            padding: 0 20px; 
        }
        
        h2 {
            color: #333;
            margin-bottom: 20px;
            background: rgba(255,255,255,0.9);
            display: inline-block;
            padding: 10px 20px;
            border-radius: 8px;
            backdrop-filter: blur(2px);
        }
        
        table { 
            width: 100%; 
            background: rgba(255, 255, 255, 0.95);
            border-radius: 10px; 
            overflow: hidden; 
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            backdrop-filter: blur(2px);
        }
        
        th, td { 
            padding: 12px; 
            text-align: left; 
            border-bottom: 1px solid #eee; 
        }
        
        th { 
            background: #f8f9fa; 
            font-weight: 600;
            color: #555;
        }
        
        tr:hover {
            background: rgba(0,0,0,0.02);
        }
        
        .status { 
            padding: 4px 12px; 
            border-radius: 20px; 
            font-size: 12px; 
            display: inline-block;
            font-weight: 500;
        }
        
        .status-reserved { 
            background: #fff3cd; 
            color: #856404; 
        }
        
        .status-checked_out { 
            background: #cce5ff; 
            color: #004085; 
        }
        
        .status-returned { 
            background: #d4edda; 
            color: #155724; 
        }
        
        .status-pending { 
            background: #fff3cd; 
            color: #856404; 
        }
        
        .status-cancelled { 
            background: #f8d7da; 
            color: #721c24; 
        }
        
        a {
            color: #667eea;
            text-decoration: none;
        }
        
        a:hover {
            text-decoration: underline;
        }
        
        @media (max-width: 768px) { 
            .header { 
                flex-direction: column; 
                gap: 10px; 
                text-align: center; 
            }
            .nav a { 
                margin: 0 10px; 
            }
            th, td { 
                font-size: 12px; 
                padding: 8px; 
            }
            h2 {
                font-size: 18px;
                margin-bottom: 15px;
            }
        }
    </style>
</head>
<body>
<div class="header">
    <h2>🎓 Graduation Gowns Ordering and Clearance</h2>
    <div class="nav">
        <a href="customer_dashboard.php">Dashboard</a>
        <a href="customer_gowns.php">Browse Gowns</a>
        <a href="customer_rentals.php">My Rentals</a>
        <a href="customer_profile.php">Profile</a>
        <a href="customer_logout.php">Logout</a>
    </div>
</div>
<div class="container">
    <h2>My Rental History</h2>
    <table>
        <thead>
            <tr>
                <th>Rental #</th>
                <th>Gowns</th>
                <th>Rental Date</th>
                <th>Expected Return</th>
                <th>Total (KSH)</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($rentals as $r): ?>
            <tr>
                <td><?= htmlspecialchars($r['rental_number']) ?></td>
                <td><?= htmlspecialchars($r['gowns']) ?></td>
                <td><?= date('Y-m-d', strtotime($r['rental_date'])) ?></td>
                <td><?= $r['expected_return_date'] ?></td>
                <td>KSH <?= number_format($r['total_amount'], 2) ?></td>
                <td><span class="status status-<?= $r['rental_status'] ?>"><?= ucfirst(str_replace('_', ' ', $r['rental_status'])) ?></span></td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($rentals)): ?>
            <tr>
                <td colspan="6" style="text-align: center; padding: 40px;">
                    You have no rentals yet. <a href="customer_gowns.php">Browse gowns</a>
                </td>
            </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
</body>
</html>