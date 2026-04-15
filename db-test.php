<?php
// Database Connection Test
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Database Connection Test</h2>";
echo "<pre>";

// Database credentials
define('DB_HOST', 'localhost');
define('DB_NAME', 'u684912024_alvee');
define('DB_USER', 'u684912024_alveehasan');
define('DB_PASS', 'u684912024_Alveehasan');

try {
    echo "Testing database connection...\n";
    echo "Host: " . DB_HOST . "\n";
    echo "Database: " . DB_NAME . "\n";
    echo "User: " . DB_USER . "\n\n";
    
    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci"
    ]);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "✅ SUCCESS! Database connected successfully!\n\n";
    
    // Test query
    $stmt = $pdo->query('SELECT COUNT(*) as count FROM apps');
    $result = $stmt->fetch();
    echo "Total apps in database: " . $result['count'] . "\n";
    
    $stmt = $pdo->query('SELECT COUNT(*) as count FROM users');
    $result = $stmt->fetch();
    echo "Total users in database: " . $result['count'] . "\n";
    
    echo "\n✅ Database is working perfectly!\n";
    
} catch (Exception $e) {
    echo "❌ ERROR: " . $e->getMessage() . "\n";
    echo "\nPossible solutions:\n";
    echo "1. Check if database credentials in config.php are correct\n";
    echo "2. Check if database exists\n";
    echo "3. Check if database user has proper permissions\n";
    echo "4. Contact your hosting provider\n";
}

echo "</pre>";

echo "<hr>";
echo "<p><strong>If database is working, your website should work now!</strong></p>";
echo "<p><a href='index.php'>Go to Homepage</a> | <a href='admin/login.php'>Go to Admin Login</a></p>";
?>
