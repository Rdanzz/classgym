<?php

declare(strict_types=1);

namespace App\Services\Report;

use DateTimeImmutable;

final class ReportFilter
{
    public const MAX_MONTHS = 24;

    public function __construct(
        public readonly DateTimeImmutable $from,
        public readonly DateTimeImmutable $to,
        public readonly ?int $categoryId,
    ) {
    }

    public static function fromInput(mixed $from, mixed $to, mixed $categoryId, DateTimeImmutable $today): self
    {
        $defaultTo = $today->modify('last day of this month')->setTime(0, 0);
        $defaultFrom = $today->modify('first day of this month')->modify('-5 months')->setTime(0, 0);

        $start = self::parseDate($from) ?? $defaultFrom;
        $end = self::parseDate($to) ?? $defaultTo;

        if ($start > $end) {
            [$start, $end] = [$end, $start];
        }

        $earliest = $end->modify('-' . self::MAX_MONTHS . ' months')->modify('+1 day');

        if ($start < $earliest) {
            $start = $earliest;
        }

        $category = filter_var($categoryId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        return new self($start, $end, $category === false ? null : $category);
    }

    public function fromDate(): string
    {
        return $this->from->format('Y-m-d');
    }

    public function toDate(): string
    {
        return $this->to->format('Y-m-d');
    }

    public function startOfFrom(): string
    {
        return $this->fromDate() . ' 00:00:00';
    }

    public function endOfTo(): string
    {
        return $this->toDate() . ' 23:59:59';
    }

    public function months(): array
    {
        $months = [];
        $cursor = $this->from->modify('first day of this month');
        $last = $this->to->format('Y-m');

        while ($cursor->format('Y-m') <= $last) {
            $months[] = $cursor->format('Y-m');
            $cursor = $cursor->modify('+1 month');
        }

        return $months;
    }

    public function query(array $extra = []): array
    {
        return array_filter(array_merge([
            'from' => $this->fromDate(),
            'to' => $this->toDate(),
            'category' => $this->categoryId,
        ], $extra), static fn ($value): bool => $value !== null);
    }

    private static function parseDate(mixed $value): ?DateTimeImmutable
    {
        if (!is_string($value)) {
            return null;
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $date !== false && $date->format('Y-m-d') === $value ? $date : null;
    }
}
