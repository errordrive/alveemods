<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config.php';

requireAuth('moderator');

// Helper function for file size formatting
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

// Allowed file extensions for display
const ALLOWED_EXTENSIONS = [
    // Images
    'jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'svg', 'ico',
    // APK files
    'apk', 'apks', 'apkm', 'xapk', 'apkx',
    // Other media
    'mp4', 'webm', 'mp3', 'wav', 'ogg',
    'zip', 'rar', '7z', 'tar', 'gz',
    'pdf', 'doc', 'docx', 'txt'
];

// Blocked extensions (programming files)
const BLOCKED_EXTENSIONS = [
    'php', 'html', 'htm', 'js', 'css', 'json', 'xml', 
    'sql', 'sh', 'bat', 'py', 'java', 'c', 'cpp', 'h',
    'env', 'gitignore', 'htaccess'
];

function getFileExtension($filename) {
    $parts = explode('.', $filename);
    return strtolower(end($parts));
}

function isAllowedFile($filename) {
    $ext = getFileExtension($filename);
    
    // Check if blocked
    if (in_array($ext, BLOCKED_EXTENSIONS)) {
        return false;
    }
    
    // Check if explicitly allowed
    if (in_array($ext, ALLOWED_EXTENSIONS)) {
        return true;
    }
    
    // Default: block unknown extensions
    return false;
}

function scanDirectory($dir, $type, &$files, $db) {
    if (!is_dir($dir)) {
        return;
    }
    
    $scannedFiles = scandir($dir);
    
    foreach ($scannedFiles as $file) {
        if ($file === '.' || $file === '..') {
            continue;
        }
        
        $filePath = $dir . '/' . $file;
        
        if (is_file($filePath)) {
            // Skip if not allowed
            if (!isAllowedFile($file)) {
                continue;
            }
            
            $relativePath = str_replace('../', '', $filePath);
            $fileSize = filesize($filePath);
            $ext = getFileExtension($file);
            
            $fileInfo = [
                'name' => $file,
                'path' => $relativePath,
                'type' => $type,
                'extension' => $ext,
                'size' => $fileSize,
                'sizeFormatted' => formatFileSize($fileSize),
                'modified' => filemtime($filePath),
                'modifiedFormatted' => date('Y-m-d H:i:s', filemtime($filePath)),
                'usedBy' => null,
                'canDelete' => true,
                'isImage' => in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'svg']),
                'isApk' => in_array($ext, ['apk', 'apks', 'apkm', 'xapk', 'apkx'])
            ];
            
            // Check if file is being used in database
            if ($type === 'apps') {
                $stmt = $db->prepare('SELECT id, name, version FROM apps WHERE icon_url = ?');
                $stmt->execute([$relativePath]);
                $app = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($app) {
                    $fileInfo['usedBy'] = [
                        'type' => 'app_icon',
                        'id' => $app['id'],
                        'name' => $app['name'],
                        'version' => $app['version']
                    ];
                    $fileInfo['canDelete'] = false;
                }
            } elseif ($type === 'apks') {
                $stmt = $db->prepare('SELECT id, name, version FROM apps WHERE apk_url = ?');
                $stmt->execute([$relativePath]);
                $app = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($app) {
                    $fileInfo['usedBy'] = [
                        'type' => 'app_apk',
                        'id' => $app['id'],
                        'name' => $app['name'],
                        'version' => $app['version']
                    ];
                    $fileInfo['canDelete'] = false;
                }
            } elseif ($type === 'banners') {
                $stmt = $db->prepare('SELECT id FROM banners WHERE image_url = ?');
                $stmt->execute([$relativePath]);
                $banner = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($banner) {
                    $fileInfo['usedBy'] = [
                        'type' => 'banner',
                        'id' => $banner['id']
                    ];
                    $fileInfo['canDelete'] = false;
                }
            }
            
            $files[] = $fileInfo;
        }
    }
}

try {
    $db = getDB();
    $uploadDir = __DIR__ . '/../uploads';
    $files = [];
    
    // Scan all subdirectories
    $directories = ['apps', 'apks', 'banners'];
    
    foreach ($directories as $dir) {
        $fullPath = $uploadDir . '/' . $dir;
        scanDirectory($fullPath, $dir, $files, $db);
    }
    
    // Sort by modified date (newest first)
    usort($files, function($a, $b) {
        return $b['modified'] - $a['modified'];
    });
    
    // Calculate storage usage
    $totalSize = 0;
    foreach ($files as $file) {
        $totalSize += $file['size'];
    }
    
    // Get disk space info
    $uploadPath = realpath($uploadDir);
    $freeSpace = disk_free_space($uploadPath);
    $totalSpace = disk_total_space($uploadPath);
    $usedSpace = $totalSpace - $freeSpace;
    
    http_response_code(200);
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
            'usedByApp' => $totalSize,
            'usedByAppFormatted' => formatFileSize($totalSize),
            'usedPercentage' => $totalSpace > 0 ? round(($usedSpace / $totalSpace) * 100, 1) : 0,
            'appPercentage' => $totalSpace > 0 ? round(($totalSize / $totalSpace) * 100, 2) : 0
        ]
    ]);
    
} catch (Exception $e) {
    error_log('File manager bridge error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Failed to load files',
        'message' => $e->getMessage()
    ]);
}
