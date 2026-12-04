<?php
// admin/includes/auth.php – Authentication & RBAC Helper

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Global CSRF Protection for Admin panel POST requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current_script = $_SERVER['SCRIPT_NAME'] ?? '';
    if (strpos($current_script, '/admin/') !== false && strpos($current_script, '/login.php') === false) {
        if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
            http_response_code(403);
            die("CSRF verification failed. Please refresh the page and try again.");
        }
    }
}

require_once __DIR__ . '/../../config/database.php';

/**
 * Checks if the administrator is logged in. Redirects to login page if not.
 */
function check_auth(): void {
    if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
        header("Location: " . BASE_URL . "/admin/login.php");
        exit;
    }
}

/**
 * Checks if the logged-in admin has a specific permission.
 * @param string $permission_slug The permission slug (e.g. 'manage_settings')
 * @return bool True if has permission, false otherwise
 */
function has_permission(string $permission_slug): bool {
    if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
        return false;
    }
    
    // Super Admin has access to everything
    if ($_SESSION['admin_role_name'] === 'Super Admin') {
        return true;
    }
    
    // Fetch permissions for the user's role from session
    if (!isset($_SESSION['admin_permissions'])) {
        // Fallback to DB query if session not cached
        try {
            $db = db();
            $stmt = $db->prepare("
                SELECT p.slug 
                FROM permissions p
                JOIN role_permissions rp ON p.id = rp.permission_id
                WHERE rp.role_id = ?
            ");
            $stmt->execute([$_SESSION['admin_role_id']]);
            $_SESSION['admin_permissions'] = $stmt->fetchAll(PDO::FETCH_COLUMN);
        } catch (PDOException $e) {
            error_log("Failed to fetch permissions: " . $e->getMessage());
            return false;
        }
    }
    
    return in_array($permission_slug, $_SESSION['admin_permissions']);
}

/**
 * Requires a permission, aborts execution with a 403 response if missing.
 * @param string $permission_slug The permission slug
 */
function require_permission(string $permission_slug): void {
    check_auth();
    if (!has_permission($permission_slug)) {
        http_response_code(403);
        include __DIR__ . '/../403.php'; // Include custom 403 page if exists
        exit("403 Forbidden - You do not have permissions to access this module.");
    }
}

/**
 * Logs admin activity to the audit trail
 * @param string $action General action name (e.g. 'Update Settings')
 * @param string|null $details Specific details
 */
function log_activity(string $action, ?string $details = null): void {
    $admin_id = $_SESSION['admin_id'] ?? null;
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
    $ua = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
    
    try {
        $db = db();
        $stmt = $db->prepare("INSERT INTO activity_logs (admin_id, action, details, ip_address, user_agent) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$admin_id, $action, $details, $ip, $ua]);
    } catch (PDOException $e) {
        error_log("Failed to log activity: " . $e->getMessage());
    }
}

/**
 * Get the session CSRF token, generating one if it does not exist.
 */
function get_csrf_token(): string {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify if the submitted token matches the session CSRF token.
 */
function verify_csrf_token(?string $token): bool {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $session_token = $_SESSION['csrf_token'] ?? '';
    if (empty($session_token) || empty($token)) {
        return false;
    }
    return hash_equals($session_token, $token);
}
