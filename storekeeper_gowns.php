<?php
// store_keeper_gowns.php - Store Keeper Inventory Management
require_once __DIR__ . '/config.php';
session_start();

if (!isset($_SESSION['store_keeper_logged_in']) || $_SESSION['store_keeper_logged_in'] !== true) {
    header("Location: store_keeper_login.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();

// Search and pagination
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

$where = "";
$params = [];
if ($search) {
    $where = "WHERE gown_name LIKE ? OR gown_code LIKE ?";
    $like = "%$search%";
    $params = [$like, $like];
}

$total_stmt = $db->prepare("SELECT COUNT(*) FROM gowns $where");
$total_stmt->execute($params);
$total = $total_stmt->fetchColumn();
$total_pages = ceil($total / $limit);

$sql = "SELECT * FROM gowns $where ORDER BY id DESC LIMIT $limit OFFSET $offset";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$gowns = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Update stock
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_stock'])) {
    $gown_id = $_POST['gown_id'];
    $new_quantity = (int)$_POST['quantity_available'];
    
    $update = $db->prepare("UPDATE gowns SET quantity_available = ? WHERE id = ?");
    if ($update->execute([$new_quantity, $gown_id])) {
        $success = "Stock updated successfully!";
        // Refresh data
        $stmt->execute($params);
        $gowns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $error = "Failed to update stock.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>🎓 Inventory Management - Store Keeper</title>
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
        .nav a { color: white; text-decoration: none; margin-left: 20px; padding: 8px 15px; border-radius: 5px; }
        .nav a:hover { background: rgba(255,255,255,0.2); }
        .user-info { display: flex; align-items: center; gap: 20px; }
        .logout-btn { background: rgba(255,255,255,0.2); padding: 8px 20px; border-radius: 5px; text-decoration: none; color: white; }
        .container { max-width: 1400px; margin: 20px auto; padding: 0 20px; }
        .btn { display: inline-block; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; text-decoration: none; font-size: 14px; }
        .btn-primary { background: #11998e; color: white; }
        .btn-sm { padding: 5px 10px; font-size: 12px; }
        .btn-warning { background: #ffc107; color: #333; }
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
        .search-box input { padding: 10px; width: 300px; border: 1px solid #ddd; border-radius: 5px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #eee; }
        th { background: #f8f9fa; }
        .stock-form { display: flex; gap: 5px; align-items: center; }
        .stock-form input { width: 80px; padding: 5px; text-align: center; }
        .low-stock { color: #e67e22; font-weight: bold; }
        .out-stock { color: #e74c3c; font-weight: bold; }
        .alert { padding: 15px; border-radius: 5px; margin-bottom: 20px; }
        .alert-success { background: #d4edda; color: #155724; }
        .alert-error { background: #f8d7da; color: #721c24; }
        .pagination { display: flex; justify-content: center; gap: 10px; margin-top: 20px; }
        .pagination a, .pagination span { padding: 8px 12px; border: 1px solid #ddd; border-radius: 5px; text-decoration: none; color: #11998e; }
        .pagination .active { background: #11998e; color: white; border: none; }
        @media (max-width: 768px) {
            .header { flex-direction: column; gap: 10px; text-align: center; }
            th, td { font-size: 12px; padding: 8px; }
            .stock-form input { width: 60px; }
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
        <span>👋 <?= htmlspecialchars($_SESSION['store_keeper_name']) ?></span>
        <a href="logout.php" class="logout-btn">Logout</a>
    </div>
</div>

<div class="container">
    <?php if (isset($success)): ?>
        <div class="alert alert-success"><?= $success ?></div>
    <?php endif; ?>
    <?php if (isset($error)): ?>
        <div class="alert alert-error"><?= $error ?></div>
    <?php endif; ?>
    
    <div class="table-container">
        <div class="table-header">
            <h3>📦 Gown Inventory</h3>
            <div class="search-box">
                <form method="GET">
                    <input type="text" name="search" placeholder="Search by code or name..." value="<?= htmlspecialchars($search) ?>">
                    <button type="submit" class="btn btn-primary btn-sm">Search</button>
                    <?php if ($search): ?>
                        <a href="store_keeper_gowns.php" class="btn btn-sm" style="background:#6c757d; color:white;">Clear</a>
                    <?php endif; ?>
                </form>
            </div>
        </div>
        
        <table>
            <thead>
                <tr><th>Image</th><th>Code</th><th>Name</th><th>Size</th><th>Price/Day</th><th>Current Stock</th><th>Status</th><th>Update Stock</th></tr>
            </thead>
            <tbody>
                <?php foreach ($gowns as $gown): ?>
                <tr>
                    <td>
                        <?php if ($gown['image'] && file_exists('uploads/gowns/' . $gown['image'])): ?>
                            <img src="uploads/gowns/<?= htmlspecialchars($gown['image']) ?>" width="50" height="50" style="object-fit:cover;">
                        <?php else: ?>
                            📷
                        <?php endif; ?>
                    </td>
                    <td><?= htmlspecialchars($gown['gown_code']) ?></td>
                    <td><?= htmlspecialchars($gown['gown_name']) ?></td>
                    <td><?= $gown['size'] ?></td>
                    <td>KSH <?= number_format($gown['rental_price_per_day'], 2) ?></td>
                    <td class="<?= $gown['quantity_available'] <= 3 ? ($gown['quantity_available'] == 0 ? 'out-stock' : 'low-stock') : '' ?>">
                        <?= $gown['quantity_available'] ?>
                        <?php if ($gown['quantity_available'] == 0): ?>
                            <span style="font-size:10px;">(OUT)</span>
                        <?php elseif ($gown['quantity_available'] <= 3): ?>
                            <span style="font-size:10px;">(Low)</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span class="status status-<?= $gown['status'] ?>"><?= ucfirst($gown['status']) ?></span>
                    </td>
                    <td>
                        <form method="POST" class="stock-form">
                            <input type="hidden" name="gown_id" value="<?= $gown['id'] ?>">
                            <input type="number" name="quantity_available" value="<?= $gown['quantity_available'] ?>" min="0" required>
                            <button type="submit" name="update_stock" class="btn btn-primary btn-sm">Update</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($gowns)): ?>
                    <tr><td colspan="8" style="text-align: center;">No gowns found</td></tr>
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
</body>
</html>