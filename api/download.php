<?php
// Direct APK download endpoint - forces download of actual APK file
require_once __DIR__ . '/../config.php';

// CORS headers
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Get file path from URL
$filePath = isset($_GET['file']) ? $_GET['file'] : '';

if (empty($filePath)) {
    http_response_code(400);
    die('File path required');
}

// Clean the file path - remove any '../' for security
$filePath = str_replace(['../', '..\\'], '', $filePath);

// Security: Only allow files from uploads directory
if (strpos($filePath, 'uploads/') !== 0 && strpos($filePath, 'uploads\\') !== 0) {
    // If doesn't start with uploads/, add it
    $filePath = 'uploads/' . ltrim($filePath, '/');
}

// Build full file path
$fullPath = __DIR__ . '/../' . $filePath;
$fullPath = str_replace('\\', '/', $fullPath);

// Debug logging
error_log("Download Request - File: $filePath");
error_log("Download Request - Full Path: $fullPath");
error_log("Download Request - File Exists: " . (file_exists($fullPath) ? 'YES' : 'NO'));

// Check if file exists
if (!file_exists($fullPath)) {
    // Try alternate paths
    $baseName = basename($filePath);
    $alternatePaths = [
        __DIR__ . '/../uploads/' . $baseName,
        __DIR__ . '/../uploads/apks/' . $baseName,
        __DIR__ . '/../uploads/apps/' . $baseName,
        __DIR__ . '/uploads/' . $baseName
    ];
    
    foreach ($alternatePaths as $altPath) {
        if (file_exists($altPath)) {
            $fullPath = $altPath;
            error_log("Download - Found file at: $fullPath");
            break;
        }
    }
    
    // Still not found
    if (!file_exists($fullPath)) {
        error_log("Download - File not found anywhere: $baseName");
        http_response_code(404);
        die('File not found: ' . htmlspecialchars($baseName) . '. Please re-upload the APK.');
    }
}

// Get file info
$fileName = basename($fullPath);
$fileSize = filesize($fullPath);
$mimeType = 'application/vnd.android.package-archive';

// Set headers for direct download
header('Content-Type: ' . $mimeType);
header('Content-Disposition: attachment; filename="' . $fileName . '"');
header('Content-Length: ' . $fileSize);
header('Content-Transfer-Encoding: binary');
header('Accept-Ranges: bytes');
header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
header('Pragma: public');
header('Expires: 0');

// Handle range requests for resume support
if (isset($_SERVER['HTTP_RANGE'])) {
    $range = $_SERVER['HTTP_RANGE'];
    list($unit, $range) = explode('=', $range, 2);
    
    if ($unit === 'bytes') {
        list($start, $end) = explode('-', $range);
        $start = intval($start);
        $end = $end ? intval($end) : $fileSize - 1;
        
        http_response_code(206); // Partial Content
        header("Content-Range: bytes $start-$end/$fileSize");
        header('Content-Length: ' . ($end - $start + 1));
        
        $file = fopen($fullPath, 'rb');
        fseek($file, $start);
        $bytesToRead = $end - $start + 1;
        
        while ($bytesToRead > 0 && !feof($file)) {
            $chunkSize = min(8192, $bytesToRead);
            echo fread($file, $chunkSize);
            $bytesToRead -= $chunkSize;
            flush();
        }
        
        fclose($file);
    }
} else {
    // Normal download - stream file in chunks
    $file = fopen($fullPath, 'rb');
    
    while (!feof($file)) {
        echo fread($file, 8192);
        flush();
    }
    
    fclose($file);
}

exit;
