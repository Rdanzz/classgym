<?php

declare(strict_types=1);

namespace App\Services\Report;

use App\Core\Database\Connection;
use DateTimeImmutable;

final class RegistrationReportService
{
    private const SESSION_LIMIT = 200;

    public function __construct(private readonly Connection $db)
    {
    }

    public function perClass(ReportFilter $filter): array
    {
        [$categorySql, $bindings] = $this->conditions($filter);

        $rows = $this->db->select(
            'SELECT `g`.`id`, `g`.`name` AS `class_name`, `c`.`name` AS `category_name`, '
            . "COUNT(DISTINCT CASE WHEN `s`.`status` = 'scheduled' THEN `s`.`id` END) AS `sessions`, "
            . "COALESCE(SUM(CASE WHEN `s`.`status` = 'scheduled' THEN `s`.`capacity` END), 0) AS `capacity`, "
            . "COALESCE(SUM(CASE WHEN `s`.`status` = 'scheduled' THEN (SELECT COUNT(*) FROM `class_registrations` `r` WHERE `r`.`session_id` = `s`.`id` AND `r`.`status` = 'registered') END), 0) AS `registered`, "
            . "COALESCE(SUM((SELECT COUNT(*) FROM `class_registrations` `r` WHERE `r`.`session_id` = `s`.`id` AND `r`.`status` = 'cancelled_by_member')), 0) AS `cancelled_by_member`, "
            . "COALESCE(SUM((SELECT COUNT(*) FROM `class_registrations` `r` WHERE `r`.`session_id` = `s`.`id` AND `r`.`status` = 'cancelled_by_gym')), 0) AS `cancelled_by_gym` "
            . 'FROM `class_sessions` `s` INNER JOIN `gym_classes` `g` ON `g`.`id` = `s`.`class_id` INNER JOIN `class_categories` `c` ON `c`.`id` = `g`.`category_id` '
            . 'WHERE `s`.`session_date` BETWEEN ? AND ?' . $categorySql
            . ' GROUP BY `g`.`id`, `g`.`name`, `c`.`name` ORDER BY `registered` DESC, `g`.`name`',
            $bindings,
        );

        return array_map(fn (array $row): array => $this->withFillRate([
            'class_name' => $row['class_name'],
            'category_name' => $row['category_name'],
            'sessions' => (int) $row['sessions'],
            'capacity' => (int) $row['capacity'],
            'registered' => (int) $row['registered'],
            'cancelled_by_member' => (int) $row['cancelled_by_member'],
            'cancelled_by_gym' => (int) $row['cancelled_by_gym'],
        ]), $rows);
    }

    public function perSession(ReportFilter $filter): array
    {
        [$categorySql, $bindings] = $this->conditions($filter);

        $rows = $this->db->select(
            'SELECT `s`.`id`, `s`.`starts_at`, `s`.`status`, `s`.`capacity`, `g`.`name` AS `class_name`, '
            . "(SELECT COUNT(*) FROM `class_registrations` `r` WHERE `r`.`session_id` = `s`.`id` AND `r`.`status` = 'registered') AS `registered`, "
            . "(SELECT COUNT(*) FROM `class_registrations` `r` WHERE `r`.`session_id` = `s`.`id` AND `r`.`status` <> 'registered') AS `cancelled` "
            . 'FROM `class_sessions` `s` INNER JOIN `gym_classes` `g` ON `g`.`id` = `s`.`class_id` '
            . 'WHERE `s`.`session_date` BETWEEN ? AND ?' . $categorySql
            . ' ORDER BY `s`.`starts_at` DESC LIMIT ' . self::SESSION_LIMIT,
            $bindings,
        );

        return array_map(fn (array $row): array => $this->withFillRate([
            'starts_at' => $row['starts_at'],
            'class_name' => $row['class_name'],
            'status' => $row['status'],
            'capacity' => (int) $row['capacity'],
            'registered' => (int) $row['registered'],
            'cancelled' => (int) $row['cancelled'],
        ]), $rows);
    }

    public function totals(array $perClass): array
    {
        $capacity = array_sum(array_column($perClass, 'capacity'));
        $registered = array_sum(array_column($perClass, 'registered'));

        return [
            'sessions' => array_sum(array_column($perClass, 'sessions')),
            'capacity' => $capacity,
            'registered' => $registered,
            'cancelled_by_member' => array_sum(array_column($perClass, 'cancelled_by_member')),
            'cancelled_by_gym' => array_sum(array_column($perClass, 'cancelled_by_gym')),
            'fill_rate' => $capacity > 0 ? round($registered / $capacity * 100, 1) : 0.0,
        ];
    }

    public function perCategorySince(DateTimeImmutable $since): array
    {
        return array_map(
            static fn (array $row): array => ['label' => $row['label'], 'count' => (int) $row['count']],
            $this->db->select(
                "SELECT `c`.`name` AS `label`, COUNT(*) AS `count` FROM `class_registrations` `r` "
                . 'INNER JOIN `class_sessions` `s` ON `s`.`id` = `r`.`session_id` INNER JOIN `gym_classes` `g` ON `g`.`id` = `s`.`class_id` '
                . 'INNER JOIN `class_categories` `c` ON `c`.`id` = `g`.`category_id` '
                . "WHERE `r`.`registered_at` >= ? AND `r`.`status` <> 'cancelled_by_member' GROUP BY `c`.`id`, `c`.`name` ORDER BY `count` DESC",
                [$since],
            ),
        );
    }

    private function conditions(ReportFilter $filter): array
    {
        $bindings = [$filter->fromDate(), $filter->toDate()];

        if ($filter->categoryId === null) {
            return ['', $bindings];
        }

        $bindings[] = $filter->categoryId;

        return [' AND `g`.`category_id` = ?', $bindings];
    }

    private function withFillRate(array $row): array
    {
        $row['fill_rate'] = $row['capacity'] > 0 ? round($row['registered'] / $row['capacity'] * 100, 1) : 0.0;

        return $row;
    }
}
