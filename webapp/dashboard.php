<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Prompnotary</title>
    <link rel="stylesheet" href="/webapp/assets/css/style.css">
</head>
<body>
    <header class="header">
        <nav class="nav">
            <a href="/" class="logo">
                <span class="logo-icon">🔒</span>
                Prompnotary
            </a>
            <ul class="nav-links">
                <li><a href="/webapp/dashboard.php">Dashboard</a></li>
                <li><a href="/webapp/verify.php">Verify</a></li>
                <li><a href="#" onclick="Prompnotary.logout(); return false;">Logout</a></li>
            </ul>
        </nav>
    </header>

    <div class="container">
        <div class="card">
            <div class="card-header">
                <h1 class="card-title">Notarize Document</h1>
                <p>Upload a document to notarize it on the blockchain</p>
            </div>

            <div class="file-upload" id="uploadArea">
                <div class="file-upload-icon">📄</div>
                <h3>Drop document here or click to browse</h3>
                <p style="color: #666; margin-top: 0.5rem;">Maximum file size: 10MB</p>
            </div>
            <input type="file" id="fileInput" style="display: none;">

            <div id="selectedFile" style="display: none; margin-top: 1.5rem;">
                <div style="background: #f0f4ff; padding: 1rem; border-radius: 4px; margin-bottom: 1rem;">
                    <strong>Selected File:</strong> <span id="fileName"></span><br>
                    <strong>Size:</strong> <span id="fileSize"></span>
                </div>

                <div class="form-group">
                    <label class="form-label" for="description">Description (optional)</label>
                    <textarea id="description" class="form-textarea" placeholder="Enter a description for this document"></textarea>
                </div>

                <button id="notarizeBtn" class="btn btn-primary btn-block">
                    Notarize Document
                </button>
            </div>

            <div id="notarizeResult" style="display: none; margin-top: 2rem;"></div>
        </div>

        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Your API Token</h2>
                <p>Use this token to access the API programmatically</p>
            </div>

            <div style="display: flex; gap: 0.5rem; margin-bottom: 1rem;">
                <input type="password" id="apiTokenDisplay" class="form-input" readonly style="flex: 1; font-family: monospace;">
                <button onclick="toggleTokenVisibility()" class="btn btn-secondary">Show</button>
                <button onclick="copyToken()" class="btn btn-secondary">Copy</button>
            </div>

            <button onclick="regenerateToken()" class="btn btn-outline">
                Regenerate Token
            </button>
        </div>

        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Recent Notarizations</h2>
            </div>
            <div id="recentNotarizations">
                <p style="text-align: center; color: #666;">Loading...</p>
            </div>
        </div>
    </div>

    <footer class="footer">
        <p>&copy; 2024 Prompnotary. All rights reserved.</p>
    </footer>

    <script src="/webapp/assets/js/app.js"></script>
    <script>
        let selectedFile = null;
        let apiToken = Prompnotary.getToken();

        // Check authentication
        (async () => {
            const isAuth = await Prompnotary.checkAuth();
            if (!isAuth) {
                window.location.href = '/webapp/login.php';
                return;
            }

            // Display API token
            document.getElementById('apiTokenDisplay').value = apiToken;
            loadRecentNotarizations();
        })();

        // Setup file upload
        Prompnotary.setupFileUpload('uploadArea', 'fileInput', (file) => {
            selectedFile = file;
            document.getElementById('fileName').textContent = file.name;
            document.getElementById('fileSize').textContent = Prompnotary.formatFileSize(file.size);
            document.getElementById('selectedFile').style.display = 'block';
            document.getElementById('notarizeResult').style.display = 'none';
        });

        // Notarize document
        document.getElementById('notarizeBtn').addEventListener('click', async () => {
            if (!selectedFile) return;

            const btn = document.getElementById('notarizeBtn');
            const resultDiv = document.getElementById('notarizeResult');
            const description = document.getElementById('description').value;

            btn.disabled = true;
            btn.innerHTML = '<span class="spinner"></span> Notarizing...';

            try {
                // Create FormData
                const formData = new FormData();
                formData.append('document', selectedFile);
                if (description) {
                    formData.append('description', description);
                }

                const token = Prompnotary.getToken();
                const response = await fetch('/api/v1/notarize.php', {
                    method: 'POST',
                    headers: {
                        'Authorization': `Bearer ${token}`
                    },
                    body: formData
                });

                const data = await response.json();

                if (data.success) {
                    resultDiv.style.display = 'block';
                    resultDiv.innerHTML = `
                        <div class="alert alert-success">
                            <h3>✅ Document Notarized Successfully!</h3>
                            <p style="margin-top: 0.5rem;">Your document has been recorded on the blockchain.</p>
                        </div>

                        <div style="background: #f9fafb; padding: 1rem; border-radius: 4px; margin-top: 1rem;">
                            <strong>Notarization ID:</strong><br>
                            <code>${data.data.notarization_id}</code><br><br>

                            <strong>Blockchain Transaction:</strong><br>
                            <code style="font-size: 0.9em; word-break: break-all;">${data.data.blockchain_tx}</code><br><br>

                            <strong>Network:</strong> ${data.data.blockchain_network}<br><br>

                            <a href="${data.data.certificate_url}" target="_blank" class="btn btn-primary">
                                View Certificate
                            </a>
                        </div>
                    `;

                    // Reset form
                    selectedFile = null;
                    document.getElementById('selectedFile').style.display = 'none';
                    document.getElementById('description').value = '';
                    document.getElementById('fileInput').value = '';

                    // Reload recent notarizations
                    loadRecentNotarizations();
                } else {
                    throw new Error(data.error?.message || 'Notarization failed');
                }
            } catch (error) {
                Prompnotary.showAlert(error.message, 'error');
            } finally {
                btn.disabled = false;
                btn.textContent = 'Notarize Document';
            }
        });

        // Token management
        function toggleTokenVisibility() {
            const input = document.getElementById('apiTokenDisplay');
            input.type = input.type === 'password' ? 'text' : 'password';
        }

        function copyToken() {
            Prompnotary.copyToClipboard(apiToken);
        }

        async function regenerateToken() {
            if (!confirm('Are you sure you want to regenerate your API token? The old token will stop working.')) {
                return;
            }

            try {
                const response = await Prompnotary.apiRequest('/auth.php?action=token', {
                    method: 'POST'
                });

                if (response.success) {
                    apiToken = response.data.api_token;
                    Prompnotary.setToken(apiToken, 'api');
                    document.getElementById('apiTokenDisplay').value = apiToken;
                    Prompnotary.showAlert('API token regenerated successfully!', 'success');
                }
            } catch (error) {
                Prompnotary.showAlert(error.message, 'error');
            }
        }

        // Load recent notarizations (placeholder - would need new API endpoint)
        function loadRecentNotarizations() {
            document.getElementById('recentNotarizations').innerHTML = `
                <p style="text-align: center; color: #666;">
                    Recent notarizations will be displayed here.<br>
                    <small>API endpoint for listing user notarizations coming soon.</small>
                </p>
            `;
        }
    </script>
</body>
</html>
