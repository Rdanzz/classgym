<?php

declare(strict_types=1);

namespace App\Services\Membership;

use App\Core\Database\Connection;
use App\Core\Routing\UrlGenerator;
use App\Core\Support\Clock;
use App\Services\Notification\MailMessage;
use App\Services\Notification\NotificationService;

final class MembershipReminderService
{
    private const REMINDERS = [
        'h7' => ['column' => 'reminder_h7_sent_for', 'from_days' => 2, 'to_days' => 7],
        'h1' => ['column' => 'reminder_h1_sent_for', 'from_days' => 0, 'to_days' => 1],
    ];

    public function __construct(
        private readonly NotificationService $notifications,
        private readonly UrlGenerator $urls,
        private readonly Connection $db,
        private readonly Clock $clock,
    ) {
    }

    public function sendDue(): array
    {
        $sent = [];

        foreach (self::REMINDERS as $type => $reminder) {
            $sent[$type] = 0;

            foreach ($this->candidates($reminder) as $membership) {
                if ($this->claim((int) $membership['id'], $reminder['column'], (string) $membership['ends_on'])) {
                    $this->notify($type, $membership);
                    $sent[$type]++;
                }
            }
        }

        return $sent;
    }

    private function candidates(array $reminder): array
    {
        $today = $this->clock->today();
        $column = $reminder['column'];

        return $this->db->select(
            'SELECT `m`.`id`, `m`.`user_id`, `m`.`ends_on`, `c`.`name` AS `category_name`, `u`.`name` AS `member_name`, `u`.`email` AS `member_email` '
            . 'FROM `memberships` `m` INNER JOIN `users` `u` ON `u`.`id` = `m`.`user_id` '
            . 'INNER JOIN `class_categories` `c` ON `c`.`id` = `m`.`category_id` '
            . "WHERE `m`.`suspended_at` IS NULL AND `u`.`is_active` = 1 AND `m`.`ends_on` BETWEEN ? AND ? "
            . "AND (`m`.`{$column}` IS NULL OR `m`.`{$column}` <> `m`.`ends_on`) ORDER BY `m`.`id`",
            [
                $today->modify('+' . $reminder['from_days'] . ' days')->format('Y-m-d'),
                $today->modify('+' . $reminder['to_days'] . ' days')->format('Y-m-d'),
            ],
        );
    }

    private function claim(int $membershipId, string $column, string $endsOn): bool
    {
        return $this->db->execute(
            "UPDATE `memberships` SET `{$column}` = ? WHERE `id` = ? AND `ends_on` = ? AND (`{$column}` IS NULL OR `{$column}` <> ?)",
            [$endsOn, $membershipId, $endsOn, $endsOn],
        ) === 1;
    }

    private function notify(string $type, array $membership): void
    {
        $date = format_date($membership['ends_on']);
        $title = __('memberships.reminders.' . $type . '_title', ['category' => $membership['category_name']]);
        $body = __('memberships.reminders.' . $type . '_body', ['category' => $membership['category_name'], 'date' => $date]);

        $this->notifications->notify(
            (int) $membership['user_id'],
            'membership_reminder_' . $type,
            $title,
            $body,
            $this->urls->route('member.memberships'),
            'membership-reminder-' . $type . ':' . $membership['id'] . ':' . $membership['ends_on'],
            new MailMessage(
                (string) $membership['member_email'],
                (string) $membership['member_name'],
                $title,
                'emails/notice',
                ['heading' => $title, 'body' => $body, 'url' => $this->urls->route('member.memberships', [], true), 'actionLabel' => __('memberships.reminders.action')],
            ),
        );
    }
}
