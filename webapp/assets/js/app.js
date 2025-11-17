// Prompnotary - Main JavaScript

const API_BASE = '/api/v1';

// Get API token from localStorage
function getToken() {
    return localStorage.getItem('api_token') || localStorage.getItem('jwt_token');
}

// Set API token
function setToken(token, type = 'api') {
    const key = type === 'jwt' ? 'jwt_token' : 'api_token';
    localStorage.setItem(key, token);
}

// Remove token
function removeToken() {
    localStorage.removeItem('api_token');
    localStorage.removeItem('jwt_token');
}

// API Request Helper
async function apiRequest(endpoint, options = {}) {
    const token = getToken();
    const headers = {
        'Content-Type': 'application/json',
        ...options.headers
    };

    if (token) {
        headers['Authorization'] = `Bearer ${token}`;
    }

    try {
        const response = await fetch(`${API_BASE}${endpoint}`, {
            ...options,
            headers
        });

        const data = await response.json();

        if (!response.ok) {
            throw new Error(data.error?.message || 'Request failed');
        }

        return data;
    } catch (error) {
        console.error('API Error:', error);
        throw error;
    }
}

// Show alert message
function showAlert(message, type = 'info') {
    const alertDiv = document.createElement('div');
    alertDiv.className = `alert alert-${type}`;
    alertDiv.textContent = message;

    const container = document.querySelector('.container') || document.body;
    container.insertBefore(alertDiv, container.firstChild);

    setTimeout(() => {
        alertDiv.remove();
    }, 5000);
}

// File upload handler
function setupFileUpload(uploadAreaId, fileInputId, onFileSelect) {
    const uploadArea = document.getElementById(uploadAreaId);
    const fileInput = document.getElementById(fileInputId);

    if (!uploadArea || !fileInput) return;

    uploadArea.addEventListener('click', () => {
        fileInput.click();
    });

    fileInput.addEventListener('change', (e) => {
        const file = e.target.files[0];
        if (file && onFileSelect) {
            onFileSelect(file);
        }
    });

    // Drag and drop
    uploadArea.addEventListener('dragover', (e) => {
        e.preventDefault();
        uploadArea.classList.add('active');
    });

    uploadArea.addEventListener('dragleave', () => {
        uploadArea.classList.remove('active');
    });

    uploadArea.addEventListener('drop', (e) => {
        e.preventDefault();
        uploadArea.classList.remove('active');

        const file = e.dataTransfer.files[0];
        if (file && onFileSelect) {
            fileInput.files = e.dataTransfer.files;
            onFileSelect(file);
        }
    });
}

// Calculate file hash (SHA-256)
async function calculateFileHash(file) {
    const buffer = await file.arrayBuffer();
    const hashBuffer = await crypto.subtle.digest('SHA-256', buffer);
    const hashArray = Array.from(new Uint8Array(hashBuffer));
    const hashHex = hashArray.map(b => b.toString(16).padStart(2, '0')).join('');
    return hashHex;
}

// Format date
function formatDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleString();
}

// Format file size
function formatFileSize(bytes) {
    if (bytes === 0) return '0 Bytes';
    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return Math.round(bytes / Math.pow(k, i) * 100) / 100 + ' ' + sizes[i];
}

// Copy to clipboard
function copyToClipboard(text) {
    navigator.clipboard.writeText(text).then(() => {
        showAlert('Copied to clipboard!', 'success');
    }).catch(err => {
        console.error('Failed to copy:', err);
        showAlert('Failed to copy to clipboard', 'error');
    });
}

// Check authentication
async function checkAuth() {
    const token = getToken();
    if (!token) {
        return false;
    }

    try {
        const response = await apiRequest('/auth.php?action=verify');
        return response.success;
    } catch (error) {
        removeToken();
        return false;
    }
}

// Logout
function logout() {
    removeToken();
    window.location.href = '/login.php';
}

// Export functions for global use
window.Prompnotary = {
    apiRequest,
    showAlert,
    setupFileUpload,
    calculateFileHash,
    formatDate,
    formatFileSize,
    copyToClipboard,
    checkAuth,
    logout,
    getToken,
    setToken,
    removeToken
};
