<?php
/**
 * Notarization API Endpoint
 *
 * Handles document notarization on blockchain
 */

$init = require __DIR__ . '/../bootstrap.php';
['db' => $db, 'auth' => $auth, 'logger' => $logger, 'config' => $config] = $init;

use Prompnotary\Api\Response;
use Prompnotary\Blockchain\SolanaNotary;
use Prompnotary\Blockchain\TONNotary;
use Ramsey\Uuid\Uuid;

$method = Response::getMethod();
$id = $_GET['id'] ?? null;

// Require authentication
$user = $auth->requireAuth();

// Log request
$logger->logApiRequest('/api/v1/notarize', $method, $user);

// Initialize blockchain
$blockchainType = $config['blockchain']['primary'];
$blockchain = null;

try {
    if ($blockchainType === 'solana') {
        $blockchain = new SolanaNotary($config['blockchain']['solana']);
    } elseif ($blockchainType === 'ton') {
        $blockchain = new TONNotary($config['blockchain']['ton']);
    } else {
        Response::error('Invalid blockchain configuration');
    }

    // Check blockchain connection
    if (!$blockchain->isConnected()) {
        Response::error('Blockchain connection failed', 503);
    }

} catch (\Exception $e) {
    $logger->error('Blockchain initialization failed: ' . $e->getMessage());
    Response::error('Blockchain service unavailable', 503);
}

try {
    if ($method === 'POST' && $id === null) {
        // Notarize a new document
        $data = Response::getJsonBody();

        // Handle file upload if present
        $file = Response::getFile('document');
        $documentContent = null;

        if ($file) {
            // File uploaded via multipart/form-data
            if ($file['error'] !== UPLOAD_ERR_OK) {
                Response::error('File upload failed');
            }

            // Validate file size
            $maxSize = $config['upload']['max_size'];
            if ($file['size'] > $maxSize) {
                Response::error("File too large. Maximum size: " . ($maxSize / 1048576) . "MB");
            }

            $documentContent = file_get_contents($file['tmp_name']);
            $documentName = $file['name'];
            $documentSize = $file['size'];
            $documentType = $file['type'];
        } elseif (isset($data['document'])) {
            // Document sent as base64 in JSON
            $documentContent = base64_decode($data['document']);
            $documentName = $data['filename'] ?? 'document.txt';
            $documentSize = strlen($documentContent);
            $documentType = $data['mime_type'] ?? 'application/octet-stream';
        } else {
            Response::error('No document provided');
        }

        // Calculate document hash
        $documentHash = hash('sha256', $documentContent);

        // Check if already notarized
        $existing = $db->fetchOne(
            'SELECT * FROM notarizations WHERE document_hash = :hash AND user_id = :user_id',
            ['hash' => $documentHash, 'user_id' => $user['id']]
        );

        if ($existing) {
            Response::success([
                'already_notarized' => true,
                'notarization_id' => $existing['uuid'],
                'blockchain_tx' => $existing['blockchain_tx'],
                'notarized_at' => $existing['notarized_at']
            ], 'Document already notarized');
        }

        // Prepare metadata
        $metadata = [
            'user_id' => $user['id'],
            'user_email' => $user['email'],
            'document_name' => $documentName,
            'document_size' => $documentSize,
            'document_type' => $documentType,
            'description' => $data['description'] ?? Response::getPost('description', ''),
            'notarized_by' => 'Prompnotary v1.0'
        ];

        // Notarize on blockchain
        $logger->info('Notarizing document', [
            'hash' => $documentHash,
            'user_id' => $user['id']
        ]);

        $blockchainResult = $blockchain->notarize($documentHash, $metadata);

        // Save to database
        $uuid = Uuid::uuid4()->toString();
        $notarizationId = $db->insert('notarizations', [
            'uuid' => $uuid,
            'user_id' => $user['id'],
            'document_hash' => $documentHash,
            'document_name' => $documentName,
            'document_size' => $documentSize,
            'document_type' => $documentType,
            'description' => $metadata['description'],
            'blockchain_network' => $blockchainResult['network'],
            'blockchain_tx' => $blockchainResult['tx_id'],
            'blockchain_address' => $blockchainResult['address'],
            'metadata' => json_encode($metadata),
            'status' => 'confirmed'
        ]);

        $logger->info('Document notarized successfully', [
            'notarization_id' => $uuid,
            'tx_id' => $blockchainResult['tx_id']
        ]);

        Response::success([
            'notarization_id' => $uuid,
            'document_hash' => $documentHash,
            'blockchain' => $blockchainType,
            'blockchain_tx' => $blockchainResult['tx_id'],
            'blockchain_network' => $blockchainResult['network'],
            'explorer_url' => $blockchainResult['explorer_url'],
            'timestamp' => time(),
            'certificate_url' => $config['app']['url'] . "/api/v1/certificate.php?id={$uuid}"
        ], 'Document notarized successfully', 201);

    } elseif ($method === 'GET' && $id !== null) {
        // Get notarization details
        $notarization = $db->fetchOne(
            'SELECT * FROM notarizations WHERE uuid = :uuid',
            ['uuid' => $id]
        );

        if (!$notarization) {
            Response::notFound('Notarization not found');
        }

        // Check if user owns this notarization or make it public
        // For now, anyone can view notarization details
        Response::success([
            'notarization_id' => $notarization['uuid'],
            'document_hash' => $notarization['document_hash'],
            'document_name' => $notarization['document_name'],
            'blockchain_network' => $notarization['blockchain_network'],
            'blockchain_tx' => $notarization['blockchain_tx'],
            'notarized_at' => $notarization['notarized_at'],
            'status' => $notarization['status'],
            'metadata' => json_decode($notarization['metadata'], true)
        ]);

    } else {
        Response::error('Method not allowed', 405);
    }

} catch (\Exception $e) {
    $logger->error('Notarization API error: ' . $e->getMessage());
    Response::error($e->getMessage());
}
