<?php
require_once __DIR__ . '/../config.php';

header('Content-Type: application/json');

function requireAPIAuth() {
    Security::requireAuth();
}

function verifyAPICSRF() {
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        
        if (!Security::verifyCSRFToken($token)) {
            Security::logSecurityEvent('api_csrf_failed', [
                'endpoint' => $_SERVER['REQUEST_URI'] ?? '',
                'method' => $_SERVER['REQUEST_METHOD']
            ]);
            
            http_response_code(403);
            echo json_encode(['success' => false, 'error' => 'Invalid CSRF token']);
            exit;
        }
    }
}

function validateRequestMethod($allowedMethods = ['POST']) {
    if (!in_array($_SERVER['REQUEST_METHOD'], $allowedMethods)) {
        http_response_code(405);
        echo json_encode(['success' => false, 'error' => 'Method not allowed']);
        exit;
    }
}

function getSecureInput($key, $default = null, $sanitize = true) {
    $value = $_POST[$key] ?? $_GET[$key] ?? $default;
    
    if ($sanitize && is_string($value)) {
        return Security::sanitizeInput($value);
    }
    
    return $value;
}

function sendJSON($data, $statusCode = 200) {
    http_response_code($statusCode);
    echo json_encode($data);
    exit;
}

function sendError($message, $statusCode = 400) {
    Security::logSecurityEvent('api_error', [
        'endpoint' => $_SERVER['REQUEST_URI'] ?? '',
        'error' => $message
    ]);
    
    sendJSON(['success' => false, 'error' => $message], $statusCode);
}

function sendSuccess($data = [], $message = 'Success') {
    sendJSON(array_merge(['success' => true, 'message' => $message], $data));
}

function rateLimit($action, $limit = 20, $period = 60) {
    try {
        Security::checkRateLimit($action, $limit, $period);
    } catch (Exception $e) {
        sendError($e->getMessage(), 429);
    }
}
