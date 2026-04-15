<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config.php';
requireAuth('admin');

$db = getDB();
$id = isset($_POST['id']) ? intval($_POST['id']) : 0;
$email = trim($_POST['email'] ?? '');
$name = trim($_POST['name'] ?? '');
$role = trim($_POST['role'] ?? 'user');
$password = $_POST['password'] ?? '';
$is_active = isset($_POST['is_active']) ? intval($_POST['is_active']) : 1;
$permissions = $_POST['permissions'] ?? '[]';

if ($email === '' || $name === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Email and name required']);
    exit;
}

try {
    if ($id > 0) {
        if ($password !== '') {
            $hash = password_hash($password, PASSWORD_HASH_ALGO, PASSWORD_HASH_OPTIONS);
            $stmt = $db->prepare('UPDATE users SET email=?, name=?, role=?, permissions=?, is_active=?, password=?, updated_at=CURRENT_TIMESTAMP WHERE id=?');
            $stmt->execute([$email, $name, $role, $permissions, $is_active, $hash, $id]);
        } else {
            $stmt = $db->prepare('UPDATE users SET email=?, name=?, role=?, permissions=?, is_active=?, updated_at=CURRENT_TIMESTAMP WHERE id=?');
            $stmt->execute([$email, $name, $role, $permissions, $is_active, $id]);
        }
    } else {
        if ($password === '') {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Password required for new user']);
            exit;
        }
        $hash = password_hash($password, PASSWORD_HASH_ALGO, PASSWORD_HASH_OPTIONS);
        $stmt = $db->prepare('INSERT INTO users (email, password, name, role, permissions, is_active) VALUES (?, ?, ?, ?, ?, ?)');
        $stmt->execute([$email, $hash, $name, $role, $permissions, $is_active]);
        $id = $db->lastInsertId();
    }
    echo json_encode(['success' => true, 'id' => $id]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
