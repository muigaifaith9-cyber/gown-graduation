<?php
// customer_profile.php - View and edit profile
require_once __DIR__ . '/config.php';
session_start();
if (!isset($_SESSION['customer_logged_in'])) {
    header("Location: customer_login.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();
$customer_id = $_SESSION['customer_id'];

$stmt = $db->prepare("SELECT * FROM customers WHERE id = ?");
$stmt->execute([$customer_id]);
$customer = $stmt->fetch(PDO::FETCH_ASSOC);

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    $city = trim($_POST['city']);
    $id_card_type = $_POST['id_card_type'];
    $id_card_number = trim($_POST['id_card_number']);

    $errors = [];
    if (empty($first_name)) $errors[] = "First name required";
    if (empty($last_name)) $errors[] = "Last name required";
    if (empty($phone)) $errors[] = "Phone required";

    if (empty($errors)) {
        $stmt = $db->prepare("UPDATE customers SET first_name=?, last_name=?, phone=?, address=?, city=?, id_card_type=?, id_card_number=? WHERE id=?");
        if ($stmt->execute([$first_name, $last_name, $phone, $address, $city, $id_card_type, $id_card_number, $customer_id])) {
            $_SESSION['customer_name'] = $first_name . ' ' . $last_name;
            $success = "Profile updated successfully.";
            // Refresh data
            $stmt = $db->prepare("SELECT * FROM customers WHERE id = ?");
            $stmt->execute([$customer_id]);
            $customer = $stmt->fetch(PDO::FETCH_ASSOC);
        } else {
            $error = "Update failed.";
        }
    } else {
        $error = implode("<br>", $errors);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>🎓 My Profile - Gown Rental</title>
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
        
        .nav a { 
            color: white; 
            text-decoration: none; 
            margin-left: 20px; 
            transition: opacity 0.3s;
        }
        
        .nav a:hover {
            opacity: 0.8;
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
            font-size: 14px;
            transition: border-color 0.3s;
        }
        
        input:focus, select:focus {
            outline: none;
            border-color: #667eea;
        }
        
        input[disabled] {
            background: #f0f0f0;
            cursor: not-allowed;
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
        
        h2 {
            color: #333;
            margin-bottom: 20px;
            text-align: center;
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
    <h2>🎓 Graduation Gowns Ordering and Clearance</h2>
    <div class="nav">
        <a href="customer_dashboard.php">Dashboard</a>
        <a href="customer_gowns.php">Browse Gowns</a>
        <a href="customer_rentals.php">My Rentals</a>
        <a href="customer_profile.php">Profile</a>
        <a href="customer_logout.php">Logout</a>
    </div>
</div>
<div class="container">
    <h2>My Profile</h2>
    <?php if ($error): ?><div class="error"><?= $error ?></div><?php endif; ?>
    <?php if ($success): ?><div class="success"><?= $success ?></div><?php endif; ?>
    <form method="POST">
        <div class="form-group"><label>Customer Code</label><input type="text" value="<?= htmlspecialchars($customer['customer_code']) ?>" disabled></div>
        <div class="form-group"><label>Email</label><input type="email" value="<?= htmlspecialchars($customer['email']) ?>" disabled></div>
        <div class="form-group"><label>First Name *</label><input type="text" name="first_name" value="<?= htmlspecialchars($customer['first_name']) ?>" required></div>
        <div class="form-group"><label>Last Name *</label><input type="text" name="last_name" value="<?= htmlspecialchars($customer['last_name']) ?>" required></div>
        <div class="form-group"><label>Phone *</label><input type="text" name="phone" value="<?= htmlspecialchars($customer['phone']) ?>" required></div>
        <div class="form-group"><label>Address</label><input type="text" name="address" value="<?= htmlspecialchars($customer['address']) ?>"></div>
        <div class="form-group"><label>City</label><input type="text" name="city" value="<?= htmlspecialchars($customer['city']) ?>"></div>
        <div class="form-group"><label>ID Card Type</label>
            <select name="id_card_type">
                <option value="national_id" <?= $customer['id_card_type'] === 'national_id' ? 'selected' : '' ?>>National ID</option>
                <option value="passport" <?= $customer['id_card_type'] === 'passport' ? 'selected' : '' ?>>Passport</option>
                <option value="driver_license" <?= $customer['id_card_type'] === 'driver_license' ? 'selected' : '' ?>>Driver License</option>
                <option value="other" <?= $customer['id_card_type'] === 'other' ? 'selected' : '' ?>>Other</option>
            </select>
        </div>
        <div class="form-group"><label>ID Card Number</label><input type="text" name="id_card_number" value="<?= htmlspecialchars($customer['id_card_number']) ?>"></div>
        <button type="submit" name="update_profile">Update Profile</button>
    </form>
</div>
</body>
</html>