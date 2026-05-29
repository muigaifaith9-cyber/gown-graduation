<?php
// customers.php - Customer Management Dashboard
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/session.php';

// Require login to access this page
SessionManager::requireLogin();
$current_user = SessionManager::getCurrentUser();

$database = new Database();
$db = $database->getConnection();

// Handle Delete Customer
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $customer_id = $_GET['delete'];
    try {
        $stmt = $db->prepare("DELETE FROM customers WHERE id = ?");
        $stmt->execute([$customer_id]);
        $success_msg = "Customer deleted successfully!";
    } catch (PDOException $e) {
        $error_msg = "Cannot delete customer. They may have rental records.";
    }
}

// Handle Add/Edit Customer
$edit_customer = null;
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $stmt = $db->prepare("SELECT * FROM customers WHERE id = ?");
    $stmt->execute([$_GET['edit']]);
    $edit_customer = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['save_customer'])) {
        $customer_code = trim($_POST['customer_code']);
        $first_name = trim($_POST['first_name']);
        $last_name = trim($_POST['last_name']);
        $email = trim($_POST['email']);
        $phone = trim($_POST['phone']);
        $alternative_phone = trim($_POST['alternative_phone']);
        $address = trim($_POST['address']);
        $city = trim($_POST['city']);
        $state = trim($_POST['state']);
        $zip_code = trim($_POST['zip_code']);
        $id_card_type = $_POST['id_card_type'];
        $id_card_number = trim($_POST['id_card_number']);
        $registration_date = $_POST['registration_date'];
        $status = $_POST['status'];
        $notes = trim($_POST['notes']);
        
        $errors = [];
        
        // Validation
        if (empty($customer_code)) $errors[] = "Customer code is required";
        if (empty($first_name)) $errors[] = "First name is required";
        if (empty($last_name)) $errors[] = "Last name is required";
        if (empty($email)) $errors[] = "Email is required";
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Invalid email format";
        if (empty($phone)) $errors[] = "Phone number is required";
        
        if (empty($errors)) {
            try {
                if (isset($_POST['customer_id']) && !empty($_POST['customer_id'])) {
                    // Update existing customer
                    $stmt = $db->prepare("UPDATE customers SET 
                        customer_code = ?, first_name = ?, last_name = ?, email = ?, 
                        phone = ?, alternative_phone = ?, address = ?, city = ?, 
                        state = ?, zip_code = ?, id_card_type = ?, id_card_number = ?, 
                        registration_date = ?, status = ?, notes = ? 
                        WHERE id = ?");
                    $stmt->execute([
                        $customer_code, $first_name, $last_name, $email, $phone,
                        $alternative_phone, $address, $city, $state, $zip_code,
                        $id_card_type, $id_card_number, $registration_date, $status, $notes,
                        $_POST['customer_id']
                    ]);
                    $success_msg = "Customer updated successfully!";
                    $edit_customer = null;
                } else {
                    // Check if customer code or email exists
                    $check = $db->prepare("SELECT id FROM customers WHERE customer_code = ? OR email = ?");
                    $check->execute([$customer_code, $email]);
                    if ($check->rowCount() > 0) {
                        $error_msg = "Customer code or email already exists!";
                    } else {
                        // Insert new customer
                        $stmt = $db->prepare("INSERT INTO customers 
                            (customer_code, first_name, last_name, email, phone, alternative_phone, 
                             address, city, state, zip_code, id_card_type, id_card_number, 
                             registration_date, status, notes, created_at) 
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
                        $stmt->execute([
                            $customer_code, $first_name, $last_name, $email, $phone,
                            $alternative_phone, $address, $city, $state, $zip_code,
                            $id_card_type, $id_card_number, $registration_date, $status, $notes
                        ]);
                        $success_msg = "Customer added successfully!";
                    }
                }
            } catch (PDOException $e) {
                $error_msg = "Database error: " . $e->getMessage();
            }
        } else {
            $error_msg = implode("<br>", $errors);
        }
    }
}

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Search functionality
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$where_clause = "";
$params = [];

if (!empty($search)) {
    $where_clause = "WHERE customer_code LIKE ? OR first_name LIKE ? OR last_name LIKE ? OR email LIKE ? OR phone LIKE ?";
    $search_param = "%$search%";
    $params = [$search_param, $search_param, $search_param, $search_param, $search_param];
}

// Get total records for pagination
$count_sql = "SELECT COUNT(*) as total FROM customers $where_clause";
$count_stmt = $db->prepare($count_sql);
$count_stmt->execute($params);
$total_records = $count_stmt->fetch(PDO::FETCH_ASSOC)['total'];
$total_pages = ceil($total_records / $limit);

// Get customers
$sql = "SELECT * FROM customers $where_clause ORDER BY id DESC LIMIT $limit OFFSET $offset";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$customers = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>🎓 Customers - Gown Management System</title>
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
        .user-badge { background: rgba(255,255,255,0.2); padding: 8px 15px; border-radius: 20px; }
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
            transition: 0.3s;
        }
        .btn-primary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; }
        .btn-danger { background: #dc3545; color: white; }
        .btn-warning { background: #ffc107; color: #333; }
        .btn-sm { padding: 5px 10px; font-size: 12px; }
        .btn:hover { transform: translateY(-2px); opacity: 0.9; }
        
        .form-container {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            display: none;
            backdrop-filter: blur(2px);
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
            transition: border-color 0.3s;
        }
        input:focus, select:focus, textarea:focus { outline: none; border-color: #667eea; }
        .form-buttons { margin-top: 20px; text-align: right; }
        
        .table-container {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            backdrop-filter: blur(2px);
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
        tr:hover { background: rgba(0,0,0,0.02); }
        
        .status {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
            display: inline-block;
        }
        .status-active { background: #d4edda; color: #155724; }
        .status-inactive { background: #f8d7da; color: #721c24; }
        .status-blocked { background: #f8d7da; color: #721c24; }
        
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
            background: white;
        }
        .pagination .active {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
        }
        
        .alert {
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        .alert-success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; border-left: 4px solid #28a745; }
        .alert-error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; border-left: 4px solid #dc3545; }
        
        .action-icons a { margin: 0 5px; text-decoration: none; }
        
        @media (max-width: 768px) {
            .header { flex-direction: column; gap: 10px; text-align: center; }
            .table-header { flex-direction: column; }
            .search-box input { width: 100%; }
            table { font-size: 12px; }
            th, td { padding: 8px; }
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="logo"><h2>🎓 Graduation Gowns Ordering and Clearance</h2></div>
        <div class="user-info">
            <span class="user-badge">Welcome, <?php echo htmlspecialchars($current_user['full_name']); ?> (<?php echo htmlspecialchars($current_user['role']); ?>)</span>
            <a href="index.php" class="logout-btn">← Dashboard</a>
            <a href="logout.php" class="logout-btn" onclick="return confirm('Are you sure you want to logout?')">Logout</a>
        </div>
    </div>
    
    <div class="container">
        <?php if (isset($success_msg)): ?>
            <div class="alert alert-success"><?php echo $success_msg; ?></div>
        <?php endif; ?>
        <?php if (isset($error_msg)): ?>
            <div class="alert alert-error"><?php echo $error_msg; ?></div>
        <?php endif; ?>
        
        <div style="margin-bottom: 20px;">
            <button onclick="toggleForm()" class="btn btn-primary" id="toggleBtn">+ Add New Customer</button>
        </div>
        
        <div class="form-container" id="customerForm">
            <div class="form-title"><?php echo $edit_customer ? 'Edit Customer' : 'Add New Customer'; ?></div>
            <form method="POST" action="">
                <?php if ($edit_customer): ?>
                    <input type="hidden" name="customer_id" value="<?php echo $edit_customer['id']; ?>">
                <?php endif; ?>
                
                <div class="form-grid">
                    <div class="form-group">
                        <label>Customer Code *</label>
                        <input type="text" name="customer_code" required 
                               value="<?php echo $edit_customer ? htmlspecialchars($edit_customer['customer_code']) : ''; ?>"
                               placeholder="e.g., CUST001">
                    </div>
                    <div class="form-group">
                        <label>First Name *</label>
                        <input type="text" name="first_name" required 
                               value="<?php echo $edit_customer ? htmlspecialchars($edit_customer['first_name']) : ''; ?>">
                    </div>
                    <div class="form-group">
                        <label>Last Name *</label>
                        <input type="text" name="last_name" required 
                               value="<?php echo $edit_customer ? htmlspecialchars($edit_customer['last_name']) : ''; ?>">
                    </div>
                    <div class="form-group">
                        <label>Email *</label>
                        <input type="email" name="email" required 
                               value="<?php echo $edit_customer ? htmlspecialchars($edit_customer['email']) : ''; ?>">
                    </div>
                    <div class="form-group">
                        <label>Phone *</label>
                        <input type="text" name="phone" required 
                               value="<?php echo $edit_customer ? htmlspecialchars($edit_customer['phone']) : ''; ?>">
                    </div>
                    <div class="form-group">
                        <label>Alternative Phone</label>
                        <input type="text" name="alternative_phone" 
                               value="<?php echo $edit_customer ? htmlspecialchars($edit_customer['alternative_phone']) : ''; ?>">
                    </div>
                    <div class="form-group">
                        <label>Address</label>
                        <textarea name="address" rows="2"><?php echo $edit_customer ? htmlspecialchars($edit_customer['address']) : ''; ?></textarea>
                    </div>
                    <div class="form-group">
                        <label>City</label>
                        <input type="text" name="city" 
                               value="<?php echo $edit_customer ? htmlspecialchars($edit_customer['city']) : ''; ?>">
                    </div>
                    <div class="form-group">
                        <label>State</label>
                        <input type="text" name="state" 
                               value="<?php echo $edit_customer ? htmlspecialchars($edit_customer['state']) : ''; ?>">
                    </div>
                    <div class="form-group">
                        <label>Zip Code</label>
                        <input type="text" name="zip_code" 
                               value="<?php echo $edit_customer ? htmlspecialchars($edit_customer['zip_code']) : ''; ?>">
                    </div>
                    <div class="form-group">
                        <label>ID Card Type</label>
                        <select name="id_card_type">
                            <option value="national_id" <?php echo ($edit_customer && $edit_customer['id_card_type'] == 'national_id') ? 'selected' : ''; ?>>National ID</option>
                            <option value="passport" <?php echo ($edit_customer && $edit_customer['id_card_type'] == 'passport') ? 'selected' : ''; ?>>Passport</option>
                            <option value="driver_license" <?php echo ($edit_customer && $edit_customer['id_card_type'] == 'driver_license') ? 'selected' : ''; ?>>Driver's License</option>
                            <option value="other" <?php echo ($edit_customer && $edit_customer['id_card_type'] == 'other') ? 'selected' : ''; ?>>Other</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>ID Card Number</label>
                        <input type="text" name="id_card_number" 
                               value="<?php echo $edit_customer ? htmlspecialchars($edit_customer['id_card_number']) : ''; ?>">
                    </div>
                    <div class="form-group">
                        <label>Registration Date</label>
                        <input type="date" name="registration_date" required 
                               value="<?php echo $edit_customer ? $edit_customer['registration_date'] : date('Y-m-d'); ?>">
                    </div>
                    <div class="form-group">
                        <label>Status</label>
                        <select name="status">
                            <option value="active" <?php echo ($edit_customer && $edit_customer['status'] == 'active') ? 'selected' : ''; ?>>Active</option>
                            <option value="inactive" <?php echo ($edit_customer && $edit_customer['status'] == 'inactive') ? 'selected' : ''; ?>>Inactive</option>
                            <option value="blocked" <?php echo ($edit_customer && $edit_customer['status'] == 'blocked') ? 'selected' : ''; ?>>Blocked</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Notes</label>
                        <textarea name="notes" rows="2"><?php echo $edit_customer ? htmlspecialchars($edit_customer['notes']) : ''; ?></textarea>
                    </div>
                </div>
                <div class="form-buttons">
                    <button type="button" onclick="toggleForm()" class="btn" style="background:#6c757d; color:white;">Cancel</button>
                    <button type="submit" name="save_customer" class="btn btn-primary">Save Customer</button>
                </div>
            </form>
        </div>
        
        <div class="table-container">
            <div class="table-header">
                <h3>🎓 Customer List</h3>
                <div class="search-box">
                    <form method="GET" action="">
                        <input type="text" name="search" placeholder="Search by name, email, phone..." 
                               value="<?php echo htmlspecialchars($search); ?>">
                        <button type="submit" class="btn btn-primary btn-sm">Search</button>
                        <?php if ($search): ?>
                            <a href="customers.php" class="btn btn-sm" style="background:#6c757d; color:white;">Clear</a>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
            
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Code</th>
                        <th>Full Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>City</th>
                        <th>Reg. Date</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($customers) > 0): ?>
                        <?php foreach ($customers as $customer): ?>
                            <tr>
                                <td><?php echo $customer['id']; ?></td>
                                <td><?php echo htmlspecialchars($customer['customer_code']); ?></td>
                                <td><?php echo htmlspecialchars($customer['first_name'] . ' ' . $customer['last_name']); ?></td>
                                <td><?php echo htmlspecialchars($customer['email']); ?></td>
                                <td><?php echo htmlspecialchars($customer['phone']); ?></td>
                                <td><?php echo htmlspecialchars($customer['city']); ?></td>
                                <td><?php echo $customer['registration_date']; ?></td>
                                <td>
                                    <span class="status status-<?php echo $customer['status']; ?>">
                                        <?php echo ucfirst($customer['status']); ?>
                                    </span>
                                </td>
                                <td class="action-icons">
                                    <a href="customers.php?edit=<?php echo $customer['id']; ?>" class="btn btn-warning btn-sm">Edit</a>
                                    <a href="customers.php?delete=<?php echo $customer['id']; ?>" 
                                       class="btn btn-danger btn-sm" 
                                       onclick="return confirm('Are you sure you want to delete this customer?')">Delete</a>
                                    <a href="customer_details.php?id=<?php echo $customer['id']; ?>" class="btn btn-primary btn-sm">View</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" style="text-align: center;">No customers found</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
            
            <?php if ($total_pages > 1): ?>
                <div class="pagination">
                    <?php if ($page > 1): ?>
                        <a href="?page=<?php echo $page-1; ?>&search=<?php echo urlencode($search); ?>">« Previous</a>
                    <?php endif; ?>
                    
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <?php if ($i == $page): ?>
                            <span class="active"><?php echo $i; ?></span>
                        <?php else: ?>
                            <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>"><?php echo $i; ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>
                    
                    <?php if ($page < $total_pages): ?>
                        <a href="?page=<?php echo $page+1; ?>&search=<?php echo urlencode($search); ?>">Next »</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script>
        <?php if ($edit_customer): ?>
            document.getElementById('customerForm').classList.add('active');
            document.getElementById('toggleBtn').textContent = 'Cancel Add';
        <?php endif; ?>
        
        function toggleForm() {
            var form = document.getElementById('customerForm');
            var btn = document.getElementById('toggleBtn');
            if (form.classList.contains('active')) {
                form.classList.remove('active');
                btn.textContent = '+ Add New Customer';
                if (window.location.href.indexOf('edit=') > -1) {
                    window.location.href = 'customers.php';
                }
            } else {
                form.classList.add('active');
                btn.textContent = 'Cancel Add';
            }
        }
    </script>
</body>
</html>