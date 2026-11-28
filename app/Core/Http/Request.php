<?php

declare(strict_types=1);

namespace App\Core\Http;

final class Request
{
    private const STATE_CHANGING_METHODS = ['POST', 'PUT', 'PATCH', 'DELETE'];

    private array $attributes = [];

    public function __construct(
        private readonly string $method,
        private readonly string $path,
        private readonly array $query = [],
        private readonly array $input = [],
        private readonly array $files = [],
        private readonly array $server = [],
        private readonly array $cookies = [],
        private readonly array $headers = [],
        private readonly string $basePath = '',
        private readonly array $trustedProxies = [],
    ) {
    }

    public static function fromGlobals(string $basePath = '', array $trustedProxies = []): self
    {
        $uri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
        $rawPath = parse_url($uri, PHP_URL_PATH);

        return new self(
            strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')),
            self::normalizePath(self::stripBasePath(is_string($rawPath) ? $rawPath : '/', $basePath)),
            $_GET,
            $_POST,
            UploadedFile::normalize($_FILES),
            $_SERVER,
            $_COOKIE,
            self::extractHeaders($_SERVER),
            $basePath,
            $trustedProxies,
        );
    }

    public static function create(
        string $method,
        string $uri,
        array $parameters = [],
        array $headers = [],
        array $files = [],
        array $server = [],
        array $cookies = [],
        array $trustedProxies = [],
    ): self {
        $method = strtoupper($method);
        $rawPath = parse_url($uri, PHP_URL_PATH);
        $queryString = parse_url($uri, PHP_URL_QUERY);
        $query = [];

        if (is_string($queryString)) {
            parse_str($queryString, $query);
        }

        if ($method === 'GET' || $method === 'HEAD') {
            $query = array_merge($query, $parameters);
            $parameters = [];
        }

        $normalizedHeaders = [];

        foreach ($headers as $name => $value) {
            $normalizedHeaders[strtolower((string) $name)] = (string) $value;
        }

        $server = array_merge([
            'REQUEST_METHOD' => $method,
            'REQUEST_URI' => $uri,
            'REMOTE_ADDR' => '127.0.0.1',
            'HTTP_USER_AGENT' => 'HihuGymTest',
        ], $server);

        if (!isset($normalizedHeaders['user-agent'])) {
            $normalizedHeaders['user-agent'] = (string) $server['HTTP_USER_AGENT'];
        }

        return new self(
            $method,
            self::normalizePath(is_string($rawPath) ? $rawPath : '/'),
            $query,
            $parameters,
            $files,
            $server,
            $cookies,
            $normalizedHeaders,
            '',
            $trustedProxies,
        );
    }

    public function method(): string
    {
        return $this->method;
    }

    public function isMethod(string $method): bool
    {
        return $this->method === strtoupper($method);
    }

    public function isStateChanging(): bool
    {
        return in_array($this->method, self::STATE_CHANGING_METHODS, true);
    }

    public function path(): string
    {
        return $this->path;
    }

    public function basePath(): string
    {
        return $this->basePath;
    }

    public function uri(): string
    {
        $queryString = http_build_query($this->query, '', '&', PHP_QUERY_RFC3986);

        return $this->basePath . $this->path . ($queryString !== '' ? '?' . $queryString : '');
    }

    public function input(string $key, mixed $default = null): mixed
    {
        return $this->input[$key] ?? $this->query[$key] ?? $default;
    }

    public function post(string $key, mixed $default = null): mixed
    {
        return $this->input[$key] ?? $default;
    }

    public function query(string $key, mixed $default = null): mixed
    {
        return $this->query[$key] ?? $default;
    }

    public function all(): array
    {
        return array_merge($this->query, $this->input);
    }

    public function postData(): array
    {
        return $this->input;
    }

    public function queryData(): array
    {
        return $this->query;
    }

    public function only(array $keys): array
    {
        return array_intersect_key($this->all(), array_flip($keys));
    }

    public function file(string $key): ?UploadedFile
    {
        $file = $this->files[$key] ?? null;

        return $file instanceof UploadedFile ? $file : null;
    }

    public function files(): array
    {
        return $this->files;
    }

    public function header(string $name, ?string $default = null): ?string
    {
        return $this->headers[strtolower($name)] ?? $default;
    }

    public function server(string $key, mixed $default = null): mixed
    {
        return $this->server[$key] ?? $default;
    }

    public function cookie(string $key, ?string $default = null): ?string
    {
        $value = $this->cookies[$key] ?? null;

        return is_string($value) ? $value : $default;
    }

    public function userAgent(): string
    {
        return mb_substr((string) $this->header('user-agent', ''), 0, 255);
    }

    public function ip(): string
    {
        $remoteAddress = (string) ($this->server['REMOTE_ADDR'] ?? '0.0.0.0');

        if (!$this->isFromTrustedProxy()) {
            return $remoteAddress;
        }

        $forwardedFor = $this->header('x-forwarded-for');

        if ($forwardedFor === null) {
            return $remoteAddress;
        }

        $chain = array_reverse(array_map('trim', explode(',', $forwardedFor)));

        foreach ($chain as $candidate) {
            if (filter_var($candidate, FILTER_VALIDATE_IP) === false) {
                break;
            }

            if (!in_array($candidate, $this->trustedProxies, true)) {
                return $candidate;
            }
        }

        return $remoteAddress;
    }

    public function isSecure(): bool
    {
        $https = strtolower((string) ($this->server['HTTPS'] ?? ''));

        if ($https !== '' && $https !== 'off') {
            return true;
        }

        return $this->isFromTrustedProxy() && strtolower((string) $this->header('x-forwarded-proto', '')) === 'https';
    }

    public function expectsJson(): bool
    {
        if (strcasecmp((string) $this->header('x-requested-with', ''), 'XMLHttpRequest') === 0) {
            return true;
        }

        return str_contains(strtolower((string) $this->header('accept', '')), 'application/json');
    }

    public function attribute(string $key, mixed $default = null): mixed
    {
        return $this->attributes[$key] ?? $default;
    }

    public function withAttribute(string $key, mixed $value): self
    {
        $clone = clone $this;
        $clone->attributes[$key] = $value;

        return $clone;
    }

    public function routeParameter(string $name, ?string $default = null): ?string
    {
        $parameters = $this->attributes['route_parameters'] ?? [];

        return $parameters[$name] ?? $default;
    }

    private function isFromTrustedProxy(): bool
    {
        return $this->trustedProxies !== []
            && in_array((string) ($this->server['REMOTE_ADDR'] ?? ''), $this->trustedProxies, true);
    }

    private static function stripBasePath(string $path, string $basePath): string
    {
        if ($basePath !== '' && ($path === $basePath || str_starts_with($path, $basePath . '/'))) {
            return substr($path, strlen($basePath));
        }

        return $path;
    }

    private static function normalizePath(string $path): string
    {
        $decoded = rawurldecode($path);

        return '/' . ltrim($decoded, '/');
    }

    private static function extractHeaders(array $server): array
    {
        $headers = [];

        foreach ($server as $key => $value) {
            if (!is_string($key) || !is_string($value)) {
                continue;
            }

            if (str_starts_with($key, 'HTTP_')) {
                $headers[strtolower(str_replace('_', '-', substr($key, 5)))] = $value;
            } elseif ($key === 'CONTENT_TYPE' || $key === 'CONTENT_LENGTH') {
                $headers[strtolower(str_replace('_', '-', $key))] = $value;
            }
        }

        return $headers;
    }
}
