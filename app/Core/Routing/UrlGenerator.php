<?php

declare(strict_types=1);

namespace App\Core\Routing;

use InvalidArgumentException;

final class UrlGenerator
{
    private readonly string $basePath;

    private readonly string $origin;

    public function __construct(
        private readonly Router $router,
        string $appUrl,
        private readonly string $publicPath,
    ) {
        $path = parse_url($appUrl, PHP_URL_PATH);
        $this->basePath = is_string($path) ? rtrim($path, '/') : '';
        $this->origin = rtrim(substr($appUrl, 0, strlen($appUrl) - strlen($this->basePath)), '/');
    }

    public function route(string $name, array $parameters = [], bool $absolute = false): string
    {
        $route = $this->router->findByName($name)
            ?? throw new InvalidArgumentException("Route [{$name}] is not defined.");

        [$path, $remaining] = $route->generate($parameters);
        $queryString = http_build_query($remaining, '', '&', PHP_QUERY_RFC3986);

        return $this->to($path . ($queryString !== '' ? '?' . $queryString : ''), $absolute);
    }

    public function to(string $path, bool $absolute = false): string
    {
        $relative = $this->basePath . '/' . ltrim($path, '/');

        return $absolute ? $this->origin . $relative : $relative;
    }

    public function asset(string $path): string
    {
        $relativePath = 'assets/' . ltrim($path, '/');
        $file = $this->publicPath . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativePath);
        $version = is_file($file) ? '?v=' . filemtime($file) : '';

        return $this->to($relativePath) . $version;
    }

    public function basePath(): string
    {
        return $this->basePath;
    }
}
