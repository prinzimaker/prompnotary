<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Prompnotary</title>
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
            </ul>
        </nav>
    </header>

    <div class="container" style="max-width: 500px;">
        <div class="card">
            <div class="card-header">
                <h1 class="card-title">Create Account</h1>
            </div>

            <form id="registerForm">
                <div class="form-group">
                    <label class="form-label" for="fullName">Full Name</label>
                    <input type="text" id="fullName" class="form-input" placeholder="John Doe">
                </div>

                <div class="form-group">
                    <label class="form-label" for="email">Email *</label>
                    <input type="email" id="email" class="form-input" placeholder="john@example.com" required>
                </div>

                <div class="form-group">
                    <label class="form-label" for="password">Password *</label>
                    <input type="password" id="password" class="form-input" placeholder="Minimum 8 characters" required>
                </div>

                <div class="form-group">
                    <label class="form-label" for="confirmPassword">Confirm Password *</label>
                    <input type="password" id="confirmPassword" class="form-input" required>
                </div>

                <button type="submit" class="btn btn-primary btn-block" id="submitBtn">
                    Create Account
                </button>
            </form>

            <p style="text-align: center; margin-top: 1.5rem;">
                Already have an account? <a href="/webapp/login.php">Login here</a>
            </p>
        </div>
    </div>

    <footer class="footer">
        <p>&copy; 2024 Prompnotary. All rights reserved.</p>
    </footer>

    <script src="/webapp/assets/js/app.js"></script>
    <script>
        const form = document.getElementById('registerForm');
        const submitBtn = document.getElementById('submitBtn');

        form.addEventListener('submit', async (e) => {
            e.preventDefault();

            const fullName = document.getElementById('fullName').value;
            const email = document.getElementById('email').value;
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirmPassword').value;

            // Validate password
            if (password.length < 8) {
                Prompnotary.showAlert('Password must be at least 8 characters', 'error');
                return;
            }

            if (password !== confirmPassword) {
                Prompnotary.showAlert('Passwords do not match', 'error');
                return;
            }

            // Disable button
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span class="spinner"></span> Creating account...';

            try {
                const response = await Prompnotary.apiRequest('/auth.php?action=register', {
                    method: 'POST',
                    body: JSON.stringify({
                        email,
                        password,
                        full_name: fullName
                    })
                });

                if (response.success) {
                    Prompnotary.setToken(response.data.api_token, 'api');
                    Prompnotary.showAlert('Account created successfully!', 'success');

                    setTimeout(() => {
                        window.location.href = '/webapp/dashboard.php';
                    }, 1000);
                }
            } catch (error) {
                Prompnotary.showAlert(error.message, 'error');
                submitBtn.disabled = false;
                submitBtn.textContent = 'Create Account';
            }
        });
    </script>
</body>
</html>
