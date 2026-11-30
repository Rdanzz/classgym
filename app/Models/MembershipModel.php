<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database\Model;
use App\Core\Database\QueryBuilder;
use App\Enums\MembershipStatus;
use DateTimeImmutable;

final class MembershipModel extends Model
{
    protected string $table = 'memberships';

    protected array $fillable = [
        'user_id',
        'category_id',
        'starts_on',
        'ends_on',
        'suspended_at',
        'suspended_by',
        'suspension_reason',
        'reminder_h7_sent_for',
        'reminder_h1_sent_for',
    ];

    public function summariesForUser(int $userId, DateTimeImmutable $today): array
    {
        return $this->db->select(
            'SELECT `m`.`id`, `m`.`category_id`, `m`.`starts_on`, `m`.`ends_on`, `m`.`suspended_at`, `m`.`suspension_reason`, `c`.`name` AS `category_name`, `c`.`slug` AS `category_slug`, '
            . $this->currentPeriodExpression() . ' AS `has_current_period` '
            . 'FROM `memberships` `m` INNER JOIN `class_categories` `c` ON `c`.`id` = `m`.`category_id` '
            . 'WHERE `m`.`user_id` = ? ORDER BY `c`.`sort_order`, `c`.`name`',
            [$today->format('Y-m-d'), $today->format('Y-m-d'), $userId],
        );
    }

    public function hasCurrentOrFutureAccess(int $userId, int $categoryId, DateTimeImmutable $today): bool
    {
        return $this->db->scalar(
            'SELECT 1 FROM `memberships` `m` INNER JOIN `membership_periods` `p` ON `p`.`membership_id` = `m`.`id` '
            . 'WHERE `m`.`user_id` = ? AND `m`.`category_id` = ? AND `m`.`suspended_at` IS NULL AND `p`.`ends_on` >= ? LIMIT 1',
            [$userId, $categoryId, $today->format('Y-m-d')],
        ) !== null;
    }

    public function accessForUser(int $userId): array
    {
        $rows = $this->db->select(
            'SELECT `m`.`id`, `m`.`category_id`, `m`.`suspended_at`, `p`.`starts_on`, `p`.`ends_on` FROM `memberships` `m` '
            . 'INNER JOIN `membership_periods` `p` ON `p`.`membership_id` = `m`.`id` WHERE `m`.`user_id` = ? ORDER BY `p`.`starts_on`',
            [$userId],
        );
        $access = [];

        foreach ($rows as $row) {
            $categoryId = (int) $row['category_id'];
            $access[$categoryId] ??= ['id' => (int) $row['id'], 'suspended' => $row['suspended_at'] !== null, 'periods' => []];
            $access[$categoryId]['periods'][] = ['starts_on' => (string) $row['starts_on'], 'ends_on' => (string) $row['ends_on']];
        }

        return $access;
    }

    public function lockForUserAndCategory(int $userId, int $categoryId): ?array
    {
        return $this->query()
            ->where('user_id', '=', $userId)
            ->where('category_id', '=', $categoryId)
            ->lockForUpdate()
            ->first();
    }

    public function lockById(int $id): ?array
    {
        return $this->query()->where('id', '=', $id)->lockForUpdate()->first();
    }

    public function adminListQuery(DateTimeImmutable $today, ?string $status, ?int $categoryId, ?string $search): QueryBuilder
    {
        $date = $today->format('Y-m-d');
        $query = $this->db->table('memberships')
            ->select('memberships.id', 'memberships.user_id', 'memberships.category_id', 'memberships.starts_on', 'memberships.ends_on', 'memberships.suspended_at')
            ->selectRaw('`users`.`name` AS `member_name`, `users`.`email` AS `member_email`, `class_categories`.`name` AS `category_name`, '
                . 'EXISTS (SELECT 1 FROM `membership_periods` `p` WHERE `p`.`membership_id` = `memberships`.`id` AND `p`.`starts_on` <= \'' . $date . '\' AND `p`.`ends_on` >= \'' . $date . '\') AS `has_current_period`')
            ->join('users', 'users.id', 'memberships.user_id')
            ->join('class_categories', 'class_categories.id', 'memberships.category_id')
            ->orderBy('memberships.ends_on', 'desc')
            ->orderBy('memberships.id', 'desc');

        if ($categoryId !== null) {
            $query->where('memberships.category_id', '=', $categoryId);
        }

        if ($search !== null && $search !== '') {
            $like = '%' . addcslashes($search, '%_\\') . '%';
            $query->whereRaw('(`users`.`name` LIKE ? OR `users`.`email` LIKE ?)', [$like, $like]);
        }

        $periodCheck = 'EXISTS (SELECT 1 FROM `membership_periods` `p` WHERE `p`.`membership_id` = `memberships`.`id` AND `p`.`starts_on` <= ? AND `p`.`ends_on` >= ?)';

        match ($status) {
            MembershipStatus::Suspended->value => $query->whereRaw('`memberships`.`suspended_at` IS NOT NULL'),
            MembershipStatus::Active->value => $query->whereRaw('`memberships`.`suspended_at` IS NULL AND ' . $periodCheck, [$date, $date]),
            MembershipStatus::Expired->value => $query->whereRaw('`memberships`.`suspended_at` IS NULL AND NOT ' . $periodCheck, [$date, $date]),
            default => null,
        };

        return $query;
    }

    public function findDetailed(int $id, DateTimeImmutable $today): ?array
    {
        $date = $today->format('Y-m-d');

        return $this->db->selectOne(
            'SELECT `m`.*, `u`.`name` AS `member_name`, `u`.`email` AS `member_email`, `c`.`name` AS `category_name`, `s`.`name` AS `suspended_by_name`, '
            . $this->currentPeriodExpression() . ' AS `has_current_period` '
            . 'FROM `memberships` `m` INNER JOIN `users` `u` ON `u`.`id` = `m`.`user_id` '
            . 'INNER JOIN `class_categories` `c` ON `c`.`id` = `m`.`category_id` '
            . 'LEFT JOIN `users` `s` ON `s`.`id` = `m`.`suspended_by` WHERE `m`.`id` = ?',
            [$date, $date, $id],
        );
    }

    private function currentPeriodExpression(): string
    {
        return 'EXISTS (SELECT 1 FROM `membership_periods` `p` WHERE `p`.`membership_id` = `m`.`id` AND `p`.`starts_on` <= ? AND `p`.`ends_on` >= ?)';
    }
}
