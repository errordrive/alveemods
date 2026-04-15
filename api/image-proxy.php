<?php
/**
 * Image Proxy & Optimizer
 * Fetches external images and serves them to avoid CORS issues
 * Also caches images for better performance
 */

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$imageUrl = isset($_GET['url']) ? $_GET['url'] : '';

if (empty($imageUrl)) {
    http_response_code(400);
    die('Image URL required');
}

// Security: Only allow specific domains
$allowedDomains = [
    'ui-avatars.com',
    'images.unsplash.com',
    'via.placeholder.com',
    'i.imgur.com'
];

$parsedUrl = parse_url($imageUrl);
$domain = $parsedUrl['host'] ?? '';

$allowed = false;
foreach ($allowedDomains as $allowedDomain) {
    if (strpos($domain, $allowedDomain) !== false) {
        $allowed = true;
        break;
    }
}

if (!$allowed) {
    http_response_code(403);
    die('Domain not allowed');
}

// Create cache directory
$cacheDir = __DIR__ . '/../cache/images/';
if (!is_dir($cacheDir)) {
    mkdir($cacheDir, 0755, true);
}

// Generate cache filename
$cacheKey = md5($imageUrl);
$cacheFile = $cacheDir . $cacheKey . '.cache';
$cacheMetaFile = $cacheDir . $cacheKey . '.meta';

// Check if cached and not expired (24 hours)
if (file_exists($cacheFile) && file_exists($cacheMetaFile)) {
    $cacheAge = time() - filemtime($cacheFile);
    if ($cacheAge < 86400) { // 24 hours
        $meta = json_decode(file_get_contents($cacheMetaFile), true);
        header('Content-Type: ' . $meta['content_type']);
        header('Content-Length: ' . filesize($cacheFile));
        header('Cache-Control: public, max-age=86400');
        header('X-Cache: HIT');
        readfile($cacheFile);
        exit;
    }
}

// Fetch image
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $imageUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
curl_setopt($ch, CURLOPT_MAXREDIRS, 3);
curl_setopt($ch, CURLOPT_TIMEOUT, 10);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
curl_setopt($ch, CURLOPT_USERAGENT, 'AlveeMods/1.0');

$imageData = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$contentType = curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
curl_close($ch);

if ($httpCode !== 200 || empty($imageData)) {
    // Return placeholder image
    http_response_code(404);
    header('Content-Type: image/svg+xml');
    echo '<svg width="256" height="256" xmlns="http://www.w3.org/2000/svg"><rect width="256" height="256" fill="#ddd"/><text x="50%" y="50%" text-anchor="middle" dy=".3em" fill="#999" font-size="20">No Image</text></svg>';
    exit;
}

// Cache the image
file_put_contents($cacheFile, $imageData);
file_put_contents($cacheMetaFile, json_encode([
    'content_type' => $contentType,
    'url' => $imageUrl,
    'cached_at' => date('Y-m-d H:i:s')
]));

// Serve the image
header('Content-Type: ' . $contentType);
header('Content-Length: ' . strlen($imageData));
header('Cache-Control: public, max-age=86400');
header('X-Cache: MISS');
echo $imageData;
?>
