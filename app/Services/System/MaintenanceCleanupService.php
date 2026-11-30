<?php

declare(strict_types=1);

namespace App\Services\System;

use App\Core\Database\Connection;
use App\Core\Support\Clock;
use App\Core\Support\Config;
use DateTimeImmutable;

final class MaintenanceCleanupService
{
    public function __construct(
        private readonly Connection $db,
        private readonly Clock $clock,
        private readonly Config $config,
        private readonly MaintenanceState $state,
    ) {
    }

    public function run(): array
    {
        $now = $this->clock->now();
        $tokenCutoff = $now->modify('-' . (int) $this->config->get('maintenance.tokens_retention_days', 7) . ' days');
        $attemptCutoff = $now->modify('-' . (int) $this->config->get('maintenance.login_attempts_retention_days', 90) . ' days');
        $rateLimitCutoff = $now->modify('-' . (int) $this->config->get('maintenance.rate_limits_retention_days', 1) . ' days');

        return [
            'email_verification_tokens' => $this->deleteTokens('email_verification_tokens', $now, $tokenCutoff),
            'password_reset_tokens' => $this->deleteTokens('password_reset_tokens', $now, $tokenCutoff),
            'login_attempts' => $this->db->execute('DELETE FROM `login_attempts` WHERE `attempted_at` < ?', [$attemptCutoff]),
            'rate_limits' => $this->db->execute(
                'DELETE FROM `rate_limits` WHERE `updated_at` < ? AND (`blocked_until` IS NULL OR `blocked_until` < ?)',
                [$rateLimitCutoff, $now],
            ),
            'log_files' => $this->deleteOldLogs($now->getTimestamp() - (int) $this->config->get('maintenance.log_retention_days', 30) * 86400),
        ];
    }

    private function deleteTokens(string $table, DateTimeImmutable $now, DateTimeImmutable $usedCutoff): int
    {
        return $this->db->execute(
            "DELETE FROM `{$table}` WHERE `expires_at` < ? OR (`used_at` IS NOT NULL AND `used_at` < ?)",
            [$now, $usedCutoff],
        );
    }

    private function deleteOldLogs(int $cutoffTimestamp): int
    {
        $deleted = 0;

        foreach (glob(rtrim($this->state->logsDirectory(), '/\\') . DIRECTORY_SEPARATOR . '*.log') ?: [] as $file) {
            if (is_file($file) && filemtime($file) < $cutoffTimestamp && unlink($file)) {
                $deleted++;
            }
        }

        return $deleted;
    }
}
