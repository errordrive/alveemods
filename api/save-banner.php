<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config.php';
requireAuth('moderator');

$db = getDB();
$id = isset($_POST['id']) ? intval($_POST['id']) : 0;
$image = trim($_POST['image_url'] ?? '');
$title = trim($_POST['title'] ?? '');
$subtitle = trim($_POST['subtitle'] ?? '');
$cta = trim($_POST['cta_link'] ?? '');
$order = intval($_POST['order_num'] ?? 0);
$type = trim($_POST['banner_type'] ?? 'content');
$is_active = isset($_POST['is_active']) ? intval($_POST['is_active']) : 1;

if ($image === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Image URL required']);
    exit;
}

// Validate banner type
if (!in_array($type, ['hero', 'content'])) {
    $type = 'content';
}

try {
    if ($id > 0) {
        $stmt = $db->prepare('UPDATE banners SET image_url=?, title=?, subtitle=?, cta_link=?, order_num=?, banner_type=?, is_active=?, updated_at=CURRENT_TIMESTAMP WHERE id=?');
        $stmt->execute([$image, $title, $subtitle, $cta, $order, $type, $is_active, $id]);
    } else {
        $stmt = $db->prepare('INSERT INTO banners (image_url, title, subtitle, cta_link, order_num, banner_type, is_active) VALUES (?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([$image, $title, $subtitle, $cta, $order, $type, $is_active]);
        $id = $db->lastInsertId();
    }
    echo json_encode(['success' => true, 'id' => $id]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
