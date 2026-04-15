<?php
/**
 * Image Optimization API
 * Automatically optimizes and compresses images for faster loading
 */

header('Content-Type: application/json');
header('Cache-Control: public, max-age=31536000'); // Cache for 1 year

// Get image path from query parameter
$imagePath = $_GET['img'] ?? '';

if (empty($imagePath)) {
    http_response_code(400);
    echo json_encode(['error' => 'No image path provided']);
    exit;
}

// Security: Prevent directory traversal
$imagePath = str_replace(['../', '..\\'], '', $imagePath);
$fullPath = $_SERVER['DOCUMENT_ROOT'] . '/' . ltrim($imagePath, '/');

if (!file_exists($fullPath)) {
    http_response_code(404);
    header('Content-Type: image/png');
    
    // Return a 1x1 transparent placeholder
    echo base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
    exit;
}

// Get requested quality and width
$quality = isset($_GET['q']) ? max(50, min(100, intval($_GET['q']))) : 80;
$maxWidth = isset($_GET['w']) ? max(100, min(2000, intval($_GET['w']))) : null;

// Get image info
$imageInfo = getimagesize($fullPath);
if (!$imageInfo) {
    http_response_code(500);
    echo json_encode(['error' => 'Invalid image']);
    exit;
}

$mimeType = $imageInfo['mime'];
$originalWidth = $imageInfo[0];
$originalHeight = $imageInfo[1];

// Calculate new dimensions if width is specified
if ($maxWidth && $originalWidth > $maxWidth) {
    $ratio = $maxWidth / $originalWidth;
    $newWidth = $maxWidth;
    $newHeight = intval($originalHeight * $ratio);
} else {
    $newWidth = $originalWidth;
    $newHeight = $originalHeight;
}

// Load image based on type
$sourceImage = null;
switch ($mimeType) {
    case 'image/jpeg':
    case 'image/jpg':
        $sourceImage = @imagecreatefromjpeg($fullPath);
        break;
    case 'image/png':
        $sourceImage = @imagecreatefrompng($fullPath);
        break;
    case 'image/gif':
        $sourceImage = @imagecreatefromgif($fullPath);
        break;
    case 'image/webp':
        $sourceImage = @imagecreatefromwebp($fullPath);
        break;
    default:
        // Unsupported format, serve original
        header('Content-Type: ' . $mimeType);
        readfile($fullPath);
        exit;
}

if (!$sourceImage) {
    // Failed to load, serve original
    header('Content-Type: ' . $mimeType);
    readfile($fullPath);
    exit;
}

// Create optimized image
$optimizedImage = imagecreatetruecolor($newWidth, $newHeight);

// Preserve transparency for PNG
if ($mimeType === 'image/png') {
    imagealphablending($optimizedImage, false);
    imagesavealpha($optimizedImage, true);
    $transparent = imagecolorallocatealpha($optimizedImage, 0, 0, 0, 127);
    imagefill($optimizedImage, 0, 0, $transparent);
}

// Resize image
imagecopyresampled(
    $optimizedImage, $sourceImage,
    0, 0, 0, 0,
    $newWidth, $newHeight,
    $originalWidth, $originalHeight
);

// Output optimized image
header('Content-Type: image/jpeg'); // Always output as JPEG for better compression
header('Content-Disposition: inline');

imagejpeg($optimizedImage, null, $quality);

// Free memory
imagedestroy($sourceImage);
imagedestroy($optimizedImage);
