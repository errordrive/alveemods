<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config.php';
requireAuth('moderator');

try {
    $db = getDB();
    $analytics = [];

    $stmt = $db->prepare('SELECT category, COUNT(*) as apps, COALESCE(SUM(downloads), 0) as downloads FROM apps GROUP BY category ORDER BY downloads DESC');
    $stmt->execute();
    $analytics['categories'] = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

    $stmt = $db->prepare('SELECT id, name, COALESCE(downloads, 0) as downloads, category, icon_url FROM apps ORDER BY downloads DESC LIMIT 8');
    $stmt->execute();
    $analytics['top_apps'] = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

    $stmt = $db->prepare('SELECT dl.id, dl.created_at, dl.ip_address, a.name, a.icon_url FROM download_logs dl JOIN apps a ON dl.app_id = a.id ORDER BY dl.created_at DESC LIMIT 12');
    $stmt->execute();
    $analytics['recent_downloads'] = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

    echo json_encode([
        'success' => true, 
        'data' => $analytics
    ], JSON_UNESCAPED_SLASHES);
} catch (Exception $e) {
    error_log('Analytics error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false, 
        'message' => $e->getMessage()
    ], JSON_UNESCAPED_SLASHES);
}
