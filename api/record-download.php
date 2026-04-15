<?php
require_once __DIR__ . '/../config.php';
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id > 0) {
    try {
        $db = getDB();
        
        // Increment download count
        $stmt = $db->prepare('UPDATE apps SET downloads = downloads + 1 WHERE id = ?');
        $stmt->execute([$id]);
        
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
        
        // Insert download log - handle errors gracefully
        try {
            if (DB_TYPE === 'mysql') {
                $stmt = $db->prepare('INSERT INTO download_logs (app_id, ip_address, country, region, device) VALUES (?, ?, ?, ?, ?)');
                $stmt->execute([$id, $ip, $country, $region, $device]);
            } else {
                // SQLite fallback
                $stmt = $db->prepare('INSERT INTO download_logs (app_id, ip_address) VALUES (?, ?)');
                $stmt->execute([$id, $ip]);
            }
        } catch (Exception $logError) {
            // Log the error but don't fail the download
            error_log('Download log insertion error: ' . $logError->getMessage());
        }
        
        echo json_encode(['success' => true]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => $e->getMessage()]);
    }
} else {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid app ID']);
}
?>
