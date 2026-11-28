<?php

declare(strict_types=1);

namespace App\Core\Support;

final class Translator
{
    private array $loaded = [];

    public function __construct(
        private readonly string $directory,
        private readonly string $locale,
    ) {
    }

    public function get(string $key, array $replace = []): string
    {
        $line = $this->find($key);

        if (!is_string($line)) {
            return $key;
        }

        return $this->replacePlaceholders($line, $replace);
    }

    public function has(string $key): bool
    {
        return is_string($this->find($key));
    }

    public function locale(): string
    {
        return $this->locale;
    }

    private function find(string $key): mixed
    {
        $segments = explode('.', $key);
        $group = array_shift($segments);

        if ($segments === [] || preg_match('/^[a-z0-9_-]+$/', $group) !== 1) {
            return null;
        }

        $value = $this->load($group);

        foreach ($segments as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return null;
            }

            $value = $value[$segment];
        }

        return $value;
    }

    private function load(string $group): array
    {
        if (!array_key_exists($group, $this->loaded)) {
            $file = $this->directory . DIRECTORY_SEPARATOR . $this->locale . DIRECTORY_SEPARATOR . $group . '.php';
            $this->loaded[$group] = is_file($file) ? (array) require $file : [];
        }

        return $this->loaded[$group];
    }

    private function replacePlaceholders(string $line, array $replace): string
    {
        uksort($replace, static fn (int|string $a, int|string $b): int => strlen((string) $b) <=> strlen((string) $a));

        foreach ($replace as $name => $value) {
            $line = str_replace(':' . $name, (string) $value, $line);
        }

        return $line;
    }
}
