<?php
/**
 * Prompnotary Configuration File
 *
 * Copy this file to config.php and adjust settings as needed
 */

return [
    'app' => [
        'name' => getenv('APP_NAME') ?: 'Prompnotary',
        'env' => getenv('APP_ENV') ?: 'development',
        'debug' => getenv('APP_DEBUG') === 'true',
        'url' => getenv('APP_URL') ?: 'http://localhost:8000',
        'timezone' => 'Europe/Rome',
    ],

    'database' => [
        'type' => getenv('DB_TYPE') ?: 'mysql',
        'host' => getenv('DB_HOST') ?: 'localhost',
        'port' => getenv('DB_PORT') ?: 3306,
        'name' => getenv('DB_NAME') ?: 'prompnotary',
        'user' => getenv('DB_USER') ?: 'root',
        'pass' => getenv('DB_PASS') ?: '',
        'charset' => 'utf8mb4',
        'collation' => 'utf8mb4_unicode_ci',
        'path' => getenv('DB_PATH') ?: __DIR__ . '/../database/prompnotary.sqlite',
    ],

    'blockchain' => [
        'primary' => getenv('BLOCKCHAIN_PRIMARY') ?: 'solana',

        'solana' => [
            'enabled' => true,
            'network' => getenv('SOLANA_NETWORK') ?: 'devnet',
            'rpc_url' => getenv('SOLANA_RPC_URL') ?: 'https://api.devnet.solana.com',
            'wallet_private_key' => getenv('SOLANA_WALLET_PRIVATE_KEY') ?: '',
            'keypair_path' => getenv('SOLANA_KEYPAIR_PATH') ?: '',
            'commitment' => 'confirmed',
        ],

        'ton' => [
            'enabled' => false,
            'network' => getenv('TON_NETWORK') ?: 'testnet',
            'api_key' => getenv('TON_API_KEY') ?: '',
            'wallet_address' => getenv('TON_WALLET_ADDRESS') ?: '',
            'wallet_mnemonic' => getenv('TON_WALLET_MNEMONIC') ?: '',
        ],
    ],

    'api' => [
        'version' => 'v1',
        'token_expiry' => (int) (getenv('API_TOKEN_EXPIRY') ?: 2592000),
        'jwt_secret' => getenv('JWT_SECRET') ?: 'change_this_secret',
        'jwt_algorithm' => getenv('JWT_ALGORITHM') ?: 'HS256',
    ],

    'security' => [
        'rate_limit' => [
            'enabled' => getenv('RATE_LIMIT_ENABLED') === 'true',
            'requests' => (int) (getenv('RATE_LIMIT_REQUESTS') ?: 100),
            'window' => (int) (getenv('RATE_LIMIT_WINDOW') ?: 3600),
        ],
        'cors' => [
            'enabled' => true,
            'allowed_origins' => ['*'],
            'allowed_methods' => ['GET', 'POST', 'PUT', 'DELETE', 'OPTIONS'],
            'allowed_headers' => ['Content-Type', 'Authorization'],
        ],
    ],

    'upload' => [
        'max_size' => (int) (getenv('MAX_UPLOAD_SIZE') ?: 10485760),
        'allowed_types' => explode(',', getenv('ALLOWED_FILE_TYPES') ?: 'pdf,txt,doc,docx,jpg,jpeg,png,json,xml'),
        'path' => getenv('UPLOAD_PATH') ?: __DIR__ . '/../uploads/',
    ],

    'email' => [
        'enabled' => getenv('SMTP_ENABLED') === 'true',
        'host' => getenv('SMTP_HOST') ?: '',
        'port' => (int) (getenv('SMTP_PORT') ?: 587),
        'username' => getenv('SMTP_USERNAME') ?: '',
        'password' => getenv('SMTP_PASSWORD') ?: '',
        'from_email' => getenv('SMTP_FROM_EMAIL') ?: 'noreply@prompnotary.com',
        'from_name' => getenv('SMTP_FROM_NAME') ?: 'Prompnotary',
    ],

    'certificate' => [
        'organization' => getenv('CERT_ORGANIZATION') ?: 'Prompnotary',
        'country' => getenv('CERT_COUNTRY') ?: 'IT',
        'state' => getenv('CERT_STATE') ?: '',
        'city' => getenv('CERT_CITY') ?: '',
    ],

    'logging' => [
        'enabled' => getenv('LOG_ENABLED') === 'true',
        'level' => getenv('LOG_LEVEL') ?: 'info',
        'path' => getenv('LOG_PATH') ?: __DIR__ . '/../logs/app.log',
    ],

    'cache' => [
        'enabled' => getenv('CACHE_ENABLED') === 'true',
        'ttl' => (int) (getenv('CACHE_TTL') ?: 3600),
    ],
];
