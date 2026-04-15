<footer class="bg-gray-900 text-white pt-12 pb-8 mt-12">
    <div class="max-w-7xl mx-auto px-4">
        <!-- Search Section in Footer -->
        <div class="mb-10">
            <div class="max-w-2xl mx-auto">
                <h3 class="text-center text-xl font-bold mb-4 flex items-center justify-center gap-2">
                    <i class="ph-bold ph-magnifying-glass"></i> Quick Search
                </h3>
                <div class="relative">
                    <input type="text" id="footerSearch" placeholder="Search for apps, games, developers..." 
                        class="w-full pl-12 pr-4 py-3 rounded-xl bg-gray-800 border border-gray-700 text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-transparent transition">
                    <i class="ph-bold ph-magnifying-glass absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 text-xl"></i>
                </div>
            </div>
        </div>
        
        <div class="grid grid-cols-1 md:grid-cols-4 gap-8 mb-8 border-t border-gray-800 pt-8">
            <div class="col-span-1">
                <div class="flex items-center gap-2 mb-4">
                    <img src="../site_logo.jpg" alt="AlveeMods" class="w-10 h-10 rounded-lg shadow-lg border border-gray-700 object-cover bg-black p-1">
                    <span class="text-xl font-bold">Alvee<span class="text-green-500">Mods</span></span>
                </div>
                <p class="text-sm text-gray-400 leading-relaxed mb-4">
                    Your trusted source for safe and verified Android APK downloads. Access thousands of apps and games.
                </p>
                <div class="flex gap-3">
                    <a href="#" class="w-9 h-9 rounded-full bg-gray-800 hover:bg-blue-600 flex items-center justify-center transition"><i class="ph-fill ph-facebook-logo text-lg"></i></a>
                    <a href="#" class="w-9 h-9 rounded-full bg-gray-800 hover:bg-sky-500 flex items-center justify-center transition"><i class="ph-fill ph-telegram-logo text-lg"></i></a>
                    <a href="#" class="w-9 h-9 rounded-full bg-gray-800 hover:bg-gray-700 flex items-center justify-center transition"><i class="ph-fill ph-x-logo text-lg"></i></a>
                    <a href="#" class="w-9 h-9 rounded-full bg-gray-800 hover:bg-red-600 flex items-center justify-center transition"><i class="ph-fill ph-youtube-logo text-lg"></i></a>
                </div>
            </div>

            <div>
                <h4 class="font-bold text-white mb-4 uppercase tracking-wider text-sm">Popular Categories</h4>
                <ul class="space-y-2 text-sm text-gray-400">
                    <li><a href="index.php" onclick="setTimeout(() => filterCategory('Communication'), 100)" class="hover:text-green-500 transition flex items-center gap-2"><i class="ph-bold ph-chat-circle text-xs"></i> Communication</a></li>
                    <li><a href="index.php" onclick="setTimeout(() => filterCategory('Social'), 100)" class="hover:text-green-500 transition flex items-center gap-2"><i class="ph-bold ph-users text-xs"></i> Social</a></li>
                    <li><a href="index.php" onclick="setTimeout(() => filterCategory('Photography'), 100)" class="hover:text-green-500 transition flex items-center gap-2"><i class="ph-bold ph-camera text-xs"></i> Photography</a></li>
                    <li><a href="index.php" onclick="setTimeout(() => filterCategory('Tools'), 100)" class="hover:text-green-500 transition flex items-center gap-2"><i class="ph-bold ph-wrench text-xs"></i> Tools</a></li>
                    <li><a href="index.php" onclick="setTimeout(() => filterCategory('Action'), 100)" class="hover:text-green-500 transition flex items-center gap-2"><i class="ph-bold ph-game-controller text-xs"></i> Action Games</a></li>
                    <li><a href="index.php" onclick="setTimeout(() => filterCategory('Puzzle'), 100)" class="hover:text-green-500 transition flex items-center gap-2"><i class="ph-bold ph-puzzle-piece text-xs"></i> Puzzle Games</a></li>
                </ul>
            </div>

            <div>
                <h4 class="font-bold text-white mb-4 uppercase tracking-wider text-sm">Quick Links</h4>
                <ul class="space-y-2 text-sm text-gray-400">
                    <li><a href="index.php" class="hover:text-green-500 transition flex items-center gap-2"><i class="ph-bold ph-house text-xs"></i> Home</a></li>
                    <li><a href="legal.php?page=about" class="hover:text-green-500 transition flex items-center gap-2"><i class="ph-bold ph-info text-xs"></i> About Us</a></li>
                    <li><a href="legal.php?page=contact" class="hover:text-green-500 transition flex items-center gap-2"><i class="ph-bold ph-envelope text-xs"></i> Contact Us</a></li>
                    <li><a href="legal.php?page=privacy" class="hover:text-green-500 transition flex items-center gap-2"><i class="ph-bold ph-shield-check text-xs"></i> Privacy Policy</a></li>
                    <li><a href="legal.php?page=terms" class="hover:text-green-500 transition flex items-center gap-2"><i class="ph-bold ph-scroll text-xs"></i> Terms of Service</a></li>
                    <li><a href="legal.php?page=dmca" class="hover:text-red-400 transition flex items-center gap-2"><i class="ph-bold ph-copyright text-xs"></i> DMCA</a></li>
                </ul>
            </div>

            <div>
                <h4 class="font-bold text-white mb-4 uppercase tracking-wider text-sm">Trust & Safety</h4>
                <div class="space-y-3">
                    <div class="bg-gray-800 border border-gray-700 p-3 rounded-lg">
                        <div class="flex items-center gap-2 text-green-500 font-bold text-xs mb-1">
                            <i class="ph-fill ph-shield-check text-lg"></i> Verified Safe
                        </div>
                        <p class="text-[10px] text-gray-400 leading-tight">All APKs scanned for malware</p>
                    </div>
                    <div class="bg-gray-800 border border-gray-700 p-3 rounded-lg">
                        <div class="flex items-center gap-2 text-blue-500 font-bold text-xs mb-1">
                            <i class="ph-fill ph-lightning text-lg"></i> Fast Downloads
                        </div>
                        <p class="text-[10px] text-gray-400 leading-tight">Optimized CDN servers</p>
                    </div>
                    <div class="bg-gray-800 border border-gray-700 p-3 rounded-lg">
                        <div class="flex items-center gap-2 text-purple-500 font-bold text-xs mb-1">
                            <i class="ph-fill ph-globe text-lg"></i> No Geo-Blocks
                        </div>
                        <p class="text-[10px] text-gray-400 leading-tight">Access any region apps</p>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="border-t border-gray-800 pt-6 flex flex-col md:flex-row justify-between items-center gap-4">
            <p class="text-xs text-gray-500">&copy; 2025 AlveeMods. All rights reserved.</p>
            <div class="flex items-center gap-4 text-xs text-gray-500">
                <span>Made with <i class="ph-fill ph-heart text-red-500"></i> for Android users</span>
                <span class="hidden md:inline">|</span>
                <span class="text-gray-400">Android™ is a trademark of Google LLC</span>
            </div>
        </div>
    </div>
</footer>
