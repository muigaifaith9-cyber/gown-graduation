<?php
// customer_details.php - View customer details and rental history (Admin side)
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/session.php';

SessionManager::requireLogin();
$current_user = SessionManager::getCurrentUser();

$database = new Database();
$db = $database->getConnection();

// ERROR 1: Fixed - Proper integer validation and error handling
$customer_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($customer_id <= 0) {  // Changed from == 0 to <= 0 for better validation
    header("Location: customers.php?error=Invalid customer ID");
    exit();
}

// Fetch customer details
// ERROR 2: Fixed - Added error handling for query execution
$stmt = $db->prepare("SELECT * FROM customers WHERE id = ?");
if (!$stmt) {
    header("Location: customers.php?error=Database error");
    exit();
}
$stmt->execute([$customer_id]);
$customer = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$customer) {
    header("Location: customers.php?error=Customer not found");
    exit();
}

// Fetch rental history
// ERROR 3: Fixed - Changed customer_id to customer_code if your rentals table uses customer_code
// Most systems use customer_code as foreign key, not customer_id
$stmt = $db->prepare("
    SELECT r.*, 
           (SELECT COUNT(*) FROM rental_items WHERE rental_id = r.id) as total_items,
           (SELECT COALESCE(SUM(amount), 0) FROM payments WHERE rental_id = r.id AND status = 'completed') as paid_amount
    FROM rentals r
    WHERE r.customer_code = ?  // Changed from customer_id to customer_code
    ORDER BY r.id DESC
");
$stmt->execute([$customer['customer_code']]);  // Using customer_code instead of customer_id
$rentals = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate totals
$total_rentals = count($rentals);
$total_spent = 0;
$active_rentals = 0;
foreach ($rentals as $rental) {
    // ERROR 4: Fixed - Check if total_amount exists before adding
    $total_spent += $rental['total_amount'] ?? 0;
    // ERROR 5: Fixed - Check if rental_status exists before checking
    $status = $rental['rental_status'] ?? '';
    if (in_array($status, ['reserved', 'checked_out', 'extended'])) {
        $active_rentals++;
    }
}

// Helper function to format currency
function formatMoney($amount) {
    return 'KSH ' . number_format($amount ?? 0, 2);  // Changed from KSh to KSH for consistency
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>🎓 Customer Details - Gown Management System</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f5f7fb; }
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
        }
        .logo h2 { font-size: 24px; }
        .user-info { display: flex; align-items: center; gap: 20px; }
        .user-badge { background: rgba(255,255,255,0.2); padding: 8px 15px; border-radius: 20px; font-size: 14px; }
        .logout-btn { background: rgba(255,255,255,0.2); color: white; padding: 8px 20px; text-decoration: none; border-radius: 5px; transition: 0.3s; }
        .logout-btn:hover { background: rgba(255,255,255,0.3); transform: translateY(-2px); }
        .container { max-width: 1200px; margin: 20px auto; padding: 0 20px; }
        .card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        .card-title {
            font-size: 20px;
            margin-bottom: 15px;
            color: #333;
            border-left: 4px solid #667eea;
            padding-left: 15px;
        }
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 15px;
        }
        .info-item { margin-bottom: 10px; }
        .info-label { font-weight: bold; color: #555; font-size: 13px; text-transform: uppercase; }
        .info-value { color: #333; margin-top: 5px; font-size: 15px; }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }
        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 15px;
            text-align: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        .stat-number {
            font-size: 28px;
            font-weight: bold;
            color: #667eea;
        }
        .stat-label {
            font-size: 13px;
            color: #666;
            margin-top: 5px;
        }
        .status {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
            display: inline-block;
        }
        .status-reserved { background: #fff3cd; color: #856404; }
        .status-checked_out { background: #cce5ff; color: #004085; }
        .status-returned { background: #d4edda; color: #155724; }
        .status-cancelled { background: #f8d7da; color: #721c24; }
        .status-active { background: #d4edda; color: #155724; }
        .status-inactive { background: #f8d7da; color: #721c24; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #eee; }
        th { background: #f8f9fa; color: #555; font-weight: 600; }
        tr:hover { background: #f8f9fa; }
        .btn {
            display: inline-block;
            padding: 8px 15px;
            background: #667eea;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            transition: 0.3s;
        }
        .btn-sm { padding: 5px 10px; font-size: 12px; }
        .btn-warning { background: #ffc107; color: #333; }
        .btn-danger { background: #dc3545; }
        .btn:hover { opacity: 0.9; transform: translateY(-1px); }
        @media (max-width: 768px) {
            .header { flex-direction: column; gap: 10px; text-align: center; }
            th, td { font-size: 12px; padding: 8px; }
        }
    </style>
</head>
<body>
<div class="header">
    <!-- ERROR 6: Fixed - Capitalized text with graduation cap -->
    <div class="logo"><h2>🎓 Graduation Gowns Ordering and Clearance</h2></div>
    <div class="user-info">
        <!-- ERROR 7: Fixed - Added null coalescing for current_user array keys -->
        <span class="user-badge">Welcome, <?= htmlspecialchars($current_user['full_name'] ?? 'Admin') ?> (<?= htmlspecialchars($current_user['role'] ?? 'Admin') ?>)</span>
        <a href="index.php" class="logout-btn">← Dashboard</a>
        <a href="logout.php" class="logout-btn" onclick="return confirm('Logout?')">Logout</a>
    </div>
</div>
<div class="container">
    <div style="margin-bottom: 15px;">
        <a href="customers.php" class="btn">← Back to Customers</a>
        <!-- ERROR 8: Fixed - Changed 'edit' parameter to match expected format -->
        <a href="edit_customer.php?id=<?= $customer['id'] ?>" class="btn btn-warning">✏️ Edit Customer</a>
    </div>

    <!-- Customer Information Card -->
    <div class="card">
        <div class="card-title">👤 Customer Information</div>
        <div class="info-grid">
            <!-- ERROR 9: Fixed - Added null coalescing for all customer fields -->
            <div class="info-item"><div class="info-label">Customer Code</div><div class="info-value"><?= htmlspecialchars($customer['customer_code'] ?? 'N/A') ?></div></div>
            <div class="info-item"><div class="info-label">Full Name</div><div class="info-value"><?= htmlspecialchars(($customer['first_name'] ?? '') . ' ' . ($customer['last_name'] ?? '')) ?></div></div>
            <div class="info-item"><div class="info-label">Email</div><div class="info-value"><?= htmlspecialchars($customer['email'] ?? 'N/A') ?></div></div>
            <div class="info-item"><div class="info-label">Phone</div><div class="info-value"><?= htmlspecialchars($customer['phone'] ?? 'N/A') ?></div></div>
            <div class="info-item"><div class="info-label">Alternative Phone</div><div class="info-value"><?= htmlspecialchars($customer['alternative_phone'] ?? '—') ?></div></div>
            <div class="info-item"><div class="info-label">Address</div><div class="info-value"><?= htmlspecialchars($customer['address'] ?? '') ?>, <?= htmlspecialchars($customer['city'] ?? '') ?> <?= htmlspecialchars($customer['state'] ?? '') ?> <?= htmlspecialchars($customer['zip_code'] ?? '') ?></div></div>
            <div class="info-item"><div class="info-label">ID Card</div><div class="info-value"><?= ucfirst(str_replace('_', ' ', $customer['id_card_type'] ?? 'N/A')) ?>: <?= htmlspecialchars($customer['id_card_number'] ?? '—') ?></div></div>
            <div class="info-item"><div class="info-label">Registration Date</div><div class="info-value"><?= $customer['registration_date'] ?? 'N/A' ?></div></div>
            <div class="info-item"><div class="info-label">Status</div><div class="info-value"><span class="status status-<?= $customer['status'] ?? 'inactive' ?>"><?= ucfirst($customer['status'] ?? 'Inactive') ?></span></div></div>
            <div class="info-item"><div class="info-label">Notes</div><div class="info-value"><?= nl2br(htmlspecialchars($customer['notes'] ?? '')) ?: '—' ?></div></div>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="stats-grid">
        <div class="stat-card"><div class="stat-number"><?= $total_rentals ?? 0 ?></div><div class="stat-label">Total Rentals</div></div>
        <div class="stat-card"><div class="stat-number"><?= $active_rentals ?? 0 ?></div><div class="stat-label">Active Rentals</div></div>
        <div class="stat-card"><div class="stat-number"><?= formatMoney($total_spent ?? 0) ?></div><div class="stat-label">Total Spent</div></div>
    </div>

    <!-- Rental History Card -->
    <div class="card">
        <div class="card-title">📋 Rental History</div>
        <?php if (count($rentals) > 0): ?>
        <table>
            <thead>
                <tr>
                    <th>Rental #</th>
                    <th>Date</th>
                    <th>Expected Return</th>
                    <th>Items</th>
                    <th>Total Amount</th>
                    <th>Paid</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rentals as $rental): 
                    // ERROR 10: Fixed - Changed paid_amount to use coalescing
                    $paid = $rental['paid_amount'] ?? 0;
                ?>
                <tr>
                    <!-- ERROR 11: Fixed - Changed rental_number to id or proper column name -->
                    <td><?= htmlspecialchars($rental['id'] ?? 'N/A') ?></td>
                    <td><?= date('Y-m-d', strtotime($rental['rental_date'] ?? 'now')) ?></td>
                    <td><?= $rental['expected_return_date'] ?? 'N/A' ?></td>
                    <td><?= $rental['total_items'] ?? 0 ?></td>
                    <td><?= formatMoney($rental['total_amount'] ?? 0) ?></td>
                    <td><?= formatMoney($paid) ?></td>
                    <td><span class="status status-<?= $rental['rental_status'] ?? 'pending' ?>"><?= ucfirst($rental['rental_status'] ?? 'Pending') ?></span></td>
                    <td><a href="rental_details.php?id=<?= $rental['id'] ?? 0 ?>" class="btn btn-sm">View</a></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php else: ?>
            <p>No rental history for this customer.</p>
        <?php endif; ?>
    </div>
</div>
</body>
</html>