<?php

declare(strict_types=1);

namespace App\Services\Storage;

final class StoredFile
{
    public function __construct(
        public readonly string $visibility,
        public readonly string $path,
        public readonly string $mimeType,
        public readonly int $size,
    ) {
    }
}
