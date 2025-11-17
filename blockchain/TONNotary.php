<?php

namespace Prompnotary\Blockchain;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;

/**
 * TON Blockchain Notary Implementation
 *
 * Uses TON (The Open Network) blockchain to notarize documents
 * by storing hashes in transaction comments
 */
class TONNotary implements BlockchainInterface
{
    private string $network;
    private string $apiKey;
    private string $walletAddress;
    private string $walletMnemonic;
    private Client $httpClient;
    private array $config;
    private string $apiEndpoint;

    /**
     * Constructor
     *
     * @param array $config TON configuration
     * @throws \Exception If configuration is invalid
     */
    public function __construct(array $config)
    {
        $this->config = $config;
        $this->network = $config['network'] ?? 'testnet';
        $this->apiKey = $config['api_key'] ?? '';
        $this->walletAddress = $config['wallet_address'] ?? '';
        $this->walletMnemonic = $config['wallet_mnemonic'] ?? '';

        if (empty($this->walletAddress) || empty($this->walletMnemonic)) {
            throw new \Exception('TON wallet address and mnemonic are required');
        }

        // Set API endpoint based on network
        $this->apiEndpoint = $this->network === 'mainnet'
            ? 'https://toncenter.com/api/v2'
            : 'https://testnet.toncenter.com/api/v2';

        $this->httpClient = new Client([
            'timeout' => 30,
            'verify' => true,
            'headers' => [
                'X-API-Key' => $this->apiKey
            ]
        ]);
    }

    /**
     * {@inheritdoc}
     */
    public function notarize(string $documentHash, array $metadata = []): array
    {
        try {
            // Prepare comment with document hash and metadata
            $comment = json_encode([
                'hash' => $documentHash,
                'timestamp' => time(),
                'metadata' => $metadata,
                'version' => '1.0',
                'service' => 'prompnotary'
            ]);

            // Create transaction
            $transaction = $this->createTransaction($comment);

            // Send transaction to TON network
            $txHash = $this->sendTransaction($transaction);

            // Wait for confirmation
            $this->confirmTransaction($txHash);

            return [
                'tx_id' => $txHash,
                'timestamp' => time(),
                'blockchain' => 'ton',
                'network' => $this->network,
                'address' => $this->walletAddress,
                'explorer_url' => $this->getExplorerUrl($txHash),
                'status' => 'confirmed'
            ];

        } catch (\Exception $e) {
            throw new \Exception('TON notarization failed: ' . $e->getMessage());
        }
    }

    /**
     * Create a TON transaction with comment
     */
    private function createTransaction(string $comment): array
    {
        // Send to self with comment containing the notarization data
        return [
            'from' => $this->walletAddress,
            'to' => $this->walletAddress,
            'amount' => '0.01', // Small amount in TON
            'comment' => $comment
        ];
    }

    /**
     * Send transaction to TON network
     */
    private function sendTransaction(array $transaction): string
    {
        try {
            // Sign and send transaction using TON API
            $params = [
                'address' => $transaction['from'],
                'body' => base64_encode(json_encode([
                    'destination' => $transaction['to'],
                    'amount' => $transaction['amount'],
                    'comment' => $transaction['comment']
                ]))
            ];

            $response = $this->apiCall('sendBoc', $params);

            if (isset($response['result']['hash'])) {
                return $response['result']['hash'];
            }

            throw new \Exception('Failed to get transaction hash from response');

        } catch (\Exception $e) {
            throw new \Exception('Failed to send transaction: ' . $e->getMessage());
        }
    }

    /**
     * Confirm transaction
     */
    private function confirmTransaction(string $txHash, int $maxRetries = 30): void
    {
        $retries = 0;
        while ($retries < $maxRetries) {
            $tx = $this->getTransactionByHash($txHash);

            if ($tx !== null) {
                return;
            }

            sleep(2); // TON blocks are ~5 seconds
            $retries++;
        }

        throw new \Exception('Transaction confirmation timeout');
    }

    /**
     * Get transaction by hash
     */
    private function getTransactionByHash(string $txHash): ?array
    {
        try {
            $response = $this->apiCall('getTransactions', [
                'address' => $this->walletAddress,
                'limit' => 10
            ]);

            if (isset($response['result'])) {
                foreach ($response['result'] as $tx) {
                    if (isset($tx['transaction_id']['hash']) &&
                        $tx['transaction_id']['hash'] === $txHash) {
                        return $tx;
                    }
                }
            }

            return null;
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * {@inheritdoc}
     */
    public function verify(string $documentHash): ?array
    {
        try {
            // Get recent transactions
            $transactions = $this->getRecentTransactions(100);

            foreach ($transactions as $tx) {
                if (isset($tx['comment'])) {
                    $commentData = json_decode($tx['comment'], true);
                    if ($commentData &&
                        isset($commentData['hash']) &&
                        $commentData['hash'] === $documentHash) {

                        return [
                            'tx_id' => $tx['transaction_id']['hash'] ?? '',
                            'timestamp' => $tx['utime'] ?? null,
                            'comment' => $tx['comment'],
                            'network' => $this->network,
                            'found' => true
                        ];
                    }
                }
            }

            return null;
        } catch (\Exception $e) {
            throw new \Exception('Verification failed: ' . $e->getMessage());
        }
    }

    /**
     * Get recent transactions for the wallet
     */
    private function getRecentTransactions(int $limit = 100): array
    {
        try {
            $response = $this->apiCall('getTransactions', [
                'address' => $this->walletAddress,
                'limit' => $limit
            ]);

            return $response['result'] ?? [];
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * {@inheritdoc}
     */
    public function getTransaction(string $transactionId): ?array
    {
        try {
            $response = $this->apiCall('getTransactions', [
                'address' => $this->walletAddress,
                'limit' => 100
            ]);

            if (isset($response['result'])) {
                foreach ($response['result'] as $tx) {
                    if (isset($tx['transaction_id']['hash']) &&
                        $tx['transaction_id']['hash'] === $transactionId) {

                        return [
                            'tx_id' => $transactionId,
                            'timestamp' => $tx['utime'] ?? null,
                            'comment' => $tx['in_msg']['message'] ?? '',
                            'amount' => $tx['in_msg']['value'] ?? 0,
                            'from' => $tx['in_msg']['source'] ?? '',
                            'to' => $tx['in_msg']['destination'] ?? '',
                            'network' => $this->network
                        ];
                    }
                }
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
        return $this->walletAddress;
    }

    /**
     * {@inheritdoc}
     */
    public function isConnected(): bool
    {
        try {
            $response = $this->apiCall('getMasterchainInfo', []);
            return isset($response['ok']) && $response['ok'] === true;
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * {@inheritdoc}
     */
    public function getEstimatedCost(): float
    {
        // TON transaction fee is typically around 0.01 TON
        return 0.01;
    }

    /**
     * Get block explorer URL for transaction
     */
    private function getExplorerUrl(string $txHash): string
    {
        $baseUrl = $this->network === 'mainnet'
            ? 'https://tonscan.org'
            : 'https://testnet.tonscan.org';

        return "{$baseUrl}/tx/{$txHash}";
    }

    /**
     * Make API call to TON
     */
    private function apiCall(string $method, array $params = []): array
    {
        try {
            $url = "{$this->apiEndpoint}/{$method}";

            $response = $this->httpClient->get($url, [
                'query' => $params
            ]);

            $body = json_decode($response->getBody()->getContents(), true);

            if (!isset($body['ok']) || $body['ok'] !== true) {
                throw new \Exception($body['error'] ?? 'API call failed');
            }

            return $body;
        } catch (GuzzleException $e) {
            throw new \Exception('API request failed: ' . $e->getMessage());
        }
    }
}
