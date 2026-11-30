<?php

declare(strict_types=1);

namespace App\Services\Report;

use App\Core\Database\Connection;
use App\Enums\PaymentStatus;

final class RevenueReportService
{
    public function __construct(private readonly Connection $db)
    {
    }

    public function cashReceived(ReportFilter $filter): array
    {
        [$categorySql, $categoryBindings] = $this->categoryCondition($filter, '`p`.`category_id`');
        $bindings = array_merge([PaymentStatus::Approved->value, $filter->startOfFrom(), $filter->endOfTo()], $categoryBindings);
        $where = 'WHERE `p`.`status` = ? AND `p`.`approved_at` BETWEEN ? AND ?' . $categorySql;

        $monthly = $this->db->select(
            "SELECT DATE_FORMAT(`p`.`approved_at`, '%Y-%m') AS `month`, COUNT(*) AS `count`, SUM(`p`.`amount`) AS `amount` FROM `payments` `p` {$where} GROUP BY `month` ORDER BY `month`",
            $bindings,
        );
        $byCategory = $this->db->select(
            "SELECT `c`.`name` AS `label`, COUNT(*) AS `count`, SUM(`p`.`amount`) AS `amount` FROM `payments` `p` INNER JOIN `class_categories` `c` ON `c`.`id` = `p`.`category_id` {$where} GROUP BY `c`.`id`, `c`.`name` ORDER BY `amount` DESC",
            $bindings,
        );
        $byDuration = $this->db->select(
            "SELECT `p`.`duration_months` AS `months`, COUNT(*) AS `count`, SUM(`p`.`amount`) AS `amount` FROM `payments` `p` {$where} GROUP BY `p`.`duration_months` ORDER BY `p`.`duration_months`",
            $bindings,
        );

        return [
            'monthly' => $this->fillMonths($filter, $monthly),
            'by_category' => $this->normalize($byCategory),
            'by_duration' => $this->normalize($byDuration),
            'total' => array_sum(array_map('intval', array_column($monthly, 'amount'))),
            'count' => array_sum(array_map('intval', array_column($monthly, 'count'))),
        ];
    }

    public function perPeriod(ReportFilter $filter): array
    {
        [$categorySql, $categoryBindings] = $this->categoryCondition($filter, '`p`.`category_id`');
        $bindings = array_merge([$filter->fromDate(), $filter->toDate()], $categoryBindings);
        $from = 'FROM `membership_periods` `mp` INNER JOIN `payments` `p` ON `p`.`id` = `mp`.`payment_id` ';
        $where = 'WHERE `mp`.`starts_on` BETWEEN ? AND ?' . $categorySql;

        $monthly = $this->db->select(
            "SELECT DATE_FORMAT(`mp`.`starts_on`, '%Y-%m') AS `month`, COUNT(*) AS `count`, SUM(`mp`.`amount`) AS `amount` {$from}{$where} GROUP BY `month` ORDER BY `month`",
            $bindings,
        );
        $byCategory = $this->db->select(
            "SELECT `c`.`name` AS `label`, COUNT(*) AS `count`, SUM(`mp`.`amount`) AS `amount` {$from}INNER JOIN `class_categories` `c` ON `c`.`id` = `p`.`category_id` {$where} GROUP BY `c`.`id`, `c`.`name` ORDER BY `amount` DESC",
            $bindings,
        );

        return [
            'monthly' => $this->fillMonths($filter, $monthly),
            'by_category' => $this->normalize($byCategory),
            'total' => array_sum(array_map('intval', array_column($monthly, 'amount'))),
            'count' => array_sum(array_map('intval', array_column($monthly, 'count'))),
        ];
    }

    public function allTimeTotals(): array
    {
        return [
            'cash_received' => (int) $this->db->scalar('SELECT COALESCE(SUM(`amount`), 0) FROM `payments` WHERE `status` = ?', [PaymentStatus::Approved->value]),
            'per_period' => (int) $this->db->scalar('SELECT COALESCE(SUM(`amount`), 0) FROM `membership_periods`'),
        ];
    }

    private function categoryCondition(ReportFilter $filter, string $column): array
    {
        return $filter->categoryId === null ? ['', []] : [" AND {$column} = ?", [$filter->categoryId]];
    }

    private function fillMonths(ReportFilter $filter, array $rows): array
    {
        $indexed = [];

        foreach ($rows as $row) {
            $indexed[$row['month']] = ['count' => (int) $row['count'], 'amount' => (int) $row['amount']];
        }

        $filled = [];

        foreach ($filter->months() as $month) {
            $filled[] = ['month' => $month] + ($indexed[$month] ?? ['count' => 0, 'amount' => 0]);
        }

        return $filled;
    }

    private function normalize(array $rows): array
    {
        return array_map(static fn (array $row): array => array_merge($row, ['count' => (int) $row['count'], 'amount' => (int) $row['amount']]), $rows);
    }
}
