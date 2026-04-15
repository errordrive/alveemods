<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
require_once __DIR__ . '/../config.php';

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);
$appId = isset($input['app_id']) ? intval($input['app_id']) : 0;

if ($appId <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid app ID']);
    exit;
}

try {
    $db = getDB();
    
    // Increment download count
    $stmt = $db->prepare('UPDATE apps SET downloads = downloads + 1 WHERE id = ?');
    $stmt->execute([$appId]);
    
    // Log download with geo and device info
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    
    // Simple country detection
    $country = 'Unknown';
    $region = 'Unknown';
    $device = 'Unknown';
    
    // Detect device type
    if (preg_match('/mobile|android|iphone/i', $userAgent)) {
        $device = 'Mobile';
    } elseif (preg_match('/tablet|ipad/i', $userAgent)) {
        $device = 'Tablet';
    } else {
        $device = 'Desktop';
    }
    
    // Insert download log
    try {
        $stmt = $db->prepare('INSERT INTO download_logs (app_id, ip_address, country, region, device) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([$appId, $ip, $country, $region, $device]);
    } catch (Exception $logError) {
        // Log error but don't fail the download
        error_log('Download log error: ' . $logError->getMessage());
    }
    
    // Get updated count
    $stmt = $db->prepare('SELECT downloads FROM apps WHERE id = ?');
    $stmt->execute([$appId]);
    $result = $stmt->fetch();
    
    echo json_encode([
        'success' => true,
        'downloads' => $result['downloads'] ?? 0
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
