<?php
// categories.php - Gown Categories Management
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/session.php';
SessionManager::requireLogin();
$current_user = SessionManager::getCurrentUser();
$database = new Database();
$db = $database->getConnection();

// Delete
if (isset($_GET['delete'])) {
    $db->prepare("DELETE FROM gown_categories WHERE id=?")->execute([$_GET['delete']]);
    header("Location: categories.php?msg=deleted");
    exit;
}

// Edit fetch
$edit_cat = null;
if (isset($_GET['edit'])) {
    $stmt = $db->prepare("SELECT * FROM gown_categories WHERE id=?");
    $stmt->execute([$_GET['edit']]);
    $edit_cat = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Add/Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_category'])) {
    $category_name = trim($_POST['category_name']);
    $category_code = trim($_POST['category_code']);
    $description = trim($_POST['description']);
    $status = $_POST['status'];

    $errors = [];
    if (empty($category_name)) $errors[] = "Category name required";
    if (empty($category_code)) $errors[] = "Category code required";

    if (empty($errors)) {
        try {
            if (!empty($_POST['cat_id'])) {
                $stmt = $db->prepare("UPDATE gown_categories SET category_name=?, category_code=?, description=?, status=? WHERE id=?");
                $stmt->execute([$category_name, $category_code, $description, $status, $_POST['cat_id']]);
                $success = "Category updated.";
                $edit_cat = null;
            } else {
                $stmt = $db->prepare("INSERT INTO gown_categories (category_name, category_code, description, status, created_at) VALUES (?,?,?,?, NOW())");
                $stmt->execute([$category_name, $category_code, $description, $status]);
                $success = "Category added.";
            }
        } catch (PDOException $e) {
            $error = "DB error: " . $e->getMessage();
        }
    } else {
        $error = implode("<br>", $errors);
    }
}

// List all categories
$categories = $db->query("SELECT * FROM gown_categories ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>🎓 Manage Categories - Gown Management System</title>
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
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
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
        .status-active { background: #d4edda; color: #155724; }
        .status-inactive { background: #f8d7da; color: #721c24; }
        .alert {
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        .alert-success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .alert-error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        @media (max-width: 768px) {
            .header { flex-direction: column; gap: 10px; text-align: center; }
            th, td { font-size: 12px; padding: 8px; }
        }
    </style>
</head>
<body>
<div class="header">
    <div class="logo"><h2>🎓 Graduation Gowns Ordering and Clearance</h2></div>
    <div class="user-info">
        <span class="user-badge">Welcome, <?= htmlspecialchars($current_user['full_name']) ?> (<?= htmlspecialchars($current_user['role']) ?>)</span>
        <a href="index.php" class="logout-btn">← Dashboard</a>
        <a href="logout.php" class="logout-btn" onclick="return confirm('Logout?')">Logout</a>
    </div>
</div>
<div class="container">
    <button onclick="toggleForm()" class="btn btn-primary" id="toggleBtn">+ New Category</button>
    <div class="form-container" id="catForm">
        <div class="form-title"><?= $edit_cat ? 'Edit Category' : 'Add Category' ?></div>
        <form method="POST">
            <?php if ($edit_cat): ?>
                <input type="hidden" name="cat_id" value="<?= $edit_cat['id'] ?>">
            <?php endif; ?>
            <div class="form-grid">
                <div class="form-group"><label>Category Name *</label><input type="text" name="category_name" required value="<?= $edit_cat ? htmlspecialchars($edit_cat['category_name']) : '' ?>"></div>
                <div class="form-group"><label>Category Code *</label><input type="text" name="category_code" required value="<?= $edit_cat ? htmlspecialchars($edit_cat['category_code']) : '' ?>"></div>
                <div class="form-group"><label>Description</label><textarea name="description"><?= $edit_cat ? htmlspecialchars($edit_cat['description']) : '' ?></textarea></div>
                <div class="form-group"><label>Status</label><select name="status"><option value="active">Active</option><option value="inactive">Inactive</option></select></div>
            </div>
            <div class="form-buttons">
                <button type="button" onclick="toggleForm()" class="btn" style="background:#6c757d; color:white;">Cancel</button>
                <button type="submit" name="save_category" class="btn btn-primary">Save Category</button>
            </div>
        </form>
    </div>

    <?php if (isset($success)): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>
    <?php if (isset($error)): ?><div class="alert alert-error"><?= $error ?></div><?php endif; ?>

    <div class="table-container">
        <h3>🎓 Category List</h3>
        <table>
            <thead>
                <tr><th>ID</th><th>Code</th><th>Name</th><th>Description</th><th>Status</th><th>Actions</th></tr>
            </thead>
            <tbody>
                <?php foreach ($categories as $c): ?>
                <tr>
                    <td><?= $c['id'] ?></td>
                    <td><?= htmlspecialchars($c['category_code']) ?></td>
                    <td><?= htmlspecialchars($c['category_name']) ?></td>
                    <td><?= htmlspecialchars($c['description']) ?></td>
                    <td><span class="status status-<?= $c['status'] ?>"><?= ucfirst($c['status']) ?></span></td>
                    <td>
                        <a href="?edit=<?= $c['id'] ?>" class="btn btn-warning btn-sm">Edit</a>
                        <a href="?delete=<?= $c['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete this category?')">Delete</a>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($categories)): ?>
                    <tr><td colspan="6" style="text-align: center;">No categories found. Add one above.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<script>
    <?php if ($edit_cat): ?>
        document.getElementById('catForm').classList.add('active');
        document.getElementById('toggleBtn').innerText = 'Cancel';
    <?php endif; ?>
    function toggleForm() {
        let f = document.getElementById('catForm');
        let b = document.getElementById('toggleBtn');
        if (f.classList.contains('active')) {
            f.classList.remove('active');
            b.innerText = '+ New Category';
            if (window.location.href.indexOf('edit=') > -1) window.location.href = 'categories.php';
        } else {
            f.classList.add('active');
            b.innerText = 'Cancel';
        }
    }
</script>
</body>
</html>