<?php 
require_once __DIR__ . '/../config.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Check rate limiting
        Security::checkRateLimit('login', MAX_LOGIN_ATTEMPTS, LOGIN_LOCKOUT_TIME);
        
        // Verify CSRF token
        $token = $_POST['csrf_token'] ?? '';
        if (!Security::verifyCSRFToken($token)) {
            Security::logSecurityEvent('csrf_token_invalid', ['ip' => Security::getClientIP()]);
            throw new Exception('Invalid security token. Please refresh the page.');
        }
        
        $email = Security::sanitizeInput($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($email) || empty($password)) {
            throw new Exception('Email and password are required');
        }
        
        // Validate email format
        if (!Security::validateEmail($email)) {
            throw new Exception('Invalid email format');
        }

        $db = getDB();
        $stmt = $db->prepare('SELECT * FROM users WHERE email = ? AND is_active = 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            // Check if admin
            if ($user['role'] !== 'admin' && $user['role'] !== 'moderator') {
                Security::logSecurityEvent('unauthorized_access_attempt', [
                    'email' => $email,
                    'role' => $user['role']
                ]);
                throw new Exception('Access denied. Admin or Moderator role required.');
            }
            
            // Login successful - reset rate limit
            Security::resetRateLimit('login');
            
            // Regenerate session ID to prevent session fixation
            session_regenerate_id(true);
            
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['name'] = $user['name'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['permissions'] = $user['permissions'];
            $_SESSION['last_activity'] = time();
            $_SESSION['login_time'] = time();
            $_SESSION['user_agent'] = $_SERVER['HTTP_USER_AGENT'] ?? '';
            $_SESSION['ip_address'] = Security::getClientIP();
            
            Security::logSecurityEvent('login_success', ['email' => $email]);
            
            redirect('dashboard.php');
        } else {
            Security::logSecurityEvent('login_failed', ['email' => $email]);
            throw new Exception('Invalid email or password');
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
    
    <!-- SEO Meta Tags -->
    <title>Admin Login - AlveeMods | Best APK Mods Download</title>
    <meta name="description" content="AlveeMods - Download CapCut Mod APK, WhatsApp Mod, Instagram Mod, and premium modded apps. Admin panel for managing APK downloads.">
    <meta name="keywords" content="alveemods, capcut mod, capcut pro, alveemods capcut, modded apps, apk download, premium apps, whatsapp mod, instagram mod, telegram mod">
    <meta name="author" content="AlveeMods">
    <meta name="robots" content="noindex, nofollow">
    
    <!-- Favicon -->
    <link rel="icon" type="image/jpeg" href="../site_logo.jpg">
    <link rel="shortcut icon" type="image/jpeg" href="../site_logo.jpg">
    <link rel="apple-touch-icon" href="../site_logo.jpg">
    
    <!-- Open Graph / Facebook -->
    <meta property="og:type" content="website">
    <meta property="og:url" content="https://alveemods.net/">
    <meta property="og:title" content="AlveeMods - Best Modded APK Downloads">
    <meta property="og:description" content="Download premium modded apps like CapCut Pro, WhatsApp Plus, Instagram Mod and more. Free APK downloads.">
    <meta property="og:image" content="https://alveemods.net/site_logo.jpg">
    
    <!-- Twitter -->
    <meta property="twitter:card" content="summary_large_image">
    <meta property="twitter:url" content="https://alveemods.net/">
    <meta property="twitter:title" content="AlveeMods - Best Modded APK Downloads">
    <meta property="twitter:description" content="Download premium modded apps like CapCut Pro, WhatsApp Plus, Instagram Mod and more.">
    <meta property="twitter:image" content="https://alveemods.net/site_logo.jpg">
    
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/@phosphor-icons/web"></script>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            background: linear-gradient(135deg, #1f2937 0%, #111827 50%, #1f2937 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .container { 
            width: 100%; 
            max-width: 28rem; 
        }
        .card {
            background: white;
            border-radius: 1rem;
            padding: 2rem;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
        }
        .logo-section {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            margin-bottom: 16px;
        }
        .logo {
            width: 48px;
            height: 48px;
            border-radius: 8px;
            object-fit: cover;
            background: #000;
            padding: 4px;
        }
        .brand {
            font-size: 24px;
            font-weight: bold;
            color: #111827;
        }
        .brand span {
            color: #16a34a;
        }
        h1 {
            font-size: 24px;
            font-weight: bold;
            text-align: center;
            margin-bottom: 8px;
            color: #111827;
        }
        .subtitle {
            font-size: 14px;
            color: #6b7280;
            text-align: center;
            margin-bottom: 32px;
            word-spacing: 0.15em;
            letter-spacing: 0.02em;
        }
        .error-box {
            background: #fef2f2;
            border: 1px solid #fecaca;
            border-radius: 8px;
            padding: 16px;
            margin-bottom: 24px;
            color: #b91c1c;
            font-size: 14px;
        }
        .form-group {
            margin-bottom: 16px;
        }
        label {
            display: block;
            font-size: 14px;
            font-weight: bold;
            color: #374151;
            margin-bottom: 8px;
        }
        input[type="email"],
        input[type="password"] {
            width: 100%;
            padding: 12px 16px;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            font-size: 16px;
            transition: all 0.2s;
        }
        input:focus {
            outline: none;
            border-color: #16a34a;
            box-shadow: 0 0 0 3px rgba(22, 163, 74, 0.1);
        }
        .btn {
            width: 100%;
            background: #16a34a;
            color: white;
            font-weight: bold;
            padding: 12px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            cursor: pointer;
            margin-top: 24px;
            transition: all 0.2s;
        }
        .btn:hover {
            background: #15803d;
            transform: scale(1.02);
        }
        .info-box {
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            border-radius: 8px;
            padding: 16px;
            margin-top: 24px;
            font-size: 12px;
            color: #1e40af;
            line-height: 1.6;
        }
        .back-link {
            text-align: center;
            margin-top: 24px;
        }
        .back-link a {
            color: #16a34a;
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
        }
        .footer {
            text-align: center;
            margin-top: 24px;
            font-size: 12px;
            color: #9ca3af;
        }
        @media (max-width: 640px) {
            .card { padding: 1.5rem; }
            h1 { font-size: 20px; }
            .subtitle { font-size: 13px; }
        }
    </style>
</head>
<body>

    <div class="container">
        <div class="card">
            
            <!-- Header -->
            <div>
                <div class="logo-section">
                    <img src="../site_logo.jpg" alt="Logo" onerror="this.style.display='none'" class="logo">
                    <div class="brand">Alvee<span>Mods</span></div>
                </div>
                <h1>Admin Panel</h1>
                <p class="subtitle">Secure Access For Administrators</p>
            </div>

            <!-- Error Message -->
            <?php if ($error): ?>
                <div class="error-box">
                    ⚠️ <?php echo h($error); ?>
                </div>
            <?php endif; ?>

            <!-- Login Form -->
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo Security::generateCSRFToken(); ?>">
                
                <div class="form-group">
                    <label>Email Address</label>
                    <input 
                        type="email" 
                        name="email" 
                        required 
                        placeholder="admin@alveemods.net"
                        autocomplete="email"
                    >
                </div>

                <div class="form-group">
                    <label>Password</label>
                    <input 
                        type="password" 
                        name="password" 
                        required 
                        placeholder="Enter your password"
                        autocomplete="current-password"
                    >
                </div>

                <button type="submit" class="btn">
                    🔐 Login to Admin Panel
                </button>
            </form>

            <!-- Security Info -->
            <div class="info-box">
                <strong>🔒 Security Features:</strong><br>
                • CSRF Protection<br>
                • Rate Limiting (5 attempts per 15 min)<br>
                • Session Security<br>
                • IP Tracking &amp; Logging
            </div>

            <!-- Back to Home -->
            <div class="back-link">
                <a href="../index.php">← Back to Home</a>
            </div>
        </div>
        
        <!-- Footer -->
        <div class="footer">
            © <?php echo date('Y'); ?> AlveeMods. All rights reserved.
        </div>
    </div>

</body>
</html>
