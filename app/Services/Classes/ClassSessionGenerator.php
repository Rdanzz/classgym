<?php

declare(strict_types=1);

namespace App\Services\Classes;

use App\Core\Database\Connection;
use App\Core\Support\Clock;
use App\Core\Support\Config;
use App\Enums\GymSettingKey;
use App\Models\ClassScheduleModel;
use App\Models\ClassSessionModel;
use App\Services\Content\GymSettingService;
use DateTimeImmutable;

final class ClassSessionGenerator
{
    public function __construct(
        private readonly ClassScheduleModel $schedules,
        private readonly ClassSessionModel $sessions,
        private readonly GymSettingService $settings,
        private readonly Connection $db,
        private readonly Clock $clock,
        private readonly Config $config,
    ) {
    }

    public function generate(?int $scheduleId = null): int
    {
        return $this->db->transaction(function () use ($scheduleId): int {
            $today = $this->clock->today();
            $lastDate = $today->modify('+' . (int) $this->config->get('classes.generation_days_ahead', 7) . ' days');

            if ($scheduleId === null) {
                $this->sessions->deleteOrphanedFuture($this->clock->now());
            }

            $created = 0;

            foreach ($this->schedules->generatable($scheduleId) as $schedule) {
                $created += $this->generateForSchedule($schedule, $today, $lastDate);
            }

            return $created;
        });
    }

    public function ensureFresh(): void
    {
        $lastRun = $this->settings->get(GymSettingKey::SystemSessionsGeneratedAt);
        $now = $this->clock->now();
        $intervalSeconds = (int) $this->config->get('classes.generation_interval_minutes', 60) * 60;

        if ($lastRun !== null && $now->getTimestamp() - (new DateTimeImmutable($lastRun, $now->getTimezone()))->getTimestamp() < $intervalSeconds) {
            return;
        }

        $this->generate();
        $this->settings->set(GymSettingKey::SystemSessionsGeneratedAt->value, $now->format('Y-m-d H:i:s'), null);
    }

    private function generateForSchedule(array $schedule, DateTimeImmutable $today, DateTimeImmutable $lastDate): int
    {
        $timezone = $today->getTimezone();
        $start = max($today, new DateTimeImmutable((string) $schedule['effective_from'], $timezone));
        $end = $schedule['effective_until'] !== null
            ? min($lastDate, new DateTimeImmutable((string) $schedule['effective_until'], $timezone))
            : $lastDate;
        $created = 0;

        for ($date = $start; $date <= $end; $date = $date->modify('+1 day')) {
            if ((int) $date->format('N') !== (int) $schedule['day_of_week']) {
                continue;
            }

            $sessionDate = $date->format('Y-m-d');
            $inserted = $this->sessions->insertIgnoringDuplicates([
                'schedule_id' => (int) $schedule['id'],
                'class_id' => (int) $schedule['class_id'],
                'branch_id' => (int) $schedule['branch_id'],
                'instructor_id' => (int) $schedule['instructor_id'],
                'session_date' => $sessionDate,
                'starts_at' => $sessionDate . ' ' . $schedule['start_time'],
                'ends_at' => $sessionDate . ' ' . $schedule['end_time'],
                'capacity' => (int) $schedule['capacity'],
            ]);

            $created += $inserted ? 1 : 0;
        }

        return $created;
    }
}
