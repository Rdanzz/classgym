<?php

declare(strict_types=1);

namespace App\Services\System;

use App\Core\Database\Connection;
use App\Core\Support\Clock;
use App\Models\RateLimitModel;
use DateTimeImmutable;

final class RateLimiter
{
    public function __construct(
        private readonly RateLimitModel $limits,
        private readonly Connection $db,
        private readonly Clock $clock,
    ) {
    }

    public function attempt(string $key, int $maxAttempts, int $windowSeconds): int
    {
        $limiterKey = $this->hashKey($key);

        return $this->db->transaction(function () use ($limiterKey, $maxAttempts, $windowSeconds): int {
            $now = $this->clock->now();
            $row = $this->lockOrCreate($limiterKey, $now);

            $blockedFor = $this->secondsUntil($row['blocked_until'], $now);

            if ($blockedFor > 0) {
                return $blockedFor;
            }

            $windowStart = $this->toDateTime((string) $row['window_started_at'], $now);
            $hits = (int) $row['hits'];

            if ($windowStart->getTimestamp() + $windowSeconds <= $now->getTimestamp()) {
                $windowStart = $now;
                $hits = 0;
            }

            $hits++;
            $blockedUntil = $hits > $maxAttempts ? $windowStart->modify('+' . $windowSeconds . ' seconds') : null;

            $this->limits->updateByKey($limiterKey, [
                'hits' => $hits,
                'window_started_at' => $windowStart,
                'blocked_until' => $blockedUntil,
            ]);

            return $blockedUntil !== null ? max(1, $blockedUntil->getTimestamp() - $now->getTimestamp()) : 0;
        });
    }

    public function clear(string $key): void
    {
        $this->limits->deleteByKey($this->hashKey($key));
    }

    private function lockOrCreate(string $limiterKey, DateTimeImmutable $now): array
    {
        $this->db->execute(
            'INSERT IGNORE INTO `rate_limits` (`limiter_key`, `hits`, `window_started_at`) VALUES (?, 0, ?)',
            [$limiterKey, $now],
        );

        return (array) $this->limits->lockByKey($limiterKey);
    }

    private function secondsUntil(mixed $moment, DateTimeImmutable $now): int
    {
        if ($moment === null) {
            return 0;
        }

        return max(0, $this->toDateTime((string) $moment, $now)->getTimestamp() - $now->getTimestamp());
    }

    private function toDateTime(string $value, DateTimeImmutable $now): DateTimeImmutable
    {
        return new DateTimeImmutable($value, $now->getTimezone());
    }

    private function hashKey(string $key): string
    {
        return hash('sha256', $key);
    }
}
