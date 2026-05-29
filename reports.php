<?php
// reports.php - Dashboard Reports with Excel Export
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/session.php';
SessionManager::requireLogin();
$current_user = SessionManager::getCurrentUser();
$database = new Database();
$db = $database->getConnection();

// Helper function to format currency
function formatMoney($amount) {
    return 'KSh ' . number_format($amount, 2);
}

// Fetch all data (used both for display and export)
$monthly_rev = $db->query("SELECT DATE_FORMAT(payment_date, '%Y-%m') as month, SUM(amount) as total FROM payments WHERE status='completed' GROUP BY month ORDER BY month DESC LIMIT 6")->fetchAll(PDO::FETCH_ASSOC);

$popular = $db->query("SELECT g.gown_name, COUNT(ri.id) as rental_count FROM rental_items ri JOIN gowns g ON ri.gown_id = g.id GROUP BY ri.gown_id ORDER BY rental_count DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);

$method_rev = $db->query("SELECT payment_method, SUM(amount) as total FROM payments WHERE status='completed' GROUP BY payment_method")->fetchAll(PDO::FETCH_ASSOC);

$outstanding = $db->query("SELECT SUM(balance_due) as total_owing FROM rentals WHERE balance_due > 0")->fetchColumn();

// Handle Excel Export
if (isset($_POST['export_excel'])) {
    // Set headers to force download as Excel (CSV format)
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="gown_system_report_' . date('Y-m-d') . '.csv"');
    
    // Create output stream
    $output = fopen('php://output', 'w');
    
    // Add UTF-8 BOM for Excel compatibility
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    
    // Title
    fputcsv($output, ['GOWN MANAGEMENT SYSTEM REPORT']);
    fputcsv($output, ['Generated on: ' . date('Y-m-d H:i:s')]);
    fputcsv($output, []);
    
    // 1. Outstanding Balance
    fputcsv($output, ['OUTSTANDING BALANCE']);
    fputcsv($output, ['Total Outstanding', formatMoney($outstanding)]);
    fputcsv($output, []);
    
    // 2. Monthly Revenue (Last 6 months)
    fputcsv($output, ['MONTHLY REVENUE (Last 6 months)']);
    fputcsv($output, ['Month', 'Revenue']);
    foreach ($monthly_rev as $row) {
        fputcsv($output, [$row['month'], formatMoney($row['total'])]);
    }
    fputcsv($output, []);
    
    // 3. Most Popular Gowns
    fputcsv($output, ['MOST POPULAR GOWNS']);
    fputcsv($output, ['Gown Name', 'Times Rented']);
    foreach ($popular as $row) {
        fputcsv($output, [$row['gown_name'], $row['rental_count']]);
    }
    fputcsv($output, []);
    
    // 4. Revenue by Payment Method
    fputcsv($output, ['REVENUE BY PAYMENT METHOD']);
    fputcsv($output, ['Payment Method', 'Total']);
    foreach ($method_rev as $row) {
        fputcsv($output, [ucfirst($row['payment_method']), formatMoney($row['total'])]);
    }
    fputcsv($output, []);
    
    // 5. Additional Summary
    fputcsv($output, ['SUMMARY']);
    fputcsv($output, ['Total Monthly Revenue (Last 6 months)', formatMoney(array_sum(array_column($monthly_rev, 'total')))]);
    fputcsv($output, ['Total Revenue by Method', formatMoney(array_sum(array_column($method_rev, 'total')))]);
    
    fclose($output);
    exit();
}

// For display, store last generated timestamp (optional)
$last_generated = isset($_SESSION['last_report']) ? $_SESSION['last_report'] : date('Y-m-d H:i:s');
if (isset($_POST['refresh_view'])) {
    $_SESSION['last_report'] = date('Y-m-d H:i:s');
    $last_generated = $_SESSION['last_report'];
    // Data is already refetched above
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Reports - Gown System</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f5f7fb; }
        .header {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
        }
        .header a { color: white; text-decoration: none; }
        .container { max-width: 1200px; margin: 20px auto; padding: 20px; }
        .card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }
        h3 { color: #333; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #eee; }
        th { background: #f8f9fa; color: #555; }
        .stat-number { font-size: 32px; font-weight: bold; color: #667eea; }
        .btn {
            display: inline-block;
            padding: 10px 20px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            font-weight: bold;
            margin-left: 10px;
        }
        .btn-excel { background: linear-gradient(135deg, #1e7e34, #28a745); }
        .btn:hover { transform: translateY(-2px); opacity: 0.9; }
        .last-generated { font-size: 12px; color: #666; margin-top: 10px; text-align: right; }
        @media (max-width: 768px) {
            .header { flex-direction: column; gap: 10px; text-align: center; }
            th, td { font-size: 12px; padding: 8px; }
            .btn { margin: 5px; }
        }
    </style>
</head>
<body>
<div class="header">
    <h2>📊 Reports & Analytics</h2>
    <div>Welcome <?= htmlspecialchars($current_user['full_name']) ?> | <a href="logout.php">Logout</a></div>
</div>
<div class="container">
    <!-- Action Buttons -->
    <div style="margin-bottom: 20px; text-align: right;">
        <form method="POST" style="display: inline-block;">
            <button type="submit" name="refresh_view" class="btn">🔄 Refresh View</button>
        </form>
        <form method="POST" style="display: inline-block;">
            <button type="submit" name="export_excel" class="btn btn-excel">📊 Generate Excel Report</button>
        </form>
        <div class="last-generated">Last refreshed: <?= $last_generated ?></div>
    </div>

    <!-- Outstanding Balance Card -->
    <div class="card">
        <div class="card-header">
            <h3>💰 Outstanding Balance</h3>
        </div>
        <div class="stat-number">KSh <?= number_format($outstanding, 2) ?></div>
    </div>

    <!-- Monthly Revenue Card -->
    <div class="card">
        <h3>📈 Monthly Revenue (Last 6 months)</h3>
        <table>
            <thead><tr><th>Month</th><th>Revenue</th></tr></thead>
            <tbody>
                <?php foreach ($monthly_rev as $m): ?>
                <tr><td><?= $m['month'] ?></td><td>KSh <?= number_format($m['total'], 2) ?></td></tr>
                <?php endforeach; ?>
                <?php if (empty($monthly_rev)): ?>
                <tr><td colspan="2">No payment data available.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Most Popular Gowns Card -->
    <div class="card">
        <h3>👗 Most Popular Gowns</h3>
        <table>
            <thead><tr><th>Gown</th><th>Times Rented</th></tr></thead>
            <tbody>
                <?php foreach ($popular as $p): ?>
                <td><?= htmlspecialchars($p['gown_name']) ?></td><td><?= $p['rental_count'] ?></td></tr>
                <?php endforeach; ?>
                <?php if (empty($popular)): ?>
                <tr><td colspan="2">No rental data available.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Revenue by Payment Method Card -->
    <div class="card">
        <h3>💳 Revenue by Payment Method</h3>
        <table>
            <thead><tr><th>Method</th><th>Total</th></tr></thead>
            <tbody>
                <?php foreach ($method_rev as $m): ?>
                <td><?= ucfirst($m['payment_method']) ?></td><td>KSh <?= number_format($m['total'], 2) ?></td></tr>
                <?php endforeach; ?>
                <?php if (empty($method_rev)): ?>
                <td><td colspan="2">No payment method data available.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
</body>
</html>