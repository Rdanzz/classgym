<?php

declare(strict_types=1);

namespace App\Services\System;

use App\Core\Support\Clock;
use App\Core\Support\Logger;
use App\Services\Classes\ClassSessionGenerator;
use App\Services\Membership\MembershipReminderService;
use App\Services\Payment\PaymentExpiryService;
use Throwable;

final class MaintenanceRunner
{
    public function __construct(
        private readonly MaintenanceState $state,
        private readonly ClassSessionGenerator $sessions,
        private readonly PaymentExpiryService $payments,
        private readonly MembershipReminderService $reminders,
        private readonly MaintenanceCleanupService $cleanup,
        private readonly Clock $clock,
        private readonly Logger $logger,
    ) {
    }

    public function isDue(): bool
    {
        return $this->state->lastRunDate() !== $this->today();
    }

    public function runIfDue(): ?array
    {
        if (!$this->isDue() || !$this->state->acquireLock()) {
            return null;
        }

        try {
            if (!$this->isDue()) {
                return null;
            }

            $results = $this->runAll();
            $this->state->markRun($this->today());
            $this->logger->info('Daily maintenance completed.', ['results' => $results]);

            return $results;
        } finally {
            $this->state->releaseLock();
        }
    }

    public function runAll(): array
    {
        return [
            'sessions_generated' => $this->task('sessions', fn (): int => $this->sessions->generate()),
            'payments_expired' => $this->task('payments', fn (): int => $this->payments->expireAll()),
            'reminders' => $this->task('reminders', fn (): array => $this->reminders->sendDue()),
            'cleanup' => $this->task('cleanup', fn (): array => $this->cleanup->run()),
        ];
    }

    private function task(string $name, callable $callback): mixed
    {
        try {
            return $callback();
        } catch (Throwable $exception) {
            $this->logger->error('Maintenance task failed.', ['task' => $name, 'exception' => $exception]);

            return null;
        }
    }

    private function today(): string
    {
        return $this->clock->today()->format('Y-m-d');
    }
}
