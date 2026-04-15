<?php
// CRITICAL: Set limits BEFORE any other code runs
// These must be set before the file upload is processed by PHP
@ini_set('upload_max_filesize', '500M');
@ini_set('post_max_size', '550M');
@ini_set('memory_limit', '256M');
@ini_set('max_execution_time', '600');
@ini_set('max_input_time', '600');

header('Content-Type: application/json');
require_once __DIR__ . '/../config.php';
requireAuth('moderator');

$uploadDir = __DIR__ . '/../uploads/';
if (!file_exists($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

$response = ['success' => false, 'message' => ''];

try {
    // Check if file was uploaded
    if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
        $errorMessages = [
            UPLOAD_ERR_INI_SIZE => 'File exceeds upload_max_filesize directive in php.ini',
            UPLOAD_ERR_FORM_SIZE => 'File exceeds MAX_FILE_SIZE directive in HTML form',
            UPLOAD_ERR_PARTIAL => 'File was only partially uploaded',
            UPLOAD_ERR_NO_FILE => 'No file was uploaded',
            UPLOAD_ERR_NO_TMP_DIR => 'Missing temporary folder',
            UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk',
            UPLOAD_ERR_EXTENSION => 'A PHP extension stopped the file upload',
        ];
        
        $error = $_FILES['file']['error'] ?? UPLOAD_ERR_NO_FILE;
        throw new Exception($errorMessages[$error] ?? 'Unknown upload error');
    }

    $file = $_FILES['file'];
    $originalName = basename($file['name']);
    $fileSize = $file['size'];
    $tmpPath = $file['tmp_name'];
    
    // Validate file extension
    $allowedExtensions = ['apk', 'jpg', 'jpeg', 'png', 'gif', 'webp'];
    $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    
    if (!in_array($extension, $allowedExtensions)) {
        throw new Exception('Invalid file type. Allowed: ' . implode(', ', $allowedExtensions));
    }
    
    // Clean filename and keep original name with timestamp to avoid overwrites
    $cleanName = preg_replace('/[^a-zA-Z0-9._-]/', '_', pathinfo($originalName, PATHINFO_FILENAME));
    $timestamp = time();
    $newFilename = $cleanName . '_' . $timestamp . '.' . $extension;
    $targetPath = $uploadDir . $newFilename;
    
    // Check disk space (require at least 1GB free)
    $freeSpace = disk_free_space($uploadDir);
    if ($freeSpace < 1073741824) { // 1GB in bytes
        throw new Exception('Insufficient disk space. Please contact administrator.');
    }
    
    // Move uploaded file
    if (!move_uploaded_file($tmpPath, $targetPath)) {
        throw new Exception('Failed to move uploaded file to destination');
    }
    
    // Verify file was written successfully
    if (!file_exists($targetPath)) {
        throw new Exception('File upload completed but file not found');
    }
    
    // Get file info
    $actualSize = filesize($targetPath);
    $readableSize = formatFileSize($actualSize);
    
    // Generate URL
    $fileUrl = 'uploads/' . $newFilename;
    
    // Calculate SHA signatures for APK files
    $signatures = [];
    if ($extension === 'apk') {
        $signatures['sha256'] = hash_file('sha256', $targetPath);
        $signatures['sha1'] = hash_file('sha1', $targetPath);
        $signatures['md5'] = hash_file('md5', $targetPath);
    }
    
    $response = [
        'success' => true,
        'message' => 'File uploaded successfully',
        'filename' => $newFilename,
        'original_name' => $originalName,
        'url' => $fileUrl,
        'size' => $actualSize,
        'readable_size' => $readableSize,
        'type' => $extension,
        'signatures' => $signatures
    ];
    
} catch (Exception $e) {
    http_response_code(500);
    $response = [
        'success' => false,
        'message' => $e->getMessage()
    ];
}

echo json_encode($response);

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
