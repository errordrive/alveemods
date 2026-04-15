<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Homepage Debug - Step by Step Check</h2><pre>";

// Step 1: Check config.php
echo "Step 1: Loading config.php...\n";
try {
    require_once __DIR__ . '/config.php';
    echo "✅ config.php loaded successfully\n\n";
} catch (Exception $e) {
    echo "❌ ERROR in config.php: " . $e->getMessage() . "\n";
    die();
}

// Step 2: Check database connection
echo "Step 2: Testing database connection...\n";
try {
    $db = getDB();
    echo "✅ Database connected\n\n";
} catch (Exception $e) {
    echo "❌ ERROR connecting database: " . $e->getMessage() . "\n";
    die();
}

// Step 3: Check security.php
echo "Step 3: Testing Security class...\n";
try {
    if (class_exists('Security')) {
        echo "✅ Security class loaded\n";
        Security::init();
        echo "✅ Security initialized\n\n";
    } else {
        echo "⚠️ Security class not found\n\n";
    }
} catch (Exception $e) {
    echo "❌ ERROR in Security: " . $e->getMessage() . "\n";
    echo "Stack trace: " . $e->getTraceAsString() . "\n\n";
}

// Step 4: Test basic queries
echo "Step 4: Testing database queries...\n";
try {
    // Test apps table
    $stmt = $db->prepare('SELECT COUNT(*) as count FROM apps WHERE is_active = 1');
    $stmt->execute();
    $result = $stmt->fetch();
    echo "✅ Apps count: " . $result['count'] . "\n";
    
    // Test banners table
    $stmt = $db->prepare('SELECT COUNT(*) as count FROM banners WHERE is_active = 1');
    $stmt->execute();
    $result = $stmt->fetch();
    echo "✅ Banners count: " . $result['count'] . "\n";
    
    // Test featured apps
    $stmt = $db->prepare('SELECT COUNT(*) as count FROM apps WHERE is_featured = 1 AND is_active = 1');
    $stmt->execute();
    $result = $stmt->fetch();
    echo "✅ Featured apps count: " . $result['count'] . "\n\n";
    
} catch (Exception $e) {
    echo "❌ ERROR in queries: " . $e->getMessage() . "\n\n";
}

// Step 5: Check if includes/footer.php exists
echo "Step 5: Checking required files...\n";
$files = [
    'includes/footer.php',
    'includes/security.php',
    'site_logo.jpg'
];

foreach ($files as $file) {
    if (file_exists(__DIR__ . '/' . $file)) {
        echo "✅ $file exists\n";
    } else {
        echo "❌ $file is MISSING!\n";
    }
}

echo "\n";
echo "Step 6: Checking cache directory...\n";
if (is_dir(__DIR__ . '/cache')) {
    echo "✅ cache directory exists\n";
    if (is_writable(__DIR__ . '/cache')) {
        echo "✅ cache directory is writable\n";
    } else {
        echo "⚠️ cache directory is NOT writable\n";
    }
} else {
    echo "❌ cache directory is MISSING!\n";
}

echo "\n===========================================\n";
echo "All checks completed!\n";
echo "===========================================\n\n";

echo "Now trying to load actual index.php content...\n\n";

// Try to include index.php and catch any errors
ob_start();
try {
    include __DIR__ . '/index.php';
    echo "\n\n✅ index.php loaded successfully!\n";
} catch (Exception $e) {
    ob_end_clean();
    echo "\n\n❌ ERROR loading index.php:\n";
    echo "Message: " . $e->getMessage() . "\n";
    echo "File: " . $e->getFile() . "\n";
    echo "Line: " . $e->getLine() . "\n";
    echo "\nStack trace:\n" . $e->getTraceAsString() . "\n";
}

echo "</pre>";
?>
