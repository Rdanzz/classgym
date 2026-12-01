<?php

declare(strict_types=1);

namespace App\Services\Report;

use App\Core\Database\Connection;
use App\Core\Support\Clock;
use App\Enums\PaymentStatus;

final class AdminDashboardService
{
    private const CASH_MONTHS = 6;

    private const REGISTRATION_DAYS = 30;

    private const EXPIRING_DAYS = 7;

    public function __construct(
        private readonly RevenueReportService $revenue,
        private readonly MemberReportService $members,
        private readonly RegistrationReportService $registrations,
        private readonly Connection $db,
        private readonly Clock $clock,
    ) {
    }

    public function summary(): array
    {
        $today = $this->clock->today();
        $monthFilter = new ReportFilter($today->modify('first day of this month'), $today->modify('last day of this month'), null);
        $cashFilter = new ReportFilter($today->modify('first day of this month')->modify('-' . (self::CASH_MONTHS - 1) . ' months'), $today->modify('last day of this month'), null);

        return [
            'pendingPayments' => (int) $this->db->scalar('SELECT COUNT(*) FROM `payments` WHERE `status` = ?', [PaymentStatus::Pending->value]),
            'activeMembers' => $this->members->activeMemberCount($today),
            'cashThisMonth' => $this->revenue->cashReceived($monthFilter)['total'],
            'registrationsToday' => (int) $this->db->scalar(
                "SELECT COUNT(*) FROM `class_registrations` `r` INNER JOIN `class_sessions` `s` ON `s`.`id` = `r`.`session_id` WHERE `s`.`session_date` = ? AND `r`.`status` = 'registered'",
                [$today->format('Y-m-d')],
            ),
            'cashMonthly' => $this->revenue->cashReceived($cashFilter)['monthly'],
            'registrationsByCategory' => $this->registrations->perCategorySince($this->clock->now()->modify('-' . self::REGISTRATION_DAYS . ' days')),
            'todaySessions' => $this->db->select(
                'SELECT `s`.`id`, `s`.`starts_at`, `s`.`ends_at`, `s`.`capacity`, `s`.`registered_count`, `s`.`status`, `g`.`name` AS `class_name`, `i`.`name` AS `instructor_name` '
                . 'FROM `class_sessions` `s` INNER JOIN `gym_classes` `g` ON `g`.`id` = `s`.`class_id` INNER JOIN `instructors` `i` ON `i`.`id` = `s`.`instructor_id` '
                . 'WHERE `s`.`session_date` = ? ORDER BY `s`.`starts_at`',
                [$today->format('Y-m-d')],
            ),
            'expiringMemberships' => $this->members->expiringSoon($today, self::EXPIRING_DAYS),
            'now' => $this->clock->now()->format('Y-m-d H:i:s'),
        ];
    }
}
