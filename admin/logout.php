<?php
// admin/logout.php – Administrator Logout Handler

require_once __DIR__ . '/includes/auth.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Log activity before logging out
if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
    log_activity('Logout', 'Admin logged out');
}

// Unset all session variables
$_SESSION = [];

// Destroy session cookie if set
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Destroy session
session_destroy();

// Redirect to login
header("Location: login.php");
exit;
