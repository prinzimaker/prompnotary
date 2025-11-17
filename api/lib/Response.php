<?php

namespace Prompnotary\Api;

/**
 * API Response Formatter
 *
 * Handles formatting and sending API responses
 */
class Response
{
    /**
     * Send JSON response
     */
    public static function json(array $data, int $statusCode = 200): void
    {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        exit;
    }

    /**
     * Send success response
     */
    public static function success(array $data = [], string $message = '', int $statusCode = 200): void
    {
        $response = [
            'success' => true,
            'data' => $data
        ];

        if (!empty($message)) {
            $response['message'] = $message;
        }

        $response['timestamp'] = time();

        self::json($response, $statusCode);
    }

    /**
     * Send error response
     */
    public static function error(string $message, int $statusCode = 400, array $details = []): void
    {
        $response = [
            'success' => false,
            'error' => [
                'message' => $message,
                'code' => $statusCode
            ]
        ];

        if (!empty($details)) {
            $response['error']['details'] = $details;
        }

        $response['timestamp'] = time();

        self::json($response, $statusCode);
    }

    /**
     * Send validation error response
     */
    public static function validationError(array $errors): void
    {
        self::error('Validation failed', 422, ['validation_errors' => $errors]);
    }

    /**
     * Send not found response
     */
    public static function notFound(string $message = 'Resource not found'): void
    {
        self::error($message, 404);
    }

    /**
     * Send unauthorized response
     */
    public static function unauthorized(string $message = 'Unauthorized'): void
    {
        self::error($message, 401);
    }

    /**
     * Send forbidden response
     */
    public static function forbidden(string $message = 'Forbidden'): void
    {
        self::error($message, 403);
    }

    /**
     * Send rate limit exceeded response
     */
    public static function rateLimitExceeded(string $message = 'Rate limit exceeded'): void
    {
        self::error($message, 429);
    }

    /**
     * Send internal server error response
     */
    public static function serverError(string $message = 'Internal server error'): void
    {
        self::error($message, 500);
    }

    /**
     * Handle CORS
     */
    public static function handleCors(array $config = []): void
    {
        $allowedOrigins = $config['allowed_origins'] ?? ['*'];
        $allowedMethods = $config['allowed_methods'] ?? ['GET', 'POST', 'PUT', 'DELETE', 'OPTIONS'];
        $allowedHeaders = $config['allowed_headers'] ?? ['Content-Type', 'Authorization'];

        $origin = $_SERVER['HTTP_ORIGIN'] ?? '*';

        if (in_array('*', $allowedOrigins) || in_array($origin, $allowedOrigins)) {
            header('Access-Control-Allow-Origin: ' . $origin);
        }

        header('Access-Control-Allow-Methods: ' . implode(', ', $allowedMethods));
        header('Access-Control-Allow-Headers: ' . implode(', ', $allowedHeaders));
        header('Access-Control-Max-Age: 3600');

        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(200);
            exit;
        }
    }

    /**
     * Get request method
     */
    public static function getMethod(): string
    {
        return $_SERVER['REQUEST_METHOD'] ?? 'GET';
    }

    /**
     * Get request body as JSON
     */
    public static function getJsonBody(): ?array
    {
        $input = file_get_contents('php://input');
        if (empty($input)) {
            return null;
        }

        $data = json_decode($input, true);
        return is_array($data) ? $data : null;
    }

    /**
     * Get query parameter
     */
    public static function getQuery(string $key, $default = null)
    {
        return $_GET[$key] ?? $default;
    }

    /**
     * Get POST parameter
     */
    public static function getPost(string $key, $default = null)
    {
        return $_POST[$key] ?? $default;
    }

    /**
     * Get uploaded file
     */
    public static function getFile(string $key): ?array
    {
        return $_FILES[$key] ?? null;
    }

    /**
     * Validate required fields
     */
    public static function validateRequired(array $data, array $required): array
    {
        $errors = [];

        foreach ($required as $field) {
            if (!isset($data[$field]) || empty($data[$field])) {
                $errors[$field] = "The $field field is required";
            }
        }

        return $errors;
    }
}
