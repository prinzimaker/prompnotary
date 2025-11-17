<?php

namespace Prompnotary\Blockchain;

/**
 * Blockchain Interface
 *
 * Common interface for all blockchain implementations
 */
interface BlockchainInterface
{
    /**
     * Notarize a document hash on the blockchain
     *
     * @param string $documentHash The SHA-256 hash of the document
     * @param array $metadata Additional metadata to store
     * @return array Transaction details including tx_id, timestamp, and blockchain address
     * @throws \Exception If notarization fails
     */
    public function notarize(string $documentHash, array $metadata = []): array;

    /**
     * Verify if a document hash exists on the blockchain
     *
     * @param string $documentHash The SHA-256 hash to verify
     * @return array|null Notarization details if found, null otherwise
     * @throws \Exception If verification fails
     */
    public function verify(string $documentHash): ?array;

    /**
     * Get transaction details from the blockchain
     *
     * @param string $transactionId The blockchain transaction ID
     * @return array|null Transaction details if found, null otherwise
     * @throws \Exception If query fails
     */
    public function getTransaction(string $transactionId): ?array;

    /**
     * Get the current blockchain network name
     *
     * @return string Network name (e.g., 'devnet', 'mainnet')
     */
    public function getNetwork(): string;

    /**
     * Get the wallet/account address used for notarization
     *
     * @return string Blockchain address
     */
    public function getAddress(): string;

    /**
     * Check if the blockchain connection is working
     *
     * @return bool True if connected, false otherwise
     */
    public function isConnected(): bool;

    /**
     * Get the estimated cost for a notarization transaction
     *
     * @return float Cost in the blockchain's native currency
     */
    public function getEstimatedCost(): float;
}
