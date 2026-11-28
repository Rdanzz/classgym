<?php

declare(strict_types=1);

namespace App\Core\Security;

use App\Core\Session\Session;

final class CsrfTokenManager
{
    private const SESSION_KEY = '_csrf_token';

    private const TOKEN_BYTES = 32;

    public function __construct(private readonly Session $session)
    {
    }

    public function token(): string
    {
        $token = $this->session->get(self::SESSION_KEY);

        if (!is_string($token) || strlen($token) !== self::TOKEN_BYTES * 2) {
            $token = $this->regenerate();
        }

        return $token;
    }

    public function regenerate(): string
    {
        $token = bin2hex(random_bytes(self::TOKEN_BYTES));
        $this->session->put(self::SESSION_KEY, $token);

        return $token;
    }

    public function isValid(mixed $candidate): bool
    {
        $token = $this->session->get(self::SESSION_KEY);

        return is_string($token)
            && is_string($candidate)
            && $candidate !== ''
            && hash_equals($token, $candidate);
    }
}
