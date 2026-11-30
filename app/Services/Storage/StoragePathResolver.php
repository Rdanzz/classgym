<?php

declare(strict_types=1);

namespace App\Services\Storage;

use InvalidArgumentException;

final class StoragePathResolver
{
    public const VISIBILITY_PRIVATE = 'private';

    public const VISIBILITY_PUBLIC = 'public';

    private const RELATIVE_PATH_PATTERN = '#^[a-z0-9_-]+(?:/[a-z0-9_-]+)*\.[a-z0-9]{2,5}$#';

    public function __construct(
        private readonly string $privateRoot,
        private readonly string $publicRoot,
    ) {
    }

    public function absolute(string $visibility, string $relativePath): string
    {
        if (preg_match(self::RELATIVE_PATH_PATTERN, $relativePath) !== 1) {
            throw new InvalidArgumentException('Invalid storage path.');
        }

        return $this->root($visibility) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativePath);
    }

    public function exists(string $visibility, string $relativePath): bool
    {
        return preg_match(self::RELATIVE_PATH_PATTERN, $relativePath) === 1
            && is_file($this->absolute($visibility, $relativePath));
    }

    public function root(string $visibility): string
    {
        return match ($visibility) {
            self::VISIBILITY_PRIVATE => $this->privateRoot,
            self::VISIBILITY_PUBLIC => $this->publicRoot,
            default => throw new InvalidArgumentException("Unknown storage visibility [{$visibility}]."),
        };
    }
}
