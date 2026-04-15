<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config.php';

// Debug logging
$logFile = '/tmp/file-manager-debug.log';
file_put_contents($logFile, "\n=== " . date('Y-m-d H:i:s') . " ===\n", FILE_APPEND);
file_put_contents($logFile, "Session ID: " . session_id() . "\n", FILE_APPEND);
file_put_contents($logFile, "User ID: " . ($_SESSION['user_id'] ?? 'null') . "\n", FILE_APPEND);
file_put_contents($logFile, "Role: " . ($_SESSION['role'] ?? 'null') . "\n", FILE_APPEND);
file_put_contents($logFile, "Logged in: " . (isLoggedIn() ? 'yes' : 'no') . "\n", FILE_APPEND);

requireAuth('moderator');

file_put_contents($logFile, "Auth passed\n", FILE_APPEND);

try {
    $db = getDB();
    $uploadDir = '../uploads/';
    $files = [];
    
    // Get all apps to match with icons
    $appsStmt = $db->query('SELECT id, name, version, icon_url, apk_url FROM apps');
    $apps = $appsStmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get all banners
    $bannersStmt = $db->query('SELECT id, image_url FROM banners');
    $banners = $bannersStmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Create lookup arrays
    $iconToApp = [];
    $apkToApp = [];
    foreach ($apps as $app) {
        $iconToApp[$app['icon_url']] = $app;
        $apkToApp[$app['apk_url']] = $app;
    }
    
    $imageToApp = [];
    foreach ($banners as $banner) {
        $imageToApp[$banner['image_url']] = $banner;
    }
    
    // Scan all subdirectories
    $directories = ['apps', 'apks', 'banners'];
    
    file_put_contents($logFile, "Starting directory scan...\n", FILE_APPEND);
    
    foreach ($directories as $dir) {
        $fullPath = $uploadDir . $dir;
        file_put_contents($logFile, "Checking dir: $fullPath\n", FILE_APPEND);
        if (is_dir($fullPath)) {
            $dirFiles = scandir($fullPath);
            file_put_contents($logFile, "Found " . count($dirFiles) . " items in $dir\n", FILE_APPEND);
            foreach ($dirFiles as $file) {
                if ($file === '.' || $file === '..') continue;
                
                $filePath = $fullPath . '/' . $file;
                file_put_contents($logFile, "Processing: $file\n", FILE_APPEND);
                if (is_file($filePath)) {
                    $relativePath = 'uploads/' . $dir . '/' . $file;
                    $fileSize = filesize($filePath);
                    
                    $fileInfo = [
                        'name' => $file,
                        'path' => $relativePath,
                        'type' => $dir,
                        'size' => $fileSize,
                        'sizeFormatted' => formatFileSize($fileSize),
                        'modified' => filemtime($filePath),
                        'modifiedFormatted' => date('Y-m-d H:i:s', filemtime($filePath)),
                        'usedBy' => null,
                        'canDelete' => true
                    ];
                    
                    // Check if file is being used
                    if ($dir === 'apps' && isset($iconToApp[$relativePath])) {
                        $app = $iconToApp[$relativePath];
                        $fileInfo['usedBy'] = [
                            'type' => 'app_icon',
                            'id' => $app['id'],
                            'name' => $app['name'],
                            'version' => $app['version']
                        ];
                        $fileInfo['canDelete'] = false;
                    } elseif ($dir === 'apks' && isset($apkToApp[$relativePath])) {
                        $app = $apkToApp[$relativePath];
                        $fileInfo['usedBy'] = [
                            'type' => 'app_apk',
                            'id' => $app['id'],
                            'name' => $app['name'],
                            'version' => $app['version']
                        ];
                        $fileInfo['canDelete'] = false;
                    } elseif ($dir === 'banners' && isset($imageToApp[$relativePath])) {
                        $banner = $imageToApp[$relativePath];
                        $fileInfo['usedBy'] = [
                            'type' => 'banner',
                            'id' => $banner['id']
                        ];
                        $fileInfo['canDelete'] = false;
                    }
                    
                    $files[] = $fileInfo;
                }
            }
        }
    }
    
    // Sort by modified date (newest first)
    usort($files, function($a, $b) {
        return $b['modified'] - $a['modified'];
    });
    
    file_put_contents($logFile, "Total files collected: " . count($files) . "\n", FILE_APPEND);
    
    // Calculate storage usage
    $totalSize = 0;
    foreach ($files as $file) {
        $totalSize += $file['size'];
    }
    
    // Get available disk space
    $uploadPath = realpath($uploadDir);
    $freeSpace = disk_free_space($uploadPath);
    $totalSpace = disk_total_space($uploadPath);
    $usedSpace = $totalSpace - $freeSpace;
    $usedByApp = $totalSize; // Space used by uploads folder
    
    echo json_encode([
        'success' => true,
        'files' => $files,
        'total' => count($files),
        'storage' => [
            'totalSize' => $totalSize,
            'totalSizeFormatted' => formatFileSize($totalSize),
            'freeSpace' => $freeSpace,
            'freeSpaceFormatted' => formatFileSize($freeSpace),
            'totalSpace' => $totalSpace,
            'totalSpaceFormatted' => formatFileSize($totalSpace),
            'usedSpace' => $usedSpace,
            'usedSpaceFormatted' => formatFileSize($usedSpace),
            'usedByApp' => $usedByApp,
            'usedByAppFormatted' => formatFileSize($usedByApp),
            'usedPercentage' => $totalSpace > 0 ? round(($usedSpace / $totalSpace) * 100, 1) : 0,
            'appPercentage' => $totalSpace > 0 ? round(($usedByApp / $totalSpace) * 100, 2) : 0
        ]
    ]);
    
} catch (Exception $e) {
    error_log('File manager error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to load files: ' . $e->getMessage()
    ]);
}

function formatFileSize($bytes) {
    if ($bytes >= 1073741824) {
        return number_format($bytes / 1073741824, 2) . ' GB';
    } elseif ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 2) . ' MB';
    } elseif ($bytes >= 1024) {
        return number_format($bytes / 1024, 2) . ' KB';
    } else {
        return $bytes . ' bytes';
    }
}
