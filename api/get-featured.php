<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
require_once __DIR__ . '/../config.php';

try {
    $db = getDB();
    $stmt = $db->prepare('SELECT id, name, package_name, version, size, icon_url, apk_url, apk_url AS download_url, description, category, rating, downloads FROM apps WHERE is_active = 1 AND is_featured = 1 ORDER BY downloads DESC LIMIT 10');
    $stmt->execute();
    echo json_encode(['success' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
