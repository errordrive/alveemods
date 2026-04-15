<?php
/**
 * MySQL Database Initialization Script
 * Creates all necessary tables and inserts default admin user
 */

require_once __DIR__ . '/../config.php';

header('Content-Type: application/json');

try {
    $pdo = getDB();
    
    // Create tables
    $queries = [
        // Users table
        "CREATE TABLE IF NOT EXISTS users (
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

        // Apps table
        "CREATE TABLE IF NOT EXISTS apps (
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

        // Banners table
        "CREATE TABLE IF NOT EXISTS banners (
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

        // Sections table
        "CREATE TABLE IF NOT EXISTS sections (
            id INT AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(255) NOT NULL,
            description TEXT,
            category VARCHAR(100),
            order_num INT DEFAULT 0,
            is_active TINYINT(1) DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_category (category),
            INDEX idx_order (order_num)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        // Ads table
        "CREATE TABLE IF NOT EXISTS ads (
            id INT AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(255),
            ad_type VARCHAR(50),
            image_url TEXT,
            click_url TEXT,
            cpm DECIMAL(10,2) DEFAULT 0,
            location VARCHAR(100),
            description TEXT,
            impressions INT DEFAULT 0,
            clicks INT DEFAULT 0,
            is_active TINYINT(1) DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_type (ad_type),
            INDEX idx_location (location)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        // Analytics table
        "CREATE TABLE IF NOT EXISTS analytics (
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
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        // Download logs table
        "CREATE TABLE IF NOT EXISTS download_logs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            app_id INT,
            ip_address VARCHAR(45),
            country VARCHAR(100),
            region VARCHAR(100),
            device VARCHAR(50),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (app_id) REFERENCES apps(id) ON DELETE CASCADE,
            INDEX idx_app (app_id),
            INDEX idx_date (created_at),
            INDEX idx_country (country)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    ];

    foreach ($queries as $query) {
        $pdo->exec($query);
    }

    // Check if admin exists
    $stmt = $pdo->prepare('SELECT COUNT(*) as count FROM users WHERE role = ?');
    $stmt->execute(['admin']);
    $adminExists = $stmt->fetch()['count'] > 0;

    $messages = ['Tables created successfully'];
    
    if (!$adminExists) {
        // Insert default admin user
        $adminEmail = 'admin@alveemods.net';
        $adminPassword = password_hash('Admin@2026', PASSWORD_BCRYPT);
        $adminName = 'Admin User';
        
        $stmt = $pdo->prepare('INSERT INTO users (email, password, name, role, permissions, is_active) VALUES (?, ?, ?, ?, ?, ?)');
        $permissions = json_encode(['manage_apps', 'manage_banners', 'manage_users', 'view_analytics']);
        $stmt->execute([$adminEmail, $adminPassword, $adminName, 'admin', $permissions, 1]);
        
        $messages[] = 'Default admin user created';
        $messages[] = 'Email: admin@alveemods.net';
        $messages[] = 'Password: Admin@2026';
    } else {
        $messages[] = 'Admin user already exists';
    }

    // Check if we need sample data
    $stmt = $pdo->query('SELECT COUNT(*) as count FROM apps');
    $appCount = $stmt->fetch()['count'];
    
    if ($appCount == 0) {
        // Insert sample apps
        $apps = [
            [
                'name' => 'WhatsApp Messenger',
                'package_name' => 'com.whatsapp',
                'developer' => 'WhatsApp Inc.',
                'category' => 'Communication',
                'description' => 'WhatsApp Messenger is a freeware and peer-to-peer, cross-platform encrypted instant messaging application.',
                'size' => '98 MB',
                'version' => '2.23.25.84',
                'icon_url' => 'https://ui-avatars.com/api/?name=WhatsApp&background=25D366&color=fff&size=256',
                'apk_url' => '#',
                'downloads' => 1000000,
                'rating' => 4.5
            ],
            [
                'name' => 'Telegram',
                'package_name' => 'org.telegram.messenger',
                'developer' => 'Telegram FZ-LLC',
                'category' => 'Communication',
                'description' => 'Telegram is a cloud-based instant messaging app focused on speed and security.',
                'size' => '89 MB',
                'version' => '10.2.5',
                'icon_url' => 'https://ui-avatars.com/api/?name=Telegram&background=0088cc&color=fff&size=256',
                'apk_url' => '#',
                'downloads' => 850000,
                'rating' => 4.6
            ],
            [
                'name' => 'Instagram',
                'package_name' => 'com.instagram.android',
                'developer' => 'Instagram',
                'category' => 'Social',
                'description' => 'Instagram is a photo and video sharing social networking service.',
                'size' => '112 MB',
                'version' => '322.0.0.43.100',
                'icon_url' => 'https://ui-avatars.com/api/?name=Instagram&background=E1306C&color=fff&size=256',
                'apk_url' => '#',
                'downloads' => 920000,
                'rating' => 4.4
            ],
            [
                'name' => 'Candy Crush Saga',
                'package_name' => 'com.king.candycrushsaga',
                'developer' => 'King',
                'category' => 'Puzzle',
                'description' => 'Join Tiffi and Tasty on their sweet adventure in the most delicious match-3 game ever!',
                'size' => '156 MB',
                'version' => '1.256.1.0',
                'icon_url' => 'https://ui-avatars.com/api/?name=Candy&background=FF6B9D&color=fff&size=256',
                'apk_url' => '#',
                'downloads' => 750000,
                'rating' => 4.3,
                'is_featured' => 1
            ],
            [
                'name' => 'Clash of Clans',
                'package_name' => 'com.supercell.clashofclans',
                'developer' => 'Supercell',
                'category' => 'Strategy',
                'description' => 'Build your village and lead your clan to victory in this strategy MMO game.',
                'size' => '189 MB',
                'version' => '15.352.20',
                'icon_url' => 'https://ui-avatars.com/api/?name=Clash&background=4A90E2&color=fff&size=256',
                'apk_url' => '#',
                'downloads' => 680000,
                'rating' => 4.5,
                'is_featured' => 1
            ]
        ];

        $stmt = $pdo->prepare('INSERT INTO apps (name, package_name, developer, category, description, size, version, icon_url, apk_url, downloads, rating, is_featured) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        
        foreach ($apps as $app) {
            $stmt->execute([
                $app['name'],
                $app['package_name'],
                $app['developer'],
                $app['category'],
                $app['description'],
                $app['size'],
                $app['version'],
                $app['icon_url'],
                $app['apk_url'],
                $app['downloads'],
                $app['rating'],
                $app['is_featured'] ?? 0
            ]);
        }
        
        $messages[] = 'Sample apps inserted';

        // Sample banners
        $bannerStmt = $pdo->prepare('INSERT INTO banners (image_url, title, subtitle, cta_link, is_active, order_num) VALUES (?, ?, ?, ?, ?, ?)');
        $bannerStmt->execute(['https://images.unsplash.com/photo-1509099836639-18ba02e2e6ba?auto=format&fit=crop&w=1600&q=80', 'Discover New Apps', 'Fresh releases every day', '#', 1, 0]);
        $bannerStmt->execute(['https://images.unsplash.com/photo-1512499617640-c2f999098c01?auto=format&fit=crop&w=1600&q=80', 'Top Games', 'Trending games this week', '#', 1, 1]);
        
        $messages[] = 'Sample banners inserted';

        // Sample sections
        $sectionStmt = $pdo->prepare('INSERT INTO sections (title, description, category, order_num, is_active) VALUES (?, ?, ?, ?, ?)');
        $sectionStmt->execute(['Top Communication Apps', 'Stay connected with the best messaging apps.', 'Communication', 0, 1]);
        $sectionStmt->execute(['Must-Have Photography', 'Capture your moments with these tools.', 'Photography', 1, 1]);
        
        $messages[] = 'Sample sections inserted';
    }

    echo json_encode([
        'success' => true,
        'message' => 'Database initialized successfully!',
        'details' => $messages
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'trace' => $e->getTraceAsString()
    ]);
}
?>
