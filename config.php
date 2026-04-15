<?php
// ============================================
// ALVEEMODS - PHP DATABASE CONFIGURATION
// ============================================

// Database connection
define('DB_TYPE', 'mysql'); // sqlite or mysql
define('DB_SQLITE_PATH', __DIR__ . '/cache/alvee.db');
define('DB_HOST', 'localhost');
define('DB_NAME', 'u684912024_alvee');
define('DB_USER', 'u684912024_alveehasan');
define('DB_PASS', 'u684912024_Alveehasan');

// Site config
define('SITE_NAME', 'AlveeMods');
define('SITE_URL', 'https://alveemods.net');
define('ADMIN_DOMAIN', '@alveemods.net');

// Security
define('SESSION_TIMEOUT', 28800); // 8 hours - better for mobile devices that may go to sleep
define('PASSWORD_HASH_ALGO', PASSWORD_BCRYPT);
define('PASSWORD_HASH_OPTIONS', ['cost' => 12]);
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOGIN_LOCKOUT_TIME', 900); // 15 minutes

// Error handling
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    $secureCookie = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_set_cookie_params([
        'lifetime' => SESSION_TIMEOUT,
        'path' => '/',
        'domain' => '',
        'secure' => $secureCookie,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

// Load security functions after session start
require_once __DIR__ . '/includes/security.php';

// Initialize security features
Security::init();
Security::setSecurityHeaders();
Security::checkBlockedIP();

// Database connection function
function getDB() {
    static $pdo = null;
    if ($pdo === null) {
        try {
            if (DB_TYPE === 'sqlite' && file_exists(DB_SQLITE_PATH)) {
                $pdo = new PDO('sqlite:' . DB_SQLITE_PATH);
            } else {
                $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
                $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci"
                ]);
            }
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            die('Database connection failed: ' . $e->getMessage());
        }
    }
    return $pdo;
}

// Session timeout check
if (isset($_SESSION['last_activity'])) {
    if ((time() - $_SESSION['last_activity']) > SESSION_TIMEOUT) {
        // Session expired
        session_unset();
        session_destroy();
        session_start(); // Start a new session
        $_SESSION['session_expired'] = true;
    } else {
        // Session still valid, update last activity
        $_SESSION['last_activity'] = time();
    }
} else {
    // First access, set last activity
    $_SESSION['last_activity'] = time();
}

// Helper functions
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function isModerator() {
    return isset($_SESSION['role']) && in_array($_SESSION['role'], ['admin', 'moderator']);
}

function h($text) {
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

function redirect($url) {
    header('Location: ' . $url);
    exit;
}

function requireAuth($role = 'moderator') {
    // Ensure session is started
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    $roleOrder = ['user' => 1, 'moderator' => 2, 'admin' => 3];
    $sessionRole = $_SESSION['role'] ?? null;
    $isLoggedIn = isset($_SESSION['user_id']) && isset($_SESSION['email']);

    if (!$isLoggedIn) {
        http_response_code(401);
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Unauthorized', 'reason' => 'Not logged in', 'debug' => ['session_id' => session_id(), 'has_user_id' => isset($_SESSION['user_id'])]]);
        exit;
    }
    
    if (!isset($roleOrder[$sessionRole]) || $roleOrder[$sessionRole] < $roleOrder[$role]) {
        http_response_code(401);
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Unauthorized', 'reason' => 'Insufficient permissions', 'required' => $role, 'current' => $sessionRole]);
        exit;
    }
}

function json_response($data, $code = 200) {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

function escape_sql($value) {
    return addslashes($value);
}

?>
