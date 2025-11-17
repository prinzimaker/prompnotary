<?php
/**
 * Authentication API Endpoint
 *
 * Handles user registration, login, and token management
 */

$init = require __DIR__ . '/../bootstrap.php';
['auth' => $auth, 'logger' => $logger] = $init;

use Prompnotary\Api\Response;

$method = Response::getMethod();
$path = $_GET['action'] ?? 'login';

// Log request
$logger->logApiRequest("/api/v1/auth/{$path}", $method);

try {
    switch ($path) {
        case 'register':
            if ($method !== 'POST') {
                Response::error('Method not allowed', 405);
            }

            $data = Response::getJsonBody();

            // Validate required fields
            $errors = Response::validateRequired($data, ['email', 'password']);
            if (!empty($errors)) {
                Response::validationError($errors);
            }

            // Register user
            $result = $auth->register(
                $data['email'],
                $data['password'],
                $data['full_name'] ?? ''
            );

            Response::success($result, 'User registered successfully', 201);
            break;

        case 'login':
            if ($method !== 'POST') {
                Response::error('Method not allowed', 405);
            }

            $data = Response::getJsonBody();

            // Validate required fields
            $errors = Response::validateRequired($data, ['email', 'password']);
            if (!empty($errors)) {
                Response::validationError($errors);
            }

            // Login user
            $result = $auth->login($data['email'], $data['password']);

            Response::success($result, 'Login successful');
            break;

        case 'token':
            if ($method !== 'POST') {
                Response::error('Method not allowed', 405);
            }

            // Require authentication
            $user = $auth->requireAuth();

            // Generate new API token
            $newToken = $auth->regenerateApiToken($user['id']);

            Response::success([
                'api_token' => $newToken,
                'user_id' => $user['id']
            ], 'API token regenerated successfully');
            break;

        case 'verify':
            if ($method !== 'GET') {
                Response::error('Method not allowed', 405);
            }

            // Verify current token
            $user = $auth->getCurrentUser();

            if (!$user) {
                Response::unauthorized('Invalid or expired token');
            }

            Response::success([
                'valid' => true,
                'user' => [
                    'id' => $user['id'],
                    'email' => $user['email'],
                    'full_name' => $user['full_name']
                ]
            ], 'Token is valid');
            break;

        default:
            Response::notFound('Endpoint not found');
    }
} catch (\Exception $e) {
    $logger->error('Auth API error: ' . $e->getMessage());
    Response::error($e->getMessage());
}
