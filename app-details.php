<?php require_once __DIR__ . '/config.php'; 

$app = null;
if (isset($_GET['id'])) {
    try {
        $db = getDB();
        $stmt = $db->prepare('SELECT * FROM apps WHERE id = ?');
        $stmt->execute([$_GET['id']]);
        $app = $stmt->fetch();
    } catch (Exception $e) {
        // Handle error
    }
}

if (!$app) {
    header('Location: index.php');
    exit;
}

// Parse screenshots
$screenshots = $app['screenshots'] ? json_decode($app['screenshots'], true) : [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo h($app['name']); ?> - Download APK</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/@phosphor-icons/web"></script>
</head>
<body class="bg-gray-50">

    <!-- Navigation -->
    <nav class="bg-white shadow-sm">
        <div class="max-w-6xl mx-auto px-4 py-3 flex justify-between items-center">
            <a href="index.php" class="text-green-600 hover:text-green-700 font-semibold">
                <i class="ph ph-arrow-left"></i> Back
            </a>
        </div>
    </nav>

    <main class="max-w-6xl mx-auto px-4 py-6">
        
        <!-- App Header -->
        <div class="bg-white rounded-lg shadow p-4 md:p-6 mb-6">
            <div class="flex gap-4 md:gap-6 items-start">
                <img src="<?php echo h($app['icon_url']); ?>" 
                     alt="<?php echo h($app['name']); ?>" 
                     class="w-20 h-20 md:w-24 md:h-24 rounded-lg flex-shrink-0"
                     onerror="this.src='data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%22100%22 height=%22100%22%3E%3Crect fill=%22%2310B981%22 width=%22100%22 height=%22100%22/%3E%3C/svg%3E'">
                
                <div class="flex-1">
                    <h1 class="text-2xl md:text-3xl font-bold mb-2"><?php echo h($app['name']); ?></h1>
                    <p class="text-sm md:text-base text-gray-600 mb-2">by <?php echo h($app['developer']); ?></p>
                    <span class="inline-block bg-blue-100 text-blue-800 px-3 py-1 rounded text-xs md:text-sm">
                        <?php echo h($app['category']); ?>
                    </span>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            
            <!-- Main Content -->
            <div class="lg:col-span-2 space-y-6">
                
                <!-- Description -->
                <div class="bg-white rounded-lg shadow p-4 md:p-6">
                    <h2 class="text-lg md:text-xl font-bold mb-4 flex items-center gap-2">
                        <i class="ph ph-book-open text-green-600"></i>
                        About this app
                    </h2>
                    <p class="text-sm md:text-base text-gray-700 whitespace-pre-wrap leading-relaxed"><?php echo h($app['description']); ?></p>
                </div>

                <!-- What's New Section -->
                <?php if (isset($app['whats_new']) && trim($app['whats_new'])): ?>
                <div class="bg-gradient-to-br from-blue-50 to-indigo-50 rounded-lg shadow-lg p-4 md:p-6 border-2 border-blue-200">
                    <h2 class="text-lg md:text-xl font-bold mb-4 flex items-center gap-2">
                        <i class="ph-fill ph-sparkle text-blue-600"></i>
                        What's New
                    </h2>
                    <div class="bg-white rounded-lg p-4 border border-blue-100">
                        <p class="text-sm md:text-base text-gray-700 whitespace-pre-wrap leading-relaxed"><?php echo h($app['whats_new']); ?></p>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Mod Features Section -->
                <?php if (isset($app['mod_info']) && trim($app['mod_info'])): ?>
                <div class="bg-gradient-to-br from-purple-50 to-pink-50 rounded-lg shadow-lg p-4 md:p-6 border-2 border-purple-200">
                    <h2 class="text-lg md:text-xl font-bold mb-4 flex items-center gap-2">
                        <i class="ph-fill ph-lightning text-purple-600"></i>
                        Modified Features
                    </h2>
                    <div class="bg-white rounded-lg p-4 border border-purple-100">
                        <div class="flex items-start gap-2 mb-3">
                            <i class="ph-fill ph-warning-circle text-orange-500 text-lg flex-shrink-0 mt-0.5"></i>
                            <p class="text-xs text-orange-700 leading-relaxed">
                                <strong>Note:</strong> This is a modified version of the original app. Use at your own risk and respect the original developer's work.
                            </p>
                        </div>
                        <div class="text-sm md:text-base text-gray-700 whitespace-pre-wrap leading-relaxed space-y-2">
                            <?php 
                            $features = explode("\n", $app['mod_info']);
                            foreach ($features as $feature) {
                                if (trim($feature)) {
                                    echo '<div class="flex items-start gap-2">';
                                    echo '<i class="ph-fill ph-check-circle text-green-600 flex-shrink-0 mt-1"></i>';
                                    echo '<span>' . h(trim($feature)) . '</span>';
                                    echo '</div>';
                                }
                            }
                            ?>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Screenshots -->
                <?php if ($screenshots): ?>
                <div class="bg-white rounded-lg shadow p-4 md:p-6">
                    <h2 class="text-lg md:text-xl font-bold mb-4 flex items-center gap-2">
                        <i class="ph ph-images text-purple-600"></i>
                        Screenshots
                    </h2>
                    <div class="grid grid-cols-2 md:grid-cols-3 gap-3 md:gap-4">
                        <?php foreach ($screenshots as $screenshot): ?>
                        <img src="<?php echo h($screenshot); ?>" 
                             alt="Screenshot" 
                             class="rounded-lg border border-gray-200 w-full h-auto">
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Technical Information -->
                <div class="bg-white rounded-lg shadow p-4 md:p-6">
                    <h2 class="text-lg md:text-xl font-bold mb-4 flex items-center gap-2">
                        <i class="ph ph-info text-blue-600"></i>
                        Technical Information
                    </h2>
                    <div class="space-y-3">
                        <div class="flex flex-col sm:flex-row sm:justify-between py-2 border-b gap-1">
                            <span class="text-gray-600 text-sm">Version</span>
                            <span class="font-semibold text-sm"><?php echo h($app['version']); ?></span>
                        </div>
                        <div class="flex flex-col sm:flex-row sm:justify-between py-2 border-b gap-1">
                            <span class="text-gray-600 text-sm">Package Name</span>
                            <span class="font-mono text-xs break-all text-right"><?php echo h($app['package_name']); ?></span>
                        </div>
                        <div class="flex flex-col sm:flex-row sm:justify-between py-2 border-b gap-1">
                            <span class="text-gray-600 text-sm">File Size</span>
                            <span class="font-semibold text-sm"><?php echo h($app['size']); ?></span>
                        </div>
                        <?php if (isset($app['min_android']) && $app['min_android']): ?>
                        <div class="flex flex-col sm:flex-row sm:justify-between py-2 border-b gap-1">
                            <span class="text-gray-600 text-sm">Minimum Android Version</span>
                            <span class="font-semibold text-sm"><?php echo h($app['min_android']); ?></span>
                        </div>
                        <?php endif; ?>
                        <?php if (isset($app['target_android']) && $app['target_android']): ?>
                        <div class="flex flex-col sm:flex-row sm:justify-between py-2 border-b gap-1">
                            <span class="text-gray-600 text-sm">Target Android Version</span>
                            <span class="font-semibold text-sm"><?php echo h($app['target_android']); ?></span>
                        </div>
                        <?php endif; ?>
                        <?php if (isset($app['min_sdk']) && $app['min_sdk']): ?>
                        <div class="flex flex-col sm:flex-row sm:justify-between py-2 border-b gap-1">
                            <span class="text-gray-600 text-sm">Minimum SDK</span>
                            <span class="font-semibold text-sm">API <?php echo h($app['min_sdk']); ?></span>
                        </div>
                        <?php endif; ?>
                        <?php if (isset($app['target_sdk']) && $app['target_sdk']): ?>
                        <div class="flex flex-col sm:flex-row sm:justify-between py-2 border-b gap-1">
                            <span class="text-gray-600 text-sm">Target SDK</span>
                            <span class="font-semibold text-sm">API <?php echo h($app['target_sdk']); ?></span>
                        </div>
                        <?php endif; ?>
                        <?php if (isset($app['cpu_architecture']) && $app['cpu_architecture']): ?>
                        <div class="flex flex-col sm:flex-row sm:justify-between py-2 border-b gap-1">
                            <span class="text-gray-600 text-sm">CPU Architecture</span>
                            <span class="font-semibold text-sm"><?php echo h($app['cpu_architecture']); ?></span>
                        </div>
                        <?php endif; ?>
                        
                        <!-- SHA Signatures in Technical Info -->
                        <?php if (isset($app['sha256']) && $app['sha256']): ?>
                        <div class="flex flex-col sm:flex-row sm:justify-between py-2 border-b gap-1">
                            <span class="text-gray-600 text-sm">SHA-256</span>
                            <code class="font-mono text-xs text-gray-800 break-all"><?php echo h($app['sha256']); ?></code>
                        </div>
                        <?php endif; ?>
                        <?php if (isset($app['sha1']) && $app['sha1']): ?>
                        <div class="flex flex-col sm:flex-row sm:justify-between py-2 border-b gap-1">
                            <span class="text-gray-600 text-sm">SHA-1</span>
                            <code class="font-mono text-xs text-gray-800 break-all"><?php echo h($app['sha1']); ?></code>
                        </div>
                        <?php endif; ?>
                        <?php if (isset($app['md5']) && $app['md5']): ?>
                        <div class="flex flex-col sm:flex-row sm:justify-between py-2 gap-1">
                            <span class="text-gray-600 text-sm">MD5</span>
                            <code class="font-mono text-xs text-gray-800 break-all"><?php echo h($app['md5']); ?></code>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

            </div>

            <!-- Sidebar -->
            <div class="space-y-6">
                
                <!-- Download Button -->
                <div class="bg-white rounded-lg shadow p-4 md:p-6">
                    <a href="api/download.php?file=<?php echo urlencode(str_replace('../', '', $app['apk_url'])); ?>" 
                       onclick="trackDownload(<?php echo $app['id']; ?>)"
                       class="block w-full bg-green-600 hover:bg-green-700 text-white text-center font-bold py-3 md:py-4 rounded-lg transition transform hover:scale-105">
                        <i class="ph-bold ph-download-simple text-lg md:text-xl"></i> Download APK
                    </a>
                    <p class="text-xs text-gray-500 text-center mt-3">
                        Version <?php echo h($app['version']); ?> • <?php echo h($app['size']); ?>
                    </p>
                </div>

                <!-- App Info -->
                <div class="bg-white rounded-lg shadow p-4 md:p-6">
                    <h3 class="font-bold mb-4 text-base md:text-lg">App Information</h3>
                    <div class="space-y-3 text-sm">
                        <div>
                            <div class="text-gray-600 mb-1 text-xs">Category</div>
                            <div class="font-semibold"><?php echo h($app['category']); ?></div>
                        </div>
                        <div>
                            <div class="text-gray-600 mb-1 text-xs">Developer</div>
                            <div class="font-semibold"><?php echo h($app['developer']); ?></div>
                        </div>
                    </div>
                </div>

            </div>

        </div>

    </main>

    <?php include 'includes/footer.php'; ?>

    <script>
    function trackDownload(appId) {
        fetch('api/track-download.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({app_id: appId})
        });
    }
    
    // Footer search functionality
    const footerSearch = document.getElementById('footerSearch');
    if (footerSearch) {
        footerSearch.addEventListener('input', (e) => {
            if (e.target.value.trim()) {
                window.location.href = 'index.php?search=' + encodeURIComponent(e.target.value);
            }
        });
        footerSearch.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' && e.target.value.trim()) {
                e.preventDefault();
                window.location.href = 'index.php?search=' + encodeURIComponent(e.target.value);
            }
        });
    }
    </script>

</body>
</html>
