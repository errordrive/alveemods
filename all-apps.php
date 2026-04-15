<?php 
require_once __DIR__ . '/config.php';

// Get all apps
try {
    $stmt = $pdo->query("SELECT * FROM apps WHERE status = 'active' ORDER BY downloads DESC");
    $apps = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $apps = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>All Apps - AlveeMods</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/@phosphor-icons/web"></script>
</head>
<body class="bg-gray-50 min-h-screen flex flex-col">
    <?php include 'includes/header.php'; ?>
    
    <div class="flex-grow">
        <div class="max-w-7xl mx-auto px-3 sm:px-4 py-4 sm:py-6">
            <div class="flex items-center justify-between mb-4 sm:mb-6">
                <h1 class="text-xl sm:text-2xl font-bold text-gray-900">All Apps (<?php echo count($apps); ?>)</h1>
            </div>
            
            <!-- Filter Options -->
            <div class="bg-white rounded-xl p-3 sm:p-4 shadow-sm mb-4 sm:mb-6">
                <div class="flex flex-col sm:flex-row gap-2 sm:gap-3">
                    <select id="sortBy" class="flex-1 px-3 py-2 text-sm sm:text-base border rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500">
                        <option value="downloads">Most Downloaded</option>
                        <option value="name">Name (A-Z)</option>
                        <option value="date">Recently Added</option>
                        <option value="size">Size</option>
                    </select>
                    
                    <select id="categoryFilter" class="flex-1 px-3 py-2 text-sm sm:text-base border rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500">
                        <option value="all">All Categories</option>
                        <option value="Communication">Communication</option>
                        <option value="Social">Social</option>
                        <option value="Photography">Photography</option>
                        <option value="Tools">Tools</option>
                        <option value="Entertainment">Entertainment</option>
                        <option value="Gaming">Gaming</option>
                        <option value="Productivity">Productivity</option>
                        <option value="Education">Education</option>
                    </select>
                </div>
            </div>
            
            <!-- Apps Grid -->
            <div id="appsGrid" class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-3 sm:gap-4">
                <?php foreach($apps as $app): ?>
                <div class="app-card bg-white rounded-xl p-3 sm:p-4 shadow-sm hover:shadow-lg transition-all duration-300 cursor-pointer transform hover:scale-105" 
                     data-category="<?php echo htmlspecialchars($app['category']); ?>"
                     data-name="<?php echo htmlspecialchars($app['name']); ?>"
                     data-downloads="<?php echo $app['downloads']; ?>"
                     data-size="<?php echo $app['size']; ?>"
                     onclick="window.location.href='app-details.php?id=<?php echo $app['id']; ?>'">
                    <img src="<?php echo htmlspecialchars($app['icon_url']); ?>" 
                         alt="<?php echo htmlspecialchars($app['name']); ?>"
                         onerror="this.src='data:image/svg+xml,%3Csvg xmlns=%27http://www.w3.org/2000/svg%27 width=%27100%27 height=%27100%27%3E%3Crect fill=%27%2310B981%27 width=%27100%27 height=%27100%27/%3E%3Ctext x=%2750%25%27 y=%2750%25%27 dominant-baseline=%27middle%27 text-anchor=%27middle%27 fill=%27white%27 font-size=%2740%27 font-weight=%27bold%27%3E<?php echo strtoupper(substr($app['name'], 0, 1)); ?>%3C/text%3E%3C/svg%3E'"
                         class="w-14 h-14 sm:w-16 sm:h-16 rounded-xl mx-auto mb-2 sm:mb-3 object-cover">
                    <h3 class="text-xs sm:text-sm font-bold text-gray-900 text-center line-clamp-2 mb-1 sm:mb-2">
                        <?php echo htmlspecialchars($app['name']); ?>
                    </h3>
                    <div class="flex flex-col gap-1 text-xs text-gray-600 text-center">
                        <span class="bg-gray-100 px-2 py-0.5 rounded text-[10px] sm:text-xs"><?php echo $app['size']; ?></span>
                        <span class="text-[10px] sm:text-xs">
                            <i class="ph-bold ph-download-simple"></i> <?php echo number_format($app['downloads']); ?>
                        </span>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
    
    <script>
        const allCards = Array.from(document.querySelectorAll('.app-card'));
        const appsGrid = document.getElementById('appsGrid');
        
        // Sorting functionality
        document.getElementById('sortBy').addEventListener('change', function() {
            const sortBy = this.value;
            let sortedCards = [...allCards];
            
            switch(sortBy) {
                case 'name':
                    sortedCards.sort((a, b) => a.dataset.name.localeCompare(b.dataset.name));
                    break;
                case 'downloads':
                    sortedCards.sort((a, b) => parseInt(b.dataset.downloads) - parseInt(a.dataset.downloads));
                    break;
                case 'size':
                    sortedCards.sort((a, b) => {
                        const sizeA = parseFloat(a.dataset.size);
                        const sizeB = parseFloat(b.dataset.size);
                        return sizeA - sizeB;
                    });
                    break;
                case 'date':
                    // Keep original order (already sorted by date DESC)
                    break;
            }
            
            appsGrid.innerHTML = '';
            sortedCards.forEach(card => {
                if (card.style.display !== 'none') {
                    appsGrid.appendChild(card);
                }
            });
        });
        
        // Category filtering
        document.getElementById('categoryFilter').addEventListener('change', function() {
            const category = this.value;
            
            allCards.forEach(card => {
                if (category === 'all' || card.dataset.category === category) {
                    card.style.display = 'block';
                } else {
                    card.style.display = 'none';
                }
            });
            
            // Re-apply current sort
            document.getElementById('sortBy').dispatchEvent(new Event('change'));
        });
    </script>
</body>
</html>
