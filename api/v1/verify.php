<?php
/**
 * Verification API Endpoint
 *
 * Handles document verification against blockchain
 */

$init = require __DIR__ . '/../bootstrap.php';
['db' => $db, 'auth' => $auth, 'logger' => $logger, 'config' => $config] = $init;

use Prompnotary\Api\Response;

$method = Response::getMethod();
$hash = $_GET['hash'] ?? null;

// Log request (verification doesn't require auth)
$logger->logApiRequest('/api/v1/verify', $method);

try {
    if ($method === 'POST') {
        // Verify a document
        $data = Response::getJsonBody();

        // Handle file upload if present
        $file = Response::getFile('document');
        $documentContent = null;

        if ($file) {
            if ($file['error'] !== UPLOAD_ERR_OK) {
                Response::error('File upload failed');
            }
            $documentContent = file_get_contents($file['tmp_name']);
        } elseif (isset($data['document'])) {
            $documentContent = base64_decode($data['document']);
        } elseif (isset($data['hash'])) {
            // Direct hash verification
            $documentHash = $data['hash'];
        } else {
            Response::error('No document or hash provided');
        }

        // Calculate document hash if not provided
        if (!isset($documentHash)) {
            $documentHash = hash('sha256', $documentContent);
        }

        // Log verification attempt
        $db->insert('verification_attempts', [
            'document_hash' => $documentHash,
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? 'unknown'
        ]);

        // Search in database
        $notarization = $db->fetchOne(
            'SELECT * FROM notarizations WHERE document_hash = :hash AND status = :status',
            ['hash' => $documentHash, 'status' => 'confirmed']
        );

        if (!$notarization) {
            // Update verification attempt
            Response::success([
                'verified' => false,
                'document_hash' => $documentHash,
                'message' => 'Document not found in notarization registry'
            ]);
        }

        // Update verification attempt with found notarization
        $db->query(
            'UPDATE verification_attempts SET notarization_id = :id, found = 1 WHERE document_hash = :hash ORDER BY created_at DESC LIMIT 1',
            ['id' => $notarization['id'], 'hash' => $documentHash]
        );

        // Get user info
        $user = $db->fetchOne(
            'SELECT email, full_name FROM users WHERE id = :id',
            ['id' => $notarization['user_id']]
        );

        Response::success([
            'verified' => true,
            'document_hash' => $documentHash,
            'notarization' => [
                'id' => $notarization['uuid'],
                'notarized_at' => $notarization['notarized_at'],
                'blockchain_network' => $notarization['blockchain_network'],
                'blockchain_tx' => $notarization['blockchain_tx'],
                'document_name' => $notarization['document_name'],
                'notarized_by' => $user['email'] ?? 'Unknown',
                'status' => $notarization['status']
            ],
            'certificate_url' => $config['app']['url'] . "/api/v1/certificate.php?id={$notarization['uuid']}"
        ], 'Document is notarized');

    } elseif ($method === 'GET' && $hash !== null) {
        // Check if hash is notarized
        $notarization = $db->fetchOne(
            'SELECT * FROM notarizations WHERE document_hash = :hash AND status = :status',
            ['hash' => $hash, 'status' => 'confirmed']
        );

        if (!$notarization) {
            Response::success([
                'verified' => false,
                'document_hash' => $hash
            ]);
        }

        Response::success([
            'verified' => true,
            'document_hash' => $hash,
            'notarization_id' => $notarization['uuid'],
            'notarized_at' => $notarization['notarized_at']
        ]);

    } else {
        Response::error('Method not allowed', 405);
    }

} catch (\Exception $e) {
    $logger->error('Verification API error: ' . $e->getMessage());
    Response::error($e->getMessage());
}
