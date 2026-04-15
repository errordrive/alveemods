<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config.php';
requireAuth('moderator');

$db = getDB();
$id = isset($_POST['id']) ? intval($_POST['id']) : 0;
$title = trim($_POST['title'] ?? '');
$description = trim($_POST['description'] ?? '');
$category = trim($_POST['category'] ?? '');
$order = intval($_POST['order_num'] ?? 0);
$is_active = isset($_POST['is_active']) ? intval($_POST['is_active']) : 1;

if ($title === '' || $category === '') {
    http_response_code(400);
    echo json_encode(['error' => 'Title and category required']);
    exit;
}

try {
    if ($id > 0) {
        $stmt = $db->prepare('UPDATE sections SET title=?, description=?, category=?, order_num=?, is_active=?, updated_at=CURRENT_TIMESTAMP WHERE id=?');
        $stmt->execute([$title, $description, $category, $order, $is_active, $id]);
    } else {
        $stmt = $db->prepare('INSERT INTO sections (title, description, category, order_num, is_active) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([$title, $description, $category, $order, $is_active]);
        $id = $db->lastInsertId();
    }
    echo json_encode(['success' => true, 'id' => $id]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
