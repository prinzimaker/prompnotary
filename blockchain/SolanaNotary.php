<?php

namespace Prompnotary\Blockchain;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;

/**
 * Solana Blockchain Notary Implementation
 *
 * Uses Solana blockchain to notarize documents by storing hashes
 * in transaction memos using the Memo program
 */
class SolanaNotary implements BlockchainInterface
{
    private string $network;
    private string $rpcUrl;
    private string $walletPrivateKey;
    private ?string $walletPublicKey = null;
    private Client $httpClient;
    private array $config;

    /**
     * Constructor
     *
     * @param array $config Solana configuration
     * @throws \Exception If configuration is invalid
     */
    public function __construct(array $config)
    {
        $this->config = $config;
        $this->network = $config['network'] ?? 'devnet';
        $this->rpcUrl = $config['rpc_url'] ?? 'https://api.devnet.solana.com';
        $this->walletPrivateKey = $config['wallet_private_key'] ?? '';

        if (empty($this->walletPrivateKey) && empty($config['keypair_path'])) {
            throw new \Exception('Solana wallet private key or keypair path is required');
        }

        $this->httpClient = new Client([
            'timeout' => 30,
            'verify' => true,
        ]);

        $this->loadWallet();
    }

    /**
     * Load wallet from private key or keypair file
     */
    private function loadWallet(): void
    {
        if (!empty($this->config['keypair_path'])) {
            $keypairPath = $this->config['keypair_path'];
            if (file_exists($keypairPath)) {
                $keypairData = json_decode(file_get_contents($keypairPath), true);
                // Solana keypair files contain byte arrays
                // This is a simplified version - in production use proper Solana SDK
                $this->walletPublicKey = $this->derivePublicKey($keypairData);
            }
        } else {
            // Derive public key from private key
            // In production, use proper Solana cryptography library
            $this->walletPublicKey = $this->derivePublicKeyFromPrivate($this->walletPrivateKey);
        }
    }

    /**
     * Derive public key from keypair data
     * This is a placeholder - use Solana SDK in production
     */
    private function derivePublicKey(array $keypairData): string
    {
        // Solana public key is the last 32 bytes of the 64-byte keypair
        if (count($keypairData) === 64) {
            $publicKeyBytes = array_slice($keypairData, 32, 32);
            return $this->base58Encode($publicKeyBytes);
        }
        throw new \Exception('Invalid keypair format');
    }

    /**
     * Derive public key from private key
     * This is a placeholder - use proper ed25519 implementation
     */
    private function derivePublicKeyFromPrivate(string $privateKey): string
    {
        // This is a simplified placeholder
        // In production, use sodium_crypto_sign_publickey_from_secretkey
        return base64_encode(substr($privateKey, 0, 32));
    }

    /**
     * Base58 encode bytes (Solana address format)
     */
    private function base58Encode(array $bytes): string
    {
        $alphabet = '123456789ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz';
        $base = strlen($alphabet);

        // Convert bytes to number
        $num = gmp_init('0');
        foreach ($bytes as $byte) {
            $num = gmp_add(gmp_mul($num, '256'), (string)$byte);
        }

        // Convert to base58
        $encoded = '';
        while (gmp_cmp($num, '0') > 0) {
            list($num, $remainder) = [gmp_div($num, (string)$base), gmp_mod($num, (string)$base)];
            $encoded = $alphabet[gmp_intval($remainder)] . $encoded;
        }

        // Add leading zeros
        foreach ($bytes as $byte) {
            if ($byte === 0) {
                $encoded = $alphabet[0] . $encoded;
            } else {
                break;
            }
        }

        return $encoded;
    }

    /**
     * {@inheritdoc}
     */
    public function notarize(string $documentHash, array $metadata = []): array
    {
        try {
            // Prepare memo with document hash and metadata
            $memoData = json_encode([
                'hash' => $documentHash,
                'timestamp' => time(),
                'metadata' => $metadata,
                'version' => '1.0'
            ]);

            // Create transaction with memo
            $transaction = $this->createMemoTransaction($memoData);

            // Send transaction to Solana network
            $txSignature = $this->sendTransaction($transaction);

            // Wait for confirmation
            $this->confirmTransaction($txSignature);

            return [
                'tx_id' => $txSignature,
                'timestamp' => time(),
                'blockchain' => 'solana',
                'network' => $this->network,
                'address' => $this->walletPublicKey,
                'explorer_url' => $this->getExplorerUrl($txSignature),
                'status' => 'confirmed'
            ];

        } catch (\Exception $e) {
            throw new \Exception('Solana notarization failed: ' . $e->getMessage());
        }
    }

    /**
     * Create a memo transaction
     */
    private function createMemoTransaction(string $memo): array
    {
        // This is a simplified version
        // In production, use Solana Web3 SDK to properly create and sign transactions

        $recentBlockhash = $this->getRecentBlockhash();

        return [
            'feePayer' => $this->walletPublicKey,
            'recentBlockhash' => $recentBlockhash,
            'instructions' => [
                [
                    'programId' => 'MemoSq4gqABAXKb96qnH8TysNcWxMyWCqXgDLGmfcHr', // Memo program
                    'keys' => [],
                    'data' => base64_encode($memo)
                ]
            ]
        ];
    }

    /**
     * Get recent blockhash from Solana
     */
    private function getRecentBlockhash(): string
    {
        $response = $this->rpcCall('getRecentBlockhash', [
            ['commitment' => 'confirmed']
        ]);

        return $response['result']['value']['blockhash'] ?? '';
    }

    /**
     * Send transaction to Solana network
     */
    private function sendTransaction(array $transaction): string
    {
        // Sign transaction (simplified - use proper signing in production)
        $signedTransaction = $this->signTransaction($transaction);

        $response = $this->rpcCall('sendTransaction', [
            $signedTransaction,
            ['encoding' => 'base64']
        ]);

        return $response['result'] ?? '';
    }

    /**
     * Sign transaction (placeholder)
     */
    private function signTransaction(array $transaction): string
    {
        // This is a placeholder
        // In production, use Solana SDK to properly sign transactions
        // with ed25519 signature
        return base64_encode(json_encode($transaction));
    }

    /**
     * Confirm transaction
     */
    private function confirmTransaction(string $signature, int $maxRetries = 30): void
    {
        $retries = 0;
        while ($retries < $maxRetries) {
            $response = $this->rpcCall('getSignatureStatuses', [[$signature]]);

            if (isset($response['result']['value'][0])) {
                $status = $response['result']['value'][0];
                if ($status !== null && isset($status['confirmationStatus'])) {
                    if ($status['confirmationStatus'] === 'confirmed' ||
                        $status['confirmationStatus'] === 'finalized') {
                        return;
                    }
                }
            }

            sleep(1);
            $retries++;
        }

        throw new \Exception('Transaction confirmation timeout');
    }

    /**
     * {@inheritdoc}
     */
    public function verify(string $documentHash): ?array
    {
        // In production, this would search through transactions
        // For now, we'll implement a basic version that checks recent transactions

        try {
            $signatures = $this->getSignaturesForAddress($this->walletPublicKey, 100);

            foreach ($signatures as $sig) {
                $tx = $this->getTransaction($sig['signature']);
                if ($tx && isset($tx['memo'])) {
                    $memoData = json_decode($tx['memo'], true);
                    if ($memoData && isset($memoData['hash']) && $memoData['hash'] === $documentHash) {
                        return $tx;
                    }
                }
            }

            return null;
        } catch (\Exception $e) {
            throw new \Exception('Verification failed: ' . $e->getMessage());
        }
    }

    /**
     * Get signatures for address
     */
    private function getSignaturesForAddress(string $address, int $limit = 100): array
    {
        $response = $this->rpcCall('getSignaturesForAddress', [
            $address,
            ['limit' => $limit]
        ]);

        return $response['result'] ?? [];
    }

    /**
     * {@inheritdoc}
     */
    public function getTransaction(string $transactionId): ?array
    {
        try {
            $response = $this->rpcCall('getTransaction', [
                $transactionId,
                ['encoding' => 'json']
            ]);

            if (isset($response['result'])) {
                $tx = $response['result'];

                // Extract memo from transaction
                $memo = null;
                if (isset($tx['transaction']['message']['instructions'])) {
                    foreach ($tx['transaction']['message']['instructions'] as $instruction) {
                        if (isset($instruction['data'])) {
                            $memo = base64_decode($instruction['data']);
                            break;
                        }
                    }
                }

                return [
                    'tx_id' => $transactionId,
                    'timestamp' => $tx['blockTime'] ?? null,
                    'memo' => $memo,
                    'slot' => $tx['slot'] ?? null,
                    'network' => $this->network
                ];
            }

            return null;
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * {@inheritdoc}
     */
    public function getNetwork(): string
    {
        return $this->network;
    }

    /**
     * {@inheritdoc}
     */
    public function getAddress(): string
    {
        return $this->walletPublicKey ?? '';
    }

    /**
     * {@inheritdoc}
     */
    public function isConnected(): bool
    {
        try {
            $response = $this->rpcCall('getHealth', []);
            return isset($response['result']) && $response['result'] === 'ok';
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * {@inheritdoc}
     */
    public function getEstimatedCost(): float
    {
        // Solana transaction fee is typically around 0.000005 SOL
        return 0.000005;
    }

    /**
     * Get block explorer URL for transaction
     */
    private function getExplorerUrl(string $txSignature): string
    {
        $baseUrl = $this->network === 'mainnet-beta'
            ? 'https://explorer.solana.com'
            : "https://explorer.solana.com?cluster={$this->network}";

        return "{$baseUrl}/tx/{$txSignature}";
    }

    /**
     * Make RPC call to Solana
     */
    private function rpcCall(string $method, array $params = []): array
    {
        try {
            $response = $this->httpClient->post($this->rpcUrl, [
                'json' => [
                    'jsonrpc' => '2.0',
                    'id' => 1,
                    'method' => $method,
                    'params' => $params
                ]
            ]);

            $body = json_decode($response->getBody()->getContents(), true);

            if (isset($body['error'])) {
                throw new \Exception($body['error']['message'] ?? 'RPC call failed');
            }

            return $body;
        } catch (GuzzleException $e) {
            throw new \Exception('RPC request failed: ' . $e->getMessage());
        }
    }
}
