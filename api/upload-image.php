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

// Check if file was uploaded
if (!isset($_FILES['image']) && !isset($_FILES['apk'])) {
    http_response_code(400);
    echo json_encode(['error' => 'No file provided']);
    exit;
}

$isAPK = isset($_FILES['apk']);
$file = $isAPK ? $_FILES['apk'] : $_FILES['image'];
$type = $_POST['type'] ?? 'apps'; // apps, banners, thumbnails, or apks

// Validate file upload
if ($file['error'] !== UPLOAD_ERR_OK) {
    http_response_code(400);
    echo json_encode(['error' => 'File upload failed: ' . $file['error']]);
    exit;
}

if ($isAPK) {
    // APK file validation
    $allowedMimes = ['application/vnd.android.package-archive', 'application/octet-stream'];
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    
    if ($extension !== 'apk') {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid file type. Only APK files allowed']);
        exit;
    }
    
    // Validate APK file size (100MB max)
    $maxSize = 100 * 1024 * 1024; // 100MB
    if ($file['size'] > $maxSize) {
        http_response_code(400);
        echo json_encode(['error' => 'APK file too large. Maximum size is 100MB']);
        exit;
    }
    
    $type = 'apks';
} else {
    // Image validation
    $allowedTypes = ['apps', 'banners', 'thumbnails'];
    if (!in_array($type, $allowedTypes)) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid image type']);
        exit;
    }
    
    // Validate file type
    $allowedMimes = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp', 'image/gif'];
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    
    if (!in_array($mimeType, $allowedMimes)) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid file type. Only JPG, PNG, WEBP, and GIF allowed']);
        exit;
    }
    
    // Validate file size (5MB max)
    $maxSize = 5 * 1024 * 1024; // 5MB
    if ($file['size'] > $maxSize) {
        http_response_code(400);
        echo json_encode(['error' => 'File too large. Maximum size is 5MB']);
        exit;
    }
}

// Generate filename - use original name for APK, unique name for images
$extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
if ($isAPK) {
    // Keep original APK name but sanitize it
    $originalName = pathinfo($file['name'], PATHINFO_FILENAME);
    $sanitized = preg_replace('/[^a-zA-Z0-9_-]/', '_', $originalName);
    $filename = $sanitized . '_' . time() . '.' . $extension;
} else {
    $filename = uniqid() . '_' . time() . '.' . $extension;
}

$uploadDir = __DIR__ . '/../uploads/' . $type . '/';
$uploadPath = $uploadDir . $filename;

// Create directory if it doesn't exist
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0777, true);
}

// Move uploaded file
if (!move_uploaded_file($file['tmp_name'], $uploadPath)) {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to save uploaded file']);
    exit;
}

// Return the URL path to the uploaded file
$relativePath = 'uploads/' . $type . '/' . $filename;
echo json_encode([
    'success' => true,
    'url' => $relativePath,
    'filename' => $filename,
    'type' => $type,
    'size' => $file['size'],
    'originalName' => $file['name']
]);

