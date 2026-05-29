<?php
// rental_details.php - View full details of a rental (Admin side)
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/session.php';

SessionManager::requireLogin();
$current_user = SessionManager::getCurrentUser();

$database = new Database();
$db = $database->getConnection();

$rental_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($rental_id == 0) {
    header("Location: rentals.php?error=Invalid rental ID");
    exit();
}

// Fetch rental main info with customer details
$stmt = $db->prepare("
    SELECT r.*, 
           c.first_name, c.last_name, c.email, c.phone, c.address, c.city,
           a.full_name as admin_name
    FROM rentals r
    LEFT JOIN customers c ON r.customer_id = c.id
    LEFT JOIN admins a ON r.admin_id = a.id
    WHERE r.id = ?
");
$stmt->execute([$rental_id]);
$rental = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$rental) {
    header("Location: rentals.php?error=Rental not found");
    exit();
}

// Fetch rental items (gowns)
$stmt = $db->prepare("
    SELECT ri.*, g.gown_name, g.gown_code, g.image
    FROM rental_items ri
    LEFT JOIN gowns g ON ri.gown_id = g.id
    WHERE ri.rental_id = ?
");
$stmt->execute([$rental_id]);
$rental_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch payments for this rental
$stmt = $db->prepare("
    SELECT * FROM payments 
    WHERE rental_id = ? 
    ORDER BY payment_date DESC
");
$stmt->execute([$rental_id]);
$payments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate total paid
$total_paid = array_sum(array_column($payments, 'amount'));
$balance_due = $rental['total_amount'] - $total_paid;

// Helper function to format currency
function formatMoney($amount) {
    return 'KSh ' . number_format($amount, 2);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rental Details - Gown Management System</title>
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
        .status-overdue { background: #f8d7da; color: #721c24; }
        .status-pending { background: #fff3cd; color: #856404; }
        .status-paid { background: #d4edda; color: #155724; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #eee; }
        th { background: #f8f9fa; color: #555; font-weight: 600; }
        .badge { padding: 4px 8px; border-radius: 4px; font-size: 12px; font-weight: bold; }
        .badge-warning { background: #ffc107; color: #333; }
        .btn { display: inline-block; padding: 8px 15px; background: #667eea; color: white; text-decoration: none; border-radius: 5px; margin-right: 10px; }
        .btn:hover { background: #5a67d8; }
        @media (max-width: 768px) {
            .header { flex-direction: column; gap: 10px; text-align: center; }
            th, td { font-size: 12px; padding: 8px; }
        }
    </style>
</head>
<body>
<div class="header">
    <div class="logo"><h2>graduation gowns ordering and clearance</h2></div>
    <div class="user-info">
        <span class="user-badge">Welcome, <?= htmlspecialchars($current_user['full_name']) ?> (<?= htmlspecialchars($current_user['role']) ?>)</span>
        <a href="index.php" class="logout-btn">← Dashboard</a>
        <a href="logout.php" class="logout-btn" onclick="return confirm('Logout?')">Logout</a>
    </div>
</div>
<div class="container">
    <div style="margin-bottom: 15px;">
        <a href="rentals.php" class="btn">← Back to Rentals</a>
        <a href="rentals.php?edit=<?= $rental_id ?>" class="btn">✏️ Edit Rental</a>
    </div>

    <!-- Rental Summary Card -->
    <div class="card">
        <div class="card-title">📋 Rental Summary</div>
        <div class="info-grid">
            <div class="info-item"><div class="info-label">Rental Number</div><div class="info-value"><?= htmlspecialchars($rental['rental_number']) ?></div></div>
            <div class="info-item"><div class="info-label">Status</div><div class="info-value"><span class="status status-<?= $rental['rental_status'] ?>"><?= ucfirst($rental['rental_status']) ?></span></div></div>
            <div class="info-item"><div class="info-label">Rental Date</div><div class="info-value"><?= date('Y-m-d H:i', strtotime($rental['rental_date'])) ?></div></div>
            <div class="info-item"><div class="info-label">Expected Return</div><div class="info-value"><?= $rental['expected_return_date'] ?></div></div>
            <div class="info-item"><div class="info-label">Actual Return</div><div class="info-value"><?= $rental['actual_return_date'] ?: 'Not returned yet' ?></div></div>
            <div class="info-item"><div class="info-label">Total Amount</div><div class="info-value"><?= formatMoney($rental['total_amount']) ?></div></div>
            <div class="info-item"><div class="info-label">Amount Paid</div><div class="info-value"><?= formatMoney($total_paid) ?></div></div>
            <div class="info-item"><div class="info-label">Balance Due</div><div class="info-value"><?= formatMoney($balance_due) ?></div></div>
            <div class="info-item"><div class="info-label">Payment Status</div><div class="info-value"><span class="status status-<?= $rental['payment_status'] ?>"><?= ucfirst($rental['payment_status']) ?></span></div></div>
            <div class="info-item"><div class="info-label">Processed By</div><div class="info-value"><?= htmlspecialchars($rental['admin_name']) ?></div></div>
            <div class="info-item"><div class="info-label">Notes</div><div class="info-value"><?= nl2br(htmlspecialchars($rental['notes'])) ?: '—' ?></div></div>
        </div>
    </div>

    <!-- Customer Information Card -->
    <div class="card">
        <div class="card-title">👤 Customer Information</div>
        <div class="info-grid">
            <div class="info-item"><div class="info-label">Full Name</div><div class="info-value"><?= htmlspecialchars($rental['first_name'] . ' ' . $rental['last_name']) ?></div></div>
            <div class="info-item"><div class="info-label">Email</div><div class="info-value"><?= htmlspecialchars($rental['email']) ?></div></div>
            <div class="info-item"><div class="info-label">Phone</div><div class="info-value"><?= htmlspecialchars($rental['phone']) ?></div></div>
            <div class="info-item"><div class="info-label">Address</div><div class="info-value"><?= htmlspecialchars($rental['address']) ?>, <?= htmlspecialchars($rental['city']) ?></div></div>
        </div>
    </div>

    <!-- Rental Items Card -->
    <div class="card">
        <div class="card-title">👗 Gowns Rented</div>
        <table>
            <thead>
                <tr><th>Image</th><th>Gown Code</th><th>Gown Name</th><th>Qty</th><th>Price/Day</th><th>Days</th><th>Subtotal</th><th>Return Condition</th></tr>
            </thead>
            <tbody>
                <?php foreach ($rental_items as $item): ?>
                <tr>
                    <td>
                        <?php if (!empty($item['image']) && file_exists(__DIR__ . '/uploads/gowns/' . $item['image'])): ?>
                            <img src="uploads/gowns/<?= htmlspecialchars($item['image']) ?>" width="40" height="40" style="object-fit:cover; border-radius:5px;">
                        <?php else: ?>
                            —
                        <?php endif; ?>
                    </td>
                    <td><?= htmlspecialchars($item['gown_code']) ?></td>
                    <td><?= htmlspecialchars($item['gown_name']) ?></td>
                    <td><?= $item['quantity'] ?></td>
                    <td><?= formatMoney($item['price_per_day']) ?></td>
                    <td><?= $item['total_days'] ?></td>
                    <td><?= formatMoney($item['subtotal']) ?></td>
                    <td><?= ucfirst($item['return_condition'] ?? '—') ?></td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($rental_items)): ?>
                <tr><td colspan="8" style="text-align:center;">No gowns found for this rental.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Payments Card -->
    <div class="card">
        <div class="card-title">💰 Payment Transactions</div>
        <?php if (count($payments) > 0): ?>
        <table>
            <thead>
                <tr><th>Payment #</th><th>Date</th><th>Amount</th><th>Type</th><th>Method</th><th>Status</th><th>Receipt</th></tr>
            </thead>
            <tbody>
                <?php foreach ($payments as $pay): ?>
                <tr>
                    <td><?= htmlspecialchars($pay['payment_number']) ?></td>
                    <td><?= date('Y-m-d H:i', strtotime($pay['payment_date'])) ?></td>
                    <td><?= formatMoney($pay['amount']) ?></td>
                    <td><?= ucfirst(str_replace('_', ' ', $pay['payment_type'])) ?></td>
                    <td><?= ucfirst($pay['payment_method']) ?></td>
                    <td><span class="status status-<?= $pay['status'] ?>"><?= ucfirst($pay['status']) ?></span></td>
                    <td><?= htmlspecialchars($pay['receipt_number']) ?: '—' ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php else: ?>
            <p>No payments recorded for this rental.</p>
        <?php endif; ?>
        <div style="margin-top:15px;">
            <a href="payments.php?rental_id=<?= $rental_id ?>" class="btn">➕ Add Payment</a>
        </div>
    </div>
</div>
</body>
</html>