<?php

declare(strict_types=1);

namespace App\Core\Session;

use RuntimeException;

final class NativeSessionStore implements SessionStore
{
    private const GC_MAX_LIFETIME_SECONDS = 43200;

    public function __construct(
        private readonly string $savePath,
        private readonly string $cookieName,
        private readonly string $cookiePath,
        private readonly bool $secure,
        private readonly string $sameSite,
    ) {
    }

    public function start(): array
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return $_SESSION;
        }

        if (headers_sent()) {
            throw new RuntimeException('Unable to start the session because headers have already been sent.');
        }

        if (!is_dir($this->savePath)) {
            mkdir($this->savePath, 0770, true);
        }

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.use_trans_sid', '0');
        ini_set('session.cookie_httponly', '1');
        ini_set('session.gc_maxlifetime', (string) self::GC_MAX_LIFETIME_SECONDS);

        if (PHP_VERSION_ID < 80400) {
            ini_set('session.sid_length', '48');
            ini_set('session.sid_bits_per_character', '6');
        }

        session_save_path($this->savePath);
        session_name($this->cookieName);
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => $this->cookiePath,
            'secure' => $this->secure,
            'httponly' => true,
            'samesite' => $this->sameSite,
        ]);

        session_start();

        return $_SESSION;
    }

    public function save(array $data): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return;
        }

        $_SESSION = $data;
        session_write_close();
    }

    public function regenerate(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }

    public function id(): string
    {
        return (string) session_id();
    }
}
