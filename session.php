<?php
// session.php - Session management
session_start();

class SessionManager {
    
    public static function isLoggedIn() {
        return isset($_SESSION['user_id']) && isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
    }
    
    public static function hasRole($role) {
        if (!self::isLoggedIn()) return false;
        return isset($_SESSION['user_role']) && $_SESSION['user_role'] === $role;
    }
    
    public static function requireLogin() {
        if (!self::isLoggedIn()) {
            header("Location: login.php?error=Please login first");
            exit();
        }
    }
    
    public static function getCurrentUser() {
        if (self::isLoggedIn()) {
            return [
                'id' => $_SESSION['user_id'],
                'username' => $_SESSION['username'],
                'full_name' => $_SESSION['full_name'],
                'email' => $_SESSION['user_email'],
                'role' => $_SESSION['user_role']
            ];
        }
        return null;
    }
    
    public static function logout() {
        $_SESSION = array();
        if (isset($_COOKIE[session_name()])) {
            setcookie(session_name(), '', time()-3600, '/');
        }
        session_destroy();
    }
}
?>