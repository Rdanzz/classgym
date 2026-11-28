<?php

declare(strict_types=1);

namespace App\Core\Support;

use DateTimeImmutable;

final class FrozenClock implements Clock
{
    public function __construct(private DateTimeImmutable $now)
    {
    }

    public function now(): DateTimeImmutable
    {
        return $this->now;
    }

    public function today(): DateTimeImmutable
    {
        return $this->now->setTime(0, 0);
    }

    public function setTo(DateTimeImmutable $now): void
    {
        $this->now = $now;
    }

    public function advance(string $modifier): void
    {
        $this->now = $this->now->modify($modifier);
    }
}
