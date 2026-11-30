<?php

declare(strict_types=1);

namespace App\Services\Auth;

use App\Core\Database\Connection;
use App\Core\Support\Clock;
use App\Core\Support\Config;
use App\Models\LoginAttemptModel;
use App\Models\RateLimitModel;
use App\Models\UserModel;
use DateTimeImmutable;

final class LoginThrottleService
{
    private const UNKNOWN_ACCOUNT_KEY_PREFIX = 'login-account|';

    private const IP_KEY_PREFIX = 'login-ip|';

    public function __construct(
        private readonly UserModel $users,
        private readonly LoginAttemptModel $attempts,
        private readonly RateLimitModel $limits,
        private readonly Connection $db,
        private readonly Clock $clock,
        private readonly Config $config,
    ) {
    }

    public function secondsUntilIpUnblocked(string $ipAddress): int
    {
        $row = $this->limits->findByKey($this->key(self::IP_KEY_PREFIX . $ipAddress));

        return $this->secondsUntil($row['blocked_until'] ?? null);
    }

    public function secondsUntilAccountUnlocked(string $email, ?array $user): int
    {
        if ($user !== null) {
            return $this->secondsUntil($user['locked_until'] ?? null);
        }

        $row = $this->limits->findByKey($this->key(self::UNKNOWN_ACCOUNT_KEY_PREFIX . $email));

        return $this->secondsUntil($row['blocked_until'] ?? null);
    }

    public function recordFailure(string $email, ?array $user, string $ipAddress, string $userAgent): int
    {
        return $this->db->transaction(function () use ($email, $user, $ipAddress, $userAgent): int {
            $now = $this->clock->now();

            $this->attempts->insert([
                'user_id' => $user['id'] ?? null,
                'email' => mb_substr($email, 0, 150),
                'ip_address' => $ipAddress,
                'user_agent' => $userAgent,
                'is_successful' => 0,
                'attempted_at' => $now,
            ]);

            $lockedUntil = $user !== null
                ? $this->users->registerFailedLogin((int) $user['id'], $this->maxAccountAttempts(), $this->accountLockEnd($now))
                : $this->registerUnknownAccountFailure($email, $now);

            $this->blockIpIfNeeded($ipAddress, $now);

            return $lockedUntil !== null ? $lockedUntil->getTimestamp() - $now->getTimestamp() : 0;
        });
    }

    public function recordSuccess(array $user, string $ipAddress, string $userAgent): void
    {
        $now = $this->clock->now();

        $this->attempts->insert([
            'user_id' => (int) $user['id'],
            'email' => (string) $user['email'],
            'ip_address' => $ipAddress,
            'user_agent' => $userAgent,
            'is_successful' => 1,
            'attempted_at' => $now,
        ]);

        $this->users->registerSuccessfulLogin((int) $user['id'], $now);
    }

    private function registerUnknownAccountFailure(string $email, DateTimeImmutable $now): ?DateTimeImmutable
    {
        $key = $this->key(self::UNKNOWN_ACCOUNT_KEY_PREFIX . $email);
        $row = $this->lockOrCreate($key, $now);
        $failures = (int) $row['hits'] + 1;

        if ($failures >= $this->maxAccountAttempts()) {
            $lockEnd = $this->accountLockEnd($now);
            $this->limits->updateByKey($key, ['hits' => 0, 'window_started_at' => $now, 'blocked_until' => $lockEnd]);

            return $lockEnd;
        }

        $this->limits->updateByKey($key, ['hits' => $failures, 'window_started_at' => $now, 'blocked_until' => null]);

        return null;
    }

    private function blockIpIfNeeded(string $ipAddress, DateTimeImmutable $now): void
    {
        $windowStart = $now->modify('-' . (int) $this->config->get('security.login.ip_window_seconds') . ' seconds');
        $failures = $this->attempts->countFailuresByIpSince($ipAddress, $windowStart);

        if ($failures < (int) $this->config->get('security.login.max_failed_per_ip')) {
            return;
        }

        $key = $this->key(self::IP_KEY_PREFIX . $ipAddress);
        $this->lockOrCreate($key, $now);
        $this->limits->updateByKey($key, [
            'hits' => $failures,
            'window_started_at' => $now,
            'blocked_until' => $now->modify('+' . (int) $this->config->get('security.login.ip_block_seconds') . ' seconds'),
        ]);
    }

    private function lockOrCreate(string $key, DateTimeImmutable $now): array
    {
        $this->db->execute(
            'INSERT IGNORE INTO `rate_limits` (`limiter_key`, `hits`, `window_started_at`) VALUES (?, 0, ?)',
            [$key, $now],
        );

        return (array) $this->limits->lockByKey($key);
    }

    private function accountLockEnd(DateTimeImmutable $now): DateTimeImmutable
    {
        return $now->modify('+' . (int) $this->config->get('security.login.account_cooldown_seconds') . ' seconds');
    }

    private function maxAccountAttempts(): int
    {
        return (int) $this->config->get('security.login.max_attempts_per_account');
    }

    private function secondsUntil(mixed $moment): int
    {
        if ($moment === null || $moment === '') {
            return 0;
        }

        $now = $this->clock->now();
        $until = new DateTimeImmutable((string) $moment, $now->getTimezone());

        return max(0, $until->getTimestamp() - $now->getTimestamp());
    }

    private function key(string $value): string
    {
        return hash('sha256', mb_strtolower($value));
    }
}
