<?php

declare(strict_types=1);

namespace App\Console;

final class Input
{
    private array $arguments = [];

    private array $options = [];

    public function __construct(array $tokens)
    {
        foreach ($tokens as $token) {
            if (!str_starts_with($token, '--')) {
                $this->arguments[] = $token;
                continue;
            }

            [$name, $value] = array_pad(explode('=', substr($token, 2), 2), 2, true);
            $this->options[$name] = $value;
        }
    }

    public function argument(int $position, ?string $default = null): ?string
    {
        return $this->arguments[$position] ?? $default;
    }

    public function hasOption(string $name): bool
    {
        return array_key_exists($name, $this->options);
    }

    public function option(string $name, mixed $default = null): mixed
    {
        return $this->options[$name] ?? $default;
    }
}
