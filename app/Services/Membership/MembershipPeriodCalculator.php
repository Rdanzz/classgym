<?php

declare(strict_types=1);

namespace App\Services\Membership;

use DateTimeImmutable;
use InvalidArgumentException;

final class MembershipPeriodCalculator
{
    public function startDate(?string $lastEndsOn, DateTimeImmutable $today): DateTimeImmutable
    {
        $today = $today->setTime(0, 0);

        if ($lastEndsOn === null) {
            return $today;
        }

        $lastEnd = new DateTimeImmutable($lastEndsOn, $today->getTimezone());

        return $lastEnd >= $today ? $lastEnd->modify('+1 day') : $today;
    }

    public function periods(DateTimeImmutable $startsOn, int $months, int $amount): array
    {
        if ($months < 1 || $amount < 1) {
            throw new InvalidArgumentException('Months and amount must be positive.');
        }

        $periods = [];
        $baseAmount = intdiv($amount, $months);
        $start = $startsOn->setTime(0, 0);

        for ($number = 1; $number <= $months; $number++) {
            $end = $this->periodEnd($start);

            $periods[] = [
                'period_number' => $number,
                'starts_on' => $start->format('Y-m-d'),
                'ends_on' => $end->format('Y-m-d'),
                'amount' => $number === $months ? $amount - $baseAmount * ($months - 1) : $baseAmount,
            ];

            $start = $end->modify('+1 day');
        }

        return $periods;
    }

    private function periodEnd(DateTimeImmutable $start): DateTimeImmutable
    {
        $nextMonth = $start->modify('first day of next month');
        $day = (int) $start->format('j');
        $daysInNextMonth = (int) $nextMonth->format('t');

        if ($day > $daysInNextMonth) {
            return $nextMonth->setDate((int) $nextMonth->format('Y'), (int) $nextMonth->format('n'), $daysInNextMonth);
        }

        return $nextMonth->setDate((int) $nextMonth->format('Y'), (int) $nextMonth->format('n'), $day)->modify('-1 day');
    }
}
