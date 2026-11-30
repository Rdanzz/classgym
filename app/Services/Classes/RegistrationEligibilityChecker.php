<?php

declare(strict_types=1);

namespace App\Services\Classes;

use App\Enums\Gender;
use App\Enums\SessionStatus;
use DateTimeImmutable;

final class RegistrationEligibilityChecker
{
    public const OPEN_DAYS_AHEAD = 7;

    public const CLOSE_MINUTES_BEFORE = 60;

    public const CANCEL_HOURS_BEFORE = 12;

    public const RULES = [
        'account_inactive' => 'BR-REG-02',
        'email_unverified' => 'BR-REG-02',
        'session_cancelled' => 'BR-REG-11',
        'class_inactive' => 'BR-REG-11',
        'already_registered' => 'BR-REG-09',
        'closed' => 'BR-REG-06',
        'not_open' => 'BR-REG-06',
        'no_membership' => 'BR-REG-03',
        'suspended' => 'BR-REG-03',
        'outside_period' => 'BR-REG-04',
        'women_only' => 'BR-REG-05',
        'full' => 'BR-REG-07',
        'conflict' => 'BR-REG-10',
    ];

    public function reason(array $member, array $session, array $access, array $activeRegistrations, DateTimeImmutable $now): ?string
    {
        $categoryAccess = $access[(int) $session['category_id']] ?? null;

        return match (true) {
            (int) $member['is_active'] !== 1 => 'account_inactive',
            $member['email_verified_at'] === null => 'email_unverified',
            $session['status'] !== SessionStatus::Scheduled->value => 'session_cancelled',
            (int) $session['class_is_active'] !== 1 || (int) ($session['category_is_active'] ?? 1) !== 1 => 'class_inactive',
            $this->isRegistered((int) $session['id'], $activeRegistrations) => 'already_registered',
            !$this->isBeforeClosing((string) $session['starts_at'], $now) => 'closed',
            (string) $session['session_date'] > $now->modify('+' . self::OPEN_DAYS_AHEAD . ' days')->format('Y-m-d') => 'not_open',
            $categoryAccess === null => 'no_membership',
            $categoryAccess['suspended'] => 'suspended',
            !$this->coversDate($categoryAccess['periods'], (string) $session['session_date']) => 'outside_period',
            (int) $session['is_women_only'] === 1 && $member['gender'] !== Gender::Female->value => 'women_only',
            (int) $session['registered_count'] >= (int) $session['capacity'] => 'full',
            $this->conflicts($session, $activeRegistrations) => 'conflict',
            default => null,
        };
    }

    public function canCancel(string $startsAt, DateTimeImmutable $now): bool
    {
        return $now->modify('+' . self::CANCEL_HOURS_BEFORE . ' hours')->format('Y-m-d H:i:s') <= $startsAt;
    }

    private function isBeforeClosing(string $startsAt, DateTimeImmutable $now): bool
    {
        return $now->modify('+' . self::CLOSE_MINUTES_BEFORE . ' minutes')->format('Y-m-d H:i:s') <= $startsAt;
    }

    private function isRegistered(int $sessionId, array $activeRegistrations): bool
    {
        foreach ($activeRegistrations as $registration) {
            if ((int) $registration['session_id'] === $sessionId) {
                return true;
            }
        }

        return false;
    }

    private function coversDate(array $periods, string $date): bool
    {
        foreach ($periods as $period) {
            if ($period['starts_on'] <= $date && $period['ends_on'] >= $date) {
                return true;
            }
        }

        return false;
    }

    private function conflicts(array $session, array $activeRegistrations): bool
    {
        foreach ($activeRegistrations as $registration) {
            if ((string) $registration['starts_at'] < (string) $session['ends_at'] && (string) $session['starts_at'] < (string) $registration['ends_at']) {
                return true;
            }
        }

        return false;
    }
}
