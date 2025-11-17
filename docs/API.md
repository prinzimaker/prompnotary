# Prompnotary API Documentation

Complete API reference for the Prompnotary blockchain notarization system.

## Base URL

```
http://your-domain.com/api/v1
```

## Authentication

All API endpoints (except public verification) require authentication using Bearer tokens.

### Headers

```
Authorization: Bearer YOUR_API_TOKEN
Content-Type: application/json
```

## Endpoints

### Authentication

#### Register User

Create a new user account and receive an API token.

**Endpoint:** `POST /auth.php?action=register`

**Request Body:**
```json
{
  "email": "user@example.com",
  "password": "secure_password",
  "full_name": "John Doe"
}
```

**Response:**
```json
{
  "success": true,
  "data": {
    "user_id": 1,
    "email": "user@example.com",
    "api_token": "abc123..."
  },
  "message": "User registered successfully",
  "timestamp": 1234567890
}
```

#### Login

Authenticate and receive JWT and API tokens.

**Endpoint:** `POST /auth.php?action=login`

**Request Body:**
```json
{
  "email": "user@example.com",
  "password": "secure_password"
}
```

**Response:**
```json
{
  "success": true,
  "data": {
    "user_id": 1,
    "email": "user@example.com",
    "full_name": "John Doe",
    "token": "jwt_token_here",
    "api_token": "api_token_here"
  },
  "message": "Login successful",
  "timestamp": 1234567890
}
```

#### Verify Token

Check if current token is valid.

**Endpoint:** `GET /auth.php?action=verify`

**Headers:** Requires Authorization

**Response:**
```json
{
  "success": true,
  "data": {
    "valid": true,
    "user": {
      "id": 1,
      "email": "user@example.com",
      "full_name": "John Doe"
    }
  },
  "message": "Token is valid",
  "timestamp": 1234567890
}
```

#### Regenerate API Token

Generate a new API token (invalidates old token).

**Endpoint:** `POST /auth.php?action=token`

**Headers:** Requires Authorization

**Response:**
```json
{
  "success": true,
  "data": {
    "api_token": "new_token_here",
    "user_id": 1
  },
  "message": "API token regenerated successfully",
  "timestamp": 1234567890
}
```

---

### Notarization

#### Notarize Document

Notarize a document on the blockchain.

**Endpoint:** `POST /notarize.php`

**Headers:** Requires Authorization

**Method 1: JSON with Base64**
```json
{
  "document": "base64_encoded_document",
  "filename": "document.pdf",
  "mime_type": "application/pdf",
  "description": "Contract agreement"
}
```

**Method 2: Multipart Form Data**
```
Content-Type: multipart/form-data

document: [file]
description: Contract agreement
```

**Response:**
```json
{
  "success": true,
  "data": {
    "notarization_id": "uuid-here",
    "document_hash": "sha256_hash",
    "blockchain": "solana",
    "blockchain_tx": "transaction_signature",
    "blockchain_network": "devnet",
    "explorer_url": "https://explorer.solana.com/tx/...",
    "timestamp": 1234567890,
    "certificate_url": "https://your-domain.com/api/v1/certificate.php?id=uuid"
  },
  "message": "Document notarized successfully",
  "timestamp": 1234567890
}
```

#### Get Notarization Details

Retrieve details of a specific notarization.

**Endpoint:** `GET /notarize.php?id={uuid}`

**Response:**
```json
{
  "success": true,
  "data": {
    "notarization_id": "uuid-here",
    "document_hash": "sha256_hash",
    "document_name": "document.pdf",
    "blockchain_network": "devnet",
    "blockchain_tx": "transaction_signature",
    "notarized_at": "2024-01-01 12:00:00",
    "status": "confirmed",
    "metadata": {
      "user_id": 1,
      "user_email": "user@example.com",
      "description": "Contract agreement"
    }
  },
  "timestamp": 1234567890
}
```

---

### Verification

#### Verify Document

Check if a document has been notarized.

**Endpoint:** `POST /verify.php`

**Public:** No authentication required

**Method 1: JSON with Base64**
```json
{
  "document": "base64_encoded_document"
}
```

**Method 2: JSON with Hash**
```json
{
  "hash": "sha256_hash"
}
```

**Method 3: Multipart Form Data**
```
Content-Type: multipart/form-data

document: [file]
```

**Response (Found):**
```json
{
  "success": true,
  "data": {
    "verified": true,
    "document_hash": "sha256_hash",
    "notarization": {
      "id": "uuid-here",
      "notarized_at": "2024-01-01 12:00:00",
      "blockchain_network": "devnet",
      "blockchain_tx": "transaction_signature",
      "document_name": "document.pdf",
      "notarized_by": "user@example.com",
      "status": "confirmed"
    },
    "certificate_url": "https://your-domain.com/api/v1/certificate.php?id=uuid"
  },
  "message": "Document is notarized",
  "timestamp": 1234567890
}
```

**Response (Not Found):**
```json
{
  "success": true,
  "data": {
    "verified": false,
    "document_hash": "sha256_hash",
    "message": "Document not found in notarization registry"
  },
  "timestamp": 1234567890
}
```

#### Verify by Hash

Quick hash verification.

**Endpoint:** `GET /verify.php?hash={sha256_hash}`

**Public:** No authentication required

**Response:**
```json
{
  "success": true,
  "data": {
    "verified": true,
    "document_hash": "sha256_hash",
    "notarization_id": "uuid-here",
    "notarized_at": "2024-01-01 12:00:00"
  },
  "timestamp": 1234567890
}
```

---

### Certificates

#### Get Certificate

Generate and retrieve a notarization certificate.

**Endpoint:** `GET /certificate.php?id={uuid}`

**Public:** No authentication required

**Optional Parameters:**
- `download=1` - Download certificate as HTML file

**Response:** HTML document (certificate)

---

## Error Responses

All errors follow this format:

```json
{
  "success": false,
  "error": {
    "message": "Error description",
    "code": 400
  },
  "timestamp": 1234567890
}
```

### Common Error Codes

- `400` - Bad Request (invalid parameters)
- `401` - Unauthorized (invalid or missing token)
- `403` - Forbidden (insufficient permissions)
- `404` - Not Found (resource doesn't exist)
- `422` - Validation Error (invalid input data)
- `429` - Rate Limit Exceeded
- `500` - Internal Server Error
- `503` - Service Unavailable (blockchain connection issue)

---

## Rate Limiting

Default rate limits:
- 100 requests per hour per IP address
- Authenticated users: 1000 requests per hour

Rate limit headers:
```
X-RateLimit-Limit: 100
X-RateLimit-Remaining: 95
X-RateLimit-Reset: 1234567890
```

---

## Examples

### cURL

**Notarize a document:**
```bash
curl -X POST https://your-domain.com/api/v1/notarize.php \
  -H "Authorization: Bearer YOUR_API_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "document": "'"$(base64 -w0 document.pdf)"'",
    "filename": "document.pdf",
    "description": "Important document"
  }'
```

**Verify a document:**
```bash
curl -X POST https://your-domain.com/api/v1/verify.php \
  -H "Content-Type: application/json" \
  -d '{
    "hash": "abc123..."
  }'
```

### PHP

**Notarize a document:**
```php
<?php
$ch = curl_init('https://your-domain.com/api/v1/notarize.php');
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Authorization: Bearer ' . $apiToken,
    'Content-Type: application/json'
]);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
    'document' => base64_encode(file_get_contents('document.pdf')),
    'filename' => 'document.pdf',
    'description' => 'Important document'
]));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

$response = curl_exec($ch);
$result = json_decode($response, true);

if ($result['success']) {
    echo "Notarization ID: " . $result['data']['notarization_id'];
    echo "\nBlockchain TX: " . $result['data']['blockchain_tx'];
}
?>
```

### JavaScript

**Notarize a document:**
```javascript
const formData = new FormData();
formData.append('document', fileInput.files[0]);
formData.append('description', 'Important document');

const response = await fetch('https://your-domain.com/api/v1/notarize.php', {
    method: 'POST',
    headers: {
        'Authorization': 'Bearer ' + apiToken
    },
    body: formData
});

const result = await response.json();
console.log('Notarization ID:', result.data.notarization_id);
```

### Python

**Notarize a document:**
```python
import requests
import base64

with open('document.pdf', 'rb') as f:
    document_data = base64.b64encode(f.read()).decode()

response = requests.post(
    'https://your-domain.com/api/v1/notarize.php',
    headers={
        'Authorization': f'Bearer {api_token}',
        'Content-Type': 'application/json'
    },
    json={
        'document': document_data,
        'filename': 'document.pdf',
        'description': 'Important document'
    }
)

result = response.json()
if result['success']:
    print('Notarization ID:', result['data']['notarization_id'])
    print('Blockchain TX:', result['data']['blockchain_tx'])
```

---

## Webhooks (Coming Soon)

Webhook support for notarization events will be added in a future release.

---

## Support

For API issues and questions:
- GitHub Issues: https://github.com/prinzimaker/prompnotary/issues
- Documentation: https://github.com/prinzimaker/prompnotary/tree/main/docs
