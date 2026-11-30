<?php

declare(strict_types=1);

namespace App\Services\Classes;

use App\Core\Database\Connection;
use App\Core\Support\Clock;
use App\Enums\RegistrationStatus;
use App\Exceptions\BusinessRuleException;
use App\Exceptions\RecordNotFoundException;
use App\Models\ClassRegistrationModel;
use App\Models\ClassSessionModel;
use App\Models\MembershipModel;
use App\Models\UserModel;
use App\Services\System\ActivityLogger;
use PDOException;

final class ClassRegistrationService
{
    private const DUPLICATE_ENTRY_STATE = '23000';

    public function __construct(
        private readonly RegistrationEligibilityChecker $checker,
        private readonly ClassRegistrationModel $registrations,
        private readonly ClassSessionModel $sessions,
        private readonly MembershipModel $memberships,
        private readonly UserModel $users,
        private readonly Connection $db,
        private readonly Clock $clock,
        private readonly ActivityLogger $activity,
    ) {
    }

    public function context(int $userId): array
    {
        return [
            'member' => $this->member($userId),
            'access' => $this->memberships->accessForUser($userId),
            'registrations' => $this->registrations->activeTimesForUser($userId, $this->clock->now()),
        ];
    }

    public function annotate(array $sessions, array $context): array
    {
        $now = $this->clock->now();
        $registeredIds = [];

        foreach ($context['registrations'] as $registration) {
            $registeredIds[(int) $registration['session_id']] = (int) $registration['id'];
        }

        foreach ($sessions as &$session) {
            $session['registration_id'] = $registeredIds[(int) $session['id']] ?? null;
            $session['unavailable_reason'] = $this->checker->reason($context['member'], $session, $context['access'], $context['registrations'], $now);
        }

        return $sessions;
    }

    public function register(int $userId, int $sessionId): int
    {
        try {
            return $this->db->transaction(function () use ($userId, $sessionId): int {
                $this->users->lockById($userId) ?? throw new RecordNotFoundException();
                $this->sessions->lockById($sessionId) ?? throw new RecordNotFoundException();
                $session = $this->sessions->findRegistrable($sessionId) ?? throw new RecordNotFoundException();
                $context = $this->context($userId);
                $reason = $this->checker->reason($context['member'], $session, $context['access'], $context['registrations'], $this->clock->now());

                if ($reason !== null) {
                    throw $this->violation($reason);
                }

                $registrationId = $this->registrations->insert([
                    'session_id' => $sessionId,
                    'user_id' => $userId,
                    'membership_id' => $context['access'][(int) $session['category_id']]['id'],
                    'status' => RegistrationStatus::Registered->value,
                    'registered_at' => $this->clock->now(),
                ]);
                $this->db->execute('UPDATE `class_sessions` SET `registered_count` = `registered_count` + 1 WHERE `id` = ?', [$sessionId]);

                $this->activity->log('class_registration.created', 'Mendaftar sesi ' . $session['class_name'] . ' ' . format_datetime($session['starts_at']) . '.', 'class_registration', $registrationId, [
                    'session_id' => $sessionId,
                ]);

                return $registrationId;
            });
        } catch (PDOException $exception) {
            if ($exception->getCode() === self::DUPLICATE_ENTRY_STATE) {
                throw $this->violation('already_registered');
            }

            throw $exception;
        }
    }

    public function cancel(int $userId, int $registrationId): void
    {
        $snapshot = $this->registrations->findForUser($registrationId, $userId) ?? throw new RecordNotFoundException();

        $this->db->transaction(function () use ($userId, $registrationId, $snapshot): void {
            $session = $this->sessions->lockById((int) $snapshot['session_id']) ?? throw new RecordNotFoundException();
            $registration = $this->registrations->lockForUser($registrationId, $userId) ?? throw new RecordNotFoundException();

            if ($registration['status'] !== RegistrationStatus::Registered->value) {
                throw new BusinessRuleException('BR-REG-12', 'registrations.not_active');
            }

            if (!$this->checker->canCancel((string) $session['starts_at'], $this->clock->now())) {
                throw new BusinessRuleException('BR-REG-12', 'registrations.cancel_closed', ['hours' => RegistrationEligibilityChecker::CANCEL_HOURS_BEFORE]);
            }

            $this->registrations->update($registrationId, [
                'status' => RegistrationStatus::CancelledByMember->value,
                'cancelled_at' => $this->clock->now(),
            ]);
            $this->db->execute('UPDATE `class_sessions` SET `registered_count` = GREATEST(CAST(`registered_count` AS SIGNED) - 1, 0) WHERE `id` = ?', [(int) $session['id']]);

            $this->activity->log('class_registration.cancelled', 'Membatalkan pendaftaran sesi ' . format_datetime($session['starts_at']) . '.', 'class_registration', $registrationId, [
                'session_id' => (int) $session['id'],
            ]);
        });
    }

    public function canCancel(array $registration): bool
    {
        return $registration['status'] === RegistrationStatus::Registered->value
            && $this->checker->canCancel((string) $registration['starts_at'], $this->clock->now());
    }

    public static function displayStatus(array $registration, string $now): string
    {
        if ($registration['status'] === RegistrationStatus::Registered->value && (string) $registration['ends_at'] <= $now) {
            return ClassRegistrationModel::STATUS_COMPLETED;
        }

        return (string) $registration['status'];
    }

    public static function statusTone(string $displayStatus): string
    {
        return $displayStatus === ClassRegistrationModel::STATUS_COMPLETED ? 'success' : RegistrationStatus::from($displayStatus)->tone();
    }

    private function member(int $userId): array
    {
        $member = $this->db->selectOne(
            'SELECT `u`.`id`, `u`.`is_active`, `u`.`email_verified_at`, `p`.`gender` FROM `users` `u` '
            . 'LEFT JOIN `member_profiles` `p` ON `p`.`user_id` = `u`.`id` WHERE `u`.`id` = ?',
            [$userId],
        );

        return $member ?? throw new RecordNotFoundException();
    }

    private function violation(string $reason): BusinessRuleException
    {
        return new BusinessRuleException(RegistrationEligibilityChecker::RULES[$reason], 'registrations.reasons.' . $reason);
    }
}
