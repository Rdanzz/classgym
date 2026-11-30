<?php

declare(strict_types=1);

namespace App\Services\Classes;

use App\Core\Database\Connection;
use App\Core\Database\Model;
use App\Core\Exceptions\ValidationException;
use App\Core\Support\Clock;
use App\Models\BranchModel;
use App\Models\ClassScheduleModel;
use App\Models\ClassSessionModel;
use App\Services\MasterData\MasterDataService;
use App\Services\Storage\FileUploadService;
use App\Services\System\ActivityLogger;
use RuntimeException;

final class ScheduleService extends MasterDataService
{
    public const DAYS_OF_WEEK = [1, 2, 3, 4, 5, 6, 7];

    public function __construct(
        Connection $db,
        ActivityLogger $activity,
        FileUploadService $uploads,
        private readonly ClassScheduleModel $schedules,
        private readonly ClassSessionModel $sessions,
        private readonly BranchModel $branches,
        private readonly ClassSessionGenerator $generator,
        private readonly Clock $clock,
    ) {
        parent::__construct($db, $activity, $uploads);
    }

    public function create(array $data): int
    {
        return $this->db->transaction(function () use ($data): int {
            $attributes = $this->attributes($data);
            $attributes['branch_id'] = (int) ($this->branches->primary()['id'] ?? throw new RuntimeException('No active branch is configured.'));
            $id = $this->schedules->insert($attributes);

            $this->logChange('created', $id, $attributes);
            $this->generator->generate($id);

            return $id;
        });
    }

    public function update(int $id, array $data): void
    {
        $this->db->transaction(function () use ($id, $data): void {
            $this->lock($id);
            $attributes = $this->attributes($data);

            $this->schedules->update($id, $attributes);
            $this->resyncSessions($id);
            $this->logChange('updated', $id, $attributes);
        });
    }

    public function delete(int $id): void
    {
        $this->db->transaction(function () use ($id): void {
            $this->lock($id);
            $this->sessions->deleteUnregisteredForSchedule($id);

            parent::delete($id);
        });
    }

    protected function afterToggle(int $id, bool $active): void
    {
        $this->resyncSessions($id);
    }

    protected function model(): Model
    {
        return $this->schedules;
    }

    protected function subjectType(): string
    {
        return 'class_schedule';
    }

    protected function references(): array
    {
        return [['class_sessions', 'schedule_id']];
    }

    protected function describe(array $record): string
    {
        return 'jadwal ' . __('schedules.days.' . $record['day_of_week']) . ' ' . substr((string) $record['start_time'], 0, 5) . ' (kelas #' . $record['class_id'] . ')';
    }

    private function resyncSessions(int $id): void
    {
        $this->sessions->deleteUnregisteredFutureForSchedule($id, $this->clock->now());
        $this->generator->generate($id);
    }

    private function attributes(array $data): array
    {
        $start = (string) $data['start_time'];
        $end = (string) $data['end_time'];

        if ($end <= $start) {
            throw ValidationException::withMessages(['end_time' => __('schedules.end_after_start')]);
        }

        return [
            'class_id' => (int) $data['class_id'],
            'instructor_id' => (int) $data['instructor_id'],
            'day_of_week' => (int) $data['day_of_week'],
            'start_time' => $start . ':00',
            'end_time' => $end . ':00',
            'capacity' => (int) $data['capacity'],
            'effective_from' => $data['effective_from'],
            'effective_until' => $data['effective_until'] ?? null,
            'is_active' => ($data['is_active'] ?? false) ? 1 : 0,
        ];
    }
}
