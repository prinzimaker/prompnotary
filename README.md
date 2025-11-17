# Prompnotary - Blockchain Document Notarization System

A blockchain-based document notarization system that allows you to certify and verify documents using Solana and/or TON blockchain.

## Features

- **Document Notarization**: Securely notarize any document (text, files, links) on the blockchain
- **API Authentication**: Secure API access with token-based authentication
- **Multi-Blockchain Support**: Primary support for Solana, with modular architecture for TON and others
- **User Management**: Web-based user registration and management
- **Document Verification**: Verify if a document has been notarized
- **Certificate Generation**: Generate official notarization certificates
- **Audit Trail**: Complete blockchain-based audit trail

## Architecture

```
prompnotary/
├── api/                    # REST API Backend (PHP)
│   ├── v1/
│   │   ├── auth.php       # Authentication endpoints
│   │   ├── notarize.php   # Notarization endpoints
│   │   ├── verify.php     # Verification endpoints
│   │   ├── certificate.php # Certificate generation
│   │   └── users.php      # User management
│   └── lib/
│       ├── Database.php   # Database handler
│       ├── Auth.php       # Authentication manager
│       └── Response.php   # API response formatter
├── blockchain/             # Blockchain integration
│   ├── SolanaNotary.php   # Solana implementation
│   ├── TONNotary.php      # TON implementation
│   └── BlockchainInterface.php # Common interface
├── webapp/                 # Web Application
│   ├── index.php          # Landing page
│   ├── dashboard.php      # User dashboard
│   ├── register.php       # User registration
│   ├── login.php          # User login
│   ├── verify.php         # Document verification page
│   └── assets/            # CSS, JS, images
├── database/
│   ├── schema.sql         # Database schema
│   └── migrations/        # Database migrations
├── config/
│   ├── config.example.php # Configuration template
│   └── .env.example       # Environment variables template
├── docs/
│   ├── API.md             # API documentation
│   ├── SETUP.md           # Setup instructions
│   └── BLOCKCHAIN.md      # Blockchain integration guide
├── vendor/                 # Composer dependencies
├── composer.json
└── .gitignore
```

## How It Works

1. **Notarization Process**:
   - User uploads a document via API or web interface
   - System calculates SHA-256 hash of the document
   - Creates a blockchain transaction with: document hash, user ID, timestamp
   - Stores transaction ID and metadata in database
   - Returns notarization certificate

2. **Verification Process**:
   - User provides document for verification
   - System calculates document hash
   - Queries blockchain and database for matching hash
   - Returns notarization details if found

3. **Blockchain Storage**:
   - Solana: Uses Memo program to store hash on-chain
   - TON: Uses message comments for hash storage
   - All transactions are permanent and immutable

## API Endpoints

### Authentication
- `POST /api/v1/auth/register` - Register new user
- `POST /api/v1/auth/login` - User login
- `POST /api/v1/auth/token` - Generate API token

### Notarization
- `POST /api/v1/notarize` - Notarize a document
- `GET /api/v1/notarize/{id}` - Get notarization details

### Verification
- `POST /api/v1/verify` - Verify a document
- `GET /api/v1/verify/hash/{hash}` - Check if hash is notarized

### Certificates
- `GET /api/v1/certificate/{id}` - Generate notarization certificate (PDF)

## Requirements

- PHP 8.0+
- Composer
- MySQL 5.7+ or SQLite 3
- Solana CLI tools (optional, for advanced features)
- TON SDK (optional, for TON support)

## Installation

See [docs/SETUP.md](docs/SETUP.md) for detailed installation instructions.

```bash
# Clone repository
git clone https://github.com/prinzimaker/prompnotary.git
cd prompnotary

# Install dependencies
composer install

# Copy configuration
cp config/config.example.php config/config.php
cp config/.env.example .env

# Configure database and blockchain settings
nano .env

# Initialize database
php database/init.php

# Start development server
php -S localhost:8000
```

## Configuration

Edit `.env` file with your settings:

```env
# Database
DB_TYPE=mysql
DB_HOST=localhost
DB_NAME=prompnotary
DB_USER=root
DB_PASS=

# Blockchain (choose one or both)
BLOCKCHAIN_PRIMARY=solana

# Solana Configuration
SOLANA_NETWORK=devnet
SOLANA_RPC_URL=https://api.devnet.solana.com
SOLANA_WALLET_PRIVATE_KEY=your_private_key_here

# TON Configuration (optional)
TON_NETWORK=testnet
TON_API_KEY=your_ton_api_key

# API Settings
API_TOKEN_EXPIRY=2592000
JWT_SECRET=your_secret_here
```

## Usage Example

### API Usage (PHP)

```php
// Notarize a document
$ch = curl_init('http://localhost:8000/api/v1/notarize');
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Authorization: Bearer YOUR_API_TOKEN',
    'Content-Type: application/json'
]);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
    'document' => base64_encode(file_get_contents('document.pdf')),
    'filename' => 'document.pdf',
    'description' => 'My important document'
]));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
$response = curl_exec($ch);
curl_close($ch);

$result = json_decode($response, true);
echo "Notarization ID: " . $result['notarization_id'];
echo "Blockchain TX: " . $result['blockchain_tx'];
```

### JavaScript Usage

```javascript
const formData = new FormData();
formData.append('document', fileInput.files[0]);
formData.append('description', 'My document');

fetch('/api/v1/notarize', {
    method: 'POST',
    headers: {
        'Authorization': 'Bearer ' + apiToken
    },
    body: formData
})
.then(response => response.json())
.then(data => {
    console.log('Notarized:', data.notarization_id);
    console.log('Blockchain TX:', data.blockchain_tx);
});
```

## Security

- All API endpoints require authentication
- Documents are hashed client-side when possible
- Private keys are never exposed via API
- All blockchain transactions are signed securely
- Rate limiting implemented on all endpoints
- SQL injection protection via prepared statements

## License

MIT License - see [LICENSE](LICENSE) file

## Contributing

Contributions are welcome! Please read our contributing guidelines before submitting PRs.

## Support

For issues and questions:
- GitHub Issues: https://github.com/prinzimaker/prompnotary/issues
- Documentation: See `/docs` folder

## Roadmap

- [ ] Multi-blockchain support (Solana, TON, Ethereum)
- [ ] Batch notarization
- [ ] Email notifications
- [ ] Mobile app
- [ ] IPFS integration for document storage
- [ ] Advanced certificate templates
- [ ] Blockchain explorer integration
- [ ] WebSocket real-time updates
