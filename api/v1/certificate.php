<?php
/**
 * Certificate API Endpoint
 *
 * Generates notarization certificates
 */

$init = require __DIR__ . '/../bootstrap.php';
['db' => $db, 'logger' => $logger, 'config' => $config] = $init;

use Prompnotary\Api\Response;

$method = Response::getMethod();
$id = $_GET['id'] ?? null;

// Log request
$logger->logApiRequest('/api/v1/certificate', $method);

if ($method !== 'GET' || !$id) {
    Response::error('Method not allowed or missing ID', 405);
}

try {
    // Get notarization
    $notarization = $db->fetchOne(
        'SELECT n.*, u.email, u.full_name FROM notarizations n
         JOIN users u ON n.user_id = u.id
         WHERE n.uuid = :uuid AND n.status = :status',
        ['uuid' => $id, 'status' => 'confirmed']
    );

    if (!$notarization) {
        Response::notFound('Notarization not found');
    }

    // Check if certificate already exists
    $certificate = $db->fetchOne(
        'SELECT * FROM certificates WHERE notarization_id = :id',
        ['id' => $notarization['id']]
    );

    if ($certificate) {
        // Update download count
        $db->query(
            'UPDATE certificates SET downloaded_count = downloaded_count + 1, last_downloaded_at = NOW() WHERE id = :id',
            ['id' => $certificate['id']]
        );
    } else {
        // Create certificate record
        $certificateHash = hash('sha256', $notarization['uuid'] . $notarization['blockchain_tx']);
        $certificateId = $db->insert('certificates', [
            'notarization_id' => $notarization['id'],
            'certificate_hash' => $certificateHash,
            'format' => 'html',
            'downloaded_count' => 1
        ]);
    }

    // Generate certificate HTML
    $html = generateCertificateHTML($notarization, $config);

    // Set headers for HTML display or download
    header('Content-Type: text/html; charset=utf-8');

    // If download is requested
    if (isset($_GET['download'])) {
        header('Content-Disposition: attachment; filename="certificate_' . $id . '.html"');
    }

    echo $html;
    exit;

} catch (\Exception $e) {
    $logger->error('Certificate API error: ' . $e->getMessage());
    Response::error($e->getMessage());
}

/**
 * Generate certificate HTML
 */
function generateCertificateHTML(array $notarization, array $config): string
{
    $organization = $config['certificate']['organization'] ?? 'Prompnotary';
    $metadata = json_decode($notarization['metadata'], true);

    $html = <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notarization Certificate - {$notarization['uuid']}</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Georgia', serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 40px 20px;
            min-height: 100vh;
        }
        .certificate {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            padding: 60px;
            border-radius: 10px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            border: 20px solid #f5f5f5;
        }
        .header {
            text-align: center;
            margin-bottom: 40px;
            border-bottom: 3px solid #667eea;
            padding-bottom: 20px;
        }
        .header h1 {
            font-size: 36px;
            color: #333;
            margin-bottom: 10px;
        }
        .header .subtitle {
            font-size: 18px;
            color: #666;
            font-style: italic;
        }
        .seal {
            width: 80px;
            height: 80px;
            margin: 20px auto;
            border: 3px solid #667eea;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: #667eea;
            font-weight: bold;
        }
        .content {
            margin: 30px 0;
        }
        .field {
            margin: 20px 0;
            padding: 15px;
            background: #f9f9f9;
            border-left: 4px solid #667eea;
        }
        .field-label {
            font-weight: bold;
            color: #333;
            font-size: 14px;
            text-transform: uppercase;
            margin-bottom: 5px;
        }
        .field-value {
            font-size: 16px;
            color: #555;
            word-break: break-all;
            font-family: 'Courier New', monospace;
        }
        .footer {
            margin-top: 40px;
            padding-top: 20px;
            border-top: 2px solid #eee;
            text-align: center;
            color: #888;
            font-size: 12px;
        }
        .blockchain-link {
            display: inline-block;
            margin-top: 10px;
            padding: 10px 20px;
            background: #667eea;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            font-weight: bold;
        }
        .blockchain-link:hover {
            background: #764ba2;
        }
        @media print {
            body {
                background: white;
                padding: 0;
            }
            .certificate {
                box-shadow: none;
                border: 2px solid #333;
            }
            .blockchain-link {
                display: none;
            }
        }
    </style>
</head>
<body>
    <div class="certificate">
        <div class="header">
            <div class="seal">🔒</div>
            <h1>Certificate of Notarization</h1>
            <div class="subtitle">Blockchain-Verified Document Certification</div>
        </div>

        <div class="content">
            <p style="text-align: center; font-size: 18px; margin: 20px 0; line-height: 1.6;">
                This certifies that the following document has been notarized and recorded
                on the <strong>{$notarization['blockchain_network']}</strong> blockchain network.
            </p>

            <div class="field">
                <div class="field-label">Certificate ID</div>
                <div class="field-value">{$notarization['uuid']}</div>
            </div>

            <div class="field">
                <div class="field-label">Document Name</div>
                <div class="field-value">{$notarization['document_name']}</div>
            </div>

            <div class="field">
                <div class="field-label">Document Hash (SHA-256)</div>
                <div class="field-value">{$notarization['document_hash']}</div>
            </div>

            <div class="field">
                <div class="field-label">Blockchain Network</div>
                <div class="field-value">{$notarization['blockchain_network']}</div>
            </div>

            <div class="field">
                <div class="field-label">Blockchain Transaction ID</div>
                <div class="field-value">{$notarization['blockchain_tx']}</div>
            </div>

            <div class="field">
                <div class="field-label">Notarized By</div>
                <div class="field-value">{$notarization['email']}</div>
            </div>

            <div class="field">
                <div class="field-label">Notarization Date</div>
                <div class="field-value">{$notarization['notarized_at']}</div>
            </div>

            <div class="field">
                <div class="field-label">Blockchain Address</div>
                <div class="field-value">{$notarization['blockchain_address']}</div>
            </div>
        </div>

        <div style="text-align: center; margin: 30px 0;">
            <a href="#" class="blockchain-link" onclick="alert('View on blockchain explorer'); return false;">
                View on Blockchain Explorer
            </a>
        </div>

        <div class="footer">
            <p><strong>{$organization}</strong></p>
            <p>This certificate is cryptographically verifiable on the blockchain.</p>
            <p>Certificate generated on: " . date('Y-m-d H:i:s') . " UTC</p>
            <p style="margin-top: 15px;">
                To verify this certificate, visit:<br>
                <strong>{$config['app']['url']}/verify.php</strong>
            </p>
        </div>
    </div>

    <div style="text-align: center; margin-top: 30px;">
        <button onclick="window.print()" style="padding: 10px 30px; font-size: 16px; cursor: pointer; background: white; color: #667eea; border: 2px solid #667eea; border-radius: 5px;">
            Print Certificate
        </button>
    </div>
</body>
</html>
HTML;

    return $html;
}
