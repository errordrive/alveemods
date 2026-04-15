<?php
require_once __DIR__ . '/../config.php';

header('Content-Type: application/json');

// Check authentication
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$filePath = $_POST['file_path'] ?? '';

if (empty($filePath)) {
    http_response_code(400);
    echo json_encode(['error' => 'No file path provided']);
    exit;
}

// Security: Only allow deletion from uploads directory
if (!preg_match('#^uploads/.+#', $filePath)) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid file path']);
    exit;
}

$fullPath = __DIR__ . '/../' . $filePath;

// Check if file exists
if (!file_exists($fullPath)) {
    echo json_encode(['success' => true, 'message' => 'File already deleted or does not exist']);
    exit;
}

// Delete the file
if (unlink($fullPath)) {
    echo json_encode(['success' => true, 'message' => 'File deleted successfully']);
} else {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to delete file']);
}
