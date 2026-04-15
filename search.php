<?php require_once __DIR__ . '/config.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Search Results - AlveeMods</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/@phosphor-icons/web"></script>
</head>
<body class="bg-gray-50">
    <nav class="bg-white border-b sticky top-0 z-40">
        <div class="max-w-7xl mx-auto px-4 py-3 flex items-center gap-4">
            <a href="index.php" class="text-gray-600 hover:text-green-600">
                <i class="ph-bold ph-arrow-left text-2xl"></i>
            </a>
            <div class="flex-1">
                <input type="text" id="searchInput" placeholder="Search apps..." 
                       class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-green-500 focus:outline-none">
            </div>
        </div>
    </nav>
    
    <div class="max-w-7xl mx-auto px-4 py-6">
        <div id="searchResults">
            <p class="text-gray-500 text-center py-8">Type to search...</p>
        </div>
    </div>
    
    <script>
        const searchInput = document.getElementById('searchInput');
        const resultsDiv = document.getElementById('searchResults');
        
        // Get search query from URL
        const params = new URLSearchParams(window.location.search);
        const query = params.get('q');
        if (query) {
            searchInput.value = query;
            performSearch(query);
        }
        
        searchInput.addEventListener('input', (e) => {
            const query = e.target.value;
            if (query.length > 2) {
                performSearch(query);
            } else {
                resultsDiv.innerHTML = '<p class="text-gray-500 text-center py-8">Type at least 3 characters...</p>';
            }
        });
        
        function performSearch(query) {
            resultsDiv.innerHTML = '<p class="text-center py-8"><i class="ph ph-spinner animate-spin text-2xl text-green-600"></i></p>';
            
            fetch(`api/get-apps.php?search=${encodeURIComponent(query)}`)
                .then(r => r.json())
                .then(res => {
                    const apps = res.data || res;
                    
                    if (!apps || apps.length === 0) {
                        resultsDiv.innerHTML = '<p class="text-gray-500 text-center py-8">No apps found</p>';
                        return;
                    }
                    
                    resultsDiv.innerHTML = `
                        <h2 class="text-xl font-bold mb-4">Found ${apps.length} results for "${query}"</h2>
                        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-4">
                            ${apps.map(app => `
                                <div class="bg-white rounded-xl p-4 shadow-sm hover:shadow-lg transition cursor-pointer"
                                     onclick="window.location.href='app-details.php?id=${app.id}'">
                                    <img src="${app.icon_url}" 
                                         alt="${app.name}"
                                         class="w-16 h-16 rounded-xl mx-auto mb-3 object-cover"
                                         onerror="this.src='data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%2264%22 height=%2264%22%3E%3Crect fill=%22%23e5e7eb%22 width=%2264%22 height=%2264%22 rx=%228%22/%3E%3C/svg%3E'">
                                    <h3 class="text-sm font-bold text-gray-900 text-center line-clamp-2 mb-2">${app.name}</h3>
                                    <div class="text-xs text-gray-500 text-center">
                                        <span class="bg-gray-100 px-2 py-1 rounded">${app.size}</span>
                                    </div>
                                </div>
                            `).join('')}
                        </div>
                    `;
                })
                .catch(e => {
                    resultsDiv.innerHTML = '<p class="text-red-500 text-center py-8">Error loading results</p>';
                });
        }
    </script>
</body>
</html>
