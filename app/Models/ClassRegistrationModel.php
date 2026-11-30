<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database\Model;
use App\Core\Database\QueryBuilder;
use App\Enums\RegistrationStatus;
use DateTimeImmutable;

final class ClassRegistrationModel extends Model
{
    public const STATUS_COMPLETED = 'completed';

    protected string $table = 'class_registrations';

    protected array $fillable = ['session_id', 'user_id', 'membership_id', 'status', 'registered_at', 'cancelled_at', 'cancellation_reason'];

    public function participantsOf(int $sessionId): array
    {
        return $this->db->table('class_registrations')
            ->select('class_registrations.id', 'class_registrations.user_id', 'class_registrations.status', 'class_registrations.registered_at', 'class_registrations.cancelled_at')
            ->selectRaw('`users`.`name` AS `member_name`, `users`.`email` AS `member_email`, `member_profiles`.`phone` AS `member_phone`')
            ->join('users', 'users.id', 'class_registrations.user_id')
            ->leftJoin('member_profiles', 'member_profiles.user_id', 'class_registrations.user_id')
            ->where('class_registrations.session_id', '=', $sessionId)
            ->orderBy('class_registrations.registered_at')
            ->get();
    }

    public function activeForSession(int $sessionId): array
    {
        return $this->db->table('class_registrations')
            ->select('class_registrations.id', 'class_registrations.user_id')
            ->selectRaw('`users`.`name` AS `member_name`, `users`.`email` AS `member_email`')
            ->join('users', 'users.id', 'class_registrations.user_id')
            ->where('class_registrations.session_id', '=', $sessionId)
            ->where('class_registrations.status', '=', RegistrationStatus::Registered->value)
            ->get();
    }

    public function activeTimesForUser(int $userId, DateTimeImmutable $now): array
    {
        return $this->db->select(
            'SELECT `r`.`id`, `r`.`session_id`, `s`.`starts_at`, `s`.`ends_at` FROM `class_registrations` `r` '
            . 'INNER JOIN `class_sessions` `s` ON `s`.`id` = `r`.`session_id` '
            . 'WHERE `r`.`user_id` = ? AND `r`.`status` = ? AND `s`.`ends_at` > ?',
            [$userId, RegistrationStatus::Registered->value, $now],
        );
    }

    public function lockForUser(int $id, int $userId): ?array
    {
        return $this->query()->where('id', '=', $id)->where('user_id', '=', $userId)->lockForUpdate()->first();
    }

    public function findForUser(int $id, int $userId): ?array
    {
        return $this->query()->where('id', '=', $id)->where('user_id', '=', $userId)->first();
    }

    public function upcomingForUser(int $userId, DateTimeImmutable $now): array
    {
        return $this->detailedQuery()
            ->where('class_registrations.user_id', '=', $userId)
            ->where('class_registrations.status', '=', RegistrationStatus::Registered->value)
            ->where('class_sessions.ends_at', '>', $now)
            ->orderBy('class_sessions.starts_at')
            ->get();
    }

    public function historyForUserQuery(int $userId, DateTimeImmutable $now): QueryBuilder
    {
        return $this->detailedQuery()
            ->where('class_registrations.user_id', '=', $userId)
            ->whereRaw('(`class_registrations`.`status` <> ? OR `class_sessions`.`ends_at` <= ?)', [RegistrationStatus::Registered->value, $now])
            ->orderBy('class_sessions.starts_at', 'desc')
            ->orderBy('class_registrations.id', 'desc');
    }

    public function adminListQuery(DateTimeImmutable $now, ?string $date, ?int $classId, ?string $status, ?string $search): QueryBuilder
    {
        $query = $this->detailedQuery()
            ->selectRaw('`users`.`name` AS `member_name`, `users`.`email` AS `member_email`')
            ->join('users', 'users.id', 'class_registrations.user_id')
            ->orderBy('class_sessions.starts_at', 'desc')
            ->orderBy('class_registrations.id', 'desc');

        if ($date !== null) {
            $query->where('class_sessions.session_date', '=', $date);
        }

        if ($classId !== null) {
            $query->where('class_sessions.class_id', '=', $classId);
        }

        if ($search !== null && $search !== '') {
            $like = '%' . addcslashes($search, '%_\\') . '%';
            $query->whereRaw('(`users`.`name` LIKE ? OR `users`.`email` LIKE ?)', [$like, $like]);
        }

        match ($status) {
            self::STATUS_COMPLETED => $query->where('class_registrations.status', '=', RegistrationStatus::Registered->value)->where('class_sessions.ends_at', '<=', $now),
            RegistrationStatus::Registered->value => $query->where('class_registrations.status', '=', RegistrationStatus::Registered->value)->where('class_sessions.ends_at', '>', $now),
            RegistrationStatus::CancelledByMember->value, RegistrationStatus::CancelledByGym->value => $query->where('class_registrations.status', '=', $status),
            default => null,
        };

        return $query;
    }

    private function detailedQuery(): QueryBuilder
    {
        return $this->db->table('class_registrations')
            ->select('class_registrations.id', 'class_registrations.session_id', 'class_registrations.user_id', 'class_registrations.status', 'class_registrations.registered_at', 'class_registrations.cancelled_at', 'class_registrations.cancellation_reason')
            ->selectRaw('`class_sessions`.`session_date`, `class_sessions`.`starts_at`, `class_sessions`.`ends_at`, `class_sessions`.`status` AS `session_status`, '
                . '`gym_classes`.`name` AS `class_name`, `gym_classes`.`slug` AS `class_slug`, `class_categories`.`name` AS `category_name`, '
                . '`instructors`.`name` AS `instructor_name`, `branches`.`name` AS `branch_name`')
            ->join('class_sessions', 'class_sessions.id', 'class_registrations.session_id')
            ->join('gym_classes', 'gym_classes.id', 'class_sessions.class_id')
            ->join('class_categories', 'class_categories.id', 'gym_classes.category_id')
            ->join('instructors', 'instructors.id', 'class_sessions.instructor_id')
            ->join('branches', 'branches.id', 'class_sessions.branch_id');
    }

    public function futureActiveForUser(int $userId, ?int $categoryId, DateTimeImmutable $now): array
    {
        $query = $this->db->table('class_registrations')
            ->select('class_registrations.id', 'class_registrations.session_id')
            ->selectRaw('`gym_classes`.`name` AS `class_name`, `class_sessions`.`starts_at`')
            ->join('class_sessions', 'class_sessions.id', 'class_registrations.session_id')
            ->join('gym_classes', 'gym_classes.id', 'class_sessions.class_id')
            ->where('class_registrations.user_id', '=', $userId)
            ->where('class_registrations.status', '=', RegistrationStatus::Registered->value)
            ->where('class_sessions.starts_at', '>', $now)
            ->orderBy('class_sessions.starts_at');

        if ($categoryId !== null) {
            $query->where('gym_classes.category_id', '=', $categoryId);
        }

        return $query->get();
    }

    public function cancelByGym(array $registrationIds, string $reason, DateTimeImmutable $cancelledAt): int
    {
        if ($registrationIds === []) {
            return 0;
        }

        return $this->query()
            ->whereIn('id', $registrationIds)
            ->where('status', '=', RegistrationStatus::Registered->value)
            ->update([
                'status' => RegistrationStatus::CancelledByGym->value,
                'cancelled_at' => $cancelledAt,
                'cancellation_reason' => $reason,
            ]);
    }

    public function cancelActiveForSessionByGym(int $sessionId, string $reason, DateTimeImmutable $cancelledAt): int
    {
        return $this->query()
            ->where('session_id', '=', $sessionId)
            ->where('status', '=', RegistrationStatus::Registered->value)
            ->update([
                'status' => RegistrationStatus::CancelledByGym->value,
                'cancelled_at' => $cancelledAt,
                'cancellation_reason' => $reason,
            ]);
    }
}
