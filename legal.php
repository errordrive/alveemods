<?php require_once __DIR__ . '/config.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Legal - AlveeMods</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/@phosphor-icons/web"></script>
</head>
<body class="bg-gray-50 text-gray-800 font-sans flex flex-col min-h-screen">

    <nav class="bg-white/90 backdrop-blur-md sticky top-0 z-40 border-b border-gray-200 shadow-sm">
        <div class="max-w-6xl mx-auto px-4 py-3 flex justify-between items-center">
            <a href="index.php" class="flex items-center gap-2 cursor-pointer text-gray-600 hover:text-green-600 transition group">
                <div class="p-1.5 bg-gray-100 rounded-lg group-hover:bg-green-100 transition">
                    <i class="ph-bold ph-arrow-left text-lg"></i>
                </div>
                <span class="text-sm font-bold">Back to Home</span>
            </a>
            <span class="text-xs font-bold text-gray-400 uppercase">Legal & Info</span>
        </div>
    </nav>

    <main class="max-w-4xl mx-auto px-4 py-12 flex-1 w-full">
        <?php
        $page = isset($_GET['page']) ? htmlspecialchars($_GET['page']) : 'about';
        $pages = [
            'about' => ['title' => 'About Us', 'icon' => 'ph-info'],
            'contact' => ['title' => 'Contact Us', 'icon' => 'ph-envelope'],
            'privacy' => ['title' => 'Privacy Policy', 'icon' => 'ph-shield-check'],
            'terms' => ['title' => 'Terms & Conditions', 'icon' => 'ph-scroll'],
            'dmca' => ['title' => 'DMCA Policy', 'icon' => 'ph-copyright'],
            'disclaimer' => ['title' => 'Disclaimer', 'icon' => 'ph-warning-circle'],
            'cookie' => ['title' => 'Cookie Policy', 'icon' => 'ph-cookie']
        ];

        $pageInfo = isset($pages[$page]) ? $pages[$page] : $pages['about'];
        ?>

        <div class="grid grid-cols-1 lg:grid-cols-4 gap-6">
            <!-- Sidebar Navigation -->
            <div class="lg:col-span-1">
                <div class="bg-white rounded-2xl p-4 border border-gray-100 shadow-sm sticky top-20 space-y-2">
                    <?php foreach ($pages as $key => $info): ?>
                        <a href="?page=<?php echo $key; ?>" class="block px-4 py-3 rounded-lg transition <?php echo $key === $page ? 'bg-green-100 text-green-700 font-bold' : 'text-gray-600 hover:bg-gray-50'; ?>">
                            <i class="ph-bold <?php echo $info['icon']; ?> mr-2"></i> <?php echo $info['title']; ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Content -->
            <div class="lg:col-span-3">
                <div class="bg-white rounded-2xl p-8 border border-gray-100 shadow-sm">
                    <h1 class="text-3xl font-bold text-gray-900 mb-6 flex items-center gap-3">
                        <i class="ph-bold <?php echo $pageInfo['icon']; ?> text-green-600"></i>
                        <?php echo $pageInfo['title']; ?>
                    </h1>

                    <?php if ($page === 'about'): ?>
                        <div class="prose prose-sm max-w-none text-gray-600 space-y-4">
                            <p>Welcome to AlveeMods, your trusted destination for safe Android APK downloads.</p>
                            <h2 class="text-xl font-bold text-gray-900 mt-6">Our Mission</h2>
                            <p>To provide a secure, fast, and reliable platform for downloading verified Android applications and games.</p>
                            <h2 class="text-xl font-bold text-gray-900 mt-6">What We Offer</h2>
                            <ul class="list-disc ml-5 space-y-2">
                                <li>Verified safe APKs scanned for malware</li>
                                <li>Fast download speeds with CDN optimization</li>
                                <li>Access to region-locked apps</li>
                                <li>Detailed app information and technical specs</li>
                            </ul>
                        </div>
                    <?php elseif ($page === 'contact'): ?>
                        <div class="prose prose-sm max-w-none text-gray-600 space-y-4">
                            <p>Have questions or feedback? We'd love to hear from you!</p>
                            <div class="bg-gray-50 p-6 rounded-lg mt-6 space-y-3">
                                <div>
                                    <strong class="text-gray-900">Email:</strong><br>
                                    contact@alveemods.net
                                </div>
                                <div>
                                    <strong class="text-gray-900">Support Hours:</strong><br>
                                    Monday - Friday: 9 AM - 6 PM (GMT+5:30)
                                </div>
                            </div>
                        </div>
                    <?php elseif ($page === 'privacy'): ?>
                        <div class="prose prose-sm max-w-none text-gray-600 space-y-4">
                            <p>Your privacy is important to us. This policy explains how we collect and use your data.</p>
                            <h2 class="text-xl font-bold text-gray-900 mt-6">Data Collection</h2>
                            <p>We collect minimal data including IP addresses, user agent strings, and download logs for analytics and security purposes.</p>
                            <h2 class="text-xl font-bold text-gray-900 mt-6">Data Protection</h2>
                            <p>All personal information is encrypted and stored securely. We never share your data with third parties.</p>
                        </div>
                    <?php elseif ($page === 'terms'): ?>
                        <div class="prose prose-sm max-w-none text-gray-600 space-y-4">
                            <p>By using AlveeMods, you agree to these terms and conditions.</p>
                            <h2 class="text-xl font-bold text-gray-900 mt-6">Acceptable Use</h2>
                            <ul class="list-disc ml-5 space-y-2">
                                <li>Use the service lawfully and ethically</li>
                                <li>Do not distribute malware or harmful content</li>
                                <li>Respect intellectual property rights</li>
                            </ul>
                            <h2 class="text-xl font-bold text-gray-900 mt-6">Disclaimer</h2>
                            <p>We provide APKs "as is" without warranties. Users are responsible for ensuring compatibility with their devices.</p>
                        </div>
                    <?php elseif ($page === 'dmca'): ?>
                        <div class="prose prose-sm max-w-none text-gray-600 space-y-4">
                            <p>AlveeMods respects intellectual property rights and complies with DMCA takedown requests.</p>
                            <h2 class="text-xl font-bold text-gray-900 mt-6">Copyright Infringement</h2>
                            <p>If you believe your copyrighted material is hosted on our platform, please contact us with:</p>
                            <ul class="list-disc ml-5 space-y-2">
                                <li>Your contact information</li>
                                <li>Description of the copyrighted work</li>
                                <li>Location of the material on our site</li>
                                <li>Statement under penalty of perjury</li>
                            </ul>
                        </div>
                    <?php elseif ($page === 'disclaimer'): ?>
                        <div class="prose prose-sm max-w-none text-gray-600 space-y-4">
                            <p>This service is provided "as is" without warranty of any kind.</p>
                            <h2 class="text-xl font-bold text-gray-900 mt-6">No Liability</h2>
                            <p>AlveeMods is not liable for any damages, data loss, or security breaches resulting from use of this service.</p>
                            <h2 class="text-xl font-bold text-gray-900 mt-6">User Responsibility</h2>
                            <p>Users are responsible for verifying app compatibility and safety before installation.</p>
                        </div>
                    <?php elseif ($page === 'cookie'): ?>
                        <div class="prose prose-sm max-w-none text-gray-600 space-y-4">
                            <p>This site uses cookies for analytics and user experience purposes.</p>
                            <h2 class="text-xl font-bold text-gray-900 mt-6">Cookie Types</h2>
                            <ul class="list-disc ml-5 space-y-2">
                                <li><strong>Session Cookies:</strong> Temporary, deleted when browser closes</li>
                                <li><strong>Analytics Cookies:</strong> Track user behavior for improvements</li>
                                <li><strong>Preference Cookies:</strong> Remember user choices</li>
                            </ul>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>

    <?php include 'includes/footer.php'; ?>
</body>
</html>
