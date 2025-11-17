# Prompnotary Setup Guide

Complete installation and configuration guide for Prompnotary.

## Prerequisites

- PHP 8.0 or higher
- Composer
- MySQL 5.7+ or SQLite 3
- Web server (Apache, Nginx, or PHP built-in server)
- Solana wallet (for Solana integration)
- TON wallet (optional, for TON integration)

## Installation Steps

### 1. Clone Repository

```bash
git clone https://github.com/prinzimaker/prompnotary.git
cd prompnotary
```

### 2. Install Dependencies

```bash
composer install
```

This will install:
- Firebase JWT for token handling
- Guzzle HTTP client for blockchain API calls
- PHPDotenv for environment configuration
- Ramsey UUID for unique identifiers

### 3. Configuration

#### Copy Configuration Files

```bash
cp config/.env.example .env
cp config/config.example.php config/config.php
```

#### Edit .env File

```bash
nano .env
```

**Essential Configuration:**

```env
# Application
APP_NAME=Prompnotary
APP_ENV=development
APP_DEBUG=true
APP_URL=http://localhost:8000

# Database
DB_TYPE=mysql
DB_HOST=localhost
DB_NAME=prompnotary
DB_USER=root
DB_PASS=your_password

# For SQLite (alternative to MySQL):
# DB_TYPE=sqlite
# DB_PATH=/path/to/database.sqlite

# Blockchain - Choose primary blockchain
BLOCKCHAIN_PRIMARY=solana

# Solana Configuration
SOLANA_NETWORK=devnet
SOLANA_RPC_URL=https://api.devnet.solana.com
SOLANA_WALLET_PRIVATE_KEY=your_private_key
# OR use keypair file:
# SOLANA_KEYPAIR_PATH=/path/to/keypair.json

# API Settings
JWT_SECRET=generate_a_random_secret_here
API_TOKEN_EXPIRY=2592000

# Security
RATE_LIMIT_ENABLED=true
RATE_LIMIT_REQUESTS=100
RATE_LIMIT_WINDOW=3600
```

**Generate JWT Secret:**
```bash
php -r "echo bin2hex(random_bytes(32)) . PHP_EOL;"
```

### 4. Database Setup

#### For MySQL

Create database:
```bash
mysql -u root -p
```

```sql
CREATE DATABASE prompnotary CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
exit;
```

Import schema:
```bash
mysql -u root -p prompnotary < database/schema.sql
```

#### For SQLite

```bash
sqlite3 database/prompnotary.sqlite < database/schema.sql
```

Or create initialization script:

```bash
cat > database/init.php << 'EOF'
<?php
require_once __DIR__ . '/../vendor/autoload.php';

$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/..');
$dotenv->load();

$config = require __DIR__ . '/../config/config.php';

$dbType = $config['database']['type'];

if ($dbType === 'sqlite') {
    $dbPath = $config['database']['path'];
    $schema = file_get_contents(__DIR__ . '/schema.sql');

    // Adapt MySQL schema to SQLite
    $schema = str_replace('AUTO_INCREMENT', 'AUTOINCREMENT', $schema);
    $schema = str_replace('ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci', '', $schema);

    $pdo = new PDO('sqlite:' . $dbPath);
    $pdo->exec($schema);

    echo "SQLite database initialized successfully!\n";
} else {
    echo "Run: mysql -u root -p {$config['database']['name']} < database/schema.sql\n";
}
EOF

php database/init.php
```

### 5. Blockchain Setup

#### Solana Setup

**Option 1: Generate New Wallet**
```bash
# Install Solana CLI tools
sh -c "$(curl -sSfL https://release.solana.com/stable/install)"

# Generate keypair
solana-keygen new --outfile ~/.config/solana/prompnotary-keypair.json

# Get public key
solana-keygen pubkey ~/.config/solana/prompnotary-keypair.json

# Get devnet SOL for testing
solana airdrop 2 YOUR_PUBLIC_KEY --url devnet
```

Update `.env`:
```env
SOLANA_KEYPAIR_PATH=/home/user/.config/solana/prompnotary-keypair.json
```

**Option 2: Use Existing Wallet**

If you have a private key, add it to `.env`:
```env
SOLANA_WALLET_PRIVATE_KEY=your_base58_private_key
```

**Test Connection:**
```bash
cat > test-solana.php << 'EOF'
<?php
require_once 'vendor/autoload.php';

$dotenv = Dotenv\Dotenv::createImmutable(__DIR__);
$dotenv->load();

$config = require 'config/config.php';

use Prompnotary\Blockchain\SolanaNotary;

try {
    $solana = new SolanaNotary($config['blockchain']['solana']);

    echo "Solana Network: " . $solana->getNetwork() . "\n";
    echo "Wallet Address: " . $solana->getAddress() . "\n";

    if ($solana->isConnected()) {
        echo "✅ Connected to Solana!\n";
        echo "Estimated cost per notarization: " . $solana->getEstimatedCost() . " SOL\n";
    } else {
        echo "❌ Failed to connect to Solana\n";
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
EOF

php test-solana.php
```

#### TON Setup (Optional)

1. Create TON wallet at https://wallet.ton.org/
2. Get API key from https://tonconsole.com/
3. Update `.env`:

```env
BLOCKCHAIN_PRIMARY=ton
TON_NETWORK=testnet
TON_API_KEY=your_api_key
TON_WALLET_ADDRESS=your_wallet_address
TON_WALLET_MNEMONIC=your 24 word mnemonic
```

### 6. File Permissions

```bash
# Create necessary directories
mkdir -p uploads logs

# Set permissions
chmod 755 uploads
chmod 755 logs
chmod 600 .env
chmod 600 config/config.php
```

### 7. Web Server Configuration

#### Apache

Create `.htaccess` in root:

```apache
RewriteEngine On
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d

# API routes
RewriteRule ^api/v1/(.*)$ api/v1/$1 [L,QSA]

# Web app routes
RewriteRule ^(.*)$ webapp/$1 [L,QSA]
```

Enable mod_rewrite:
```bash
sudo a2enmod rewrite
sudo systemctl restart apache2
```

#### Nginx

```nginx
server {
    listen 80;
    server_name your-domain.com;
    root /var/www/prompnotary;
    index index.php;

    # API routes
    location /api/v1/ {
        try_files $uri $uri/ /api/v1/$uri.php?$query_string;
    }

    # Web app routes
    location / {
        try_files $uri $uri/ /webapp/$uri /webapp/$uri.php?$query_string;
    }

    # PHP handling
    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.0-fpm.sock;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }

    # Security
    location ~ /\.env {
        deny all;
    }
}
```

#### PHP Built-in Server (Development Only)

```bash
php -S localhost:8000 -t .
```

Access at: http://localhost:8000

### 8. Testing Installation

#### Test API

```bash
# Register user
curl -X POST http://localhost:8000/api/v1/auth.php?action=register \
  -H "Content-Type: application/json" \
  -d '{"email":"test@example.com","password":"password123"}'

# Login
curl -X POST http://localhost:8000/api/v1/auth.php?action=login \
  -H "Content-Type: application/json" \
  -d '{"email":"test@example.com","password":"password123"}'
```

#### Test Web Interface

Open browser: http://localhost:8000

1. Register account
2. Login
3. Upload document to notarize
4. Verify document

### 9. Production Deployment

#### Security Checklist

- [ ] Change `APP_ENV` to `production`
- [ ] Set `APP_DEBUG` to `false`
- [ ] Use strong `JWT_SECRET`
- [ ] Use HTTPS (SSL certificate)
- [ ] Configure firewall
- [ ] Set up backup system
- [ ] Enable rate limiting
- [ ] Review file permissions
- [ ] Use mainnet blockchain (not devnet/testnet)
- [ ] Set up monitoring and logging
- [ ] Configure database backups

#### Environment Configuration

```env
APP_ENV=production
APP_DEBUG=false
SOLANA_NETWORK=mainnet-beta
SOLANA_RPC_URL=https://api.mainnet-beta.solana.com
```

#### SSL Setup (Let's Encrypt)

```bash
sudo apt install certbot python3-certbot-nginx
sudo certbot --nginx -d your-domain.com
```

### 10. Troubleshooting

#### Common Issues

**Database Connection Failed**
```bash
# Check MySQL is running
sudo systemctl status mysql

# Test connection
mysql -u root -p -e "SELECT 1"
```

**Blockchain Connection Failed**
```bash
# Test Solana RPC
curl https://api.devnet.solana.com -X POST -H "Content-Type: application/json" \
  -d '{"jsonrpc":"2.0","id":1,"method":"getHealth"}'
```

**Permission Denied**
```bash
# Fix permissions
sudo chown -R www-data:www-data /var/www/prompnotary
chmod -R 755 /var/www/prompnotary
chmod -R 775 uploads logs
```

**Composer Install Fails**
```bash
# Update Composer
composer self-update

# Clear cache
composer clear-cache

# Install with verbose output
composer install -vvv
```

### 11. Maintenance

#### Update Dependencies

```bash
composer update
```

#### Database Backup

```bash
# MySQL
mysqldump -u root -p prompnotary > backup-$(date +%Y%m%d).sql

# SQLite
cp database/prompnotary.sqlite backup-$(date +%Y%m%d).sqlite
```

#### View Logs

```bash
tail -f logs/app.log
```

#### Monitor Blockchain Costs

```bash
# Check Solana wallet balance
solana balance YOUR_PUBLIC_KEY --url mainnet-beta
```

## Next Steps

- Read [API Documentation](API.md)
- Review [Blockchain Integration Guide](BLOCKCHAIN.md)
- Set up monitoring and alerts
- Configure automated backups
- Implement custom features

## Support

- GitHub Issues: https://github.com/prinzimaker/prompnotary/issues
- Documentation: https://github.com/prinzimaker/prompnotary/tree/main/docs
