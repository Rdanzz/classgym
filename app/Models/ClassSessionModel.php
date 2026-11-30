<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database\Model;
use App\Core\Database\QueryBuilder;
use DateTimeImmutable;

final class ClassSessionModel extends Model
{
    public const FILTER_UPCOMING = 'upcoming';

    public const FILTER_COMPLETED = 'completed';

    public const FILTER_CANCELLED = 'cancelled';

    protected string $table = 'class_sessions';

    protected array $fillable = [
        'schedule_id',
        'class_id',
        'branch_id',
        'instructor_id',
        'session_date',
        'starts_at',
        'ends_at',
        'capacity',
        'registered_count',
        'status',
        'cancellation_reason',
        'cancelled_at',
        'cancelled_by',
    ];

    public function bookable(DateTimeImmutable $now, DateTimeImmutable $until, array $categoryIds, ?int $classId, ?string $date): array
    {
        if ($categoryIds === []) {
            return [];
        }

        $placeholders = implode(', ', array_fill(0, count($categoryIds), '?'));
        $sql = $this->registrableSelect()
            . "WHERE `s`.`status` = 'scheduled' AND `s`.`starts_at` > ? AND `s`.`session_date` <= ? AND `g`.`is_active` = 1 AND `c`.`is_active` = 1 "
            . "AND `g`.`category_id` IN ({$placeholders})";
        $bindings = array_merge([$now, $until->format('Y-m-d')], $categoryIds);

        if ($classId !== null) {
            $sql .= ' AND `g`.`id` = ?';
            $bindings[] = $classId;
        }

        if ($date !== null) {
            $sql .= ' AND `s`.`session_date` = ?';
            $bindings[] = $date;
        }

        return $this->db->select($sql . ' ORDER BY `s`.`starts_at`, `g`.`name`', $bindings);
    }

    public function findRegistrable(int $id): ?array
    {
        return $this->db->selectOne($this->registrableSelect() . 'WHERE `s`.`id` = ?', [$id]);
    }

    private function registrableSelect(): string
    {
        return 'SELECT `s`.`id`, `s`.`session_date`, `s`.`starts_at`, `s`.`ends_at`, `s`.`capacity`, `s`.`registered_count`, `s`.`status`, '
            . '`g`.`id` AS `class_id`, `g`.`name` AS `class_name`, `g`.`slug` AS `class_slug`, `g`.`is_women_only`, `g`.`is_active` AS `class_is_active`, '
            . '`g`.`category_id`, `c`.`name` AS `category_name`, `c`.`slug` AS `category_slug`, `c`.`is_active` AS `category_is_active`, '
            . '`i`.`name` AS `instructor_name`, `b`.`name` AS `branch_name` '
            . 'FROM `class_sessions` `s` '
            . 'INNER JOIN `gym_classes` `g` ON `g`.`id` = `s`.`class_id` '
            . 'INNER JOIN `class_categories` `c` ON `c`.`id` = `g`.`category_id` '
            . 'INNER JOIN `instructors` `i` ON `i`.`id` = `s`.`instructor_id` '
            . 'INNER JOIN `branches` `b` ON `b`.`id` = `s`.`branch_id` ';
    }

    public function listQuery(?string $date, ?int $classId, ?string $state, DateTimeImmutable $now): QueryBuilder
    {
        $query = $this->detailedQuery()
            ->orderBy('class_sessions.starts_at')
            ->orderBy('gym_classes.name');

        if ($date !== null) {
            $query->where('class_sessions.session_date', '=', $date);
        }

        if ($classId !== null) {
            $query->where('class_sessions.class_id', '=', $classId);
        }

        match ($state) {
            self::FILTER_UPCOMING => $query->where('class_sessions.status', '=', 'scheduled')->where('class_sessions.ends_at', '>', $now),
            self::FILTER_COMPLETED => $query->where('class_sessions.status', '=', 'scheduled')->where('class_sessions.ends_at', '<=', $now),
            self::FILTER_CANCELLED => $query->where('class_sessions.status', '=', 'cancelled'),
            default => null,
        };

        return $query;
    }

    public function findDetailed(int $id): ?array
    {
        return $this->detailedQuery()->where('class_sessions.id', '=', $id)->first();
    }

    public function lockById(int $id): ?array
    {
        return $this->query()->where('id', '=', $id)->lockForUpdate()->first();
    }

    public function deleteUnregisteredFutureForSchedule(int $scheduleId, DateTimeImmutable $now): int
    {
        return $this->db->execute(
            'DELETE FROM `class_sessions` WHERE `schedule_id` = ? AND `status` = ? AND `starts_at` > ? '
            . 'AND NOT EXISTS (SELECT 1 FROM `class_registrations` WHERE `class_registrations`.`session_id` = `class_sessions`.`id`)',
            [$scheduleId, 'scheduled', $now],
        );
    }

    public function deleteUnregisteredForSchedule(int $scheduleId): int
    {
        return $this->db->execute(
            'DELETE FROM `class_sessions` WHERE `schedule_id` = ? '
            . 'AND NOT EXISTS (SELECT 1 FROM `class_registrations` WHERE `class_registrations`.`session_id` = `class_sessions`.`id`)',
            [$scheduleId],
        );
    }

    public function deleteOrphanedFuture(DateTimeImmutable $now): int
    {
        return $this->db->execute(
            'DELETE `class_sessions` FROM `class_sessions` '
            . 'INNER JOIN `class_schedules` ON `class_schedules`.`id` = `class_sessions`.`schedule_id` '
            . 'INNER JOIN `gym_classes` ON `gym_classes`.`id` = `class_sessions`.`class_id` '
            . 'WHERE `class_sessions`.`status` = ? AND `class_sessions`.`starts_at` > ? '
            . 'AND NOT EXISTS (SELECT 1 FROM `class_registrations` WHERE `class_registrations`.`session_id` = `class_sessions`.`id`) '
            . 'AND (`class_schedules`.`is_active` = 0 OR `gym_classes`.`is_active` = 0 '
            . 'OR `class_sessions`.`session_date` < `class_schedules`.`effective_from` '
            . 'OR (`class_schedules`.`effective_until` IS NOT NULL AND `class_sessions`.`session_date` > `class_schedules`.`effective_until`))',
            ['scheduled', $now],
        );
    }

    public function insertIgnoringDuplicates(array $session): bool
    {
        return $this->db->execute(
            'INSERT IGNORE INTO `class_sessions` (`schedule_id`, `class_id`, `branch_id`, `instructor_id`, `session_date`, `starts_at`, `ends_at`, `capacity`) '
            . 'VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $session['schedule_id'],
                $session['class_id'],
                $session['branch_id'],
                $session['instructor_id'],
                $session['session_date'],
                $session['starts_at'],
                $session['ends_at'],
                $session['capacity'],
            ],
        ) > 0;
    }

    private function detailedQuery(): QueryBuilder
    {
        return $this->db->table('class_sessions')
            ->select('class_sessions.*')
            ->selectRaw('`gym_classes`.`name` AS `class_name`, `gym_classes`.`is_women_only` AS `is_women_only`, `gym_classes`.`category_id` AS `category_id`, `class_categories`.`name` AS `category_name`, `instructors`.`name` AS `instructor_name`')
            ->join('gym_classes', 'gym_classes.id', 'class_sessions.class_id')
            ->join('class_categories', 'class_categories.id', 'gym_classes.category_id')
            ->join('instructors', 'instructors.id', 'class_sessions.instructor_id');
    }
}
