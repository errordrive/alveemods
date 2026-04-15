<?php 
require_once __DIR__ . '/config.php';

// Get FAQs
$faqs = [
    [
        'question' => 'What is AlveeMods?',
        'answer' => 'AlveeMods is a trusted platform for downloading verified modified Android APK files. We ensure all apps are safe and scanned for malware before publishing.'
    ],
    [
        'question' => 'Are the APKs safe to download?',
        'answer' => 'Yes, every APK on our platform is manually verified and scanned with multiple antivirus engines before being made available for download.'
    ],
    [
        'question' => 'How do I install an APK file?',
        'answer' => 'Enable "Unknown Sources" in your device settings, download the APK file, and tap on it to install. Check our Download Guide for detailed instructions.'
    ],
    [
        'question' => 'Do I need to root my device?',
        'answer' => 'No, most apps on AlveeMods do not require root access. However, some advanced mods may need root privileges.'
    ],
    [
        'question' => 'Can I request an app?',
        'answer' => 'Yes! Contact us through the Contact page and let us know which app you would like to see on AlveeMods.'
    ],
    [
        'question' => 'Are updates available for apps?',
        'answer' => 'We regularly update our apps to the latest versions. Enable notifications to stay informed about updates.'
    ],
    [
        'question' => 'Is AlveeMods free?',
        'answer' => 'Yes, AlveeMods is completely free to use. All app downloads are free with no hidden charges.'
    ],
    [
        'question' => 'What if an app doesn\'t work?',
        'answer' => 'If you encounter issues, try clearing app cache, reinstalling, or contact our support team for assistance.'
    ]
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FAQ - AlveeMods</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/@phosphor-icons/web"></script>
</head>
<body class="bg-gray-50">
    <nav class="bg-white border-b sticky top-0 z-40">
        <div class="max-w-4xl mx-auto px-4 py-3 flex items-center gap-4">
            <a href="index.php" class="text-gray-600 hover:text-green-600">
                <i class="ph-bold ph-arrow-left text-2xl"></i>
            </a>
            <h1 class="text-xl font-bold">Frequently Asked Questions</h1>
        </div>
    </nav>
    
    <div class="max-w-4xl mx-auto px-4 py-8">
        <div class="bg-gradient-to-r from-green-600 to-blue-600 text-white rounded-2xl p-8 mb-8">
            <h2 class="text-3xl font-bold mb-2">Got Questions?</h2>
            <p class="text-lg opacity-90">Find answers to commonly asked questions below</p>
        </div>
        
        <div class="space-y-4">
            <?php foreach($faqs as $index => $faq): ?>
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
                <button onclick="toggleFaq(<?php echo $index; ?>)" 
                        class="w-full flex items-center justify-between p-6 text-left hover:bg-gray-50 transition">
                    <h3 class="text-lg font-bold text-gray-900 pr-4"><?php echo $faq['question']; ?></h3>
                    <i id="icon-<?php echo $index; ?>" class="ph-bold ph-caret-down text-2xl text-gray-400 transition-transform"></i>
                </button>
                <div id="answer-<?php echo $index; ?>" class="max-h-0 overflow-hidden transition-all duration-300">
                    <div class="px-6 pb-6 text-gray-600 leading-relaxed">
                        <?php echo $faq['answer']; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        
        <div class="mt-12 bg-blue-50 border border-blue-200 rounded-xl p-6 text-center">
            <i class="ph-bold ph-chat-circle-text text-5xl text-blue-600 mb-3"></i>
            <h3 class="text-xl font-bold text-gray-900 mb-2">Still have questions?</h3>
            <p class="text-gray-600 mb-4">Feel free to reach out to our support team</p>
            <a href="legal.php?page=contact" class="inline-block px-6 py-3 bg-blue-600 text-white rounded-lg font-bold hover:bg-blue-700 transition">
                Contact Support
            </a>
        </div>
    </div>
    
    <script>
        function toggleFaq(index) {
            const answer = document.getElementById(`answer-${index}`);
            const icon = document.getElementById(`icon-${index}`);
            
            if (answer.style.maxHeight && answer.style.maxHeight !== '0px') {
                answer.style.maxHeight = '0px';
                icon.style.transform = 'rotate(0deg)';
            } else {
                // Close all other FAQs
                document.querySelectorAll('[id^="answer-"]').forEach((el, i) => {
                    if (i !== index) {
                        el.style.maxHeight = '0px';
                        document.getElementById(`icon-${i}`).style.transform = 'rotate(0deg)';
                    }
                });
                
                answer.style.maxHeight = answer.scrollHeight + 'px';
                icon.style.transform = 'rotate(180deg)';
            }
        }
    </script>
</body>
</html>
