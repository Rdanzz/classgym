<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database\Model;
use App\Core\Database\QueryBuilder;

final class ClassScheduleModel extends Model
{
    protected string $table = 'class_schedules';

    protected array $fillable = [
        'class_id',
        'branch_id',
        'instructor_id',
        'day_of_week',
        'start_time',
        'end_time',
        'capacity',
        'effective_from',
        'effective_until',
        'is_active',
    ];

    public function listQuery(?int $classId, ?bool $active): QueryBuilder
    {
        $query = $this->db->table('class_schedules')
            ->select('class_schedules.*')
            ->selectRaw('`gym_classes`.`name` AS `class_name`, `instructors`.`name` AS `instructor_name`')
            ->join('gym_classes', 'gym_classes.id', 'class_schedules.class_id')
            ->join('instructors', 'instructors.id', 'class_schedules.instructor_id')
            ->orderBy('class_schedules.day_of_week')
            ->orderBy('class_schedules.start_time');

        if ($classId !== null) {
            $query->where('class_schedules.class_id', '=', $classId);
        }

        if ($active !== null) {
            $query->where('class_schedules.is_active', '=', $active ? 1 : 0);
        }

        return $query;
    }

    public function generatable(?int $scheduleId = null): array
    {
        $query = $this->db->table('class_schedules')
            ->select('class_schedules.*')
            ->join('gym_classes', 'gym_classes.id', 'class_schedules.class_id')
            ->where('class_schedules.is_active', '=', 1)
            ->where('gym_classes.is_active', '=', 1);

        if ($scheduleId !== null) {
            $query->where('class_schedules.id', '=', $scheduleId);
        }

        return $query->get();
    }
}
