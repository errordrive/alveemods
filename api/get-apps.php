<?php
require_once __DIR__ . '/../config.php';
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

$db = getDB();
$category = isset($_GET['category']) ? $_GET['category'] : 'All';
$search = isset($_GET['search']) ? $_GET['search'] : '';
$status = isset($_GET['status']) && $_GET['status'] !== '' ? (int)$_GET['status'] : null; // 1 or 0
$sort = $_GET['sort'] ?? 'downloads'; // downloads | newest
$limit = isset($_GET['limit']) ? max(1, min(100, (int)$_GET['limit'])) : 50;

try {
    $sql = 'SELECT * FROM apps WHERE 1=1';
    $params = [];

    if ($status !== null) {
        $sql .= ' AND is_active = ?';
        $params[] = $status;
    } else {
        $sql .= ' AND is_active = 1';
    }

    if ($category !== 'All' && $category !== '') {
        $sql .= ' AND category = ?';
        $params[] = $category;
    }

    if ($search !== '') {
        $sql .= ' AND (name LIKE ? OR package_name LIKE ?)';
        $params[] = "%$search%";
        $params[] = "%$search%";
    }

    if ($sort === 'newest') {
        $sql .= ' ORDER BY created_at DESC';
    } else {
        $sql .= ' ORDER BY downloads DESC';
    }

    $sql .= ' LIMIT ' . $limit;

    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $apps = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['success' => true, 'data' => $apps]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
