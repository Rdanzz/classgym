<?php

declare(strict_types=1);

namespace App\Core\View;

use App\Core\Exceptions\ViewNotFoundException;

final class ViewRenderer
{
    private array $shared = [];

    public function __construct(private readonly string $viewsPath)
    {
    }

    public function share(string $key, mixed $value): void
    {
        $this->shared[$key] = $value;
    }

    public function shared(): array
    {
        return $this->shared;
    }

    public function exists(string $view): bool
    {
        return $this->isValidName($view) && is_file($this->pathFor($view));
    }

    public function render(string $view, array $data = []): string
    {
        return (new Template($this))->render($view, array_merge($this->shared, $data));
    }

    public function resolvePath(string $view): string
    {
        if (!$this->isValidName($view)) {
            throw new ViewNotFoundException("Invalid view name [{$view}].");
        }

        $path = $this->pathFor($view);

        if (!is_file($path)) {
            throw new ViewNotFoundException("View [{$view}] was not found.");
        }

        return $path;
    }

    private function pathFor(string $view): string
    {
        return $this->viewsPath . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $view) . '.php';
    }

    private function isValidName(string $view): bool
    {
        return preg_match('#^[a-z0-9_-]+(/[a-z0-9_-]+)*$#', $view) === 1;
    }
}
