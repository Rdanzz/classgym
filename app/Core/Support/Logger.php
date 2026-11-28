<?php

declare(strict_types=1);

namespace App\Core\Support;

use Throwable;

final class Logger
{
    private const SENSITIVE_KEYS = [
        'password',
        'password_confirmation',
        'current_password',
        'new_password',
        'token',
        '_token',
        'secret',
        'health_notes',
        'authorization',
        'cookie',
    ];

    private const MAX_TRACE_LENGTH = 8000;

    private string $requestId = '';

    private ?string $method = null;

    private ?string $path = null;

    private ?int $userId = null;

    public function __construct(
        private readonly string $directory,
        private readonly Clock $clock,
    ) {
    }

    public function setRequestContext(string $requestId, ?string $method, ?string $path): void
    {
        $this->requestId = $requestId;
        $this->method = $method;
        $this->path = $path;
    }

    public function setUserId(?int $userId): void
    {
        $this->userId = $userId;
    }

    public function requestId(): string
    {
        return $this->requestId;
    }

    public function debug(string $message, array $context = []): void
    {
        $this->log('debug', $message, $context);
    }

    public function info(string $message, array $context = []): void
    {
        $this->log('info', $message, $context);
    }

    public function warning(string $message, array $context = []): void
    {
        $this->log('warning', $message, $context);
    }

    public function error(string $message, array $context = []): void
    {
        $this->log('error', $message, $context);
    }

    public function critical(string $message, array $context = []): void
    {
        $this->log('critical', $message, $context);
    }

    public function log(string $level, string $message, array $context = []): void
    {
        $now = $this->clock->now();

        $entry = [
            'time' => $now->format('Y-m-d\TH:i:sP'),
            'level' => $level,
            'request_id' => $this->requestId !== '' ? $this->requestId : null,
            'user_id' => $this->userId,
            'method' => $this->method,
            'path' => $this->path,
            'message' => $message,
            'context' => $this->sanitize($context),
        ];

        $line = json_encode(
            $entry,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE | JSON_PARTIAL_OUTPUT_ON_ERROR,
        );

        if (!is_dir($this->directory)) {
            mkdir($this->directory, 0775, true);
        }

        file_put_contents(
            $this->directory . DIRECTORY_SEPARATOR . 'app-' . $now->format('Y-m-d') . '.log',
            $line . PHP_EOL,
            FILE_APPEND | LOCK_EX,
        );
    }

    private function sanitize(array $context): array
    {
        $sanitized = [];

        foreach ($context as $key => $value) {
            if (is_string($key) && in_array(strtolower($key), self::SENSITIVE_KEYS, true)) {
                $sanitized[$key] = '[redacted]';
                continue;
            }

            $sanitized[$key] = match (true) {
                $value instanceof Throwable => $this->describeThrowable($value),
                is_array($value) => $this->sanitize($value),
                is_object($value) => $value::class,
                default => $value,
            };
        }

        return $sanitized;
    }

    private function describeThrowable(Throwable $throwable): array
    {
        return [
            'class' => $throwable::class,
            'message' => $throwable->getMessage(),
            'file' => $throwable->getFile(),
            'line' => $throwable->getLine(),
            'trace' => mb_substr($throwable->getTraceAsString(), 0, self::MAX_TRACE_LENGTH),
            'previous' => $throwable->getPrevious() !== null ? $this->describeThrowable($throwable->getPrevious()) : null,
        ];
    }
}
