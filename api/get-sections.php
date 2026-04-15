<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config.php';

try {
    $db = getDB();
    $stmt = $db->prepare('SELECT * FROM sections WHERE is_active = 1 ORDER BY order_num ASC, id DESC');
    $stmt->execute();
    $sections = $stmt->fetchAll();

    // Optionally attach apps per section (top 5 by downloads)
    foreach ($sections as &$sec) {
        $a = $db->prepare('SELECT * FROM apps WHERE category = ? AND is_active = 1 ORDER BY downloads DESC LIMIT 5');
        $a->execute([$sec['category']]);
        $sec['apps'] = $a->fetchAll();
    }

    echo json_encode($sections);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
