<?php

declare(strict_types=1);

namespace App\Core\Session;

final class Session
{
    private const FLASH_KEY = '_flash';

    private const PREVIOUS_URL_KEY = '_previous_url';

    private array $data = [];

    private bool $started = false;

    public function __construct(private readonly SessionStore $store)
    {
    }

    public function start(): void
    {
        if ($this->started) {
            return;
        }

        $this->data = $this->store->start();
        $this->started = true;
        $this->ageFlashData();
    }

    public function save(): void
    {
        if (!$this->started) {
            return;
        }

        $this->store->save($this->data);
        $this->started = false;
    }

    public function isStarted(): bool
    {
        return $this->started;
    }

    public function id(): string
    {
        return $this->store->id();
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->data[$key] ?? $default;
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->data);
    }

    public function put(string $key, mixed $value): void
    {
        $this->data[$key] = $value;
    }

    public function forget(string $key): void
    {
        unset($this->data[$key]);
    }

    public function pull(string $key, mixed $default = null): mixed
    {
        $value = $this->get($key, $default);
        $this->forget($key);

        return $value;
    }

    public function all(): array
    {
        return $this->data;
    }

    public function flash(string $key, mixed $value): void
    {
        $this->data[self::FLASH_KEY]['next'][$key] = $value;
    }

    public function flashNow(string $key, mixed $value): void
    {
        $this->data[self::FLASH_KEY]['current'][$key] = $value;
    }

    public function getFlash(string $key, mixed $default = null): mixed
    {
        return $this->data[self::FLASH_KEY]['current'][$key] ?? $default;
    }

    public function previousUrl(): ?string
    {
        $url = $this->get(self::PREVIOUS_URL_KEY);

        return is_string($url) ? $url : null;
    }

    public function setPreviousUrl(string $url): void
    {
        $this->put(self::PREVIOUS_URL_KEY, $url);
    }

    public function regenerate(): void
    {
        $this->store->regenerate();
    }

    public function invalidate(): void
    {
        $this->data = [];
        $this->store->regenerate();
    }

    private function ageFlashData(): void
    {
        $next = $this->data[self::FLASH_KEY]['next'] ?? [];
        $this->data[self::FLASH_KEY] = ['current' => is_array($next) ? $next : [], 'next' => []];
    }
}
