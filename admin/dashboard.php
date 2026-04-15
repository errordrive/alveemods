<?php 
require_once __DIR__ . '/../config.php';

if (!isLoggedIn() || (!isAdmin() && !isModerator())) {
    redirect('login.php');
}

$db = getDB();
$tab = isset($_GET['tab']) ? $_GET['tab'] : 'overview';

// Get statistics
$stmt = $db->prepare('SELECT COUNT(*) as count FROM apps');
$stmt->execute();
$total_apps = $stmt->fetch()['count'];

$stmt = $db->prepare('SELECT SUM(downloads) as total FROM apps');
$stmt->execute();
$total_downloads = $stmt->fetch()['total'] ?? 0;

$stmt = $db->prepare('SELECT COUNT(*) as count FROM analytics');
$stmt->execute();
$total_visitors = $stmt->fetch()['count'];

$stmt = $db->prepare('SELECT COUNT(*) as count FROM users');
$stmt->execute();
$total_users = $stmt->fetch()['count'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, user-scalable=yes">
    <title>Admin Dashboard - AlveeMods</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/@phosphor-icons/web"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <style>
        .tab-content { 
            display: none !important; 
        }
        .tab-content.active { 
            display: block !important; 
        }
        @media (max-width: 768px) {
            .mobile-hidden { display: none; }
        }
        /* Improve touch target sizes for mobile */
        button, .btn, input[type="submit"], input[type="button"] {
            min-height: 44px; /* iOS recommended minimum */
            touch-action: manipulation; /* Prevent zoom on double-tap */
            -webkit-tap-highlight-color: rgba(0,0,0,0.1);
        }
        /* Prevent accidental zooming */
        input, select, textarea {
            font-size: 16px !important; /* Prevent iOS zoom on focus */
            touch-action: manipulation;
        }
        /* Fix modal z-index for all devices */
        .modal-backdrop {
            position: fixed !important;
            inset: 0 !important;
            z-index: 60 !important;
        }
    </style>
</head>
<body class="bg-gray-50 text-gray-800 font-sans">

    <!-- Toast Container -->
    <div id="toastContainer" class="fixed top-4 right-4 z-[100] space-y-2"></div>

    <!-- Mobile Menu Toggle -->
    <button onclick="toggleMobileMenu()" class="lg:hidden fixed bottom-4 right-4 w-14 h-14 bg-green-600 text-white rounded-full shadow-lg flex items-center justify-center z-50 hover:bg-green-700 transition">
        <i class="ph-bold ph-list text-2xl"></i>
    </button>

    <!-- Navigation -->
    <nav class="bg-white border-b border-gray-200 shadow-sm sticky top-0 z-40">
        <div class="max-w-7xl mx-auto px-3 md:px-4 py-3 md:py-4 flex justify-between items-center">
            <div class="flex items-center gap-2 md:gap-3">
                <img src="../site_logo.jpg" alt="AlveeMods" class="w-8 h-8 md:w-10 md:h-10 rounded-lg shadow object-cover bg-black p-1">
                <div>
                    <h1 class="text-base md:text-xl font-bold text-gray-900">Alvee<span class="text-green-600">Mods</span></h1>
                    <p class="text-[10px] md:text-xs text-gray-500">Admin Dashboard</p>
                </div>
            </div>
            <div class="flex items-center gap-2 md:gap-4">
                <span class="hidden md:block text-xs md:text-sm text-gray-600">Hi, <strong><?php echo h($_SESSION['name']); ?></strong></span>
                <a href="logout.php" class="px-2 md:px-4 py-1.5 md:py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 transition flex items-center gap-1 md:gap-2 text-xs md:text-sm font-bold">
                    <i class="ph-bold ph-sign-out"></i> <span class="hidden md:inline">Logout</span>
                </a>
            </div>
        </div>
    </nav>

    <!-- Tabs -->
    <div class="bg-white border-b border-gray-200 sticky top-[57px] md:top-[73px] z-30 overflow-x-auto">
        <div class="max-w-7xl mx-auto px-3 md:px-4 flex gap-1 md:gap-2">
            <button onclick="switchTab('overview'); return false;" data-tab="overview" class="tab-btn px-3 md:px-6 py-2 md:py-3 border-b-2 font-semibold text-xs md:text-sm whitespace-nowrap">
                <i class="ph-bold ph-chart-line mr-1 md:mr-2"></i><span class="hidden sm:inline">Overview</span><span class="sm:hidden">Stats</span>
            </button>
            <button onclick="switchTab('apps'); return false;" data-tab="apps" class="tab-btn px-3 md:px-6 py-2 md:py-3 border-b-2 font-semibold text-xs md:text-sm whitespace-nowrap">
                <i class="ph-bold ph-squares-four mr-1 md:mr-2"></i>Apps
            </button>
            <button onclick="switchTab('banners'); return false;" data-tab="banners" class="tab-btn px-3 md:px-6 py-2 md:py-3 border-b-2 font-semibold text-xs md:text-sm whitespace-nowrap">
                <i class="ph-bold ph-image mr-1 md:mr-2"></i>Banners
            </button>
            <?php if (isAdmin()): ?>
            <button onclick="switchTab('users'); return false;" data-tab="users" class="tab-btn px-3 md:px-6 py-2 md:py-3 border-b-2 font-semibold text-xs md:text-sm whitespace-nowrap">
                <i class="ph-bold ph-users mr-1 md:mr-2"></i>Users
            </button>
            <?php endif; ?>
            <button onclick="switchTab('analytics'); return false;" data-tab="analytics" class="tab-btn px-3 md:px-6 py-2 md:py-3 border-b-2 font-semibold text-xs md:text-sm whitespace-nowrap">
                <i class="ph-bold ph-chart-pie-slice mr-1 md:mr-2"></i><span class="hidden md:inline">Analytics</span><span class="md:hidden">Data</span>
            </button>
            <button onclick="switchTab('geoanalytics'); return false;" data-tab="geoanalytics" class="tab-btn px-3 md:px-6 py-2 md:py-3 border-b-2 font-semibold text-xs md:text-sm whitespace-nowrap">
                <i class="ph-bold ph-map-pin mr-1 md:mr-2"></i><span class="hidden md:inline">Geo Analytics</span><span class="md:hidden">Geo</span>
            </button>
            <button onclick="switchTab('files'); return false;" data-tab="files" class="tab-btn px-3 md:px-6 py-2 md:py-3 border-b-2 font-semibold text-xs md:text-sm whitespace-nowrap">
                <i class="ph-bold ph-folder-open mr-1 md:mr-2"></i><span class="hidden md:inline">File Manager</span><span class="md:hidden">Files</span>
            </button>
        </div>
    </div>

    <main class="max-w-7xl mx-auto px-3 md:px-4 py-4 md:py-8 w-full">
        <!-- Overview Tab -->
        <div id="overviewTab" class="tab-content active">
            <!-- Stats Cards with Modern Design -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 md:gap-6 mb-6 md:mb-8">
                <!-- Total Apps Card -->
                <div class="group bg-gradient-to-br from-blue-500 to-blue-600 rounded-xl md:rounded-2xl p-4 md:p-6 shadow-lg hover:shadow-xl transition-all duration-300 hover:scale-105">
                    <div class="flex items-center justify-between mb-2 md:mb-3">
                        <div class="p-2 md:p-3 bg-white/20 backdrop-blur-sm rounded-lg md:rounded-xl">
                            <i class="ph-fill ph-squares-four text-2xl md:text-3xl text-white"></i>
                        </div>
                        <div class="p-1.5 md:p-2 bg-white/10 rounded-full">
                            <i class="ph-bold ph-trend-up text-xs md:text-sm text-white"></i>
                        </div>
                    </div>
                    <div>
                        <p class="text-blue-100 text-xs md:text-sm font-medium mb-1">Total Apps</p>
                        <h3 class="text-2xl md:text-4xl font-bold text-white"><?php echo $total_apps; ?></h3>
                    </div>
                </div>

                <!-- Downloads Card -->
                <div class="group bg-gradient-to-br from-green-500 to-emerald-600 rounded-xl md:rounded-2xl p-4 md:p-6 shadow-lg hover:shadow-xl transition-all duration-300 hover:scale-105">
                    <div class="flex items-center justify-between mb-2 md:mb-3">
                        <div class="p-2 md:p-3 bg-white/20 backdrop-blur-sm rounded-lg md:rounded-xl">
                            <i class="ph-fill ph-download-simple text-2xl md:text-3xl text-white"></i>
                        </div>
                        <div class="p-1.5 md:p-2 bg-white/10 rounded-full">
                            <i class="ph-bold ph-chart-line-up text-xs md:text-sm text-white"></i>
                        </div>
                    </div>
                    <div>
                        <p class="text-green-100 text-xs md:text-sm font-medium mb-1">Total Downloads</p>
                        <h3 class="text-2xl md:text-4xl font-bold text-white"><?php echo number_format($total_downloads); ?></h3>
                    </div>
                </div>

                <!-- Visitors Card -->
                <div class="group bg-gradient-to-br from-purple-500 to-violet-600 rounded-xl md:rounded-2xl p-4 md:p-6 shadow-lg hover:shadow-xl transition-all duration-300 hover:scale-105">
                    <div class="flex items-center justify-between mb-2 md:mb-3">
                        <div class="p-2 md:p-3 bg-white/20 backdrop-blur-sm rounded-lg md:rounded-xl">
                            <i class="ph-fill ph-users text-2xl md:text-3xl text-white"></i>
                        </div>
                        <div class="p-1.5 md:p-2 bg-white/10 rounded-full">
                            <i class="ph-bold ph-activity text-xs md:text-sm text-white"></i>
                        </div>
                    </div>
                    <div>
                        <p class="text-purple-100 text-xs md:text-sm font-medium mb-1">Total Visitors</p>
                        <h3 class="text-2xl md:text-4xl font-bold text-white"><?php echo number_format($total_visitors); ?></h3>
                    </div>
                </div>

                <!-- Admins Card -->
                <div class="group bg-gradient-to-br from-orange-500 to-red-600 rounded-xl md:rounded-2xl p-4 md:p-6 shadow-lg hover:shadow-xl transition-all duration-300 hover:scale-105">
                    <div class="flex items-center justify-between mb-2 md:mb-3">
                        <div class="p-2 md:p-3 bg-white/20 backdrop-blur-sm rounded-lg md:rounded-xl">
                            <i class="ph-fill ph-shield-check text-2xl md:text-3xl text-white"></i>
                        </div>
                        <div class="p-1.5 md:p-2 bg-white/10 rounded-full">
                            <i class="ph-bold ph-user-focus text-xs md:text-sm text-white"></i>
                        </div>
                    </div>
                    <div>
                        <p class="text-orange-100 text-xs md:text-sm font-medium mb-1">Team Members</p>
                        <h3 class="text-2xl md:text-4xl font-bold text-white"><?php echo $total_users; ?></h3>
                    </div>
                </div>
            </div>

            <!-- Quick Actions with Icons -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 md:gap-4 mb-6 md:mb-8">
                <button onclick="switchTab('apps'); showAddAppModal()" class="group bg-white border-2 border-blue-100 hover:border-blue-500 hover:bg-blue-50 p-4 md:p-6 rounded-xl transition-all duration-300">
                    <div class="flex flex-col items-center text-center space-y-2 md:space-y-3">
                        <div class="p-3 md:p-4 bg-blue-50 group-hover:bg-blue-100 rounded-xl transition-colors">
                            <i class="ph-bold ph-plus-circle text-3xl md:text-4xl text-blue-600"></i>
                        </div>
                        <span class="font-bold text-sm md:text-base text-gray-800">Add New App</span>
                    </div>
                </button>
                
                <button onclick="switchTab('banners'); showAddBannerModal()" class="group bg-white border-2 border-green-100 hover:border-green-500 hover:bg-green-50 p-4 md:p-6 rounded-xl transition-all duration-300">
                    <div class="flex flex-col items-center text-center space-y-2 md:space-y-3">
                        <div class="p-3 md:p-4 bg-green-50 group-hover:bg-green-100 rounded-xl transition-colors">
                            <i class="ph-bold ph-image text-3xl md:text-4xl text-green-600"></i>
                        </div>
                        <span class="font-bold text-sm md:text-base text-gray-800">Add Banner</span>
                    </div>
                </button>
                
                <?php if (isAdmin()): ?>
                <button onclick="switchTab('users'); showAddUserModal()" class="group bg-white border-2 border-purple-100 hover:border-purple-500 hover:bg-purple-50 p-4 md:p-6 rounded-xl transition-all duration-300">
                    <div class="flex flex-col items-center text-center space-y-2 md:space-y-3">
                        <div class="p-3 md:p-4 bg-purple-50 group-hover:bg-purple-100 rounded-xl transition-colors">
                            <i class="ph-bold ph-user-plus text-3xl md:text-4xl text-purple-600"></i>
                        </div>
                        <span class="font-bold text-sm md:text-base text-gray-800">Add User</span>
                    </div>
                </button>
                <?php endif; ?>
                
                <a href="../index.php" target="_blank" class="group bg-white border-2 border-gray-200 hover:border-gray-400 hover:bg-gray-50 p-4 md:p-6 rounded-xl transition-all duration-300">
                    <div class="flex flex-col items-center text-center space-y-2 md:space-y-3">
                        <div class="p-3 md:p-4 bg-gray-50 group-hover:bg-gray-100 rounded-xl transition-colors">
                            <i class="ph-bold ph-globe text-3xl md:text-4xl text-gray-700"></i>
                        </div>
                        <span class="font-bold text-sm md:text-base text-gray-800">View Site</span>
                    </div>
                </a>
            </div>

            <!-- Data Insights Section -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 md:gap-6 mb-6 md:mb-8">
                <!-- Top Apps -->
                <div class="bg-white rounded-xl md:rounded-2xl p-5 md:p-6 border border-gray-100 shadow-lg">
                    <div class="flex items-center justify-between mb-5 md:mb-6">
                        <div>
                            <h3 class="text-lg md:text-xl font-bold text-gray-900 flex items-center gap-2">
                                <i class="ph-fill ph-trophy text-yellow-500"></i>
                                Top Downloaded Apps
                            </h3>
                            <p class="text-xs md:text-sm text-gray-500 mt-1">Most popular apps by downloads</p>
                        </div>
                    </div>
                    <div id="topAppsList" class="space-y-3"></div>
                </div>

                <!-- Recent Visitors -->
                <div class="bg-white rounded-xl md:rounded-2xl p-5 md:p-6 border border-gray-100 shadow-lg">
                    <div class="flex items-center justify-between mb-5 md:mb-6">
                        <div>
                            <h3 class="text-lg md:text-xl font-bold text-gray-900 flex items-center gap-2">
                                <i class="ph-fill ph-globe text-blue-500"></i>
                                Visitor Traffic by Country
                            </h3>
                            <p class="text-xs md:text-sm text-gray-500 mt-1">Geographic distribution of visitors</p>
                        </div>
                    </div>
                    <div id="overviewTrafficCountry" class="space-y-3 max-h-80 overflow-y-auto"></div>
                </div>
            </div>

            <!-- Full Geo Analytics CTA -->
            <div class="bg-gradient-to-br from-indigo-500 via-purple-500 to-pink-500 rounded-xl md:rounded-2xl p-6 md:p-8 shadow-xl">
                <div class="flex flex-col md:flex-row items-center justify-between gap-4">
                    <div class="flex items-center gap-4">
                        <div class="p-4 bg-white/20 backdrop-blur-sm rounded-xl">
                            <i class="ph-fill ph-map-trifold text-4xl md:text-5xl text-white"></i>
                        </div>
                        <div class="text-white">
                            <h3 class="text-xl md:text-2xl font-bold mb-1">🌍 Explore Full Geographic Analytics</h3>
                            <p class="text-sm md:text-base text-white/90">View detailed maps, location data, and visitor insights</p>
                        </div>
                    </div>
                    <button onclick="switchTab('geoanalytics')" class="w-full md:w-auto px-6 md:px-8 py-3 md:py-4 bg-white text-purple-600 rounded-xl hover:bg-gray-50 transition-all duration-300 font-bold text-sm md:text-base shadow-lg hover:shadow-xl flex items-center justify-center gap-2 group">
                        View Geo Report
                        <i class="ph-bold ph-arrow-right group-hover:translate-x-1 transition-transform"></i>
                    </button>
                </div>
            </div>
        </div>

        <!-- Apps Tab -->
        <div id="appsTab" class="tab-content">
            <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-3 md:gap-0 mb-4 md:mb-6">
                <h2 class="text-xl md:text-2xl font-bold text-gray-900">Manage Apps</h2>
                <button onclick="showAddAppModal()" class="w-full md:w-auto px-4 md:px-6 py-2.5 md:py-3 bg-green-600 text-white rounded-lg hover:bg-green-700 transition font-bold flex items-center justify-center gap-2 text-sm md:text-base">
                    <i class="ph-bold ph-plus"></i> Add New App
                </button>
            </div>

            <!-- Search and Filter -->
            <div class="bg-white rounded-lg md:rounded-xl p-3 md:p-4 border border-gray-100 shadow-sm mb-4">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                    <input type="text" id="searchApps" placeholder="Search apps..." class="px-3 md:px-4 py-2 md:py-2.5 border border-gray-300 rounded-lg text-sm md:text-base" onkeyup="searchApps()">
                    <select id="filterCategory" class="px-3 md:px-4 py-2 md:py-2.5 border border-gray-300 rounded-lg text-sm md:text-base" onchange="loadApps()">
                        <option value="">All Categories</option>
                        <option>Communication</option>
                        <option>Social</option>
                        <option>Photography</option>
                        <option>Tools</option>
                        <option>Action</option>
                        <option>Puzzle</option>
                        <option>Strategy</option>
                    </select>
                    <select id="filterStatus" class="px-3 md:px-4 py-2 md:py-2.5 border border-gray-300 rounded-lg text-sm md:text-base" onchange="loadApps()">
                        <option value="">All Status</option>
                        <option value="1">Active</option>
                        <option value="0">Inactive</option>
                    </select>
                </div>
            </div>

            <div class="bg-white rounded-lg md:rounded-xl border border-gray-100 shadow-sm overflow-hidden">
                <!-- Mobile View -->
                <div id="appsMobileList" class="block md:hidden divide-y divide-gray-200"></div>
                
                <!-- Desktop View -->
                <div class="hidden md:block overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50 border-b border-gray-200">
                            <tr>
                                <th class="px-6 py-4 text-left text-xs font-bold text-gray-700 uppercase">App</th>
                                <th class="px-6 py-4 text-left text-xs font-bold text-gray-700 uppercase">Category</th>
                                <th class="px-6 py-4 text-left text-xs font-bold text-gray-700 uppercase">Downloads</th>
                                <th class="px-6 py-4 text-left text-xs font-bold text-gray-700 uppercase">Status</th>
                                <th class="px-6 py-4 text-right text-xs font-bold text-gray-700 uppercase">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="appsTableBody" class="divide-y divide-gray-200"></tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Banners Tab -->
        <div id="bannersTab" class="tab-content">
            <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-3 md:gap-0 mb-4 md:mb-6">
                <h2 class="text-xl md:text-2xl font-bold text-gray-900">Hero Banners</h2>
                <button onclick="showAddBannerModal()" class="w-full md:w-auto px-4 md:px-6 py-2.5 md:py-3 bg-green-600 text-white rounded-lg hover:bg-green-700 transition font-bold flex items-center justify-center gap-2 text-sm md:text-base">
                    <i class="ph-bold ph-plus"></i> Add New Banner
                </button>
            </div>

            <div id="bannersGrid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 md:gap-6"></div>
        </div>

        <!-- Users Tab -->
        <?php if (isAdmin()): ?>
        <div id="usersTab" class="tab-content">
            <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-3 md:gap-0 mb-4 md:mb-6">
                <h2 class="text-xl md:text-2xl font-bold text-gray-900">Users & Permissions</h2>
                <button onclick="showAddUserModal()" class="w-full md:w-auto px-4 md:px-6 py-2.5 md:py-3 bg-green-600 text-white rounded-lg hover:bg-green-700 transition font-bold flex items-center justify-center gap-2 text-sm md:text-base">
                    <i class="ph-bold ph-user-plus"></i> Add User
                </button>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-3 md:gap-6 mb-6 md:mb-8">
                <div class="bg-gradient-to-br from-green-50 to-emerald-50 rounded-lg md:rounded-xl p-4 md:p-6 border border-green-200">
                    <h3 class="text-xs md:text-sm font-bold text-green-700 mb-2">Admin Users</h3>
                    <p id="adminCount" class="text-2xl md:text-3xl font-bold text-green-700">0</p>
                </div>
                <div class="bg-gradient-to-br from-blue-50 to-cyan-50 rounded-lg md:rounded-xl p-4 md:p-6 border border-blue-200">
                    <h3 class="text-xs md:text-sm font-bold text-blue-700 mb-2">Moderators</h3>
                    <p id="moderatorCount" class="text-2xl md:text-3xl font-bold text-blue-700">0</p>
                </div>
                <div class="bg-gradient-to-br from-purple-50 to-pink-50 rounded-lg md:rounded-xl p-4 md:p-6 border border-purple-200">
                    <h3 class="text-xs md:text-sm font-bold text-purple-700 mb-2">Regular Users</h3>
                    <p id="userCount" class="text-2xl md:text-3xl font-bold text-purple-700">0</p>
                </div>
            </div>

            <div class="bg-white rounded-lg md:rounded-xl border border-gray-100 shadow-sm overflow-hidden">
                <!-- Mobile View -->
                <div id="usersMobileList" class="block md:hidden divide-y divide-gray-200"></div>
                
                <!-- Desktop View -->
                <div class="hidden md:block overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50 border-b border-gray-200">
                            <tr>
                                <th class="px-6 py-4 text-left text-xs font-bold text-gray-700 uppercase">User</th>
                                <th class="px-6 py-4 text-left text-xs font-bold text-gray-700 uppercase">Role</th>
                                <th class="px-6 py-4 text-left text-xs font-bold text-gray-700 uppercase">Status</th>
                                <th class="px-6 py-4 text-right text-xs font-bold text-gray-700 uppercase">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="usersTableBody" class="divide-y divide-gray-200"></tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Analytics Tab -->
        <div id="analyticsTab" class="tab-content">
            <h2 class="text-xl md:text-2xl font-bold text-gray-900 mb-4 md:mb-6">Analytics & Insights</h2>
            
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 md:gap-6 mb-6 md:mb-8">
                <div class="bg-white rounded-lg md:rounded-xl p-4 md:p-6 border border-gray-100 shadow-sm">
                    <h3 class="text-base md:text-lg font-bold text-gray-900 mb-4 md:mb-6">Downloads by Category</h3>
                    <canvas id="categoryChart"></canvas>
                </div>
                <div class="bg-white rounded-lg md:rounded-xl p-4 md:p-6 border border-gray-100 shadow-sm">
                    <h3 class="text-base md:text-lg font-bold text-gray-900 mb-4 md:mb-6">Popular Apps</h3>
                    <div id="popularAppsList" class="space-y-3"></div>
                </div>
            </div>

            <div class="bg-white rounded-lg md:rounded-xl p-4 md:p-6 border border-gray-100 shadow-sm">
                <h3 class="text-base md:text-lg font-bold text-gray-900 mb-4 md:mb-6">Recent Downloads</h3>
                <div id="recentDownloads" class="space-y-3"></div>
            </div>
        </div>

        <!-- Geo Analytics Tab -->
        <div id="geoanalyticsTab" class="tab-content">
            <h2 class="text-xl md:text-2xl font-bold text-gray-900 mb-4 md:mb-6">Geographic Analytics</h2>
            
            <!-- Geo Stats Cards -->
            <div class="grid grid-cols-2 md:grid-cols-4 gap-3 md:gap-6 mb-6">
                <div class="bg-gradient-to-br from-blue-500 to-blue-600 text-white rounded-lg md:rounded-xl p-4 md:p-6 shadow-md">
                    <div class="flex items-center justify-between mb-2">
                        <i class="ph-fill ph-users text-3xl opacity-80"></i>
                        <span class="text-xs font-semibold bg-white/20 px-2 py-1 rounded">Total</span>
                    </div>
                    <h3 class="text-2xl md:text-3xl font-bold" id="geoUniqueVisitors">0</h3>
                    <p class="text-xs md:text-sm opacity-90 mt-1">Unique Visitors</p>
                </div>
                <div class="bg-gradient-to-br from-green-500 to-green-600 text-white rounded-lg md:rounded-xl p-4 md:p-6 shadow-md">
                    <div class="flex items-center justify-between mb-2">
                        <i class="ph-fill ph-eye text-3xl opacity-80"></i>
                        <span class="text-xs font-semibold bg-white/20 px-2 py-1 rounded">All Time</span>
                    </div>
                    <h3 class="text-2xl md:text-3xl font-bold" id="geoTotalVisits">0</h3>
                    <p class="text-xs md:text-sm opacity-90 mt-1">Total Visits</p>
                </div>
                <div class="bg-gradient-to-br from-purple-500 to-purple-600 text-white rounded-lg md:rounded-xl p-4 md:p-6 shadow-md">
                    <div class="flex items-center justify-between mb-2">
                        <i class="ph-fill ph-user-plus text-3xl opacity-80"></i>
                        <span class="text-xs font-semibold bg-white/20 px-2 py-1 rounded">Today</span>
                    </div>
                    <h3 class="text-2xl md:text-3xl font-bold" id="geoNewToday">0</h3>
                    <p class="text-xs md:text-sm opacity-90 mt-1">New Visitors</p>
                </div>
                <div class="bg-gradient-to-br from-orange-500 to-orange-600 text-white rounded-lg md:rounded-xl p-4 md:p-6 shadow-md">
                    <div class="flex items-center justify-between mb-2">
                        <i class="ph-fill ph-globe text-3xl opacity-80"></i>
                        <span class="text-xs font-semibold bg-white/20 px-2 py-1 rounded">Active</span>
                    </div>
                    <h3 class="text-2xl md:text-3xl font-bold" id="geoCountries">0</h3>
                    <p class="text-xs md:text-sm opacity-90 mt-1">Countries</p>
                </div>
            </div>

            <!-- Visitors by Country -->
            <div class="bg-white rounded-lg md:rounded-xl p-4 md:p-6 border border-gray-100 shadow-sm mb-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-base md:text-lg font-bold text-gray-900">Visitors by Country</h3>
                    <span class="text-xs text-gray-500">Unique users from each country</span>
                </div>
                <div id="geoCountryList" class="space-y-3"></div>
            </div>

            <!-- Split view: Regions and Recent Visitors -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 md:gap-6 mb-6">
                <div class="bg-white rounded-lg md:rounded-xl p-4 md:p-6 border border-gray-100 shadow-sm">
                    <h3 class="text-base md:text-lg font-bold text-gray-900 mb-4">Visitors by Region/City</h3>
                    <div id="geoRegionList" class="space-y-3 max-h-96 overflow-y-auto"></div>
                </div>
                <div class="bg-white rounded-lg md:rounded-xl p-4 md:p-6 border border-gray-100 shadow-sm">
                    <h3 class="text-base md:text-lg font-bold text-gray-900 mb-4">Recent Unique Visitors</h3>
                    <div id="geoRecentVisitors" class="space-y-3 max-h-96 overflow-y-auto"></div>
                </div>
            </div>

            <!-- Last 30 Days Chart -->
            <div class="bg-white rounded-lg md:rounded-xl p-4 md:p-6 border border-gray-100 shadow-sm">
                <h3 class="text-base md:text-lg font-bold text-gray-900 mb-4">Visitor Trend (Last 30 Days)</h3>
                <canvas id="geoTrendChart" height="80"></canvas>
            </div>
        </div>
    </main>

    <!-- App Modal -->
    <div id="appModal" class="fixed inset-0 bg-black/50 z-[60] items-center justify-center p-4" style="display: none;">
        <div class="bg-white rounded-xl max-w-4xl w-full max-h-[90vh] overflow-y-auto">
            <div class="sticky top-0 bg-white border-b border-gray-200 px-4 md:px-6 py-4 flex justify-between items-center">
                <h3 id="appModalTitle" class="text-lg md:text-xl font-bold text-gray-900">Add App</h3>
                <button onclick="closeAppModal()" class="text-gray-500 hover:text-gray-700">
                    <i class="ph-bold ph-x text-2xl"></i>
                </button>
            </div>
            <form id="appForm" class="p-4 md:p-6 space-y-4">
                <input type="hidden" id="appId" value="0">
                <input type="hidden" id="appDownloads" value="0">
                <input type="hidden" id="appRating" value="0">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-2">App Name *</label>
                        <input type="text" id="appName" required class="w-full px-3 md:px-4 py-2 md:py-2.5 border border-gray-300 rounded-lg">
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-2">Package Name *</label>
                        <input type="text" id="appPackage" required class="w-full px-3 md:px-4 py-2 md:py-2.5 border border-gray-300 rounded-lg font-mono text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-2">Developer *</label>
                        <input type="text" id="appDeveloper" required class="w-full px-3 md:px-4 py-2 md:py-2.5 border border-gray-300 rounded-lg">
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-2">Category *</label>
                        <select id="appCategory" required class="w-full px-3 md:px-4 py-2 md:py-2.5 border border-gray-300 rounded-lg">
                            <option value="">Select...</option>
                            <option>Communication</option>
                            <option>Social</option>
                            <option>Photography</option>
                            <option>Tools</option>
                            <option>Action</option>
                            <option>Puzzle</option>
                            <option>Strategy</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-2">Size *</label>
                        <input type="text" id="appSize" required placeholder="98 MB" class="w-full px-3 md:px-4 py-2 md:py-2.5 border border-gray-300 rounded-lg">
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-2">Version *</label>
                        <input type="text" id="appVersion" required class="w-full px-3 md:px-4 py-2 md:py-2.5 border border-gray-300 rounded-lg">
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-sm font-bold text-gray-700 mb-2">App Icon *</label>
                        <div class="flex gap-2">
                            <input type="text" id="appIcon" required placeholder="Upload image or enter URL..." class="flex-1 px-3 md:px-4 py-2 md:py-2.5 border border-gray-300 rounded-lg">
                            <button type="button" onclick="showServerFilePicker('apps', 'appIcon', 'appIconPreview')" class="px-3 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition font-bold whitespace-nowrap flex items-center gap-1">
                                <i class="ph-bold ph-folder-open"></i> <span class="hidden md:inline">Server</span>
                            </button>
                            <label class="px-3 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition font-bold cursor-pointer flex items-center gap-1 whitespace-nowrap">
                                <i class="ph-bold ph-upload"></i> <span class="hidden md:inline">Upload</span>
                                <input type="file" id="appIconFile" accept="image/*" class="hidden" onchange="uploadImage(this, 'apps', 'appIcon', 'appIconPreview')">
                            </label>
                        </div>
                        <div id="appIconPreview" class="mt-2 hidden"></div>
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-sm font-bold text-gray-700 mb-2">APK File *</label>
                        <div class="flex gap-2">
                            <input type="text" id="appApk" required placeholder="Upload APK or enter URL..." class="flex-1 px-3 md:px-4 py-2 md:py-2.5 border border-gray-300 rounded-lg">
                            <button type="button" onclick="showServerFilePicker('apks', 'appApk')" class="px-3 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition font-bold whitespace-nowrap flex items-center gap-1">
                                <i class="ph-bold ph-folder-open"></i> <span class="hidden md:inline">Server</span>
                            </button>
                            <label class="px-3 py-2 bg-gradient-to-r from-blue-600 to-purple-600 text-white rounded-lg hover:from-blue-700 hover:to-purple-700 transition font-bold cursor-pointer flex items-center gap-1 whitespace-nowrap shadow-lg">
                                <i class="ph-bold ph-lightning"></i> <span class="hidden md:inline">Ultra-Fast</span>
                                <input type="file" id="appApkFile" accept=".apk" class="hidden" onchange="uploadAPKUltraFast(this, 'appApk')">
                            </label>
                        </div>
                        <div id="apkUploadProgress" class="mt-2 hidden">
                            <div class="flex items-center justify-between mb-1">
                                <span class="text-sm font-semibold text-gray-700" id="apkUploadStatus">Uploading...</span>
                                <span class="text-sm font-bold text-blue-600" id="apkUploadPercent">0%</span>
                            </div>
                            <div class="w-full bg-gray-200 rounded-full h-2.5">
                                <div id="apkUploadBar" class="bg-blue-600 h-2.5 rounded-full transition-all duration-300" style="width: 0%"></div>
                            </div>
                        </div>
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-sm font-bold text-gray-700 mb-2">Description</label>
                        <textarea id="appDescription" rows="3" class="w-full px-3 md:px-4 py-2 md:py-2.5 border border-gray-300 rounded-lg"></textarea>
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-sm font-bold text-gray-700 mb-2 flex items-center gap-2">
                            <i class="ph-fill ph-sparkle text-blue-600"></i>
                            What's New (Changelog)
                        </label>
                        <textarea id="appWhatsNew" rows="3" placeholder="Enter update notes or new features..." class="w-full px-3 md:px-4 py-2 md:py-2.5 border border-gray-300 rounded-lg"></textarea>
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-sm font-bold text-gray-700 mb-2 flex items-center gap-2">
                            <i class="ph-fill ph-lightning text-purple-600"></i>
                            Modified Features (MOD Info)
                        </label>
                        <textarea id="appModInfo" rows="4" placeholder="Enter each feature on a new line..." class="w-full px-3 md:px-4 py-2 md:py-2.5 border border-gray-300 rounded-lg"></textarea>
                        <p class="text-xs text-gray-500 mt-1">Enter one feature per line. They will be displayed as bullet points.</p>
                    </div>
                    
                    <!-- Technical Information Section -->
                    <div class="md:col-span-2 border-t pt-4 mt-2">
                        <h4 class="text-base font-bold text-gray-800 mb-3 flex items-center gap-2">
                            <i class="ph-fill ph-info text-blue-600"></i>
                            Technical Information
                        </h4>
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-2">Minimum Android Version</label>
                        <input type="text" id="appMinAndroid" placeholder="5.0" class="w-full px-3 md:px-4 py-2 md:py-2.5 border border-gray-300 rounded-lg">
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-2">Target Android Version</label>
                        <input type="text" id="appTargetAndroid" placeholder="Latest" class="w-full px-3 md:px-4 py-2 md:py-2.5 border border-gray-300 rounded-lg">
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-2">Minimum SDK</label>
                        <input type="number" id="appMinSdk" placeholder="21" class="w-full px-3 md:px-4 py-2 md:py-2.5 border border-gray-300 rounded-lg">
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-2">Target SDK</label>
                        <input type="number" id="appTargetSdk" placeholder="34" class="w-full px-3 md:px-4 py-2 md:py-2.5 border border-gray-300 rounded-lg">
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-sm font-bold text-gray-700 mb-2">CPU Architecture</label>
                        <input type="text" id="appCpuArch" placeholder="ARM, ARM64, x86" class="w-full px-3 md:px-4 py-2 md:py-2.5 border border-gray-300 rounded-lg">
                    </div>
                    
                    <!-- File Signatures Section -->
                    <div class="md:col-span-2 border-t pt-4 mt-2">
                        <h4 class="text-base font-bold text-gray-800 mb-3 flex items-center gap-2">
                            <i class="ph-fill ph-shield-check text-green-600"></i>
                            File Signatures (Optional but Recommended)
                        </h4>
                        <p class="text-xs text-gray-600 mb-3">Add cryptographic hashes to verify file integrity. Users can see these in app details page.</p>
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-sm font-bold text-gray-700 mb-2 flex items-center gap-2">
                            <i class="ph-fill ph-fingerprint text-green-600"></i>
                            SHA-256 Hash
                            <span class="text-xs bg-green-100 text-green-700 px-2 py-0.5 rounded font-normal">Recommended</span>
                        </label>
                        <input type="text" id="appSha256" placeholder="Enter 64-character SHA-256 hash..." class="w-full px-3 md:px-4 py-2 md:py-2.5 border border-gray-300 rounded-lg font-mono text-xs">
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-sm font-bold text-gray-700 mb-2 flex items-center gap-2">
                            <i class="ph-fill ph-key text-blue-600"></i>
                            SHA-1 Hash
                        </label>
                        <input type="text" id="appSha1" placeholder="Enter 40-character SHA-1 hash..." class="w-full px-3 md:px-4 py-2 md:py-2.5 border border-gray-300 rounded-lg font-mono text-xs">
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-sm font-bold text-gray-700 mb-2 flex items-center gap-2">
                            <i class="ph-fill ph-shield text-orange-600"></i>
                            MD5 Hash
                        </label>
                        <input type="text" id="appMd5" placeholder="Enter 32-character MD5 hash..." class="w-full px-3 md:px-4 py-2 md:py-2.5 border border-gray-300 rounded-lg font-mono text-xs">
                    </div>
                    
                    <div class="md:col-span-2 border-t pt-4 mt-2"></div>
                    <div>
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" id="appFeatured" class="w-4 h-4 text-green-600 rounded">
                            <span class="text-sm font-bold text-gray-700">Mark as Featured</span>
                        </label>
                    </div>
                    <div>
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" id="appActive" checked class="w-4 h-4 text-green-600 rounded">
                            <span class="text-sm font-bold text-gray-700">Active</span>
                        </label>
                    </div>
                </div>
                <div class="flex gap-3 pt-4 border-t border-gray-200">
                    <button type="submit" class="flex-1 px-4 py-2.5 bg-green-600 text-white rounded-lg hover:bg-green-700 transition font-bold">
                        Save App
                    </button>
                    <button type="button" onclick="closeAppModal()" class="px-4 py-2.5 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition font-bold">
                        Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Banner Modal -->
    <div id="bannerModal" class="fixed inset-0 bg-black/50 z-[60] items-center justify-center p-4" style="display: none;">
        <div class="bg-white rounded-xl max-w-2xl w-full max-h-[90vh] overflow-y-auto">
            <div class="sticky top-0 bg-white border-b border-gray-200 px-4 md:px-6 py-4 flex justify-between items-center">
                <h3 id="bannerModalTitle" class="text-lg md:text-xl font-bold text-gray-900">Add Banner</h3>
                <button onclick="closeBannerModal()" class="text-gray-500 hover:text-gray-700">
                    <i class="ph-bold ph-x text-2xl"></i>
                </button>
            </div>
            <form id="bannerForm" class="p-4 md:p-6 space-y-4">
                <input type="hidden" id="bannerId" value="0">
                <div>
                    <label class="block text-sm font-bold text-gray-700 mb-2">Banner Image *</label>
                    <div class="flex gap-2">
                        <input type="text" id="bannerImage" required placeholder="Upload image or enter URL..." class="flex-1 px-3 md:px-4 py-2 md:py-2.5 border border-gray-300 rounded-lg">
                        <button type="button" onclick="showServerFilePicker('banners', 'bannerImage', 'bannerImagePreview')" class="px-3 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition font-bold whitespace-nowrap flex items-center gap-1">
                            <i class="ph-bold ph-folder-open"></i> <span class="hidden md:inline">Server</span>
                        </button>
                        <label class="px-3 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition font-bold cursor-pointer flex items-center gap-1 whitespace-nowrap">
                            <i class="ph-bold ph-upload"></i> <span class="hidden md:inline">Upload</span>
                            <input type="file" id="bannerImageFile" accept="image/*" class="hidden" onchange="uploadImage(this, 'banners', 'bannerImage', 'bannerImagePreview')">
                        </label>
                    </div>
                    <div id="bannerImagePreview" class="mt-2 hidden">
                        <img src="" alt="Preview" class="w-full h-32 rounded-lg object-cover border border-gray-200">
                    </div>
                    <p class="text-xs text-gray-500 mt-1">Recommended: 1200x400px</p>
                </div>
                <div>
                    <label class="block text-sm font-bold text-gray-700 mb-2">Title</label>
                    <input type="text" id="bannerTitle" class="w-full px-3 md:px-4 py-2 md:py-2.5 border border-gray-300 rounded-lg">
                </div>
                <div>
                    <label class="block text-sm font-bold text-gray-700 mb-2">Subtitle</label>
                    <input type="text" id="bannerSubtitle" class="w-full px-3 md:px-4 py-2 md:py-2.5 border border-gray-300 rounded-lg">
                </div>
                <div>
                    <label class="block text-sm font-bold text-gray-700 mb-2">Link URL</label>
                    <input type="text" id="bannerLink" placeholder="#" class="w-full px-3 md:px-4 py-2 md:py-2.5 border border-gray-300 rounded-lg">
                </div>
                <div>
                    <label class="block text-sm font-bold text-gray-700 mb-2">Banner Type *</label>
                    <select id="bannerType" required class="w-full px-3 md:px-4 py-2 md:py-2.5 border border-gray-300 rounded-lg">
                        <option value="hero">Hero Banner (Main Slider)</option>
                        <option value="content">Content Banner (Announcement)</option>
                    </select>
                    <p class="text-xs text-gray-500 mt-1">Hero banners appear in the main slider, content banners in the announcement section</p>
                </div>
                <div>
                    <label class="block text-sm font-bold text-gray-700 mb-2">Order (lower = first)</label>
                    <input type="number" id="bannerOrder" value="0" class="w-full px-3 md:px-4 py-2 md:py-2.5 border border-gray-300 rounded-lg">
                </div>
                <div>
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" id="bannerActive" checked class="w-4 h-4 text-green-600 rounded">
                        <span class="text-sm font-bold text-gray-700">Active</span>
                    </label>
                </div>
                <div class="flex gap-3 pt-4 border-t border-gray-200">
                    <button type="submit" class="flex-1 px-4 py-2.5 bg-green-600 text-white rounded-lg hover:bg-green-700 transition font-bold">
                        Save Banner
                    </button>
                    <button type="button" onclick="closeBannerModal()" class="px-4 py-2.5 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition font-bold">
                        Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- User Modal -->
    <?php if (isAdmin()): ?>
    <div id="userModal" class="fixed inset-0 bg-black/50 z-[60] items-center justify-center p-4" style="display: none;">
        <div class="bg-white rounded-xl max-w-lg w-full max-h-[90vh] overflow-y-auto">
            <div class="sticky top-0 bg-white border-b border-gray-200 px-4 md:px-6 py-4 flex justify-between items-center">
                <h3 id="userModalTitle" class="text-lg md:text-xl font-bold text-gray-900">Add User</h3>
                <button onclick="closeUserModal()" class="text-gray-500 hover:text-gray-700">
                    <i class="ph-bold ph-x text-2xl"></i>
                </button>
            </div>
            <form id="userForm" class="p-4 md:p-6 space-y-4">
                <input type="hidden" id="userId" value="0">
                <div>
                    <label class="block text-sm font-bold text-gray-700 mb-2">Name *</label>
                    <input type="text" id="userName" required class="w-full px-3 md:px-4 py-2 md:py-2.5 border border-gray-300 rounded-lg">
                </div>
                <div>
                    <label class="block text-sm font-bold text-gray-700 mb-2">Email *</label>
                    <input type="email" id="userEmail" required class="w-full px-3 md:px-4 py-2 md:py-2.5 border border-gray-300 rounded-lg">
                </div>
                <div>
                    <label class="block text-sm font-bold text-gray-700 mb-2">Password <span id="passwordHint" class="font-normal text-gray-500">(Leave empty to keep current)</span></label>
                    <input type="password" id="userPassword" class="w-full px-3 md:px-4 py-2 md:py-2.5 border border-gray-300 rounded-lg">
                </div>
                <div>
                    <label class="block text-sm font-bold text-gray-700 mb-2">Role *</label>
                    <select id="userRole" required class="w-full px-3 md:px-4 py-2 md:py-2.5 border border-gray-300 rounded-lg">
                        <option value="user">User</option>
                        <option value="moderator">Moderator</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>
                <div>
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" id="userActive" checked class="w-4 h-4 text-green-600 rounded">
                        <span class="text-sm font-bold text-gray-700">Active</span>
                    </label>
                </div>
                <div class="flex gap-3 pt-4 border-t border-gray-200">
                    <button type="submit" class="flex-1 px-4 py-2.5 bg-green-600 text-white rounded-lg hover:bg-green-700 transition font-bold">
                        Save User
                    </button>
                    <button type="button" onclick="closeUserModal()" class="px-4 py-2.5 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition font-bold">
                        Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Custom Confirm Dialog -->
    <div id="confirmDialog" class="fixed inset-0 bg-black/50 z-[70] items-center justify-center p-4" style="display: none;">
        <div class="bg-white rounded-xl max-w-md w-full p-6 shadow-2xl animate-fade-in-up">
            <div class="flex items-center gap-3 mb-4">
                <div class="w-12 h-12 rounded-full bg-red-100 flex items-center justify-center flex-shrink-0">
                    <i class="ph-bold ph-warning text-red-600 text-2xl"></i>
                </div>
                <h3 id="confirmTitle" class="text-lg font-bold text-gray-900">Confirm Action</h3>
            </div>
            <p id="confirmMessage" class="text-gray-600 mb-6">Are you sure you want to proceed?</p>
            <div class="flex gap-3">
                <button id="confirmCancel" class="flex-1 px-4 py-2.5 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition font-bold">
                    Cancel
                </button>
                <button id="confirmOk" class="flex-1 px-4 py-2.5 bg-red-600 text-white rounded-lg hover:bg-red-700 transition font-bold">
                    Confirm
                </button>
            </div>
        </div>

        <!-- File Manager Tab -->
        <div id="filesTab" class="tab-content">
            <h2 class="text-xl md:text-2xl font-bold text-gray-900 mb-4 md:mb-6">File Manager</h2>
            
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
                <div class="bg-gradient-to-br from-blue-500 to-blue-600 rounded-xl p-6 text-white">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm opacity-80 mb-1">Total Files</p>
                            <p class="text-3xl font-bold" id="totalFilesCount">0</p>
                        </div>
                        <i class="ph-bold ph-files text-5xl opacity-30"></i>
                    </div>
                </div>
                
                <div class="bg-gradient-to-br from-green-500 to-green-600 rounded-xl p-6 text-white">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm opacity-80 mb-1">Uploads Size</p>
                            <p class="text-3xl font-bold" id="uploadsSizeCount">0 MB</p>
                        </div>
                        <i class="ph-bold ph-hard-drives text-5xl opacity-30"></i>
                    </div>
                </div>
                
                <div class="bg-gradient-to-br from-purple-500 to-purple-600 rounded-xl p-6 text-white">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm opacity-80 mb-1">Server Storage</p>
                            <p class="text-2xl font-bold" id="serverStorageCount">0 GB</p>
                            <p class="text-xs opacity-80 mt-1" id="storagePercentage">0% used</p>
                        </div>
                        <i class="ph-bold ph-database text-5xl opacity-30"></i>
                    </div>
                </div>
            </div>
            
            <!-- Storage Progress Bar -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 mb-6">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-sm font-semibold text-gray-700">Server Storage Usage</span>
                    <span class="text-sm text-gray-600" id="storageUsageText">0 GB / 0 GB</span>
                </div>
                <div class="w-full bg-gray-200 rounded-full h-4 overflow-hidden">
                    <div id="storageProgressBar" class="bg-gradient-to-r from-green-500 to-blue-500 h-4 rounded-full transition-all duration-500" style="width: 0%"></div>
                </div>
                <div class="flex items-center justify-between mt-2 text-xs text-gray-500">
                    <span id="freeSpaceText">0 GB free</span>
                    <span id="uploadsUsageText">Uploads: 0 MB</span>
                </div>
            </div>

            <!-- File Types Filter -->
            <div class="border-b border-gray-200 mb-6">
                <div class="flex gap-4 overflow-x-auto">
                    <button onclick="filterFiles('all')" class="file-filter-btn px-4 py-2 border-b-2 border-blue-500 font-semibold text-sm">
                        All Files
                    </button>
                    <button onclick="filterFiles('apps')" class="file-filter-btn px-4 py-2 border-b-2 border-transparent hover:border-gray-300 font-semibold text-sm">
                        App Icons
                    </button>
                    <button onclick="filterFiles('apks')" class="file-filter-btn px-4 py-2 border-b-2 border-transparent hover:border-gray-300 font-semibold text-sm">
                        APK Files
                    </button>
                    <button onclick="filterFiles('banners')" class="file-filter-btn px-4 py-2 border-b-2 border-transparent hover:border-gray-300 font-semibold text-sm">
                        Banners
                    </button>
                </div>
            </div>

            <!-- Files List -->
            <div id="filesListContainer">
                <div class="text-center py-8 text-gray-500">
                    <i class="ph-bold ph-folder text-5xl mb-2"></i>
                    <p>Loading files...</p>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Confirm Dialog -->
    <div id="confirmDialog" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 100; align-items: center; justify-content: center;">
        <div style="background: white; padding: 24px; border-radius: 12px; max-width: 400px; margin: 20px;">
            <h3 id="confirmTitle" style="font-size: 18px; font-weight: bold; margin-bottom: 12px;"></h3>
            <p id="confirmMessage" style="color: #666; margin-bottom: 20px;"></p>
            <div style="display: flex; gap: 12px;">
                <button id="confirmOk" style="flex: 1; padding: 10px; background: #dc2626; color: white; border: none; border-radius: 8px; font-weight: bold; cursor: pointer;">Confirm</button>
                <button id="confirmCancel" style="flex: 1; padding: 10px; background: #e5e7eb; color: #374151; border: none; border-radius: 8px; font-weight: bold; cursor: pointer;">Cancel</button>
            </div>
        </div>
    </div>

    <!-- Include Ultra-Fast Uploader Engine -->
    <script src="../includes/ultrafast-uploader.js?v=<?php echo time(); ?>" onerror="console.error('Failed to load ultrafast-uploader.js');"></script>
    <script src="../includes/admin-functions.js?v=<?php echo time(); ?>" onerror="console.error('Failed to load admin-functions.js'); document.body.innerHTML='<div style=&quot;text-align:center;padding:50px;&quot;><h2>Script Loading Error</h2><p>Admin panel scripts failed to load. Please check:</p><ul style=&quot;text-align:left;max-width:400px;margin:20px auto;&quot;><li>Server configuration</li><li>.htaccess rules</li><li>File permissions</li></ul><a href=&quot;login.php&quot; style=&quot;color:#2563eb;&quot;>Back to Login</a></div>';"></script>
    <script>
        // Check if main functions are loaded
        if (typeof initDashboard === 'undefined' || typeof switchTab === 'undefined') {
            console.error('Critical functions not loaded. Attempting delayed initialization...');
            setTimeout(function() {
                if (typeof initDashboard === 'undefined') {
                    alert('Admin panel scripts failed to load. Please refresh the page or contact support.');
                } else {
                    initDashboard();
                }
            }, 1000);
        } else {
            document.addEventListener('DOMContentLoaded', () => {
                initDashboard();
            });
        }
    </script>
</body>
</html>
