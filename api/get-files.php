<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config.php';
requireAuth('moderator');

$uploadDir = __DIR__ . '/../uploads/';

try {
    // Get all files from uploads directory recursively
    $files = [];
    $totalSize = 0;
    
    // Scan uploads directory
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($uploadDir, RecursiveDirectoryIterator::SKIP_DOTS),
        RecursiveIteratorIterator::SELF_FIRST
    );
    
    foreach ($iterator as $file) {
        if ($file->isFile()) {
            $relativePath = str_replace($uploadDir, '', $file->getPathname());
            $fileSize = $file->getSize();
            $totalSize += $fileSize;
            
            // Determine file type based on directory
            $type = 'other';
            if (strpos($relativePath, 'apps/') === 0) {
                $type = 'apps';
            } elseif (strpos($relativePath, 'apks/') === 0 || strpos($relativePath, '.apk') !== false) {
                $type = 'apks';
            } elseif (strpos($relativePath, 'banners/') === 0) {
                $type = 'banners';
            } elseif (strpos($relativePath, 'thumbnails/') === 0) {
                $type = 'thumbnails';
            }
            
            // Skip temp directories
            if (strpos($relativePath, 'temp_') === 0) {
                continue;
            }
            
            $files[] = [
                'name' => $file->getFilename(),
                'path' => 'uploads/' . $relativePath,
                'size' => $fileSize,
                'sizeFormatted' => formatFileSize($fileSize),
                'modified' => $file->getMTime(),
                'modifiedFormatted' => date('Y-m-d H:i', $file->getMTime()),
                'type' => $type,
                'canDelete' => true
            ];
        }
    }
    
    // Sort by modified time (newest first)
    usort($files, function($a, $b) {
        return $b['modified'] - $a['modified'];
    });
    
    // Get server storage info
    $diskFree = disk_free_space($uploadDir);
    $diskTotal = disk_total_space($uploadDir);
    $diskUsed = $diskTotal - $diskFree;
    $diskUsagePercent = round(($diskUsed / $diskTotal) * 100, 2);
    
    echo json_encode([
        'success' => true,
        'files' => $files,
        'stats' => [
            'totalFiles' => count($files),
            'totalSize' => $totalSize,
            'totalSizeFormatted' => formatFileSize($totalSize),
            'diskTotal' => $diskTotal,
            'diskTotalFormatted' => formatFileSize($diskTotal),
            'diskFree' => $diskFree,
            'diskFreeFormatted' => formatFileSize($diskFree),
            'diskUsed' => $diskUsed,
            'diskUsedFormatted' => formatFileSize($diskUsed),
            'diskUsagePercent' => $diskUsagePercent
        ]
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}

function formatFileSize($bytes) {
    if ($bytes >= 1073741824) {
        return number_format($bytes / 1073741824, 2) . ' GB';
    } elseif ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 2) . ' MB';
    } elseif ($bytes >= 1024) {
        return number_format($bytes / 1024, 2) . ' KB';
    }
    return $bytes . ' bytes';
}
