<?php
// customer_rental.php - Make a rental reservation
require_once __DIR__ . '/config.php';
session_start();
if (!isset($_SESSION['customer_logged_in'])) {
    header("Location: customer_login.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();
$customer_id = $_SESSION['customer_id'];

$gown_id = isset($_GET['gown_id']) ? (int)$_GET['gown_id'] : 0;
$gown = null;
if ($gown_id) {
    $stmt = $db->prepare("SELECT * FROM gowns WHERE id = ? AND status = 'available' AND quantity_available > 0");
    $stmt->execute([$gown_id]);
    $gown = $stmt->fetch(PDO::FETCH_ASSOC);
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['book_rental'])) {
    $gown_id = $_POST['gown_id'];
    $rental_days = (int)$_POST['rental_days'];
    $expected_return = date('Y-m-d', strtotime("+$rental_days days"));
    $total_amount = $gown['rental_price_per_day'] * $rental_days;
    $rental_number = 'RENT' . time() . rand(100, 999);

    // Check gown availability again
    $check = $db->prepare("SELECT quantity_available FROM gowns WHERE id = ?");
    $check->execute([$gown_id]);
    $available = $check->fetchColumn();
    if ($available < 1) {
        $error = "Sorry, this gown is no longer available.";
    } else {
        $db->beginTransaction();
        try {
            // Insert rental
            $stmt = $db->prepare("INSERT INTO rentals (rental_number, customer_id, admin_id, rental_date, expected_return_date, total_amount, payment_status, rental_status, notes, created_at) VALUES (?, ?, 1, NOW(), ?, ?, 'pending', 'reserved', 'Customer reservation', NOW())");
            $stmt->execute([$rental_number, $customer_id, $expected_return, $total_amount]);
            $rental_id = $db->lastInsertId();

            // Insert rental item
            $stmt = $db->prepare("INSERT INTO rental_items (rental_id, gown_id, quantity, price_per_day, total_days, subtotal, status) VALUES (?, ?, 1, ?, ?, ?, 'reserved')");
            $stmt->execute([$rental_id, $gown_id, $gown['rental_price_per_day'], $rental_days, $total_amount]);

            // Reduce gown quantity
            $db->prepare("UPDATE gowns SET quantity_available = quantity_available - 1 WHERE id = ?")->execute([$gown_id]);

            $db->commit();
            $success = "Rental request submitted! Your rental number is $rental_number. An admin will confirm it soon.";
        } catch (Exception $e) {
            $db->rollBack();
            $error = "Booking failed: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>🎓 Rent Gown - Gown Rental</title>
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
        
        .container { 
            max-width: 600px; 
            margin: 50px auto; 
            background: rgba(255, 255, 255, 0.95);
            padding: 30px; 
            border-radius: 10px;
            backdrop-filter: blur(2px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.15);
        }
        
        .form-group { 
            margin-bottom: 20px; 
        }
        
        label { 
            display: block; 
            margin-bottom: 5px; 
            font-weight: 500;
            color: #333;
        }
        
        input, select { 
            width: 100%; 
            padding: 10px; 
            border: 1px solid #ddd; 
            border-radius: 5px;
            transition: border-color 0.3s;
        }
        
        input:focus, select:focus {
            outline: none;
            border-color: #667eea;
        }
        
        button { 
            background: linear-gradient(135deg, #667eea, #764ba2); 
            color: white; 
            padding: 12px; 
            border: none; 
            border-radius: 5px; 
            cursor: pointer; 
            width: 100%;
            font-size: 16px;
            font-weight: bold;
            transition: transform 0.3s;
        }
        
        button:hover {
            transform: translateY(-2px);
            opacity: 0.9;
        }
        
        .error { 
            color: #721c24; 
            background: #f8d7da; 
            padding: 10px; 
            border-radius: 5px; 
            margin-bottom: 20px;
            border-left: 4px solid #dc3545;
        }
        
        .success { 
            color: #155724; 
            background: #d4edda; 
            padding: 10px; 
            border-radius: 5px; 
            margin-bottom: 20px;
            border-left: 4px solid #28a745;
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
        
        .btn {
            display: inline-block;
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 10px 20px;
            text-decoration: none;
            border-radius: 5px;
            margin-top: 15px;
            transition: transform 0.3s;
        }
        
        .btn:hover {
            transform: translateY(-2px);
        }
        
        h2 {
            color: #333;
            margin-bottom: 20px;
        }
        
        p {
            margin-bottom: 10px;
            color: #555;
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
            .container {
                margin: 30px 20px;
                padding: 20px;
            }
        }
    </style>
</head>
<body>
<div class="header">
    <h2>🎓 Gown Rental</h2>
    <div class="nav"><a href="customer_dashboard.php">Dashboard</a><a href="logout.php">Logout</a></div>
</div>
<div class="container">
    <?php if ($gown): ?>
        <h2>Rent: <?= htmlspecialchars($gown['gown_name']) ?></h2>
        <p>Price per day: <strong>KSH <?= number_format($gown['rental_price_per_day'], 2) ?></strong></p>
        <p>Security deposit: <strong>KSH <?= number_format($gown['security_deposit'], 2) ?></strong></p>
        <?php if ($error): ?><div class="error"><?= $error ?></div><?php endif; ?>
        <?php if ($success): ?><div class="success"><?= $success ?></div><?php endif; ?>
        <?php if (!$success): ?>
        <form method="POST">
            <input type="hidden" name="gown_id" value="<?= $gown['id'] ?>">
            <div class="form-group">
                <label>Number of days</label>
                <input type="number" name="rental_days" min="1" max="30" required>
            </div>
            <button type="submit" name="book_rental">Confirm Rental</button>
        </form>
        <?php else: ?>
            <a href="customer_gowns.php" class="btn">Browse More Gowns</a>
        <?php endif; ?>
    <?php else: ?>
        <div class="error">Gown not found or unavailable.</div>
        <a href="customer_gowns.php" class="btn">Back to Gowns</a>
    <?php endif; ?>
</div>
</body>
</html>