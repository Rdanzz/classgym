<?php

declare(strict_types=1);

namespace App\Services\Report;

use App\Core\Database\Connection;
use DateTimeImmutable;

final class MemberReportService
{
    public function __construct(private readonly Connection $db)
    {
    }

    public function activeByCategory(DateTimeImmutable $today, ?int $categoryId): array
    {
        $date = $today->format('Y-m-d');
        $sql = 'SELECT `c`.`name` AS `label`, COUNT(DISTINCT `m`.`user_id`) AS `count` FROM `memberships` `m` '
            . 'INNER JOIN `class_categories` `c` ON `c`.`id` = `m`.`category_id` INNER JOIN `users` `u` ON `u`.`id` = `m`.`user_id` '
            . 'WHERE `m`.`suspended_at` IS NULL AND `u`.`is_active` = 1 '
            . 'AND EXISTS (SELECT 1 FROM `membership_periods` `p` WHERE `p`.`membership_id` = `m`.`id` AND `p`.`starts_on` <= ? AND `p`.`ends_on` >= ?)';
        $bindings = [$date, $date];

        if ($categoryId !== null) {
            $sql .= ' AND `m`.`category_id` = ?';
            $bindings[] = $categoryId;
        }

        return array_map(
            static fn (array $row): array => ['label' => $row['label'], 'count' => (int) $row['count']],
            $this->db->select($sql . ' GROUP BY `c`.`id`, `c`.`name` ORDER BY `count` DESC, `c`.`name`', $bindings),
        );
    }

    public function activeMemberCount(DateTimeImmutable $today, ?int $categoryId = null): int
    {
        $date = $today->format('Y-m-d');
        $sql = 'SELECT COUNT(DISTINCT `m`.`user_id`) FROM `memberships` `m` INNER JOIN `users` `u` ON `u`.`id` = `m`.`user_id` '
            . 'WHERE `m`.`suspended_at` IS NULL AND `u`.`is_active` = 1 '
            . 'AND EXISTS (SELECT 1 FROM `membership_periods` `p` WHERE `p`.`membership_id` = `m`.`id` AND `p`.`starts_on` <= ? AND `p`.`ends_on` >= ?)';
        $bindings = [$date, $date];

        if ($categoryId !== null) {
            $sql .= ' AND `m`.`category_id` = ?';
            $bindings[] = $categoryId;
        }

        return (int) $this->db->scalar($sql, $bindings);
    }

    public function monthly(ReportFilter $filter, DateTimeImmutable $today): array
    {
        $categorySql = $filter->categoryId === null ? '' : ' AND `m`.`category_id` = ?';
        $categoryBindings = $filter->categoryId === null ? [] : [$filter->categoryId];

        $newMembers = $this->db->select(
            "SELECT DATE_FORMAT(`first_start`, '%Y-%m') AS `month`, COUNT(*) AS `count` FROM ("
            . 'SELECT `m`.`user_id`, MIN(`m`.`starts_on`) AS `first_start` FROM `memberships` `m` WHERE 1 = 1' . $categorySql . ' GROUP BY `m`.`user_id`'
            . ') `firsts` WHERE `first_start` BETWEEN ? AND ? GROUP BY `month`',
            array_merge($categoryBindings, [$filter->fromDate(), $filter->toDate()]),
        );
        $expired = $this->db->select(
            "SELECT DATE_FORMAT(DATE_ADD(`m`.`ends_on`, INTERVAL 1 DAY), '%Y-%m') AS `month`, COUNT(*) AS `count` FROM `memberships` `m` "
            . 'WHERE DATE_ADD(`m`.`ends_on`, INTERVAL 1 DAY) BETWEEN ? AND ? AND `m`.`ends_on` < ?' . $categorySql . ' GROUP BY `month`',
            array_merge([$filter->fromDate(), $filter->toDate(), $today->format('Y-m-d')], $categoryBindings),
        );

        $newByMonth = array_column($newMembers, 'count', 'month');
        $expiredByMonth = array_column($expired, 'count', 'month');

        return array_map(static fn (string $month): array => [
            'month' => $month,
            'new' => (int) ($newByMonth[$month] ?? 0),
            'expired' => (int) ($expiredByMonth[$month] ?? 0),
        ], $filter->months());
    }

    public function expiringSoon(DateTimeImmutable $today, int $days): array
    {
        return $this->db->select(
            'SELECT `m`.`id`, `m`.`ends_on`, `u`.`name` AS `member_name`, `c`.`name` AS `category_name` FROM `memberships` `m` '
            . 'INNER JOIN `users` `u` ON `u`.`id` = `m`.`user_id` INNER JOIN `class_categories` `c` ON `c`.`id` = `m`.`category_id` '
            . 'WHERE `m`.`suspended_at` IS NULL AND `u`.`is_active` = 1 AND `m`.`ends_on` BETWEEN ? AND ? ORDER BY `m`.`ends_on`, `u`.`name`',
            [$today->format('Y-m-d'), $today->modify('+' . $days . ' days')->format('Y-m-d')],
        );
    }
}
