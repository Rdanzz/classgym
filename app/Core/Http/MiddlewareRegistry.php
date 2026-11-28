<?php

declare(strict_types=1);

namespace App\Core\Http;

use InvalidArgumentException;

final class MiddlewareRegistry
{
    public function __construct(
        private readonly array $global,
        private readonly array $aliases,
    ) {
    }

    public function global(): array
    {
        return $this->resolveMany($this->global);
    }

    public function resolveMany(array $definitions): array
    {
        return array_map(fn (string $definition): array => $this->resolve($definition), $definitions);
    }

    public function resolve(string $definition): array
    {
        [$name, $parameterList] = array_pad(explode(':', $definition, 2), 2, null);
        $parameters = $parameterList === null || $parameterList === '' ? [] : explode(',', $parameterList);
        $class = $this->aliases[$name] ?? $name;

        if (!class_exists($class) || !is_subclass_of($class, Middleware::class)) {
            throw new InvalidArgumentException("Middleware [{$definition}] is not registered.");
        }

        return [$class, $parameters];
    }
}
