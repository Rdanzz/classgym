<?php

declare(strict_types=1);

namespace App\Core\Routing;

use Closure;
use InvalidArgumentException;
use LogicException;

final class Route
{
    private const DEFAULT_PARAMETER_PATTERN = '[^/]+';

    private ?string $name = null;

    private ?array $segments = null;

    private ?string $regex = null;

    public function __construct(
        private readonly string $method,
        private readonly string $path,
        private readonly array|Closure $action,
        private array $middleware,
        private readonly Router $router,
    ) {
    }

    public function name(string $name): self
    {
        $this->name = $name;
        $this->router->registerName($name, $this);

        return $this;
    }

    public function middleware(array|string $middleware): self
    {
        $this->middleware = array_merge($this->middleware, (array) $middleware);

        return $this;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function getMethod(): string
    {
        return $this->method;
    }

    public function getPath(): string
    {
        return $this->path;
    }

    public function getAction(): array|Closure
    {
        return $this->action;
    }

    public function getMiddleware(): array
    {
        return $this->middleware;
    }

    public function allowsMethod(string $method): bool
    {
        return $this->method === $method || ($method === 'HEAD' && $this->method === 'GET');
    }

    public function match(string $path): ?array
    {
        if (preg_match($this->regex(), $path, $matches) !== 1) {
            return null;
        }

        $parameters = [];

        foreach ($this->segments() as $segment) {
            if ($segment['type'] === 'parameter') {
                $parameters[$segment['name']] = $matches[$segment['name']];
            }
        }

        return $parameters;
    }

    public function generate(array $parameters): array
    {
        $path = '';

        foreach ($this->segments() as $segment) {
            if ($segment['type'] === 'literal') {
                $path .= $segment['value'];
                continue;
            }

            $name = $segment['name'];

            if (!array_key_exists($name, $parameters)) {
                throw new InvalidArgumentException("Missing parameter [{$name}] for route [{$this->name}].");
            }

            $value = (string) $parameters[$name];

            if (preg_match('#^(?:' . $segment['pattern'] . ')$#u', $value) !== 1) {
                throw new InvalidArgumentException("Parameter [{$name}] does not match the route pattern.");
            }

            $path .= implode('/', array_map('rawurlencode', explode('/', $value)));
            unset($parameters[$name]);
        }

        return [$path, $parameters];
    }

    private function regex(): string
    {
        if ($this->regex !== null) {
            return $this->regex;
        }

        $pattern = '';

        foreach ($this->segments() as $segment) {
            $pattern .= $segment['type'] === 'literal'
                ? preg_quote($segment['value'], '#')
                : '(?P<' . $segment['name'] . '>' . $segment['pattern'] . ')';
        }

        return $this->regex = '#^' . $pattern . '$#u';
    }

    private function segments(): array
    {
        if ($this->segments !== null) {
            return $this->segments;
        }

        $segments = [];
        $literal = '';
        $length = strlen($this->path);
        $position = 0;

        while ($position < $length) {
            $character = $this->path[$position];

            if ($character !== '{') {
                $literal .= $character;
                $position++;
                continue;
            }

            if ($literal !== '') {
                $segments[] = ['type' => 'literal', 'value' => $literal];
                $literal = '';
            }

            [$definition, $position] = $this->readPlaceholder($position);
            $segments[] = $this->parsePlaceholder($definition);
        }

        if ($literal !== '') {
            $segments[] = ['type' => 'literal', 'value' => $literal];
        }

        return $this->segments = $segments;
    }

    private function readPlaceholder(int $start): array
    {
        $depth = 0;
        $length = strlen($this->path);

        for ($position = $start; $position < $length; $position++) {
            $character = $this->path[$position];

            if ($character === '{') {
                $depth++;
            } elseif ($character === '}') {
                $depth--;

                if ($depth === 0) {
                    return [substr($this->path, $start + 1, $position - $start - 1), $position + 1];
                }
            }
        }

        throw new LogicException("Unbalanced braces in route path [{$this->path}].");
    }

    private function parsePlaceholder(string $definition): array
    {
        $separator = strpos($definition, ':');
        $name = $separator === false ? $definition : substr($definition, 0, $separator);
        $pattern = $separator === false ? self::DEFAULT_PARAMETER_PATTERN : substr($definition, $separator + 1);

        if (preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $name) !== 1 || $pattern === '') {
            throw new LogicException("Invalid route parameter definition [{$definition}].");
        }

        return ['type' => 'parameter', 'name' => $name, 'pattern' => $pattern];
    }
}
