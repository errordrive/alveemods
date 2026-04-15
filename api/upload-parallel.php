<?php
/**
 * ULTRA-FAST PARALLEL CHUNKED UPLOAD API
 * Supports concurrent chunk uploads for maximum speed
 * Optimized for 300MB+ APK files
 */

// Maximum performance settings
@ini_set('memory_limit', '512M');
@ini_set('max_execution_time', '900');
@ini_set('max_input_time', '900');
@ini_set('upload_max_filesize', '15M'); // Per chunk
@ini_set('post_max_size', '20M');

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/../config.php';
requireAuth('moderator');

$uploadDir = __DIR__ . '/../uploads/';
$tempDir = $uploadDir . 'temp/';

// Create directories if needed
if (!file_exists($tempDir)) {
    mkdir($tempDir, 0755, true);
}

try {
    $action = $_POST['action'] ?? 'upload';
    
    switch ($action) {
        case 'init':
            // Initialize upload session
            handleInit();
            break;
            
        case 'upload':
            // Upload a chunk
            handleChunkUpload();
            break;
            
        case 'merge':
            // Merge all chunks
            handleMerge();
            break;
            
        case 'cancel':
            // Cancel and cleanup
            handleCancel();
            break;
            
        case 'resume':
            // Check resume status
            handleResume();
            break;
            
        default:
            throw new Exception('Invalid action');
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
        'error' => $e->getMessage()
    ]);
}

/**
 * Initialize upload session
 */
function handleInit() {
    global $tempDir;
    
    $fileName = $_POST['fileName'] ?? '';
    $fileSize = intval($_POST['fileSize'] ?? 0);
    $totalChunks = intval($_POST['totalChunks'] ?? 0);
    $uploadId = $_POST['uploadId'] ?? '';
    
    if (!$fileName || !$fileSize || !$totalChunks || !$uploadId) {
        throw new Exception('Missing initialization parameters');
    }
    
    // Create upload directory
    $uploadPath = $tempDir . $uploadId . '/';
    if (!file_exists($uploadPath)) {
        mkdir($uploadPath, 0755, true);
    }
    
    // Save upload metadata
    $metadata = [
        'fileName' => $fileName,
        'fileSize' => $fileSize,
        'totalChunks' => $totalChunks,
        'uploadId' => $uploadId,
        'startTime' => time(),
        'chunks' => []
    ];
    
    file_put_contents($uploadPath . 'metadata.json', json_encode($metadata));
    
    echo json_encode([
        'success' => true,
        'message' => 'Upload initialized',
        'uploadId' => $uploadId
    ]);
}

/**
 * Handle chunk upload with parallel support
 */
function handleChunkUpload() {
    global $tempDir;
    
    $uploadId = $_POST['uploadId'] ?? '';
    $chunkIndex = intval($_POST['chunkIndex'] ?? -1);
    $chunkHash = $_POST['chunkHash'] ?? ''; // For integrity verification
    
    if (!$uploadId || $chunkIndex < 0) {
        throw new Exception('Missing chunk parameters');
    }
    
    $uploadPath = $tempDir . $uploadId . '/';
    $metadataFile = $uploadPath . 'metadata.json';
    
    if (!file_exists($metadataFile)) {
        throw new Exception('Upload session not found. Please reinitialize.');
    }
    
    // Validate chunk file
    if (!isset($_FILES['chunk']) || $_FILES['chunk']['error'] !== UPLOAD_ERR_OK) {
        throw new Exception('Chunk upload failed: ' . getUploadErrorMessage($_FILES['chunk']['error'] ?? UPLOAD_ERR_NO_FILE));
    }
    
    $chunkTmpPath = $_FILES['chunk']['tmp_name'];
    $chunkSize = $_FILES['chunk']['size'];
    $chunkPath = $uploadPath . 'chunk_' . str_pad($chunkIndex, 6, '0', STR_PAD_LEFT);
    
    // Verify chunk integrity if hash provided
    if ($chunkHash) {
        $actualHash = hash_file('md5', $chunkTmpPath);
        if ($actualHash !== $chunkHash) {
            throw new Exception('Chunk integrity check failed');
        }
    }
    
    // Move chunk to storage
    if (!move_uploaded_file($chunkTmpPath, $chunkPath)) {
        throw new Exception('Failed to save chunk');
    }
    
    // Update metadata with chunk info
    $metadata = json_decode(file_get_contents($metadataFile), true);
    $metadata['chunks'][$chunkIndex] = [
        'size' => $chunkSize,
        'time' => time(),
        'hash' => $chunkHash
    ];
    
    // Use file locking to prevent race conditions in parallel uploads
    $fp = fopen($metadataFile, 'w');
    if (flock($fp, LOCK_EX)) {
        fwrite($fp, json_encode($metadata));
        flock($fp, LOCK_UN);
    }
    fclose($fp);
    
    $uploadedCount = count($metadata['chunks']);
    $totalChunks = $metadata['totalChunks'];
    $progress = round(($uploadedCount / $totalChunks) * 100, 2);
    
    echo json_encode([
        'success' => true,
        'message' => "Chunk {$chunkIndex} uploaded",
        'chunkIndex' => $chunkIndex,
        'uploadedChunks' => $uploadedCount,
        'totalChunks' => $totalChunks,
        'progress' => $progress,
        'complete' => $uploadedCount >= $totalChunks
    ]);
}

/**
 * Merge all chunks into final file
 */
function handleMerge() {
    global $tempDir, $uploadDir;
    
    $uploadId = $_POST['uploadId'] ?? '';
    
    if (!$uploadId) {
        throw new Exception('Missing upload ID');
    }
    
    $uploadPath = $tempDir . $uploadId . '/';
    $metadataFile = $uploadPath . 'metadata.json';
    
    if (!file_exists($metadataFile)) {
        throw new Exception('Upload session not found');
    }
    
    $metadata = json_decode(file_get_contents($metadataFile), true);
    $totalChunks = $metadata['totalChunks'];
    
    // Verify all chunks exist
    for ($i = 0; $i < $totalChunks; $i++) {
        $chunkPath = $uploadPath . 'chunk_' . str_pad($i, 6, '0', STR_PAD_LEFT);
        if (!file_exists($chunkPath)) {
            throw new Exception("Missing chunk {$i}. Upload incomplete.");
        }
    }
    
    // Create final filename
    $originalName = $metadata['fileName'];
    $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    $cleanName = preg_replace('/[^a-zA-Z0-9._-]/', '_', pathinfo($originalName, PATHINFO_FILENAME));
    $timestamp = time();
    $finalFileName = $cleanName . '_' . $timestamp . '.' . $extension;
    
    // Determine target directory based on file type
    $targetDir = $uploadDir;
    if ($extension === 'apk') {
        $targetDir = $uploadDir . 'apks/';
    } elseif (in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
        $targetDir = $uploadDir . 'apps/';
    }
    
    if (!file_exists($targetDir)) {
        mkdir($targetDir, 0755, true);
    }
    
    $finalPath = $targetDir . $finalFileName;
    
    // Merge chunks using optimized file operations
    $finalFile = fopen($finalPath, 'wb');
    if (!$finalFile) {
        throw new Exception('Failed to create final file');
    }
    
    $startTime = microtime(true);
    
    for ($i = 0; $i < $totalChunks; $i++) {
        $chunkPath = $uploadPath . 'chunk_' . str_pad($i, 6, '0', STR_PAD_LEFT);
        
        // Use stream copy for better performance
        $chunkFile = fopen($chunkPath, 'rb');
        if ($chunkFile) {
            stream_copy_to_stream($chunkFile, $finalFile);
            fclose($chunkFile);
            
            // Delete chunk immediately after merging
            unlink($chunkPath);
        }
    }
    
    fclose($finalFile);
    
    $mergeTime = round(microtime(true) - $startTime, 2);
    
    // Cleanup metadata and temp directory
    unlink($metadataFile);
    @rmdir($uploadPath);
    
    // Get file info
    $actualSize = filesize($finalPath);
    $readableSize = formatFileSize($actualSize);
    
    // Calculate SHA signatures for APK files
    $signatures = [];
    if ($extension === 'apk') {
        $signatures['sha256'] = hash_file('sha256', $finalPath);
        $signatures['sha1'] = hash_file('sha1', $finalPath);
        $signatures['md5'] = hash_file('md5', $finalPath);
    }
    
    // Construct relative URL
    $relativeUrl = str_replace($uploadDir, 'uploads/', $finalPath);
    
    $totalTime = time() - $metadata['startTime'];
    $avgSpeed = round($actualSize / $totalTime / 1024 / 1024, 2); // MB/s
    
    echo json_encode([
        'success' => true,
        'complete' => true,
        'message' => 'File uploaded and merged successfully',
        'filename' => $finalFileName,
        'original_name' => $originalName,
        'url' => $relativeUrl,
        'size' => $actualSize,
        'readable_size' => $readableSize,
        'type' => $extension,
        'signatures' => $signatures,
        'stats' => [
            'totalTime' => $totalTime . 's',
            'mergeTime' => $mergeTime . 's',
            'avgSpeed' => $avgSpeed . ' MB/s',
            'chunks' => $totalChunks
        ]
    ]);
}

/**
 * Cancel upload and cleanup
 */
function handleCancel() {
    global $tempDir;
    
    $uploadId = $_POST['uploadId'] ?? '';
    
    if (!$uploadId) {
        throw new Exception('Missing upload ID');
    }
    
    $uploadPath = $tempDir . $uploadId . '/';
    
    if (file_exists($uploadPath)) {
        // Delete all chunks
        $files = glob($uploadPath . '*');
        foreach ($files as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }
        rmdir($uploadPath);
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'Upload cancelled and cleaned up'
    ]);
}

/**
 * Check resume status
 */
function handleResume() {
    global $tempDir;
    
    $uploadId = $_POST['uploadId'] ?? '';
    
    if (!$uploadId) {
        throw new Exception('Missing upload ID');
    }
    
    $uploadPath = $tempDir . $uploadId . '/';
    $metadataFile = $uploadPath . 'metadata.json';
    
    if (!file_exists($metadataFile)) {
        echo json_encode([
            'success' => false,
            'message' => 'No resume data found',
            'canResume' => false
        ]);
        return;
    }
    
    $metadata = json_decode(file_get_contents($metadataFile), true);
    $uploadedChunks = array_keys($metadata['chunks']);
    
    echo json_encode([
        'success' => true,
        'canResume' => true,
        'uploadedChunks' => $uploadedChunks,
        'totalChunks' => $metadata['totalChunks'],
        'fileName' => $metadata['fileName'],
        'fileSize' => $metadata['fileSize']
    ]);
}

/**
 * Get upload error message
 */
function getUploadErrorMessage($errorCode) {
    $errorMessages = [
        UPLOAD_ERR_INI_SIZE => 'File exceeds upload_max_filesize in php.ini',
        UPLOAD_ERR_FORM_SIZE => 'File exceeds MAX_FILE_SIZE in form',
        UPLOAD_ERR_PARTIAL => 'File was only partially uploaded',
        UPLOAD_ERR_NO_FILE => 'No file was uploaded',
        UPLOAD_ERR_NO_TMP_DIR => 'Missing temporary folder',
        UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk',
        UPLOAD_ERR_EXTENSION => 'Upload stopped by PHP extension'
    ];
    return $errorMessages[$errorCode] ?? 'Unknown upload error';
}

/**
 * Format file size
 */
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
