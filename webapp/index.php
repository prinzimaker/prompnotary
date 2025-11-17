<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Prompnotary - Blockchain Document Notarization</title>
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

    <section class="hero">
        <h1>🔒 Blockchain Document Notarization</h1>
        <p>Secure, immutable, and verifiable document certification on Solana & TON blockchain</p>
        <div style="margin-top: 2rem;">
            <a href="/webapp/register.php" class="btn btn-primary" style="margin-right: 1rem;">Get Started</a>
            <a href="/webapp/verify.php" class="btn btn-outline">Verify Document</a>
        </div>
    </section>

    <div class="container">
        <div class="features">
            <div class="feature-card">
                <div class="feature-icon">⛓️</div>
                <h3 class="feature-title">Blockchain-Powered</h3>
                <p>Your documents are notarized on Solana or TON blockchain, ensuring permanent and immutable records.</p>
            </div>

            <div class="feature-card">
                <div class="feature-icon">🔐</div>
                <h3 class="feature-title">Secure & Private</h3>
                <p>Only document hashes are stored on-chain. Your actual documents remain private and secure.</p>
            </div>

            <div class="feature-card">
                <div class="feature-icon">⚡</div>
                <h3 class="feature-title">Fast & Easy</h3>
                <p>Notarize documents in seconds with our simple API or web interface.</p>
            </div>

            <div class="feature-card">
                <div class="feature-icon">✅</div>
                <h3 class="feature-title">Verifiable</h3>
                <p>Anyone can verify document authenticity using our verification system.</p>
            </div>

            <div class="feature-card">
                <div class="feature-icon">📜</div>
                <h3 class="feature-title">Official Certificates</h3>
                <p>Generate printable certificates with blockchain proof for your notarized documents.</p>
            </div>

            <div class="feature-card">
                <div class="feature-icon">🔌</div>
                <h3 class="feature-title">API Access</h3>
                <p>Integrate notarization into your applications with our RESTful API.</p>
            </div>
        </div>

        <div class="card" style="margin-top: 3rem;">
            <div class="card-header">
                <h2 class="card-title">How It Works</h2>
            </div>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 2rem;">
                <div>
                    <h3 style="color: var(--primary-color); margin-bottom: 0.5rem;">1. Upload</h3>
                    <p>Upload your document or provide a link to notarize.</p>
                </div>
                <div>
                    <h3 style="color: var(--primary-color); margin-bottom: 0.5rem;">2. Hash</h3>
                    <p>We calculate a unique SHA-256 hash of your document.</p>
                </div>
                <div>
                    <h3 style="color: var(--primary-color); margin-bottom: 0.5rem;">3. Blockchain</h3>
                    <p>The hash is recorded on Solana or TON blockchain.</p>
                </div>
                <div>
                    <h3 style="color: var(--primary-color); margin-bottom: 0.5rem;">4. Certificate</h3>
                    <p>Receive your notarization certificate with blockchain proof.</p>
                </div>
            </div>
        </div>

        <div class="card" style="margin-top: 2rem;">
            <div class="card-header">
                <h2 class="card-title">Use Cases</h2>
            </div>
            <ul style="list-style: none; padding: 0;">
                <li style="padding: 0.75rem 0; border-bottom: 1px solid var(--border);">
                    <strong>Legal Documents:</strong> Contracts, agreements, and legal paperwork
                </li>
                <li style="padding: 0.75rem 0; border-bottom: 1px solid var(--border);">
                    <strong>Intellectual Property:</strong> Patents, copyrights, and creative works
                </li>
                <li style="padding: 0.75rem 0; border-bottom: 1px solid var(--border);">
                    <strong>Academic Records:</strong> Diplomas, certificates, and research papers
                </li>
                <li style="padding: 0.75rem 0; border-bottom: 1px solid var(--border);">
                    <strong>Business Documents:</strong> Invoices, receipts, and business records
                </li>
                <li style="padding: 0.75rem 0; border-bottom: 1px solid var(--border);">
                    <strong>Short Links:</strong> Notarize and timestamp URL shortener links
                </li>
                <li style="padding: 0.75rem 0;">
                    <strong>AI Prompts:</strong> Certify and timestamp AI prompts and outputs
                </li>
            </ul>
        </div>

        <div style="text-align: center; margin: 3rem 0;">
            <h2 style="margin-bottom: 1rem;">Ready to get started?</h2>
            <a href="/webapp/register.php" class="btn btn-primary" style="font-size: 1.25rem; padding: 1rem 2rem;">
                Create Free Account
            </a>
        </div>
    </div>

    <footer class="footer">
        <p>&copy; 2024 Prompnotary. All rights reserved.</p>
        <p style="margin-top: 0.5rem;">
            <a href="https://github.com/prinzimaker/prompnotary">GitHub</a> |
            <a href="/docs/API.md">API Docs</a> |
            <a href="/docs/SETUP.md">Setup Guide</a>
        </p>
    </footer>

    <script src="/webapp/assets/js/app.js"></script>
</body>
</html>
