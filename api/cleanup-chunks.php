<?php
// Cleanup orphaned chunk directories
header('Content-Type: application/json');
require_once __DIR__ . '/../config.php';

$uploadDir = __DIR__ . '/../uploads/';
$fileIdentifier = isset($_POST['file_identifier']) ? $_POST['file_identifier'] : '';

try {
    if ($fileIdentifier) {
        // Clean specific temp directory
        $tempDir = $uploadDir . 'temp_' . $fileIdentifier . '/';
        if (file_exists($tempDir) && is_dir($tempDir)) {
            deleteDirectory($tempDir);
            echo json_encode([
                'success' => true,
                'message' => 'Cleaned up chunks for identifier: ' . $fileIdentifier
            ]);
        } else {
            echo json_encode([
                'success' => true,
                'message' => 'No chunks found for identifier: ' . $fileIdentifier
            ]);
        }
    } else {
        // Clean all orphaned temp directories (older than 1 hour)
        $cleaned = 0;
        $oneHourAgo = time() - 3600;
        
        $dirs = glob($uploadDir . 'temp_*', GLOB_ONLYDIR);
        foreach ($dirs as $dir) {
            if (filemtime($dir) < $oneHourAgo) {
                deleteDirectory($dir);
                $cleaned++;
            }
        }
        
        echo json_encode([
            'success' => true,
            'message' => "Cleaned up $cleaned orphaned temp directories"
        ]);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}

function deleteDirectory($dir) {
    if (!is_dir($dir)) return;
    
    $files = array_diff(scandir($dir), ['.', '..']);
    foreach ($files as $file) {
        $path = $dir . '/' . $file;
        if (is_dir($path)) {
            deleteDirectory($path);
        } else {
            unlink($path);
        }
    }
    rmdir($dir);
}
