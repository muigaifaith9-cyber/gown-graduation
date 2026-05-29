<?php
// payments.php - Payment Management
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/session.php';
SessionManager::requireLogin();
$current_user = SessionManager::getCurrentUser();
$database = new Database();
$db = $database->getConnection();

// Delete
if (isset($_GET['delete'])) {
    $db->prepare("DELETE FROM payments WHERE id=?")->execute([$_GET['delete']]);
    header("Location: payments.php?msg=deleted");
    exit;
}

// Edit fetch
$edit_payment = null;
if (isset($_GET['edit'])) {
    $stmt = $db->prepare("SELECT * FROM payments WHERE id=?");
    $stmt->execute([$_GET['edit']]);
    $edit_payment = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Add/Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_payment'])) {
    $payment_number = trim($_POST['payment_number']);
    $rental_id = $_POST['rental_id'];
    $customer_id = $_POST['customer_id'];
    $admin_id = $current_user['id'];
    $payment_date = $_POST['payment_date'];
    $amount = $_POST['amount'];
    $payment_type = $_POST['payment_type'];
    $payment_method = $_POST['payment_method'];
    $transaction_id = trim($_POST['transaction_id']);
    $receipt_number = trim($_POST['receipt_number']);
    $notes = trim($_POST['notes']);
    $status = $_POST['status'];

    $errors = [];
    if (empty($payment_number)) $errors[] = "Payment number required";
    if (empty($rental_id)) $errors[] = "Rental required";
    if ($amount <= 0) $errors[] = "Amount must be > 0";

    if (empty($errors)) {
        try {
            if (!empty($_POST['payment_id'])) {
                $stmt = $db->prepare("UPDATE payments SET payment_number=?, rental_id=?, customer_id=?, admin_id=?, payment_date=?, amount=?, payment_type=?, payment_method=?, transaction_id=?, receipt_number=?, notes=?, status=? WHERE id=?");
                $stmt->execute([$payment_number, $rental_id, $customer_id, $admin_id, $payment_date, $amount, $payment_type, $payment_method, $transaction_id, $receipt_number, $notes, $status, $_POST['payment_id']]);
                $success = "Payment updated.";
                $edit_payment = null;
            } else {
                $stmt = $db->prepare("INSERT INTO payments (payment_number, rental_id, customer_id, admin_id, payment_date, amount, payment_type, payment_method, transaction_id, receipt_number, notes, status, created_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?, NOW())");
                $stmt->execute([$payment_number, $rental_id, $customer_id, $admin_id, $payment_date, $amount, $payment_type, $payment_method, $transaction_id, $receipt_number, $notes, $status]);
                $success = "Payment recorded.";
            }
        } catch (PDOException $e) {
            $error = "DB error: " . $e->getMessage();
        }
    } else {
        $error = implode("<br>", $errors);
    }
}

// Dropdowns
$rentals = $db->query("SELECT id, rental_number FROM rentals ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
$customers = $db->query("SELECT id, customer_code, first_name, last_name FROM customers")->fetchAll(PDO::FETCH_ASSOC);

// Pagination & search
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page-1)*$limit;
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$where = "";
$params = [];
if ($search) {
    $where = "WHERE p.payment_number LIKE ? OR c.first_name LIKE ? OR c.last_name LIKE ? OR r.rental_number LIKE ?";
    $like = "%$search%";
    $params = [$like, $like, $like, $like];
}
$total = $db->prepare("SELECT COUNT(*) FROM payments p LEFT JOIN customers c ON p.customer_id = c.id LEFT JOIN rentals r ON p.rental_id = r.id $where");
$total->execute($params);
$total_rows = $total->fetchColumn();
$total_pages = ceil($total_rows / $limit);

$sql = "SELECT p.*, CONCAT(c.first_name,' ',c.last_name) as customer_name, r.rental_number FROM payments p LEFT JOIN customers c ON p.customer_id = c.id LEFT JOIN rentals r ON p.rental_id = r.id $where ORDER BY p.id DESC LIMIT $limit OFFSET $offset";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$payments = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Payments - Gown Management System</title>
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
        .container { max-width: 1400px; margin: 20px auto; padding: 0 20px; }
        .btn {
            display: inline-block;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            transition: 0.3s;
        }
        .btn-primary { background: linear-gradient(135deg, #667eea, #764ba2); color: white; }
        .btn-warning { background: #ffc107; color: #333; }
        .btn-danger { background: #dc3545; color: white; }
        .btn-sm { padding: 5px 10px; font-size: 12px; }
        .btn:hover { transform: translateY(-2px); opacity: 0.9; }
        .form-container {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            display: none;
        }
        .form-container.active { display: block; }
        .form-title { font-size: 20px; margin-bottom: 20px; color: #333; border-left: 4px solid #667eea; padding-left: 15px; }
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
        }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; color: #555; font-weight: 500; }
        input, select, textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
        }
        input:focus, select:focus, textarea:focus { outline: none; border-color: #667eea; }
        .form-buttons { margin-top: 20px; text-align: right; }
        .table-container {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        .table-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            flex-wrap: wrap;
            gap: 15px;
        }
        .search-box input {
            padding: 10px;
            width: 300px;
            border: 1px solid #ddd;
            border-radius: 5px;
        }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #eee; }
        th { background: #f8f9fa; color: #555; font-weight: 600; }
        tr:hover { background: #f8f9fa; }
        .status {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
            display: inline-block;
        }
        .status-completed { background: #d4edda; color: #155724; }
        .status-pending { background: #fff3cd; color: #856404; }
        .status-failed { background: #f8d7da; color: #721c24; }
        .status-refunded { background: #d1d1d1; color: #333; }
        .alert {
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        .alert-success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .alert-error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .pagination {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-top: 20px;
        }
        .pagination a, .pagination span {
            padding: 8px 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            text-decoration: none;
            color: #667eea;
        }
        .pagination .active {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            border: none;
        }
        @media (max-width: 768px) {
            .header { flex-direction: column; gap: 10px; text-align: center; }
            .table-header { flex-direction: column; }
            .search-box input { width: 100%; }
            th, td { font-size: 12px; padding: 8px; }
        }
    </style>
</head>
<body>
<div class="header">
    <div class="logo"><h2>graduation gowns ordering and clearance </h2></div>
    <div class="user-info">
        <span class="user-badge">Welcome, <?= htmlspecialchars($current_user['full_name']) ?> (<?= htmlspecialchars($current_user['role']) ?>)</span>
        <a href="index.php" class="logout-btn">← Dashboard</a>
        <a href="logout.php" class="logout-btn" onclick="return confirm('Logout?')">Logout</a>
    </div>
</div>
<div class="container">
    <button onclick="toggleForm()" class="btn btn-primary" id="toggleBtn">+ New Payment</button>
    <div class="form-container" id="paymentForm">
        <div class="form-title"><?= $edit_payment ? 'Edit Payment' : 'Record Payment' ?></div>
        <form method="POST">
            <?php if ($edit_payment): ?>
                <input type="hidden" name="payment_id" value="<?= $edit_payment['id'] ?>">
            <?php endif; ?>
            <div class="form-grid">
                <div class="form-group"><label>Payment Number *</label><input type="text" name="payment_number" required value="<?= $edit_payment ? htmlspecialchars($edit_payment['payment_number']) : '' ?>"></div>
                <div class="form-group"><label>Rental *</label><select name="rental_id"><?php foreach($rentals as $r): ?><option value="<?= $r['id'] ?>" <?= ($edit_payment && $edit_payment['rental_id'] == $r['id']) ? 'selected' : '' ?>><?= htmlspecialchars($r['rental_number']) ?></option><?php endforeach; ?></select></div>
                <div class="form-group"><label>Customer</label><select name="customer_id"><?php foreach($customers as $c): ?><option value="<?= $c['id'] ?>" <?= ($edit_payment && $edit_payment['customer_id'] == $c['id']) ? 'selected' : '' ?>><?= htmlspecialchars($c['customer_code'].' - '.$c['first_name'].' '.$c['last_name']) ?></option><?php endforeach; ?></select></div>
                <div class="form-group"><label>Payment Date</label><input type="datetime-local" name="payment_date" value="<?= $edit_payment ? date('Y-m-d\TH:i', strtotime($edit_payment['payment_date'])) : date('Y-m-d\TH:i') ?>"></div>
                <div class="form-group"><label>Amount ($) *</label><input type="number" step="0.01" name="amount" required value="<?= $edit_payment ? $edit_payment['amount'] : 0 ?>"></div>
                <div class="form-group"><label>Payment Type</label><select name="payment_type"><option>rental</option><option>security_deposit</option><option>late_fee</option><option>damage_charge</option><option>refund</option></select></div>
                <div class="form-group"><label>Payment Method</label><select name="payment_method"><option>cash</option><option>credit_card</option><option>debit_card</option><option>mobile_money</option><option>bank_transfer</option></select></div>
                <div class="form-group"><label>Transaction ID</label><input type="text" name="transaction_id" value="<?= $edit_payment ? htmlspecialchars($edit_payment['transaction_id']) : '' ?>"></div>
                <div class="form-group"><label>Receipt Number</label><input type="text" name="receipt_number" value="<?= $edit_payment ? htmlspecialchars($edit_payment['receipt_number']) : '' ?>"></div>
                <div class="form-group"><label>Notes</label><textarea name="notes"><?= $edit_payment ? htmlspecialchars($edit_payment['notes']) : '' ?></textarea></div>
                <div class="form-group"><label>Status</label><select name="status"><option>pending</option><option>completed</option><option>failed</option><option>refunded</option></select></div>
            </div>
            <div class="form-buttons">
                <button type="button" onclick="toggleForm()" class="btn" style="background:#6c757d; color:white;">Cancel</button>
                <button type="submit" name="save_payment" class="btn btn-primary">Save Payment</button>
            </div>
        </form>
    </div>

    <?php if (isset($success)): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>
    <?php if (isset($error)): ?><div class="alert alert-error"><?= $error ?></div><?php endif; ?>

    <div class="table-container">
        <div class="table-header">
            <h3>💰 Payment Transactions</h3>
            <div class="search-box">
                <form method="GET">
                    <input type="text" name="search" placeholder="Search payment #, customer, rental..." value="<?= htmlspecialchars($search) ?>">
                    <button type="submit" class="btn btn-primary btn-sm">Search</button>
                    <?php if ($search): ?>
                        <a href="payments.php" class="btn btn-sm" style="background:#6c757d; color:white;">Clear</a>
                    <?php endif; ?>
                </form>
            </div>
        </div>
        <table>
            <thead>
                <tr><th>Payment #</th><th>Rental</th><th>Customer</th><th>Date</th><th>Amount ($)</th><th>Method</th><th>Status</th><th>Actions</th></tr>
            </thead>
            <tbody>
                <?php foreach ($payments as $p): ?>
                <tr>
                    <td><?= htmlspecialchars($p['payment_number']) ?></td>
                    <td><?= htmlspecialchars($p['rental_number']) ?></td>
                    <td><?= htmlspecialchars($p['customer_name']) ?></td>
                    <td><?= date('Y-m-d H:i', strtotime($p['payment_date'])) ?></td>
                    <td>$<?= number_format($p['amount'], 2) ?></td>
                    <td><?= ucfirst($p['payment_method']) ?></td>
                    <td><span class="status status-<?= $p['status'] ?>"><?= ucfirst($p['status']) ?></span></td>
                    <td>
                        <a href="?edit=<?= $p['id'] ?>" class="btn btn-warning btn-sm">Edit</a>
                        <a href="?delete=<?= $p['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete this payment?')">Delete</a>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($payments)): ?>
                    <tr><td colspan="8" style="text-align: center;">No payments found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
        <?php if ($total_pages > 1): ?>
        <div class="pagination">
            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                <?php if ($i == $page): ?>
                    <span class="active"><?= $i ?></span>
                <?php else: ?>
                    <a href="?page=<?= $i ?>&search=<?= urlencode($search) ?>"><?= $i ?></a>
                <?php endif; ?>
            <?php endfor; ?>
        </div>
        <?php endif; ?>
    </div>
</div>
<script>
    <?php if ($edit_payment): ?>
        document.getElementById('paymentForm').classList.add('active');
        document.getElementById('toggleBtn').innerText = 'Cancel';
    <?php endif; ?>
    function toggleForm() {
        let f = document.getElementById('paymentForm');
        let b = document.getElementById('toggleBtn');
        if (f.classList.contains('active')) {
            f.classList.remove('active');
            b.innerText = '+ New Payment';
            if (window.location.href.indexOf('edit=') > -1) window.location.href = 'payments.php';
        } else {
            f.classList.add('active');
            b.innerText = 'Cancel';
        }
    }
</script>
</body>
</html>