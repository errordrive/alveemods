<?php require_once __DIR__ . '/config.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Categories - AlveeMods</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/@phosphor-icons/web"></script>
</head>
<body class="bg-gray-50 min-h-screen flex flex-col">
    <?php include 'includes/header.php'; ?>
    
    <div class="flex-grow">
        <div class="max-w-7xl mx-auto px-3 sm:px-4 py-6 sm:py-8">
            <h1 class="text-2xl sm:text-3xl font-bold text-gray-900 mb-6 sm:mb-8">Browse by Category</h1>
            
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3 sm:gap-4" id="categoriesGrid">
                <!-- Categories will be loaded here -->
            </div>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
    
    <script>
        const categories = [
            { name: 'Communication', icon: 'ph-chat-circle-dots', color: '#3B82F6', bgColor: '#EFF6FF', count: 0 },
            { name: 'Social', icon: 'ph-users', color: '#A855F7', bgColor: '#FAF5FF', count: 0 },
            { name: 'Photography', icon: 'ph-camera', color: '#EC4899', bgColor: '#FDF2F8', count: 0 },
            { name: 'Tools', icon: 'ph-wrench', color: '#06B6D4', bgColor: '#ECFEFF', count: 0 },
            { name: 'Entertainment', icon: 'ph-film-slate', color: '#EF4444', bgColor: '#FEF2F2', count: 0 },
            { name: 'Gaming', icon: 'ph-game-controller', color: '#10B981', bgColor: '#F0FDF4', count: 0 },
            { name: 'Productivity', icon: 'ph-clipboard-text', color: '#F59E0B', bgColor: '#FFFBEB', count: 0 },
            { name: 'Education', icon: 'ph-graduation-cap', color: '#6366F1', bgColor: '#EEF2FF', count: 0 }
        ];
        
        const grid = document.getElementById('categoriesGrid');
        
        fetch('api/get-apps.php')
            .then(r => r.json())
            .then(res => {
                const apps = res.data || res;
                
                // Count apps per category
                apps.forEach(app => {
                    const cat = categories.find(c => c.name === app.category);
                    if (cat) cat.count++;
                });
                
                // Render categories
                categories.forEach(cat => {
                    const card = document.createElement('div');
                    card.className = 'bg-white rounded-xl p-4 sm:p-6 shadow-sm hover:shadow-lg transition-all duration-300 cursor-pointer transform hover:scale-105';
                    card.style.borderLeft = `4px solid ${cat.color}`;
                    card.onclick = () => window.location.href = `index.php?category=${cat.name}`;
                    card.innerHTML = `
                        <div class="flex items-center justify-center w-12 h-12 sm:w-16 sm:h-16 rounded-xl mb-3 sm:mb-4 mx-auto" style="background-color: ${cat.bgColor}; color: ${cat.color};">
                            <i class="ph-fill ${cat.icon} text-2xl sm:text-4xl"></i>
                        </div>
                        <h3 class="text-base sm:text-xl font-bold text-gray-900 mb-1 sm:mb-2 text-center">${cat.name}</h3>
                        <p class="text-xs sm:text-sm text-gray-600 text-center">${cat.count} apps</p>
                    `;
                    grid.appendChild(card);
                });
            })
            .catch(err => {
                console.error('Error loading categories:', err);
                grid.innerHTML = '<div class="col-span-full text-center py-8 text-gray-500">Failed to load categories</div>';
            });
    </script>
</body>
</html>
