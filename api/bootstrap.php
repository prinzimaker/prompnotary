<?php
/**
 * API Bootstrap
 *
 * Common initialization for all API endpoints
 */

require_once __DIR__ . '/../vendor/autoload.php';

use Prompnotary\Api\Database;
use Prompnotary\Api\Auth;
use Prompnotary\Api\Response;
use Prompnotary\Api\Logger;

// Load environment variables
if (file_exists(__DIR__ . '/../.env')) {
    $dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/..');
    $dotenv->load();
}

// Load configuration
$config = require __DIR__ . '/../config/config.php';

// Handle CORS
Response::handleCors($config['security']['cors'] ?? []);

// Initialize database
$db = Database::getInstance($config['database']);

// Initialize auth
$auth = new Auth($db, $config['api']);

// Initialize logger
$logger = new Logger($config['logging']);

// Set error handling
set_error_handler(function($errno, $errstr, $errfile, $errline) use ($logger) {
    $logger->error("PHP Error: $errstr", [
        'file' => $errfile,
        'line' => $errline,
        'errno' => $errno
    ]);

    if (error_reporting() & $errno) {
        Response::serverError('An error occurred');
    }
});

set_exception_handler(function($exception) use ($logger) {
    $logger->error("Uncaught Exception: " . $exception->getMessage(), [
        'file' => $exception->getFile(),
        'line' => $exception->getLine(),
        'trace' => $exception->getTraceAsString()
    ]);

    Response::serverError($exception->getMessage());
});

// Return initialized objects
return [
    'db' => $db,
    'auth' => $auth,
    'logger' => $logger,
    'config' => $config
];
