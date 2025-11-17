<?php

namespace Prompnotary\Api;

/**
 * Simple Logger
 *
 * Handles application logging
 */
class Logger
{
    private string $logPath;
    private string $level;
    private bool $enabled;

    private const LEVELS = [
        'debug' => 0,
        'info' => 1,
        'warning' => 2,
        'error' => 3
    ];

    public function __construct(array $config)
    {
        $this->logPath = $config['path'] ?? __DIR__ . '/../../logs/app.log';
        $this->level = $config['level'] ?? 'info';
        $this->enabled = $config['enabled'] ?? true;

        // Ensure log directory exists
        $logDir = dirname($this->logPath);
        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }
    }

    /**
     * Log debug message
     */
    public function debug(string $message, array $context = []): void
    {
        $this->log('debug', $message, $context);
    }

    /**
     * Log info message
     */
    public function info(string $message, array $context = []): void
    {
        $this->log('info', $message, $context);
    }

    /**
     * Log warning message
     */
    public function warning(string $message, array $context = []): void
    {
        $this->log('warning', $message, $context);
    }

    /**
     * Log error message
     */
    public function error(string $message, array $context = []): void
    {
        $this->log('error', $message, $context);
    }

    /**
     * Log message
     */
    private function log(string $level, string $message, array $context = []): void
    {
        if (!$this->enabled) {
            return;
        }

        if (self::LEVELS[$level] < self::LEVELS[$this->level]) {
            return;
        }

        $timestamp = date('Y-m-d H:i:s');
        $levelUpper = strtoupper($level);
        $contextStr = !empty($context) ? ' ' . json_encode($context) : '';

        $logLine = "[{$timestamp}] {$levelUpper}: {$message}{$contextStr}\n";

        file_put_contents($this->logPath, $logLine, FILE_APPEND);
    }

    /**
     * Log API request
     */
    public function logApiRequest(string $endpoint, string $method, ?array $user = null): void
    {
        $context = [
            'endpoint' => $endpoint,
            'method' => $method,
            'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            'user_id' => $user['id'] ?? null,
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown'
        ];

        $this->info("API Request: {$method} {$endpoint}", $context);
    }
}
