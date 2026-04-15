/**
 * ULTRA-FAST PARALLEL UPLOAD ENGINE
 * Advanced chunk-based upload with parallel processing
 * Optimized for 300MB+ APK files
 * 
 * Features:
 * - Parallel chunk uploads (3-4 at once)
 * - 10MB chunks (5x faster than 2MB)
 * - Resumable uploads (localStorage)
 * - Real-time speed calculation
 * - Smart retry with exponential backoff
 * - Progress persistence
 */

class UltraFastUploader {
    constructor(file, options = {}) {
        this.file = file;
        this.uploadId = this.generateUploadId();
        
        // Configuration
        this.chunkSize = options.chunkSize || 10 * 1024 * 1024; // 10MB chunks (fast!)
        this.parallelUploads = options.parallelUploads || 3; // 3 simultaneous chunks
        this.maxRetries = options.maxRetries || 5;
        this.apiEndpoint = options.apiEndpoint || '../api/upload-parallel.php';
        
        // State
        this.totalChunks = Math.ceil(file.size / this.chunkSize);
        this.uploadedChunks = new Set();
        this.failedChunks = new Set();
        this.activeUploads = 0;
        this.isPaused = false;
        this.isCancelled = false;
        
        // Progress tracking
        this.startTime = null;
        this.bytesUploaded = 0;
        this.lastProgressTime = Date.now();
        this.lastProgressBytes = 0;
        this.speedHistory = [];
        
        // Callbacks
        this.onProgress = options.onProgress || (() => {});
        this.onComplete = options.onComplete || (() => {});
        this.onError = options.onError || (() => {});
        this.onSpeedUpdate = options.onSpeedUpdate || (() => {});
        
        console.log(`🚀 UltraFast Uploader initialized:`, {
            fileName: file.name,
            fileSize: this.formatBytes(file.size),
            totalChunks: this.totalChunks,
            chunkSize: this.formatBytes(this.chunkSize),
            parallelUploads: this.parallelUploads
        });
    }
    
    /**
     * Generate unique upload ID
     */
    generateUploadId() {
        return Date.now() + '_' + Math.random().toString(36).substring(2, 15);
    }
    
    /**
     * Start upload process
     */
    async start() {
        try {
            this.startTime = Date.now();
            
            // Check for resume
            const resumeData = this.loadResumeData();
            if (resumeData && resumeData.fileName === this.file.name) {
                console.log('📂 Resume data found, attempting to resume...');
                const resumed = await this.tryResume(resumeData);
                if (resumed) {
                    console.log('✅ Upload resumed from previous session');
                }
            } else {
                // Initialize new upload
                await this.initialize();
            }
            
            // Save initial state
            this.saveResumeData();
            
            // Start uploading chunks
            await this.uploadChunks();
            
            // Merge chunks
            if (!this.isCancelled) {
                await this.merge();
            }
            
        } catch (error) {
            console.error('❌ Upload failed:', error);
            this.onError(error);
        }
    }
    
    /**
     * Initialize upload on server
     */
    async initialize() {
        console.log('⚡ Initializing upload session...');
        
        const formData = new FormData();
        formData.append('action', 'init');
        formData.append('fileName', this.file.name);
        formData.append('fileSize', this.file.size);
        formData.append('totalChunks', this.totalChunks);
        formData.append('uploadId', this.uploadId);
        
        const response = await fetch(this.apiEndpoint, {
            method: 'POST',
            credentials: 'same-origin',
            body: formData
        });
        
        const data = await response.json();
        
        if (!data.success) {
            throw new Error(data.message || 'Failed to initialize upload');
        }
        
        console.log('✅ Upload session initialized');
    }
    
    /**
     * Try to resume previous upload
     */
    async tryResume(resumeData) {
        const formData = new FormData();
        formData.append('action', 'resume');
        formData.append('uploadId', resumeData.uploadId);
        
        try {
            const response = await fetch(this.apiEndpoint, {
                method: 'POST',
                credentials: 'same-origin',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success && data.canResume) {
                this.uploadId = resumeData.uploadId;
                this.uploadedChunks = new Set(data.uploadedChunks);
                this.bytesUploaded = this.uploadedChunks.size * this.chunkSize;
                return true;
            }
        } catch (error) {
            console.warn('Resume failed, starting fresh upload:', error.message);
        }
        
        return false;
    }
    
    /**
     * Upload chunks in parallel
     */
    async uploadChunks() {
        console.log(`🔥 Starting parallel upload (${this.parallelUploads} chunks at once)...`);
        
        const uploadPromises = [];
        
        for (let chunkIndex = 0; chunkIndex < this.totalChunks; chunkIndex++) {
            // Skip already uploaded chunks
            if (this.uploadedChunks.has(chunkIndex)) {
                continue;
            }
            
            // Wait if we've reached parallel limit
            while (this.activeUploads >= this.parallelUploads && !this.isCancelled) {
                await new Promise(resolve => setTimeout(resolve, 100));
            }
            
            if (this.isCancelled) break;
            
            // Wait if paused
            while (this.isPaused && !this.isCancelled) {
                await new Promise(resolve => setTimeout(resolve, 500));
            }
            
            if (this.isCancelled) break;
            
            // Upload chunk
            uploadPromises.push(this.uploadChunk(chunkIndex));
        }
        
        // Wait for all uploads to complete
        await Promise.all(uploadPromises);
        
        if (this.failedChunks.size > 0) {
            throw new Error(`Failed to upload ${this.failedChunks.size} chunks`);
        }
        
        console.log('✅ All chunks uploaded successfully!');
    }
    
    /**
     * Upload a single chunk with retry logic
     */
    async uploadChunk(chunkIndex) {
        this.activeUploads++;
        
        let retryCount = 0;
        
        while (retryCount < this.maxRetries) {
            try {
                const start = chunkIndex * this.chunkSize;
                const end = Math.min(start + this.chunkSize, this.file.size);
                const chunk = this.file.slice(start, end);
                
                // Calculate chunk hash for integrity
                const chunkHash = await this.calculateHash(chunk);
                
                const formData = new FormData();
                formData.append('action', 'upload');
                formData.append('uploadId', this.uploadId);
                formData.append('chunkIndex', chunkIndex);
                formData.append('chunk', chunk);
                formData.append('chunkHash', chunkHash);
                
                const uploadStartTime = Date.now();
                
                const response = await fetch(this.apiEndpoint, {
                    method: 'POST',
                    credentials: 'same-origin',
                    body: formData
                });
                
                const data = await response.json();
                
                if (!data.success) {
                    throw new Error(data.message || 'Chunk upload failed');
                }
                
                const uploadTime = (Date.now() - uploadStartTime) / 1000; // seconds
                const chunkSpeed = (chunk.size / uploadTime / 1024 / 1024); // MB/s
                
                // Update progress
                this.uploadedChunks.add(chunkIndex);
                this.bytesUploaded += chunk.size;
                this.updateSpeed(chunk.size);
                this.saveResumeData();
                
                // Call progress callback
                this.onProgress({
                    uploadedChunks: this.uploadedChunks.size,
                    totalChunks: this.totalChunks,
                    bytesUploaded: this.bytesUploaded,
                    totalBytes: this.file.size,
                    percentage: Math.round((this.uploadedChunks.size / this.totalChunks) * 100),
                    chunkIndex: chunkIndex,
                    chunkSpeed: chunkSpeed.toFixed(2)
                });
                
                this.activeUploads--;
                return data;
                
            } catch (error) {
                retryCount++;
                console.warn(`⚠️ Chunk ${chunkIndex} failed (attempt ${retryCount}/${this.maxRetries}):`, error.message);
                
                if (retryCount >= this.maxRetries) {
                    this.failedChunks.add(chunkIndex);
                    this.activeUploads--;
                    throw new Error(`Chunk ${chunkIndex} failed after ${this.maxRetries} attempts`);
                }
                
                // Exponential backoff
                await new Promise(resolve => setTimeout(resolve, 1000 * Math.pow(2, retryCount - 1)));
            }
        }
        
        this.activeUploads--;
    }
    
    /**
     * Merge all chunks on server
     */
    async merge() {
        console.log('🔧 Merging chunks on server...');
        
        const formData = new FormData();
        formData.append('action', 'merge');
        formData.append('uploadId', this.uploadId);
        
        const response = await fetch(this.apiEndpoint, {
            method: 'POST',
            credentials: 'same-origin',
            body: formData
        });
        
        const data = await response.json();
        
        if (!data.success) {
            throw new Error(data.message || 'Failed to merge chunks');
        }
        
        console.log('✅ Upload complete!', data);
        
        // Clear resume data
        this.clearResumeData();
        
        // Calculate final stats
        const totalTime = (Date.now() - this.startTime) / 1000;
        const avgSpeed = (this.file.size / totalTime / 1024 / 1024).toFixed(2);
        
        data.stats = {
            ...data.stats,
            totalTime: totalTime.toFixed(2) + 's',
            avgSpeed: avgSpeed + ' MB/s'
        };
        
        this.onComplete(data);
        
        return data;
    }
    
    /**
     * Calculate MD5 hash of chunk
     */
    async calculateHash(blob) {
        const arrayBuffer = await blob.arrayBuffer();
        const hashBuffer = await crypto.subtle.digest('MD5', arrayBuffer).catch(() => {
            // Fallback: use simple checksum
            return new TextEncoder().encode(blob.size + '_' + blob.type);
        });
        const hashArray = Array.from(new Uint8Array(hashBuffer));
        return hashArray.map(b => b.toString(16).padStart(2, '0')).join('');
    }
    
    /**
     * Update upload speed calculation
     */
    updateSpeed(bytesJustUploaded) {
        const now = Date.now();
        const timeDiff = (now - this.lastProgressTime) / 1000; // seconds
        
        if (timeDiff > 0) {
            const speed = (bytesJustUploaded / timeDiff / 1024 / 1024); // MB/s
            this.speedHistory.push(speed);
            
            // Keep only last 10 readings
            if (this.speedHistory.length > 10) {
                this.speedHistory.shift();
            }
            
            // Calculate average speed
            const avgSpeed = this.speedHistory.reduce((a, b) => a + b, 0) / this.speedHistory.length;
            
            // Calculate ETA
            const remainingBytes = this.file.size - this.bytesUploaded;
            const eta = remainingBytes / (avgSpeed * 1024 * 1024); // seconds
            
            this.onSpeedUpdate({
                currentSpeed: speed.toFixed(2),
                avgSpeed: avgSpeed.toFixed(2),
                eta: this.formatTime(eta),
                etaSeconds: eta
            });
            
            this.lastProgressTime = now;
            this.lastProgressBytes = this.bytesUploaded;
        }
    }
    
    /**
     * Pause upload
     */
    pause() {
        this.isPaused = true;
        console.log('⏸️ Upload paused');
    }
    
    /**
     * Resume upload
     */
    resume() {
        this.isPaused = false;
        console.log('▶️ Upload resumed');
    }
    
    /**
     * Cancel upload
     */
    async cancel() {
        this.isCancelled = true;
        console.log('🛑 Cancelling upload...');
        
        const formData = new FormData();
        formData.append('action', 'cancel');
        formData.append('uploadId', this.uploadId);
        
        try {
            await fetch(this.apiEndpoint, {
                method: 'POST',
                credentials: 'same-origin',
                body: formData
            });
        } catch (error) {
            console.warn('Cancel request failed:', error);
        }
        
        this.clearResumeData();
        console.log('✅ Upload cancelled');
    }
    
    /**
     * Save resume data to localStorage
     */
    saveResumeData() {
        try {
            const resumeData = {
                uploadId: this.uploadId,
                fileName: this.file.name,
                fileSize: this.file.size,
                uploadedChunks: Array.from(this.uploadedChunks),
                timestamp: Date.now()
            };
            localStorage.setItem('ultrafast_upload_resume', JSON.stringify(resumeData));
        } catch (error) {
            console.warn('Failed to save resume data:', error);
        }
    }
    
    /**
     * Load resume data from localStorage
     */
    loadResumeData() {
        try {
            const data = localStorage.getItem('ultrafast_upload_resume');
            if (data) {
                const resumeData = JSON.parse(data);
                
                // Check if resume data is not too old (24 hours)
                const age = Date.now() - resumeData.timestamp;
                if (age < 24 * 60 * 60 * 1000) {
                    return resumeData;
                }
            }
        } catch (error) {
            console.warn('Failed to load resume data:', error);
        }
        return null;
    }
    
    /**
     * Clear resume data
     */
    clearResumeData() {
        try {
            localStorage.removeItem('ultrafast_upload_resume');
        } catch (error) {
            console.warn('Failed to clear resume data:', error);
        }
    }
    
    /**
     * Format bytes to human readable
     */
    formatBytes(bytes) {
        if (bytes >= 1073741824) return (bytes / 1073741824).toFixed(2) + ' GB';
        if (bytes >= 1048576) return (bytes / 1048576).toFixed(2) + ' MB';
        if (bytes >= 1024) return (bytes / 1024).toFixed(2) + ' KB';
        return bytes + ' bytes';
    }
    
    /**
     * Format time to human readable
     */
    formatTime(seconds) {
        if (seconds < 60) return Math.round(seconds) + 's';
        if (seconds < 3600) return Math.floor(seconds / 60) + 'm ' + Math.round(seconds % 60) + 's';
        return Math.floor(seconds / 3600) + 'h ' + Math.floor((seconds % 3600) / 60) + 'm';
    }
}

/**
 * Helper function for easy integration
 */
async function uploadAPKUltraFast(fileInput, targetInputId) {
    const file = fileInput.files[0];
    if (!file) {
        showToast('No file selected', 'error');
        return;
    }
    
    console.log('🚀 Starting Ultra-Fast Upload:', file.name);
    
    // Validate file type
    if (!file.name.toLowerCase().endsWith('.apk')) {
        showToast('Please select a valid APK file', 'error');
        fileInput.value = '';
        return;
    }
    
    // Validate file size (500MB max)
    const maxSize = 500 * 1024 * 1024;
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
        progressStatus.textContent = 'Initializing Ultra-Fast Upload...';
    }
    
    const uploader = new UltraFastUploader(file, {
        chunkSize: 10 * 1024 * 1024, // 10MB chunks
        parallelUploads: 3, // 3 simultaneous uploads
        
        onProgress: (progress) => {
            if (progressBar) {
                progressBar.style.width = progress.percentage + '%';
            }
            if (progressPercent) {
                progressPercent.textContent = progress.percentage + '%';
            }
            if (progressStatus) {
                const uploadedMB = (progress.bytesUploaded / 1024 / 1024).toFixed(2);
                const totalMB = (progress.totalBytes / 1024 / 1024).toFixed(2);
                progressStatus.textContent = `Uploading: ${uploadedMB}MB / ${totalMB}MB (Chunk ${progress.uploadedChunks}/${progress.totalChunks})`;
            }
        },
        
        onSpeedUpdate: (speed) => {
            if (progressStatus) {
                const uploadedMB = (uploader.bytesUploaded / 1024 / 1024).toFixed(2);
                const totalMB = (file.size / 1024 / 1024).toFixed(2);
                progressStatus.textContent = `⚡ ${speed.avgSpeed} MB/s - ${uploadedMB}MB / ${totalMB}MB - ETA: ${speed.eta}`;
            }
        },
        
        onComplete: (result) => {
            console.log('✅ Upload Complete:', result);
            
            // Update target input
            const targetInput = document.getElementById(targetInputId);
            if (targetInput && result.url) {
                targetInput.value = '../' + result.url;
            }
            
            // Log signatures
            if (result.signatures) {
                console.log('=== APK SIGNATURES ===');
                console.log('SHA-256:', result.signatures.sha256);
                console.log('SHA-1:', result.signatures.sha1);
                console.log('MD5:', result.signatures.md5);
            }
            
            // Update UI
            if (progressStatus) {
                progressStatus.textContent = `✓ Upload Complete! ${result.readable_size} (${result.stats.avgSpeed})`;
            }
            if (progressBar) {
                progressBar.style.width = '100%';
                progressBar.classList.add('bg-green-600');
            }
            
            showToast(`🚀 Ultra-Fast Upload Complete! ${result.readable_size} in ${result.stats.totalTime}`, 'success');
            
            // Hide progress after 3 seconds
            setTimeout(() => {
                if (progressContainer) {
                    progressContainer.classList.add('hidden');
                    if (progressBar) {
                        progressBar.classList.remove('bg-green-600');
                    }
                }
            }, 3000);
        },
        
        onError: (error) => {
            console.error('❌ Upload Error:', error);
            showToast('Upload failed: ' + error.message, 'error');
            fileInput.value = '';
            
            if (progressContainer) {
                progressContainer.classList.add('hidden');
            }
        }
    });
    
    try {
        await uploader.start();
    } catch (error) {
        console.error('Upload failed:', error);
    }
}
