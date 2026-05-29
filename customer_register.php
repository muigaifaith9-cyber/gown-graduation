<?php
// customer_register.php - Customer registration
require_once __DIR__ . '/config.php';
session_start();

$database = new Database();
$db = $database->getConnection();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) {
    $customer_code = trim($_POST['customer_code']);
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $address = trim($_POST['address']);
    $city = trim($_POST['city']);
    $id_card_type = $_POST['id_card_type'];
    $id_card_number = trim($_POST['id_card_number']);
    $registration_date = date('Y-m-d');

    $errors = [];
    if (empty($customer_code)) $errors[] = "Customer code required";
    if (empty($first_name)) $errors[] = "First name required";
    if (empty($last_name)) $errors[] = "Last name required";
    if (empty($email)) $errors[] = "Email required";
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Invalid email";
    if (empty($phone)) $errors[] = "Phone required";
    if (strlen($password) < 6) $errors[] = "Password must be at least 6 characters";
    if ($password !== $confirm_password) $errors[] = "Passwords do not match";

    // Check existing email or code
    if (empty($errors)) {
        $check = $db->prepare("SELECT id FROM customers WHERE email = ? OR customer_code = ?");
        $check->execute([$email, $customer_code]);
        if ($check->rowCount() > 0) {
            $errors[] = "Email or customer code already exists";
        }
    }

    if (empty($errors)) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $db->prepare("INSERT INTO customers (customer_code, first_name, last_name, email, phone, password, address, city, id_card_type, id_card_number, registration_date, status, created_at) VALUES (?,?,?,?,?,?,?,?,?,?,?, 'active', NOW())");
        if ($stmt->execute([$customer_code, $first_name, $last_name, $email, $phone, $hashed_password, $address, $city, $id_card_type, $id_card_number, $registration_date])) {
            $success = "Registration successful! You can now login.";
        } else {
            $errors[] = "Registration failed. Please try again.";
        }
    }
    if (!empty($errors)) $error = implode("<br>", $errors);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>🎓 Customer Registration - Gown Rental</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            background: url('gown.png') no-repeat center center fixed;
            background-size: cover;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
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
            background: rgba(0, 0, 0, 0.5);
            z-index: 0;
        }
        
        .register-container { 
            background: rgba(255, 255, 255, 0.95);
            border-radius: 10px; 
            box-shadow: 0 15px 35px rgba(0,0,0,0.2); 
            width: 100%; 
            max-width: 600px; 
            padding: 40px;
            position: relative;
            z-index: 1;
            backdrop-filter: blur(2px);
        }
        
        h2 { 
            text-align: center; 
            color: #333; 
            margin-bottom: 10px; 
        }
        
        .subtitle { 
            text-align: center; 
            color: #666; 
            margin-bottom: 30px; 
        }
        
        .form-grid { 
            display: grid; 
            grid-template-columns: 1fr 1fr; 
            gap: 20px; 
        }
        
        .form-group { 
            margin-bottom: 15px; 
        }
        
        label { 
            display: block; 
            margin-bottom: 5px; 
            color: #555; 
            font-weight: 500; 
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
            width: 100%; 
            padding: 12px; 
            background: linear-gradient(135deg, #667eea, #764ba2); 
            color: white; 
            border: none; 
            border-radius: 5px; 
            font-size: 16px; 
            font-weight: bold; 
            cursor: pointer; 
            margin-top: 20px;
            transition: transform 0.3s;
        }
        
        button:hover {
            transform: translateY(-2px);
            opacity: 0.9;
        }
        
        .error { 
            background: #f8d7da; 
            color: #721c24; 
            padding: 12px; 
            border-radius: 5px; 
            margin-bottom: 20px;
            border-left: 4px solid #dc3545;
        }
        
        .success { 
            background: #d4edda; 
            color: #155724; 
            padding: 12px; 
            border-radius: 5px; 
            margin-bottom: 20px;
            border-left: 4px solid #28a745;
        }
        
        .login-link { 
            text-align: center; 
            margin-top: 20px; 
        }
        
        .login-link a { 
            color: #667eea; 
            text-decoration: none; 
            font-weight: bold;
        }
        
        .login-link a:hover {
            text-decoration: underline;
        }
        
        @media (max-width: 600px) { 
            .form-grid { 
                grid-template-columns: 1fr; 
            }
            .register-container {
                padding: 30px 20px;
                max-width: 95%;
            }
        }
    </style>
</head>
<body>
<div class="register-container">
    <h2>Create Customer Account</h2>
    <div class="subtitle">Join us to rent beautiful graduation gowns</div>
    <?php if ($error): ?><div class="error"><?= $error ?></div><?php endif; ?>
    <?php if ($success): ?><div class="success"><?= $success ?></div><?php endif; ?>
    <form method="POST">
        <div class="form-grid">
            <div class="form-group"><label>Customer Code *</label><input type="text" name="customer_code" required></div>
            <div class="form-group"><label>First Name *</label><input type="text" name="first_name" required></div>
            <div class="form-group"><label>Last Name *</label><input type="text" name="last_name" required></div>
            <div class="form-group"><label>Email *</label><input type="email" name="email" required></div>
            <div class="form-group"><label>Phone *</label><input type="text" name="phone" required></div>
            <div class="form-group"><label>Password * (min 6 chars)</label><input type="password" name="password" required></div>
            <div class="form-group"><label>Confirm Password *</label><input type="password" name="confirm_password" required></div>
            <div class="form-group"><label>Address</label><input type="text" name="address"></div>
            <div class="form-group"><label>City</label><input type="text" name="city"></div>
            <div class="form-group"><label>ID Card Type</label>
                <select name="id_card_type">
                    <option value="national_id">National ID</option>
                    <option value="passport">Passport</option>
                    <option value="driver_license">Driver License</option>
                    <option value="other">Other</option>
                </select>
            </div>
            <div class="form-group"><label>ID Card Number</label><input type="text" name="id_card_number"></div>
        </div>
        <button type="submit" name="register">Register</button>
    </form>
    <div class="login-link">Already have an account? <a href="customer_login.php">Login here</a></div>
</div>
</body>
</html>