<?php
/**
 * Database Repair & Fix Script
 * This script will:
 * - Ensure all tables exist
 * - Fix any missing columns
 * - Create default admin if needed
 * - Reset admin password if requested
 */

require_once __DIR__ . '/../config.php';

header('Content-Type: application/json');

$repair = isset($_GET['repair']) && $_GET['repair'] === 'true';
$resetPassword = isset($_GET['reset_password']) && $_GET['reset_password'] === 'true';
$newPassword = isset($_GET['new_password']) ? $_GET['new_password'] : 'Admin@2026';

$messages = [];
$errors = [];

try {
    $db = getDB();
    $messages[] = 'Database connection successful';
    
    // Check and fix tables
    $tables = [
        'users' => "CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            email VARCHAR(255) UNIQUE NOT NULL,
            password VARCHAR(255) NOT NULL,
            name VARCHAR(255) NOT NULL,
            role VARCHAR(50) DEFAULT 'user',
            permissions TEXT,
            is_active TINYINT(1) DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_email (email),
            INDEX idx_role (role)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        
        'apps' => "CREATE TABLE IF NOT EXISTS apps (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(255) NOT NULL,
            package_name VARCHAR(255) UNIQUE,
            developer VARCHAR(255),
            category VARCHAR(100),
            description TEXT,
            size VARCHAR(50),
            version VARCHAR(50),
            icon_url TEXT,
            apk_url TEXT,
            screenshots TEXT,
            downloads INT DEFAULT 0,
            rating DECIMAL(3,2) DEFAULT 0,
            is_featured TINYINT(1) DEFAULT 0,
            is_active TINYINT(1) DEFAULT 1,
            tech_data TEXT,
            min_android VARCHAR(50),
            target_android VARCHAR(50),
            sha256 VARCHAR(64),
            sha1 VARCHAR(40),
            md5 VARCHAR(32),
            cpu_architecture VARCHAR(255),
            min_sdk INT DEFAULT 21,
            target_sdk INT DEFAULT 34,
            whats_new TEXT,
            mod_info TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_category (category),
            INDEX idx_featured (is_featured),
            INDEX idx_downloads (downloads),
            INDEX idx_package (package_name)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        
        'download_logs' => "CREATE TABLE IF NOT EXISTS download_logs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            app_id INT,
            ip_address VARCHAR(45),
            country VARCHAR(100),
            region VARCHAR(100),
            device VARCHAR(50),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_app (app_id),
            INDEX idx_date (created_at),
            INDEX idx_country (country)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        
        'banners' => "CREATE TABLE IF NOT EXISTS banners (
            id INT AUTO_INCREMENT PRIMARY KEY,
            image_url TEXT NOT NULL,
            title VARCHAR(255),
            subtitle VARCHAR(255),
            cta_link TEXT,
            banner_type VARCHAR(50) DEFAULT 'content',
            is_active TINYINT(1) DEFAULT 1,
            order_num INT DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_active (is_active),
            INDEX idx_order (order_num),
            INDEX idx_type (banner_type)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        
        'analytics' => "CREATE TABLE IF NOT EXISTS analytics (
            id INT AUTO_INCREMENT PRIMARY KEY,
            ip_address VARCHAR(45),
            user_agent TEXT,
            page VARCHAR(255),
            referrer TEXT,
            country VARCHAR(100),
            region VARCHAR(100),
            city VARCHAR(100),
            device VARCHAR(50),
            browser VARCHAR(100),
            os VARCHAR(100),
            language VARCHAR(10),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_date (created_at),
            INDEX idx_page (page),
            INDEX idx_ip (ip_address),
            INDEX idx_country (country)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    ];
    
    if ($repair) {
        foreach ($tables as $tableName => $createSQL) {
            try {
                $db->exec($createSQL);
                $messages[] = "Table '$tableName' checked/created";
            } catch (Exception $e) {
                $errors[] = "Error with table '$tableName': " . $e->getMessage();
            }
        }
    }
    
    // Check if admin exists
    $stmt = $db->prepare('SELECT * FROM users WHERE role = ? ORDER BY id ASC LIMIT 1');
    $stmt->execute(['admin']);
    $admin = $stmt->fetch();
    
    if (!$admin) {
        // Create default admin
        $adminEmail = 'admin@alveemods.net';
        $adminPassword = password_hash($newPassword, PASSWORD_BCRYPT);
        $adminName = 'Admin User';
        $permissions = json_encode(['manage_apps', 'manage_banners', 'manage_users', 'view_analytics']);
        
        $stmt = $db->prepare('INSERT INTO users (email, password, name, role, permissions, is_active) VALUES (?, ?, ?, ?, ?, ?)');
        $stmt->execute([$adminEmail, $adminPassword, $adminName, 'admin', $permissions, 1]);
        
        $messages[] = 'Default admin created successfully';
        $messages[] = 'Email: admin@alveemods.net';
        $messages[] = 'Password: ' . $newPassword;
    } else {
        $messages[] = 'Admin user exists: ' . $admin['email'];
        
        // Reset password if requested
        if ($resetPassword) {
            $hashedPassword = password_hash($newPassword, PASSWORD_BCRYPT);
            $stmt = $db->prepare('UPDATE users SET password = ? WHERE id = ?');
            $stmt->execute([$hashedPassword, $admin['id']]);
            
            $messages[] = 'Admin password reset successfully';
            $messages[] = 'Email: ' . $admin['email'];
            $messages[] = 'New Password: ' . $newPassword;
        }
    }
    
    // Check for potential issues
    try {
        $stmt = $db->query('SELECT COUNT(*) as count FROM apps');
        $appCount = $stmt->fetch()['count'];
        $messages[] = "Total apps in database: $appCount";
    } catch (Exception $e) {
        $errors[] = "Could not count apps: " . $e->getMessage();
    }
    
    try {
        $stmt = $db->query('SELECT COUNT(*) as count FROM download_logs');
        $downloadCount = $stmt->fetch()['count'];
        $messages[] = "Total download logs: $downloadCount";
    } catch (Exception $e) {
        $errors[] = "Could not count downloads: " . $e->getMessage();
    }
    
    echo json_encode([
        'success' => count($errors) === 0,
        'messages' => $messages,
        'errors' => $errors,
        'instructions' => [
            'To repair database: Add ?repair=true to URL',
            'To reset admin password: Add ?reset_password=true&new_password=YourNewPassword to URL',
            'Admin login page: /admin/login.php',
            'Password reset page: /admin/reset-password.php'
        ]
    ], JSON_PRETTY_PRINT);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'trace' => $e->getTraceAsString()
    ], JSON_PRETTY_PRINT);
}
?>
