<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Document - Prompnotary</title>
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
                <li><a href="/">Home</a></li>
                <li><a href="/webapp/verify.php">Verify</a></li>
                <li><a href="/webapp/login.php">Login</a></li>
                <li><a href="/webapp/register.php">Register</a></li>
            </ul>
        </nav>
    </header>

    <div class="container" style="max-width: 800px;">
        <div class="card">
            <div class="card-header">
                <h1 class="card-title">Verify Document</h1>
                <p>Upload a document or enter its hash to check if it's been notarized</p>
            </div>

            <div style="margin-bottom: 2rem;">
                <div class="file-upload" id="uploadArea">
                    <div class="file-upload-icon">📄</div>
                    <h3>Drop document here or click to browse</h3>
                    <p style="color: #666; margin-top: 0.5rem;">We'll calculate its hash and check if it's notarized</p>
                </div>
                <input type="file" id="fileInput" style="display: none;">
            </div>

            <div style="text-align: center; margin: 2rem 0; color: #666;">
                <strong>OR</strong>
            </div>

            <form id="hashForm">
                <div class="form-group">
                    <label class="form-label" for="documentHash">Document Hash (SHA-256)</label>
                    <input type="text" id="documentHash" class="form-input" placeholder="Enter document hash" pattern="[a-fA-F0-9]{64}">
                    <small style="color: #666;">64-character hexadecimal SHA-256 hash</small>
                </div>

                <button type="submit" class="btn btn-primary btn-block" id="verifyBtn">
                    Verify Document
                </button>
            </form>

            <div id="selectedFile" style="display: none; margin-top: 1.5rem; padding: 1rem; background: #f0f4ff; border-radius: 4px;">
                <strong>Selected File:</strong> <span id="fileName"></span><br>
                <strong>Size:</strong> <span id="fileSize"></span><br>
                <strong>Hash:</strong> <code id="fileHash" style="word-break: break-all;"></code>
            </div>

            <div id="result" style="display: none; margin-top: 2rem;"></div>
        </div>
    </div>

    <footer class="footer">
        <p>&copy; 2024 Prompnotary. All rights reserved.</p>
    </footer>

    <script src="/webapp/assets/js/app.js"></script>
    <script>
        let selectedFile = null;
        let calculatedHash = null;

        // Setup file upload
        Prompnotary.setupFileUpload('uploadArea', 'fileInput', async (file) => {
            selectedFile = file;

            // Show file info
            document.getElementById('fileName').textContent = file.name;
            document.getElementById('fileSize').textContent = Prompnotary.formatFileSize(file.size);
            document.getElementById('selectedFile').style.display = 'block';

            // Calculate hash
            document.getElementById('fileHash').textContent = 'Calculating...';
            calculatedHash = await Prompnotary.calculateFileHash(file);
            document.getElementById('fileHash').textContent = calculatedHash;
            document.getElementById('documentHash').value = calculatedHash;

            Prompnotary.showAlert('File hash calculated successfully!', 'success');
        });

        // Handle form submission
        const hashForm = document.getElementById('hashForm');
        const verifyBtn = document.getElementById('verifyBtn');
        const resultDiv = document.getElementById('result');

        hashForm.addEventListener('submit', async (e) => {
            e.preventDefault();

            const hash = document.getElementById('documentHash').value.trim();

            if (!hash) {
                Prompnotary.showAlert('Please upload a file or enter a hash', 'error');
                return;
            }

            if (!/^[a-fA-F0-9]{64}$/.test(hash)) {
                Prompnotary.showAlert('Invalid hash format. Must be 64-character hexadecimal', 'error');
                return;
            }

            verifyBtn.disabled = true;
            verifyBtn.innerHTML = '<span class="spinner"></span> Verifying...';
            resultDiv.style.display = 'none';

            try {
                const response = await Prompnotary.apiRequest('/verify.php', {
                    method: 'POST',
                    body: JSON.stringify({ hash })
                });

                if (response.success) {
                    displayResult(response.data);
                }
            } catch (error) {
                Prompnotary.showAlert(error.message, 'error');
            } finally {
                verifyBtn.disabled = false;
                verifyBtn.textContent = 'Verify Document';
            }
        });

        function displayResult(data) {
            resultDiv.style.display = 'block';

            if (data.verified) {
                const notarization = data.notarization;
                resultDiv.innerHTML = `
                    <div class="alert alert-success">
                        <h3 style="margin-bottom: 0.5rem;">✅ Document Verified!</h3>
                        <p>This document has been notarized on the blockchain.</p>
                    </div>

                    <div style="background: white; padding: 1.5rem; border-radius: 4px; border: 1px solid var(--border);">
                        <h4 style="margin-bottom: 1rem;">Notarization Details</h4>

                        <div style="margin-bottom: 1rem;">
                            <strong>Document Name:</strong><br>
                            ${notarization.document_name}
                        </div>

                        <div style="margin-bottom: 1rem;">
                            <strong>Notarized At:</strong><br>
                            ${Prompnotary.formatDate(notarization.notarized_at)}
                        </div>

                        <div style="margin-bottom: 1rem;">
                            <strong>Notarized By:</strong><br>
                            ${notarization.notarized_by}
                        </div>

                        <div style="margin-bottom: 1rem;">
                            <strong>Blockchain Network:</strong><br>
                            ${notarization.blockchain_network}
                        </div>

                        <div style="margin-bottom: 1rem;">
                            <strong>Transaction ID:</strong><br>
                            <code style="word-break: break-all; font-size: 0.9em;">${notarization.blockchain_tx}</code>
                        </div>

                        <div style="margin-bottom: 1rem;">
                            <strong>Document Hash:</strong><br>
                            <code style="word-break: break-all; font-size: 0.9em;">${data.document_hash}</code>
                        </div>

                        <div style="margin-top: 1.5rem;">
                            <a href="${data.certificate_url}" target="_blank" class="btn btn-primary">
                                View Certificate
                            </a>
                        </div>
                    </div>
                `;
            } else {
                resultDiv.innerHTML = `
                    <div class="alert alert-warning">
                        <h3 style="margin-bottom: 0.5rem;">❌ Document Not Found</h3>
                        <p>This document has not been notarized in our system.</p>
                        <p style="margin-top: 1rem;">
                            <strong>Document Hash:</strong><br>
                            <code style="word-break: break-all;">${data.document_hash}</code>
                        </p>
                    </div>

                    <p style="margin-top: 1.5rem; text-align: center;">
                        Want to notarize this document?
                        <a href="/webapp/register.php" class="btn btn-primary" style="margin-left: 1rem;">Get Started</a>
                    </p>
                `;
            }
        }
    </script>
</body>
</html>
