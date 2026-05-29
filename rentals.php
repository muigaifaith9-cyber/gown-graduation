<?php
// rentals.php - Rental Management
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/session.php';
SessionManager::requireLogin();
$current_user = SessionManager::getCurrentUser();
$database = new Database();
$db = $database->getConnection();

// Delete
if (isset($_GET['delete'])) {
    $db->prepare("DELETE FROM rentals WHERE id=?")->execute([$_GET['delete']]);
    header("Location: rentals.php?msg=deleted");
    exit;
}

// Edit fetch
$edit_rental = null;
if (isset($_GET['edit'])) {
    $stmt = $db->prepare("SELECT * FROM rentals WHERE id=?");
    $stmt->execute([$_GET['edit']]);
    $edit_rental = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Add/Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_rental'])) {
    $rental_number = trim($_POST['rental_number']);
    $customer_id = $_POST['customer_id'];
    $admin_id = $current_user['id'];
    $rental_date = $_POST['rental_date'];
    $expected_return = $_POST['expected_return_date'];
    $total_amount = $_POST['total_amount'];
    $payment_status = $_POST['payment_status'];
    $rental_status = $_POST['rental_status'];
    $notes = trim($_POST['notes']);

    $errors = [];
    if (empty($rental_number)) $errors[] = "Rental number required";
    if (empty($customer_id)) $errors[] = "Customer required";
    if (empty($rental_date)) $errors[] = "Rental date required";

    if (empty($errors)) {
        try {
            if (!empty($_POST['rental_id'])) {
                $stmt = $db->prepare("UPDATE rentals SET rental_number=?, customer_id=?, admin_id=?, rental_date=?, expected_return_date=?, total_amount=?, payment_status=?, rental_status=?, notes=? WHERE id=?");
                $stmt->execute([$rental_number, $customer_id, $admin_id, $rental_date, $expected_return, $total_amount, $payment_status, $rental_status, $notes, $_POST['rental_id']]);
                $success = "Rental updated.";
                $edit_rental = null;
            } else {
                $stmt = $db->prepare("INSERT INTO rentals (rental_number, customer_id, admin_id, rental_date, expected_return_date, total_amount, payment_status, rental_status, notes, created_at) VALUES (?,?,?,?,?,?,?,?,?, NOW())");
                $stmt->execute([$rental_number, $customer_id, $admin_id, $rental_date, $expected_return, $total_amount, $payment_status, $rental_status, $notes]);
                $success = "Rental created.";
            }
        } catch (PDOException $e) {
            $error = "DB error: " . $e->getMessage();
        }
    } else {
        $error = implode("<br>", $errors);
    }
}

// Dropdown data
$customers = $db->query("SELECT id, customer_code, first_name, last_name FROM customers WHERE status='active'")->fetchAll(PDO::FETCH_ASSOC);

// Pagination & search
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page-1)*$limit;
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$where = "";
$params = [];
if ($search) {
    $where = "WHERE r.rental_number LIKE ? OR CONCAT(c.first_name,' ',c.last_name) LIKE ?";
    $like = "%$search%";
    $params = [$like, $like];
}
$total = $db->prepare("SELECT COUNT(*) FROM rentals r LEFT JOIN customers c ON r.customer_id = c.id $where");
$total->execute($params);
$total_rows = $total->fetchColumn();
$total_pages = ceil($total_rows / $limit);

$sql = "SELECT r.*, CONCAT(c.first_name,' ',c.last_name) as customer_name FROM rentals r LEFT JOIN customers c ON r.customer_id = c.id $where ORDER BY r.id DESC LIMIT $limit OFFSET $offset";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$rentals = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Rentals - Gown Management System</title>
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
        .status-reserved { background: #fff3cd; color: #856404; }
        .status-checked_out { background: #cce5ff; color: #004085; }
        .status-returned { background: #d4edda; color: #155724; }
        .status-cancelled { background: #f8d7da; color: #721c24; }
        .status-overdue { background: #f8d7da; color: #721c24; }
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
    <button onclick="toggleForm()" class="btn btn-primary" id="toggleBtn">+ New Rental</button>
    <div class="form-container" id="rentalForm">
        <div class="form-title"><?= $edit_rental ? 'Edit Rental' : 'Create Rental' ?></div>
        <form method="POST">
            <?php if ($edit_rental): ?>
                <input type="hidden" name="rental_id" value="<?= $edit_rental['id'] ?>">
            <?php endif; ?>
            <div class="form-grid">
                <div class="form-group"><label>Rental Number *</label><input type="text" name="rental_number" required value="<?= $edit_rental ? htmlspecialchars($edit_rental['rental_number']) : '' ?>"></div>
                <div class="form-group"><label>Customer *</label><select name="customer_id"><?php foreach($customers as $c): ?><option value="<?= $c['id'] ?>" <?= ($edit_rental && $edit_rental['customer_id'] == $c['id']) ? 'selected' : '' ?>><?= htmlspecialchars($c['customer_code'].' - '.$c['first_name'].' '.$c['last_name']) ?></option><?php endforeach; ?></select></div>
                <div class="form-group"><label>Rental Date</label><input type="datetime-local" name="rental_date" value="<?= $edit_rental ? date('Y-m-d\TH:i', strtotime($edit_rental['rental_date'])) : date('Y-m-d\TH:i') ?>"></div>
                <div class="form-group"><label>Expected Return Date</label><input type="date" name="expected_return_date" value="<?= $edit_rental ? $edit_rental['expected_return_date'] : date('Y-m-d', strtotime('+3 days')) ?>"></div>
                <div class="form-group"><label>Total Amount ($)</label><input type="number" step="0.01" name="total_amount" value="<?= $edit_rental ? $edit_rental['total_amount'] : 0 ?>"></div>
                <div class="form-group"><label>Payment Status</label><select name="payment_status"><option>pending</option><option>partial</option><option>paid</option><option>refunded</option></select></div>
                <div class="form-group"><label>Rental Status</label><select name="rental_status"><option>reserved</option><option>checked_out</option><option>extended</option><option>returned</option><option>cancelled</option><option>overdue</option></select></div>
                <div class="form-group"><label>Notes</label><textarea name="notes"><?= $edit_rental ? htmlspecialchars($edit_rental['notes']) : '' ?></textarea></div>
            </div>
            <div class="form-buttons">
                <button type="button" onclick="toggleForm()" class="btn" style="background:#6c757d; color:white;">Cancel</button>
                <button type="submit" name="save_rental" class="btn btn-primary">Save Rental</button>
            </div>
        </form>
    </div>

    <?php if (isset($success)): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>
    <?php if (isset($error)): ?><div class="alert alert-error"><?= $error ?></div><?php endif; ?>

    <div class="table-container">
        <div class="table-header">
            <h3>📋 Rental List</h3>
            <div class="search-box">
                <form method="GET">
                    <input type="text" name="search" placeholder="Search rental # or customer..." value="<?= htmlspecialchars($search) ?>">
                    <button type="submit" class="btn btn-primary btn-sm">Search</button>
                    <?php if ($search): ?>
                        <a href="rentals.php" class="btn btn-sm" style="background:#6c757d; color:white;">Clear</a>
                    <?php endif; ?>
                </form>
            </div>
        </div>
        <table>
            <thead>
                <tr><th>Rental #</th><th>Customer</th><th>Rental Date</th><th>Expected Return</th><th>Total ($)</th><th>Payment</th><th>Status</th><th>Actions</th></tr>
            </thead>
            <tbody>
                <?php foreach ($rentals as $r): ?>
                <tr>
                    <td><?= htmlspecialchars($r['rental_number']) ?></td>
                    <td><?= htmlspecialchars($r['customer_name']) ?></td>
                    <td><?= date('Y-m-d H:i', strtotime($r['rental_date'])) ?></td>
                    <td><?= $r['expected_return_date'] ?></td>
                    <td>$<?= number_format($r['total_amount'], 2) ?></td>
                    <td><?= ucfirst($r['payment_status']) ?></td>
                    <td><span class="status status-<?= str_replace(' ', '_', $r['rental_status']) ?>"><?= ucfirst($r['rental_status']) ?></span></td>
                    <td>
                        <a href="?edit=<?= $r['id'] ?>" class="btn btn-warning btn-sm">Edit</a>
                        <a href="?delete=<?= $r['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete this rental?')">Delete</a>
                        <a href="rental_details.php?id=<?= $r['id'] ?>" class="btn btn-primary btn-sm">View</a>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($rentals)): ?>
                    <tr><td colspan="8" style="text-align: center;">No rentals found.</td></tr>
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
    <?php if ($edit_rental): ?>
        document.getElementById('rentalForm').classList.add('active');
        document.getElementById('toggleBtn').innerText = 'Cancel';
    <?php endif; ?>
    function toggleForm() {
        let f = document.getElementById('rentalForm');
        let b = document.getElementById('toggleBtn');
        if (f.classList.contains('active')) {
            f.classList.remove('active');
            b.innerText = '+ New Rental';
            if (window.location.href.indexOf('edit=') > -1) window.location.href = 'rentals.php';
        } else {
            f.classList.add('active');
            b.innerText = 'Cancel';
        }
    }
</script>
</body>
</html>