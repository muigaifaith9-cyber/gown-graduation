<?php
// logout.php - User logout script
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/config.php';

// Clear remember me cookie if exists
if (isset($_COOKIE['remember_token'])) {
    setcookie('remember_token', '', time() - 3600, '/');
    
    // Also clear from database if we have DB connection
    if (SessionManager::isLoggedIn()) {
        $database = new Database();
        $db = $database->getConnection();
        
        $update_query = "UPDATE admins SET remember_token = NULL WHERE id = :id";
        $update_stmt = $db->prepare($update_query);
        $update_stmt->bindParam(':id', $_SESSION['user_id']);
        $update_stmt->execute();
    }
}

// Perform logout
SessionManager::logout();

// Redirect to login page with message
header("Location: login.php?msg=logged_out");
exit();
?>