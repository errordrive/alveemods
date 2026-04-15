<?php
/**
 * Quick Admin User Creator
 * Run this file once to create a new admin account
 */

require_once __DIR__ . '/config.php';

// New Admin Credentials
$newAdminEmail = 'alvee@admin.com';
$newAdminPassword = 'alvee123456';
$newAdminName = 'Alvee Admin';

echo "<!DOCTYPE html>
<html>
<head>
    <title>Create Admin User</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 600px;
            margin: 50px auto;
            padding: 20px;
            background: #f5f5f5;
        }
        .card {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .success {
            background: #d4edda;
            color: #155724;
            padding: 15px;
            border-radius: 5px;
            border: 1px solid #c3e6cb;
            margin: 20px 0;
        }
        .error {
            background: #f8d7da;
            color: #721c24;
            padding: 15px;
            border-radius: 5px;
            border: 1px solid #f5c6cb;
            margin: 20px 0;
        }
        .credentials {
            background: #e7f3ff;
            padding: 20px;
            border-radius: 5px;
            margin: 20px 0;
            border-left: 4px solid #2196F3;
        }
        .credentials strong {
            display: block;
            margin: 10px 0;
            font-size: 16px;
        }
        .btn {
            display: inline-block;
            padding: 12px 24px;
            background: #4CAF50;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            margin-top: 20px;
        }
        .btn:hover {
            background: #45a049;
        }
        h1 {
            color: #333;
            margin-bottom: 10px;
        }
        .warning {
            background: #fff3cd;
            color: #856404;
            padding: 15px;
            border-radius: 5px;
            border: 1px solid #ffeaa7;
            margin: 20px 0;
        }
    </style>
</head>
<body>
    <div class='card'>";

try {
    $db = getDB();
    
    // Check if user already exists
    $stmt = $db->prepare('SELECT id FROM users WHERE email = ?');
    $stmt->execute([$newAdminEmail]);
    $existingUser = $stmt->fetch();
    
    if ($existingUser) {
        // Update existing user's password
        $hashedPassword = password_hash($newAdminPassword, PASSWORD_BCRYPT);
        $stmt = $db->prepare('UPDATE users SET password = ?, role = "admin", is_active = 1 WHERE email = ?');
        $stmt->execute([$hashedPassword, $newAdminEmail]);
        
        echo "<h1>✅ Admin User Updated!</h1>";
        echo "<div class='success'>Existing user password updated successfully!</div>";
    } else {
        // Create new admin user
        $hashedPassword = password_hash($newAdminPassword, PASSWORD_BCRYPT);
        $permissions = json_encode(['manage_apps', 'manage_banners', 'manage_users', 'view_analytics']);
        
        $stmt = $db->prepare('INSERT INTO users (email, password, name, role, permissions, is_active) VALUES (?, ?, ?, ?, ?, ?)');
        $stmt->execute([$newAdminEmail, $hashedPassword, $newAdminName, 'admin', $permissions, 1]);
        
        echo "<h1>✅ Admin User Created!</h1>";
        echo "<div class='success'>New admin user created successfully!</div>";
    }
    
    echo "<div class='credentials'>
        <h2>🔐 Your Login Credentials:</h2>
        <strong>📧 Email: <span style='color: #2196F3;'>$newAdminEmail</span></strong>
        <strong>🔑 Password: <span style='color: #2196F3;'>$newAdminPassword</span></strong>
    </div>";
    
    echo "<div class='warning'>
        <strong>⚠️ Important Security Steps:</strong><br>
        1. Save these credentials in a safe place<br>
        2. Delete this file (create-admin.php) after noting the credentials<br>
        3. Login to admin panel and change your password
    </div>";
    
    echo "<a href='admin/login.php' class='btn'>🚀 Go to Login Page</a>";
    
    // Show all admin users
    $stmt = $db->query("SELECT id, email, name, role, created_at FROM users WHERE role IN ('admin', 'moderator') ORDER BY id");
    $admins = $stmt->fetchAll();
    
    if ($admins) {
        echo "<div style='margin-top: 30px;'>
            <h3>All Admin/Moderator Users:</h3>
            <table style='width: 100%; border-collapse: collapse;'>
                <tr style='background: #f0f0f0;'>
                    <th style='padding: 10px; text-align: left; border: 1px solid #ddd;'>Email</th>
                    <th style='padding: 10px; text-align: left; border: 1px solid #ddd;'>Name</th>
                    <th style='padding: 10px; text-align: left; border: 1px solid #ddd;'>Role</th>
                </tr>";
        
        foreach ($admins as $admin) {
            echo "<tr>
                <td style='padding: 10px; border: 1px solid #ddd;'>{$admin['email']}</td>
                <td style='padding: 10px; border: 1px solid #ddd;'>{$admin['name']}</td>
                <td style='padding: 10px; border: 1px solid #ddd;'><span style='background: #4CAF50; color: white; padding: 3px 8px; border-radius: 3px;'>{$admin['role']}</span></td>
            </tr>";
        }
        
        echo "</table></div>";
    }
    
} catch (Exception $e) {
    echo "<h1>❌ Error</h1>";
    echo "<div class='error'>Error: " . htmlspecialchars($e->getMessage()) . "</div>";
    echo "<p>Please check your database connection in config.php</p>";
}

echo "    </div>
</body>
</html>";
?>
