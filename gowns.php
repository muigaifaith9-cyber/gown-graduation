<?php
// gowns.php - Gown Inventory Management with Image Upload
// MODIFIED: Only "graduation gown" category is available; all gowns forced to this category.
// CURRENCY: Changed from USD ($) to KSH (Kenyan Shillings)

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/session.php';
SessionManager::requireLogin();
$current_user = SessionManager::getCurrentUser();
$database = new Database();
$db = $database->getConnection();

// ------------------------------------------------------------------
// Helper: Get or create the "graduation gown" category
// ------------------------------------------------------------------
function getOrCreateGraduationCategory($db) {
    // Try to find exact category "graduation gown"
    $stmt = $db->prepare("SELECT id FROM gown_categories WHERE category_name = 'graduation gown' AND status = 'active' LIMIT 1");
    $stmt->execute();
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($row) {
        return $row['id'];
    }
    
    // Not found – create it
    $stmt = $db->prepare("INSERT INTO gown_categories (category_name, description, status, created_at) VALUES ('graduation gown', 'Graduation ceremony gowns', 'active', NOW())");
    $stmt->execute();
    return $db->lastInsertId();
}

$graduation_cat_id = getOrCreateGraduationCategory($db);

// ------------------------------------------------------------------
// Ensure only graduation gown category exists in dropdown and data
// Force all saves to use graduation_cat_id (ignore any other category)
// ------------------------------------------------------------------

// Create uploads directory if not exists
$upload_dir = __DIR__ . '/uploads/gowns/';
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

// Handle Delete (also delete image file)
if (isset($_GET['delete'])) {
    $stmt = $db->prepare("SELECT image FROM gowns WHERE id = ?");
    $stmt->execute([$_GET['delete']]);
    $gown = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($gown && $gown['image'] && file_exists($upload_dir . $gown['image'])) {
        unlink($upload_dir . $gown['image']);
    }
    $stmt = $db->prepare("DELETE FROM gowns WHERE id = ?");
    $stmt->execute([$_GET['delete']]);
    header("Location: gowns.php?msg=deleted");
    exit;
}

// Fetch edit data
$edit_gown = null;
if (isset($_GET['edit'])) {
    $stmt = $db->prepare("SELECT * FROM gowns WHERE id = ?");
    $stmt->execute([$_GET['edit']]);
    $edit_gown = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Handle Add/Update with image upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_gown'])) {
    $gown_code = trim($_POST['gown_code']);
    $gown_name = trim($_POST['gown_name']);
    // IMPORTANT: Override any incoming category with the fixed graduation category id
    $category_id = $graduation_cat_id;
    $size = $_POST['size'];
    $color = trim($_POST['color']);
    $material = trim($_POST['material']);
    $purchase_price = $_POST['purchase_price'];
    $rental_price_per_day = $_POST['rental_price_per_day'];
    $security_deposit = $_POST['security_deposit'];
    $late_fee_per_day = $_POST['late_fee_per_day'];
    $quantity_available = $_POST['quantity_available'];
    $quantity_total = $_POST['quantity_total'];
    $condition_status = $_POST['condition_status'];
    $location_rack = trim($_POST['location_rack']);
    $description = trim($_POST['description']);
    $status = $_POST['status'];
    $last_maintenance = $_POST['last_maintenance_date'] ?: null;
    $next_maintenance = $_POST['next_maintenance_date'] ?: null;

    // Image upload handling
    $image_name = $edit_gown ? $edit_gown['image'] : null;
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $file_ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        if (in_array($file_ext, $allowed)) {
            // Delete old image if exists
            if ($edit_gown && $edit_gown['image'] && file_exists($upload_dir . $edit_gown['image'])) {
                unlink($upload_dir . $edit_gown['image']);
            }
            $image_name = time() . '_' . uniqid() . '.' . $file_ext;
            move_uploaded_file($_FILES['image']['tmp_name'], $upload_dir . $image_name);
        }
    }

    $errors = [];
    if (empty($gown_code)) $errors[] = "Gown code required";
    if (empty($gown_name)) $errors[] = "Gown name required";
    if ($rental_price_per_day <= 0) $errors[] = "Rental price must be > 0";

    if (empty($errors)) {
        try {
            if (!empty($_POST['gown_id'])) {
                // Update – category is forced to graduation category
                $stmt = $db->prepare("UPDATE gowns SET gown_code=?, gown_name=?, category_id=?, size=?, color=?, material=?, purchase_price=?, rental_price_per_day=?, security_deposit=?, late_fee_per_day=?, quantity_available=?, quantity_total=?, condition_status=?, location_rack=?, description=?, status=?, last_maintenance_date=?, next_maintenance_date=?, image=? WHERE id=?");
                $stmt->execute([$gown_code, $gown_name, $category_id, $size, $color, $material, $purchase_price, $rental_price_per_day, $security_deposit, $late_fee_per_day, $quantity_available, $quantity_total, $condition_status, $location_rack, $description, $status, $last_maintenance, $next_maintenance, $image_name, $_POST['gown_id']]);
                $success = "Gown updated successfully (graduation gown category enforced).";
                $edit_gown = null;
            } else {
                // Insert – category forced
                $stmt = $db->prepare("INSERT INTO gowns (gown_code, gown_name, category_id, size, color, material, purchase_price, rental_price_per_day, security_deposit, late_fee_per_day, quantity_available, quantity_total, condition_status, location_rack, description, status, last_maintenance_date, next_maintenance_date, image, created_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?, NOW())");
                $stmt->execute([$gown_code, $gown_name, $category_id, $size, $color, $material, $purchase_price, $rental_price_per_day, $security_deposit, $late_fee_per_day, $quantity_available, $quantity_total, $condition_status, $location_rack, $description, $status, $last_maintenance, $next_maintenance, $image_name]);
                $success = "Gown added successfully (graduation gown category).";
            }
        } catch (PDOException $e) {
            $error = "Database error: " . $e->getMessage();
        }
    } else {
        $error = implode("<br>", $errors);
    }
}

// ------------------------------------------------------------------
// Fetch ONLY the "graduation gown" category for dropdown
// ------------------------------------------------------------------
$categories = $db->prepare("SELECT id, category_name FROM gown_categories WHERE id = ? AND status = 'active'");
$categories->execute([$graduation_cat_id]);
$categories = $categories->fetchAll(PDO::FETCH_ASSOC);

// Pagination & Search (no category filter – all gowns can be shown,
// but new/edited gowns will always have graduation category)
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$where = "";
$params = [];
if ($search) {
    $where = "WHERE g.gown_code LIKE ? OR g.gown_name LIKE ?";
    $like = "%$search%";
    $params = [$like, $like];
}
$total = $db->prepare("SELECT COUNT(*) FROM gowns g $where");
$total->execute($params);
$total_rows = $total->fetchColumn();
$total_pages = ceil($total_rows / $limit);

$sql = "SELECT g.*, c.category_name FROM gowns g LEFT JOIN gown_categories c ON g.category_id = c.id $where ORDER BY g.id DESC LIMIT $limit OFFSET $offset";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$gowns = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>🎓 Manage Gowns - Gown Management System</title>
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
        .image-preview { max-width: 100px; max-height: 100px; margin-top: 5px; }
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
        .status-available { background: #d4edda; color: #155724; }
        .status-rented { background: #fff3cd; color: #856404; }
        .status-maintenance { background: #f8d7da; color: #721c24; }
        .status-retired { background: #d1d1d1; color: #333; }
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
        .category-note {
            background: #e7f3ff;
            border-left: 4px solid #667eea;
            padding: 8px 12px;
            margin-bottom: 20px;
            border-radius: 6px;
            font-size: 14px;
        }
    </style>
</head>
<body>
<div class="header">
    <div class="logo"><h2>🎓 Graduation Gown Ordering and Clearance</h2></div>
    <div class="user-info">
        <span class="user-badge">Welcome, <?= htmlspecialchars($current_user['full_name']) ?> (<?= htmlspecialchars($current_user['role']) ?>)</span>
        <a href="index.php" class="logout-btn">← Dashboard</a>
        <a href="logout.php" class="logout-btn" onclick="return confirm('Logout?')">Logout</a>
    </div>
</div>
<div class="container">
    <div class="category-note">
        ✅ <strong>Only "Graduation Gown" category is active.</strong> All gowns added/edited will be automatically assigned to this category.
    </div>
    <button onclick="toggleForm()" class="btn btn-primary" id="toggleBtn">+ Add New Gown</button>
    <div class="form-container" id="gownForm">
        <div class="form-title"><?= $edit_gown ? 'Edit Gown' : 'Add New Gown' ?></div>
        <form method="POST" enctype="multipart/form-data">
            <?php if ($edit_gown): ?>
                <input type="hidden" name="gown_id" value="<?= $edit_gown['id'] ?>">
            <?php endif; ?>
            <div class="form-grid">
                <div class="form-group"><label>Gown Image</label><input type="file" name="image" accept="image/*">
                    <?php if ($edit_gown && $edit_gown['image']): ?>
                        <img src="uploads/gowns/<?= htmlspecialchars($edit_gown['image']) ?>" class="image-preview">
                        <small>Leave empty to keep current image</small>
                    <?php endif; ?>
                </div>
                <div class="form-group"><label>Gown Code *</label><input type="text" name="gown_code" required value="<?= $edit_gown ? htmlspecialchars($edit_gown['gown_code']) : '' ?>"></div>
                <div class="form-group"><label>Gown Name *</label><input type="text" name="gown_name" required value="<?= $edit_gown ? htmlspecialchars($edit_gown['gown_name']) : '' ?>"></div>
                <!-- Category dropdown shows ONLY graduation gown category -->
                <div class="form-group"><label>Category *</label>
                    <select name="category_id">
                        <?php foreach($categories as $cat): ?>
                            <option value="<?= $cat['id'] ?>" selected><?= htmlspecialchars($cat['category_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <small style="color:#666;">Only Graduation Gown category is available</small>
                </div>
                <div class="form-group"><label>Size</label>
                    <select name="size">
                        <option>XS</option><option>S</option><option>M</option><option>L</option><option>XL</option><option>XXL</option><option>custom</option>
                    </select>
                </div>
                <div class="form-group"><label>Color</label><input type="text" name="color" value="<?= $edit_gown ? htmlspecialchars($edit_gown['color']) : '' ?>"></div>
                <div class="form-group"><label>Material</label><input type="text" name="material" value="<?= $edit_gown ? htmlspecialchars($edit_gown['material']) : '' ?>"></div>
                <div class="form-group"><label>Purchase Price (KSH)</label><input type="number" step="0.01" name="purchase_price" value="<?= $edit_gown ? $edit_gown['purchase_price'] : 0 ?>"></div>
                <div class="form-group"><label>Rental Price/Day (KSH) *</label><input type="number" step="0.01" name="rental_price_per_day" required value="<?= $edit_gown ? $edit_gown['rental_price_per_day'] : 0 ?>"></div>
                <div class="form-group"><label>Security Deposit (KSH)</label><input type="number" step="0.01" name="security_deposit" value="<?= $edit_gown ? $edit_gown['security_deposit'] : 0 ?>"></div>
                <div class="form-group"><label>Late Fee/Day (KSH)</label><input type="number" step="0.01" name="late_fee_per_day" value="<?= $edit_gown ? $edit_gown['late_fee_per_day'] : 0 ?>"></div>
                <div class="form-group"><label>Quantity Available</label><input type="number" name="quantity_available" value="<?= $edit_gown ? $edit_gown['quantity_available'] : 1 ?>"></div>
                <div class="form-group"><label>Total Quantity</label><input type="number" name="quantity_total" value="<?= $edit_gown ? $edit_gown['quantity_total'] : 1 ?>"></div>
                <div class="form-group"><label>Condition</label>
                    <select name="condition_status">
                        <option>excellent</option><option>good</option><option>fair</option><option>poor</option><option>damaged</option><option>under_repair</option>
                    </select>
                </div>
                <div class="form-group"><label>Rack Location</label><input type="text" name="location_rack" value="<?= $edit_gown ? htmlspecialchars($edit_gown['location_rack']) : '' ?>"></div>
                <div class="form-group"><label>Description</label><textarea name="description"><?= $edit_gown ? htmlspecialchars($edit_gown['description']) : '' ?></textarea></div>
                <div class="form-group"><label>Status</label>
                    <select name="status">
                        <option value="available">Available</option>
                        <option value="rented">Rented</option>
                        <option value="maintenance">Maintenance</option>
                        <option value="retired">Retired</option>
                    </select>
                </div>
                <div class="form-group"><label>Last Maintenance</label><input type="date" name="last_maintenance_date" value="<?= $edit_gown ? $edit_gown['last_maintenance_date'] : '' ?>"></div>
                <div class="form-group"><label>Next Maintenance</label><input type="date" name="next_maintenance_date" value="<?= $edit_gown ? $edit_gown['next_maintenance_date'] : '' ?>"></div>
            </div>
            <div class="form-buttons">
                <button type="button" onclick="toggleForm()" class="btn" style="background:#6c757d; color:white;">Cancel</button>
                <button type="submit" name="save_gown" class="btn btn-primary">Save Gown</button>
            </div>
        </form>
    </div>

    <?php if (isset($success)): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>
    <?php if (isset($error)): ?><div class="alert alert-error"><?= $error ?></div><?php endif; ?>

    <div class="table-container">
        <div class="table-header">
            <h3>🎓 Gown Inventory (Graduation Gowns only)</h3>
            <div class="search-box">
                <form method="GET">
                    <input type="text" name="search" placeholder="Search by code or name..." value="<?= htmlspecialchars($search) ?>">
                    <button type="submit" class="btn btn-primary btn-sm">Search</button>
                    <?php if ($search): ?>
                        <a href="gowns.php" class="btn btn-sm" style="background:#6c757d; color:white;">Clear</a>
                    <?php endif; ?>
                </form>
            </div>
        </div>
        <table>
            <thead>
                <tr><th>Image</th><th>Code</th><th>Name</th><th>Category</th><th>Size</th><th>Price/Day (KSH)</th><th>Available</th><th>Status</th><th>Actions</th></tr>
            </thead>
            <tbody>
                <?php foreach ($gowns as $g): ?>
                <tr>
                    <td>
                        <?php if ($g['image']): ?>
                            <img src="uploads/gowns/<?= htmlspecialchars($g['image']) ?>" width="50" height="50" style="object-fit:cover;">
                        <?php else: ?>
                            No image
                        <?php endif; ?>
                    </td>
                    <td><?= htmlspecialchars($g['gown_code']) ?></td>
                    <td><?= htmlspecialchars($g['gown_name']) ?></td>
                    <td><?= htmlspecialchars($g['category_name'] ?? 'Graduation Gown') ?></td>
                    <td><?= $g['size'] ?></td>
                    <td>KSH <?= number_format($g['rental_price_per_day'], 2) ?></td>
                    <td><?= $g['quantity_available'] ?></td>
                    <td><span class="status status-<?= $g['status'] ?>"><?= ucfirst($g['status']) ?></span></td>
                    <td>
                        <a href="?edit=<?= $g['id'] ?>" class="btn btn-warning btn-sm">Edit</a>
                        <a href="?delete=<?= $g['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete this gown?')">Delete</a>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($gowns)): ?>
                    <tr><td colspan="9" style="text-align: center;">No gowns found. Add one above.</td></tr>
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
    <?php if ($edit_gown): ?>
        document.getElementById('gownForm').classList.add('active');
        document.getElementById('toggleBtn').innerText = 'Cancel';
    <?php endif; ?>
    function toggleForm() {
        let f = document.getElementById('gownForm');
        let b = document.getElementById('toggleBtn');
        if (f.classList.contains('active')) {
            f.classList.remove('active');
            b.innerText = '+ Add New Gown';
            if (window.location.href.indexOf('edit=') > -1) window.location.href = 'gowns.php';
        } else {
            f.classList.add('active');
            b.innerText = 'Cancel';
        }
    }
</script>
</body>
</html>