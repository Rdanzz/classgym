<?php

declare(strict_types=1);

namespace App\Services\Auth;

final class TokenGenerator
{
    public const TOKEN_PATTERN = '[A-Za-z0-9_-]{43}';

    private const TOKEN_BYTES = 32;

    public function generate(): string
    {
        return rtrim(strtr(base64_encode(random_bytes(self::TOKEN_BYTES)), '+/', '-_'), '=');
    }

    public function hash(string $token): string
    {
        return hash('sha256', $token);
    }
}
