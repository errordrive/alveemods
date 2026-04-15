<?php
/**
 * Password Reset Utility for Admin Panel
 * Use this script to reset your admin password if you forgot it
 */

require_once __DIR__ . '/../config.php';

$message = '';
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $email = $_POST['email'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        
        if (empty($email) || empty($newPassword) || empty($confirmPassword)) {
            throw new Exception('All fields are required');
        }
        
        if ($newPassword !== $confirmPassword) {
            throw new Exception('Passwords do not match');
        }
        
        if (strlen($newPassword) < 6) {
            throw new Exception('Password must be at least 6 characters long');
        }
        
        $db = getDB();
        
        // Check if user exists
        $stmt = $db->prepare('SELECT id, role FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if (!$user) {
            throw new Exception('User with this email does not exist');
        }
        
        // Update password
        $hashedPassword = password_hash($newPassword, PASSWORD_BCRYPT);
        $stmt = $db->prepare('UPDATE users SET password = ?, updated_at = NOW() WHERE email = ?');
        $stmt->execute([$hashedPassword, $email]);
        
        $success = true;
        $message = 'Password reset successfully! You can now login with your new password.';
        
    } catch (Exception $e) {
        $message = 'Error: ' . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - AlveeMods Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="icon" type="image/jpeg" href="../site_logo.jpg">
</head>
<body class="bg-gradient-to-br from-blue-50 to-indigo-100 min-h-screen flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl p-8 md:p-12 max-w-md w-full">
        <div class="text-center mb-8">
            <img src="../site_logo.jpg" alt="AlveeMods" class="w-20 h-20 mx-auto rounded-xl mb-4 object-cover">
            <h1 class="text-3xl font-bold text-gray-800 mb-2">Reset Password</h1>
            <p class="text-gray-600">Enter your email and new password</p>
        </div>

        <?php if ($message): ?>
            <div class="mb-6 p-4 rounded-lg <?php echo $success ? 'bg-green-100 text-green-800 border border-green-200' : 'bg-red-100 text-red-800 border border-red-200'; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <a href="login.php" class="block w-full py-3 px-4 bg-blue-600 hover:bg-blue-700 text-white font-semibold rounded-lg transition text-center">
                Go to Login
            </a>
        <?php else: ?>
            <form method="POST" action="" class="space-y-6">
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Email Address</label>
                    <input type="email" name="email" required 
                           class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                           placeholder="admin@alveemods.net">
                </div>

                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">New Password</label>
                    <input type="password" name="new_password" required minlength="6"
                           class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                           placeholder="Enter new password">
                </div>

                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Confirm Password</label>
                    <input type="password" name="confirm_password" required minlength="6"
                           class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                           placeholder="Confirm new password">
                </div>

                <button type="submit" 
                        class="w-full py-3 px-4 bg-blue-600 hover:bg-blue-700 text-white font-semibold rounded-lg transition">
                    Reset Password
                </button>
            </form>

            <div class="mt-6 text-center">
                <a href="login.php" class="text-blue-600 hover:text-blue-700 font-semibold">Back to Login</a>
            </div>
        <?php endif; ?>

        <div class="mt-8 p-4 bg-blue-50 rounded-lg">
            <p class="text-sm text-gray-700 font-semibold mb-2">Default Admin Credentials:</p>
            <p class="text-xs text-gray-600">Email: <code class="bg-white px-2 py-1 rounded">admin@alveemods.net</code></p>
            <p class="text-xs text-gray-600">Password: <code class="bg-white px-2 py-1 rounded">Admin@2026</code></p>
        </div>
    </div>
</body>
</html>
