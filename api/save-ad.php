<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config.php';
requireAuth('moderator');

$db = getDB();
$id = isset($_POST['id']) ? intval($_POST['id']) : 0;
$title = trim($_POST['title'] ?? '');
$ad_type = trim($_POST['ad_type'] ?? '');
$image = trim($_POST['image_url'] ?? '');
$link = trim($_POST['click_url'] ?? '');
$cpm = floatval($_POST['cpm'] ?? 0);
$location = trim($_POST['location'] ?? '');
$description = trim($_POST['description'] ?? '');
$is_active = isset($_POST['is_active']) ? intval($_POST['is_active']) : 1;

if ($title === '' || $link === '' || $ad_type === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Title, ad type, and link required']);
    exit;
}

try {
    if ($id > 0) {
        $stmt = $db->prepare('UPDATE ads SET title=?, ad_type=?, image_url=?, click_url=?, cpm=?, location=?, description=?, is_active=?, updated_at=CURRENT_TIMESTAMP WHERE id=?');
        $stmt->execute([$title, $ad_type, $image, $link, $cpm, $location, $description, $is_active, $id]);
    } else {
        $stmt = $db->prepare('INSERT INTO ads (title, ad_type, image_url, click_url, cpm, location, description, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([$title, $ad_type, $image, $link, $cpm, $location, $description, $is_active]);
        $id = $db->lastInsertId();
    }
    echo json_encode(['success' => true, 'id' => $id]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
