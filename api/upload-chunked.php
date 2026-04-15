<?php
// Chunked file upload endpoint - handles large files by accepting them in chunks
header('Content-Type: application/json');
require_once __DIR__ . '/../config.php';
requireAuth('moderator');

@ini_set('memory_limit', '512M');
@ini_set('max_execution_time', '900');

$uploadDir = __DIR__ . '/../uploads/';
if (!file_exists($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

try {
    // Get chunk parameters
    $chunkIndex = isset($_POST['chunkIndex']) ? intval($_POST['chunkIndex']) : 0;
    $totalChunks = isset($_POST['totalChunks']) ? intval($_POST['totalChunks']) : 1;
    $fileName = isset($_POST['fileName']) ? basename($_POST['fileName']) : '';
    $fileIdentifier = isset($_POST['fileIdentifier']) ? $_POST['fileIdentifier'] : '';
    
    if (!$fileName || !$fileIdentifier) {
        throw new Exception('Missing file information');
    }
    
    // Validate chunk upload
    if (!isset($_FILES['chunk'])) {
        throw new Exception('No chunk file received');
    }
    
    if ($_FILES['chunk']['error'] !== UPLOAD_ERR_OK) {
        $errorMessages = [
            UPLOAD_ERR_INI_SIZE => 'File exceeds upload_max_filesize in php.ini',
            UPLOAD_ERR_FORM_SIZE => 'File exceeds MAX_FILE_SIZE in form',
            UPLOAD_ERR_PARTIAL => 'File was only partially uploaded',
            UPLOAD_ERR_NO_FILE => 'No file was uploaded',
            UPLOAD_ERR_NO_TMP_DIR => 'Missing temporary folder',
            UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk',
            UPLOAD_ERR_EXTENSION => 'Upload stopped by PHP extension'
        ];
        $error = $errorMessages[$_FILES['chunk']['error']] ?? 'Unknown upload error';
        throw new Exception($error);
    }
    
    $chunkTmpPath = $_FILES['chunk']['tmp_name'];
    $chunkSize = $_FILES['chunk']['size'];
    
    // Create temporary directory for chunks
    $tempDir = $uploadDir . 'temp_' . $fileIdentifier . '/';
    if (!file_exists($tempDir)) {
        mkdir($tempDir, 0755, true);
    }
    
    // Save this chunk
    $chunkPath = $tempDir . 'chunk_' . $chunkIndex;
    if (!move_uploaded_file($chunkTmpPath, $chunkPath)) {
        throw new Exception('Failed to save chunk');
    }
    
    // Check if all chunks are uploaded
    $uploadedChunks = [];
    for ($i = 0; $i < $totalChunks; $i++) {
        if (file_exists($tempDir . 'chunk_' . $i)) {
            $uploadedChunks[] = $i;
        }
    }
    
    // If all chunks are uploaded, combine them
    if (count($uploadedChunks) === $totalChunks) {
        // Clean filename
        $extension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        $cleanName = preg_replace('/[^a-zA-Z0-9._-]/', '_', pathinfo($fileName, PATHINFO_FILENAME));
        $timestamp = time();
        $finalFileName = $cleanName . '_' . $timestamp . '.' . $extension;
        $finalPath = $uploadDir . $finalFileName;
        
        // Combine chunks
        $finalFile = fopen($finalPath, 'wb');
        if (!$finalFile) {
            throw new Exception('Failed to create final file');
        }
        
        for ($i = 0; $i < $totalChunks; $i++) {
            $chunkData = file_get_contents($tempDir . 'chunk_' . $i);
            fwrite($finalFile, $chunkData);
            unlink($tempDir . 'chunk_' . $i); // Delete chunk after combining
        }
        fclose($finalFile);
        
        // Remove temp directory after successful combination
        @rmdir($tempDir);
        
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
        
        echo json_encode([
            'success' => true,
            'complete' => true,
            'message' => 'File uploaded successfully',
            'filename' => $finalFileName,
            'original_name' => $fileName,
            'url' => 'uploads/' . $finalFileName,
            'size' => $actualSize,
            'readable_size' => $readableSize,
            'type' => $extension,
            'signatures' => $signatures
        ]);
    } else {
        // More chunks needed
        echo json_encode([
            'success' => true,
            'complete' => false,
            'uploaded_chunks' => count($uploadedChunks),
            'total_chunks' => $totalChunks,
            'message' => 'Chunk ' . ($chunkIndex + 1) . ' of ' . $totalChunks . ' uploaded'
        ]);
    }
    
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
