<?php

declare(strict_types=1);

namespace App\Core\Session;

final class ArraySessionStore implements SessionStore
{
    private array $data = [];

    private string $id;

    public function __construct()
    {
        $this->id = bin2hex(random_bytes(20));
    }

    public function start(): array
    {
        return $this->data;
    }

    public function save(array $data): void
    {
        $this->data = $data;
    }

    public function regenerate(): void
    {
        $this->id = bin2hex(random_bytes(20));
    }

    public function id(): string
    {
        return $this->id;
    }
}
