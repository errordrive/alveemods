<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config.php';
requireAuth('admin');

try {
    $db = getDB();
    $stmt = $db->prepare('SELECT id, email, name, role, permissions, is_active, created_at, updated_at FROM users ORDER BY created_at DESC');
    $stmt->execute();
    echo json_encode(['success' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
