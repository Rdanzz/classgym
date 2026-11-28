<?php

declare(strict_types=1);

namespace App\Core\Session;

interface SessionStore
{
    public function start(): array;

    public function save(array $data): void;

    public function regenerate(): void;

    public function id(): string;
}
