<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config.php';
requireAuth('moderator');

try {
    $db = getDB();
    $stats = [];

    $stats['apps'] = (int)($db->query('SELECT COUNT(*) as c FROM apps')->fetch()['c'] ?? 0);
    $stats['downloads'] = (int)($db->query('SELECT SUM(downloads) as s FROM apps')->fetch()['s'] ?? 0);
    $stats['visitors'] = (int)($db->query('SELECT COUNT(*) as c FROM analytics')->fetch()['c'] ?? 0);
    $stats['users'] = (int)($db->query('SELECT COUNT(*) as c FROM users')->fetch()['c'] ?? 0);

    echo json_encode(['success' => true, 'data' => $stats]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
