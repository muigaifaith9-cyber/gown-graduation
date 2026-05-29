<?php
// customer_gowns.php - List available gowns for customers (with clickable images)
require_once __DIR__ . '/config.php';
session_start();
if (!isset($_SESSION['customer_logged_in'])) {
    header("Location: customer_login.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$category = isset($_GET['category']) ? (int)$_GET['category'] : 0;

$sql = "SELECT g.*, c.category_name FROM gowns g 
        LEFT JOIN gown_categories c ON g.category_id = c.id 
        WHERE g.status = 'available' AND g.quantity_available > 0";
$params = [];
if ($search) {
    $sql .= " AND (g.gown_name LIKE ? OR g.gown_code LIKE ?)";
    $like = "%$search%";
    $params = [$like, $like];
}
if ($category > 0) {
    $sql .= " AND g.category_id = ?";
    $params[] = $category;
}
$sql .= " ORDER BY g.id DESC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$gowns = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get categories for filter
$categories = $db->query("SELECT id, category_name FROM gown_categories WHERE status='active'")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>🎓 Browse Gowns - Gown Rental</title>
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
        
        /* All content appears above the overlay */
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
        
        .nav a { color: white; text-decoration: none; margin-left: 20px; }
        
        .container { max-width: 1200px; margin: 30px auto; padding: 0 20px; }
        
        .filters { 
            background: rgba(255, 255, 255, 0.95); 
            padding: 20px; 
            border-radius: 10px; 
            margin-bottom: 30px; 
            display: flex; 
            gap: 15px; 
            flex-wrap: wrap; 
            align-items: center;
            backdrop-filter: blur(2px);
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .filters input, .filters select { 
            padding: 10px; 
            border: 1px solid #ddd; 
            border-radius: 5px; 
        }
        
        .gown-grid { 
            display: grid; 
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); 
            gap: 25px; 
        }
        
        .gown-card { 
            background: rgba(255, 255, 255, 0.95); 
            border-radius: 10px; 
            overflow: hidden; 
            box-shadow: 0 2px 10px rgba(0,0,0,0.1); 
            transition: 0.3s; 
            display: flex; 
            flex-direction: column; 
            cursor: pointer;
            backdrop-filter: blur(2px);
        }
        
        .gown-card:hover { 
            transform: translateY(-5px); 
            box-shadow: 0 5px 20px rgba(0,0,0,0.15);
        }
        
        .gown-image { 
            width: 100%; 
            height: 200px; 
            object-fit: cover; 
            background: #f0f0f0; 
            cursor: pointer; 
        }
        
        .gown-info { 
            padding: 15px; 
            flex-grow: 1; 
        }
        
        .gown-info h3 { 
            margin-bottom: 10px; 
            color: #333; 
        }
        
        .price { 
            font-size: 20px; 
            color: #667eea; 
            font-weight: bold; 
            margin: 10px 0; 
        }
        
        .btn { 
            display: inline-block; 
            padding: 8px 15px; 
            background: linear-gradient(135deg, #667eea, #764ba2); 
            color: white; 
            text-decoration: none; 
            border-radius: 5px; 
            border: none; 
            cursor: pointer; 
            transition: transform 0.3s;
        }
        
        .btn:hover {
            transform: translateY(-2px);
        }
        
        /* Modal styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.9);
            justify-content: center;
            align-items: center;
        }
        .modal-content {
            max-width: 90%;
            max-height: 90%;
            object-fit: contain;
        }
        .close {
            position: absolute;
            top: 20px;
            right: 35px;
            color: #fff;
            font-size: 40px;
            font-weight: bold;
            cursor: pointer;
        }
        .close:hover { color: #bbb; }
        
        @media (max-width: 768px) {
            .header { flex-direction: column; gap: 10px; text-align: center; }
            .nav a { margin: 0 10px; }
            .filters { justify-content: center; }
            .gown-grid { grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); }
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
        <a href="logout.php">Logout</a>
    </div>
</div>
<div class="container">
    <form method="GET" class="filters">
        <input type="text" name="search" placeholder="Search gowns..." value="<?= htmlspecialchars($search) ?>">
        <select name="category">
            <option value="0">All Categories</option>
            <?php foreach ($categories as $cat): ?>
                <option value="<?= $cat['id'] ?>" <?= $category == $cat['id'] ? 'selected' : '' ?>><?= htmlspecialchars($cat['category_name']) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn">Filter</button>
        <?php if ($search || $category): ?>
            <a href="customer_gowns.php" class="btn" style="background:#6c757d;">Clear</a>
        <?php endif; ?>
    </form>

    <div class="gown-grid">
        <?php foreach ($gowns as $g): ?>
        <div class="gown-card">
            <?php 
            $image_path = '';
            if ($g['image'] && file_exists(__DIR__ . '/uploads/gowns/' . $g['image'])) {
                $image_path = 'uploads/gowns/' . htmlspecialchars($g['image']);
            }
            ?>
            <?php if ($image_path): ?>
                <img src="<?= $image_path ?>" alt="<?= htmlspecialchars($g['gown_name']) ?>" class="gown-image" onclick="openModal('<?= $image_path ?>')">
            <?php else: ?>
                <div class="gown-image" style="background: #ddd; display: flex; align-items: center; justify-content: center;" onclick="alert('No image available')">No Image</div>
            <?php endif; ?>
            <div class="gown-info">
                <h3><?= htmlspecialchars($g['gown_name']) ?></h3>
                <p><?= htmlspecialchars($g['category_name']) ?> | Size: <?= $g['size'] ?></p>
                <div class="price">KSH <?= number_format($g['rental_price_per_day'], 2) ?> / day</div>
                <p>Deposit: KSH <?= number_format($g['security_deposit'], 2) ?></p>
                <a href="customer_rental.php?gown_id=<?= $g['id'] ?>" class="btn">Rent Now</a>
            </div>
        </div>
        <?php endforeach; ?>
        <?php if (empty($gowns)): ?>
            <p style="background: rgba(255,255,255,0.95); padding: 20px; text-align: center; border-radius: 10px;">No gowns available at the moment.</p>
        <?php endif; ?>
    </div>
</div>

<!-- Modal for enlarged image -->
<div id="imageModal" class="modal" onclick="closeModal()">
    <span class="close" onclick="closeModal()">&times;</span>
    <img class="modal-content" id="modalImage">
</div>

<script>
    function openModal(imgSrc) {
        var modal = document.getElementById('imageModal');
        var modalImg = document.getElementById('modalImage');
        modal.style.display = "flex";
        modalImg.src = imgSrc;
    }
    function closeModal() {
        document.getElementById('imageModal').style.display = "none";
    }
    // Close modal with Escape key
    document.addEventListener('keydown', function(event) {
        if (event.key === "Escape") {
            closeModal();
        }
    });
</script>
</body>
</html>