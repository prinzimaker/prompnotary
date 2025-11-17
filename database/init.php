<?php
/**
 * Database Initialization Script
 *
 * Initializes the database schema for Prompnotary
 */

require_once __DIR__ . '/../vendor/autoload.php';

echo "Prompnotary Database Initialization\n";
echo "====================================\n\n";

// Load environment variables
if (file_exists(__DIR__ . '/../.env')) {
    $dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/..');
    $dotenv->load();
    echo "✓ Loaded .env file\n";
} else {
    echo "⚠ Warning: .env file not found, using config.php defaults\n";
}

// Load configuration
if (!file_exists(__DIR__ . '/../config/config.php')) {
    echo "✗ Error: config/config.php not found\n";
    echo "  Please copy config.example.php to config.php\n";
    exit(1);
}

$config = require __DIR__ . '/../config/config.php';
echo "✓ Loaded configuration\n";

$dbType = $config['database']['type'];
echo "✓ Database type: {$dbType}\n\n";

try {
    if ($dbType === 'sqlite') {
        initializeSQLite($config['database']);
    } else {
        initializeMySQL($config['database']);
    }

    echo "\n✅ Database initialization completed successfully!\n\n";
    echo "Next steps:\n";
    echo "1. Start the server: php -S localhost:8000\n";
    echo "2. Open browser: http://localhost:8000\n";
    echo "3. Register a new account\n";

} catch (Exception $e) {
    echo "\n✗ Error: " . $e->getMessage() . "\n";
    exit(1);
}

/**
 * Initialize SQLite database
 */
function initializeSQLite(array $config): void
{
    echo "Initializing SQLite database...\n";

    $dbPath = $config['path'];
    $dbDir = dirname($dbPath);

    // Create directory if it doesn't exist
    if (!is_dir($dbDir)) {
        mkdir($dbDir, 0755, true);
        echo "✓ Created directory: {$dbDir}\n";
    }

    // Read schema file
    $schema = file_get_contents(__DIR__ . '/schema.sql');

    // Adapt MySQL schema to SQLite
    $schema = adaptSchemaForSQLite($schema);

    // Create database and execute schema
    $pdo = new PDO('sqlite:' . $dbPath);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    echo "✓ Connected to SQLite database\n";
    echo "✓ Executing schema...\n";

    $pdo->exec($schema);

    echo "✓ Schema created successfully\n";
    echo "✓ Database file: {$dbPath}\n";
}

/**
 * Initialize MySQL database
 */
function initializeMySQL(array $config): void
{
    echo "Initializing MySQL database...\n";

    $host = $config['host'];
    $port = $config['port'];
    $name = $config['name'];
    $user = $config['user'];
    $pass = $config['pass'];
    $charset = $config['charset'];

    // Connect to MySQL server (without database)
    $dsn = "mysql:host={$host};port={$port};charset={$charset}";
    $pdo = new PDO($dsn, $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    echo "✓ Connected to MySQL server\n";

    // Create database if it doesn't exist
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$name}` CHARACTER SET {$charset} COLLATE {$config['collation']}");
    echo "✓ Database '{$name}' created/verified\n";

    // Connect to the database
    $dsn = "mysql:host={$host};port={$port};dbname={$name};charset={$charset}";
    $pdo = new PDO($dsn, $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    echo "✓ Connected to database '{$name}'\n";
    echo "✓ Executing schema...\n";

    // Read and execute schema
    $schema = file_get_contents(__DIR__ . '/schema.sql');

    // Split into individual statements
    $statements = explode(';', $schema);

    foreach ($statements as $statement) {
        $statement = trim($statement);
        if (!empty($statement)) {
            $pdo->exec($statement);
        }
    }

    echo "✓ Schema created successfully\n";
}

/**
 * Adapt MySQL schema to SQLite
 */
function adaptSchemaForSQLite(string $schema): string
{
    // Replace AUTO_INCREMENT with AUTOINCREMENT
    $schema = str_replace('AUTO_INCREMENT', 'AUTOINCREMENT', $schema);

    // Remove ENGINE and CHARSET declarations
    $schema = preg_replace('/\s+ENGINE=\w+/', '', $schema);
    $schema = preg_replace('/\s+DEFAULT CHARSET=\w+/', '', $schema);
    $schema = preg_replace('/\s+COLLATE=\w+/', '', $schema);

    // Replace ENUM with TEXT (SQLite doesn't support ENUM)
    $schema = preg_replace("/ENUM\([^)]+\)/", 'TEXT', $schema);

    // Replace ON UPDATE CURRENT_TIMESTAMP (SQLite doesn't support this)
    $schema = str_replace('ON UPDATE CURRENT_TIMESTAMP', '', $schema);

    // Replace INT with INTEGER
    $schema = preg_replace('/\bINT\b/', 'INTEGER', $schema);

    // Remove INDEX declarations (we'll add them separately if needed)
    $schema = preg_replace('/,\s*INDEX\s+\w+\s*\([^)]+\)/i', '', $schema);

    return $schema;
}
