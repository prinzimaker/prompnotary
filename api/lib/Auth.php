<?php

namespace Prompnotary\Api;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

/**
 * Authentication Manager
 *
 * Handles user authentication, token generation and validation
 */
class Auth
{
    private Database $db;
    private array $config;

    public function __construct(Database $db, array $config)
    {
        $this->db = $db;
        $this->config = $config;
    }

    /**
     * Register a new user
     */
    public function register(string $email, string $password, string $fullName = ''): array
    {
        // Validate email
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new \Exception('Invalid email address');
        }

        // Check if user exists
        $existing = $this->db->fetchOne(
            'SELECT id FROM users WHERE email = :email',
            ['email' => $email]
        );

        if ($existing) {
            throw new \Exception('User already exists');
        }

        // Hash password
        $passwordHash = password_hash($password, PASSWORD_BCRYPT);

        // Generate API token
        $apiToken = $this->generateApiToken();

        // Insert user
        $userId = $this->db->insert('users', [
            'email' => $email,
            'password_hash' => $passwordHash,
            'full_name' => $fullName,
            'api_token' => $apiToken,
            'api_token_created_at' => date('Y-m-d H:i:s'),
            'status' => 'active'
        ]);

        return [
            'user_id' => $userId,
            'email' => $email,
            'api_token' => $apiToken
        ];
    }

    /**
     * Login user
     */
    public function login(string $email, string $password): array
    {
        $user = $this->db->fetchOne(
            'SELECT * FROM users WHERE email = :email AND status = :status',
            ['email' => $email, 'status' => 'active']
        );

        if (!$user) {
            throw new \Exception('Invalid credentials');
        }

        if (!password_verify($password, $user['password_hash'])) {
            throw new \Exception('Invalid credentials');
        }

        // Update last login
        $this->db->update(
            'users',
            ['last_login' => date('Y-m-d H:i:s')],
            'id = :id',
            ['id' => $user['id']]
        );

        // Generate JWT token
        $jwtToken = $this->generateJWT($user);

        return [
            'user_id' => $user['id'],
            'email' => $user['email'],
            'full_name' => $user['full_name'],
            'token' => $jwtToken,
            'api_token' => $user['api_token']
        ];
    }

    /**
     * Verify API token
     */
    public function verifyApiToken(string $token): ?array
    {
        $user = $this->db->fetchOne(
            'SELECT * FROM users WHERE api_token = :token AND status = :status',
            ['token' => $token, 'status' => 'active']
        );

        if (!$user) {
            return null;
        }

        // Check if token is expired
        $expirySeconds = $this->config['token_expiry'] ?? 2592000;
        $tokenCreatedAt = strtotime($user['api_token_created_at']);

        if (time() - $tokenCreatedAt > $expirySeconds) {
            return null;
        }

        return $user;
    }

    /**
     * Verify JWT token
     */
    public function verifyJWT(string $token): ?array
    {
        try {
            $secret = $this->config['jwt_secret'];
            $algorithm = $this->config['jwt_algorithm'] ?? 'HS256';

            $decoded = JWT::decode($token, new Key($secret, $algorithm));
            $payload = (array) $decoded;

            // Get user from database
            $user = $this->db->fetchOne(
                'SELECT * FROM users WHERE id = :id AND status = :status',
                ['id' => $payload['user_id'], 'status' => 'active']
            );

            return $user;
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Generate API token
     */
    public function generateApiToken(): string
    {
        return bin2hex(random_bytes(32));
    }

    /**
     * Generate JWT token
     */
    public function generateJWT(array $user): string
    {
        $secret = $this->config['jwt_secret'];
        $algorithm = $this->config['jwt_algorithm'] ?? 'HS256';
        $expirySeconds = $this->config['token_expiry'] ?? 2592000;

        $payload = [
            'user_id' => $user['id'],
            'email' => $user['email'],
            'iat' => time(),
            'exp' => time() + $expirySeconds
        ];

        return JWT::encode($payload, $secret, $algorithm);
    }

    /**
     * Regenerate API token for user
     */
    public function regenerateApiToken(int $userId): string
    {
        $apiToken = $this->generateApiToken();

        $this->db->update(
            'users',
            [
                'api_token' => $apiToken,
                'api_token_created_at' => date('Y-m-d H:i:s')
            ],
            'id = :id',
            ['id' => $userId]
        );

        return $apiToken;
    }

    /**
     * Get current user from request
     */
    public function getCurrentUser(): ?array
    {
        // Check Authorization header
        $headers = getallheaders();
        $authHeader = $headers['Authorization'] ?? $headers['authorization'] ?? '';

        if (empty($authHeader)) {
            return null;
        }

        // Extract token
        if (preg_match('/Bearer\s+(.*)$/i', $authHeader, $matches)) {
            $token = $matches[1];

            // Try API token first
            $user = $this->verifyApiToken($token);
            if ($user) {
                return $user;
            }

            // Try JWT token
            $user = $this->verifyJWT($token);
            if ($user) {
                return $user;
            }
        }

        return null;
    }

    /**
     * Require authenticated user
     */
    public function requireAuth(): array
    {
        $user = $this->getCurrentUser();

        if (!$user) {
            http_response_code(401);
            echo json_encode([
                'success' => false,
                'error' => 'Unauthorized',
                'message' => 'Valid authentication token required'
            ]);
            exit;
        }

        return $user;
    }
}
