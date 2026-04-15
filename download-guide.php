<?php require_once __DIR__ . '/config.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Download Guide - AlveeMods</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/@phosphor-icons/web"></script>
</head>
<body class="bg-gray-50">
    <nav class="bg-white border-b sticky top-0 z-40">
        <div class="max-w-4xl mx-auto px-4 py-3 flex items-center gap-4">
            <a href="index.php" class="text-gray-600 hover:text-green-600">
                <i class="ph-bold ph-arrow-left text-2xl"></i>
            </a>
            <h1 class="text-xl font-bold">How to Download & Install</h1>
        </div>
    </nav>
    
    <div class="max-w-4xl mx-auto px-4 py-8">
        <div class="bg-white rounded-2xl shadow-sm p-8">
            <h2 class="text-2xl font-bold text-gray-900 mb-6">Installation Guide</h2>
            
            <div class="space-y-6">
                <div class="flex gap-4">
                    <div class="flex-shrink-0 w-10 h-10 bg-green-100 rounded-full flex items-center justify-center text-green-600 font-bold">1</div>
                    <div>
                        <h3 class="text-lg font-bold text-gray-900 mb-2">Enable Unknown Sources</h3>
                        <p class="text-gray-600">Go to Settings → Security → Enable "Unknown Sources" or "Install from Unknown Sources"</p>
                    </div>
                </div>
                
                <div class="flex gap-4">
                    <div class="flex-shrink-0 w-10 h-10 bg-green-100 rounded-full flex items-center justify-center text-green-600 font-bold">2</div>
                    <div>
                        <h3 class="text-lg font-bold text-gray-900 mb-2">Download APK</h3>
                        <p class="text-gray-600">Click the download button and wait for the APK file to download</p>
                    </div>
                </div>
                
                <div class="flex gap-4">
                    <div class="flex-shrink-0 w-10 h-10 bg-green-100 rounded-full flex items-center justify-center text-green-600 font-bold">3</div>
                    <div>
                        <h3 class="text-lg font-bold text-gray-900 mb-2">Install APK</h3>
                        <p class="text-gray-600">Open the downloaded file and tap "Install"</p>
                    </div>
                </div>
                
                <div class="flex gap-4">
                    <div class="flex-shrink-0 w-10 h-10 bg-green-100 rounded-full flex items-center justify-center text-green-600 font-bold">4</div>
                    <div>
                        <h3 class="text-lg font-bold text-gray-900 mb-2">Open & Enjoy</h3>
                        <p class="text-gray-600">Once installed, open the app and enjoy!</p>
                    </div>
                </div>
            </div>
            
            <div class="mt-8 p-4 bg-yellow-50 border border-yellow-200 rounded-lg">
                <div class="flex gap-3">
                    <i class="ph-bold ph-warning text-yellow-600 text-2xl"></i>
                    <div>
                        <h4 class="font-bold text-yellow-900 mb-1">Important Note</h4>
                        <p class="text-sm text-yellow-800">Always download APKs from trusted sources. Scan files with antivirus before installation.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
