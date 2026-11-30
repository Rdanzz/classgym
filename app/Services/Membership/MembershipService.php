<?php

declare(strict_types=1);

namespace App\Services\Membership;

use App\Core\Database\Connection;
use App\Core\Routing\UrlGenerator;
use App\Core\Support\Clock;
use App\Enums\MembershipStatus;
use App\Exceptions\BusinessRuleException;
use App\Exceptions\RecordNotFoundException;
use App\Models\MembershipModel;
use App\Models\MembershipPeriodModel;
use App\Models\UserModel;
use App\Services\Classes\RegistrationCancellationService;
use App\Services\Notification\MailMessage;
use App\Services\Notification\NotificationService;
use App\Services\System\ActivityLogger;

final class MembershipService
{
    public function __construct(
        private readonly MembershipModel $memberships,
        private readonly MembershipPeriodModel $periods,
        private readonly UserModel $users,
        private readonly RegistrationCancellationService $cancellations,
        private readonly NotificationService $notifications,
        private readonly UrlGenerator $urls,
        private readonly Connection $db,
        private readonly Clock $clock,
        private readonly ActivityLogger $activity,
    ) {
    }

    public static function statusOf(array $membership): MembershipStatus
    {
        if ($membership['suspended_at'] !== null) {
            return MembershipStatus::Suspended;
        }

        return (int) $membership['has_current_period'] === 1 ? MembershipStatus::Active : MembershipStatus::Expired;
    }

    public function find(int $id): array
    {
        return $this->memberships->findDetailed($id, $this->clock->today()) ?? throw new RecordNotFoundException();
    }

    public function periodsOf(int $membershipId): array
    {
        return $this->periods->forMembership($membershipId);
    }

    public function forUser(int $userId): array
    {
        $memberships = $this->memberships->summariesForUser($userId, $this->clock->today());

        foreach ($memberships as &$membership) {
            $membership['status'] = self::statusOf($membership);
            $membership['periods'] = $this->periods->forMembership((int) $membership['id']);
        }

        return $memberships;
    }

    public function suspend(int $membershipId, int $adminId, string $reason): int
    {
        return $this->db->transaction(function () use ($membershipId, $adminId, $reason): int {
            $membership = $this->memberships->lockById($membershipId) ?? throw new RecordNotFoundException();

            if ($membership['suspended_at'] !== null) {
                throw new BusinessRuleException('BR-MEM-13', 'memberships.already_suspended');
            }

            $this->memberships->update($membershipId, [
                'suspended_at' => $this->clock->now(),
                'suspended_by' => $adminId,
                'suspension_reason' => $reason,
            ]);

            $cancelled = $this->cancellations->cancelFutureByGym((int) $membership['user_id'], (int) $membership['category_id'], __('memberships.cancellation_reason'));
            $detail = $this->find($membershipId);

            $this->notifyMember(
                $detail,
                'membership_suspended',
                __('memberships.notifications.suspended_title', ['category' => $detail['category_name']]),
                __('memberships.notifications.suspended_body', ['category' => $detail['category_name'], 'reason' => $reason, 'count' => count($cancelled)]),
                'membership-suspended:' . $membershipId . ':' . $this->clock->now()->getTimestamp(),
            );

            $this->activity->log('membership.suspended', 'Menangguhkan membership ' . $detail['category_name'] . ' milik ' . $detail['member_name'] . '.', 'membership', $membershipId, [
                'reason' => $reason,
                'cancelled_registrations' => count($cancelled),
            ]);

            return count($cancelled);
        });
    }

    public function reactivate(int $membershipId, string $reason): void
    {
        $this->db->transaction(function () use ($membershipId, $reason): void {
            $membership = $this->memberships->lockById($membershipId) ?? throw new RecordNotFoundException();

            if ($membership['suspended_at'] === null) {
                throw new BusinessRuleException('BR-MEM-15', 'memberships.not_suspended');
            }

            $this->memberships->update($membershipId, [
                'suspended_at' => null,
                'suspended_by' => null,
                'suspension_reason' => null,
            ]);

            $detail = $this->find($membershipId);

            $this->notifyMember(
                $detail,
                'membership_reactivated',
                __('memberships.notifications.reactivated_title', ['category' => $detail['category_name']]),
                __('memberships.notifications.reactivated_body', ['category' => $detail['category_name'], 'reason' => $reason]),
                'membership-reactivated:' . $membershipId . ':' . $this->clock->now()->getTimestamp(),
            );

            $this->activity->log('membership.reactivated', 'Mengaktifkan kembali membership ' . $detail['category_name'] . ' milik ' . $detail['member_name'] . '.', 'membership', $membershipId, [
                'reason' => $reason,
                'previous_reason' => $membership['suspension_reason'],
            ]);
        });
    }

    private function notifyMember(array $membership, string $type, string $title, string $body, string $dedupeKey): void
    {
        $user = (array) $this->users->find((int) $membership['user_id']);

        $this->notifications->notify(
            (int) $membership['user_id'],
            $type,
            $title,
            $body,
            $this->urls->route('member.memberships'),
            $dedupeKey,
            new MailMessage(
                (string) $user['email'],
                (string) $user['name'],
                $title,
                'emails/notice',
                ['heading' => $title, 'body' => $body, 'url' => $this->urls->route('member.memberships', [], true), 'actionLabel' => __('mail.notice.memberships_action')],
            ),
        );
    }
}
