<?php
/**
 * Security Functions
 * Provides CSRF protection, XSS prevention, rate limiting, and more
 */

class Security {
    private static $sessionStarted = false;

    public static function init() {
        // Only set security headers and check IP, don't start session here
        // Session is managed by config.php
        if (session_status() === PHP_SESSION_ACTIVE) {
            if (!isset($_SESSION['last_regeneration'])) {
                $_SESSION['last_regeneration'] = time();
            } elseif (time() - $_SESSION['last_regeneration'] > 300) {
                session_regenerate_id(true);
                $_SESSION['last_regeneration'] = time();
            }
        }
    }

    public static function generateCSRFToken() {
        self::init();
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    public static function verifyCSRFToken($token) {
        self::init();
        return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
    }

    public static function sanitizeInput($data) {
        if (is_array($data)) {
            return array_map([self::class, 'sanitizeInput'], $data);
        }
        return htmlspecialchars(strip_tags(trim($data)), ENT_QUOTES, 'UTF-8');
    }

    public static function validateEmail($email) {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    public static function checkRateLimit($action, $limit = 5, $period = 300) {
        self::init();
        $key = 'rate_limit_' . $action . '_' . self::getClientIP();
        
        if (!isset($_SESSION[$key])) {
            $_SESSION[$key] = ['count' => 1, 'first_attempt' => time()];
            return true;
        }

        $data = $_SESSION[$key];
        $timePassed = time() - $data['first_attempt'];

        if ($timePassed > $period) {
            $_SESSION[$key] = ['count' => 1, 'first_attempt' => time()];
            return true;
        }

        if ($data['count'] >= $limit) {
            $remainingTime = $period - $timePassed;
            throw new Exception("Too many attempts. Please try again in " . ceil($remainingTime / 60) . " minutes.");
        }

        $_SESSION[$key]['count']++;
        return true;
    }

    public static function resetRateLimit($action) {
        self::init();
        $key = 'rate_limit_' . $action . '_' . self::getClientIP();
        unset($_SESSION[$key]);
    }

    public static function getClientIP() {
        $ipKeys = ['HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_FORWARDED', 
                   'HTTP_X_CLUSTER_CLIENT_IP', 'HTTP_FORWARDED_FOR', 'HTTP_FORWARDED', 'REMOTE_ADDR'];
        
        foreach ($ipKeys as $key) {
            if (array_key_exists($key, $_SERVER)) {
                $ip = explode(',', $_SERVER[$key])[0];
                if (filter_var($ip, FILTER_VALIDATE_IP)) {
                    return $ip;
                }
            }
        }
        return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    }

    public static function requireAuth() {
        self::init();
        
        if (!isset($_SESSION['user_id']) || !isset($_SESSION['email'])) {
            http_response_code(401);
            if (self::isAjaxRequest()) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'error' => 'Authentication required']);
            } else {
                header('Location: /admin/login.php');
            }
            exit;
        }

        if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > 1800)) {
            session_unset();
            session_destroy();
            http_response_code(401);
            if (self::isAjaxRequest()) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'error' => 'Session expired']);
            } else {
                header('Location: /admin/login.php?timeout=1');
            }
            exit;
        }

        $_SESSION['last_activity'] = time();
    }

    public static function isAjaxRequest() {
        return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
               strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';
    }

    public static function setSecurityHeaders() {
        header('X-Frame-Options: DENY');
        header('X-Content-Type-Options: nosniff');
        header('X-XSS-Protection: 1; mode=block');
        header("Content-Security-Policy: default-src 'self' 'unsafe-inline' 'unsafe-eval' https://fonts.googleapis.com https://fonts.gstatic.com; img-src 'self' data: https:;");
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
        
        if (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') {
            header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
        }
    }

    public static function logSecurityEvent($event, $details = []) {
        $logFile = __DIR__ . '/../cache/security.log';
        $logEntry = [
            'timestamp' => date('Y-m-d H:i:s'),
            'ip' => self::getClientIP(),
            'event' => $event,
            'details' => $details,
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown'
        ];
        
        @file_put_contents($logFile, json_encode($logEntry) . PHP_EOL, FILE_APPEND);
    }

    public static function checkBlockedIP() {
        $blockedIPs = self::getBlockedIPs();
        $clientIP = self::getClientIP();
        
        if (in_array($clientIP, $blockedIPs)) {
            self::logSecurityEvent('blocked_ip_attempt', ['ip' => $clientIP]);
            http_response_code(403);
            die('Access Denied');
        }
    }

    private static function getBlockedIPs() {
        $file = __DIR__ . '/../cache/blocked_ips.txt';
        if (file_exists($file)) {
            return array_filter(array_map('trim', file($file)));
        }
        return [];
    }
}

// Don't auto-initialize here - let config.php handle it
// Security::init();
// Security::setSecurityHeaders();
// Security::checkBlockedIP();
