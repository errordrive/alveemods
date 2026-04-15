// Admin dashboard helper functions
let currentTab = 'overview';
let categoryChartInstance = null;

// Check browser compatibility
function checkBrowserCompatibility() {
    const required = {
        'FormData': typeof FormData !== 'undefined',
        'fetch': typeof fetch !== 'undefined',
        'Promise': typeof Promise !== 'undefined',
        'URLSearchParams': typeof URLSearchParams !== 'undefined'
    };
    
    const missing = Object.keys(required).filter(key => !required[key]);
    
    if (missing.length > 0) {
        console.error('Missing browser features:', missing);
        alert('Your browser is not fully compatible. Please update your browser or try a different one. Missing features: ' + missing.join(', '));
        return false;
    }
    
    return true;
}

function initDashboard() {
    console.log('Initializing dashboard...');
    
    // Check browser compatibility first
    if (!checkBrowserCompatibility()) {
        return;
    }
    
    // Add touch event support for mobile devices
    document.body.style.cursor = 'default';
    document.body.style.touchAction = 'manipulation'; // Prevent zoom on double-tap
    
    // Setup form submission handlers (remove inline handlers for better compatibility)
    const appForm = document.getElementById('appForm');
    if (appForm) {
        // Remove any existing listeners first
        const newAppForm = appForm.cloneNode(true);
        appForm.parentNode.replaceChild(newAppForm, appForm);
        
        newAppForm.addEventListener('submit', function(e) {
            e.preventDefault();
            e.stopPropagation();
            saveApp(e);
            return false;
        }, { passive: false });
    }
    
    const bannerForm = document.getElementById('bannerForm');
    if (bannerForm) {
        // Remove any existing listeners first
        const newBannerForm = bannerForm.cloneNode(true);
        bannerForm.parentNode.replaceChild(newBannerForm, bannerForm);
        
        newBannerForm.addEventListener('submit', function(e) {
            e.preventDefault();
            e.stopPropagation();
            saveBanner(e);
            return false;
        }, { passive: false });
    }
    
    const userForm = document.getElementById('userForm');
    if (userForm) {
        // Remove any existing listeners first
        const newUserForm = userForm.cloneNode(true);
        userForm.parentNode.replaceChild(newUserForm, userForm);
        
        newUserForm.addEventListener('submit', function(e) {
            e.preventDefault();
            e.stopPropagation();
            saveUser(e);
            return false;
        }, { passive: false });
    }
    
    // Setup modal backdrop close handlers
    ['appModal', 'bannerModal', 'userModal'].forEach(modalId => {
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.addEventListener('click', (e) => {
                if (e.target === modal) {
                    if (modalId === 'appModal') closeAppModal();
                    else if (modalId === 'bannerModal') closeBannerModal();
                    else if (modalId === 'userModal') closeUserModal();
                }
            });
        }
    });
    
    // Setup heartbeat to keep session alive
    setupSessionHeartbeat();
    
    // Add visibility change handler to refresh session when tab becomes visible
    document.addEventListener('visibilitychange', function() {
        if (!document.hidden) {
            console.log('Tab became visible, checking session...');
            checkSessionStatus();
        }
    });
    
    // Check URL parameter for tab
    const urlParams = new URLSearchParams(window.location.search);
    const tabParam = urlParams.get('tab');
    const initialTab = tabParam || 'overview';
    
    console.log('Loading initial tab:', initialTab);
    switchTab(initialTab);
}

function switchTab(tab) {
    currentTab = tab;
    
    // Hide all tab contents
    document.querySelectorAll('.tab-content').forEach(el => {
        el.classList.remove('active');
        el.style.display = 'none';
    });
    
    // Show target tab with proper ID format
    const target = document.getElementById(`${tab}Tab`);
    
    if (target) {
        target.classList.add('active');
        target.style.display = 'block';
    }

    // Update tab button styles
    document.querySelectorAll('.tab-btn').forEach(btn => {
        if (btn.dataset.tab === tab) {
            btn.classList.add('border-green-600', 'text-green-600');
            btn.classList.remove('border-transparent', 'text-gray-600');
        } else {
            btn.classList.remove('border-green-600', 'text-green-600');
            btn.classList.add('border-transparent', 'text-gray-600');
        }
    });

    // Load tab-specific content
    if (tab === 'apps') loadApps();
    else if (tab === 'banners') loadBanners();
    else if (tab === 'users') loadUsers();
    else if (tab === 'analytics') loadAnalytics();
    else if (tab === 'geoanalytics') loadGeoAnalytics();
    else if (tab === 'files') loadFiles();
    else if (tab === 'files') loadFileManager();
    else if (tab === 'overview') loadOverview();
}

function toggleMobileMenu() {
    const tabsBar = document.querySelector('.bg-white.border-b');
    if (tabsBar) {
        tabsBar.classList.toggle('hidden');
        if (!tabsBar.classList.contains('hidden')) {
            setTimeout(() => tabsBar.classList.add('hidden'), 4000);
        }
    }
}

function showToast(message, type = 'success') {
    const container = document.getElementById('toastContainer');
    if (!container) return;
    const colors = { success: 'bg-green-600', error: 'bg-red-600', info: 'bg-blue-600' };
    const toast = document.createElement('div');
    toast.className = `${colors[type] || colors.success} text-white px-4 py-3 rounded-lg shadow-lg flex items-center gap-3 min-w-[250px] md:min-w-[300px] transform transition-all duration-300 opacity-0 translate-x-full`;
    toast.innerHTML = `<span class="flex-1 font-bold text-sm md:text-base">${message}</span>`;
    container.appendChild(toast);
    requestAnimationFrame(() => toast.classList.remove('opacity-0', 'translate-x-full'));
    
    // Error messages show for 5 seconds, others for 3 seconds
    const duration = type === 'error' ? 5000 : 3000;
    
    setTimeout(() => {
        toast.classList.add('opacity-0', 'translate-x-full');
        setTimeout(() => toast.remove(), 300);
    }, duration);
}

// Custom confirm dialog
function showConfirm(title, message) {
    return new Promise((resolve) => {
        const dialog = document.getElementById('confirmDialog');
        const titleEl = document.getElementById('confirmTitle');
        const messageEl = document.getElementById('confirmMessage');
        const okBtn = document.getElementById('confirmOk');
        const cancelBtn = document.getElementById('confirmCancel');
        
        if (!dialog) {
            resolve(window.confirm(message));
            return;
        }
        
        titleEl.textContent = title;
        messageEl.textContent = message;
        dialog.style.display = 'flex';
        
        const handleOk = () => {
            dialog.style.display = 'none';
            cleanup();
            resolve(true);
        };
        
        const handleCancel = () => {
            dialog.style.display = 'none';
            cleanup();
            resolve(false);
        };
        
        const cleanup = () => {
            okBtn.removeEventListener('click', handleOk);
            cancelBtn.removeEventListener('click', handleCancel);
        };
        
        okBtn.addEventListener('click', handleOk);
        cancelBtn.addEventListener('click', handleCancel);
    });
}

async function fetchJson(url, options = {}) {
    try {
        const res = await fetch(url, { 
            credentials: 'same-origin',
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            },
            ...options 
        });
        
        // Check for session timeout (401 unauthorized)
        if (res.status === 401) {
            showToast('Session expired. Redirecting to login...', 'error');
            setTimeout(() => {
                window.location.href = 'login.php';
            }, 2000);
            throw new Error('Session expired');
        }
        
        let data;
        try {
            data = await res.json();
        } catch (err) {
            console.error('Failed to parse JSON:', err);
            throw new Error('Server response could not be parsed');
        }
        
        if (!res.ok || data.success === false) {
            throw new Error(data.message || data.error || 'Request failed');
        }
        return data.data !== undefined ? data.data : data;
    } catch (err) {
        console.error('fetchJson error:', err);
        throw err;
    }
}

// Session heartbeat to keep session alive on mobile devices
function setupSessionHeartbeat() {
    // Ping server every 5 minutes to keep session alive
    setInterval(async () => {
        try {
            await fetch('../api/get-stats.php', {
                method: 'GET',
                credentials: 'same-origin',
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            console.log('Session heartbeat sent');
        } catch (err) {
            console.warn('Session heartbeat failed:', err);
        }
    }, 5 * 60 * 1000); // 5 minutes
}

// Check session status - especially useful when tab becomes visible again
async function checkSessionStatus() {
    try {
        const response = await fetch('../api/get-stats.php', {
            method: 'GET',
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });
        
        if (response.status === 401) {
            showToast('Session expired. Please login again.', 'error');
            setTimeout(() => {
                window.location.href = 'login.php';
            }, 2000);
        }
    } catch (err) {
        console.warn('Session check failed:', err);
    }
}

// Image Upload Function
async function uploadImage(fileInput, type, targetInputId, previewId) {
    const file = fileInput.files[0];
    if (!file) {
        console.log('No file selected');
        return;
    }

    console.log('Upload started:', { fileName: file.name, fileSize: file.size, type });

    // Validate file type
    const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp', 'image/gif'];
    if (!allowedTypes.includes(file.type)) {
        showToast('Please select a valid image file (JPG, PNG, WEBP, or GIF)', 'error');
        fileInput.value = '';
        return;
    }

    // Validate file size (5MB max)
    const maxSize = 5 * 1024 * 1024; // 5MB
    if (file.size > maxSize) {
        showToast('Image file is too large. Maximum size is 5MB', 'error');
        fileInput.value = '';
        return;
    }

    // Show loading toast
    showToast('Uploading image...', 'info');

    try {
        const formData = new FormData();
        formData.append('image', file);
        formData.append('type', type);

        console.log('Sending upload request to: ../api/upload-image.php');

        const response = await fetch('../api/upload-image.php', {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: formData
        });

        console.log('Response status:', response.status);
        
        // Check for session timeout
        if (response.status === 401) {
            showToast('Session expired. Please login again.', 'error');
            setTimeout(() => window.location.href = 'login.php', 2000);
            return;
        }
        
        let data;
        try {
            data = await response.json();
        } catch (parseErr) {
            console.error('Failed to parse response:', parseErr);
            throw new Error('Server returned invalid response');
        }
        
        console.log('Response data:', data);

        if (!response.ok || !data.success) {
            throw new Error(data.error || data.message || 'Upload failed');
        }

        // Update the URL input with the uploaded image path
        const targetInput = document.getElementById(targetInputId);
        if (targetInput) {
            targetInput.value = data.url; // Use relative path without ../
            targetInput.dataset.uploadedFile = data.url; // Store for deletion
            console.log('Updated input value to:', data.url);
        }

        // Show preview
        const preview = document.getElementById(previewId);
        if (preview) {
            const img = preview.querySelector('img');
            if (img) {
                // Handle subdomain access with absolute URLs
                let imageUrl = data.url;
                const isSubdomain = window.location.hostname.includes('admin.');
                if (isSubdomain) {
                    const mainDomain = window.location.hostname.replace('admin.', '');
                    if (!imageUrl.startsWith('/')) imageUrl = '/' + imageUrl;
                    imageUrl = 'https://' + mainDomain + imageUrl;
                } else {
                    imageUrl = '../' + imageUrl;
                }
                img.src = imageUrl;
                preview.classList.remove('hidden');
            }
        }

        showToast('Image uploaded successfully!', 'success');
    } catch (err) {
        console.error('Upload error:', err);
        showToast('Failed to upload image: ' + err.message, 'error');
        fileInput.value = '';
    }
}

// APK Upload Function with Progress Bar - Supports chunked uploads for large files
async function uploadAPK(fileInput, targetInputId) {
    const file = fileInput.files[0];
    if (!file) {
        showToast('No file selected', 'error');
        return;
    }

    console.log('Starting APK upload:', file.name, 'Size:', (file.size / 1024 / 1024).toFixed(2) + 'MB');

    // Validate file type
    if (!file.name.toLowerCase().endsWith('.apk')) {
        showToast('Please select a valid APK file', 'error');
        fileInput.value = '';
        return;
    }

    // Validate file size (500MB max)
    const maxSize = 500 * 1024 * 1024; // 500MB
    if (file.size > maxSize) {
        showToast('APK file is too large. Maximum size is 500MB', 'error');
        fileInput.value = '';
        return;
    }

    const progressContainer = document.getElementById('apkUploadProgress');
    const progressBar = document.getElementById('apkUploadBar');
    const progressPercent = document.getElementById('apkUploadPercent');
    const progressStatus = document.getElementById('apkUploadStatus');

    // Show progress UI
    if (progressContainer) {
        progressContainer.classList.remove('hidden');
        progressBar.style.width = '0%';
        progressPercent.textContent = '0%';
        progressStatus.textContent = 'Preparing upload...';
    }

    try {
        // Always use chunked upload for APK files (2MB chunks for maximum compatibility)
        const chunkSize = 2 * 1024 * 1024; // 2MB chunks - works with any proxy
        
        console.log('Using chunked upload (2MB chunks for maximum reliability)');
        const result = await uploadFileInChunks(file, chunkSize, progressBar, progressPercent, progressStatus);
        handleUploadSuccess(result, targetInputId, progressStatus, progressBar);

    } catch (error) {
        console.error('Upload error:', error);
        showToast('Failed to upload APK: ' + error.message, 'error');
        fileInput.value = '';
        
        if (progressContainer) {
            progressContainer.classList.add('hidden');
        }
    }
}

// Standard upload for smaller files
async function uploadFileStandard(file, progressBar, progressPercent, progressStatus) {
    const formData = new FormData();
    formData.append('file', file);

    return new Promise((resolve, reject) => {
        const xhr = new XMLHttpRequest();

        xhr.upload.addEventListener('progress', (e) => {
            if (e.lengthComputable) {
                const percent = Math.round((e.loaded / e.total) * 100);
                const uploadedMB = (e.loaded / 1024 / 1024).toFixed(2);
                const totalMB = (e.total / 1024 / 1024).toFixed(2);
                
                if (progressBar) progressBar.style.width = percent + '%';
                if (progressPercent) progressPercent.textContent = percent + '%';
                if (progressStatus) {
                    progressStatus.textContent = `Uploading: ${uploadedMB}MB / ${totalMB}MB`;
                }
            }
        });

        xhr.addEventListener('load', () => {
            if (xhr.status >= 200 && xhr.status < 300) {
                try {
                    const data = JSON.parse(xhr.responseText);
                    if (data.success) {
                        resolve(data);
                    } else {
                        reject(new Error(data.message || 'Upload failed'));
                    }
                } catch (e) {
                    reject(new Error('Invalid server response'));
                }
            } else {
                reject(new Error(`Upload failed with status ${xhr.status}`));
            }
        });

        xhr.addEventListener('error', () => reject(new Error('Network error')));
        xhr.timeout = 600000;
        xhr.addEventListener('timeout', () => reject(new Error('Upload timed out')));

        xhr.open('POST', '../api/upload-file.php', true);
        xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
        xhr.send(formData);
    });
}

// Cleanup orphaned chunks
async function cleanupChunks(fileIdentifier) {
    try {
        const formData = new FormData();
        formData.append('file_identifier', fileIdentifier);
        await fetch('../api/cleanup-chunks.php', {
            method: 'POST',
            credentials: 'same-origin',
            body: formData
        });
        console.log('Cleaned up orphaned chunks for:', fileIdentifier);
    } catch (error) {
        console.warn('Failed to cleanup chunks:', error.message);
    }
}

// Chunked upload for large files (bypasses proxy limits)
async function uploadFileInChunks(file, chunkSize, progressBar, progressPercent, progressStatus) {
    const totalChunks = Math.ceil(file.size / chunkSize);
    const fileIdentifier = Date.now() + '_' + Math.random().toString(36).substring(7);
    
    console.log(`Uploading ${totalChunks} chunks of ${(chunkSize / 1024 / 1024).toFixed(2)}MB each`);
    
    let uploadedChunks = 0;
    
    for (let chunkIndex = 0; chunkIndex < totalChunks; chunkIndex++) {
        const start = chunkIndex * chunkSize;
        const end = Math.min(start + chunkSize, file.size);
        const chunk = file.slice(start, end);
        
        const formData = new FormData();
        formData.append('chunk', chunk);
        formData.append('chunkIndex', chunkIndex);
        formData.append('totalChunks', totalChunks);
        formData.append('fileName', file.name);
        formData.append('fileIdentifier', fileIdentifier);
        
        // Retry logic for failed chunks
        let retryCount = 0;
        const maxRetries = 3;
        let success = false;
        
        while (!success && retryCount < maxRetries) {
            try {
                const response = await fetch('../api/upload-chunked.php', {
                    method: 'POST',
                    credentials: 'same-origin',
                    body: formData
                });
                
                if (!response.ok) {
                    throw new Error(`HTTP ${response.status}`);
                }
                
                const data = await response.json();
                
                if (!data.success) {
                    throw new Error(data.message || 'Chunk upload failed');
                }
                
                success = true;
                uploadedChunks++;
                
                // Update progress
                const overallProgress = Math.round((uploadedChunks / totalChunks) * 100);
                if (progressBar) progressBar.style.width = overallProgress + '%';
                if (progressPercent) progressPercent.textContent = overallProgress + '%';
                if (progressStatus) {
                    const uploadedMB = (uploadedChunks * chunkSize / 1024 / 1024).toFixed(2);
                    const totalMB = (file.size / 1024 / 1024).toFixed(2);
                    progressStatus.textContent = `Chunk ${uploadedChunks}/${totalChunks} - ${uploadedMB}MB / ${totalMB}MB`;
                }
                
                // If this was the last chunk, return the complete result
                if (data.complete) {
                    console.log('All chunks uploaded successfully');
                    return data;
                }
                
            } catch (error) {
                retryCount++;
                console.warn(`Chunk ${chunkIndex} failed (attempt ${retryCount}/${maxRetries}):`, error.message);
                
                if (retryCount >= maxRetries) {
                    // Cleanup orphaned chunks before throwing error
                    await cleanupChunks(fileIdentifier);
                    throw new Error(`Failed to upload chunk ${chunkIndex + 1} after ${maxRetries} attempts`);
                }
                
                // Wait before retry (exponential backoff)
                await new Promise(resolve => setTimeout(resolve, 1000 * retryCount));
            }
        }
    }
}

// Handle successful upload
function handleUploadSuccess(result, targetInputId, progressStatus, progressBar) {
    console.log('Upload successful, result:', result);

    // Update the target input with the file URL
    const targetInput = document.getElementById(targetInputId);
    if (targetInput && result.url) {
        targetInput.value = '../' + result.url;
        console.log('Updated input:', targetInputId, 'with value:', '../' + result.url);
    }

    // Log signatures if available (admin can copy them manually)
    if (result.signatures) {
        console.log('=== APK SIGNATURES CALCULATED ===');
        console.log('SHA-256:', result.signatures.sha256);
        console.log('SHA-1:', result.signatures.sha1);
        console.log('MD5:', result.signatures.md5);
        console.log('Copy these values to the signature fields if needed.');
    }

    // Update progress status
    if (progressStatus) {
        progressStatus.textContent = '✓ Upload complete! ' + (result.readable_size || '');
    }
    if (progressBar) {
        progressBar.style.width = '100%';
        progressBar.classList.remove('bg-blue-600');
        progressBar.classList.add('bg-green-600');
    }

    showToast('File uploaded successfully! (' + (result.readable_size || result.size) + ')', 'success');

    // Hide progress after 3 seconds
    setTimeout(() => {
        const progressContainer = document.getElementById('apkUploadProgress');
        if (progressContainer) {
            progressContainer.classList.add('hidden');
            if (progressBar) {
                progressBar.classList.remove('bg-green-600');
                progressBar.classList.add('bg-blue-600');
            }
        }
    }, 3000);
}

// Delete file from storage
async function deleteFileFromStorage(filePath) {
    if (!filePath || !filePath.startsWith('uploads/')) return;
    
    try {
        const formData = new FormData();
        formData.append('file_path', filePath);
        
        await fetch('../api/delete-file.php', {
            method: 'POST',
            credentials: 'same-origin',
            body: formData
        });
        
        console.log('File deleted from storage:', filePath);
    } catch (err) {
        console.error('Failed to delete file:', err);
    }
}

// Overview
async function loadOverview() {
    try {
        const stats = await fetchJson('../api/get-stats.php');
        const cards = {
            apps: document.querySelector('#overviewTab [data-stat="apps"]'),
            downloads: document.querySelector('#overviewTab [data-stat="downloads"]'),
            visitors: document.querySelector('#overviewTab [data-stat="visitors"]'),
            users: document.querySelector('#overviewTab [data-stat="users"]')
        };
        if (cards.apps) cards.apps.textContent = stats.apps || 0;
        if (cards.downloads) cards.downloads.textContent = (stats.downloads || 0).toLocaleString();
        if (cards.visitors) cards.visitors.textContent = (stats.visitors || 0).toLocaleString();
        if (cards.users) cards.users.textContent = stats.users || 0;
        await renderTopApps();
        
        // Load REAL-TIME traffic data for overview
        try {
            const trafficData = await fetchJson('../api/get-geo-analytics.php');
            const container = document.getElementById('overviewTrafficCountry');
            if (container && trafficData.byCountry) {
                const countries = trafficData.byCountry.slice(0, 5); // Show top 5
                if (countries.length === 0) {
                    container.innerHTML = '<div class="text-center py-8 text-gray-400 text-sm">No visitor data yet. Traffic will appear as users visit your website.</div>';
                } else {
                    const maxVisits = Math.max(...countries.map(c => c.visits));
                    container.innerHTML = countries.map((country, index) => {
                        const percentage = (country.visits / maxVisits) * 100;
                        const visitPercentage = ((country.visits / trafficData.totalVisits) * 100).toFixed(1);
                        const colors = [
                            'from-purple-500 to-purple-600',
                            'from-blue-500 to-blue-600', 
                            'from-green-500 to-green-600',
                            'from-yellow-500 to-yellow-600',
                            'from-orange-500 to-orange-600'
                        ];
                        return `
                            <div class="bg-white rounded-lg p-4 border border-gray-200 hover:shadow-md transition">
                                <div class="flex items-center justify-between mb-3">
                                    <div class="flex items-center gap-3">
                                        <div class="w-10 h-10 bg-gradient-to-br ${colors[index]} rounded-lg flex items-center justify-center text-white font-bold text-lg">
                                            ${index + 1}
                                        </div>
                                        <div>
                                            <span class="font-bold text-gray-900 text-lg">${country.country}</span>
                                            <p class="text-xs text-gray-500">${visitPercentage}% of total • ${country.unique_users} unique</p>
                                        </div>
                                    </div>
                                    <div class="text-right">
                                        <span class="font-bold text-2xl text-gray-900">${country.visits.toLocaleString()}</span>
                                        <p class="text-xs text-gray-500">visitors</p>
                                    </div>
                                </div>
                                <div class="w-full bg-gray-200 rounded-full h-3">
                                    <div class="bg-gradient-to-r ${colors[index]} h-3 rounded-full transition-all duration-500 shadow-sm" style="width: ${percentage}%"></div>
                                </div>
                            </div>`;
                    }).join('');
                }
            }
        } catch (err) {
            console.log('Traffic data not available:', err.message);
        }
    } catch (err) {
        console.error('Load overview error:', err);
        showToast('Failed to load overview: ' + err.message, 'error');
    }
}

async function renderTopApps() {
    const container = document.getElementById('topAppsList');
    if (!container) return;
    container.innerHTML = '<div class="text-gray-400 text-sm">Loading...</div>';
    try {
        const apps = await fetchJson('../api/get-trending.php');
        container.innerHTML = '';
        if (!apps.length) {
            container.innerHTML = '<div class="text-gray-400 text-sm">No data yet</div>';
            return;
        }
        apps.slice(0, 6).forEach(app => {
            // Fix icon URL - handle subdomain access
            let iconUrl = app.icon_url || '';
            if (iconUrl && !iconUrl.startsWith('http')) {
                // Check if we're on a subdomain
                const isSubdomain = window.location.hostname.includes('admin.');
                if (isSubdomain) {
                    // On admin subdomain, use absolute URL to main domain
                    const mainDomain = window.location.hostname.replace('admin.', '');
                    if (!iconUrl.startsWith('/')) iconUrl = '/' + iconUrl;
                    iconUrl = 'https://' + mainDomain + iconUrl;
                } else {
                    // On main domain, use relative path
                    if (!iconUrl.startsWith('../')) iconUrl = '../' + iconUrl;
                }
            }
            
            const row = document.createElement('div');
            row.className = 'flex items-center justify-between pb-3 border-b border-gray-100 last:border-0';
            row.innerHTML = `
                <div class="flex items-center gap-3">
                    <img src="${iconUrl}" class="w-10 h-10 rounded-lg object-cover bg-gray-100" alt="${app.name}"
                         onerror="this.src='data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%22100%22 height=%22100%22%3E%3Crect fill=%22%2310B981%22 width=%22100%22 height=%22100%22/%3E%3Ctext x=%2250%25%22 y=%2250%25%22 dominant-baseline=%22middle%22 text-anchor=%22middle%22 font-size=%2240%22 fill=%22white%22%3E${app.name.charAt(0).toUpperCase()}%3C/text%3E%3C/svg%3E'">
                    <div>
                        <p class="font-bold text-gray-900">${app.name}</p>
                        <p class="text-xs text-gray-500">${app.category || ''}</p>
                    </div>
                </div>
                <span class="font-bold text-green-600 text-sm">${(app.downloads || 0).toLocaleString()}</span>
            `;
            container.appendChild(row);
        });
    } catch (err) {
        container.innerHTML = '<div class="text-red-500 text-sm">Failed to load</div>';
    }
}

// Apps
async function loadApps() {
    try {
        const searchEl = document.getElementById('searchApps');
        const categoryEl = document.getElementById('filterCategory');
        const statusEl = document.getElementById('filterStatus');
        const search = searchEl ? searchEl.value : '';
        const category = categoryEl ? categoryEl.value : '';
        const status = statusEl ? statusEl.value : '';
        const params = new URLSearchParams({ category: category || 'All', search, status, sort: 'downloads', limit: 100 });
        const apps = await fetchJson('../api/get-apps.php?' + params.toString());
        renderApps(apps);
    } catch (err) {
        console.error('Load apps error:', err);
        showToast('Failed to load apps: ' + err.message, 'error');
        const table = document.getElementById('appsTableBody');
        const mobile = document.getElementById('appsMobileList');
        if (table) table.innerHTML = '<tr><td colspan="8" class="text-center text-red-500 py-4">Error: ' + err.message + '</td></tr>';
        if (mobile) mobile.innerHTML = '<div class="text-center text-red-500 py-4">Error: ' + err.message + '</div>';
    }
}

function searchApps() {
    loadApps();
}

function renderApps(apps) {
    const table = document.getElementById('appsTableBody');
    const mobile = document.getElementById('appsMobileList');
    if (table) table.innerHTML = '';
    if (mobile) mobile.innerHTML = '';

    if (!apps || !apps.length) {
        if (table) table.innerHTML = '<tr><td class="px-6 py-4 text-center text-gray-500" colspan="5">No apps found</td></tr>';
        if (mobile) mobile.innerHTML = '<div class="px-4 py-3 text-gray-500">No apps found</div>';
        return;
    }

    apps.forEach(app => {
        // Fix image URL - handle subdomain access
        let iconUrl = app.icon_url || '';
        if (iconUrl && !iconUrl.startsWith('http')) {
            // Check if we're on a subdomain
            const isSubdomain = window.location.hostname.includes('admin.');
            if (isSubdomain) {
                // On admin subdomain, use absolute URL to main domain
                const mainDomain = window.location.hostname.replace('admin.', '');
                if (!iconUrl.startsWith('/')) iconUrl = '/' + iconUrl;
                iconUrl = 'https://' + mainDomain + iconUrl;
            } else {
                // On main domain, use relative path
                if (!iconUrl.startsWith('../')) iconUrl = '../' + iconUrl;
            }
        }
        
        if (table) {
            const row = document.createElement('tr');
            row.className = 'hover:bg-gray-50 transition';
            row.innerHTML = `
                <td class="px-6 py-4">
                    <div class="flex items-center gap-3">
                        <img src="${iconUrl}" 
                             class="w-10 h-10 rounded-lg object-cover bg-gray-100" 
                             alt="${app.name}"
                             onerror="this.src='data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%22100%22 height=%22100%22%3E%3Crect fill=%22%2310B981%22 width=%22100%22 height=%22100%22/%3E%3Ctext x=%2250%25%22 y=%2250%25%22 dominant-baseline=%22middle%22 text-anchor=%22middle%22 font-size=%2240%22 fill=%22white%22%3E${app.name.charAt(0).toUpperCase()}%3C/text%3E%3C/svg%3E'">
                        <div>
                            <p class="font-bold text-gray-900">${app.name}</p>
                            <p class="text-xs text-gray-500">${app.package_name || ''}</p>
                        </div>
                    </div>
                </td>
                <td class="px-6 py-4 text-gray-600">${app.category || ''}</td>
                <td class="px-6 py-4"><span class="font-bold text-green-600">${(app.downloads || 0).toLocaleString()}</span></td>
                <td class="px-6 py-4">${app.is_active ? '<span class="px-3 py-1 bg-green-100 text-green-700 text-xs font-bold rounded-full">Active</span>' : '<span class="px-3 py-1 bg-gray-100 text-gray-700 text-xs font-bold rounded-full">Inactive</span>'}</td>
                <td class="px-6 py-4 text-right">
                    <button onclick="editApp(${app.id})" class="text-blue-600 hover:text-blue-700 font-bold mr-4">Edit</button>
                    <button onclick="deleteApp(${app.id})" class="text-red-600 hover:text-red-700 font-bold">Delete</button>
                </td>
            `;
            table.appendChild(row);
        }

        if (mobile) {
            const card = document.createElement('div');
            card.className = 'px-4 py-3 flex items-center justify-between';
            card.innerHTML = `
                <div class="flex items-center gap-3">
                    <img src="${iconUrl}" 
                         class="w-12 h-12 rounded-lg object-cover bg-gray-100" 
                         alt="${app.name}"
                         onerror="this.src='data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%22100%22 height=%22100%22%3E%3Crect fill=%22%2310B981%22 width=%22100%22 height=%22100%22/%3E%3Ctext x=%2250%25%22 y=%2250%25%22 dominant-baseline=%22middle%22 text-anchor=%22middle%22 font-size=%2240%22 fill=%22white%22%3E${app.name.charAt(0).toUpperCase()}%3C/text%3E%3C/svg%3E'">
                    <div>
                        <p class="font-bold text-gray-900">${app.name}</p>
                        <p class="text-xs text-gray-500">${app.category || ''}</p>
                    </div>
                </div>
                <div class="text-right">
                    <p class="text-xs text-gray-500">${(app.downloads || 0).toLocaleString()} dl</p>
                    <div class="flex gap-2 justify-end mt-1">
                        <button onclick="editApp(${app.id})" class="text-blue-600 text-xs font-bold">Edit</button>
                        <button onclick="deleteApp(${app.id})" class="text-red-600 text-xs font-bold">Del</button>
                    </div>
                </div>
            `;
            mobile.appendChild(card);
        }
    });
}

function showAddAppModal() {
    const form = document.getElementById('appForm');
    if (!form) {
        console.error('App form not found');
        return;
    }
    
    form.reset();
    document.getElementById('appId').value = '0';
    
    // Reset all fields explicitly for better compatibility
    const fieldIds = ['appName', 'appPackage', 'appDeveloper', 'appCategory', 'appSize', 
                      'appVersion', 'appIcon', 'appApk', 'appDescription', 'appWhatsNew', 
                      'appModInfo', 'appMinAndroid', 'appTargetAndroid', 'appMinSdk', 
                      'appTargetSdk', 'appCpuArch', 'appSha256', 'appSha1', 'appMd5'];
    
    fieldIds.forEach(id => {
        const el = document.getElementById(id);
        if (el) el.value = '';
    });
    
    document.getElementById('appFeatured').checked = false;
    document.getElementById('appActive').checked = true;
    document.getElementById('appDownloads').value = '0';
    document.getElementById('appRating').value = '0';
    document.getElementById('appModalTitle').textContent = 'Add App';
    
    openModalSafe('appModal');
}

async function editApp(id) {
    try {
        const res = await fetchJson(`../api/get-app.php?id=${id}`);
        document.getElementById('appId').value = res.id;
        document.getElementById('appName').value = res.name || '';
        document.getElementById('appPackage').value = res.package_name || '';
        document.getElementById('appDeveloper').value = res.developer || '';
        document.getElementById('appCategory').value = res.category || '';
        document.getElementById('appSize').value = res.size || '';
        document.getElementById('appVersion').value = res.version || '';
        document.getElementById('appIcon').value = res.icon_url || '';
        document.getElementById('appApk').value = res.apk_url || res.download_url || '';
        document.getElementById('appDescription').value = res.description || '';
        document.getElementById('appFeatured').checked = !!res.is_featured;
        document.getElementById('appActive').checked = !!res.is_active;
        
        // Store original downloads and rating to preserve them
        if (document.getElementById('appDownloads')) {
            document.getElementById('appDownloads').value = res.downloads || 0;
        }
        if (document.getElementById('appRating')) {
            document.getElementById('appRating').value = res.rating || 0;
        }
        
        // Load new fields
        if (document.getElementById('appWhatsNew')) {
            document.getElementById('appWhatsNew').value = res.whats_new || '';
        }
        if (document.getElementById('appModInfo')) {
            document.getElementById('appModInfo').value = res.mod_info || '';
        }
        if (document.getElementById('appMinAndroid')) {
            document.getElementById('appMinAndroid').value = res.min_android || '5.0';
        }
        if (document.getElementById('appTargetAndroid')) {
            document.getElementById('appTargetAndroid').value = res.target_android || 'Latest';
        }
        if (document.getElementById('appMinSdk')) {
            document.getElementById('appMinSdk').value = res.min_sdk || '21';
        }
        if (document.getElementById('appTargetSdk')) {
            document.getElementById('appTargetSdk').value = res.target_sdk || '34';
        }
        if (document.getElementById('appCpuArch')) {
            document.getElementById('appCpuArch').value = res.cpu_architecture || 'ARM, ARM64, x86';
        }
        if (document.getElementById('appSha256')) {
            document.getElementById('appSha256').value = res.sha256 || '';
        }
        if (document.getElementById('appSha1')) {
            document.getElementById('appSha1').value = res.sha1 || '';
        }
        if (document.getElementById('appMd5')) {
            document.getElementById('appMd5').value = res.md5 || '';
        }
        
        // Show image previews
        if (res.icon_url) {
            showImagePreview('iconPreview', res.icon_url);
        }
        
        document.getElementById('appModalTitle').textContent = 'Edit App';
        openModalSafe('appModal');
    } catch (err) {
        console.error('Edit app error:', err);
        showToast('Failed to load app: ' + err.message, 'error');
    }
}

// Show image preview helper with fallback
function showImagePreview(previewId, imageUrl) {
    const preview = document.getElementById(previewId);
    if (preview) {
        // Fix image URL path if needed
        let fixedUrl = imageUrl;
        if (fixedUrl && !fixedUrl.startsWith('http') && !fixedUrl.startsWith('data:')) {
            // Check if we're on a subdomain
            const isSubdomain = window.location.hostname.includes('admin.');
            if (isSubdomain) {
                // On admin subdomain, use absolute URL to main domain
                const mainDomain = window.location.hostname.replace('admin.', '');
                if (!fixedUrl.startsWith('/')) fixedUrl = '/' + fixedUrl;
                fixedUrl = 'https://' + mainDomain + fixedUrl;
            } else {
                // On main domain, use relative path
                if (!fixedUrl.startsWith('../')) fixedUrl = '../' + fixedUrl;
            }
        }
        
        const img = document.createElement('img');
        img.src = fixedUrl;
        img.className = 'max-w-full h-auto rounded';
        img.onerror = function() {
            console.warn('Failed to load image:', fixedUrl);
            this.src = 'data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%22100%22 height=%22100%22%3E%3Crect fill=%22%23f3f4f6%22 width=%22100%22 height=%22100%22/%3E%3Ctext x=%2250%25%22 y=%2250%25%22 dominant-baseline=%22middle%22 text-anchor=%22middle%22 font-size=%2212%22 fill=%22%239ca3af%22%3EImage Error%3C/text%3E%3C/svg%3E';
        };
        preview.innerHTML = '';
        preview.appendChild(img);
        preview.classList.remove('hidden');
    }
}

async function saveApp(event) {
    if (event) {
        event.preventDefault();
        event.stopPropagation();
    }
    
    console.log('=== Saving App ===');
    
    // Disable submit button to prevent double submission
    const submitBtn = document.querySelector('#appForm button[type=\"submit\"]');
    const originalText = submitBtn ? submitBtn.innerHTML : '';
    if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="ph ph-spinner animate-spin mr-2"></i>Saving...';
    }
    
    const id = document.getElementById('appId').value;
    const name = document.getElementById('appName').value.trim();
    const pkg = document.getElementById('appPackage').value.trim();
    const dev = document.getElementById('appDeveloper').value.trim();
    const cat = document.getElementById('appCategory').value;
    const size = document.getElementById('appSize').value.trim();
    const ver = document.getElementById('appVersion').value.trim();
    const icon = document.getElementById('appIcon').value.trim();
    const apk = document.getElementById('appApk').value.trim();
    const desc = document.getElementById('appDescription').value.trim();
    const feat = document.getElementById('appFeatured').checked ? 1 : 0;
    const active = document.getElementById('appActive').checked ? 1 : 0;
    
    // Preserve downloads and rating when editing
    let downloads = 0;
    let rating = 0;
    if (id) { // If editing existing app
        downloads = document.getElementById('appDownloads')?.value || 0;
        rating = document.getElementById('appRating')?.value || 0;
    }
    
    // New fields
    const whatsNew = document.getElementById('appWhatsNew')?.value.trim() || '';
    const modInfo = document.getElementById('appModInfo')?.value.trim() || '';
    const minAndroid = document.getElementById('appMinAndroid')?.value.trim() || '5.0';
    const targetAndroid = document.getElementById('appTargetAndroid')?.value.trim() || 'Latest';
    const minSdk = document.getElementById('appMinSdk')?.value || '21';
    const targetSdk = document.getElementById('appTargetSdk')?.value || '34';
    const cpuArch = document.getElementById('appCpuArch')?.value.trim() || 'ARM, ARM64, x86';
    const sha256 = document.getElementById('appSha256')?.value.trim() || '';
    const sha1 = document.getElementById('appSha1')?.value.trim() || '';
    const md5 = document.getElementById('appMd5')?.value.trim() || '';

    console.log('App data collected:', {
        id, name, pkg, downloads, rating,
        whatsNew: whatsNew.substring(0, 50) + '...',
        modInfo: modInfo.substring(0, 50) + '...',
        sha256: sha256.substring(0, 20) + '...',
        sha1: sha1.substring(0, 20) + '...',
        md5: md5.substring(0, 20) + '...'
    });

    if (!name || !pkg || !icon || !apk) {
        showToast('Fill all required fields', 'error');
        // Re-enable submit button
        if (submitBtn) {
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalText;
        }
        return;
    }

    const formData = new FormData();
    formData.append('id', id || 0);
    formData.append('name', name);
    formData.append('package_name', pkg);
    formData.append('developer', dev);
    formData.append('category', cat);
    formData.append('size', size);
    formData.append('version', ver);
    formData.append('icon_url', icon);
    formData.append('apk_url', apk);
    formData.append('description', desc);
    formData.append('screenshots', ''); // Empty for now - can be added later if needed
    formData.append('is_featured', feat);
    formData.append('is_active', active);
    formData.append('downloads', downloads); // Preserve downloads
    formData.append('rating', rating); // Preserve rating
    
    // Add new fields
    formData.append('whats_new', whatsNew);
    formData.append('mod_info', modInfo);
    formData.append('min_android', minAndroid);
    formData.append('target_android', targetAndroid);
    formData.append('min_sdk', minSdk);
    formData.append('target_sdk', targetSdk);
    formData.append('cpu_architecture', cpuArch);
    formData.append('sha256', sha256);
    formData.append('sha1', sha1);
    formData.append('md5', md5);

    try {
        console.log('Sending save request...');
        const res = await fetchJson('../api/save-app.php', { method: 'POST', body: formData });
        console.log('Save successful:', res);
        
        closeAppModal();
        showToast(id ? 'App updated!' : 'App added!', 'success');
        
        // Reload the apps list
        await loadApps();
        await renderTopApps();
    } catch (err) {
        console.error('Save app error:', err);
        showToast(err.message || 'Failed to save app', 'error');
    } finally {
        // Re-enable submit button
        if (submitBtn) {
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalText;
        }
    }
}

async function deleteApp(id) {
    const confirmed = await showConfirm('Delete App', 'Are you sure you want to delete this app? All associated files (APK, icon, banner) will be permanently deleted from storage.');
    if (!confirmed) return;
    
    try {
        // First, get app details to find file paths
        const apps = await fetchJson('../api/get-apps.php?all=1');
        const app = apps.find(a => Number(a.id) === Number(id));
        
        if (!app) {
            throw new Error('App not found');
        }
        
        // Delete physical files first
        const filesToDelete = [];
        
        // Collect all file paths
        if (app.icon_url) {
            const iconPath = app.icon_url.replace(/^\.\.\//, '');
            if (iconPath.startsWith('uploads/')) {
                filesToDelete.push(iconPath);
            }
        }
        
        if (app.apk_url) {
            const apkPath = app.apk_url.replace(/^\.\.\//, '');
            if (apkPath.startsWith('uploads/')) {
                filesToDelete.push(apkPath);
            }
        }
        
        // Delete each file
        for (const filePath of filesToDelete) {
            try {
                const formData = new FormData();
                formData.append('file_path', filePath);
                await fetch('../api/delete-file.php', {
                    method: 'POST',
                    credentials: 'same-origin',
                    body: formData
                });
                console.log('Deleted file:', filePath);
            } catch (error) {
                console.warn('Failed to delete file:', filePath, error.message);
            }
        }
        
        // Delete from database
        const formData = new FormData();
        formData.append('id', id);
        await fetchJson('../api/delete-app.php', { method: 'POST', body: formData });
        
        showToast('App and all files deleted successfully', 'success');
        loadApps();
        renderTopApps();
    } catch (err) {
        showToast(err.message, 'error');
    }
}

function closeAppModal() { 
    closeModalSafe('appModal');
    
    const form = document.getElementById('appForm');
    if (form) form.reset();
    
    // Clear previews
    const iconPreview = document.getElementById('appIconPreview');
    if (iconPreview) {
        iconPreview.classList.add('hidden');
        const img = iconPreview.querySelector('img');
        if (img) img.src = '';
    }
    
    const apkProgress = document.getElementById('apkUploadProgress');
    if (apkProgress) apkProgress.classList.add('hidden');
}

// Banners
async function loadBanners() {
    try {
        const banners = await fetchJson('../api/get-banners.php?all=1');
        const grid = document.getElementById('bannersGrid');
        if (!grid) return;
        grid.innerHTML = '';
        if (!banners.length) {
            grid.innerHTML = '<div class="text-gray-500">No banners yet</div>';
            return;
        }
        banners.forEach(banner => {
            // Fix image URL - handle subdomain access
            let imageUrl = banner.image_url || '';
            if (imageUrl && !imageUrl.startsWith('http')) {
                // Check if we're on a subdomain
                const isSubdomain = window.location.hostname.includes('admin.');
                if (isSubdomain) {
                    // On admin subdomain, use absolute URL to main domain
                    const mainDomain = window.location.hostname.replace('admin.', '');
                    if (!imageUrl.startsWith('/')) imageUrl = '/' + imageUrl;
                    imageUrl = 'https://' + mainDomain + imageUrl;
                } else {
                    // On main domain, use relative path
                    if (!imageUrl.startsWith('../')) imageUrl = '../' + imageUrl;
                }
            }
            
            const card = document.createElement('div');
            card.className = 'bg-white border border-gray-100 rounded-xl shadow-sm overflow-hidden';
            const typeLabel = banner.banner_type === 'hero' ? 'Hero' : 'Content';
            const typeColor = banner.banner_type === 'hero' ? 'bg-purple-100 text-purple-700' : 'bg-blue-100 text-blue-700';
            card.innerHTML = `
            <div class="h-32 bg-cover bg-center" style="background-image:url(${imageUrl})"></div>
            <div class="p-4 space-y-2">
                <div class="flex items-center justify-between gap-2">
                    <p class="font-bold text-gray-900 flex-1">${banner.title || 'Untitled'}</p>
                    <span class="px-2 py-1 text-xs ${typeColor} rounded-full">${typeLabel}</span>
                    ${banner.is_active ? '<span class="px-2 py-1 text-xs bg-green-100 text-green-700 rounded-full">Active</span>' : '<span class="px-2 py-1 text-xs bg-gray-100 text-gray-700 rounded-full">Hidden</span>'}
                </div>
                <p class="text-sm text-gray-500 line-clamp-2">${banner.subtitle || ''}</p>
                <div class="flex justify-between items-center text-sm text-gray-500">
                    <span>Order: ${banner.order_num}</span>
                    <div class="flex gap-2">
                        <button onclick="editBanner(${banner.id})" class="text-blue-600 font-bold">Edit</button>
                        <button onclick="deleteBanner(${banner.id})" class="text-red-600 font-bold">Delete</button>
                    </div>
                </div>
            </div>`;
            grid.appendChild(card);
        });
    } catch (err) {
        console.error('Load banners error:', err);
        showToast('Failed to load banners: ' + err.message, 'error');
        const grid = document.getElementById('bannersGrid');
        if (grid) grid.innerHTML = '<div class="text-red-500">Error: ' + err.message + '</div>';
    }
}

function showAddBannerModal() {
    const form = document.getElementById('bannerForm');
    if (!form) return;
    form.reset();
    document.getElementById('bannerId').value = '0';
    document.getElementById('bannerActive').checked = true;
    document.getElementById('bannerOrder').value = '0';
    document.getElementById('bannerType').value = 'hero';
    document.getElementById('bannerModalTitle').textContent = 'Add Banner';
    openModalSafe('bannerModal');
}

async function editBanner(id) {
    try {
        console.log('Editing banner:', id);
        const banners = await fetchJson('../api/get-banners.php?all=1');
        console.log('Banners fetched:', banners);
        const banner = banners.find(b => Number(b.id) === Number(id));
        if (!banner) {
            showToast('Banner not found', 'error');
            return;
        }
        console.log('Banner found:', banner);
        
        // Reset form first
        const form = document.getElementById('bannerForm');
        if (form) form.reset();
        
        // Set values
        const fields = [
            { id: 'bannerId', value: banner.id },
            { id: 'bannerImage', value: banner.image_url || '' },
            { id: 'bannerTitle', value: banner.title || '' },
            { id: 'bannerSubtitle', value: banner.subtitle || '' },
            { id: 'bannerLink', value: banner.cta_link || '' },
            { id: 'bannerOrder', value: banner.order_num || 0 },
            { id: 'bannerType', value: banner.banner_type || 'hero' }
        ];
        
        for (const field of fields) {
            const el = document.getElementById(field.id);
            if (el) {
                el.value = field.value;
                console.log(`Set ${field.id} to:`, field.value);
            } else {
                console.warn(`Field not found: ${field.id}`);
            }
        }
        
        // Set checkbox
        const activeEl = document.getElementById('bannerActive');
        if (activeEl) activeEl.checked = !!banner.is_active;
        
        // Show preview if it's a local upload
        if (banner.image_url && banner.image_url.startsWith('uploads/')) {
            const preview = document.getElementById('bannerImagePreview');
            if (preview) {
                const img = preview.querySelector('img');
                if (img) {
                    // Handle subdomain access with absolute URLs
                    let imageUrl = banner.image_url;
                    const isSubdomain = window.location.hostname.includes('admin.');
                    if (isSubdomain) {
                        const mainDomain = window.location.hostname.replace('admin.', '');
                        if (!imageUrl.startsWith('/')) imageUrl = '/' + imageUrl;
                        imageUrl = 'https://' + mainDomain + imageUrl;
                    } else {
                        imageUrl = '../' + imageUrl;
                    }
                    img.src = imageUrl;
                    preview.classList.remove('hidden');
                }
            }
        }
        
        // Update modal title
        const titleEl = document.getElementById('bannerModalTitle');
        if (titleEl) titleEl.textContent = 'Edit Banner';
        
        // Open modal
        openModalSafe('bannerModal');
        console.log('Modal opened');
    } catch (err) {
        console.error('Edit banner error:', err);
        showToast('Failed to load banner: ' + err.message, 'error');
    }
}

async function saveBanner(event) {
    if (event) {
        event.preventDefault();
        event.stopPropagation();
    }
    
    console.log('Saving banner...');
    
    // Disable submit button to prevent double submission
    const submitBtn = document.querySelector('#bannerForm button[type=\"submit\"]');
    const originalText = submitBtn ? submitBtn.innerHTML : '';
    if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="ph ph-spinner animate-spin mr-2"></i>Saving...';
    }
    
    const id = document.getElementById('bannerId')?.value || 0;
    const img = document.getElementById('bannerImage')?.value?.trim() || '';
    const title = document.getElementById('bannerTitle')?.value?.trim() || '';
    const sub = document.getElementById('bannerSubtitle')?.value?.trim() || '';
    const link = document.getElementById('bannerLink')?.value?.trim() || '';
    const order = document.getElementById('bannerOrder')?.value || 0;
    const type = document.getElementById('bannerType')?.value || 'hero';
    const active = document.getElementById('bannerActive')?.checked ? 1 : 0;

    console.log('Banner data:', { id, img, title, sub, link, order, type, active });

    if (!img) {
        showToast('Banner image is required', 'error');
        // Re-enable submit button
        if (submitBtn) {
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalText;
        }
        return;
    }

    const formData = new FormData();
    formData.append('id', id);
    formData.append('image_url', img);
    formData.append('title', title);
    formData.append('subtitle', sub);
    formData.append('cta_link', link);
    formData.append('order_num', order);
    formData.append('banner_type', type);
    formData.append('is_active', active);
    
    try {
        console.log('Sending banner save request...');
        const result = await fetchJson('../api/save-banner.php', { method: 'POST', body: formData });
        console.log('Banner save result:', result);
        
        closeBannerModal();
        
        showToast(id && id !== '0' ? 'Banner updated!' : 'Banner added!', 'success');
        await loadBanners();
    } catch (err) {
        console.error('Banner save error:', err);
        showToast('Failed to save banner: ' + err.message, 'error');
    } finally {
        // Re-enable submit button
        if (submitBtn) {
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalText;
        }
    }
}

async function deleteBanner(id) {
    const confirmed = await showConfirm('Delete Banner', 'Are you sure you want to delete this banner? All associated files will be permanently deleted.');
    if (!confirmed) return;
    
    try {
        // First, get banner details to find file path
        const banners = await fetchJson('../api/get-banners.php?all=1');
        const banner = banners.find(b => Number(b.id) === Number(id));
        
        // Delete from database
        const formData = new FormData();
        formData.append('id', id);
        await fetchJson('../api/delete-banner.php', { method: 'POST', body: formData });
        
        // Delete file from storage if it's a local upload
        if (banner && banner.image_url && banner.image_url.startsWith('uploads/')) {
            await deleteFileFromStorage(banner.image_url.replace('../', ''));
        }
        
        showToast('Banner and all files deleted successfully', 'success');
        loadBanners();
    } catch (err) {
        showToast(err.message, 'error');
    }
}

function closeBannerModal() { 
    closeModalSafe('bannerModal');
    
    const form = document.getElementById('bannerForm');
    if (form) form.reset();
    
    // Clear preview
    const preview = document.getElementById('bannerImagePreview');
    if (preview) {
        preview.classList.add('hidden');
        const img = preview.querySelector('img');
        if (img) img.src = '';
    }
}

// Users
async function loadUsers() {
    const table = document.getElementById('usersTableBody');
    if (!table) return;
    table.innerHTML = '<tr><td class="px-6 py-4" colspan="4">Loading...</td></tr>';
    try {
        const users = await fetchJson('../api/get-users.php');
        renderUsers(users);
    } catch (err) {
        console.error('Load users error:', err);
        showToast('Failed to load users: ' + err.message, 'error');
        if (table) table.innerHTML = '<tr><td colspan="5" class="text-center text-red-500 py-4">Error: ' + err.message + '</td></tr>';
    }
}

function renderUsers(users) {
    const table = document.getElementById('usersTableBody');
    const mobile = document.getElementById('usersMobileList');
    if (table) table.innerHTML = '';
    if (mobile) mobile.innerHTML = '';

    let adminCount = 0, modCount = 0, userCount = 0;

    users.forEach(user => {
        if (user.role === 'admin') adminCount++;
        else if (user.role === 'moderator') modCount++;
        else userCount++;

        if (table) {
            const row = document.createElement('tr');
            row.className = 'hover:bg-gray-50 transition';
            row.innerHTML = `
                <td class="px-6 py-4">
                    <div>
                        <p class="font-bold text-gray-900">${user.name}</p>
                        <p class="text-xs text-gray-500">${user.email}</p>
                    </div>
                </td>
                <td class="px-6 py-4"><span class="px-3 py-1 bg-blue-100 text-blue-700 text-xs font-bold rounded-full capitalize">${user.role}</span></td>
                <td class="px-6 py-4">${user.is_active ? '<span class="px-3 py-1 bg-green-100 text-green-700 text-xs font-bold rounded-full">Active</span>' : '<span class="px-3 py-1 bg-gray-100 text-gray-700 text-xs font-bold rounded-full">Inactive</span>'}</td>
                <td class="px-6 py-4 text-right">
                    <button onclick="editUser(${user.id})" class="text-blue-600 hover:text-blue-700 font-bold mr-4">Edit</button>
                    <button onclick="deleteUser(${user.id})" class="text-red-600 hover:text-red-700 font-bold">Delete</button>
                </td>`;
            table.appendChild(row);
        }

        if (mobile) {
            const card = document.createElement('div');
            card.className = 'px-4 py-3 flex items-center justify-between';
            card.innerHTML = `
                <div>
                    <p class="font-bold text-gray-900">${user.name}</p>
                    <p class="text-xs text-gray-500">${user.email}</p>
                </div>
                <div class="text-right">
                    <p class="text-xs text-gray-500 capitalize">${user.role}</p>
                    <div class="flex gap-2 justify-end mt-1">
                        <button onclick="editUser(${user.id})" class="text-blue-600 text-xs font-bold">Edit</button>
                        <button onclick="deleteUser(${user.id})" class="text-red-600 text-xs font-bold">Del</button>
                    </div>
                </div>`;
            mobile.appendChild(card);
        }
    });

    const adminCountEl = document.getElementById('adminCount');
    const moderatorCountEl = document.getElementById('moderatorCount');
    const userCountEl = document.getElementById('userCount');
    if (adminCountEl) adminCountEl.textContent = adminCount;
    if (moderatorCountEl) moderatorCountEl.textContent = modCount;
    if (userCountEl) userCountEl.textContent = userCount;
}

function showAddUserModal() {
    const form = document.getElementById('userForm');
    if (!form) return;
    form.reset();
    document.getElementById('userId').value = '0';
    document.getElementById('userActive').checked = true;
    document.getElementById('passwordHint').textContent = '';
    document.getElementById('userPassword').required = true;
    document.getElementById('userModalTitle').textContent = 'Add User';
    openModalSafe('userModal');
}

async function editUser(id) {
    try {
        const users = await fetchJson('../api/get-users.php');
        const user = users.find(u => Number(u.id) === Number(id));
        if (!user) {
            showToast('User not found', 'error');
            return;
        }
        document.getElementById('userId').value = user.id;
        document.getElementById('userName').value = user.name || '';
        document.getElementById('userEmail').value = user.email || '';
        document.getElementById('userRole').value = user.role || 'user';
        document.getElementById('userActive').checked = !!user.is_active;
        document.getElementById('passwordHint').textContent = '(Leave empty to keep current)';
        document.getElementById('userPassword').value = '';
        document.getElementById('userModalTitle').textContent = 'Edit User';
        openModalSafe('userModal');
    } catch (err) {
        console.error('Edit user error:', err);
        showToast('Failed to load user: ' + err.message, 'error');
    }
}

async function saveUser(event) {
    if (event) {
        event.preventDefault();
        event.stopPropagation();
    }
    
    // Disable submit button to prevent double submission
    const submitBtn = document.querySelector('#userForm button[type=\"submit\"]');
    const originalText = submitBtn ? submitBtn.innerHTML : '';
    if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="ph ph-spinner animate-spin mr-2"></i>Saving...';
    }
    
    const nameField = document.getElementById('userName');
    const emailField = document.getElementById('userEmail');
    const name = nameField.value.trim();
    const email = emailField.value.trim();
    
    if (!name || !email) {
        showToast('Name and email are required', 'error');
        // Re-enable submit button
        if (submitBtn) {
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalText;
        }
        return;
    }
    
    const password = document.getElementById('userPassword').value;
    if (!password) {
        showToast('Password is required', 'error');
        // Re-enable submit button
        if (submitBtn) {
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalText;
        }
        return;
    }
    
    const formData = new FormData();
    formData.append('id', document.getElementById('userId').value);
    formData.append('name', name);
    formData.append('email', email);
    formData.append('role', document.getElementById('userRole').value);
    formData.append('password', password);
    formData.append('is_active', document.getElementById('userActive').checked ? 1 : 0);
    formData.append('permissions', JSON.stringify(['manage_apps', 'manage_banners', 'view_analytics']));
    try {
        const result = await fetchJson('../api/save-user.php', { method: 'POST', body: formData });
        closeUserModal();
        showToast('User saved successfully', 'success');
        await loadUsers();
    } catch (err) {
        showToast(err.message || 'Failed to save user', 'error');
    } finally {
        // Re-enable submit button
        if (submitBtn) {
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalText;
        }
    }
}

async function deleteUser(id) {
    const confirmed = await showConfirm('Delete User', 'Are you sure you want to delete this user? This action cannot be undone.');
    if (!confirmed) return;
    const formData = new FormData();
    formData.append('id', id);
    try {
        await fetchJson('../api/delete-user.php', { method: 'POST', body: formData });
        showToast('User deleted successfully', 'success');
        loadUsers();
    } catch (err) {
        showToast(err.message, 'error');
    }
}

function closeUserModal() { 
    closeModalSafe('userModal');
    const form = document.getElementById('userForm');
    if (form) form.reset();
}

// Analytics
async function loadAnalytics() {
    try {
        const response = await fetch('../api/get-analytics.php', { credentials: 'same-origin' });
        if (!response.ok) {
            throw new Error('Failed to fetch analytics');
        }
        
        const result = await response.json();
        console.log('Analytics response:', result);
        
        if (!result.success) {
            throw new Error(result.message || 'Analytics request failed');
        }
        
        const data = result.data || result;
        
        renderCategoryChart(data.categories || []);
        renderPopularApps(data.top_apps || []);
        renderRecentDownloads(data.recent_downloads || []);
    } catch (err) {
        console.error('Load analytics error:', err);
        showToast('Failed to load analytics: ' + err.message, 'error');
    }
}

function renderCategoryChart(categories) {
    const ctx = document.getElementById('categoryChart');
    if (!ctx) return;
    const labels = categories.map(c => c.category || 'Other');
    const values = categories.map(c => Number(c.downloads || 0));
    if (categoryChartInstance) categoryChartInstance.destroy();
    categoryChartInstance = new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels,
            datasets: [{ data: values, backgroundColor: ['#22c55e', '#14b8a6', '#6366f1', '#f59e0b', '#ef4444', '#0ea5e9'] }]
        },
        options: { plugins: { legend: { position: 'bottom' } }, responsive: true }
    });
}

function renderPopularApps(apps) {
    const container = document.getElementById('popularAppsList');
    if (!container) return;
    container.innerHTML = '';
    if (!apps.length) {
        container.innerHTML = '<div class="text-gray-500 text-sm">No data</div>';
        return;
    }
    apps.forEach(app => {
        // Fix icon URL - handle subdomain access
        let iconUrl = app.icon_url || '';
        if (iconUrl && !iconUrl.startsWith('http')) {
            // Check if we're on a subdomain
            const isSubdomain = window.location.hostname.includes('admin.');
            if (isSubdomain) {
                // On admin subdomain, use absolute URL to main domain
                const mainDomain = window.location.hostname.replace('admin.', '');
                if (!iconUrl.startsWith('/')) iconUrl = '/' + iconUrl;
                iconUrl = 'https://' + mainDomain + iconUrl;
            } else {
                // On main domain, use relative path
                if (!iconUrl.startsWith('../')) iconUrl = '../' + iconUrl;
            }
        }
        
        const row = document.createElement('div');
        row.className = 'flex items-center justify-between pb-3 border-b border-gray-100 last:border-0';
        row.innerHTML = `
            <div class="flex items-center gap-3">
                <img src="${iconUrl}" class="w-10 h-10 rounded-lg object-cover bg-gray-100" alt="${app.name}"
                     onerror="this.src='data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%22100%22 height=%22100%22%3E%3Crect fill=%22%2310B981%22 width=%22100%22 height=%22100%22/%3E%3Ctext x=%2250%25%22 y=%2250%25%22 dominant-baseline=%22middle%22 text-anchor=%22middle%22 font-size=%2240%22 fill=%22white%22%3E${app.name.charAt(0).toUpperCase()}%3C/text%3E%3C/svg%3E'">
                <div>
                    <p class="font-bold text-gray-900">${app.name}</p>
                    <p class="text-xs text-gray-500">${app.category || ''}</p>
                </div>
            </div>
            <span class="font-bold text-green-600 text-sm">${(app.downloads || 0).toLocaleString()}</span>`;
        container.appendChild(row);
    });
}

function renderRecentDownloads(items) {
    const container = document.getElementById('recentDownloads');
    if (!container) return;
    container.innerHTML = '';
    if (!items.length) {
        container.innerHTML = '<div class="text-gray-500 text-sm">No downloads yet</div>';
        return;
    }
    items.forEach(item => {
        // Fix icon URL - handle subdomain access
        let iconUrl = item.icon_url || '';
        if (iconUrl && !iconUrl.startsWith('http')) {
            // Check if we're on a subdomain
            const isSubdomain = window.location.hostname.includes('admin.');
            if (isSubdomain) {
                // On admin subdomain, use absolute URL to main domain
                const mainDomain = window.location.hostname.replace('admin.', '');
                if (!iconUrl.startsWith('/')) iconUrl = '/' + iconUrl;
                iconUrl = 'https://' + mainDomain + iconUrl;
            } else {
                // On main domain, use relative path
                if (!iconUrl.startsWith('../')) iconUrl = '../' + iconUrl;
            }
        }
        
        const row = document.createElement('div');
        row.className = 'flex items-center justify-between pb-3 border-b border-gray-100 last:border-0';
        row.innerHTML = `
            <div class="flex items-center gap-3">
                <img src="${iconUrl}" class="w-10 h-10 rounded-lg object-cover bg-gray-100" alt="${item.name}"
                     onerror="this.src='data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%22100%22 height=%22100%22%3E%3Crect fill=%22%2310B981%22 width=%22100%22 height=%22100%22/%3E%3Ctext x=%2250%25%22 y=%2250%25%22 dominant-baseline=%22middle%22 text-anchor=%22middle%22 font-size=%2240%22 fill=%22white%22%3E${item.name.charAt(0).toUpperCase()}%3C/text%3E%3C/svg%3E'">
                <div>
                    <p class="font-bold text-gray-900">${item.name}</p>
                    <p class="text-xs text-gray-500">${new Date(item.created_at).toLocaleString()}</p>
                </div>
            </div>
            <span class="text-xs text-gray-500">${item.ip_address || ''}</span>`;
        container.appendChild(row);
    });
}

function renderTrafficByCountry(countries) {
    const container = document.getElementById('trafficByCountry');
    if (!container) return;
    container.innerHTML = '';
    if (!countries.length) {
        container.innerHTML = '<div class="text-gray-500 text-sm">No traffic data yet</div>';
        return;
    }
    const maxVisits = Math.max(...countries.map(c => c.visits));
    countries.forEach((country, index) => {
        const percentage = (country.visits / maxVisits) * 100;
        const row = document.createElement('div');
        row.className = 'pb-3 border-b border-gray-100 last:border-0';
        row.innerHTML = `
            <div class="flex items-center justify-between mb-2">
                <div class="flex items-center gap-2">
                    <span class="font-bold text-gray-700 text-sm">${index + 1}.</span>
                    <span class="font-bold text-gray-900">${country.country}</span>
                </div>
                <span class="font-bold text-green-600">${country.visits.toLocaleString()}</span>
            </div>
            <div class="w-full bg-gray-200 rounded-full h-2">
                <div class="bg-green-600 h-2 rounded-full" style="width: ${percentage}%"></div>
            </div>`;
        container.appendChild(row);
    });
}

function renderTrafficByRegion(regions) {
    const container = document.getElementById('trafficByRegion');
    if (!container) return;
    container.innerHTML = '';
    if (!regions.length) {
        container.innerHTML = '<div class="text-gray-500 text-sm">No regional data yet</div>';
        return;
    }
    const maxVisits = Math.max(...regions.map(r => r.visits));
    regions.forEach((region, index) => {
        const percentage = (region.visits / maxVisits) * 100;
        const row = document.createElement('div');
        row.className = 'pb-3 border-b border-gray-100 last:border-0';
        row.innerHTML = `
            <div class="flex items-center justify-between mb-2">
                <div class="flex items-center gap-2">
                    <span class="font-bold text-gray-700 text-sm">${index + 1}.</span>
                    <div>
                        <p class="font-bold text-gray-900">${region.region}</p>
                        <p class="text-xs text-gray-500">${region.country}</p>
                    </div>
                </div>
                <span class="font-bold text-blue-600">${region.visits.toLocaleString()}</span>
            </div>
            <div class="w-full bg-gray-200 rounded-full h-2">
                <div class="bg-blue-600 h-2 rounded-full" style="width: ${percentage}%"></div>
            </div>`;
        container.appendChild(row);
    });
}

// Expose functions globally for inline onclick handlers
window.initDashboard = initDashboard;
window.switchTab = switchTab;
window.toggleMobileMenu = toggleMobileMenu;

window.showAddAppModal = showAddAppModal;
window.closeAppModal = closeAppModal;
window.saveApp = saveApp;
window.editApp = editApp;
window.deleteApp = deleteApp;

window.showAddBannerModal = showAddBannerModal;
window.closeBannerModal = closeBannerModal;
window.editBanner = editBanner;
window.saveBanner = saveBanner;
window.deleteBanner = deleteBanner;

window.showAddUserModal = showAddUserModal;
window.closeUserModal = closeUserModal;
window.saveUser = saveUser;
window.deleteUser = deleteUser;

window.uploadImage = uploadImage;
window.uploadAPK = uploadAPK;
window.loadGeoAnalytics = loadGeoAnalytics;

// File Manager exports
window.filterFiles = filterFiles;
window.viewFile = viewFile;
window.deleteUploadedFile = deleteUploadedFile;
window.showServerFilePicker = showServerFilePicker;
window.selectServerFile = selectServerFile;

// Geo Analytics
let geoTrendChartInstance = null;

async function loadGeoAnalytics() {
    try {
        const data = await fetchJson('../api/get-geo-analytics.php');
        
        console.log('Geo Analytics Data:', data);
        
        // Update stats cards
        document.getElementById('geoUniqueVisitors').textContent = data.uniqueVisitors.toLocaleString();
        document.getElementById('geoTotalVisits').textContent = data.totalVisits.toLocaleString();
        document.getElementById('geoNewToday').textContent = data.newToday.toLocaleString();
        document.getElementById('geoCountries').textContent = data.byCountry.length;
        
        // Render country list
        renderGeoCountryList(data.byCountry, data.totalVisits);
        
        // Render region list
        renderGeoRegionList(data.byRegion);
        
        // Render recent visitors
        renderRecentVisitors(data.recentVisitors);
        
        // Render trend chart
        renderGeoTrendChart(data.last30Days);
        
    } catch (err) {
        console.error('Load geo analytics error:', err);
        showToast('Failed to load geo analytics: ' + err.message, 'error');
    }
}

function renderGeoCountryList(countries, totalVisits) {
    const container = document.getElementById('geoCountryList');
    if (!container) return;
    
    if (!countries.length) {
        container.innerHTML = '<div class="text-gray-400 text-sm text-center py-4">No visitor data yet</div>';
        return;
    }
    
    const maxVisits = Math.max(...countries.map(c => c.visits));
    
    container.innerHTML = countries.map((country, index) => {
        const percentage = ((country.visits / totalVisits) * 100).toFixed(1);
        const barWidth = (country.visits / maxVisits) * 100;
        const colors = [
            'from-blue-500 to-blue-600',
            'from-green-500 to-green-600',
            'from-purple-500 to-purple-600',
            'from-orange-500 to-orange-600',
            'from-red-500 to-red-600',
            'from-pink-500 to-pink-600',
            'from-indigo-500 to-indigo-600',
            'from-yellow-500 to-yellow-600',
            'from-teal-500 to-teal-600',
            'from-cyan-500 to-cyan-600'
        ];
        const color = colors[index % colors.length];
        
        return `
            <div class="pb-3 border-b border-gray-100 last:border-0">
                <div class="flex items-center justify-between mb-2">
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 bg-gradient-to-br ${color} rounded-lg flex items-center justify-center text-white font-bold text-xs">
                            ${index + 1}
                        </div>
                        <div>
                            <span class="font-bold text-gray-900">${country.country || 'Unknown'}</span>
                            <p class="text-xs text-gray-500">${country.unique_users} unique • ${percentage}% of traffic</p>
                        </div>
                    </div>
                    <div class="text-right">
                        <span class="font-bold text-lg text-gray-900">${country.visits.toLocaleString()}</span>
                        <p class="text-xs text-gray-500">visits</p>
                    </div>
                </div>
                <div class="w-full bg-gray-200 rounded-full h-2">
                    <div class="bg-gradient-to-r ${color} h-2 rounded-full transition-all duration-500" style="width: ${barWidth}%"></div>
                </div>
            </div>`;
    }).join('');
}

function renderGeoRegionList(regions) {
    const container = document.getElementById('geoRegionList');
    if (!container) return;
    
    if (!regions.length) {
        container.innerHTML = '<div class="text-gray-400 text-sm text-center py-4">No regional data yet</div>';
        return;
    }
    
    container.innerHTML = regions.map((region, index) => {
        return `
            <div class="flex items-center justify-between pb-3 border-b border-gray-100 last:border-0">
                <div class="flex items-center gap-2">
                    <i class="ph-fill ph-map-pin text-blue-600"></i>
                    <div>
                        <span class="font-semibold text-gray-900 text-sm">${region.region || region.city || 'Unknown'}</span>
                        <p class="text-xs text-gray-500">${region.country}</p>
                    </div>
                </div>
                <div class="text-right">
                    <span class="font-bold text-gray-900">${region.visits}</span>
                    <p class="text-xs text-gray-500">${region.unique_users} unique</p>
                </div>
            </div>`;
    }).join('');
}

function renderRecentVisitors(visitors) {
    const container = document.getElementById('geoRecentVisitors');
    if (!container) return;
    
    if (!visitors.length) {
        container.innerHTML = '<div class="text-gray-400 text-sm text-center py-4">No visitor data yet</div>';
        return;
    }
    
    container.innerHTML = visitors.map(visitor => {
        const firstVisit = new Date(visitor.first_visit);
        const lastVisit = new Date(visitor.last_visit);
        const isNew = visitor.visit_count === 1;
        
        return `
            <div class="flex items-start gap-3 pb-3 border-b border-gray-100 last:border-0">
                <div class="w-10 h-10 bg-gradient-to-br from-purple-500 to-blue-500 rounded-lg flex items-center justify-center text-white flex-shrink-0">
                    <i class="ph-fill ph-user"></i>
                </div>
                <div class="flex-1 min-w-0">
                    <div class="flex items-center gap-2 mb-1">
                        <span class="font-mono text-xs text-gray-600">${visitor.ip_address}</span>
                        ${isNew ? '<span class="px-2 py-0.5 bg-green-100 text-green-700 text-xs font-semibold rounded">NEW</span>' : ''}
                    </div>
                    <div class="flex items-center gap-2 text-xs text-gray-500">
                        <i class="ph-fill ph-flag"></i>
                        <span>${visitor.country || 'Unknown'}</span>
                        ${visitor.region ? `<span>• ${visitor.region}</span>` : ''}
                    </div>
                    <div class="text-xs text-gray-400 mt-1">
                        ${visitor.visit_count} visit${visitor.visit_count > 1 ? 's' : ''} • Last: ${lastVisit.toLocaleString()}
                    </div>
                </div>
            </div>`;
    }).join('');
}

function renderGeoTrendChart(data) {
    const canvas = document.getElementById('geoTrendChart');
    if (!canvas) return;
    
    const ctx = canvas.getContext('2d');
    
    if (geoTrendChartInstance) {
        geoTrendChartInstance.destroy();
    }
    
    if (!data.length) {
        ctx.font = '14px sans-serif';
        ctx.fillStyle = '#9CA3AF';
        ctx.textAlign = 'center';
        ctx.fillText('No data available yet', canvas.width / 2, canvas.height / 2);
        return;
    }
    
    // Reverse to show oldest to newest
    data.reverse();
    
    geoTrendChartInstance = new Chart(ctx, {
        type: 'line',
        data: {
            labels: data.map(d => new Date(d.date).toLocaleDateString('en-US', { month: 'short', day: 'numeric' })),
            datasets: [
                {
                    label: 'Total Visits',
                    data: data.map(d => d.visits),
                    borderColor: 'rgb(59, 130, 246)',
                    backgroundColor: 'rgba(59, 130, 246, 0.1)',
                    tension: 0.4,
                    fill: true
                },
                {
                    label: 'Unique Visitors',
                    data: data.map(d => d.unique_visitors),
                    borderColor: 'rgb(16, 185, 129)',
                    backgroundColor: 'rgba(16, 185, 129, 0.1)',
                    tension: 0.4,
                    fill: true
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            plugins: {
                legend: {
                    display: true,
                    position: 'top'
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        precision: 0
                    }
                }
            }
        }
    });
}

// File Manager Functions
let currentFileFilter = 'all';
let allFiles = [];

async function loadFiles() {
    try {
        const response = await fetchJson('../api/get-files.php');
        
        if (!response.success) {
            throw new Error(response.message || 'Failed to load files');
        }
        
        allFiles = response.files || [];
        
        // Update stats
        const stats = response.stats || {};
        const totalCount = document.getElementById('totalFilesCount');
        const uploadsSizeEl = document.getElementById('uploadsSizeCount');
        const serverStorageEl = document.getElementById('serverStorageCount');
        const storagePercentageEl = document.getElementById('storagePercentage');
        const storageUsageTextEl = document.getElementById('storageUsageText');
        const freeSpaceTextEl = document.getElementById('freeSpaceText');
        const uploadsUsageTextEl = document.getElementById('uploadsUsageText');
        const progressBar = document.getElementById('storageProgressBar');
        
        if (totalCount) totalCount.textContent = stats.totalFiles || 0;
        if (uploadsSizeEl) uploadsSizeEl.textContent = stats.totalSizeFormatted || '0 MB';
        if (serverStorageEl) serverStorageEl.textContent = stats.diskTotalFormatted || '0 GB';
        if (storagePercentageEl) storagePercentageEl.textContent = `${stats.diskUsagePercent || 0}% used`;
        if (storageUsageTextEl) storageUsageTextEl.textContent = `${stats.diskUsedFormatted || '0 GB'} / ${stats.diskTotalFormatted || '0 GB'}`;
        if (freeSpaceTextEl) freeSpaceTextEl.textContent = `${stats.diskFreeFormatted || '0 GB'} free`;
        if (uploadsUsageTextEl) uploadsUsageTextEl.textContent = `Uploads: ${stats.totalSizeFormatted || '0 MB'}`;
        
        if (progressBar) {
            const usagePercent = stats.diskUsagePercent || 0;
            progressBar.style.width = `${usagePercent}%`;
            
            // Change color based on usage
            if (usagePercent > 90) {
                progressBar.className = 'bg-gradient-to-r from-red-500 to-red-600 h-4 rounded-full transition-all duration-500';
            } else if (usagePercent > 75) {
                progressBar.className = 'bg-gradient-to-r from-yellow-500 to-orange-500 h-4 rounded-full transition-all duration-500';
            } else {
                progressBar.className = 'bg-gradient-to-r from-green-500 to-blue-500 h-4 rounded-full transition-all duration-500';
            }
        }
        
        // Display all files initially
        displayFiles(allFiles);
        
    } catch (error) {
        console.error('Error loading files:', error);
        showToast('Failed to load files: ' + error.message, 'error');
        
        const container = document.getElementById('filesListContainer');
        if (container) {
            container.innerHTML = `
                <div class="text-center py-8 text-red-500">
                    <i class="ph-bold ph-warning text-5xl mb-2"></i>
                    <p class="font-bold">Failed to load files</p>
                    <p class="text-sm">${error.message}</p>
                </div>
            `;
        }
    }
}

async function loadFileManager() {
    try {
        const response = await fetch('/api/file-manager-bridge.php', {
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json'
            }
        });
        
        if (!response.ok) {
            throw new Error(`HTTP ${response.status}: ${response.statusText}`);
        }
        
        const data = await response.json();
        
        if (!data.success) {
            throw new Error(data.message || 'Failed to load files');
        }
        
        if (data.success) {
            allFiles = data.files || [];
            
            const totalCount = document.getElementById('totalFilesCount');
            if (totalCount) totalCount.textContent = data.total || 0;
            
            // Update storage info
            if (data.storage) {
                const storage = data.storage;
                const uploadsSizeEl = document.getElementById('uploadsSizeCount');
                const serverStorageEl = document.getElementById('serverStorageCount');
                const storagePercentageEl = document.getElementById('storagePercentage');
                const storageUsageTextEl = document.getElementById('storageUsageText');
                const freeSpaceTextEl = document.getElementById('freeSpaceText');
                const uploadsUsageTextEl = document.getElementById('uploadsUsageText');
                
                if (uploadsSizeEl) uploadsSizeEl.textContent = storage.totalSizeFormatted;
                if (serverStorageEl) serverStorageEl.textContent = storage.totalSpaceFormatted;
                if (storagePercentageEl) storagePercentageEl.textContent = `${storage.usedPercentage}% used`;
                if (storageUsageTextEl) storageUsageTextEl.textContent = `${storage.usedSpaceFormatted} / ${storage.totalSpaceFormatted}`;
                if (freeSpaceTextEl) freeSpaceTextEl.textContent = `${storage.freeSpaceFormatted} free`;
                if (uploadsUsageTextEl) uploadsUsageTextEl.textContent = `Uploads: ${storage.usedByAppFormatted}`;
                
                // Update progress bar
                const progressBar = document.getElementById('storageProgressBar');
                if (progressBar) {
                    progressBar.style.width = `${storage.usedPercentage}%`;
                    
                    // Change color based on usage
                    if (storage.usedPercentage > 90) {
                        progressBar.className = 'bg-gradient-to-r from-red-500 to-red-600 h-4 rounded-full transition-all duration-500';
                    } else if (storage.usedPercentage > 75) {
                        progressBar.className = 'bg-gradient-to-r from-yellow-500 to-orange-500 h-4 rounded-full transition-all duration-500';
                    } else {
                        progressBar.className = 'bg-gradient-to-r from-green-500 to-blue-500 h-4 rounded-full transition-all duration-500';
                    }
                }
            }
            
            // Force filesTab to be visible
            const filesTab = document.getElementById('filesTab');
            if (filesTab) {
                filesTab.classList.add('active');
                filesTab.style.display = 'block';
            }
            
            displayFiles(data.files || []);
            
            // Force refresh after render
            setTimeout(() => {
                const container = document.getElementById('filesListContainer');
                if (container && container.children.length === 0) {
                    console.error('[FileManager] Container empty after render!');
                    displayFiles(data.files || []);
                }
            }, 200);
        }
    } catch (error) {
        console.error('Error loading files:', error);
        showToast('Failed to load files: ' + error.message, 'error');
        
        // Show error in container
        const container = document.getElementById('filesListContainer');
        if (container) {
            container.innerHTML = `
                <div class="text-center py-8 text-red-500">
                    <i class="ph-bold ph-warning text-5xl mb-2"></i>
                    <p class="font-bold">Failed to load files</p>
                    <p class="text-sm">${error.message}</p>
                </div>
            `;
        }
    }
}

function filterFiles(type) {
    currentFileFilter = type;
    
    // Update active button
    document.querySelectorAll('.file-filter-btn').forEach(btn => {
        btn.classList.remove('border-blue-500', 'text-blue-600');
        btn.classList.add('border-transparent');
    });
    event.target.classList.remove('border-transparent');
    event.target.classList.add('border-blue-500', 'text-blue-600');
    
    // Filter and display
    const filtered = type === 'all' 
        ? allFiles 
        : allFiles.filter(file => file.type === type);
    
    displayFiles(filtered);
}

function displayFiles(files) {
    const container = document.getElementById('filesListContainer');
    
    if (!container) {
        return;
    }
    
    // Clear and prepare container
    container.style.cssText = '';
    container.className = '';
    
    if (!files || files.length === 0) {
        container.innerHTML = '<div class="text-center py-8 text-gray-500"><i class="ph-bold ph-folder-open text-5xl mb-2"></i><p>No files found</p></div>';
        return;
    }
    
    let html = '<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">';
    
    files.forEach(file => {
        const isImage = file.type === 'apps' || file.type === 'banners';
        const canDelete = file.canDelete;
        // Fix path for admin panel - add ../ prefix and handle subdomain access
        let displayPath = file.path.startsWith('../') ? file.path : '../' + file.path;
        
        // Handle subdomain access for apps and banners images
        if (isImage) {
            const isSubdomain = window.location.hostname.includes('admin.');
            if (isSubdomain) {
                const mainDomain = window.location.hostname.replace('admin.', '');
                // Convert relative path to absolute
                let absPath = displayPath.replace(/^\.\.\//,'').replace(/^\//,'');
                absPath = '/' + absPath;
                displayPath = 'https://' + mainDomain + absPath;
            }
        }
        
        html += `
            <div class="bg-white rounded-lg border border-gray-200 shadow-sm overflow-hidden hover:shadow-md transition">
                ${isImage ? `
                    <div class="h-40 bg-gray-100 flex items-center justify-center overflow-hidden">
                        <img src="${displayPath}" alt="${file.name}" class="max-w-full max-h-full object-contain" loading="lazy">
                    </div>
                ` : `
                    <div class="h-40 bg-gradient-to-br from-green-50 to-green-100 flex items-center justify-center">
                        <i class="ph-fill ph-android-logo text-6xl text-green-600"></i>
                    </div>
                `}
                
                <div class="p-4">
                    <h3 class="text-sm font-bold text-gray-800 truncate">${file.name}</h3>
                    <p class="text-xs text-gray-500">${file.sizeFormatted}</p>
                    <p class="text-xs text-gray-400">${file.modifiedFormatted}</p>
                    
                    <div class="flex gap-2 mt-3">
                        <button onclick="window.open('${displayPath}', '_blank')" class="flex-1 bg-blue-500 hover:bg-blue-600 text-white text-xs font-semibold py-2 px-3 rounded">
                            <i class="ph-bold ph-eye"></i> View
                        </button>
                        ${canDelete ? `
                            <button onclick="deleteUploadedFile('${file.path}', '${file.name}')" class="bg-red-500 hover:bg-red-600 text-white text-xs font-semibold py-2 px-3 rounded">
                                <i class="ph-bold ph-trash"></i>
                            </button>
                        ` : `
                            <button disabled class="bg-gray-300 text-gray-500 text-xs font-semibold py-2 px-3 rounded cursor-not-allowed">
                                <i class="ph-bold ph-lock"></i>
                            </button>
                        `}
                    </div>
                </div>
            </div>
        `;
    });
    
    html += '</div>';
    container.innerHTML = html;
}

function viewFile(path) {
    // Create modal for viewing image
    const modal = document.createElement('div');
    modal.className = 'fixed inset-0 bg-black bg-opacity-75 flex items-center justify-center z-50 p-4';
    modal.onclick = () => modal.remove();
    
    // Handle subdomain access
    let imagePath = path;
    const isSubdomain = window.location.hostname.includes('admin.');
    if (isSubdomain) {
        const mainDomain = window.location.hostname.replace('admin.', '');
        if (!imagePath.startsWith('/')) imagePath = '/' + imagePath;
        imagePath = 'https://' + mainDomain + imagePath;
    } else {
        if (imagePath.startsWith('/')) imagePath = imagePath;
        else imagePath = '/' + imagePath;
    }
    
    modal.innerHTML = `
        <div class="max-w-4xl max-h-full">
            <img src="${imagePath}" class="max-w-full max-h-[90vh] object-contain rounded-lg shadow-2xl" onclick="event.stopPropagation()">
        </div>
    `;
    
    document.body.appendChild(modal);
}

async function deleteUploadedFile(path, fileName) {
    const confirmed = await showConfirm('Delete File', `Delete "${fileName}"? This action cannot be undone.`);
    if (!confirmed) return;
    
    try {
        const formData = new FormData();
        formData.append('file_path', path);
        
        const response = await fetch('../api/delete-file.php', {
            method: 'POST',
            credentials: 'same-origin',
            body: formData
        });
        
        const data = await response.json();
        
        if (data.success) {
            showToast('File deleted successfully', 'success');
            loadFiles(); // Reload files
        } else {
            showToast(data.error || 'Failed to delete file', 'error');
        }
    } catch (error) {
        console.error('Error deleting file:', error);
        showToast('Failed to delete file', 'error');
    }
}

// Server File Picker
async function showServerFilePicker(fileType, targetInputId, previewId) {
    try {
        const response = await fetchJson('../api/get-files.php');
        
        if (!response.success) {
            showToast('Failed to load files', 'error');
            return;
        }
        
        // Filter files by type
        const files = response.files.filter(f => f.type === fileType);
        
        if (files.length === 0) {
            showToast(`No ${fileType} files found on server`, 'info');
            return;
        }
        
        // Create modal
        const modal = document.createElement('div');
        modal.className = 'fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-[70] p-4';
        modal.onclick = (e) => {
            if (e.target === modal) modal.remove();
        };
        
        const isImage = fileType === 'apps' || fileType === 'banners';
        
        modal.innerHTML = `
            <div class="bg-white rounded-xl max-w-4xl w-full max-h-[90vh] overflow-hidden flex flex-col" onclick="event.stopPropagation()">
                <div class="p-6 border-b border-gray-200 flex items-center justify-between">
                    <h3 class="text-xl font-bold text-gray-800">Pick ${fileType === 'apks' ? 'APK' : 'File'} from Server</h3>
                    <button onclick="this.closest('.fixed').remove()" class="text-gray-400 hover:text-gray-600">
                        <i class="ph-bold ph-x text-2xl"></i>
                    </button>
                </div>
                
                <div class="p-6 overflow-y-auto flex-1">
                    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
                        ${files.map(file => {
                            // Prepare image URL with subdomain handling
                            let imgUrl = file.path;
                            const isSubdomainContext = window.location.hostname.includes('admin.');
                            if (isImage && !imgUrl.startsWith('http')) {
                                if (isSubdomainContext) {
                                    const mainDomain = window.location.hostname.replace('admin.', '');
                                    if (!imgUrl.startsWith('/')) imgUrl = '/' + imgUrl;
                                    imgUrl = 'https://' + mainDomain + imgUrl;
                                } else {
                                    imgUrl = '../' + imgUrl;
                                }
                            }
                            return `
                            <div class="group cursor-pointer border-2 border-gray-200 rounded-lg overflow-hidden hover:border-green-500 transition" onclick="selectServerFile('${file.path}', '${targetInputId}', '${previewId || ''}')">
                                ${isImage ? `
                                    <div class="h-32 bg-gray-100 flex items-center justify-center overflow-hidden">
                                        <img src="${imgUrl}" alt="${file.name}" class="max-w-full max-h-full object-contain" onerror="this.src='data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%22100%22 height=%22100%22%3E%3Crect fill=%22%23ddd%22 width=%22100%22 height=%22100%22/%3E%3C/svg%3E'">
                                    </div>
                                ` : `
                                    <div class="h-32 bg-gradient-to-br from-green-50 to-green-100 flex items-center justify-center">
                                        <i class="ph-fill ph-android-logo text-5xl text-green-600"></i>
                                    </div>
                                `}
                                <div class="p-2 bg-white">
                                    <p class="text-xs font-semibold text-gray-800 truncate" title="${file.name}">${file.name}</p>
                                    <p class="text-xs text-gray-500">${file.sizeFormatted}</p>
                                    <p class="text-xs text-gray-400">${file.modifiedFormatted}</p>
                                </div>
                            </div>
                        `;
                        }).join('')}
                    </div>
                </div>
            </div>
        `;
        
        document.body.appendChild(modal);
    } catch (error) {
        console.error('Error showing file picker:', error);
        showToast('Failed to load files', 'error');
    }
}

function selectServerFile(path, targetInputId, previewId) {
    // Set the file path in the input (add ../ prefix)
    const inputPath = path.startsWith('../') ? path : '../' + path;
    document.getElementById(targetInputId).value = inputPath;
    
    // Show preview if preview element exists (for images)
    if (previewId) {
        const previewEl = document.getElementById(previewId);
        if (previewEl) {
            previewEl.classList.remove('hidden');
            const img = previewEl.querySelector('img');
            if (img) {
                // Handle subdomain access with absolute URLs
                let imageUrl = inputPath;
                const isSubdomain = window.location.hostname.includes('admin.');
                if (isSubdomain) {
                    const mainDomain = window.location.hostname.replace('admin.', '');
                    // Convert relative path to absolute
                    let absPath = inputPath.replace(/^\.\.\//,'').replace(/^\//,'');
                    absPath = '/' + absPath;
                    imageUrl = 'https://' + mainDomain + absPath;
                }
                img.src = imageUrl;
            }
        }
    }
    
    // Close modal
    document.querySelector('.fixed.inset-0.bg-black.bg-opacity-50')?.remove();
    
    showToast('File selected from server!', 'success');
}

// Modal helpers - Safe for all devices
function openModalSafe(id) {
    const modal = document.getElementById(id);
    if (!modal) {
        console.error('Modal not found:', id);
        return;
    }
    
    // Use both methods for maximum compatibility
    modal.style.display = 'flex';
    modal.classList.remove('hidden');
    modal.classList.add('flex');
    
    // Ensure modal is visible and on top
    modal.style.position = 'fixed';
    modal.style.zIndex = '60';
}

function closeModalSafe(id) {
    const modal = document.getElementById(id);
    if (!modal) return;
    
    // Use both methods for maximum compatibility
    modal.style.display = 'none';
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}

function openModal(id) {
    openModalSafe(id);
}

function closeModal(id) {
    closeModalSafe(id);
}
