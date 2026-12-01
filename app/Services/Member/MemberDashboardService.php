<?php

declare(strict_types=1);

namespace App\Services\Member;

use App\Core\Support\Clock;
use App\Enums\MembershipStatus;
use App\Models\ActivityLogModel;
use App\Models\ClassRegistrationModel;
use App\Models\MemberProfileModel;
use App\Models\PaymentModel;
use App\Services\Membership\MembershipService;
use App\Services\Payment\PaymentExpiryService;
use DateTimeImmutable;

final class MemberDashboardService
{
    private const UPCOMING_LIMIT = 3;

    private const ACTIVITY_LIMIT = 6;

    private const ACTIVITY_ACTIONS = [
        'payment.created',
        'payment.proof_uploaded',
        'payment.cancelled',
        'class_registration.created',
        'class_registration.cancelled',
        'testimonial.created',
        'testimonial.updated',
    ];

    public function __construct(
        private readonly MembershipService $memberships,
        private readonly PaymentModel $payments,
        private readonly ClassRegistrationModel $registrations,
        private readonly ActivityLogModel $activity,
        private readonly MemberProfileModel $profiles,
        private readonly PaymentExpiryService $expiry,
        private readonly Clock $clock,
    ) {
    }

    public function summary(int $userId): array
    {
        $this->expiry->expireForUser($userId);
        $today = $this->clock->today();

        $memberships = array_map(function (array $membership) use ($today): array {
            $membership['days_left'] = $membership['status'] === MembershipStatus::Active
                ? (int) $today->diff(new DateTimeImmutable((string) $membership['ends_on'], $today->getTimezone()))->days
                : null;

            return $membership;
        }, $this->memberships->forUser($userId));

        return [
            'memberships' => $memberships,
            'actionPayments' => array_values(array_filter(
                $this->payments->forUserQuery($userId)->get(),
                static fn (array $payment): bool => in_array($payment['status'], ['awaiting_upload', 'rejected'], true),
            )),
            'upcoming' => array_slice($this->registrations->upcomingForUser($userId, $this->clock->now()), 0, self::UPCOMING_LIMIT),
            'activity' => $this->activity->recentForActor($userId, self::ACTIVITY_ACTIONS, self::ACTIVITY_LIMIT),
            'profileComplete' => ($this->profiles->findForUser($userId)['profile_completed_at'] ?? null) !== null,
        ];
    }
}
