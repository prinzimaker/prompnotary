# Blockchain Integration Guide

Technical guide for blockchain integration in Prompnotary.

## Overview

Prompnotary supports multiple blockchain networks for document notarization:
- **Solana** (Primary, recommended)
- **TON** (The Open Network)
- Modular architecture allows adding more blockchains

## Why Blockchain?

Document notarization on blockchain provides:
- **Immutability**: Records cannot be altered or deleted
- **Timestamp Proof**: Blockchain timestamp proves document existed at specific time
- **Decentralization**: No single point of failure
- **Transparency**: Anyone can verify on-chain
- **Cost-Effective**: Low transaction fees on modern blockchains

## How It Works

### 1. Document Hashing

```php
// Calculate SHA-256 hash
$documentContent = file_get_contents('document.pdf');
$documentHash = hash('sha256', $documentContent);
```

**Why hash instead of full document?**
- Privacy: Actual document content remains private
- Efficiency: Hashes are fixed size (256 bits)
- Security: SHA-256 is cryptographically secure
- Cost: Smaller data = lower blockchain fees

### 2. Blockchain Transaction

The hash is stored on-chain with metadata:
```json
{
  "hash": "abc123...",
  "timestamp": 1234567890,
  "user_id": 1,
  "metadata": {
    "document_name": "contract.pdf",
    "user_email": "user@example.com"
  }
}
```

### 3. Verification

Anyone can verify:
1. Hash the document
2. Search blockchain for matching hash
3. Compare timestamps and metadata

## Solana Integration

### Why Solana?

- **Fast**: ~400ms block time
- **Cheap**: ~$0.00025 per transaction
- **Scalable**: 65,000+ TPS capacity
- **Developer-Friendly**: Excellent tooling and docs

### Architecture

```
Application
    ↓
SolanaNotary.php
    ↓
Solana RPC API
    ↓
Solana Blockchain (Memo Program)
```

### Memo Program

Solana's Memo program is perfect for notarization:
- Stores arbitrary data on-chain
- Permanent and immutable
- Minimal cost
- Built-in and audited

### Implementation Details

**Creating Transaction:**

```php
public function notarize(string $documentHash, array $metadata): array
{
    // Prepare memo with hash and metadata
    $memoData = json_encode([
        'hash' => $documentHash,
        'timestamp' => time(),
        'metadata' => $metadata,
        'version' => '1.0'
    ]);

    // Create transaction with Memo program
    $transaction = $this->createMemoTransaction($memoData);

    // Send to Solana network
    $txSignature = $this->sendTransaction($transaction);

    // Wait for confirmation
    $this->confirmTransaction($txSignature);

    return [
        'tx_id' => $txSignature,
        'timestamp' => time(),
        'blockchain' => 'solana',
        'network' => $this->network,
        'address' => $this->walletPublicKey
    ];
}
```

**Verification:**

```php
public function verify(string $documentHash): ?array
{
    // Get recent transactions from wallet
    $signatures = $this->getSignaturesForAddress($this->walletPublicKey);

    // Search for matching hash
    foreach ($signatures as $sig) {
        $tx = $this->getTransaction($sig['signature']);
        if ($tx && isset($tx['memo'])) {
            $memoData = json_decode($tx['memo'], true);
            if ($memoData['hash'] === $documentHash) {
                return $tx;
            }
        }
    }

    return null;
}
```

### Networks

**Devnet (Development)**
- RPC: `https://api.devnet.solana.com`
- Free SOL via airdrop
- For testing only

**Testnet (Pre-Production)**
- RPC: `https://api.testnet.solana.com`
- Similar to mainnet
- Free SOL available

**Mainnet-Beta (Production)**
- RPC: `https://api.mainnet-beta.solana.com`
- Real SOL required
- Production use

### Costs

Typical costs on Mainnet:
- Transaction fee: ~0.000005 SOL
- At $100/SOL: ~$0.0005 per notarization
- At $20/SOL: ~$0.0001 per notarization

### Best Practices

1. **Use RPC Pools**: Consider paid RPC services for reliability
   - Helius
   - QuickNode
   - Alchemy

2. **Wallet Management**:
   - Keep private keys secure
   - Use environment variables
   - Never commit keys to version control
   - Use separate wallets for dev/prod

3. **Error Handling**:
   - Implement retry logic for network issues
   - Handle confirmation timeouts
   - Log all blockchain transactions

4. **Monitoring**:
   - Monitor wallet balance
   - Alert on low balance
   - Track transaction success rate
   - Monitor RPC endpoint health

### Explorer Links

View transactions on Solana Explorer:
```php
private function getExplorerUrl(string $txSignature): string
{
    $baseUrl = $this->network === 'mainnet-beta'
        ? 'https://explorer.solana.com'
        : "https://explorer.solana.com?cluster={$this->network}";

    return "{$baseUrl}/tx/{$txSignature}";
}
```

## TON Integration

### Why TON?

- **Telegram Integration**: Native Telegram support
- **Fast**: ~5 second finality
- **Growing Ecosystem**: Expanding developer community
- **Affordable**: Low transaction costs

### Architecture

```
Application
    ↓
TONNotary.php
    ↓
TON API (toncenter.com)
    ↓
TON Blockchain
```

### Implementation

**Transaction with Comment:**

```php
public function notarize(string $documentHash, array $metadata): array
{
    $comment = json_encode([
        'hash' => $documentHash,
        'timestamp' => time(),
        'metadata' => $metadata,
        'service' => 'prompnotary'
    ]);

    // Send transaction to self with comment
    $transaction = [
        'from' => $this->walletAddress,
        'to' => $this->walletAddress,
        'amount' => '0.01', // TON
        'comment' => $comment
    ];

    $txHash = $this->sendTransaction($transaction);

    return [
        'tx_id' => $txHash,
        'blockchain' => 'ton',
        'network' => $this->network
    ];
}
```

### Networks

**Testnet**
- API: `https://testnet.toncenter.com/api/v2`
- Free TON for testing

**Mainnet**
- API: `https://toncenter.com/api/v2`
- Real TON required

### Costs

Typical costs:
- Transaction fee: ~0.01 TON
- At $2/TON: ~$0.02 per notarization

## Adding New Blockchains

### 1. Implement Interface

```php
<?php
namespace Prompnotary\Blockchain;

class EthereumNotary implements BlockchainInterface
{
    public function notarize(string $documentHash, array $metadata = []): array
    {
        // Implement Ethereum notarization
    }

    public function verify(string $documentHash): ?array
    {
        // Implement Ethereum verification
    }

    // ... other methods
}
```

### 2. Update Configuration

```php
// config/config.php
'blockchain' => [
    'primary' => 'ethereum',

    'ethereum' => [
        'enabled' => true,
        'network' => 'mainnet',
        'rpc_url' => 'https://eth.llamarpc.com',
        'contract_address' => '0x...',
        'private_key' => getenv('ETH_PRIVATE_KEY')
    ]
]
```

### 3. Update API

```php
// api/v1/notarize.php
$blockchainType = $config['blockchain']['primary'];

if ($blockchainType === 'ethereum') {
    $blockchain = new EthereumNotary($config['blockchain']['ethereum']);
}
```

## Blockchain Comparison

| Feature | Solana | TON | Ethereum |
|---------|--------|-----|----------|
| Block Time | ~400ms | ~5s | ~12s |
| TPS | 65,000+ | 100,000+ | ~15 |
| Tx Cost | ~$0.0005 | ~$0.02 | ~$1-50 |
| Finality | ~1s | ~5s | ~15min |
| Storage | Memo | Comment | Smart Contract |

## Security Considerations

### 1. Private Key Security

```bash
# Never do this:
SOLANA_WALLET_PRIVATE_KEY=abc123  # In version control

# Instead:
SOLANA_WALLET_PRIVATE_KEY=${SECRET_KEY}  # From secure vault
```

### 2. RPC Endpoint Security

- Use authenticated RPC endpoints
- Implement rate limiting
- Monitor for suspicious activity
- Use multiple RPC endpoints for redundancy

### 3. Transaction Signing

- Sign transactions server-side only
- Never expose private keys to client
- Validate all inputs before signing
- Log all signature attempts

### 4. Verification

- Always verify on-chain, not just database
- Check transaction confirmation status
- Validate block depth (finality)
- Handle blockchain reorganizations

## Performance Optimization

### 1. Batch Notarization

```php
public function notarizeBatch(array $documents): array
{
    // Combine multiple hashes in single transaction
    $hashes = array_map(fn($doc) => hash('sha256', $doc), $documents);

    $memoData = json_encode([
        'hashes' => $hashes,
        'timestamp' => time(),
        'batch_size' => count($hashes)
    ]);

    // Single transaction for all documents
    return $this->notarize($memoData);
}
```

### 2. Caching

```php
// Cache blockchain queries
$cacheKey = "tx_{$transactionId}";
$cached = $cache->get($cacheKey);

if ($cached === null) {
    $cached = $this->getTransaction($transactionId);
    $cache->set($cacheKey, $cached, 3600); // 1 hour
}
```

### 3. Async Processing

```php
// Queue notarization for background processing
$queue->push(new NotarizeJob([
    'document_hash' => $hash,
    'user_id' => $userId,
    'metadata' => $metadata
]));
```

## Monitoring & Analytics

### Track Metrics

```php
// Log notarization
$logger->info('Notarization completed', [
    'blockchain' => 'solana',
    'tx_id' => $txSignature,
    'cost' => 0.000005,
    'duration' => $elapsed,
    'user_id' => $userId
]);
```

### Monitor Costs

```php
// Check wallet balance
$balance = $solana->getBalance();

if ($balance < 0.1) {
    $alerter->send('Low Solana balance: ' . $balance . ' SOL');
}
```

### Transaction Status

```php
// Monitor failed transactions
if ($status === 'failed') {
    $logger->error('Transaction failed', [
        'tx_id' => $txId,
        'error' => $error,
        'retry_count' => $retryCount
    ]);
}
```

## Troubleshooting

### Common Issues

**Transaction Not Confirming**
- Check RPC endpoint status
- Verify wallet has sufficient balance
- Increase confirmation timeout
- Check network congestion

**Invalid Signature**
- Verify private key format
- Check keypair file permissions
- Ensure correct network (devnet vs mainnet)

**RPC Rate Limiting**
- Use paid RPC service
- Implement request caching
- Add retry logic with backoff

## Future Enhancements

- [ ] Support for more blockchains (Ethereum, Polygon, etc.)
- [ ] Batch notarization
- [ ] IPFS integration for document storage
- [ ] Multi-sig wallet support
- [ ] Automated balance monitoring
- [ ] Blockchain analytics dashboard
- [ ] Cross-chain verification

## Resources

### Solana
- Docs: https://docs.solana.com
- Explorer: https://explorer.solana.com
- RPC Providers: https://solana.com/rpc

### TON
- Docs: https://ton.org/docs
- Explorer: https://tonscan.org
- API: https://toncenter.com

### General
- Blockchain Notarization: https://en.wikipedia.org/wiki/Blockchain#Notarization
- SHA-256: https://en.wikipedia.org/wiki/SHA-2
