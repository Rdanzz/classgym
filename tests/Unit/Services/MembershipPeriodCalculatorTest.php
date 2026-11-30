<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Services\Membership\MembershipPeriodCalculator;
use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class MembershipPeriodCalculatorTest extends TestCase
{
    private MembershipPeriodCalculator $calculator;

    protected function setUp(): void
    {
        $this->calculator = new MembershipPeriodCalculator();
    }

    public static function durationProvider(): array
    {
        return [
            '1 month' => [1, [['2026-01-05', '2026-02-04']]],
            '3 months' => [3, [['2026-01-05', '2026-02-04'], ['2026-02-05', '2026-03-04'], ['2026-03-05', '2026-04-04']]],
            '6 months' => [6, [['2026-01-05', '2026-02-04'], ['2026-02-05', '2026-03-04'], ['2026-03-05', '2026-04-04'], ['2026-04-05', '2026-05-04'], ['2026-05-05', '2026-06-04'], ['2026-06-05', '2026-07-04']]],
        ];
    }

    #[DataProvider('durationProvider')]
    public function testRegularStartDateProducesContiguousMonthlyPeriods(int $months, array $expected): void
    {
        $periods = $this->calculator->periods($this->date('2026-01-05'), $months, 300000 * $months);

        $this->assertSame($expected, array_map(static fn (array $period): array => [$period['starts_on'], $period['ends_on']], $periods));
        $this->assertSame(range(1, $months), array_column($periods, 'period_number'));
    }

    public function testTwelveMonthsEndOneDayBeforeAnniversary(): void
    {
        $periods = $this->calculator->periods($this->date('2026-03-15'), 12, 3600000);

        $this->assertCount(12, $periods);
        $this->assertSame('2027-03-14', $periods[11]['ends_on']);
        $this->assertContiguous($periods);
    }

    public static function monthEndProvider(): array
    {
        return [
            'start 31 january' => ['2026-01-31', [['2026-01-31', '2026-02-28'], ['2026-03-01', '2026-03-31'], ['2026-04-01', '2026-04-30']]],
            'start 30 january' => ['2026-01-30', [['2026-01-30', '2026-02-28'], ['2026-03-01', '2026-03-31'], ['2026-04-01', '2026-04-30']]],
            'start 29 january non leap' => ['2026-01-29', [['2026-01-29', '2026-02-28'], ['2026-03-01', '2026-03-31'], ['2026-04-01', '2026-04-30']]],
            'start 29 january leap' => ['2028-01-29', [['2028-01-29', '2028-02-28'], ['2028-02-29', '2028-03-28'], ['2028-03-29', '2028-04-28']]],
            'start 31 january leap' => ['2028-01-31', [['2028-01-31', '2028-02-29'], ['2028-03-01', '2028-03-31'], ['2028-04-01', '2028-04-30']]],
            'start 31 march' => ['2026-03-31', [['2026-03-31', '2026-04-30'], ['2026-05-01', '2026-05-31'], ['2026-06-01', '2026-06-30']]],
            'start 29 february leap' => ['2028-02-29', [['2028-02-29', '2028-03-28'], ['2028-03-29', '2028-04-28'], ['2028-04-29', '2028-05-28']]],
            'year boundary' => ['2026-12-31', [['2026-12-31', '2027-01-30'], ['2027-01-31', '2027-02-28'], ['2027-03-01', '2027-03-31']]],
        ];
    }

    #[DataProvider('monthEndProvider')]
    public function testMonthEndAndLeapYearRules(string $start, array $expected): void
    {
        $periods = $this->calculator->periods($this->date($start), 3, 900000);

        $this->assertSame($expected, array_map(static fn (array $period): array => [$period['starts_on'], $period['ends_on']], $periods));
        $this->assertContiguous($periods);
    }

    public function testAmountIsSplitEvenlyWithRemainderOnLastPeriod(): void
    {
        $periods = $this->calculator->periods($this->date('2026-01-05'), 3, 1000000);

        $this->assertSame([333333, 333333, 333334], array_column($periods, 'amount'));
        $this->assertSame(1000000, array_sum(array_column($periods, 'amount')));
    }

    public function testTotalAlwaysEqualsPaymentAmount(): void
    {
        foreach ([1, 3, 6, 12] as $months) {
            foreach ([250000, 945000, 1785001, 3360007] as $amount) {
                $periods = $this->calculator->periods($this->date('2026-01-31'), $months, $amount);

                $this->assertSame($amount, array_sum(array_column($periods, 'amount')));
            }
        }
    }

    public function testNewOrExpiredMembershipStartsToday(): void
    {
        $today = $this->date('2026-12-07');

        $this->assertSame('2026-12-07', $this->calculator->startDate(null, $today)->format('Y-m-d'));
        $this->assertSame('2026-12-07', $this->calculator->startDate('2026-12-06', $today)->format('Y-m-d'));
        $this->assertSame('2026-12-07', $this->calculator->startDate('2026-10-01', $today)->format('Y-m-d'));
    }

    public function testRenewalWhileActiveContinuesAfterLastPeriod(): void
    {
        $today = $this->date('2026-12-07');

        $this->assertSame('2026-12-08', $this->calculator->startDate('2026-12-07', $today)->format('Y-m-d'));
        $this->assertSame('2027-02-01', $this->calculator->startDate('2027-01-31', $today)->format('Y-m-d'));
    }

    private function assertContiguous(array $periods): void
    {
        for ($index = 1; $index < count($periods); $index++) {
            $expectedStart = (new DateTimeImmutable($periods[$index - 1]['ends_on']))->modify('+1 day')->format('Y-m-d');
            $this->assertSame($expectedStart, $periods[$index]['starts_on']);
        }
    }

    private function date(string $value): DateTimeImmutable
    {
        return new DateTimeImmutable($value . ' 14:30:00', new DateTimeZone('Asia/Jakarta'));
    }
}
