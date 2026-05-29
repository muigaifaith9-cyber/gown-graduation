<?php
// store_keeper_rentals.php - Store Keeper Rental Management
require_once __DIR__ . '/config.php';
session_start();

if (!isset($_SESSION['store_keeper_logged_in']) || $_SESSION['store_keeper_logged_in'] !== true) {
    header("Location: store_keeper_login.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();

// Process Checkout
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['checkout'])) {
    $customer_code = trim($_POST['customer_code']);
    $gown_id = $_POST['gown_id'];
    $rental_days = (int)$_POST['rental_days'];
    $expected_return = date('Y-m-d', strtotime("+$rental_days days"));
    $total_amount = $_POST['total_amount'];
    $rental_number = 'RENT' . time() . rand(100, 999);
    
    // Get customer ID
    $cust_stmt = $db->prepare("SELECT id FROM customers WHERE customer_code = ? AND status = 'active'");
    $cust_stmt->execute([$customer_code]);
    $customer = $cust_stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$customer) {
        $error = "Customer not found. Please check the customer code.";
    } else {
        // Check gown availability
        $gown_stmt = $db->prepare("SELECT quantity_available, rental_price_per_day FROM gowns WHERE id = ? AND status = 'available'");
        $gown_stmt->execute([$gown_id]);
        $gown = $gown_stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$gown || $gown['quantity_available'] < 1) {
            $error = "Gown not available for rent.";
        } else {
            $db->beginTransaction();
            try {
                // Create rental
                $stmt = $db->prepare("INSERT INTO rentals (rental_number, customer_id, admin_id, rental_date, expected_return_date, total_amount, payment_status, rental_status, notes, created_at) VALUES (?, ?, 1, NOW(), ?, ?, 'paid', 'checked_out', 'Checked out by store keeper', NOW())");
                $stmt->execute([$rental_number, $customer['id'], $expected_return, $total_amount]);
                $rental_id = $db->lastInsertId();
                
                // Add rental item
                $stmt = $db->prepare("INSERT INTO rental_items (rental_id, gown_id, quantity, price_per_day, total_days, subtotal, status) VALUES (?, ?, 1, ?, ?, ?, 'checked_out')");
                $stmt->execute([$rental_id, $gown_id, $gown['rental_price_per_day'], $rental_days, $total_amount]);
                
                // Reduce stock
                $db->prepare("UPDATE gowns SET quantity_available = quantity_available - 1 WHERE id = ?")->execute([$gown_id]);
                
                $db->commit();
                $success = "Gown checked out successfully! Rental #: $rental_number";
            } catch (Exception $e) {
                $db->rollBack();
                $error = "Checkout failed: " . $e->getMessage();
            }
        }
    }
}

// Process Return
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['return_gown'])) {
    $rental_id = $_POST['rental_id'];
    $gown_id = $_POST['gown_id'];
    $actual_return = date('Y-m-d');
    
    // Get expected return date to calculate late fees
    $rental_stmt = $db->prepare("SELECT expected_return_date, total_amount FROM rentals WHERE id = ?");
    $rental_stmt->execute([$rental_id]);
    $rental = $rental_stmt->fetch(PDO::FETCH_ASSOC);
    
    $late_fee = 0;
    if ($actual_return > $rental['expected_return_date']) {
        $days_late = (strtotime($actual_return) - strtotime($rental['expected_return_date'])) / (60 * 60 * 24);
        $late_fee = $days_late * 100; // KSH 100 per day late fee
    }
    
    $db->beginTransaction();
    try {
        // Update rental status
        $stmt = $db->prepare("UPDATE rentals SET rental_status = 'returned', actual_return_date = ?, late_fee = ? WHERE id = ?");
        $stmt->execute([$actual_return, $late_fee, $rental_id]);
        
        // Update rental item status
        $db->prepare("UPDATE rental_items SET status = 'returned' WHERE rental_id = ?")->execute([$rental_id]);
        
        // Increase stock back
        $db->prepare("UPDATE gowns SET quantity_available = quantity_available + 1 WHERE id = ?")->execute([$gown_id]);
        
        $db->commit();
        $success = "Gown returned successfully!" . ($late_fee > 0 ? " Late fee: KSH " . number_format($late_fee, 2