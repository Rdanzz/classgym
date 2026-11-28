<?php

declare(strict_types=1);

namespace App\Core\Security;

final class ContentSecurityPolicy
{
    private ?string $nonce = null;

    public function __construct(private readonly array $frameSources = [])
    {
    }

    public function nonce(): string
    {
        return $this->nonce ??= base64_encode(random_bytes(16));
    }

    public function header(): string
    {
        $frameSources = array_merge(["'self'"], $this->frameSources);

        $directives = [
            "default-src 'self'",
            "script-src 'self' 'nonce-" . $this->nonce() . "'",
            "style-src 'self'",
            "img-src 'self' data:",
            "font-src 'self'",
            'frame-src ' . implode(' ', $frameSources),
            "connect-src 'self'",
            "form-action 'self'",
            "frame-ancestors 'none'",
            "base-uri 'self'",
            "object-src 'none'",
        ];

        return implode('; ', $directives);
    }
}
