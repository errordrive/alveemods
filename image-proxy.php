<?php
/**
 * Image Proxy for Admin Subdomain
 * Allows admin.alveemods.net to load images from alveemods.net
 * This helps with CORS issues when accessing images from subdomains
 */

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, HEAD, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('X-Content-Type-Options: nosniff');

// Get the image path from query string
$imagePath = isset($_GET['src']) ? $_GET['src'] : '';

if (empty($imagePath)) {
    header('HTTP/1.0 400 Bad Request');
    exit('Missing src parameter');
}

// Validate path to prevent directory traversal attacks
$imagePath = str_replace(['../', '..\\', '\\'], '/', $imagePath);
$imagePath = ltrim($imagePath, '/');

// Define allowed directories
$allowedDirs = ['uploads/apps/', 'uploads/banners/', 'uploads/thumbnails/', 'uploads/apks/'];
$isAllowed = false;
foreach ($allowedDirs as $dir) {
    if (strpos($imagePath, $dir) === 0) {
        $isAllowed = true;
        break;
    }
}

if (!$isAllowed) {
    header('HTTP/1.0 403 Forbidden');
    exit('Access denied');
}

// Build the full file path
$filePath = __DIR__ . '/' . $imagePath;

// Verify file exists
if (!file_exists($filePath) || !is_file($filePath)) {
    header('HTTP/1.0 404 Not Found');
    exit('File not found');
}

// Get MIME type
$mimeType = mime_content_type($filePath);
if (empty($mimeType)) {
    $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
    $mimeTypes = [
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'gif' => 'image/gif',
        'webp' => 'image/webp',
        'svg' => 'image/svg+xml',
        'ico' => 'image/x-icon'
    ];
    $mimeType = $mimeTypes[$ext] ?? 'application/octet-stream';
}

// Set cache headers
header('Cache-Control: public, max-age=31536000');
header('Pragma: public');
header('Expires: ' . gmdate('D, d M Y H:i:s', time() + 31536000) . ' GMT');
header('Last-Modified: ' . gmdate('D, d M Y H:i:s', filemtime($filePath)) . ' GMT');

// Output the file
header('Content-Type: ' . $mimeType);
header('Content-Length: ' . filesize($filePath));
header('Content-Disposition: inline; filename="' . basename($filePath) . '"');

readfile($filePath);
?>
