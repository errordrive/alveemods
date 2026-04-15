<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
require_once __DIR__ . '/../config.php';

$showAll = isset($_GET['all']) ? (int)$_GET['all'] === 1 : false;

try {
    $db = getDB();
    $sql = 'SELECT * FROM banners';
    if (!$showAll) {
        $sql .= ' WHERE is_active = 1';
    }
    $sql .= ' ORDER BY order_num ASC, id DESC';

    $stmt = $db->prepare($sql);
    $stmt->execute();
    echo json_encode(['success' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
